<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';
require_once 'middleware.php';

handleCORS();

$auth = new Auth();
$middleware = new Middleware();

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

if ($method === 'GET') {
    $input = array_merge($input, $_GET);
}
      
switch ($action) {
    case 'login':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        
        $email = isset($input['email']) ? $input['email'] : '';
        $password = isset($input['password']) ? $input['password'] : '';
        
        if (empty($email) || empty($password)) {
            sendResponse(false, 'Email and password are required');
        }
        
        $result = $auth->login($email, $password);
        sendResponse($result['success'], $result['message'], $result['data'] ?? null);
        break;
        
    case 'register':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        
        $required = ['name', 'email', 'password'];
        if (!validateRequired($input, $required)) {
            sendResponse(false, 'Name, email, and password are required');
        }
        
        $result = $auth->register($input);
        sendResponse($result['success'], $result['message']);
        break;

    case 'forgotPassword':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        $result = $auth->requestPasswordReset($input['email'] ?? '');
        sendResponse($result['success'], $result['message'], $result['data'] ?? null);
        break;

    case 'resetPassword':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        if (($input['password'] ?? '') !== ($input['confirm_password'] ?? '')) {
            sendResponse(false, 'Passwords do not match');
        }
        $result = $auth->resetPassword($input);
        sendResponse($result['success'], $result['message']);
        break;
}

$token = $middleware->authenticate();

if ($method === 'POST') {
    $middleware->csrfProtection();
}

$user = $auth->getUserByToken($token);
$middleware->authorizeAction($action, strtolower($user['role_name'] ?? ''));

switch ($action) {
    
    case 'getDashboardStats':
        $result = getDashboardStats(normalizeRoleName($user['role_name'] ?? ''), (int)$user['user_id']);
        sendResponse($result['success'], $result['success'] ? 'Stats retrieved' : 'Failed to get stats', $result['data'] ?? null);
        break;


    case 'getPatients':
        $result = getPatients(normalizeRoleName($user['role_name'] ?? ''), (int)$user['user_id']);
        sendResponse($result['success'], $result['success'] ? 'Patients retrieved' : 'Failed to get patients', $result['data'] ?? null);
        break;
        
    case 'createPatient':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        
        if (!isset($input['full_name']) || empty($input['full_name'])) {
            sendResponse(false, 'Patient name is required');
        }
        
        $result = createPatient($input);
        sendResponse($result['success'], $result['message']);
        break;
    
    case 'getTests':
        $result = getTests();
        sendResponse($result['success'], $result['success'] ? 'Tests retrieved' : 'Failed to get tests', $result['data'] ?? null);
        break;
    
    case 'getOrders':
        $status = isset($input['status']) ? $input['status'] : null;
        $limit = isset($input['limit']) ? (int)$input['limit'] : null;
        $result = getOrders($status, $limit, normalizeRoleName($user['role_name'] ?? ''), (int)$user['user_id']);
        sendResponse($result['success'], $result['success'] ? 'Orders retrieved' : 'Failed to get orders', $result['data'] ?? null);
        break;

    case 'getDoctorResults':
        $result = getDoctorResults((int)$user['user_id']);
        sendResponse($result['success'], $result['success'] ? 'Verified results retrieved' : ($result['message'] ?? 'Failed to get results'), $result['data'] ?? null);
        break;

    case 'getPendingVerification':
        $result = getPendingVerification();
        sendResponse($result['success'], $result['success'] ? 'Pending results retrieved' : ($result['message'] ?? 'Failed to get results'), $result['data'] ?? null);
        break;

    case 'verifyResult':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        if (!isset($input['result_id'])) {
            sendResponse(false, 'Result ID is required');
        }
        $result = verifyResult((int)$input['result_id'], (int)$user['user_id']);
        sendResponse($result['success'], $result['message']);
        break;
        
    case 'createOrder':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        
        if (!isset($input['patient_id']) || empty($input['patient_id'])) {
            sendResponse(false, 'Patient ID is required');
        }
        
        if (!isset($input['tests']) || empty($input['tests'])) {
            sendResponse(false, 'At least one test is required');
        }
        
        if (normalizeRoleName($user['role_name'] ?? '') === 'doctor') {
            $doctorStmt = $pdo->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
            $doctorStmt->execute([(int)$user['user_id']]);
            $doctorId = $doctorStmt->fetchColumn();
            if (!$doctorId) {
                sendResponse(false, 'Your account is not linked to a doctor profile. Contact an administrator.', null, 403);
            }
            $input['doctor_id'] = (int)$doctorId;
        }

        $result = createOrder($input);
        sendResponse($result['success'], $result['message']);
        break;
    
    case 'submitResults':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        
        if (!isset($input['order_id']) || empty($input['order_id'])) {
            sendResponse(false, 'Order ID is required');
        }
        
        if (!isset($input['results']) || empty($input['results'])) {
            sendResponse(false, 'Results data is required');
        }
        
        $input['user_id'] = $user['user_id'] ?? 1;
        
        $result = submitResults($input);
        sendResponse($result['success'], $result['message']);
        break;
    
    case 'getInvoices':
        $result = getInvoices();
        sendResponse($result['success'], $result['success'] ? 'Invoices retrieved' : 'Failed to get invoices', $result['data'] ?? null);
        break;
        
    case 'createInvoice':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        
        if (!isset($input['order_id']) || empty($input['order_id'])) {
            sendResponse(false, 'Order ID is required');
        }
        
        $result = createInvoice($input['order_id']);
        sendResponse($result['success'], $result['message']);
        break;

    case 'collectSample':
        if ($method !== 'POST') sendResponse(false, 'Method not allowed', null, 405);
        $result = collectSample($input, (int)$user['user_id']);
        sendResponse($result['success'], $result['message'], $result['data'] ?? null);
        break;

    case 'cancelOrder':
        if ($method !== 'POST') sendResponse(false, 'Method not allowed', null, 405);
        $result = cancelOrder((int)($input['order_id'] ?? 0), $input['reason'] ?? '', (int)$user['user_id']);
        sendResponse($result['success'], $result['message'], $result['data'] ?? null);
        break;

    case 'updateInvoicePayment':
        if ($method !== 'POST') sendResponse(false, 'Method not allowed', null, 405);
        $result = updateInvoicePayment(
            (int)($input['invoice_id'] ?? 0),
            (float)($input['amount'] ?? 0),
            $input['payment_status'] ?? 'unpaid',
            (int)$user['user_id']
        );
        sendResponse($result['success'], $result['message'], $result['data'] ?? null);
        break;

    case 'getNotifications':
        $result = getNotifications((int)$user['user_id']);
        sendResponse($result['success'], $result['success'] ? 'Notifications retrieved' : $result['message'], $result['data'] ?? null);
        break;

    case 'markNotificationRead':
        if ($method !== 'POST') sendResponse(false, 'Method not allowed', null, 405);
        $result = markNotificationRead((int)($input['notification_id'] ?? 0), (int)$user['user_id']);
        sendResponse($result['success'], $result['message']);
        break;

    case 'updateUserProfile':
        if ($method !== 'POST') sendResponse(false, 'Method not allowed', null, 405);
        $result = updateUserProfile($input, (int)$user['user_id']);
        sendResponse($result['success'], $result['message'], $result['data'] ?? null);
        break;

    case 'getAdminUsers':
        $result = getAdminUsers();
        sendResponse($result['success'], $result['success'] ? 'Users retrieved' : $result['message'], $result['data'] ?? null);
        break;

    case 'createManagedUser':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        $result = createManagedUser($input, (int)$user['user_id']);
        sendResponse($result['success'], $result['message']);
        break;

    case 'setManagedUserActive':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        $result = setManagedUserActive((int)($input['user_id'] ?? 0), (bool)($input['is_active'] ?? false), (int)$user['user_id']);
        sendResponse($result['success'], $result['message']);
        break;

    case 'getSystemSettings':
        $result = getSystemSettings();
        sendResponse($result['success'], $result['success'] ? 'Settings retrieved' : $result['message'], $result['data'] ?? null);
        break;

    case 'updateSystemSettings':
        if ($method !== 'POST') {
            sendResponse(false, 'Method not allowed', null, 405);
        }
        $result = updateSystemSettings($input, (int)$user['user_id']);
        sendResponse($result['success'], $result['message'], $result['data'] ?? null);
        break;
    
    default:
        sendResponse(false, 'Invalid action', null, 400);
        break;
}
?>
