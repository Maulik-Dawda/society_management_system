<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../models/Complaint.php';
require_once __DIR__ . '/../models/Member.php';

class ComplaintController extends Controller {
    private $complaintModel;
    private $memberModel;

    public function __construct() {
        if (!Session::has('user_id')) {
            Session::setFlash('error', "Please log in to access this page.");
            $this->redirect('/login');
        }
        $this->complaintModel = new Complaint();
        $this->memberModel = new Member();
    }

    public function index() {
        $societyId = Session::get('active_society_id') ?? 1;
        $complaints = $this->complaintModel->getAll($societyId);
        
        $this->view('society/complaints', [
            'complaints' => $complaints,
            'userRole' => Session::get('user_role') ?? 'Resident'
        ]);
    }

    public function add() {
        $societyId = Session::get('active_society_id') ?? 1;
        $userId = Session::get('user_id');
        $mobile = Session::get('user_mobile');

        $member = $this->memberModel->getMemberByPhoneAndSociety($mobile, $societyId);
        $memberId = $member ? $member['id'] : (Session::get('user_member_id') ?? 1);
        $flatNumber = $member ? $member['flat_number'] : (Session::get('user_flat') ?? 'A-101');

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($title) || empty($description)) {
            Session::setFlash('error', "Title and Description are required to file a complaint.");
            $this->redirect('/complaints');
        }

        $uploadedImages = [];
        if (!empty($_FILES['images']['name']) && is_array($_FILES['images']['name'])) {
            $uploadDir = __DIR__ . '/../public/uploads/complaints';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            foreach ($_FILES['images']['name'] as $idx => $origName) {
                if (($_FILES['images']['error'][$idx] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) continue;
                $safeName = 'cmp_' . $societyId . '_' . time() . '_' . $idx . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                if (move_uploaded_file($_FILES['images']['tmp_name'][$idx], $uploadDir . '/' . $safeName)) {
                    $uploadedImages[] = 'uploads/complaints/' . $safeName;
                }
            }
        }

        $this->complaintModel->create([
            'society_id' => $societyId,
            'member_id' => $memberId,
            'flat_number' => $flatNumber,
            'title' => $title,
            'category' => $_POST['category'] ?? 'General',
            'description' => $description,
            'images_json' => !empty($uploadedImages) ? json_encode($uploadedImages) : null
        ]);

        Session::setFlash('success', "Complaint '{$title}' lodged successfully!");
        $this->redirect('/complaints');
    }

    public function updateStatus() {
        $roleLower = strtolower(Session::get('user_role') ?? 'Resident');
        $isAdmin = !empty(Session::get('is_admin'));
        $isCommittee = $isAdmin || (
            strpos($roleLower, 'chairman') !== false ||
            strpos($roleLower, 'secretary') !== false ||
            strpos($roleLower, 'treasurer') !== false ||
            strpos($roleLower, 'committee member') !== false
        );

        if (!$isCommittee) {
            Session::setFlash('error', "Permission Denied: Only Committee Members, Chairman, Secretary, Treasurer, or Admin can update complaint status.");
            $this->redirect('/complaints');
        }

        $id = intval($_POST['complaint_id'] ?? 0);
        $status = trim($_POST['status'] ?? 'Open');

        if ($id <= 0) {
            Session::setFlash('error', "Invalid complaint.");
            $this->redirect('/complaints');
        }

        $this->complaintModel->updateStatus($id, $status);
        Session::setFlash('success', "Complaint status updated to '{$status}'!");
        $this->redirect('/complaints');
    }
}
