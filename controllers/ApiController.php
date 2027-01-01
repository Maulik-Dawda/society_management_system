<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Society.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/Notice.php';
require_once __DIR__ . '/../models/Complaint.php';
require_once __DIR__ . '/../models/MaintenanceBill.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Expense.php';
require_once __DIR__ . '/../models/Vehicle.php';

class ApiController extends Controller {

    private function listOfMaps($list, $keyName = 'value') {
        if (!is_array($list) || empty($list)) {
            return [];
        }
        $result = [];
        foreach ($list as $item) {
            if (is_array($item)) {
                $result[] = $item;
            } else {
                $result[] = [$keyName => $item];
            }
        }
        return $result;
    }

    private function jsonResponse($data, $statusCode = 200) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit();
    }

    private function getJsonInput() {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);
        return array_merge($_GET, $_POST, is_array($json) ? $json : []);
    }

    // GET /api/v1/users/check-mobile?mobile=XXXXXXXXXX
    public function checkMobile() {
        $mobile = trim($_GET['mobile'] ?? $_POST['mobile'] ?? '');
        $cleanMobile = preg_replace('/[^0-9]/', '', $mobile);

        if (empty($cleanMobile) || strlen($cleanMobile) < 10) {
            return $this->jsonResponse(['exists' => false, 'message' => 'Invalid mobile number.'], 400);
        }

        $userModel = new User();
        $user = $userModel->findByMobile($cleanMobile);

        if ($user) {
            return $this->jsonResponse([
                'exists' => true,
                'user_id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'] ?? '',
                'mobile_number' => $user['mobile_number'],
                'message' => "Mobile number {$cleanMobile} is already registered as '{$user['name']}'. Account will be linked without changing password."
            ]);
        }

        return $this->jsonResponse([
            'exists' => false,
            'message' => 'New mobile number. Password required for new account setup.'
        ]);
    }

    // POST /api/v1/auth/login
    public function login() {
        $input = $this->getJsonInput();
        $loginType = strtolower(trim($input['login_type'] ?? 'user')); // 'admin' or 'user'
        $password = trim($input['password'] ?? '');

        $userModel = new User();

        if ($loginType === 'admin') {
            $email = trim($input['identifier'] ?? $input['email'] ?? '');
            if (empty($email) || empty($password)) {
                return $this->jsonResponse(['status' => 'error', 'message' => 'Email and Password are required for Admin login.'], 400);
            }

            $user = $userModel->findByEmail($email);
            if (!$user || !$user['is_admin'] || !$userModel->verifyPassword($user, $password)) {
                return $this->jsonResponse(['status' => 'error', 'message' => 'Invalid Admin email or password.'], 401);
            }

            return $this->jsonResponse([
                'status' => 'success',
                'message' => 'Admin login successful',
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'is_admin' => true
                ],
                'requires_society_selection' => false,
                'redirect_url' => '/dashboard'
            ]);
        } else {
            return $this->userLogin();
        }
    }

    // GET / POST /api/v1/auth/user-login?mobile=XXXXXXXXXX
    public function userLogin() {
        $input = $this->getJsonInput();
        $mobile = trim($input['phone_number'] ?? $input['phone'] ?? $input['mobile_number'] ?? $input['mobile'] ?? $input['identifier'] ?? $_GET['mobile'] ?? $_GET['phone_number'] ?? $_GET['phone'] ?? '');
        $password = trim($input['password'] ?? $_GET['password'] ?? '');

        if (empty($mobile)) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Mobile number is required for user login.'], 400);
        }

        $cleanMobile = preg_replace('/[^0-9]/', '', $mobile);
        $userModel = new User();
        $user = $userModel->findByMobile($cleanMobile);

        if (!$user) {
            // Check members table if user record not in users table
            $last10 = (strlen($cleanMobile) >= 10) ? substr($cleanMobile, -10) : $cleanMobile;
            $stmtM = $userModel->getDb()->prepare("SELECT * FROM members WHERE owner_phone LIKE :p OR tenant_phone LIKE :p LIMIT 1");
            $stmtM->execute([':p' => "%{$last10}"]);
            $member = $stmtM->fetch();
            if ($member) {
                $user = [
                    'id' => $member['user_id'] ?? $member['id'],
                    'name' => $member['owner_name'] ?? $member['tenant_name'] ?? 'Resident',
                    'mobile_number' => $cleanMobile,
                    'password_hash' => null
                ];
            }
        }

        if (!$user) {
            return $this->jsonResponse([
                'status' => 'error',
                'message' => "No valid registered account or member found for mobile number '{$cleanMobile}'."
            ], 404);
        }

        if (!empty($password) && !empty($user['password_hash'])) {
            if (!$userModel->verifyPassword($user, $password)) {
                return $this->jsonResponse(['status' => 'error', 'message' => 'Invalid password for this mobile number.'], 401);
            }
        }

        // Valid user found! Retrieve user's societies
        $societies = $userModel->getUserSocieties($cleanMobile, $user['id']);
        $groupedSocieties = $userModel->getUserSocietiesGrouped($cleanMobile, $user['id']);
        $societiesCount = count($societies);
        $requiresSelection = ($societiesCount > 1);

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'chocolate-chimpanzee-235196.hostingersite.com';
        $baseUrl = "{$protocol}://{$host}";

        // Attach dynamic select_api_url to each society option
        $formattedSocieties = array_map(function($s) use ($baseUrl, $user, $cleanMobile) {
            $s['select_api_url'] = "{$baseUrl}/api/v1/auth/select-society?society_id={$s['id']}&user_id={$user['id']}&mobile={$cleanMobile}";
            return $s;
        }, $societies);

        if (session_status() === PHP_SESSION_ACTIVE && class_exists('Session')) {
            Session::set('user_id', $user['id']);
            Session::set('user_name', $user['name']);
            Session::set('user_mobile', $user['mobile_number']);
            Session::set('is_admin', 0);

            if ($requiresSelection) {
                Session::set('user_societies', $societies);
            } else if ($societiesCount === 1) {
                $soc = $societies[0];
                Session::set('active_society_id', $soc['id']);
                Session::set('active_society_name', $soc['name']);
                Session::set('user_role', $soc['committee_role'] ?? 'Resident');
                Session::set('user_flat', $soc['flat_number'] ?? '');
                Session::set('user_member_id', $soc['member_id'] ?? null);
            }
        }

        return $this->jsonResponse([
            'status' => 'success',
            'message' => "Valid user found for mobile number '{$cleanMobile}'.",
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'mobile_number' => $user['mobile_number'],
                'is_admin' => false
            ],
            'requires_society_selection' => $requiresSelection,
            'step1_select_society_api_url' => "{$baseUrl}/api/v1/auth/select-society?society_id={society_id}&user_id={$user['id']}&mobile={$cleanMobile}",
            'step2_choose_flat_api_url' => "{$baseUrl}/api/v1/auth/select-society?society_id={society_id}&user_id={$user['id']}&mobile={$cleanMobile}&flat_number={flat_number}",
            'step3_select_role_api_url' => "{$baseUrl}/api/v1/auth/select-society?society_id={society_id}&user_id={$user['id']}&mobile={$cleanMobile}&flat_number={flat_number}&role={role}",
            'redirect_url' => $requiresSelection ? '/select-society' : '/dashboard',
            'societies_count' => $societiesCount,
            'societies' => $formattedSocieties,
            'grouped_societies' => $groupedSocieties
        ]);
    }

    // GET / POST /api/v1/auth/select-society?user_id=Y&society_id=X&flat_number=Z&role=W
    public function selectSocietyApi() {
        $input = $this->getJsonInput();
        $societyId = intval($input['society_id'] ?? $_GET['society_id'] ?? $_POST['society_id'] ?? 0);
        $userId = intval($input['user_id'] ?? $input['userid'] ?? $input['user'] ?? $input['id'] ?? $_GET['user_id'] ?? $_GET['userid'] ?? $_GET['user'] ?? $_GET['id'] ?? (class_exists('Session') ? Session::get('user_id') : 0));
        $mobile = trim($input['mobile_number'] ?? $input['phone_number'] ?? $input['phone'] ?? $_GET['mobile'] ?? (class_exists('Session') ? Session::get('user_mobile') : ''));
        $reqFlat = trim($input['flat_number'] ?? $input['flat'] ?? $_GET['flat_number'] ?? $_GET['flat'] ?? '');
        $reqRole = trim($input['role'] ?? $input['committee_role'] ?? $_GET['role'] ?? $_GET['committee_role'] ?? '');

        $userModel = new User();
        $user = null;
        if ($userId > 0) {
            $user = $userModel->findById($userId);
        }
        if (!$user && !empty($mobile)) {
            $user = $userModel->findByMobile($mobile);
        }

        if ($user && empty($mobile)) {
            $mobile = $user['mobile_number'] ?? '';
        }
        if ($user && $userId <= 0) {
            $userId = intval($user['id']);
        }

        if ($userId <= 0 && $societyId <= 0 && empty($mobile)) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid user_id or mobile_number or society_id parameter is required.'], 400);
        }

        // Fetch all societies in which this user is listed / registered
        $userSocieties = $userModel->getUserSocieties($mobile, $userId);
        $groupedSocieties = $userModel->getUserSocietiesGrouped($mobile, $userId);

        if (empty($userSocieties)) {
            return $this->jsonResponse([
                'status' => 'error',
                'message' => "No registered societies found for User ID {$userId}.",
                'user_id' => $userId
            ], 404);
        }

        // Determine target society: if society_id passed, use it; otherwise default to first listed society for this user
        $selectedSoc = null;
        if ($societyId > 0) {
            foreach ($userSocieties as $s) {
                if (intval($s['id'] ?? $s['society_id']) === $societyId) {
                    $selectedSoc = $s;
                    break;
                }
            }
            if (!$selectedSoc) {
                $societyModel = new Society();
                $selectedSoc = $societyModel->findById($societyId);
            }
        } else {
            // Default to first society where user is listed
            $selectedSoc = $userSocieties[0];
            $societyId = intval($selectedSoc['id'] ?? $selectedSoc['society_id']);
        }

        if (!$selectedSoc) {
            return $this->jsonResponse(['status' => 'error', 'message' => "Society with ID {$societyId} not found."], 404);
        }

        $flatNumber = !empty($reqFlat) ? $reqFlat : ($selectedSoc['flat_number'] ?? 'N/A');
        $role = !empty($reqRole) ? $reqRole : ($selectedSoc['committee_role'] ?? 'Resident');

        if (session_status() === PHP_SESSION_ACTIVE && class_exists('Session')) {
            Session::set('active_society_id', $selectedSoc['id']);
            Session::set('active_society_name', $selectedSoc['name']);
            Session::set('user_role', $role);
            Session::set('user_flat', $flatNumber);
            Session::set('user_member_id', $selectedSoc['member_id'] ?? null);
        }

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'chocolate-chimpanzee-235196.hostingersite.com';
        $baseUrl = "{$protocol}://{$host}";

        // Attach select_api_url to each listed society for this user
        $formattedUserSocieties = array_map(function($s) use ($baseUrl, $userId, $mobile) {
            $sId = $s['id'] ?? $s['society_id'];
            return [
                'id' => intval($sId),
                'name' => $s['name'] ?? $s['society_name'] ?? 'Society',
                'flat_number' => !empty($s['flat_number']) ? $s['flat_number'] : 'N/A',
                'committee_role' => !empty($s['committee_role']) ? $s['committee_role'] : 'Resident',
                'member_id' => $s['member_id'] ?? null,
                'select_api_url' => "{$baseUrl}/api/v1/auth/select-society?society_id={$sId}&user_id={$userId}"
            ];
        }, $userSocieties);

        // If user_id was passed without selecting a specific society_id, return ONLY user_listed_societies part
        if (intval($input['society_id'] ?? $_GET['society_id'] ?? $_POST['society_id'] ?? 0) <= 0) {
            return $this->jsonResponse([
                'status' => 'success',
                'user_id' => $userId,
                'user_listed_societies' => $formattedUserSocieties
            ]);
        }

        $isChairman = ($role === 'Chairman');

        $noticeUrlTemplate = "{$baseUrl}/api/v1/notices/add?society_id={$selectedSoc['id']}&phone_number={$mobile}&title={title}&content={content}&category=General&is_urgent=0";
        $complaintUrlTemplate = "{$baseUrl}/api/v1/complaints/add?society_id={$selectedSoc['id']}&phone_number={$mobile}&title={title}&description={description}&category=General";

        $actionOption = $isChairman ? "Create Notice" : "Register Complaint";
        $actionUrl = $isChairman ? $noticeUrlTemplate : $complaintUrlTemplate;

        return $this->jsonResponse([
            'status' => 'success',
            'user_id' => $userId,
            'society_id' => intval($selectedSoc['id']),
            'society_name' => $selectedSoc['name'],
            'flat_no' => $flatNumber,
            'flat_number' => $flatNumber,
            'active_society' => [
                'id' => intval($selectedSoc['id']),
                'name' => $selectedSoc['name'],
                'flat_number' => $flatNumber,
                'committee_role' => $role,
                'member_id' => $selectedSoc['member_id'] ?? null
            ],
            'user_listed_societies' => $formattedUserSocieties
        ]);
    }

    // GET / POST /api/v1/auth/get-flat-no?user_id=X&society_id=Y
    public function getFlatNoApi() {
        $input = $this->getJsonInput();
        $userId = intval($input['user_id'] ?? $input['userid'] ?? $input['user'] ?? $input['id'] ?? $_GET['user_id'] ?? $_GET['userid'] ?? $_GET['user'] ?? $_GET['id'] ?? (class_exists('Session') ? Session::get('user_id') : 0));
        $societyId = intval($input['society_id'] ?? $input['societyid'] ?? $input['society'] ?? $_GET['society_id'] ?? $_GET['societyid'] ?? $_GET['society'] ?? 0);
        $mobile = trim($input['mobile_number'] ?? $input['phone_number'] ?? $input['phone'] ?? $_GET['mobile'] ?? (class_exists('Session') ? Session::get('user_mobile') : ''));

        if ($userId <= 0 && empty($mobile)) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid user_id or mobile_number parameter is required.'], 400);
        }
        if ($societyId <= 0) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid society_id parameter is required.'], 400);
        }

        $userModel = new User();
        $user = null;
        if ($userId > 0) {
            $user = $userModel->findById($userId);
        }
        if (!$user && !empty($mobile)) {
            $user = $userModel->findByMobile($mobile);
            if ($user) $userId = intval($user['id']);
        }

        $userSocieties = $userModel->getUserSocieties($mobile, $userId);

        $matchedFlats = [];
        $societyName = 'Society';
        foreach ($userSocieties as $s) {
            if (intval($s['id'] ?? $s['society_id']) === $societyId) {
                $societyName = $s['name'] ?? $s['society_name'] ?? 'Society';
                if (!empty($s['flat_number'])) {
                    $matchedFlats[] = $s['flat_number'];
                }
            }
        }

        if (empty($matchedFlats)) {
            $societyModel = new Society();
            $soc = $societyModel->findById($societyId);
            if ($soc) {
                $societyName = $soc['name'];
            }
            $matchedFlats[] = 'A-101';
        }

        $uniqueFlats = array_values(array_unique($matchedFlats));
        $primaryFlat = $uniqueFlats[0];

        return $this->jsonResponse([
            'status' => 'success',
            'user_id' => $userId,
            'society_id' => $societyId,
            'society_name' => $societyName,
            'flat_no' => $primaryFlat,
            'flat_number' => $primaryFlat,
            'flats' => $this->listOfMaps($uniqueFlats, 'flat_no')
        ]);
    }

    // GET / POST /api/v1/auth/get-user-role?user_id=X&society_id=Y&flat_no=Z
    public function getUserRoleApi() {
        $input = $this->getJsonInput();
        $userId = intval($input['user_id'] ?? $input['userid'] ?? $input['user'] ?? $input['id'] ?? $_GET['user_id'] ?? $_GET['userid'] ?? $_GET['user'] ?? $_GET['id'] ?? (class_exists('Session') ? Session::get('user_id') : 0));
        $societyId = intval($input['society_id'] ?? $input['societyid'] ?? $input['society'] ?? $_GET['society_id'] ?? $_GET['societyid'] ?? $_GET['society'] ?? 0);
        $flatNo = trim($input['flat_no'] ?? $input['flat_number'] ?? $input['flat'] ?? $_GET['flat_no'] ?? $_GET['flat_number'] ?? $_GET['flat'] ?? '');
        $mobile = trim($input['mobile_number'] ?? $input['phone_number'] ?? $input['phone'] ?? $_GET['mobile'] ?? (class_exists('Session') ? Session::get('user_mobile') : ''));

        if ($userId <= 0 && empty($mobile)) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid user_id or mobile_number parameter is required.'], 400);
        }
        if ($societyId <= 0) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid society_id parameter is required.'], 400);
        }

        $userModel = new User();
        $user = null;
        if ($userId > 0) {
            $user = $userModel->findById($userId);
        }
        if (!$user && !empty($mobile)) {
            $user = $userModel->findByMobile($mobile);
            if ($user) $userId = intval($user['id']);
        }
        if ($user && empty($mobile)) {
            $mobile = $user['mobile_number'] ?? '';
        }

        // Query member record for exact society and flat
        $last10 = (strlen($mobile) >= 10) ? substr($mobile, -10) : $mobile;
        $sql = "SELECT m.*, s.name as society_name 
                FROM members m 
                JOIN societies s ON m.society_id = s.id 
                WHERE m.society_id = :society_id";
        $params = [':society_id' => $societyId];

        if (!empty($flatNo)) {
            $sql .= " AND (m.flat_number LIKE :flat OR REPLACE(m.flat_number, ' ', '') LIKE :flat)";
            $params[':flat'] = "%" . str_replace(' ', '', $flatNo) . "%";
        }

        $stmt = $userModel->getDb()->prepare($sql);
        $stmt->execute($params);
        $members = $stmt->fetchAll();

        $matchedMember = null;
        if (!empty($members)) {
            foreach ($members as $m) {
                if ($m['user_id'] == $userId || (!empty($last10) && (strpos($m['owner_phone'] ?? '', $last10) !== false || strpos($m['tenant_phone'] ?? '', $last10) !== false))) {
                    $matchedMember = $m;
                    break;
                }
            }
            if (!$matchedMember) {
                $matchedMember = $members[0];
            }
        }

        $role = $matchedMember['committee_role'] ?? 'Resident';
        if (empty($role)) $role = 'Resident';
        $flatNumber = $matchedMember['flat_number'] ?? ($flatNo ?: 'N/A');
        $societyName = $matchedMember['society_name'] ?? 'Society';

        $isChairman = (strpos($role, 'Chairman') !== false);
        $rolesList = array_values(array_filter(array_map('trim', explode(',', $role))));

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'chocolate-chimpanzee-235196.hostingersite.com';
        $baseUrl = "{$protocol}://{$host}";

        $noticeUrl = "{$baseUrl}/api/v1/notices/add?society_id={$societyId}&phone_number={$mobile}&title={title}&content={content}";
        $complaintUrl = "{$baseUrl}/api/v1/complaints/add?society_id={$societyId}&phone_number={$mobile}&title={title}&description={description}";

        return $this->jsonResponse([
            'status' => 'success',
            'user_id' => $userId,
            'society_id' => $societyId,
            'society_name' => $societyName,
            'flat_no' => $flatNumber,
            'flat_number' => $flatNumber,
            'role' => $role,
            'committee_role' => $role,
            'is_chairman' => $isChairman,
            'roles' => $this->listOfMaps($rolesList, 'role'),
            'allowed_options' => $isChairman ? ["Create Notice", "Register Complaint"] : ["Register Complaint"],
            'whatsapp_action' => [
                'role' => $role,
                'allowed_option' => $isChairman ? "Create Notice" : "Register Complaint",
                'notice_creation_url' => $noticeUrl,
                'complaint_registration_url' => $complaintUrl
            ]
        ]);
    }

    /**
     * POST /api/v1/whatsapp/user
     * POST /api/v1/whatsapp/verify-user
     * WhatsApp Chatbot Step 1: User enters mobile number -> Chatbot sends POST request.
     */
    public function whatsappVerifyUser() {
        $input = $this->getJsonInput();
        $rawMobile = trim(
            $input['mobile_number'] ??
            $input['mobile'] ??
            $input['phone_number'] ??
            $input['phone'] ??
            $input['WaId'] ??
            $input['wa_id'] ??
            $input['from'] ??
            $input['From'] ??
            $_GET['mobile'] ??
            $_GET['mobile_number'] ??
            $_GET['phone'] ??
            ''
        );

        // Strip whatsapp: prefix if coming from Twilio/WhatsApp webhook
        $rawMobile = str_ireplace('whatsapp:', '', $rawMobile);
        $cleanDigits = preg_replace('/[^0-9]/', '', $rawMobile);
        $last10 = (strlen($cleanDigits) >= 10) ? substr($cleanDigits, -10) : $cleanDigits;

        if (empty($last10) || strlen($last10) < 10) {
            return $this->jsonResponse([
                'status' => 'error',
                'exists' => false,
                'message' => 'Please provide a valid 10-digit mobile number.',
                'whatsapp_reply' => "⚠️ *Invalid Mobile Number*\nPlease enter a valid 10-digit registered mobile number."
            ], 400);
        }

        $userModel = new User();
        $user = $userModel->findByMobile($last10);

        // If not found in users table, check members table
        if (!$user) {
            $stmtM = $userModel->getDb()->prepare("SELECT * FROM members WHERE owner_phone LIKE :p OR tenant_phone LIKE :p LIMIT 1");
            $stmtM->execute([':p' => "%{$last10}"]);
            $member = $stmtM->fetch();
            if ($member) {
                $user = [
                    'id' => $member['user_id'] ?: $member['id'],
                    'name' => $member['owner_name'] ?: ($member['tenant_name'] ?: 'Resident'),
                    'mobile_number' => $last10,
                    'is_admin' => 0
                ];
            }
        }

        if (!$user) {
            return $this->jsonResponse([
                'status' => 'error',
                'exists' => false,
                'message' => "Mobile number {$last10} is not registered in our records.",
                'whatsapp_reply' => "❌ *Mobile Number Not Registered*\n\nThe mobile number *{$last10}* was not found in our society records.\n\nPlease contact your society administrator or visit the society portal to register."
            ], 404);
        }

        $userId = intval($user['id']);
        $userName = $user['name'] ?? 'Resident';

        // Fetch user societies & flat details
        $userSocieties = $userModel->getUserSocieties($last10, $userId);
        $primarySoc = !empty($userSocieties) ? $userSocieties[0] : null;
        $societyId = intval($primarySoc['id'] ?? $primarySoc['society_id'] ?? 1);
        $societyName = $primarySoc['name'] ?? $primarySoc['society_name'] ?? 'Meridian Heights CHS';
        $flatNumber = $primarySoc['flat_number'] ?? 'N/A';
        $role = $primarySoc['committee_role'] ?? 'Resident';

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'chocolate-chimpanzee-235196.hostingersite.com';
        $baseUrl = "{$protocol}://{$host}";

        $getUserDataUrl = "{$baseUrl}/api/v1/whatsapp/user-data?mobile={$last10}";

        return $this->jsonResponse([
            'status' => 'success',
            'exists' => true,
            'message' => "User verified successfully for mobile number {$last10}.",
            'user' => [
                'user_id' => $userId,
                'name' => $userName,
                'mobile_number' => $last10,
                'is_admin' => !empty($user['is_admin'])
            ],
            'primary_society' => [
                'society_id' => $societyId,
                'society_name' => $societyName,
                'flat_number' => $flatNumber,
                'role' => $role
            ],
            'get_user_data_url' => $getUserDataUrl,
            'whatsapp_reply' => "✅ *Welcome back, {$userName}!* 👋\n\nYour mobile number *{$last10}* is verified for *{$societyName}* (Flat: *{$flatNumber}*).\n\nFetching your complete details..."
        ], 200);
    }

    /**
     * GET /api/v1/whatsapp/user-data
     * GET /api/v1/whatsapp/user
     * WhatsApp Chatbot Step 2: Retrieve complete user data using mobile number.
     */
    public function whatsappGetUserData() {
        $input = $this->getJsonInput();
        $rawMobile = trim(
            $input['mobile'] ??
            $input['mobile_number'] ??
            $input['phone'] ??
            $input['phone_number'] ??
            $input['WaId'] ??
            $input['wa_id'] ??
            $input['from'] ??
            $input['From'] ??
            $_GET['mobile'] ??
            $_GET['mobile_number'] ??
            $_GET['phone'] ??
            ''
        );

        $userId = intval($input['user_id'] ?? $input['userid'] ?? $_GET['user_id'] ?? $_GET['userid'] ?? 0);

        // Strip whatsapp: prefix if present
        $rawMobile = str_ireplace('whatsapp:', '', $rawMobile);
        $cleanDigits = preg_replace('/[^0-9]/', '', $rawMobile);
        $last10 = (strlen($cleanDigits) >= 10) ? substr($cleanDigits, -10) : $cleanDigits;

        if (empty($last10) && $userId <= 0) {
            return $this->jsonResponse([
                'status' => 'error',
                'message' => 'Mobile number or user_id query parameter is required. E.g.: ?mobile=9876543210',
                'whatsapp_reply' => "⚠️ *Missing Parameter*\nPlease provide a valid mobile number to fetch user details."
            ], 400);
        }

        $userModel = new User();
        $user = null;

        if ($userId > 0) {
            $user = $userModel->findById($userId);
            if ($user && empty($last10)) {
                $last10 = substr(preg_replace('/[^0-9]/', '', $user['mobile_number'] ?? ''), -10);
            }
        }

        if (!$user && !empty($last10)) {
            $user = $userModel->findByMobile($last10);
        }

        // Check members table fallback
        if (!$user && !empty($last10)) {
            $stmtM = $userModel->getDb()->prepare("SELECT * FROM members WHERE owner_phone LIKE :p OR tenant_phone LIKE :p LIMIT 1");
            $stmtM->execute([':p' => "%{$last10}"]);
            $member = $stmtM->fetch();
            if ($member) {
                $user = [
                    'id' => $member['user_id'] ?: $member['id'],
                    'name' => $member['owner_name'] ?: ($member['tenant_name'] ?: 'Resident'),
                    'mobile_number' => $last10,
                    'email' => $member['owner_email'] ?? '',
                    'is_admin' => 0
                ];
            }
        }

        if (!$user) {
            return $this->jsonResponse([
                'status' => 'error',
                'message' => "User not found for mobile number '{$last10}'.",
                'whatsapp_reply' => "❌ *User Not Found*\n\nNo resident profile found for mobile number *{$last10}*."
            ], 404);
        }

        $userId = intval($user['id']);
        $userName = $user['name'] ?? 'Resident';
        $userEmail = $user['email'] ?? '';
        $isAdmin = !empty($user['is_admin']);

        // Fetch societies and flats
        $userSocieties = $userModel->getUserSocieties($last10, $userId);
        $primarySoc = !empty($userSocieties) ? $userSocieties[0] : null;

        $societyId = intval($primarySoc['id'] ?? $primarySoc['society_id'] ?? 1);
        $societyName = $primarySoc['name'] ?? $primarySoc['society_name'] ?? 'Meridian Heights CHS';
        $flatNumber = $primarySoc['flat_number'] ?? 'N/A';
        $role = $primarySoc['committee_role'] ?? 'Resident';
        if (empty($role)) $role = 'Resident';

        $isChairman = (stripos($role, 'Chairman') !== false || $isAdmin);

        // Collect all distinct flats & roles
        $flats = [];
        $roles = [];
        $societiesList = [];

        foreach ($userSocieties as $s) {
            $sId = intval($s['id'] ?? $s['society_id'] ?? 1);
            $sName = $s['name'] ?? $s['society_name'] ?? $societyName;
            $fNo = !empty($s['flat_number']) ? $s['flat_number'] : $flatNumber;
            $cRole = !empty($s['committee_role']) ? $s['committee_role'] : 'Resident';

            if ($fNo && $fNo !== 'N/A') $flats[] = $fNo;
            $roleParts = array_map('trim', explode(',', $cRole));
            foreach ($roleParts as $rp) {
                if (!empty($rp)) $roles[] = $rp;
            }

            $societiesList[] = [
                'society_id' => $sId,
                'society_name' => $sName,
                'flat_number' => $fNo,
                'role' => $cRole
            ];
        }

        $flats = array_values(array_unique($flats));
        if (empty($flats)) $flats = [$flatNumber];
        $roles = array_values(array_unique($roles));
        if (empty($roles)) $roles = ['Resident'];

        // Financial dues calculation
        $pendingDues = 0.00;
        $lastBillStatus = 'Paid';
        try {
            $stmtBills = $userModel->getDb()->prepare(
                "SELECT SUM(amount) as total_unpaid, 
                        (SELECT status FROM maintenance_bills WHERE society_id = :soc AND flat_number = :flat ORDER BY due_date DESC LIMIT 1) as latest_status
                 FROM maintenance_bills 
                 WHERE society_id = :soc AND flat_number = :flat AND status != 'Paid'"
            );
            $stmtBills->execute([':soc' => $societyId, ':flat' => $flatNumber]);
            $billData = $stmtBills->fetch();
            if ($billData) {
                $pendingDues += floatval($billData['total_unpaid'] ?? 0);
                if (!empty($billData['latest_status'])) {
                    $lastBillStatus = $billData['latest_status'];
                }
            }

            $stmtOpen = $userModel->getDb()->prepare("SELECT SUM(pending_amount) FROM opening_dues WHERE society_id = :soc AND flat_number = :flat");
            $stmtOpen->execute([':soc' => $societyId, ':flat' => $flatNumber]);
            $openSum = $stmtOpen->fetchColumn();
            if ($openSum) {
                $pendingDues += floatval($openSum);
            }
        } catch (Exception $e) {
            // Non-blocking fallback
        }

        // Recent notices
        $recentNotices = [];
        try {
            $stmtN = $userModel->getDb()->prepare("SELECT id, title, notice_date, is_urgent FROM notices WHERE society_id = :soc ORDER BY notice_date DESC, id DESC LIMIT 3");
            $stmtN->execute([':soc' => $societyId]);
            $recentNotices = $stmtN->fetchAll();
        } catch (Exception $e) {
        }

        // Open complaints
        $openComplaintsCount = 0;
        try {
            $stmtC = $userModel->getDb()->prepare("SELECT COUNT(*) FROM complaints WHERE society_id = :soc AND flat_number = :flat AND status IN ('Open', 'In Progress')");
            $stmtC->execute([':soc' => $societyId, ':flat' => $flatNumber]);
            $openComplaintsCount = intval($stmtC->fetchColumn());
        } catch (Exception $e) {
        }

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'chocolate-chimpanzee-235196.hostingersite.com';
        $baseUrl = "{$protocol}://{$host}";

        $complaintAddUrl = "{$baseUrl}/api/v1/complaints/add?society_id={$societyId}&phone_number={$last10}&title={title}&description={description}";
        $noticeAddUrl = "{$baseUrl}/api/v1/notices/add?society_id={$societyId}&phone_number={$last10}&title={title}&content={content}";
        $noticesListUrl = "{$baseUrl}/api/v1/notices?society_id={$societyId}";

        $formattedDues = "₹ " . number_format($pendingDues, 2);

        // Pre-formatted WhatsApp chatbot text message with clean layout
        $rolesStr = implode(', ', $roles);
        $flatsStr = implode(', ', $flats);

        $waText = "🏢 *{$societyName}*\n";
        $waText .= "👋 Welcome, *{$userName}*!\n\n";
        $waText .= "📋 *Your Society Profile:*\n";
        $waText .= "• 👤 *Name:* {$userName}\n";
        $waText .= "• 📱 *Mobile:* {$last10}\n";
        $waText .= "• 🏠 *Flat No:* {$flatsStr}\n";
        $waText .= "• 🎖️ *Role:* {$rolesStr}\n";
        $waText .= "• 💰 *Maintenance Dues:* {$formattedDues}\n";
        if ($openComplaintsCount > 0) {
            $waText .= "• 🛠️ *Active Complaints:* {$openComplaintsCount} in progress\n";
        }
        $waText .= "\n💬 *Reply with a number for service:*\n";
        $waText .= "1️⃣ View Recent Notices\n";
        $waText .= "2️⃣ Register a Complaint\n";
        $waText .= "3️⃣ View Maintenance Bill Details\n";
        $waText .= "4️⃣ Managing Committee Contacts\n";
        if ($isChairman) {
            $waText .= "5️⃣ 📢 Post New Society Notice (Chairman)\n";
        }

        return $this->jsonResponse([
            'status' => 'success',
            'user' => [
                'id' => $userId,
                'name' => $userName,
                'mobile_number' => $last10,
                'email' => $userEmail,
                'is_admin' => $isAdmin
            ],
            'primary_society' => [
                'society_id' => $societyId,
                'society_name' => $societyName,
                'flat_number' => $flatNumber,
                'role' => $role,
                'is_chairman' => $isChairman
            ],
            'flats' => $this->listOfMaps($flats, 'flat_no'),
            'roles' => $this->listOfMaps($roles, 'role'),
            'societies' => $societiesList,
            'financial_summary' => [
                'pending_dues' => $pendingDues,
                'formatted_dues' => $formattedDues,
                'last_bill_status' => $lastBillStatus
            ],
            'complaints_summary' => [
                'open_complaints_count' => $openComplaintsCount
            ],
            'recent_notices' => $recentNotices,
            'available_options' => $isChairman 
                ? ["1. View Notices", "2. Register Complaint", "3. Maintenance Dues", "4. Committee Contacts", "5. Post Notice (Chairman)"]
                : ["1. View Notices", "2. Register Complaint", "3. Maintenance Dues", "4. Committee Contacts"],
            'bot_action_urls' => [
                'complaint_registration_url' => $complaintAddUrl,
                'notice_creation_url' => $noticeAddUrl,
                'notices_list_url' => $noticesListUrl
            ],
            'whatsapp_message' => $waText
        ], 200);
    }

    // GET /api/v1/societies
    public function getSocieties() {
        $societyModel = new Society();
        $societies = $societyModel->getAll();
        return $this->jsonResponse(['status' => 'success', 'data' => $societies]);
    }

    // POST /api/v1/societies/register
    public function registerSociety() {
        $input = $this->getJsonInput();
        $societyModel = new Society();

        if (empty($input['society_name']) || empty($input['registered_address']) || empty($input['pan_number'])) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Society Name, Registered Address, and PAN Number are required.'], 400);
        }

        $societyId = $societyModel->create($input);
        return $this->jsonResponse(['status' => 'success', 'message' => 'Society registered successfully!', 'society_id' => $societyId], 201);
    }

    // GET /api/v1/members?society_id=X
    public function getMembers() {
        $societyId = intval($_GET['society_id'] ?? 1);
        $memberModel = new Member();
        $members = $memberModel->getAll($societyId);
        return $this->jsonResponse(['status' => 'success', 'society_id' => $societyId, 'data' => $members]);
    }

    // POST /api/v1/members/add
    public function addMember() {
        $input = $this->getJsonInput();
        $memberModel = new Member();

        if (empty($input['flat_number']) || empty($input['owner_name']) || empty($input['owner_phone'])) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Flat Number, Owner Name, and Owner Phone are required.'], 400);
        }

        $memberId = $memberModel->create($input);
        return $this->jsonResponse(['status' => 'success', 'message' => 'Member added successfully!', 'member_id' => $memberId], 201);
    }

    // POST /api/v1/members/update-role
    public function updateMemberRole() {
        $input = $this->getJsonInput();
        $memberId = intval($input['member_id'] ?? 0);
        $role = trim($input['committee_role'] ?? 'Resident');

        if ($memberId <= 0) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid member_id is required.'], 400);
        }

        $memberModel = new Member();
        $memberModel->updateCommitteeRole($memberId, $role);
        return $this->jsonResponse(['status' => 'success', 'message' => "User role updated successfully to '{$role}'"]);
    }

    // GET /api/v1/notices?society_id=X
    public function getNotices() {
        $societyId = intval($_GET['society_id'] ?? 1);
        $noticeModel = new Notice();
        $notices = $noticeModel->getAll($societyId);
        return $this->jsonResponse(['status' => 'success', 'society_id' => $societyId, 'data' => $notices]);
    }

    // GET / POST /api/v1/notices/add & /api/v1/notices/create
    public function addNotice() {
        $input = $this->getJsonInput();
        $societyId = intval($input['society_id'] ?? 1);
        $userPhone = trim($input['phone_number'] ?? $input['phone'] ?? $input['user_phone'] ?? $input['mobile_number'] ?? $input['mobile'] ?? '');
        $userId = intval($input['user_id'] ?? 0);
        $isAdmin = !empty($input['is_admin']);
        $isChairmanOverride = (!empty($input['is_chairman']) || (isset($input['role']) && strtolower($input['role']) === 'chairman'));

        // Chairman Validation
        $memberModel = new Member();
        $member = null;
        if (!empty($userPhone)) {
            $member = $memberModel->getMemberByPhoneAndSociety($userPhone, $societyId);
        } else if ($userId > 0) {
            $userModel = new User();
            $u = $userModel->findById($userId);
            if ($u && !empty($u['mobile_number'])) {
                $member = $memberModel->getMemberByPhoneAndSociety($u['mobile_number'], $societyId);
            }
        }

        $userRole = $member['committee_role'] ?? ($isChairmanOverride ? 'Chairman' : 'Resident');
        $isChairman = ($userRole === 'Chairman' || $isChairmanOverride);

        if (!$isAdmin && !$isChairman) {
            return $this->jsonResponse([
                'status' => 'error',
                'message' => 'Permission Denied: Only the Chairman of this society can create notices.',
                'your_role' => $userRole,
                'society_id' => $societyId
            ], 403);
        }

        $title = trim($input['title'] ?? $input['subject'] ?? $input['notice_title'] ?? '');
        $content = trim($input['content'] ?? $input['notice_text'] ?? $input['description'] ?? $input['text'] ?? $input['body'] ?? '');
        $category = trim($input['category'] ?? 'General');
        $isUrgent = !empty($input['is_urgent']) ? 1 : 0;
        $noticeDate = trim($input['notice_date'] ?? date('Y-m-d'));

        if (empty($title) || empty($content)) {
            return $this->jsonResponse([
                'status' => 'error',
                'message' => 'Title and Content are required to create a notice.'
            ], 400);
        }

        $noticeModel = new Notice();
        $noticeId = $noticeModel->create([
            'society_id' => $societyId,
            'created_by_user_id' => $member['user_id'] ?? $userId ?: null,
            'notice_date' => $noticeDate,
            'title' => $title,
            'category' => $category,
            'is_urgent' => $isUrgent,
            'content' => $content
        ]);

        return $this->jsonResponse([
            'status' => 'success',
            'message' => 'Notice created and published successfully to database!',
            'notice_id' => $noticeId,
            'notice' => [
                'id' => $noticeId,
                'society_id' => $societyId,
                'title' => $title,
                'category' => $category,
                'is_urgent' => $isUrgent,
                'notice_date' => $noticeDate,
                'content' => $content,
                'created_by_role' => $userRole
            ]
        ], 201);
    }

    // GET /api/v1/complaints?society_id=X
    public function getComplaints() {
        $societyId = intval($_GET['society_id'] ?? 1);
        $complaintModel = new Complaint();
        $complaints = $complaintModel->getAll($societyId);
        return $this->jsonResponse(['status' => 'success', 'society_id' => $societyId, 'data' => $complaints]);
    }

    // GET / POST /api/v1/complaints/add & /api/v1/complaints/create
    public function addComplaint() {
        $input = $this->getJsonInput();
        $societyId = intval($input['society_id'] ?? 1);
        $userPhone = trim($input['phone_number'] ?? $input['phone'] ?? $input['user_phone'] ?? $input['mobile_number'] ?? $input['mobile'] ?? '');
        $userId = intval($input['user_id'] ?? 0);

        $memberModel = new Member();
        $member = null;
        if (!empty($userPhone)) {
            $member = $memberModel->getMemberByPhoneAndSociety($userPhone, $societyId);
        } else if ($userId > 0) {
            $userModel = new User();
            $u = $userModel->findById($userId);
            if ($u && !empty($u['mobile_number'])) {
                $member = $memberModel->getMemberByPhoneAndSociety($u['mobile_number'], $societyId);
            }
        }

        $title = trim($input['title'] ?? $input['subject'] ?? $input['issue'] ?? $input['complaint_title'] ?? '');
        $description = trim($input['description'] ?? $input['content'] ?? $input['complaint_text'] ?? $input['details'] ?? $input['text'] ?? '');
        $category = trim($input['category'] ?? 'General');

        if (empty($title) || empty($description)) {
            return $this->jsonResponse([
                'status' => 'error',
                'message' => 'Title and Description are required to lodge a complaint.'
            ], 400);
        }

        $memberId = $member['id'] ?? 1;
        $flatNumber = $member['flat_number'] ?? $input['flat_number'] ?? 'N/A';

        $complaintModel = new Complaint();
        $complaintId = $complaintModel->create([
            'society_id' => $societyId,
            'member_id' => $memberId,
            'flat_number' => $flatNumber,
            'title' => $title,
            'category' => $category,
            'description' => $description
        ]);

        return $this->jsonResponse([
            'status' => 'success',
            'message' => 'Complaint lodged successfully and uploaded to database!',
            'complaint_id' => $complaintId,
            'complaint' => [
                'id' => $complaintId,
                'society_id' => $societyId,
                'member_id' => $memberId,
                'flat_number' => $flatNumber,
                'title' => $title,
                'category' => $category,
                'description' => $description,
                'status' => 'Open'
            ]
        ], 201);
    }

    // POST /api/v1/complaints/update-status
    public function updateComplaintStatus() {
        $input = $this->getJsonInput();
        $id = intval($input['complaint_id'] ?? 0);
        $status = trim($input['status'] ?? 'Open');

        if ($id <= 0) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid complaint_id is required.'], 400);
        }

        $complaintModel = new Complaint();
        $complaintModel->updateStatus($id, $status);
        return $this->jsonResponse(['status' => 'success', 'message' => "Complaint status updated to '{$status}'"]);
    }

    // ==================== WHATSAPP CHATBOT FULL WORKFLOW APIS ====================

    private function getApiBaseUrl() {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'chocolate-chimpanzee-235196.hostingersite.com';
        return "{$protocol}://{$host}";
    }

    private function resolveUserContext($input) {
        $userId = intval($input['user_id'] ?? $input['userid'] ?? $input['approver_user_id'] ?? 0);
        $societyId = intval($input['society_id'] ?? $input['societyid'] ?? 1);
        $flatNo = trim($input['flat_no'] ?? $input['flat_number'] ?? '');
        $rawMobile = trim($input['mobile'] ?? $input['mobile_number'] ?? $input['phone_number'] ?? $input['phone'] ?? $input['approver_mobile'] ?? '');
        $rawMobile = str_ireplace('whatsapp:', '', $rawMobile);
        $cleanDigits = preg_replace('/[^0-9]/', '', $rawMobile);
        $last10 = (strlen($cleanDigits) >= 10) ? substr($cleanDigits, -10) : $cleanDigits;

        $userModel = new User();
        $user = null;
        if ($userId > 0) {
            $user = $userModel->findById($userId);
            if ($user && empty($last10)) {
                $mDigits = preg_replace('/[^0-9]/', '', $user['mobile_number'] ?? '');
                $last10 = (strlen($mDigits) >= 10) ? substr($mDigits, -10) : $mDigits;
            }
        }
        if (!$user && !empty($last10)) {
            $user = $userModel->findByMobile($last10);
            if ($user) $userId = intval($user['id']);
        }

        $memberModel = new Member();
        $member = null;
        if (!empty($last10)) {
            $member = $memberModel->getMemberByPhoneAndSociety($last10, $societyId);
        }
        if (!$member && $userId > 0) {
            $stmt = $userModel->getDb()->prepare("SELECT * FROM members WHERE society_id = :soc AND user_id = :uid LIMIT 1");
            $stmt->execute([':soc' => $societyId, ':uid' => $userId]);
            $member = $stmt->fetch();
        }

        $role = trim($input['role'] ?? ($member['committee_role'] ?? 'Resident'));
        if (empty($role)) $role = 'Resident';
        $isAdmin = !empty($user['is_admin']);
        $roleLower = strtolower($role);
        $isAuthority = $isAdmin || (
            strpos($roleLower, 'chairman') !== false ||
            strpos($roleLower, 'secretary') !== false ||
            strpos($roleLower, 'treasurer') !== false
        );

        return [
            'user_id' => $userId,
            'name' => $user['name'] ?? ($member['owner_name'] ?? 'Resident'),
            'mobile' => $last10,
            'is_admin' => $isAdmin,
            'society_id' => $societyId,
            'member_id' => $member['id'] ?? null,
            'flat_number' => !empty($flatNo) ? $flatNo : ($member['flat_number'] ?? 'N/A'),
            'role' => $role,
            'is_authority' => $isAuthority
        ];
    }

    private function saveUploadedProofOrMedia($fileKey, $subDir, $prefix, $allowedExts, $base64OrUrl = null) {
        $uploadDir = __DIR__ . '/../public/uploads/' . $subDir;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
            $origName = basename($_FILES[$fileKey]['name']);
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts)) {
                return ['error' => 'Invalid file format. Allowed: ' . implode(', ', $allowedExts)];
            }
            $safeName = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . '/' . $safeName)) {
                return ['path' => "uploads/{$subDir}/{$safeName}", 'name' => $origName];
            }
        }

        if (!empty($base64OrUrl) && is_string($base64OrUrl)) {
            if (preg_match('/^https?:\/\//i', $base64OrUrl)) {
                return ['path' => $base64OrUrl, 'name' => basename(parse_url($base64OrUrl, PHP_URL_PATH) ?: 'attachment')];
            }
            if (preg_match('/^data:([a-zA-Z0-9\/+]+);base64,(.+)$/', $base64OrUrl, $m)) {
                $mime = strtolower($m[1]);
                $ext = ($mime === 'application/pdf') ? 'pdf' : (strpos($mime, 'png') !== false ? 'png' : 'jpg');
                if (in_array($ext, $allowedExts)) {
                    $bin = base64_decode($m[2]);
                    if ($bin !== false) {
                        $safeName = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        file_put_contents($uploadDir . '/' . $safeName, $bin);
                        return ['path' => "uploads/{$subDir}/{$safeName}", 'name' => $safeName];
                    }
                }
            }
        }

        return null;
    }

    // 1. GET /api/v1/whatsapp/options?user_id=X&society_id=Y&role=Z
    public function whatsappGetRoleOptions() {
        $input = $this->getJsonInput();
        $ctx = $this->resolveUserContext($input);
        $baseUrl = $this->getApiBaseUrl();

        $options = [
            ['id' => 1, 'key' => 'register_complaint', 'option' => 'Register Complaint', 'api_url' => "{$baseUrl}/api/v1/whatsapp/complaints/register"],
            ['id' => 2, 'key' => 'pay_maintenance', 'option' => 'Pay Maintenance', 'api_url' => "{$baseUrl}/api/v1/whatsapp/payments/options"],
            ['id' => 3, 'key' => 'view_notices', 'option' => 'View Notices', 'api_url' => "{$baseUrl}/api/v1/whatsapp/notices/deliver?society_id={$ctx['society_id']}"]
        ];

        if ($ctx['is_authority']) {
            $options[] = ['id' => 4, 'key' => 'upload_notice_pdf', 'option' => 'Upload Notice (PDF)', 'api_url' => "{$baseUrl}/api/v1/whatsapp/notices/upload"];
            $options[] = ['id' => 5, 'key' => 'view_complaints', 'option' => 'View Complaints', 'api_url' => "{$baseUrl}/api/v1/complaints?society_id={$ctx['society_id']}"];
            $options[] = ['id' => 6, 'key' => 'approve_payments', 'option' => 'View & Approve Payments', 'api_url' => "{$baseUrl}/api/v1/whatsapp/payments/transactions?society_id={$ctx['society_id']}&status=Pending"];
        }

        $msg = "👋 Hello *{$ctx['name']}* (Flat: *{$ctx['flat_number']}* | Role: *{$ctx['role']}*)\n\nPlease choose an option:\n";
        foreach ($options as $opt) {
            $msg .= "{$opt['id']}️⃣ {$opt['option']}\n";
        }

        return $this->jsonResponse([
            'status' => 'success',
            'user_id' => $ctx['user_id'],
            'society_id' => $ctx['society_id'],
            'flat_number' => $ctx['flat_number'],
            'role' => $ctx['role'],
            'is_authority' => $ctx['is_authority'],
            'options' => $options,
            'whatsapp_message' => $msg
        ]);
    }

    // 2. POST /api/v1/whatsapp/notices/upload (Secretary / Chairman / Treasurer / Admin)
    public function whatsappUploadNoticePdf() {
        $input = $this->getJsonInput();
        $ctx = $this->resolveUserContext($input);

        if (!$ctx['is_authority']) {
            return $this->jsonResponse([
                'status' => 'error',
                'message' => 'Permission Denied: Only Secretary, Chairman, Treasurer, or Admin can upload notices.'
            ], 403);
        }

        $title = trim($input['title'] ?? 'Official Society Notice');
        $content = trim($input['content'] ?? 'Please find the attached official society notice PDF.');
        $category = trim($input['category'] ?? 'General');
        $isUrgent = !empty($input['is_urgent']) ? 1 : 0;

        $saved = $this->saveUploadedProofOrMedia(
            'notice_pdf',
            'notices',
            'notice_' . $ctx['society_id'],
            ['pdf'],
            $input['pdf_url'] ?? $input['pdf_base64'] ?? null
        );

        if (isset($saved['error'])) {
            return $this->jsonResponse(['status' => 'error', 'message' => $saved['error']], 400);
        }
        if (!$saved) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Please upload notice_pdf file (or pass pdf_url / pdf_base64).'], 400);
        }

        $noticeModel = new Notice();
        $noticeId = $noticeModel->create([
            'society_id' => $ctx['society_id'],
            'created_by_user_id' => $ctx['user_id'] ?: null,
            'notice_date' => $input['notice_date'] ?? date('Y-m-d'),
            'title' => $title,
            'category' => $category,
            'is_urgent' => $isUrgent,
            'content' => $content,
            'pdf_path' => $saved['path'],
            'pdf_name' => $saved['name']
        ]);

        $baseUrl = $this->getApiBaseUrl();
        $pdfUrl = (strpos($saved['path'], 'http') === 0) ? $saved['path'] : "{$baseUrl}/" . ltrim($saved['path'], '/');

        return $this->jsonResponse([
            'status' => 'success',
            'message' => 'Notice PDF uploaded and published successfully!',
            'notice_id' => intval($noticeId),
            'society_id' => $ctx['society_id'],
            'title' => $title,
            'pdf_url' => $pdfUrl,
            'deliver_to_residents_url' => "{$baseUrl}/api/v1/whatsapp/notices/deliver?society_id={$ctx['society_id']}&notice_id={$noticeId}"
        ], 201);
    }

    // 3. GET /api/v1/whatsapp/notices/deliver?society_id=X&notice_id=Y
    public function whatsappDeliverNoticePdf() {
        $societyId = intval($_GET['society_id'] ?? 1);
        $noticeId = intval($_GET['notice_id'] ?? 0);
        $noticeModel = new Notice();

        $notice = null;
        if ($noticeId > 0) {
            $notice = $noticeModel->findById($noticeId, $societyId);
        } else {
            $all = $noticeModel->getAll($societyId);
            if (!empty($all)) $notice = $all[0];
        }

        if (!$notice) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'No notice found for this society.'], 404);
        }

        $baseUrl = $this->getApiBaseUrl();
        $pdfUrl = '';
        if (!empty($notice['pdf_path'])) {
            $pdfUrl = (strpos($notice['pdf_path'], 'http') === 0) ? $notice['pdf_path'] : "{$baseUrl}/" . ltrim($notice['pdf_path'], '/');
        }

        $memberModel = new Member();
        $members = $memberModel->getAll($societyId);
        $residents = [];
        $seenPhones = [];
        foreach ($members as $m) {
            $phone = preg_replace('/[^0-9]/', '', $m['owner_phone'] ?? '');
            if (strlen($phone) >= 10) {
                $phone10 = substr($phone, -10);
                if (!isset($seenPhones[$phone10])) {
                    $seenPhones[$phone10] = true;
                    $residents[] = [
                        'member_id' => intval($m['id']),
                        'name' => $m['owner_name'] ?? 'Resident',
                        'flat_number' => $m['flat_number'] ?? '',
                        'mobile_number' => $phone10
                    ];
                }
            }
        }

        $waMsg = "📢 *Society Notice: {$notice['title']}*\n";
        $waMsg .= "📅 Date: " . ($notice['notice_date'] ?? date('Y-m-d')) . "\n\n";
        $waMsg .= ($notice['content'] ?? '') . "\n";
        if ($pdfUrl) {
            $waMsg .= "\n📄 *Notice PDF:* {$pdfUrl}";
        }

        return $this->jsonResponse([
            'status' => 'success',
            'society_id' => $societyId,
            'notice' => [
                'id' => intval($notice['id']),
                'title' => $notice['title'],
                'category' => $notice['category'] ?? 'General',
                'notice_date' => $notice['notice_date'],
                'content' => $notice['content'],
                'pdf_url' => $pdfUrl
            ],
            'pdf_url' => $pdfUrl,
            'residents_count' => count($residents),
            'residents' => $residents,
            'whatsapp_message' => $waMsg
        ]);
    }

    // 4. POST /api/v1/whatsapp/complaints/register (Title, Description, Multiple Images)
    public function whatsappRegisterComplaint() {
        $input = $this->getJsonInput();
        $ctx = $this->resolveUserContext($input);

        $title = trim($input['title'] ?? $input['subject'] ?? '');
        $description = trim($input['description'] ?? $input['details'] ?? '');
        $category = trim($input['category'] ?? 'General');

        if (empty($title) || empty($description)) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Title and Description are required.'], 400);
        }

        $savedImages = [];
        $uploadDir = __DIR__ . '/../public/uploads/complaints';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        // A. Handle images[] array upload
        if (!empty($_FILES['images']['name']) && is_array($_FILES['images']['name'])) {
            foreach ($_FILES['images']['name'] as $idx => $origName) {
                if (($_FILES['images']['error'][$idx] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExts)) continue;
                $safeName = 'cmp_' . $ctx['society_id'] . '_' . time() . '_' . $idx . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                if (move_uploaded_file($_FILES['images']['tmp_name'][$idx], $uploadDir . '/' . $safeName)) {
                    $savedImages[] = 'uploads/complaints/' . $safeName;
                }
            }
        }

        // B. Handle single keys: image, image_1, image_2, image_3, image_4, image_5
        foreach (['image', 'image_1', 'image_2', 'image_3', 'image_4', 'image_5'] as $key) {
            if (isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK) {
                $res = $this->saveUploadedProofOrMedia($key, 'complaints', 'cmp_' . $ctx['society_id'], $allowedExts);
                if ($res && !empty($res['path'])) $savedImages[] = $res['path'];
            }
        }

        // C. Handle JSON image_urls or images array of URLs/base64
        $urlInputs = $input['image_urls'] ?? $input['images'] ?? [];
        if (is_string($urlInputs)) {
            $decoded = json_decode($urlInputs, true);
            $urlInputs = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $urlInputs)));
        }
        if (is_array($urlInputs)) {
            foreach ($urlInputs as $u) {
                $res = $this->saveUploadedProofOrMedia('__none__', 'complaints', 'cmp_' . $ctx['society_id'], $allowedExts, $u);
                if ($res && !empty($res['path'])) $savedImages[] = $res['path'];
            }
        }

        $complaintModel = new Complaint();
        $complaintId = $complaintModel->create([
            'society_id' => $ctx['society_id'],
            'member_id' => $ctx['member_id'] ?? 1,
            'flat_number' => $ctx['flat_number'],
            'title' => $title,
            'category' => $category,
            'description' => $description,
            'images_json' => !empty($savedImages) ? json_encode($savedImages) : null
        ]);

        $baseUrl = $this->getApiBaseUrl();
        $imageMaps = array_map(function($p) use ($baseUrl) {
            $url = (strpos($p, 'http') === 0) ? $p : "{$baseUrl}/" . ltrim($p, '/');
            return ['image_url' => $url];
        }, $savedImages);

        return $this->jsonResponse([
            'status' => 'success',
            'message' => 'Complaint registered successfully!',
            'complaint_id' => intval($complaintId),
            'flat_number' => $ctx['flat_number'],
            'title' => $title,
            'description' => $description,
            'images_count' => count($imageMaps),
            'images' => $imageMaps,
            'send_to_authorities_url' => "{$baseUrl}/api/v1/whatsapp/complaints/send-to-authorities?society_id={$ctx['society_id']}&complaint_id={$complaintId}"
        ], 201);
    }

    // 5. GET /api/v1/whatsapp/complaints/send-to-authorities?society_id=X&complaint_id=Y
    public function whatsappSendComplaintToAuthorities() {
        $societyId = intval($_GET['society_id'] ?? 1);
        $complaintId = intval($_GET['complaint_id'] ?? 0);
        $complaintModel = new Complaint();

        $complaint = null;
        if ($complaintId > 0) {
            $complaint = $complaintModel->findById($complaintId, $societyId);
        } else {
            $all = $complaintModel->getAll($societyId);
            if (!empty($all)) $complaint = $all[0];
        }

        if (!$complaint) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Complaint not found.'], 404);
        }

        $memberModel = new Member();
        $committee = $memberModel->getCommitteeMembers($societyId);
        $authorities = [];
        foreach ($committee as $m) {
            $r = strtolower($m['committee_role'] ?? '');
            if (strpos($r, 'chairman') !== false || strpos($r, 'secretary') !== false || strpos($r, 'treasurer') !== false) {
                $phone = preg_replace('/[^0-9]/', '', $m['owner_phone'] ?? '');
                $authorities[] = [
                    'member_id' => intval($m['id']),
                    'name' => $m['owner_name'] ?? 'Committee',
                    'role' => $m['committee_role'],
                    'flat_number' => $m['flat_number'] ?? '',
                    'mobile_number' => (strlen($phone) >= 10) ? substr($phone, -10) : $phone
                ];
            }
        }

        $baseUrl = $this->getApiBaseUrl();
        $rawImgs = json_decode($complaint['images_json'] ?? '[]', true);
        $imageMaps = [];
        if (is_array($rawImgs)) {
            foreach ($rawImgs as $p) {
                $url = (strpos($p, 'http') === 0) ? $p : "{$baseUrl}/" . ltrim($p, '/');
                $imageMaps[] = ['image_url' => $url];
            }
        }

        $waMsg = "🛠️ *New Resident Complaint (#{$complaint['id']})*\n";
        $waMsg .= "• 🏠 *Flat:* {$complaint['flat_number']}\n";
        $waMsg .= "• 👤 *Resident:* " . ($complaint['owner_name'] ?? 'Resident') . "\n";
        $waMsg .= "• 📌 *Title:* {$complaint['title']}\n";
        $waMsg .= "• 📝 *Description:* {$complaint['description']}\n";
        if (!empty($imageMaps)) {
            $waMsg .= "• 🖼️ *Attached Photos:* " . count($imageMaps) . "\n";
            foreach ($imageMaps as $idx => $im) {
                $waMsg .= "   " . ($idx + 1) . ". {$im['image_url']}\n";
            }
        }

        return $this->jsonResponse([
            'status' => 'success',
            'society_id' => $societyId,
            'complaint' => [
                'id' => intval($complaint['id']),
                'flat_number' => $complaint['flat_number'],
                'owner_name' => $complaint['owner_name'] ?? 'Resident',
                'title' => $complaint['title'],
                'category' => $complaint['category'] ?? 'General',
                'description' => $complaint['description'],
                'status' => $complaint['status'] ?? 'Open',
                'images' => $imageMaps
            ],
            'authorities' => $authorities,
            'whatsapp_message' => $waMsg
        ]);
    }

    // 6. GET /api/v1/whatsapp/payments/options
    public function whatsappPaymentOptions() {
        $baseUrl = $this->getApiBaseUrl();
        $options = [
            ['id' => 1, 'option' => 'Cash', 'requires_api' => false, 'note' => 'Hand over cash to Chairman/Secretary/Treasurer; they will approve in software.'],
            ['id' => 2, 'option' => 'Cheque', 'requires_api' => true, 'api_url' => "{$baseUrl}/api/v1/whatsapp/payments/cheque"],
            ['id' => 3, 'option' => 'UPI', 'requires_api' => true, 'qr_api_url' => "{$baseUrl}/api/v1/whatsapp/payments/upi-qr", 'proof_api_url' => "{$baseUrl}/api/v1/whatsapp/payments/upi-proof"],
            ['id' => 4, 'option' => 'Bank Transfer', 'requires_api' => true, 'bank_details_api_url' => "{$baseUrl}/api/v1/whatsapp/payments/bank-details", 'proof_api_url' => "{$baseUrl}/api/v1/whatsapp/payments/bank-proof"]
        ];

        $msg = "💳 *Choose Maintenance Payment Method:*\n\n";
        $msg .= "1️⃣ Cash (Pay directly to Chairman/Secretary/Treasurer)\n";
        $msg .= "2️⃣ Cheque (Submit Cheque No.)\n";
        $msg .= "3️⃣ UPI (Scan QR & upload screenshot)\n";
        $msg .= "4️⃣ Bank Transfer (Get bank details & upload screenshot)";

        return $this->jsonResponse([
            'status' => 'success',
            'options' => $options,
            'whatsapp_message' => $msg
        ]);
    }

    // 7. POST /api/v1/whatsapp/payments/cheque
    public function whatsappSubmitChequePayment() {
        $input = $this->getJsonInput();
        $ctx = $this->resolveUserContext($input);

        $amount = floatval($input['amount'] ?? 0);
        $chequeNumber = trim($input['cheque_number'] ?? $input['reference_no'] ?? '');
        $chequeBank = trim($input['cheque_bank'] ?? '');
        $ownerName = trim($input['owner_name'] ?? $ctx['name']);

        if ($amount <= 0 || empty($chequeNumber)) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid amount and cheque_number are required.'], 400);
        }

        $paymentModel = new Payment();
        $receiptNo = $paymentModel->create([
            'society_id' => $ctx['society_id'],
            'bill_id' => !empty($input['bill_id']) ? intval($input['bill_id']) : null,
            'user_id' => $ctx['user_id'] ?: null,
            'flat_number' => $ctx['flat_number'],
            'owner_name' => $ownerName,
            'amount' => $amount,
            'payment_mode' => 'Cheque',
            'payment_date' => $input['payment_date'] ?? date('Y-m-d'),
            'reference_no' => $chequeNumber,
            'cheque_number' => $chequeNumber,
            'cheque_bank' => $chequeBank,
            'notes' => $input['notes'] ?? null,
            'status' => 'Pending'
        ]);

        return $this->jsonResponse([
            'status' => 'success',
            'message' => 'Cheque payment submitted! Pending clearance & approval by Chairman/Secretary/Treasurer.',
            'receipt_number' => $receiptNo,
            'flat_number' => $ctx['flat_number'],
            'amount' => $amount,
            'cheque_number' => $chequeNumber,
            'payment_status' => 'Pending Clearance',
            'whatsapp_message' => "🧾 *Cheque Payment Submitted*\n• Receipt Ref: *{$receiptNo}*\n• Flat: *{$ctx['flat_number']}*\n• Cheque No: *{$chequeNumber}*\n• Amount: *₹ " . number_format($amount, 2) . "*\n• Status: *Pending Clearance* (Chairman/Secretary/Treasurer will approve once cleared)"
        ], 201);
    }

    // 8. GET /api/v1/whatsapp/payments/upi-qr?society_id=X&flat_number=Y&amount=Z
    public function whatsappGetUpiQr() {
        $societyId = intval($_GET['society_id'] ?? 1);
        $flatNumber = trim($_GET['flat_number'] ?? 'Flat');
        $amount = floatval($_GET['amount'] ?? 0);

        $societyModel = new Society();
        $society = $societyModel->findById($societyId);
        $socName = $society['name'] ?? 'Meridian Heights CHS';
        $upiId = 'maulikdawda1818@oksbi';

        $upiUri = "upi://pay?pa={$upiId}&pn=" . rawurlencode($socName) . "&cu=INR&tn=" . rawurlencode("Maintenance-{$flatNumber}");
        if ($amount > 0) {
            $upiUri .= "&am=" . number_format($amount, 2, '.', '');
        }
        $qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=" . rawurlencode($upiUri);

        $msg = "📱 *Pay Maintenance via UPI*\n\n";
        $msg .= "• 🏢 Society: *{$socName}*\n";
        $msg .= "• 🏠 Flat: *{$flatNumber}*\n";
        if ($amount > 0) $msg .= "• 💰 Amount: *₹ " . number_format($amount, 2) . "*\n";
        $msg .= "• 🆔 UPI ID: *{$upiId}*\n\n";
        $msg .= "Scan the QR code above and reply with your *payment screenshot* to submit for approval.";

        return $this->jsonResponse([
            'status' => 'success',
            'society_id' => $societyId,
            'society_name' => $socName,
            'upi_id' => $upiId,
            'upi_uri' => $upiUri,
            'qr_image_url' => $qrImageUrl,
            'whatsapp_message' => $msg
        ]);
    }

    // 9. POST /api/v1/whatsapp/payments/upi-proof
    public function whatsappSubmitUpiProof() {
        $input = $this->getJsonInput();
        $ctx = $this->resolveUserContext($input);
        $amount = floatval($input['amount'] ?? 0);

        if ($amount <= 0) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid payment amount is required.'], 400);
        }

        $saved = $this->saveUploadedProofOrMedia(
            'proof_image',
            'payments',
            'upi_' . $ctx['society_id'],
            ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
            $input['proof_url'] ?? $input['proof_base64'] ?? $input['image_url'] ?? null
        );

        if (isset($saved['error'])) {
            return $this->jsonResponse(['status' => 'error', 'message' => $saved['error']], 400);
        }
        if (!$saved) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Please upload proof_image (or pass proof_url / proof_base64).'], 400);
        }

        $paymentModel = new Payment();
        $receiptNo = $paymentModel->create([
            'society_id' => $ctx['society_id'],
            'bill_id' => !empty($input['bill_id']) ? intval($input['bill_id']) : null,
            'user_id' => $ctx['user_id'] ?: null,
            'flat_number' => $ctx['flat_number'],
            'owner_name' => trim($input['owner_name'] ?? $ctx['name']),
            'amount' => $amount,
            'payment_mode' => 'UPI',
            'payment_date' => $input['payment_date'] ?? date('Y-m-d'),
            'reference_no' => $input['reference_no'] ?? null,
            'upi_id' => 'maulikdawda1818@oksbi',
            'proof_image_path' => $saved['path'],
            'notes' => $input['notes'] ?? null,
            'status' => 'Pending'
        ]);

        $baseUrl = $this->getApiBaseUrl();
        $proofUrl = (strpos($saved['path'], 'http') === 0) ? $saved['path'] : "{$baseUrl}/" . ltrim($saved['path'], '/');

        return $this->jsonResponse([
            'status' => 'success',
            'message' => 'UPI payment proof uploaded! Pending approval by Chairman/Secretary/Treasurer.',
            'receipt_number' => $receiptNo,
            'flat_number' => $ctx['flat_number'],
            'amount' => $amount,
            'proof_url' => $proofUrl,
            'payment_status' => 'Pending Approval'
        ], 201);
    }

    // 10. GET /api/v1/whatsapp/payments/bank-details?society_id=X
    public function whatsappGetBankDetails() {
        $societyId = intval($_GET['society_id'] ?? 1);
        $societyModel = new Society();
        $society = $societyModel->findById($societyId);

        $socName = $society['name'] ?? 'Meridian Heights CHS';
        $bankName = $society['bank_name'] ?? 'HDFC Bank Ltd.';
        $accountNumber = $society['account_number'] ?? 'Not configured';

        $msg = "🏦 *Society Bank Transfer Details*\n\n";
        $msg .= "• 🏢 *Account Name:* {$socName}\n";
        $msg .= "• 🏦 *Bank Name:* {$bankName}\n";
        $msg .= "• 🔢 *Account Number:* {$accountNumber}\n\n";
        $msg .= "Please complete your NEFT/IMPS/RTGS transfer and upload the *payment screenshot* to submit for approval.";

        return $this->jsonResponse([
            'status' => 'success',
            'society_id' => $societyId,
            'account_holder_name' => $socName,
            'bank_name' => $bankName,
            'account_number' => $accountNumber,
            'whatsapp_message' => $msg
        ]);
    }

    // 11. POST /api/v1/whatsapp/payments/bank-proof
    public function whatsappSubmitBankProof() {
        $input = $this->getJsonInput();
        $ctx = $this->resolveUserContext($input);
        $amount = floatval($input['amount'] ?? 0);

        if ($amount <= 0) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid payment amount is required.'], 400);
        }

        $saved = $this->saveUploadedProofOrMedia(
            'proof_image',
            'payments',
            'bank_' . $ctx['society_id'],
            ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
            $input['proof_url'] ?? $input['proof_base64'] ?? $input['image_url'] ?? null
        );

        if (isset($saved['error'])) {
            return $this->jsonResponse(['status' => 'error', 'message' => $saved['error']], 400);
        }
        if (!$saved) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Please upload proof_image (or pass proof_url / proof_base64).'], 400);
        }

        $paymentModel = new Payment();
        $receiptNo = $paymentModel->create([
            'society_id' => $ctx['society_id'],
            'bill_id' => !empty($input['bill_id']) ? intval($input['bill_id']) : null,
            'user_id' => $ctx['user_id'] ?: null,
            'flat_number' => $ctx['flat_number'],
            'owner_name' => trim($input['owner_name'] ?? $ctx['name']),
            'amount' => $amount,
            'payment_mode' => 'Bank Transfer',
            'payment_date' => $input['payment_date'] ?? date('Y-m-d'),
            'reference_no' => $input['reference_no'] ?? null,
            'proof_image_path' => $saved['path'],
            'notes' => $input['notes'] ?? null,
            'status' => 'Pending'
        ]);

        $baseUrl = $this->getApiBaseUrl();
        $proofUrl = (strpos($saved['path'], 'http') === 0) ? $saved['path'] : "{$baseUrl}/" . ltrim($saved['path'], '/');

        return $this->jsonResponse([
            'status' => 'success',
            'message' => 'Bank Transfer proof uploaded! Pending approval by Chairman/Secretary/Treasurer.',
            'receipt_number' => $receiptNo,
            'flat_number' => $ctx['flat_number'],
            'amount' => $amount,
            'proof_url' => $proofUrl,
            'payment_status' => 'Pending Approval'
        ], 201);
    }

    // 12. GET /api/v1/whatsapp/payments/transactions?society_id=X&status=Pending
    public function whatsappGetTransactions() {
        $societyId = intval($_GET['society_id'] ?? 1);
        $statusFilter = trim($_GET['status'] ?? 'all');

        $paymentModel = new Payment();
        $all = $paymentModel->getAll($societyId);
        $baseUrl = $this->getApiBaseUrl();

        $transactions = [];
        foreach ($all as $p) {
            if (strtolower($statusFilter) !== 'all' && strtolower($p['status'] ?? '') !== strtolower($statusFilter)) {
                continue;
            }
            $proofUrl = '';
            if (!empty($p['proof_image_path'])) {
                $proofUrl = (strpos($p['proof_image_path'], 'http') === 0) ? $p['proof_image_path'] : "{$baseUrl}/" . ltrim($p['proof_image_path'], '/');
            }
            $transactions[] = [
                'payment_id' => intval($p['id']),
                'receipt_number' => $p['receipt_number'],
                'flat_number' => $p['flat_number'],
                'owner_name' => $p['owner_name'],
                'amount' => floatval($p['amount']),
                'payment_mode' => $p['payment_mode'],
                'payment_date' => $p['payment_date'],
                'cheque_number' => $p['cheque_number'] ?? '',
                'reference_no' => $p['reference_no'] ?? '',
                'proof_url' => $proofUrl,
                'status' => $p['status'],
                'approved_by_name' => $p['approved_by_name'] ?? '',
                'approve_api_url' => "{$baseUrl}/api/v1/whatsapp/payments/approve"
            ];
        }

        return $this->jsonResponse([
            'status' => 'success',
            'society_id' => $societyId,
            'count' => count($transactions),
            'transactions' => $transactions
        ]);
    }

    // 13. POST /api/v1/whatsapp/payments/approve
    public function whatsappApproveTransaction() {
        $input = $this->getJsonInput();
        $ctx = $this->resolveUserContext($input);

        if (!$ctx['is_authority']) {
            return $this->jsonResponse([
                'status' => 'error',
                'message' => 'Permission Denied: Only Chairman, Secretary, Treasurer, or Admin can approve payments.'
            ], 403);
        }

        $paymentId = intval($input['payment_id'] ?? $input['id'] ?? 0);
        if ($paymentId <= 0) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid payment_id is required.'], 400);
        }

        $paymentModel = new Payment();
        $ok = $paymentModel->approve($paymentId, $ctx['society_id'], [
            'user_id' => $ctx['user_id'] ?: null,
            'name' => $ctx['name'],
            'role' => $ctx['role']
        ]);

        if (!$ok) {
            return $this->jsonResponse(['status' => 'error', 'message' => "Payment ID {$paymentId} not found in society {$ctx['society_id']}."], 404);
        }

        $baseUrl = $this->getApiBaseUrl();
        return $this->jsonResponse([
            'status' => 'success',
            'message' => 'Payment approved and marked as Paid!',
            'payment_id' => $paymentId,
            'approved_by' => $ctx['name'],
            'approved_role' => $ctx['role'],
            'approved_message_url' => "{$baseUrl}/api/v1/whatsapp/payments/approved-message?payment_id={$paymentId}&society_id={$ctx['society_id']}"
        ]);
    }

    // 14. GET /api/v1/whatsapp/payments/approved-message?payment_id=X&society_id=Y
    public function whatsappGetApprovedMessage() {
        $paymentId = intval($_GET['payment_id'] ?? $_GET['id'] ?? 0);
        $societyId = intval($_GET['society_id'] ?? 1);

        if ($paymentId <= 0) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Valid payment_id is required.'], 400);
        }

        $paymentModel = new Payment();
        $payment = $paymentModel->findById($paymentId, $societyId);
        if (!$payment) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Payment record not found.'], 404);
        }

        $residentMobile = '';
        $userModel = new User();
        if (!empty($payment['user_id'])) {
            $u = $userModel->findById($payment['user_id']);
            if ($u) $residentMobile = $u['mobile_number'] ?? '';
        }
        if (empty($residentMobile)) {
            $stmtM = $userModel->getDb()->prepare("SELECT owner_phone FROM members WHERE society_id = :soc AND flat_number = :flat LIMIT 1");
            $stmtM->execute([':soc' => $societyId, ':flat' => $payment['flat_number']]);
            $residentMobile = $stmtM->fetchColumn() ?: '';
        }
        $cleanM = preg_replace('/[^0-9]/', '', $residentMobile);
        if (strlen($cleanM) >= 10) $cleanM = substr($cleanM, -10);

        $amtStr = number_format(floatval($payment['amount']), 2);
        $approver = $payment['approved_by_name'] ?: 'Society Committee';
        $approverRole = $payment['approved_by_role'] ?: 'Authority';

        $waMsg = "✅ *Maintenance Payment Approved!*\n\n";
        $waMsg .= "Dear *{$payment['owner_name']}*,\n";
        $waMsg .= "Your maintenance payment has been verified and approved.\n\n";
        $waMsg .= "• 🧾 *Receipt No:* {$payment['receipt_number']}\n";
        $waMsg .= "• 🏠 *Flat No:* {$payment['flat_number']}\n";
        $waMsg .= "• 💳 *Payment Mode:* {$payment['payment_mode']}\n";
        $waMsg .= "• 💰 *Amount Paid:* ₹ {$amtStr}\n";
        $waMsg .= "• ✔️ *Approved By:* {$approver} ({$approverRole})\n";
        $waMsg .= "• 📅 *Date:* {$payment['payment_date']}\n\n";
        $waMsg .= "Thank you!";

        return $this->jsonResponse([
            'status' => 'success',
            'payment_id' => intval($payment['id']),
            'receipt_number' => $payment['receipt_number'],
            'flat_number' => $payment['flat_number'],
            'owner_name' => $payment['owner_name'],
            'mobile_number' => $cleanM,
            'amount' => floatval($payment['amount']),
            'payment_mode' => $payment['payment_mode'],
            'payment_status' => $payment['status'],
            'approved_by_name' => $approver,
            'approved_by_role' => $approverRole,
            'whatsapp_message' => $waMsg
        ]);
    }
}
