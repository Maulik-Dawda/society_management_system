<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../models/Society.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/Notice.php';
require_once __DIR__ . '/../models/Vehicle.php';
require_once __DIR__ . '/../models/ParkingAllocation.php';

class SocietyController extends Controller {
    private $societyModel;
    private $memberModel;
    private $noticeModel;
    private $vehicleModel;
    private $parkingModel;

    public function __construct() {
        if (!Session::has('user_id')) {
            Session::setFlash('error', "Please log in to access this page.");
            $this->redirect('/login');
        }
        $this->societyModel = new Society();
        $this->memberModel = new Member();
        $this->noticeModel = new Notice();
        $this->vehicleModel = new Vehicle();
        $this->parkingModel = new ParkingAllocation();
    }

    private function getActiveSocietyId() {
        return Session::get('active_society_id') ?? 1;
    }

    public function registration() {
        $userId = Session::get('user_id');
        $isNew = isset($_GET['new']) || isset($_GET['action']);
        
        $society = null;
        if (!$isNew) {
            $society = $this->societyModel->findById($this->getActiveSocietyId());
        }

        $this->view('society/registration', [
            'society' => $society,
            'isNew' => $isNew
        ]);
    }

    public function processRegistration() {
        // Admin registers new society
        $societyName = trim($_POST['society_name'] ?? '');
        $registeredAddress = trim($_POST['registered_address'] ?? '');
        $panNumber = trim($_POST['pan_number'] ?? '');

        if (empty($societyName) || empty($registeredAddress) || empty($panNumber)) {
            Session::setFlash('error', "Society Name, Address, and PAN Number are required.");
            $this->redirect('/registration?new=1');
        }

        $societyId = $this->societyModel->create($_POST, Session::get('user_id'));
        if ($societyId) {
            Session::set('active_society_id', $societyId);
            Session::set('active_society_name', $societyName);
            Session::setFlash('success', "Society '{$societyName}' registered successfully! You can now add members to this society.");
            $this->redirect('/members');
        } else {
            Session::setFlash('error', "Failed to register society.");
            $this->redirect('/registration?new=1');
        }
    }

    public function selectActiveSociety() {
        $societyId = intval($_GET['id'] ?? 0);
        if ($societyId > 0) {
            $society = $this->societyModel->findById($societyId);
            if ($society) {
                Session::set('active_society_id', $society['id']);
                Session::set('active_society_name', $society['name']);
                Session::setFlash('success', "Active society switched to '{$society['name']}'. Showing member directory.");
            }
        }
        $this->redirect('/members');
    }

    public function members() {
        $societyId = $this->getActiveSocietyId();
        $members = $this->memberModel->getAll($societyId);
        $this->view('society/members', ['members' => $members]);
    }

    public function addMember() {
        $flatNumber = trim($_POST['flat_number'] ?? '');
        $ownerName = trim($_POST['owner_name'] ?? '');
        $ownerPhone = preg_replace('/[^0-9]/', '', $_POST['owner_phone'] ?? '');
        $ownerEmail = trim($_POST['owner_email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($flatNumber) || empty($ownerName) || empty($ownerPhone)) {
            Session::setFlash('error', "Flat Number, Owner Name, and Owner Mobile Number are required.");
            $this->redirect('/members');
        }

        require_once __DIR__ . '/../models/User.php';
        $userModel = new User();
        $existingUser = $userModel->findByMobile($ownerPhone);
        $userId = null;

        if ($existingUser) {
            // Existing user in database -> link user ID without modifying password!
            $userId = $existingUser['id'];
            Session::setFlash('info', "Mobile {$ownerPhone} is already registered as '{$existingUser['name']}'. Linked existing user account to flat {$flatNumber} without modifying password.");
        } else {
            // New user -> create user account with password
            if (empty($password)) {
                $password = 'User@1234';
            }
            $userId = $userModel->create($ownerName, $ownerPhone, $ownerEmail, $password, 0);
            Session::setFlash('success', "New user account and member record created for {$ownerName} ({$flatNumber})!");
        }

        $_POST['society_id'] = $this->getActiveSocietyId();
        $_POST['user_id'] = $userId;
        $_POST['owner_phone'] = $ownerPhone;

        $this->memberModel->create($_POST);
        $this->redirect('/members');
    }

    public function committee() {
        $societyId = $this->getActiveSocietyId();
        $allMembers = $this->memberModel->getAll($societyId);
        $committeeMembers = $this->memberModel->getCommitteeMembers($societyId);
        
        $this->view('society/committee', [
            'allMembers' => $allMembers,
            'committeeMembers' => $committeeMembers
        ]);
    }

    public function assignCommitteeRole() {
        $memberId = intval($_POST['member_id'] ?? 0);
        $role = trim($_POST['committee_role'] ?? 'Resident');
        $referer = $_SERVER['HTTP_REFERER'] ?? '/committee';

        if ($memberId <= 0) {
            Session::setFlash('error', "Please select a valid member.");
            $this->redirect($referer);
        }

        $updated = $this->memberModel->updateCommitteeRole($memberId, $role);
        if ($updated) {
            // If the updated member is the currently logged-in user, refresh their session role immediately
            $updatedMember = $this->memberModel->findById($memberId);
            if ($updatedMember && intval($updatedMember['user_id'] ?? 0) === intval(Session::get('user_id'))) {
                Session::set('user_role', $updatedMember['committee_role'] ?? $role);
            }
            Session::setFlash('success', "User role and designation updated successfully to '{$role}'!");
        } else {
            Session::setFlash('error', "Failed to update committee role.");
        }
        $this->redirect($referer);
    }

    public function notices() {
        $societyId = $this->getActiveSocietyId();
        $notices = $this->noticeModel->getAll($societyId);
        $userRole = Session::get('user_role') ?? 'Resident';
        $isAdmin = Session::get('is_admin') ?? 0;

        $this->view('society/notices', [
            'notices' => $notices,
            'userRole' => $userRole,
            'isAdmin' => $isAdmin
        ]);
    }

    public function addNotice() {
        // Allow Chairman, Secretary, Treasurer, or System Admin
        $userRole = strtolower(Session::get('user_role') ?? 'Resident');
        $isAdmin = !empty(Session::get('is_admin'));
        $isAuthority = $isAdmin || (
            strpos($userRole, 'chairman') !== false ||
            strpos($userRole, 'secretary') !== false ||
            strpos($userRole, 'treasurer') !== false
        );

        if (!$isAuthority) {
            Session::setFlash('error', "Permission Denied: Notices can only be created by Chairman, Secretary, Treasurer, or Admin.");
            $this->redirect('/notices');
        }

        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $societyId = $this->getActiveSocietyId();

        $pdfPath = null;
        $pdfName = null;
        if (isset($_FILES['notice_pdf']) && $_FILES['notice_pdf']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['notice_pdf'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                Session::setFlash('error', "Only PDF files (.pdf) are allowed for notice attachments.");
                $this->redirect('/notices');
            }
            $uploadDir = __DIR__ . '/../public/uploads/notices';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $safeName = 'notice_' . $societyId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
            if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $safeName)) {
                $pdfPath = 'uploads/notices/' . $safeName;
                $pdfName = basename($file['name']);
            }
        }

        if (empty($title) || (empty($content) && empty($pdfPath))) {
            Session::setFlash('error', "Title and either Content or a Notice PDF are required.");
            $this->redirect('/notices');
        }

        $_POST['society_id'] = $societyId;
        $_POST['created_by_user_id'] = Session::get('user_id');
        $_POST['content'] = $content ?: 'Please see attached Notice PDF.';
        $_POST['pdf_path'] = $pdfPath;
        $_POST['pdf_name'] = $pdfName;

        $this->noticeModel->create($_POST);
        Session::setFlash('success', "Notice '{$title}' posted successfully!");
        $this->redirect('/notices');
    }

    public function viewNoticePdf() {
        $societyId = $this->getActiveSocietyId();
        $id = intval($_GET['id'] ?? 0);
        $notice = $this->noticeModel->findById($id, $societyId);
        if (!$notice || empty($notice['pdf_path'])) {
            http_response_code(404);
            echo "Notice PDF not found.";
            exit();
        }
        $fullPath = __DIR__ . '/../public/' . ltrim($notice['pdf_path'], '/');
        if (!file_exists($fullPath)) {
            http_response_code(404);
            echo "Notice PDF file missing.";
            exit();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($notice['pdf_name'] ?? 'notice.pdf') . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit();
    }

    public function vehicles() {
        $societyId = $this->getActiveSocietyId();
        $vehicles = $this->vehicleModel->getAll($societyId);
        $allocations = $this->parkingModel->getAll($societyId);
        $members = $this->memberModel->getAll($societyId);
        $this->view('society/vehicles', [
            'vehicles' => $vehicles,
            'allocations' => $allocations,
            'members' => $members
        ]);
    }

    public function addVehicle() {
        $flatNumber = trim($_POST['flat_number'] ?? '');
        $vehicleNumber = trim($_POST['vehicle_number'] ?? '');

        if (empty($flatNumber) || empty($vehicleNumber)) {
            Session::setFlash('error', "Flat Number and Vehicle Number are required.");
            $this->redirect('/vehicles');
        }

        $_POST['society_id'] = $this->getActiveSocietyId();
        $this->vehicleModel->create($_POST);
        Session::setFlash('success', "Vehicle {$vehicleNumber} registered for {$flatNumber}!");
        $this->redirect('/vehicles');
    }

    public function allocateParking() {
        $societyId = $this->getActiveSocietyId();
        $flatNumber = trim($_POST['flat_number'] ?? '');
        $parkingNumber = trim($_POST['parking_number'] ?? '');

        if (empty($flatNumber) || empty($parkingNumber)) {
            Session::setFlash('error', "Flat Number and Parking Number are required.");
            $this->redirect('/vehicles');
        }

        $existing = $this->parkingModel->findByParkingNumber($societyId, $parkingNumber);
        if ($existing) {
            Session::setFlash('error', "Parking number '{$parkingNumber}' is already allocated to Flat {$existing['flat_number']}.");
            $this->redirect('/vehicles');
        }

        $this->parkingModel->create([
            'society_id' => $societyId,
            'flat_number' => $flatNumber,
            'parking_number' => $parkingNumber,
            'slot_type' => $_POST['slot_type'] ?? 'Covered',
            'vehicle_type' => $_POST['vehicle_type'] ?? 'Car',
            'allocated_to' => $_POST['allocated_to'] ?? '',
            'status' => $_POST['status'] ?? 'Allocated',
            'notes' => $_POST['notes'] ?? ''
        ]);

        Session::setFlash('success', "Parking slot {$parkingNumber} allocated to Flat {$flatNumber}!");
        $this->redirect('/vehicles');
    }

    public function updateParking() {
        $societyId = $this->getActiveSocietyId();
        $id = intval($_POST['id'] ?? 0);
        $flatNumber = trim($_POST['flat_number'] ?? '');
        $parkingNumber = trim($_POST['parking_number'] ?? '');

        if ($id <= 0 || empty($flatNumber) || empty($parkingNumber)) {
            Session::setFlash('error', "Invalid parking allocation update request.");
            $this->redirect('/vehicles');
        }

        $existing = $this->parkingModel->findByParkingNumber($societyId, $parkingNumber, $id);
        if ($existing) {
            Session::setFlash('error', "Parking number '{$parkingNumber}' is already assigned to Flat {$existing['flat_number']}.");
            $this->redirect('/vehicles');
        }

        $this->parkingModel->update($id, [
            'society_id' => $societyId,
            'flat_number' => $flatNumber,
            'parking_number' => $parkingNumber,
            'slot_type' => $_POST['slot_type'] ?? 'Covered',
            'vehicle_type' => $_POST['vehicle_type'] ?? 'Car',
            'allocated_to' => $_POST['allocated_to'] ?? '',
            'status' => $_POST['status'] ?? 'Allocated',
            'notes' => $_POST['notes'] ?? ''
        ]);

        Session::setFlash('success', "Parking allocation {$parkingNumber} updated successfully!");
        $this->redirect('/vehicles');
    }

    public function deleteParking() {
        $societyId = $this->getActiveSocietyId();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->parkingModel->delete($id, $societyId);
            Session::setFlash('success', "Parking allocation removed.");
        }
        $this->redirect('/vehicles');
    }

    // ==================== EXCEL BULK IMPORT & DEMO SHEETS ====================

    public function downloadSocietyDemoSheet() {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="society_demo_sheet.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'society_name', 'registration_number', 'registration_date', 'registered_address',
            'pan_number', 'gstin', 'total_wings', 'total_flats', 'total_members',
            'bank_balance', 'cash_in_hand', 'bank_name', 'account_number'
        ]);
        fputcsv($out, [
            'Green Valley CHS', 'GUJ/AHM/HSG/2020/4512', '2020-06-15', 'Plot 45, Prahlad Nagar, Ahmedabad 380015',
            'AAACG1234F', '24AAACG1234F1Z2', '3', '60', '60', '250000', '15000', 'ICICI Bank', '002405009876'
        ]);
        fclose($out);
        exit();
    }

    public function downloadMemberDemoSheet() {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="members_demo_sheet.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'flat_number', 'area_sqft', 'owner_name', 'owner_phone', 'owner_email',
            'password', 'committee_role', 'is_rented', 'tenant_name', 'tenant_phone'
        ]);
        fputcsv($out, [
            'A-101', '1050', 'Amit Patel', '9825012345', 'amit.patel@example.com',
            'User@1234', 'Resident', '0', '', ''
        ]);
        fputcsv($out, [
            'A-102', '1200', 'Priya Shah', '9825098765', 'priya.shah@example.com',
            'User@1234', 'Secretary', '1', 'Rohan Verma', '9898011223'
        ]);
        fclose($out);
        exit();
    }

    private function parseUploadedSpreadsheetRows($postKey = 'rows_json', $fileKey = 'excel_file') {
        $rows = [];
        if (!empty($_POST[$postKey])) {
            $decoded = json_decode($_POST[$postKey], true);
            if (is_array($decoded)) {
                $rows = $decoded;
            }
        }

        // Fallback: direct CSV parsing if rows_json wasn't populated
        if (empty($rows) && isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
            if ($ext === 'csv') {
                $handle = fopen($_FILES[$fileKey]['tmp_name'], 'r');
                if ($handle) {
                    $headers = fgetcsv($handle);
                    if (is_array($headers)) {
                        $headers = array_map(fn($h) => strtolower(trim(str_replace([' ', '*'], ['_', ''], $h))), $headers);
                        while (($data = fgetcsv($handle)) !== false) {
                            if (count(array_filter($data, fn($v) => trim((string)$v) !== '')) === 0) continue;
                            $row = [];
                            foreach ($headers as $i => $h) {
                                $row[$h] = isset($data[$i]) ? trim((string)$data[$i]) : '';
                            }
                            $rows[] = $row;
                        }
                    }
                    fclose($handle);
                }
            }
        }

        return $rows;
    }

    public function importSocietiesExcel() {
        $rows = $this->parseUploadedSpreadsheetRows('rows_json', 'excel_file');
        if (empty($rows)) {
            Session::setFlash('error', "No valid rows found in the uploaded Excel/CSV file. Please use the demo sheet format.");
            $this->redirect('/registration?new=1');
        }

        $imported = 0;
        $skipped = 0;
        $lastSocietyId = null;
        $lastSocietyName = null;
        $adminId = Session::get('user_id');

        foreach ($rows as $r) {
            // Normalize keys
            $norm = [];
            foreach ($r as $k => $v) {
                $nk = strtolower(trim(str_replace([' ', '-', '*'], ['_', '_', ''], (string)$k)));
                $norm[$nk] = is_string($v) ? trim($v) : $v;
            }

            $name = trim((string)($norm['society_name'] ?? $norm['name'] ?? ''));
            $address = trim((string)($norm['registered_address'] ?? $norm['address'] ?? ''));
            $pan = strtoupper(trim((string)($norm['pan_number'] ?? $norm['pan'] ?? '')));

            if (empty($name) || empty($address) || empty($pan)) {
                $skipped++;
                continue;
            }

            try {
                $newId = $this->societyModel->create([
                    'society_name' => $name,
                    'registration_number' => $norm['registration_number'] ?? null,
                    'registration_date' => !empty($norm['registration_date']) ? $norm['registration_date'] : null,
                    'registered_address' => $address,
                    'pan_number' => $pan,
                    'gstin' => $norm['gstin'] ?? null,
                    'total_wings' => intval($norm['total_wings'] ?? 4),
                    'total_flats' => intval($norm['total_flats'] ?? 84),
                    'total_members' => intval($norm['total_members'] ?? 84),
                    'bank_balance' => floatval($norm['bank_balance'] ?? 0),
                    'cash_in_hand' => floatval($norm['cash_in_hand'] ?? 0),
                    'bank_name' => $norm['bank_name'] ?? null,
                    'account_number' => $norm['account_number'] ?? null
                ], $adminId);

                if ($newId) {
                    $imported++;
                    $lastSocietyId = $newId;
                    $lastSocietyName = $name;
                } else {
                    $skipped++;
                }
            } catch (Exception $e) {
                $skipped++;
            }
        }

        if ($imported > 0) {
            if ($lastSocietyId) {
                Session::set('active_society_id', $lastSocietyId);
                Session::set('active_society_name', $lastSocietyName);
            }
            $msg = "Successfully imported {$imported} society record(s) from Excel into the database!";
            if ($skipped > 0) $msg .= " ({$skipped} duplicate/incomplete row(s) skipped.)";
            Session::setFlash('success', $msg);
            $this->redirect('/members');
        } else {
            Session::setFlash('error', "Could not import any societies. Ensure society_name, registered_address, and pan_number are filled and unique.");
            $this->redirect('/registration?new=1');
        }
    }

    public function importMembersExcel() {
        $rows = $this->parseUploadedSpreadsheetRows('rows_json', 'excel_file');
        if (empty($rows)) {
            Session::setFlash('error', "No valid rows found in the uploaded Excel/CSV file. Please use the demo sheet format.");
            $this->redirect('/members');
        }

        require_once __DIR__ . '/../models/User.php';
        $userModel = new User();
        $societyId = $this->getActiveSocietyId();

        $imported = 0;
        $skipped = 0;

        foreach ($rows as $r) {
            $norm = [];
            foreach ($r as $k => $v) {
                $nk = strtolower(trim(str_replace([' ', '-', '*'], ['_', '_', ''], (string)$k)));
                $norm[$nk] = is_string($v) ? trim($v) : $v;
            }

            $flatNumber = trim((string)($norm['flat_number'] ?? $norm['flat_no'] ?? $norm['flat'] ?? ''));
            $ownerName = trim((string)($norm['owner_name'] ?? $norm['name'] ?? ''));
            $ownerPhone = preg_replace('/[^0-9]/', '', (string)($norm['owner_phone'] ?? $norm['phone'] ?? $norm['mobile'] ?? $norm['mobile_number'] ?? ''));

            if (empty($flatNumber) || empty($ownerName) || empty($ownerPhone)) {
                $skipped++;
                continue;
            }

            if (strlen($ownerPhone) > 10) {
                $ownerPhone = substr($ownerPhone, -10);
            }

            $ownerEmail = trim((string)($norm['owner_email'] ?? $norm['email'] ?? ''));
            $password = trim((string)($norm['password'] ?? ''));
            if (empty($password)) $password = 'User@1234';

            $existingUser = $userModel->findByMobile($ownerPhone);
            $userId = null;

            if ($existingUser) {
                $userId = $existingUser['id'];
            } else {
                try {
                    $userId = $userModel->create($ownerName, $ownerPhone, $ownerEmail, $password, 0);
                } catch (Exception $e) {
                    $existingUser = $userModel->findByMobile($ownerPhone);
                    $userId = $existingUser ? $existingUser['id'] : null;
                }
            }

            $isRentedVal = strtolower(trim((string)($norm['is_rented'] ?? '0')));
            $isRented = in_array($isRentedVal, ['1', 'yes', 'true', 'y', 'rented']) ? 1 : 0;

            try {
                $this->memberModel->create([
                    'society_id' => $societyId,
                    'user_id' => $userId,
                    'flat_number' => $flatNumber,
                    'area_sqft' => intval($norm['area_sqft'] ?? $norm['area'] ?? 0),
                    'owner_name' => $ownerName,
                    'owner_phone' => $ownerPhone,
                    'owner_email' => $ownerEmail ?: null,
                    'is_rented' => $isRented,
                    'tenant_name' => $norm['tenant_name'] ?? null,
                    'tenant_phone' => !empty($norm['tenant_phone']) ? preg_replace('/[^0-9]/', '', (string)$norm['tenant_phone']) : null,
                    'committee_role' => !empty($norm['committee_role']) ? $norm['committee_role'] : 'Resident'
                ]);
                $imported++;
            } catch (Exception $e) {
                $skipped++;
            }
        }

        if ($imported > 0) {
            $msg = "Successfully imported {$imported} member(s) from Excel into the database!";
            if ($skipped > 0) $msg .= " ({$skipped} incomplete/invalid row(s) skipped.)";
            Session::setFlash('success', $msg);
        } else {
            Session::setFlash('error', "Could not import any members. Ensure flat_number, owner_name, and owner_phone are filled.");
        }

        $this->redirect('/members');
    }
}
