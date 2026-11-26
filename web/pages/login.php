<?php
require_once '../includes/config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$csrf_token = getCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        
        $ip = $_SERVER['REMOTE_ADDR'];
        if (!checkRateLimit('web_login_' . $ip, 5, 300)) {
            $error = 'Too many login attempts. Please wait 5 minutes.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM users u
                                      JOIN roles r ON u.role_id = r.role_id
                                      WHERE u.email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user) {
                    if (verifyPassword($password, $user['password'])) {
                        if (!(int)$user['is_active']) {
                            $error = 'Your account is waiting for administrator approval.';
                            logInfo('Login blocked - account pending approval', ['email' => $email]);
                        } else {
                            regenerateSession();
                            
                            $_SESSION['user_id'] = $user['user_id'];
                            $_SESSION['user_name'] = $user['name'];
                            $_SESSION['user_role'] = $user['role_name'];
                            $_SESSION['login_time'] = time();
                            
                            $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                            $updateStmt->execute([$user['user_id']]);
                            
                            logInfo('User logged in', ['user_id' => $user['user_id'], 'email' => $email]);
                            header('Location: dashboard.php');
                            exit();
                        }
                    } else {
                        $error = 'Invalid credentials';
                        logError('Login failed - invalid password', ['email' => $email]);
                    }
                } else {
                    $error = 'Invalid credentials';
                    logError('Login failed - user not found', ['email' => $email]);
                }
            } catch (PDOException $e) {
                logError('Login error', ['error' => $e->getMessage()]);
                $error = 'Login failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hospital Lab System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(14, 30, 62, 0.72), rgba(14, 30, 62, 0.72)),
                url('../assets/images/hospital1.jpg') center/cover no-repeat;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.96);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.3);
        }
        .login-title {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        .login-title h2 {
            font-weight: 700;
        }
        .login-logo {
            display: block;
            width: 170px;
            height: auto;
            margin: 0 auto 16px;
            border-radius: 8px;
        }
        .login-title p {
            color: #666;
            font-size: 14px;
        }
        .btn-primary {
            background: #667eea;
            border: none;
            width: 100%;
            padding: 12px;
            font-weight: 600;
        }
        .btn-primary:hover {
            background: #5a67d8;
        }
        .password-input-group .form-control {
            border-right: 0;
        }
        .password-toggle {
            background: #fff;
            border: 1px solid #ced4da;
            border-left: 0;
            color: #6c757d;
            padding: 0 12px;
        }
        .password-toggle:hover,
        .password-toggle:focus {
            background: #f8f9fa;
            color: #495057;
        }
        .forgot-link {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        .forgot-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-title">
            <img class="login-logo" src="../assets/images/logo.jpg" alt="Hospital Lab Management System">
            <h2>Hospital Lab</h2>
            <p>Management System</p>
        </div>
        
        <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group password-input-group">
                    <input type="password" name="password" id="password" class="form-control"
                           placeholder="Enter your password" required>
                    <button type="button" class="password-toggle" id="passwordToggle"
                            aria-label="Show password" title="Show password">&#128065;</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Login</button>
        </form>
        
        <div class="text-center mt-3">
            <a href="forgot_password.php" class="forgot-link">🔑 Forgot Password?</a>
        </div>
        <div class="text-center mt-1">
            <a href="register.php" style="color: #667eea; text-decoration: none;">Don't have an account? Register</a>
        </div>
    </div>
    <script>
        document.getElementById('passwordToggle').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            this.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            this.setAttribute('title', isPassword ? 'Hide password' : 'Show password');
        });
    </script>
</body>
</html>