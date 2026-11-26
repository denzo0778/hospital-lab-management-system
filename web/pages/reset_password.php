<?php
require_once '../includes/config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';
$token = isset($_GET['token']) ? sanitize($_GET['token']) : '';
$valid_token = false;
$user_id = null;

if (!empty($token)) {
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM users 
                               WHERE reset_token = ? 
                               AND reset_expiry > NOW() 
                               AND is_active = 1");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            $valid_token = true;
            $user_id = $user['user_id'];
        } else {
            $error = 'Invalid or expired reset link. Please request a new one.';
            logError('Invalid password reset token', ['token' => substr($token, 0, 10) . '...']);
        }
    } catch (PDOException $e) {
        logError('Token validation error', ['error' => $e->getMessage()]);
        $error = 'Invalid reset link. Please try again.';
    }
}

$csrf_token = getCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } elseif (!isset($_POST['user_id']) || empty($_POST['user_id'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $user_id = (int)$_POST['user_id'];
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (!isValidPassword($password)) {
            $error = 'Password must be 8-72 characters with upper, lower, number, and special character';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT user_id FROM users 
                                       WHERE user_id = ? 
                                       AND reset_token = ? 
                                       AND reset_expiry > NOW() 
                                       AND is_active = 1");
                $stmt->execute([$user_id, $token]);
                
                if ($stmt->rowCount() === 0) {
                    $error = 'Invalid or expired reset link. Please request a new one.';
                } else {
                    $hashedPassword = hashPassword($password);
                    $updateStmt = $pdo->prepare("UPDATE users 
                                                SET password = ?, 
                                                    reset_token = NULL, 
                                                    reset_expiry = NULL 
                                                WHERE user_id = ?");
                    $updateStmt->execute([$hashedPassword, $user_id]);
                    
                    logInfo('Password reset successful', ['user_id' => $user_id]);
                    $success = 'Password reset successful! You can now login with your new password.';
                    
                    $token = '';
                    $valid_token = false;
                }
            } catch (PDOException $e) {
                logError('Password reset error', ['error' => $e->getMessage()]);
                $error = 'Failed to reset password. Please try again.';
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
    <title>Reset Password - Hospital Lab System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .reset-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .reset-title {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        .reset-title h2 {
            font-weight: 700;
        }
        .reset-title p {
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
        .btn-success {
            background: #28a745;
            border: none;
            width: 100%;
            padding: 12px;
            font-weight: 600;
        }
        .btn-success:hover {
            background: #218838;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #667eea;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .password-requirements {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .password-strength {
            height: 4px;
            border-radius: 2px;
            margin-top: 5px;
            transition: all 0.3s ease;
            width: 0%;
        }
        .strength-weak { width: 25%; background: #dc3545; }
        .strength-fair { width: 50%; background: #ffc107; }
        .strength-good { width: 75%; background: #17a2b8; }
        .strength-strong { width: 100%; background: #28a745; }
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
    </style>
</head>
<body>
    <div class="reset-card">
        <div class="reset-title">
            <h2>🔑 Reset Password</h2>
            <p>Enter your new password below</p>
        </div>
        
        <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <div class="text-center mt-3">
            <a href="login.php" class="btn btn-success">Go to Login</a>
        </div>
        <?php elseif ($valid_token): ?>
        <form method="POST" id="resetForm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
            
            <div class="mb-3">
                <label class="form-label">New Password *</label>
                <div class="input-group password-input-group">
                    <input type="password" name="password" id="password" class="form-control"
                           placeholder="Min 8 characters" required>
                    <button type="button" class="password-toggle" data-password-target="password"
                            aria-label="Show password" title="Show password">&#128065;</button>
                </div>
                <div class="password-requirements">
                    Requirements: 8-72 chars, upper, lower, number, special
                </div>
                <div class="password-strength" id="strengthBar"></div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Confirm Password *</label>
                <div class="input-group password-input-group">
                    <input type="password" name="confirm_password" id="confirm_password"
                           class="form-control" placeholder="Confirm your new password" required>
                    <button type="button" class="password-toggle" data-password-target="confirm_password"
                            aria-label="Show password" title="Show password">&#128065;</button>
                </div>
                <div class="invalid-feedback" id="passwordMatchError">Passwords do not match.</div>
            </div>
            
            <button type="submit" class="btn btn-primary">Reset Password</button>
        </form>
        <?php elseif (empty($token)): ?>
        <div class="alert alert-warning">
            No reset token provided. Please request a password reset link.
        </div>
        <a href="forgot_password.php" class="btn btn-primary">Request Reset Link</a>
        <?php else: ?>
        <div class="alert alert-danger">
            Invalid or expired reset link. Please request a new one.
        </div>
        <a href="forgot_password.php" class="btn btn-primary">Request New Link</a>
        <?php endif; ?>
        
        <a href="login.php" class="back-link">← Back to Login</a>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const resetForm = document.getElementById('resetForm');

        document.querySelectorAll('.password-toggle').forEach(function(toggle) {
            toggle.addEventListener('click', function() {
                const input = document.getElementById(this.dataset.passwordTarget);
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                this.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
                this.setAttribute('title', isPassword ? 'Hide password' : 'Show password');
            });
        });

        function validatePasswordMatch() {
            if (!confirmPasswordInput) return;

            const passwordsMatch = passwordInput.value === confirmPasswordInput.value;
            const hasConfirmation = confirmPasswordInput.value.length > 0;
            confirmPasswordInput.setCustomValidity(passwordsMatch ? '' : 'Passwords do not match.');
            confirmPasswordInput.classList.toggle('is-invalid', hasConfirmation && !passwordsMatch);
        }

        if (passwordInput) passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('strengthBar');
            let strength = 0;
            
            if (password.length >= 8) strength += 20;
            if (password.length >= 10) strength += 20;
            
            if (/[a-z]/.test(password)) strength += 20;
            if (/[A-Z]/.test(password)) strength += 20;
            if (/\d/.test(password)) strength += 10;
            if (/[^A-Za-z\d]/.test(password)) strength += 10;
            
            strengthBar.style.width = strength + '%';
            if (strength <= 30) {
                strengthBar.style.background = '#dc3545';
            } else if (strength <= 60) {
                strengthBar.style.background = '#ffc107';
            } else if (strength <= 80) {
                strengthBar.style.background = '#17a2b8';
            } else {
                strengthBar.style.background = '#28a745';
            }
            validatePasswordMatch();
        });

        if (confirmPasswordInput) confirmPasswordInput.addEventListener('input', validatePasswordMatch);
        if (resetForm) resetForm.addEventListener('submit', validatePasswordMatch);
    </script>
</body>
</html>