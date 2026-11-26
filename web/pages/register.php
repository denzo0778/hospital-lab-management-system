<?php
require_once '../includes/config.php';

if (isLoggedIn() && currentUserRole() !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';
$csrf_token = getCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $phone = isset($_POST['phone']) ? sanitize($_POST['phone']) : '';
        $role = isset($_POST['role']) ? sanitize($_POST['role']) : 'technician';
        if (empty($name) || empty($email) || empty($password)) {
            $error = 'All fields are required';
        } elseif (!isValidEmail($email)) {
            $error = 'Invalid email format';
        } elseif (!isValidPassword($password)) {
            $error = 'Password must be 8-72 characters with upper, lower, number, and special character';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match';
        } elseif (!empty($phone) && !isValidPhone($phone)) {
            $error = 'Invalid phone number format (e.g., 0712345678)';
        } else {
            try {
                $checkStmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
                $checkStmt->execute([$email]);
                
                if ($checkStmt->rowCount() > 0) {
                    $error = 'Email already registered';
                } else {
                    $roleStmt = $pdo->prepare("SELECT role_id FROM roles WHERE role_name = ?");
                    $roleStmt->execute([$role]);
                    $roleData = $roleStmt->fetch();
                    
                    if ($roleData) {
                        $role_id = $roleData['role_id'];
                        $hashedPassword = hashPassword($password);
                        
                        $insertStmt = $pdo->prepare("INSERT INTO users (name, email, password, role_id, phone, is_active)
                                                    VALUES (?, ?, ?, ?, ?, 0)");
                        $insertStmt->execute([$name, $email, $hashedPassword, $role_id, $phone]);
                        
                        logInfo('User registered', ['email' => $email, 'role' => $role]);
                        $success = 'Account created and awaiting administrator approval before login.';
                    } else {
                        $error = 'Invalid role selected';
                    }
                }
            } catch (PDOException $e) {
                logError('Registration error', ['error' => $e->getMessage()]);
                $error = 'Registration failed. Please try again.';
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
    <title>Register - Hospital Lab System</title>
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
        .register-card {
            background: rgba(255, 255, 255, 0.96);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.3);
        }
        .register-title {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        .register-title h2 {
            font-weight: 700;
        }
        .register-title p {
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
    <div class="register-card">
        <div class="register-title">
            <h2>🏥 Create Account</h2>
            <p>New accounts must be approved by an administrator before login.</p>
        </div>
        
        <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php if (isLoggedIn() && currentUserRole() === 'admin'): ?>
        <a class="btn btn-outline-primary w-100 mb-3" href="users.php">Review pending accounts</a>
        <?php endif; ?>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="mb-3">
                <label class="form-label">Full Name *</label>
                <input type="text" name="name" class="form-control" placeholder="Enter your full name" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email Address *</label>
                <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" placeholder="e.g., 0712345678">
            </div>
            <div class="mb-3">
                <label class="form-label">Role *</label>
                <select name="role" class="form-control" required>
                    <option value="technician">Technician</option>
                    <option value="doctor">Doctor</option>
                    <option value="receptionist">Receptionist</option>
                    <option value="pathologist">Pathologist</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Password *</label>
                <div class="input-group password-input-group">
                    <input type="password" name="password" id="password" class="form-control" placeholder="Min 8 characters" required>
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
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm your password" required>
                    <button type="button" class="password-toggle" data-password-target="confirm_password"
                            aria-label="Show password" title="Show password">&#128065;</button>
                </div>
                <div class="invalid-feedback" id="passwordMatchError">Passwords do not match.</div>
            </div>
            <button type="submit" class="btn btn-primary">Register</button>
        </form>
        
        <div class="text-center mt-3">
            <a href="login.php" style="color: #667eea; text-decoration: none;">Already have an account? Login</a>
        </div>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');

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

        passwordInput.addEventListener('input', function() {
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

        confirmPasswordInput.addEventListener('input', validatePasswordMatch);
    </script>
</body>
</html>