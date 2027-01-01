<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../models/Society.php';
require_once __DIR__ . '/../models/MaintenanceBill.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Expense.php';
require_once __DIR__ . '/../models/Voucher.php';

class FinanceController extends Controller {
    private $societyModel;
    private $billModel;
    private $paymentModel;
    private $expenseModel;
    private $voucherModel;

    public function __construct() {
        if (!Session::has('user_id')) {
            Session::setFlash('error', "Please log in to access this page.");
            $this->redirect('/login');
        }
        $this->societyModel = new Society();
        $this->billModel = new MaintenanceBill();
        $this->paymentModel = new Payment();
        $this->expenseModel = new Expense();
        $this->voucherModel = new Voucher();
    }

    private function getActiveSocietyId() {
        return Session::get('active_society_id') ?? 1;
    }

    private function isVoucherAuthorized() {
        if (!empty(Session::get('is_admin'))) {
            return true;
        }
        $role = strtolower(Session::get('user_role') ?? 'Resident');
        return (
            strpos($role, 'chairman') !== false ||
            strpos($role, 'secretary') !== false ||
            strpos($role, 'treasurer') !== false
        );
    }

    private function enforceRegistration() {
        $userId = Session::get('user_id');
        $society = $this->societyModel->findByUserId($userId);
        if (!$society || empty($society['pan_number']) || empty($society['registered_address'])) {
            Session::setFlash('info', "Please complete your society registration first.");
            $this->redirect('/registration');
        }
    }

    public function maintenance() {
        $societyId = $this->getActiveSocietyId();
        $bills = $this->billModel->getAll($societyId);
        $society = $this->societyModel->findById($societyId);
        $this->view('finance/maintenance', [
            'bills' => $bills,
            'society' => $society,
            'canApprovePayment' => $this->isVoucherAuthorized()
        ]);
    }

    public function generateBills() {
        $societyId = $this->getActiveSocietyId();
        $cycle = $_POST['billing_cycle'] ?? date('Y-m');
        $basis = $_POST['charge_basis'] ?? 'Fixed';
        $amount = floatval($_POST['amount'] ?? 10000);
        $dueDate = $_POST['due_date'] ?? date('Y-m-10');
        $lateFeeRule = $_POST['late_fee_rule'] ?? '₹200 flat + 1.5% monthly';

        $count = $this->billModel->createBatch($cycle, $basis, $amount, $dueDate, $lateFeeRule, $societyId);
        Session::setFlash('success', "Generated maintenance bills for {$count} flats for billing cycle {$cycle}!");
        $this->redirect('/maintenance');
    }

    public function payments() {
        $societyId = $this->getActiveSocietyId();
        $payments = $this->paymentModel->getAll($societyId);
        $society = $this->societyModel->findById($societyId);
        $this->view('finance/payments', [
            'payments' => $payments,
            'society' => $society,
            'canApprovePayment' => $this->isVoucherAuthorized()
        ]);
    }

    public function collectPayment() {
        $societyId = $this->getActiveSocietyId();
        $flatNumber = trim($_POST['flat_number'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $paymentMode = trim($_POST['payment_mode'] ?? 'UPI');
        $redirectTarget = !empty($_POST['redirect_to']) ? $_POST['redirect_to'] : '/payments';

        // Normalize payment mode
        $modeMap = [
            'cash' => 'Cash',
            'cheque' => 'Cheque',
            'upi' => 'UPI',
            'bank transfer' => 'Bank Transfer',
            'bank_transfer' => 'Bank Transfer'
        ];
        $paymentMode = $modeMap[strtolower($paymentMode)] ?? 'UPI';

        if (empty($flatNumber) || $amount <= 0) {
            Session::setFlash('error', "Flat Number and a valid payment Amount are required.");
            $this->redirect($redirectTarget);
        }

        $chequeNumber = trim($_POST['cheque_number'] ?? $_POST['reference_no'] ?? '');
        if ($paymentMode === 'Cheque' && empty($chequeNumber)) {
            Session::setFlash('error', "Cheque Number is required for Cheque payments.");
            $this->redirect($redirectTarget);
        }

        // Handle proof photo upload (Required for UPI and Bank Transfer)
        $proofPath = null;
        if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['proof_image'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            if (!in_array($ext, $allowed)) {
                Session::setFlash('error', "Payment proof must be an image (JPG, PNG, WEBP) or PDF.");
                $this->redirect($redirectTarget);
            }
            $uploadDir = __DIR__ . '/../public/uploads/payments';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $safeName = 'proof_' . $societyId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $safeName)) {
                $proofPath = 'uploads/payments/' . $safeName;
            }
        }

        if (in_array($paymentMode, ['UPI', 'Bank Transfer']) && empty($proofPath)) {
            Session::setFlash('error', "Please upload the payment screenshot / photo for {$paymentMode} payment.");
            $this->redirect($redirectTarget);
        }

        $receiptNo = $this->paymentModel->create([
            'society_id' => $societyId,
            'bill_id' => !empty($_POST['bill_id']) ? intval($_POST['bill_id']) : null,
            'user_id' => Session::get('user_id'),
            'flat_number' => $flatNumber,
            'owner_name' => !empty($_POST['owner_name']) ? $_POST['owner_name'] : (Session::get('user_name') ?? 'Resident'),
            'amount' => $amount,
            'payment_mode' => $paymentMode,
            'payment_date' => $_POST['payment_date'] ?? date('Y-m-d'),
            'reference_no' => $_POST['reference_no'] ?? ($paymentMode === 'Cheque' ? $chequeNumber : null),
            'cheque_number' => ($paymentMode === 'Cheque') ? $chequeNumber : null,
            'cheque_bank' => ($paymentMode === 'Cheque') ? ($_POST['cheque_bank'] ?? null) : null,
            'upi_id' => ($paymentMode === 'UPI') ? 'maulikdawda1818@oksbi' : null,
            'proof_image_path' => $proofPath,
            'notes' => $_POST['notes'] ?? null,
            'status' => 'Pending'
        ]);

        $pendingMsg = ($paymentMode === 'Cheque')
            ? "Cheque payment submitted (Ref: {$receiptNo}). Pending clearance & approval by Chairman/Secretary/Treasurer."
            : (($paymentMode === 'Cash')
                ? "Cash payment submitted (Ref: {$receiptNo}). Pending receipt approval by Chairman/Secretary/Treasurer."
                : "{$paymentMode} payment & proof submitted (Ref: {$receiptNo}). Pending verification by Chairman/Secretary/Treasurer.");

        Session::setFlash('success', $pendingMsg);
        $this->redirect('/payments');
    }

    public function approvePayment() {
        if (!$this->isVoucherAuthorized()) {
            Session::setFlash('error', "Permission Denied: Only Chairman, Secretary, Treasurer, or Admin can approve payments.");
            $this->redirect('/payments');
        }

        $societyId = $this->getActiveSocietyId();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $approver = [
                'user_id' => Session::get('user_id'),
                'name' => Session::get('user_name') ?? 'Authority',
                'role' => !empty(Session::get('is_admin')) ? 'System Admin' : (Session::get('user_role') ?? 'Secretary')
            ];
            if ($this->paymentModel->approve($id, $societyId, $approver)) {
                Session::setFlash('success', "Payment approved and marked as Paid! Linked maintenance bill updated.");
            } else {
                Session::setFlash('error', "Could not approve payment.");
            }
        }
        $this->redirect('/payments');
    }

    public function rejectPayment() {
        if (!$this->isVoucherAuthorized()) {
            Session::setFlash('error', "Permission Denied: Only Chairman, Secretary, Treasurer, or Admin can reject payments.");
            $this->redirect('/payments');
        }

        $societyId = $this->getActiveSocietyId();
        $id = intval($_POST['id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        if ($id > 0) {
            $approver = [
                'user_id' => Session::get('user_id'),
                'name' => Session::get('user_name') ?? 'Authority',
                'role' => !empty(Session::get('is_admin')) ? 'System Admin' : (Session::get('user_role') ?? 'Secretary')
            ];
            $this->paymentModel->reject($id, $societyId, $approver, $reason);
            Session::setFlash('success', "Payment marked as Rejected.");
        }
        $this->redirect('/payments');
    }

    public function viewProof() {
        $societyId = $this->getActiveSocietyId();
        $id = intval($_GET['id'] ?? 0);
        $payment = $this->paymentModel->findById($id, $societyId);

        if (!$payment || empty($payment['proof_image_path'])) {
            http_response_code(404);
            echo "Payment proof not found.";
            exit();
        }

        $fullPath = __DIR__ . '/../public/' . ltrim($payment['proof_image_path'], '/');
        if (!file_exists($fullPath)) {
            http_response_code(404);
            echo "Proof file missing from server.";
            exit();
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf'
        ];
        header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit();
    }

    public function expenses() {
        $this->enforceRegistration();
        $expenses = $this->expenseModel->getAll();
        $this->view('finance/expenses', ['expenses' => $expenses]);
    }

    public function addExpense() {
        $this->enforceRegistration();
        $category = trim($_POST['category'] ?? '');
        $vendorName = trim($_POST['vendor_name'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);

        if (empty($category) || empty($vendorName) || $amount <= 0) {
            Session::setFlash('error', "Category, Vendor Name, and a valid Amount are required.");
            $this->redirect('/expenses');
        }

        $this->expenseModel->create([
            'expense_date' => $_POST['expense_date'] ?? date('Y-m-d'),
            'category' => $category,
            'vendor_name' => $vendorName,
            'bill_number' => $_POST['bill_number'] ?? null,
            'amount' => $amount,
            'gst_pct' => floatval($_POST['gst_pct'] ?? 18),
            'payment_mode' => $_POST['payment_mode'] ?? 'Bank transfer',
            'notes' => $_POST['notes'] ?? null
        ]);

        Session::setFlash('success', "Expense of ₹" . number_format($amount, 2) . " for {$vendorName} ({$category}) recorded successfully!");
        $this->redirect('/expenses');
    }

    public function reports() {
        $this->enforceRegistration();
        $payments = $this->paymentModel->getAll();
        $expenses = $this->expenseModel->getAll();
        $this->view('finance/reports', [
            'payments' => $payments,
            'expenses' => $expenses
        ]);
    }

    public function tallyExport() {
        $this->enforceRegistration();
        header('Content-Type: application/xml');
        header('Content-Disposition: attachment; filename="tally_export_' . date('Y-m-d') . '.xml"');
        
        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<ENVELOPE><HEADER><TALLYREQUEST>Import Data</TALLYREQUEST></HEADER><BODY><IMPORTDATA><REQUESTDESC><REPORTNAME>Vouchers</REPORTNAME></REQUESTDESC><REQUESTDATA>';
        $xml .= '<VOUCHER><DATE>' . date('Ymd') . '</DATE><NARRATION>Society Maintenance Vouchers Export</NARRATION></VOUCHER>';
        $xml .= '</REQUESTDATA></IMPORTDATA></BODY></ENVELOPE>';
        
        echo $xml;
        exit();
    }

    // ==================== VOUCHER GENERATION ====================

    public function vouchers() {
        $societyId = $this->getActiveSocietyId();
        $society = $this->societyModel->findById($societyId);
        $vouchers = $this->voucherModel->getAll($societyId);
        $nextVoucherNumber = $this->voucherModel->generateNextVoucherNumber($societyId);
        $canGenerateVoucher = $this->isVoucherAuthorized();

        $this->view('finance/vouchers', [
            'vouchers' => $vouchers,
            'society' => $society,
            'nextVoucherNumber' => $nextVoucherNumber,
            'canGenerateVoucher' => $canGenerateVoucher
        ]);
    }

    public function createVoucher() {
        if (!$this->isVoucherAuthorized()) {
            Session::setFlash('error', "Permission Denied: Only Secretary, Chairman, Treasurer, or Admin can generate vouchers.");
            $this->redirect('/vouchers');
        }

        $societyId = $this->getActiveSocietyId();
        $companyName = trim($_POST['company_name'] ?? '');
        $voucherNumber = trim($_POST['voucher_number'] ?? '');
        if (empty($voucherNumber)) {
            $voucherNumber = $this->voucherModel->generateNextVoucherNumber($societyId);
        }

        // Parse items array from form
        $itemNames = $_POST['item_name'] ?? [];
        $itemQtys = $_POST['item_qty'] ?? [];
        $itemRates = $_POST['item_rate'] ?? [];
        $items = [];
        $computedTotal = 0.0;

        if (is_array($itemNames)) {
            foreach ($itemNames as $idx => $name) {
                $cleanName = trim($name);
                if ($cleanName === '') continue;
                $qty = max(1, floatval($itemQtys[$idx] ?? 1));
                $rate = max(0, floatval($itemRates[$idx] ?? 0));
                $lineTotal = round($qty * $rate, 2);
                $computedTotal += $lineTotal;
                $items[] = [
                    'description' => $cleanName,
                    'qty' => $qty,
                    'rate' => $rate,
                    'total' => $lineTotal
                ];
            }
        }

        $amount = floatval($_POST['amount'] ?? 0);
        if ($amount <= 0 && $computedTotal > 0) {
            $amount = $computedTotal;
        }

        if (empty($companyName) || $amount <= 0) {
            Session::setFlash('error', "Company Name and a valid Amount are required to generate a voucher.");
            $this->redirect('/vouchers');
        }

        // Validate & store uploaded PDF bill
        if (!isset($_FILES['bill_pdf']) || $_FILES['bill_pdf']['error'] !== UPLOAD_ERR_OK) {
            Session::setFlash('error', "Please upload a valid Bill PDF file.");
            $this->redirect('/vouchers');
        }

        $file = $_FILES['bill_pdf'];
        $origName = basename($file['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            Session::setFlash('error', "Only PDF files (.pdf) are allowed for bill attachment.");
            $this->redirect('/vouchers');
        }

        // Check PDF magic header
        $fh = fopen($file['tmp_name'], 'rb');
        $header = $fh ? fread($fh, 5) : '';
        if ($fh) fclose($fh);
        if (strpos($header, '%PDF-') !== 0) {
            Session::setFlash('error', "The uploaded file is not a valid PDF document.");
            $this->redirect('/vouchers');
        }

        $uploadDir = __DIR__ . '/../public/uploads/vouchers';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $safeFileName = 'bill_' . $societyId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $destPath = $uploadDir . '/' . $safeFileName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            Session::setFlash('error', "Failed to save uploaded bill PDF on server.");
            $this->redirect('/vouchers');
        }

        $voucherId = $this->voucherModel->create([
            'society_id' => $societyId,
            'voucher_number' => $voucherNumber,
            'voucher_date' => $_POST['voucher_date'] ?? date('Y-m-d'),
            'company_name' => $companyName,
            'bill_number' => $_POST['bill_number'] ?? null,
            'bill_date' => $_POST['bill_date'] ?? null,
            'category' => $_POST['category'] ?? 'General',
            'items_json' => json_encode($items, JSON_UNESCAPED_UNICODE),
            'amount' => $amount,
            'payment_mode' => $_POST['payment_mode'] ?? 'Bank Transfer',
            'payment_ref' => $_POST['payment_ref'] ?? null,
            'notes' => $_POST['notes'] ?? null,
            'bill_pdf_path' => 'uploads/vouchers/' . $safeFileName,
            'bill_pdf_name' => $origName,
            'created_by_user_id' => Session::get('user_id'),
            'created_by_name' => Session::get('user_name') ?? 'Authority',
            'created_by_role' => !empty(Session::get('is_admin')) ? 'System Admin' : (Session::get('user_role') ?? 'Secretary')
        ]);

        if ($voucherId) {
            Session::setFlash('success', "Voucher {$voucherNumber} generated for {$companyName} (₹" . number_format($amount, 2) . ") with attached Bill PDF!");
        } else {
            Session::setFlash('error', "Failed to save voucher record.");
        }

        $this->redirect('/vouchers');
    }

    public function getVoucherData() {
        $societyId = $this->getActiveSocietyId();
        $id = intval($_GET['id'] ?? 0);
        $voucher = $this->voucherModel->findById($id, $societyId);

        header('Content-Type: application/json; charset=utf-8');
        if (!$voucher) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Voucher not found']);
            exit();
        }

        $society = $this->societyModel->findById($societyId);
        $items = json_decode($voucher['items_json'] ?? '[]', true);
        if (!is_array($items)) $items = [];

        echo json_encode([
            'status' => 'success',
            'voucher' => [
                'id' => intval($voucher['id']),
                'voucher_number' => $voucher['voucher_number'],
                'voucher_date' => $voucher['voucher_date'],
                'company_name' => $voucher['company_name'],
                'bill_number' => $voucher['bill_number'] ?? '',
                'bill_date' => $voucher['bill_date'] ?? '',
                'category' => $voucher['category'] ?? 'General',
                'items' => $items,
                'amount' => floatval($voucher['amount']),
                'payment_mode' => $voucher['payment_mode'] ?? 'Bank Transfer',
                'payment_ref' => $voucher['payment_ref'] ?? '',
                'notes' => $voucher['notes'] ?? '',
                'bill_pdf_name' => $voucher['bill_pdf_name'] ?? 'bill.pdf',
                'created_by_name' => $voucher['created_by_name'] ?? 'Authorized Signatory',
                'created_by_role' => $voucher['created_by_role'] ?? 'Secretary'
            ],
            'society' => [
                'name' => $society['name'] ?? 'Meridian Heights CHS',
                'registration_number' => $society['registration_number'] ?? '',
                'registered_address' => $society['registered_address'] ?? '',
                'pan_number' => $society['pan_number'] ?? ''
            ]
        ]);
        exit();
    }

    public function getVoucherBill() {
        $societyId = $this->getActiveSocietyId();
        $id = intval($_GET['id'] ?? 0);
        $voucher = $this->voucherModel->findById($id, $societyId);

        if (!$voucher || empty($voucher['bill_pdf_path'])) {
            http_response_code(404);
            echo "Bill PDF not found.";
            exit();
        }

        $fullPath = __DIR__ . '/../public/' . ltrim($voucher['bill_pdf_path'], '/');
        if (!file_exists($fullPath)) {
            http_response_code(404);
            echo "Bill PDF file missing from server.";
            exit();
        }

        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $voucher['bill_pdf_name'] ?? 'bill.pdf');
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $safeName . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit();
    }

    public function deleteVoucher() {
        if (!$this->isVoucherAuthorized()) {
            Session::setFlash('error', "Permission Denied: Only authorized committee members or Admin can delete vouchers.");
            $this->redirect('/vouchers');
        }

        $societyId = $this->getActiveSocietyId();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $voucher = $this->voucherModel->findById($id, $societyId);
            if ($voucher && !empty($voucher['bill_pdf_path'])) {
                $fullPath = __DIR__ . '/../public/' . ltrim($voucher['bill_pdf_path'], '/');
                if (file_exists($fullPath)) {
                    @unlink($fullPath);
                }
            }
            $this->voucherModel->delete($id, $societyId);
            Session::setFlash('success', "Voucher deleted successfully.");
        }
        $this->redirect('/vouchers');
    }
}
