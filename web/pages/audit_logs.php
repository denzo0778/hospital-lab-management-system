<?php
require_once '../includes/config.php';
requirePageAccess();
requireRole(['admin']);

$logs = $pdo->query("SELECT a.*, u.name AS user_name
                     FROM audit_logs a
                     LEFT JOIN users u ON a.user_id = u.user_id
                     ORDER BY a.timestamp DESC LIMIT 500")->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
</style>
<?php include '../includes/sidebar.php'; ?>
<div class="container-fluid">
    <h2 class="mb-4">Audit Logs</h2>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Table</th><th>Record</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
            <tr>
                <td><?php echo date('M d, Y H:i', strtotime($log['timestamp'])); ?></td>
                <td><?php echo htmlspecialchars($log['user_name'] ?? 'System'); ?></td>
                <td><?php echo htmlspecialchars($log['action']); ?></td>
                <td><?php echo htmlspecialchars($log['table_affected']); ?></td>
                <td><?php echo (int)$log['record_id']; ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
