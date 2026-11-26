<?php
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = currentUserRole();
$menus = [
    'admin' => [
        ['dashboard.php', 'Dashboard', 'fas fa-home'],
        ['users.php', 'User Management', 'fas fa-user-cog'],
        ['test_catalog.php', 'Test Catalog Management', 'fas fa-flask'],
        ['invoices.php', 'Billing & Finance', 'fas fa-file-invoice'],
        ['reports.php', 'Reports & Analytics', 'fas fa-chart-bar'],
        ['settings.php', 'System Settings', 'fas fa-cog']
        ,['audit_logs.php', 'Audit Logs', 'fas fa-history']
        ,['notifications.php', 'Notifications', 'fas fa-bell']
        ,['profile.php', 'My Profile', 'fas fa-user']
    ],
    'doctor' => [
        ['dashboard.php', 'Dashboard', 'fas fa-home'],
        ['orders.php', 'My Orders', 'fas fa-list'],
        ['order_details.php?action=create', 'New Order', 'fas fa-plus'],
        ['patients.php', 'Patient History', 'fas fa-users'],
        ['tests.php', 'Test Catalog', 'fas fa-flask'],
        ['reports.php', 'Doctor Reports', 'fas fa-chart-bar']
        ,['notifications.php', 'Notifications', 'fas fa-bell']
        ,['profile.php', 'My Profile', 'fas fa-user']
    ],
    'receptionist' => [
        ['dashboard.php', 'Dashboard', 'fas fa-home'],
        ['orders.php', 'Order Status Tracking', 'fas fa-list'],
        ['order_details.php?action=create', 'New Order', 'fas fa-plus'],
        ['patients.php', 'Patients', 'fas fa-users'],
        ['tests.php', 'Test Catalog', 'fas fa-flask'],
        ['invoices.php', 'Billing & Payments', 'fas fa-file-invoice'],
        ['reports.php', 'Front Desk Reports', 'fas fa-chart-bar']
        ,['notifications.php', 'Notifications', 'fas fa-bell']
        ,['profile.php', 'My Profile', 'fas fa-user']
    ],
    'technician' => [
        ['dashboard.php', 'Dashboard', 'fas fa-home'],
        ['orders.php', 'Lab Orders', 'fas fa-list'],
        ['enter_results.php', 'Enter Results', 'fas fa-edit'],
        ['tests.php', 'Test Worklist', 'fas fa-flask'],
        ['reports.php', 'Lab Reports', 'fas fa-chart-bar']
        ,['notifications.php', 'Notifications', 'fas fa-bell']
        ,['profile.php', 'My Profile', 'fas fa-user']
    ],
    'pathologist' => [
        ['dashboard.php', 'Dashboard', 'fas fa-home'],
        ['orders.php', 'Lab Orders', 'fas fa-list'],
        ['results.php', 'Result Verification', 'fas fa-check-circle'],
        ['reports.php', 'Pathologist Reports', 'fas fa-chart-bar']
        ,['notifications.php', 'Notifications', 'fas fa-bell']
        ,['profile.php', 'My Profile', 'fas fa-user']
    ]
];
$menu = $menus[$user_role] ?? [];
?>
<nav class="sidebar">
    <div class="sidebar-header">
        <img class="sidebar-logo" src="../assets/images/logo.jpg" alt="Hospital Lab Management System">
        <h3>Hospital Lab</h3>
    </div>
    <ul class="sidebar-menu">
        <?php foreach ($menu as [$href, $label, $icon]): ?>
        <?php $page = basename(parse_url($href, PHP_URL_PATH)); ?>
        <li class="<?php echo $current_page === $page ? 'active' : ''; ?>">
            <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>"><i class="<?php echo $icon; ?>"></i> <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></a>
        </li>
        <?php endforeach; ?>
        <li>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </li>
    </ul>
</nav>