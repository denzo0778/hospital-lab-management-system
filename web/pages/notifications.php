<?php
require_once '../includes/config.php';
requirePageAccess();

if (isset($_GET['read'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
    $stmt->execute([(int)$_GET['read'], (int)getUserData()['user_id']]);
    header('Location: notifications.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([(int)getUserData()['user_id']]);
$notifications = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .notification-card { background: white; border-radius: 10px; padding: 16px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
    .notification-unread { border-left: 5px solid #667eea; }
</style>
<?php include '../includes/sidebar.php'; ?>
<div class="container-fluid">
    <h2 class="mb-4">Notifications</h2>
    <?php if (!$notifications): ?>
    <div class="alert alert-info">No notifications</div>
    <?php else: ?>
    <?php foreach ($notifications as $notification): ?>
    <div class="notification-card <?php echo !(int)$notification['is_read'] ? 'notification-unread' : ''; ?>">
        <h5><?php echo htmlspecialchars($notification['title']); ?></h5>
        <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
        <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?></small>
        <?php if (!(int)$notification['is_read']): ?>
        <a href="notifications.php?read=<?php echo $notification['notification_id']; ?>" class="btn btn-sm btn-outline-primary float-end">Mark read</a>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>
