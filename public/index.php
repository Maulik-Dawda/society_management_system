<?php

// Enable error reporting for debugging
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../core/App.php';

try {
    $app = new App();

    // REST API Routes (for WhatsApp Chatbot & External Integrations)
    // WhatsApp Chatbot Dedicated Integration Routes
    $app->post('/api/v1/whatsapp/user', ['ApiController', 'whatsappVerifyUser']);
    $app->get('/api/v1/whatsapp/user', ['ApiController', 'whatsappGetUserData']);
    $app->post('/api/v1/whatsapp/verify-user', ['ApiController', 'whatsappVerifyUser']);
    $app->get('/api/v1/whatsapp/verify-user', ['ApiController', 'whatsappVerifyUser']);
    $app->get('/api/v1/whatsapp/user-data', ['ApiController', 'whatsappGetUserData']);
    $app->post('/api/v1/whatsapp/user-data', ['ApiController', 'whatsappGetUserData']);

    // Role-based Options, Notice PDF, Multi-Image Complaint, & 4-Mode Payment APIs
    $app->get('/api/v1/whatsapp/options', ['ApiController', 'whatsappGetRoleOptions']);
    $app->get('/api/v1/users/options', ['ApiController', 'whatsappGetRoleOptions']);

    $app->post('/api/v1/whatsapp/notices/upload', ['ApiController', 'whatsappUploadNoticePdf']);
    $app->post('/api/v1/notices/upload-pdf', ['ApiController', 'whatsappUploadNoticePdf']);
    $app->get('/api/v1/whatsapp/notices/deliver', ['ApiController', 'whatsappDeliverNoticePdf']);
    $app->get('/api/v1/notices/deliver', ['ApiController', 'whatsappDeliverNoticePdf']);

    $app->post('/api/v1/whatsapp/complaints/register', ['ApiController', 'whatsappRegisterComplaint']);
    $app->post('/api/v1/complaints/register', ['ApiController', 'whatsappRegisterComplaint']);
    $app->get('/api/v1/whatsapp/complaints/send-to-authorities', ['ApiController', 'whatsappSendComplaintToAuthorities']);
    $app->get('/api/v1/complaints/send-to-committee', ['ApiController', 'whatsappSendComplaintToAuthorities']);

    $app->get('/api/v1/whatsapp/payments/options', ['ApiController', 'whatsappPaymentOptions']);
    $app->post('/api/v1/whatsapp/payments/cheque', ['ApiController', 'whatsappSubmitChequePayment']);
    $app->get('/api/v1/whatsapp/payments/upi-qr', ['ApiController', 'whatsappGetUpiQr']);
    $app->post('/api/v1/whatsapp/payments/upi-proof', ['ApiController', 'whatsappSubmitUpiProof']);
    $app->get('/api/v1/whatsapp/payments/bank-details', ['ApiController', 'whatsappGetBankDetails']);
    $app->post('/api/v1/whatsapp/payments/bank-proof', ['ApiController', 'whatsappSubmitBankProof']);
    $app->get('/api/v1/whatsapp/payments/transactions', ['ApiController', 'whatsappGetTransactions']);
    $app->post('/api/v1/whatsapp/payments/approve', ['ApiController', 'whatsappApproveTransaction']);
    $app->get('/api/v1/whatsapp/payments/approved-message', ['ApiController', 'whatsappGetApprovedMessage']);

    $app->get('/api/v1/auth/login', ['ApiController', 'login']);
    $app->post('/api/v1/auth/login', ['ApiController', 'login']);
    $app->get('/api/v1/auth/user-login', ['ApiController', 'userLogin']);
    $app->post('/api/v1/auth/user-login', ['ApiController', 'userLogin']);
    $app->get('/api/v1/auth/select-society', ['ApiController', 'selectSocietyApi']);
    $app->post('/api/v1/auth/select-society', ['ApiController', 'selectSocietyApi']);
    $app->get('/api/v1/auth/get-flat-no', ['ApiController', 'getFlatNoApi']);
    $app->post('/api/v1/auth/get-flat-no', ['ApiController', 'getFlatNoApi']);
    $app->get('/api/v1/users/flats', ['ApiController', 'getFlatNoApi']);
    $app->get('/api/v1/auth/get-user-role', ['ApiController', 'getUserRoleApi']);
    $app->post('/api/v1/auth/get-user-role', ['ApiController', 'getUserRoleApi']);
    $app->get('/api/v1/users/roles', ['ApiController', 'getUserRoleApi']);
    $app->get('/api/v1/users/check-mobile', ['ApiController', 'checkMobile']);
    $app->get('/api/v1/societies', ['ApiController', 'getSocieties']);
    $app->post('/api/v1/societies/register', ['ApiController', 'registerSociety']);
    $app->get('/api/v1/members', ['ApiController', 'getMembers']);
    $app->post('/api/v1/members/add', ['ApiController', 'addMember']);
    $app->post('/api/v1/members/update-role', ['ApiController', 'updateMemberRole']);
    $app->get('/api/v1/notices', ['ApiController', 'getNotices']);
    $app->get('/api/v1/notices/add', ['ApiController', 'addNotice']);
    $app->post('/api/v1/notices/add', ['ApiController', 'addNotice']);
    $app->get('/api/v1/notices/create', ['ApiController', 'addNotice']);
    $app->post('/api/v1/notices/create', ['ApiController', 'addNotice']);

    $app->get('/api/v1/complaints', ['ApiController', 'getComplaints']);
    $app->get('/api/v1/complaints/add', ['ApiController', 'addComplaint']);
    $app->post('/api/v1/complaints/add', ['ApiController', 'addComplaint']);
    $app->get('/api/v1/complaints/create', ['ApiController', 'addComplaint']);
    $app->post('/api/v1/complaints/create', ['ApiController', 'addComplaint']);
    $app->post('/api/v1/complaints/update-status', ['ApiController', 'updateComplaintStatus']);

    // Define Web Auth Routes
    $app->get('/', ['AuthController', 'login']);
    $app->get('/login', ['AuthController', 'login']);
    $app->post('/login', ['AuthController', 'processLogin']);

    $app->get('/select-society', ['AuthController', 'selectSocietyPage']);
    $app->post('/select-society', ['AuthController', 'chooseSociety']);
    $app->get('/select-active-society', ['SocietyController', 'selectActiveSociety']);

    $app->get('/register', ['AuthController', 'register']);
    $app->post('/register', ['AuthController', 'processRegister']);
    $app->get('/logout', ['AuthController', 'logout']);

    // Define Dashboard Route
    $app->get('/dashboard', ['DashboardController', 'index']);

    // Define Society Module Routes & Actions
    $app->get('/registration', ['SocietyController', 'registration']);
    $app->post('/registration', ['SocietyController', 'processRegistration']);
    $app->get('/society-registration', ['SocietyController', 'registration']);
    $app->get('/society/registration', ['SocietyController', 'registration']);
    $app->post('/societies/import-excel', ['SocietyController', 'importSocietiesExcel']);
    $app->get('/societies/demo-sheet', ['SocietyController', 'downloadSocietyDemoSheet']);

    $app->get('/members', ['SocietyController', 'members']);
    $app->post('/members/add', ['SocietyController', 'addMember']);
    $app->post('/members/import-excel', ['SocietyController', 'importMembersExcel']);
    $app->get('/members/demo-sheet', ['SocietyController', 'downloadMemberDemoSheet']);
    $app->get('/society/members', ['SocietyController', 'members']);

    $app->get('/committee', ['SocietyController', 'committee']);
    $app->post('/committee/assign', ['SocietyController', 'assignCommitteeRole']);
    $app->get('/society/committee', ['SocietyController', 'committee']);

    $app->get('/complaints', ['ComplaintController', 'index']);
    $app->post('/complaints/add', ['ComplaintController', 'add']);
    $app->post('/complaints/update-status', ['ComplaintController', 'updateStatus']);
    $app->get('/society/complaints', ['ComplaintController', 'index']);

    $app->get('/notices', ['SocietyController', 'notices']);
    $app->post('/notices/add', ['SocietyController', 'addNotice']);
    $app->get('/notices/pdf', ['SocietyController', 'viewNoticePdf']);
    $app->get('/society/notices', ['SocietyController', 'notices']);

    $app->get('/vehicles', ['SocietyController', 'vehicles']);
    $app->post('/vehicles/add', ['SocietyController', 'addVehicle']);
    $app->get('/society/vehicles', ['SocietyController', 'vehicles']);
    $app->get('/parking', ['SocietyController', 'vehicles']);
    $app->post('/parking/allocate', ['SocietyController', 'allocateParking']);
    $app->post('/parking/update', ['SocietyController', 'updateParking']);
    $app->post('/parking/delete', ['SocietyController', 'deleteParking']);

    // Define Finance Module Routes & Actions
    $app->get('/maintenance', ['FinanceController', 'maintenance']);
    $app->post('/maintenance/generate', ['FinanceController', 'generateBills']);
    $app->get('/finance/maintenance', ['FinanceController', 'maintenance']);

    $app->get('/payments', ['FinanceController', 'payments']);
    $app->post('/payments/collect', ['FinanceController', 'collectPayment']);
    $app->post('/payments/approve', ['FinanceController', 'approvePayment']);
    $app->post('/payments/reject', ['FinanceController', 'rejectPayment']);
    $app->get('/payments/proof', ['FinanceController', 'viewProof']);
    $app->get('/finance/payments', ['FinanceController', 'payments']);

    $app->get('/expenses', ['FinanceController', 'expenses']);
    $app->post('/expenses/add', ['FinanceController', 'addExpense']);
    $app->get('/finance/expenses', ['FinanceController', 'expenses']);

    $app->get('/vouchers', ['FinanceController', 'vouchers']);
    $app->get('/finance/vouchers', ['FinanceController', 'vouchers']);
    $app->post('/vouchers/create', ['FinanceController', 'createVoucher']);
    $app->get('/vouchers/data', ['FinanceController', 'getVoucherData']);
    $app->get('/vouchers/bill', ['FinanceController', 'getVoucherBill']);
    $app->post('/vouchers/delete', ['FinanceController', 'deleteVoucher']);

    $app->get('/reports', ['FinanceController', 'reports']);
    $app->get('/reports/tally-export', ['FinanceController', 'tallyExport']);
    $app->get('/finance/reports', ['FinanceController', 'reports']);

    // Dispatch Application Router
    $app->run();
} catch (Exception $e) {
    http_response_code(200);
    $errorMessage = $e->getMessage();
    require_once __DIR__ . '/../views/setup_error.php';
    exit();
} catch (Error $e) {
    http_response_code(200);
    $errorMessage = $e->getMessage();
    require_once __DIR__ . '/../views/setup_error.php';
    exit();
}
