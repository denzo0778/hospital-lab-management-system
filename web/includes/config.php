<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'hospital_lab_system';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function normalizeRoleName($role) {
    $role = strtolower(str_replace([' ', '-'], '_', trim((string)$role)));
    if (in_array($role, ['lab_technician', 'laboratory_technician', 'medical_laboratory_scientist'], true)) {
        return 'technician';
    }
    if (in_array($role, ['lab_pathologist', 'senior_lab_physician'], true)) {
        return 'pathologist';
    }
    return $role;
}

function formatCurrency($amount) {
    return 'UGX ' . number_format((float)$amount, 0);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPhone($phone) {
    return preg_match('/^0[0-9]{9}$/', $phone);
}

function isValidPassword($password) {
    return preg_match('/^(?=.{8,72}$)(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d])\S+$/', $password);
}

function getCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function checkRateLimit($identifier, $limit = 5, $window = 300) {
    if (!isset($_SESSION['rate_limit_' . $identifier])) {
        $_SESSION['rate_limit_' . $identifier] = [
            'count' => 1,
            'first_attempt' => time()
        ];
        return true;
    }
    
    $data = $_SESSION['rate_limit_' . $identifier];
    $time_elapsed = time() - $data['first_attempt'];
    
    if ($time_elapsed > $window) {
        $_SESSION['rate_limit_' . $identifier] = [
            'count' => 1,
            'first_attempt' => time()
        ];
        return true;
    }
    
    if ($data['count'] >= $limit) {
        return false;
    }
    
    $_SESSION['rate_limit_' . $identifier]['count']++;
    return true;
}

function logInfo($message, $context = []) {
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' - ' . json_encode($context) : '';
    $logEntry = "[{$timestamp}] INFO: {$message}{$contextStr}" . PHP_EOL;
    $logDir = __DIR__ . '/../../server/logs/';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    error_log($logEntry, 3, $logDir . 'error.log');
}

function logError($message, $context = []) {
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' - ' . json_encode($context) : '';
    $logEntry = "[{$timestamp}] ERROR: {$message}{$contextStr}" . PHP_EOL;
    $logDir = __DIR__ . '/../../server/logs/';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    error_log($logEntry, 3, $logDir . 'error.log');
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.gc_maxlifetime', 3600);
    ini_set('session.use_only_cookies', 1);
    
    session_start();
}

function regenerateSession() {
    session_regenerate_id(true);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function rolePageAccess() {
    return [
        'admin' => ['dashboard.php', 'test_catalog.php', 'reports.php', 'invoices.php', 'invoice_details.php', 'users.php', 'settings.php'],
        'doctor' => ['dashboard.php', 'orders.php', 'order_details.php', 'patients.php', 'patient_details.php', 'tests.php', 'reports.php'],
        'receptionist' => ['dashboard.php', 'orders.php', 'order_details.php', 'patients.php', 'patient_details.php', 'tests.php', 'invoices.php', 'invoice_details.php', 'reports.php'],
        'technician' => ['dashboard.php', 'orders.php', 'order_details.php', 'enter_results.php', 'tests.php', 'reports.php'],
        'pathologist' => ['dashboard.php', 'orders.php', 'order_details.php', 'results.php', 'patients.php', 'patient_details.php', 'tests.php', 'reports.php']
    ];
}

function currentUserRole() {
    $user = getUserData();
    return normalizeRoleName($user['role_name'] ?? $_SESSION['user_role'] ?? '');
}

function canAccessPage($page, $role = null) {
    $role = $role ?: currentUserRole();
    $access = rolePageAccess();
    return isset($access[$role]) && in_array($page, $access[$role], true);
}

function denyAccess() {
    http_response_code(403);
    exit('Access denied. You do not have permission to view this page.');
}

function requirePageAccess($page = null) {
    requireLogin();
    $page = $page ?: basename($_SERVER['PHP_SELF']);
    if (!canAccessPage($page)) {
        denyAccess();
    }
}

function requireRole($roles) {
    requireLogin();
    $roles = (array)$roles;
    if (!in_array(currentUserRole(), $roles, true)) {
        denyAccess();
    }
}

function getUserData() {
    global $pdo;
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        $user_id = $_SESSION['user_id'];
        $stmt = $pdo->prepare("SELECT u.*, r.role_name, d.name as department_name 
                              FROM users u 
                              LEFT JOIN roles r ON u.role_id = r.role_id 
                              LEFT JOIN departments d ON u.department_id = d.department_id 
                              WHERE u.user_id = ?");
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

function logout() {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
?>