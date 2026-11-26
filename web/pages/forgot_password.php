<?php
require_once '../includes/config.php';

if (isLoggedIn()) {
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
        $email = sanitize($_POST['email']);
        
        if (!isValidEmail($email)) {
            $error = 'Please enter a valid email address';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT user_id, name, email FROM users WHERE email = ? AND is_active = 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user) {
                    $reset_token = bin2hex(random_bytes(32));
                    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    
                    $updateStmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE user_id = ?");
                    $updateStmt->execute([$reset_token, $expiry, $user['user_id']]);
                    
                    $reset_link = "http://localhost/hospital_lab/web/pages/reset_password.php?token=" . $reset_token;
                    
                    logInfo('Password reset requested', ['user_id' => $user['user_id'], 'email' => $email]);
                    
                    $success = "Password reset link has been sent to your email.";
                    $demo_link = $reset_link;
                } else {
                    $success = "If an account exists with this email, a reset link has been sent.";
                    logError('Password reset attempted for non-existent email', ['email' => $email]);
                }
            } catch (PDOException $e) {
                logError('Password reset error', ['error' => $e->getMessage()]);
                $error = 'Failed to process request. Please try again.';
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
    <title>Forgot Password - Hospital Lab System</title>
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
        .reset-card {
            background: rgba(255, 255, 255, 0.96);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.3);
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
        .demo-link-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px;
            margin-top: 15px;
            word-break: break-all;
            font-size: 12px;
            border: 1px dashed #ccc;
        }
        .demo-link-box strong {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="reset-card">
        <div class="reset-title">
            <h2>🔐 Forgot Password</h2>
            <p>Enter your email to receive a password reset link</p>
        </div>
        
        <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php if (isset($demo_link)): ?>
        <div class="demo-link-box">
            <strong>Demo Reset Link:</strong><br>
            <a href="<?php echo htmlspecialchars($demo_link); ?>" target="_blank">
                <?php echo htmlspecialchars($demo_link); ?>
            </a>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="Enter your registered email" required>
            </div>
            <button type="submit" class="btn btn-primary">Send Reset Link</button>
        </form>
        
        <a href="login.php" class="back-link">← Back to Login</a>
    </div>
</body>
</html>