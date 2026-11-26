<?php
require_once 'config.php';

class Auth {
    private $pdo;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
    }
    
    public function login($email, $password) {
        $email = sanitize($email);
        $password = trim($password);
        
        $ip = $_SERVER['REMOTE_ADDR'];
        if (!checkRateLimit('login_' . $ip, 5, 300)) {
            return ['success' => false, 'message' => 'Too many login attempts. Please wait 5 minutes.'];
        }
        
        if (!isValidEmail($email)) {
            logError('Invalid email format', ['email' => $email]);
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        try {
            $stmt = $this->pdo->prepare("SELECT u.*, r.role_name, d.name as department_name
                                         FROM users u
                                         LEFT JOIN roles r ON u.role_id = r.role_id
                                         LEFT JOIN departments d ON u.department_id = d.department_id
                                         WHERE u.email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user) {
                logError('Login failed - user not found', ['email' => $email]);
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            if (!verifyPassword($password, $user['password'])) {
                logError('Login failed - invalid password', ['email' => $email]);
                return ['success' => false, 'message' => 'Invalid credentials'];
            }

            if (!(int)$user['is_active']) {
                logInfo('Login blocked - account pending administrator approval', ['user_id' => $user['user_id']]);
                return ['success' => false, 'message' => 'Your account is waiting for administrator approval.'];
            }
            
            $token = bin2hex(random_bytes(32));
            
            $updateStmt = $this->pdo->prepare("UPDATE users SET token = ?, last_login = NOW() WHERE user_id = ?");
            $updateStmt->execute([$token, $user['user_id']]);
            
            unset($user['password']);
            
            logInfo('User logged in', ['user_id' => $user['user_id'], 'email' => $email]);
            
            return [
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'token' => $token,
                    'user' => $user
                ]
            ];
        } catch (PDOException $e) {
            logError('Login error', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }
    }
    
    public function register($data) {
        $name = sanitize($data['name']);
        $email = sanitize($data['email']);
        $password = $data['password'];
        $phone = isset($data['phone']) ? sanitize($data['phone']) : '';
        $roleName = isset($data['role']) ? sanitize($data['role']) : 'technician';
        
        if (empty($name) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Name, email, and password are required'];
        }
        
        if (!isValidEmail($email)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        if (!isValidPassword($password)) {
            return ['success' => false, 'message' => 'Password must be 8-72 characters with upper, lower, number, and special character'];
        }
        
        if (!empty($phone) && !isValidPhone($phone)) {
            return ['success' => false, 'message' => 'Invalid phone number format (e.g., 0712345678)'];
        }
        
        try {
            $checkStmt = $this->pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $checkStmt->execute([$email]);
            
            if ($checkStmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Email already registered'];
            }
            
            $roleStmt = $this->pdo->prepare("SELECT role_id FROM roles WHERE role_name = ?");
            $roleStmt->execute([$roleName]);
            $role = $roleStmt->fetch();
            
            if (!$role) {
                return ['success' => false, 'message' => 'Invalid role selected'];
            }
            
            $hashedPassword = hashPassword($password);
            
            $insertStmt = $this->pdo->prepare("INSERT INTO users (name, email, password, role_id, phone, is_active)
                                               VALUES (?, ?, ?, ?, ?, 0)");
            $insertStmt->execute([$name, $email, $hashedPassword, $role['role_id'], $phone]);
            
            logInfo('User registered', ['email' => $email, 'role' => $roleName]);
            
            return ['success' => true, 'message' => 'Registration submitted. An administrator must approve your account before you can log in.'];
        } catch (PDOException $e) {
            logError('Registration error', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
    }

    public function requestPasswordReset($email) {
        $email = sanitize($email);

        if (!isValidEmail($email)) {
            return ['success' => false, 'message' => 'Please enter a valid email address'];
        }

        try {
            $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                return ['success' => true, 'message' => 'If an account exists with this email, a reset link has been sent.'];
            }

            $resetToken = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $updateStmt = $this->pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE user_id = ?");
            $updateStmt->execute([$resetToken, $expiry, $user['user_id']]);

            logInfo('Password reset requested', ['user_id' => $user['user_id'], 'email' => $email]);
            return [
                'success' => true,
                'message' => 'Password reset link has been sent to your email.',
                'data' => ['token' => $resetToken],
            ];
        } catch (PDOException $e) {
            logError('Password reset error', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Failed to process request. Please try again.'];
        }
    }

    public function resetPassword($data) {
        $token = sanitize($data['token'] ?? '');
        $password = $data['password'] ?? '';

        if (empty($token) || !isValidPassword($password)) {
            return ['success' => false, 'message' => 'Password must be 8-72 characters with upper, lower, number, and special character'];
        }

        try {
            $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE reset_token = ? AND reset_expiry > NOW() AND is_active = 1");
            $stmt->execute([$token]);
            $user = $stmt->fetch();

            if (!$user) {
                return ['success' => false, 'message' => 'Invalid or expired reset link. Please request a new one.'];
            }

            $hashedPassword = hashPassword($password);
            $updateStmt = $this->pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL WHERE user_id = ?");
            $updateStmt->execute([$hashedPassword, $user['user_id']]);
            logInfo('Password reset successful', ['user_id' => $user['user_id']]);
            return ['success' => true, 'message' => 'Password reset successful! You can now login with your new password.'];
        } catch (PDOException $e) {
            logError('Password reset error', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Failed to reset password. Please try again.'];
        }
    }
    
    public function validateToken($token) {
        try {
            $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE token = ? AND is_active = 1");
            $stmt->execute([$token]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            logError('Token validation error', ['error' => $e->getMessage()]);
            return false;
        }
    }          
    
    public function getUserByToken($token) {
        try {
            $stmt = $this->pdo->prepare("SELECT u.*, r.role_name 
                                         FROM users u 
                                         JOIN roles r ON u.role_id = r.role_id 
                                         WHERE u.token = ? AND u.is_active = 1");
            $stmt->execute([$token]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            logError('Get user by token error', ['error' => $e->getMessage()]);
            return null;
        }
    }
}
?>
