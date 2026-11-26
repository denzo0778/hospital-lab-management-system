<?php
require_once '../includes/config.php';
requirePageAccess();

$error = '';
$successMessages = [
    'approved' => 'Account approved. The user can now log in.',
    'deactivated' => 'Account deactivated.',
    'activated' => 'Account activated.',
];
$success = $successMessages[$_GET['status'] ?? ''] ?? '';
$actor = getUserData();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_user_active') {
    $targetUserId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $requestedStatus = $_POST['is_active'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!is_string($csrfToken) || !hash_equals(getCSRFToken(), $csrfToken)) {
        $error = 'Your form session expired. Please try again.';
    } elseif (!$targetUserId || !in_array($requestedStatus, ['0', '1'], true)) {
        $error = 'Invalid account status request.';
    } elseif ((int)$targetUserId === (int)$actor['user_id'] && $requestedStatus === '0') {
        $error = 'You cannot deactivate your own administrator account.';
    } else {
        try {
            $pdo->beginTransaction();
            $targetStmt = $pdo->prepare("SELECT u.is_active, r.role_name
                                         FROM users u
                                         JOIN roles r ON u.role_id = r.role_id
                                         WHERE u.user_id = ? FOR UPDATE");
            $targetStmt->execute([(int)$targetUserId]);
            $target = $targetStmt->fetch();

            if (!$target) {
                $pdo->rollBack();
                $error = 'User account not found.';
            } else {
                $isActive = $requestedStatus === '1';
                if (!$isActive && $target['role_name'] === 'admin' && (int)$target['is_active'] === 1) {
                    $activeAdmins = $pdo->query("SELECT u.user_id FROM users u
                                                 JOIN roles r ON u.role_id = r.role_id
                                                 WHERE r.role_name = 'admin' AND u.is_active = 1
                                                 FOR UPDATE")->fetchAll();
                    if (count($activeAdmins) <= 1) {
                        $pdo->rollBack();
                        $error = 'The last active administrator cannot be deactivated.';
                    }
                }

                if ($error === '') {
                    $updateStmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE user_id = ?');
                    $updateStmt->execute([$isActive ? 1 : 0, (int)$targetUserId]);
                    $auditStmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, table_affected, record_id)
                                                VALUES (?, ?, \'users\', ?)');
                    $auditStmt->execute([
                        (int)$actor['user_id'],
                        $isActive ? 'approved or activated staff account' : 'deactivated staff account',
                        (int)$targetUserId,
                    ]);
                    $pdo->commit();
                    $status = $isActive
                        ? ((int)$target['is_active'] === 1 ? 'activated' : 'approved')
                        : 'deactivated';
                    header('Location: users.php?status=' . $status);
                    exit();
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            logError('User approval update failed', ['error' => $e->getMessage()]);
            $error = 'Could not update this account. Please try again.';
        }
    }
}

$pendingFilter = ($_GET['filter'] ?? '') === 'pending';
$pendingCount = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_active = 0')->fetchColumn();
$usersQuery = "SELECT u.user_id, u.name, u.email, u.is_active, r.role_name, d.name as department_name
               FROM users u
               LEFT JOIN roles r ON u.role_id = r.role_id
               LEFT JOIN departments d ON u.department_id = d.department_id";
if ($pendingFilter) {
    $usersQuery .= ' WHERE u.is_active = 0';
}
$usersQuery .= ' ORDER BY u.user_id';
$usersResult = $pdo->query($usersQuery)->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .table-container { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    .user-avatar { width: 40px; height: 40px; border-radius: 50%; background: #667eea; color: white; display: inline-flex; align-items: center; justify-content: center; font-weight: bold; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>👥 User Management</h2>
        <a href="register.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add User
        </a>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="btn-group mb-3" role="group" aria-label="Filter user accounts">
        <a href="users.php" class="btn btn-<?php echo $pendingFilter ? 'outline-secondary' : 'secondary'; ?>">All Users</a>
        <a href="users.php?filter=pending" class="btn btn-<?php echo $pendingFilter ? 'warning' : 'outline-warning'; ?>">
            Pending Approvals <span class="badge bg-dark ms-1"><?php echo $pendingCount; ?></span>
        </a>
    </div>
    
    <div class="table-container">
        <?php if (empty($usersResult)): ?>
        <div class="alert alert-info mb-0">
            <?php echo $pendingFilter ? 'There are no pending approvals.' : 'No user accounts found.'; ?>
        </div>
        <?php else: ?>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Department</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usersResult as $userRow): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="user-avatar"><?php echo strtoupper(substr($userRow['name'], 0, 1)); ?></span>
                            <?php echo htmlspecialchars($userRow['name']); ?>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($userRow['email']); ?></td>
                    <td><span class="badge bg-info"><?php echo htmlspecialchars($userRow['role_name']); ?></span></td>
                    <td><?php echo htmlspecialchars($userRow['department_name'] ?? 'N/A'); ?></td>
                    <td>
                        <span class="badge bg-<?php echo $userRow['is_active'] ? 'success' : 'warning'; ?>">
                            <?php echo $userRow['is_active'] ? 'Active' : 'Inactive — approval required'; ?>
                        </span>
                    </td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="set_user_active">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(getCSRFToken(), ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="user_id" value="<?php echo (int)$userRow['user_id']; ?>">
                            <input type="hidden" name="is_active" value="<?php echo $userRow['is_active'] ? '0' : '1'; ?>">
                            <button type="submit" class="btn btn-sm btn-<?php echo $userRow['is_active'] ? 'warning' : 'success'; ?>" <?php echo (int)$userRow['user_id'] === (int)$actor['user_id'] && $userRow['is_active'] ? 'disabled' : ''; ?>>
                                <i class="fas fa-<?php echo $userRow['is_active'] ? 'pause' : 'check'; ?>"></i>
                                <?php echo $userRow['is_active'] ? 'Deactivate' : 'Approve / Activate'; ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>