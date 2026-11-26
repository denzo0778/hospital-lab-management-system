<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hospital_lab_system');

define('RATE_LIMIT', 100);
define('RATE_LIMIT_WINDOW', 60);

define('CORS_ALLOWED_ORIGINS', [
    'http://localhost:8081',
    'http://localhost:19000',
    'http://localhost:19006',
    'http://192.168.1.*',
    'http://10.0.2.2:*'
]);

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

date_default_timezone_set('Africa/Nairobi');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]
    );
} catch (PDOException $e) {
    logError('Database connection failed', ['error' => $e->getMessage()]);
    sendResponse(false, 'Database connection failed', null, 500);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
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

function generateCSRFToken() {
    return bin2hex(random_bytes(32));
}

function verifyCSRFToken($token, $sessionToken) {
    if (empty($token) || empty($sessionToken)) return false;
    return hash_equals($sessionToken, $token);
}

function sendResponse($success, $message, $data = null, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit();
}

function logError($message, $context = []) {
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' - ' . json_encode($context) : '';
    $logEntry = "[{$timestamp}] ERROR: {$message}{$contextStr}" . PHP_EOL;
    error_log($logEntry, 3, __DIR__ . '/../logs/error.log');
}

function logInfo($message, $context = []) {
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' - ' . json_encode($context) : '';
    $logEntry = "[{$timestamp}] INFO: {$message}{$contextStr}" . PHP_EOL;
    error_log($logEntry, 3, __DIR__ . '/../logs/error.log');
}

function checkRateLimit($identifier, $limit = RATE_LIMIT, $window = RATE_LIMIT_WINDOW) {
    global $pdo;
    
    try {
        $cleanStmt = $pdo->prepare("DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL ? SECOND)");
        $cleanStmt->execute([$window]);
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rate_limits 
                               WHERE identifier = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)");
        $stmt->execute([$identifier, $window]);
        $result = $stmt->fetch();
        
        if ($result['count'] >= $limit) {
            logError('Rate limit exceeded', ['identifier' => $identifier, 'count' => $result['count']]);
            return false;
        }
        
        $insertStmt = $pdo->prepare("INSERT INTO rate_limits (identifier, created_at) VALUES (?, NOW())");
        $insertStmt->execute([$identifier]);
        
        return true;
    } catch (PDOException $e) {
        logError('Rate limit check failed', ['error' => $e->getMessage()]);
        return true;
    }
}

function handleCORS() {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $isAllowed = false;
    
    foreach (CORS_ALLOWED_ORIGINS as $allowed) {
        if (strpos($allowed, '*') !== false) {
            $pattern = str_replace('\\*', '.*', preg_quote($allowed, '~'));
            if (preg_match('~^' . $pattern . '$~', $origin)) {
                $isAllowed = true;
                break;
            }
        } elseif ($origin === $allowed) {
            $isAllowed = true;
            break;
        }
    }

    $originHost = parse_url($origin, PHP_URL_HOST);
    $requestHost = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    $originScheme = parse_url($origin, PHP_URL_SCHEME);
    if ($originHost && $originHost === $requestHost && in_array($originScheme, ['http', 'https'], true)) {
        $isAllowed = true;
    }
    
    if ($isAllowed) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
    }
    
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Auth-Token, X-CSRF-Token');
    header('Access-Control-Max-Age: 86400');
    
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPhone($phone) {
    return preg_match('/^0[0-9]{9}$/', $phone);
}

function isValidDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function isValidPassword($password) {
    return preg_match('/^(?=.{8,72}$)(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d])\S+$/', $password);
}

function validateRequired($data, $fields) {
    foreach ($fields as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            return false;
        }
    }
    return true;
}
?>