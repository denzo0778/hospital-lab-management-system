<?php
require_once '../includes/config.php';
requirePageAccess();

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '') {
        $error = 'Name is required';
    } elseif ($password !== '' && !isValidPassword($password)) {
        $error = 'Password must be 8-72 characters with upper, lower, number, and special character';
    } else {
        if ($password !== '') {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, password = ? WHERE user_id = ?");
            $stmt->execute([$name, $phone, password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), (int)getUserData()['user_id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE user_id = ?");
            $stmt->execute([$name, $phone, (int)getUserData()['user_id']]);
        }
        $_SESSION['name'] = $name;
        $message = 'Profile updated successfully';
    }
}
$user = getUserData();
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .profile-card { max-width: 700px; background: white; border-radius: 10px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,.08); }
</style>
<?php include '../includes/sidebar.php'; ?>
<div class="container-fluid">
    <h2 class="mb-4">My Profile</h2>
    <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <div class="profile-card">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">New password <small class="text-muted">(leave blank to keep current password)</small></label>
                <input type="password" name="password" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Save Profile</button>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
