<?php
require_once '../includes/config.php';
requirePageAccess();

$user = getUserData();
$role = currentUserRole();

$count = function($query, $params = []) use ($pdo) {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
};
$dashboardCards = [];
if ($role === 'admin') {
    $pendingApprovals = $count("SELECT COUNT(*) FROM users WHERE is_active = 0");
    $dashboardCards = [
        ['System Orders', $count("SELECT COUNT(*) FROM lab_orders"), '📋'],
        ['Pending Orders', $count("SELECT COUNT(*) FROM lab_orders WHERE status = 'pending'"), '⏳'],
        ['Registered Patients', $count("SELECT COUNT(*) FROM patients"), '👨‍⚕️'],
        ['Available Tests', $count("SELECT COUNT(*) FROM test_catalog"), '🧪']
    ];
    $totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices")->fetchColumn();
    $unpaidRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE payment_status != 'paid'")->fetchColumn();
} elseif ($role === 'receptionist') {
    $dashboardCards = [
        ["Today's Registrations", $count("SELECT COUNT(*) FROM patients WHERE DATE(registered_at) = CURDATE()"), '👨‍⚕️'],
        ['Pending Orders', $count("SELECT COUNT(*) FROM lab_orders WHERE status = 'pending'"), '⏳'],
        ["Today's Orders", $count("SELECT COUNT(*) FROM lab_orders WHERE DATE(order_date) = CURDATE()"), '📋'],
        ['Available Tests', $count("SELECT COUNT(*) FROM test_catalog"), '🧪']
    ];
    $totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE payment_status = 'paid' AND DATE(created_at) = CURDATE()")->fetchColumn();
} elseif ($role === 'technician') {
    $dashboardCards = [
        ['In Progress', $count("SELECT COUNT(*) FROM lab_orders WHERE status = 'in_progress'"), '🧪'],
        ['Awaiting Processing', $count("SELECT COUNT(*) FROM lab_orders WHERE status IN ('pending', 'sample_collected')"), '⏳'],
        ['Results to Enter', $count("SELECT COUNT(*) FROM lab_order_tests lot LEFT JOIN results r ON lot.lab_order_test_id = r.lab_order_test_id WHERE r.result_id IS NULL"), '📝'],
        ['Abnormal Results', $count("SELECT COUNT(*) FROM results WHERE is_abnormal = 1 AND status = 'draft'"), '⚠️']
    ];
} elseif ($role === 'pathologist') {
    $dashboardCards = [
        ['Awaiting Verification', $count("SELECT COUNT(*) FROM results WHERE status = 'draft'"), '⏳'],
        ['Critical Results', $count("SELECT COUNT(*) FROM results WHERE status = 'draft' AND is_abnormal = 1"), '⚠️'],
        ['Verified Today', $count("SELECT COUNT(*) FROM results WHERE status = 'verified' AND DATE(verified_at) = CURDATE()"), '✅'],
        ['Available Tests', $count("SELECT COUNT(*) FROM test_catalog"), '🧪']
    ];
} else {
    $dashboardCards = [
        ['My Orders', $count("SELECT COUNT(*) FROM lab_orders o JOIN doctors d ON o.doctor_id = d.doctor_id WHERE d.user_id = ?", [$user['user_id']]), '📋'],
        ['Pending Orders', $count("SELECT COUNT(*) FROM lab_orders o JOIN doctors d ON o.doctor_id = d.doctor_id WHERE d.user_id = ? AND o.status NOT IN ('completed', 'cancelled')", [$user['user_id']]), '⏳'],
        ['Authorized Results', $count("SELECT COUNT(*) FROM results r JOIN lab_order_tests lot ON r.lab_order_test_id = lot.lab_order_test_id JOIN lab_orders o ON lot.lab_order_id = o.lab_order_id JOIN doctors d ON o.doctor_id = d.doctor_id WHERE d.user_id = ? AND r.status = 'verified'", [$user['user_id']]), '✅'],
        ['Available Tests', $count("SELECT COUNT(*) FROM test_catalog"), '🧪']
    ];
}
?>
<?php include '../includes/header.php'; ?>
<style>
    .dashboard-container {
        display: flex;
        min-height: 100vh;
    }
    .main-content {
        flex: 1;
        margin-left: 250px;
        padding: 20px;
        background: #f8f9fa;
    }
    .stat-card {
        background: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .stat-card .icon {
        font-size: 30px;
        margin-bottom: 10px;
    }
    .stat-card .number {
        font-size: 28px;
        font-weight: bold;
        color: #333;
    }
    .stat-card .label {
        color: #666;
        font-size: 14px;
    }
    .welcome-section {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 10px;
        padding: 30px;
        margin-bottom: 30px;
    }
    .welcome-section h1 {
        font-size: 28px;
        font-weight: 700;
    }
    .welcome-section p {
        opacity: 0.9;
        margin-bottom: 0;
    }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="welcome-section">
        <h1>Welcome back, <?php echo htmlspecialchars($user['name'] ?? 'User'); ?>, our <?php echo htmlspecialchars(ucfirst($role ?: 'User')); ?>! 👋</h1>
        <p>Your <?php echo htmlspecialchars(ucfirst($role)); ?> workspace</p>
    </div>
    
    <div class="row">
        <?php foreach ($dashboardCards as [$label, $value, $icon]): ?>
        <div class="col-md-3">
            <div class="stat-card text-center">
                <div class="icon"><?php echo $icon; ?></div>
                <div class="number"><?php echo $value; ?></div>
                <div class="label"><?php echo htmlspecialchars($label); ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="row mt-4">
        <?php if (in_array($role, ['admin', 'receptionist'], true)): ?>
        <div class="col-md-6">
            <div class="stat-card">
                <h5><?php echo $role === 'admin' ? 'Revenue Overview' : "Today's Payments"; ?></h5>
                <div class="row mt-3">
                    <div class="col-6">
                        <p class="text-muted"><?php echo $role === 'admin' ? 'Total Revenue' : 'Collected Today'; ?></p>
                        <h3 class="text-primary"><?php echo formatCurrency($totalRevenue ?? 0); ?></h3>
                    </div>
                    <?php if ($role === 'admin'): ?>
                    <div class="col-6">
                        <p class="text-muted">Unpaid</p>
                        <h3 class="text-danger"><?php echo formatCurrency($unpaidRevenue ?? 0); ?></h3>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <div class="col-md-6">
            <div class="stat-card">
                <h5>Quick Actions</h5>
                <div class="d-grid gap-2 mt-3">
                    <?php if (in_array($role, ['doctor', 'receptionist'], true)): ?>
                    <a href="order_details.php?action=create" class="btn btn-primary">+ New Order</a>
                    <?php endif; ?>
                    <?php if ($role === 'receptionist'): ?>
                    <a href="patients.php?action=add" class="btn btn-success">+ Register Patient</a>
                    <?php endif; ?>
                    <?php if ($role === 'technician'): ?>
                    <a href="enter_results.php" class="btn btn-info text-white">📊 Enter Results</a>
                    <?php endif; ?>
                    <?php if ($role === 'pathologist'): ?>
                    <a href="results.php" class="btn btn-warning">Verify Results</a>
                    <?php endif; ?>
                    <?php if ($role === 'admin'): ?>
                    <a href="users.php?filter=pending" class="btn btn-warning">
                        <i class="fas fa-user-clock"></i> Pending Approvals
                        <span class="badge bg-dark ms-1"><?php echo $pendingApprovals; ?></span>
                    </a>
                    <a href="users.php" class="btn btn-primary">Manage Users & Roles</a>
                    <a href="test_catalog.php" class="btn btn-secondary">Manage Test Catalog</a>
                    <a href="settings.php" class="btn btn-light">System Settings</a>
                    <?php endif; ?>
                    <?php if ($role === 'doctor'): ?>
                    <a href="orders.php" class="btn btn-info text-white">View My Orders</a>
                    <a href="patients.php" class="btn btn-secondary">Patient History</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>