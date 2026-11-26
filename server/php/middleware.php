<?php
require_once 'config.php';
require_once 'auth.php';

class Middleware {
    private $auth;

    private function getHeader($name) {
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $headerName => $headerValue) {
                if (strcasecmp($headerName, $name) === 0) {
                    return $headerValue;
                }
            }
        }

        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$serverKey])) {
            return $_SERVER[$serverKey];
        }

        if (strcasecmp($name, 'Authorization') === 0) {
            return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        }

        return null;
    }

    private function getAuthorizationHeader() {
        $authorization = $this->getHeader('Authorization');
        if ($authorization !== null && $authorization !== '') {
            return $authorization;
        }

        $token = $this->getHeader('X-Auth-Token');
        return $token ? 'Bearer ' . $token : null;
    }
    
    public function __construct() {
        $this->auth = new Auth();
    }
    
    public function authenticate() {
        $ip = $_SERVER['REMOTE_ADDR'];
        if (!checkRateLimit('api_' . $ip, 100, 60)) {
            sendResponse(false, 'Rate limit exceeded. Please try again later.', null, 429);
        }
        
        $authHeader = $this->getAuthorizationHeader();
        if (!$authHeader) {
            logError('Missing Authorization header', ['ip' => $ip]);
            sendResponse(false, 'Authorization header required', null, 401);
        }
        
        if (strpos($authHeader, 'Bearer ') !== 0) {
            logError('Invalid token format', ['ip' => $ip]);
            sendResponse(false, 'Invalid token format. Use Bearer token.', null, 401);
        }
        
        $token = str_replace('Bearer ', '', $authHeader);
        
        if (empty($token)) {
            sendResponse(false, 'Invalid token format', null, 401);
        }
        
        if (!$this->auth->validateToken($token)) {
            logError('Invalid or expired token', ['ip' => $ip]);
            sendResponse(false, 'Invalid or expired token. Please login again.', null, 401);
        }
        
        return $token;
    }
    
    public function requireRole($role) {
        $token = $this->authenticate();
        $user = $this->auth->getUserByToken($token);
        
        if (!$user) {
            logError('User not found for token', ['token' => substr($token, 0, 10) . '...']);
            sendResponse(false, 'User not found', null, 401);
        }

        if ($user['role_name'] !== $role && $user['role_name'] !== 'admin') {
            logError('Insufficient permissions', ['user_id' => $user['user_id'], 'required' => $role, 'has' => $user['role_name']]);
            sendResponse(false, 'Insufficient permissions. ' . ucfirst($role) . ' role required.', null, 403);
        }
        
        return $user;
    }

    public function authorizeAction($action, $role) {
        $role = normalizeRoleName($role);
        $permissions = [
            'getDashboardStats' => ['admin', 'doctor', 'pathologist', 'receptionist', 'technician'],
            'getPatients' => ['doctor', 'pathologist', 'receptionist'],
            'createPatient' => ['receptionist'],
            'getTests' => ['admin', 'doctor', 'pathologist', 'receptionist', 'technician'],
            'getOrders' => ['doctor', 'pathologist', 'receptionist', 'technician'],
            'createOrder' => ['doctor', 'receptionist'],
            'submitResults' => ['technician'],
            'getDoctorResults' => ['doctor'],
            'getInvoices' => ['admin', 'receptionist'],
            'createInvoice' => ['receptionist'],
            'collectSample' => ['technician'],
            'cancelOrder' => ['admin', 'doctor', 'receptionist'],
            'updateInvoicePayment' => ['admin', 'receptionist'],
            'getNotifications' => ['admin', 'doctor', 'pathologist', 'receptionist', 'technician'],
            'markNotificationRead' => ['admin', 'doctor', 'pathologist', 'receptionist', 'technician'],
            'updateUserProfile' => ['admin', 'doctor', 'pathologist', 'receptionist', 'technician'],
            'getPendingVerification' => ['pathologist'],
            'verifyResult' => ['pathologist'],
            'getAdminUsers' => ['admin'],
            'createManagedUser' => ['admin'],
            'setManagedUserActive' => ['admin'],
            'getSystemSettings' => ['admin'],
            'updateSystemSettings' => ['admin'],
        ];

        if (!isset($permissions[$action]) || !in_array($role, $permissions[$action], true)) {
            sendResponse(false, 'You do not have permission to perform this action.', null, 403);
        }
    }
    
    public function csrfProtection() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return true;
        }

        $authHeader = $this->getAuthorizationHeader();
        if ($authHeader && strpos($authHeader, 'Bearer ') === 0) {
            return true;
        }
        
        $token = $this->getHeader('X-CSRF-Token');
        if (!$token) {
            logError('Missing CSRF token', ['ip' => $_SERVER['REMOTE_ADDR']]);
            sendResponse(false, 'CSRF token required', null, 403);
        }
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token'])) {
            logError('No CSRF token in session', ['ip' => $_SERVER['REMOTE_ADDR']]);
            sendResponse(false, 'Invalid CSRF token', null, 403);
        }
        
        if (!verifyCSRFToken($token, $_SESSION['csrf_token'])) {
            logError('CSRF token mismatch', ['ip' => $_SERVER['REMOTE_ADDR']]);
            sendResponse(false, 'Invalid CSRF token', null, 403);
        }
        
        return true;
    }
}
?>