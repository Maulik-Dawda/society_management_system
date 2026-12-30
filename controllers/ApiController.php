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

    private function convertListsToKeyValue($value, $parentKey = '') {
        if (!is_array($value)) {
            return $value;
        }

        // Check if array is a sequential list (0, 1, 2...)
        $isList = ($value === []) || (array_keys($value) === range(0, count($value) - 1));

        if ($isList) {
            if (empty($value)) {
                return new stdClass();
            }

            $keyLower = strtolower(trim((string)$parentKey));
            $prefixMap = [
                'roles' => 'role',
                'allowed_options' => 'option',
                'available_options' => 'option',
                'flats' => 'flat',
                'societies' => 'society',
                'user_listed_societies' => 'society',
                'grouped_societies' => 'society',
                'recent_notices' => 'notice',
                'notices' => 'notice',
                'members' => 'member',
                'complaints' => 'complaint',
                'data' => 'item'
            ];

            if (isset($prefixMap[$keyLower])) {
                $prefix = $prefixMap[$keyLower];
            } elseif (substr($keyLower, -3) === 'ies') {
                $prefix = substr($keyLower, 0, -3) . 'y';
            } elseif (substr($keyLower, -1) === 's' && strlen($keyLower) > 1) {
                $prefix = substr($keyLower, 0, -1);
            } else {
                $prefix = 'item';
            }

            $assoc = [];
            $i = 1;
            foreach ($value as $item) {
                $assoc["{$prefix}_{$i}"] = $this->convertListsToKeyValue($item, $prefix);
                $i++;
            }
            return $assoc;
        }

        // Associative array: recurse on values
        $result = [];
        foreach ($value as $k => $v) {
            $result[$k] = $this->convertListsToKeyValue($v, (string)$k);
        }
        return $result;
    }

    private function jsonResponse($data, $statusCode = 200) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
        $formatted = $this->convertListsToKeyValue($data);
        echo json_encode($formatted, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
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
            'flats' => $uniqueFlats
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
            'roles' => $rolesList,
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
            'flats' => $flats,
            'roles' => $roles,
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
}
