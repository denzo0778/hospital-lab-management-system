<?php
require_once '../includes/config.php';
requirePageAccess();

$patient_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (currentUserRole() === 'doctor') {
    $stmt = $pdo->prepare("SELECT DISTINCT p.*
                           FROM patients p
                           JOIN lab_orders o ON p.patient_id = o.patient_id
                           JOIN doctors d ON o.doctor_id = d.doctor_id
                           WHERE p.patient_id = ? AND d.user_id = ?");
    $stmt->execute([$patient_id, (int)getUserData()['user_id']]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE patient_id = ?");
    $stmt->execute([$patient_id]);
}
$patient = $stmt->fetch();

if (currentUserRole() === 'doctor') {
    $stmt = $pdo->prepare("SELECT o.* FROM lab_orders o
                           JOIN doctors d ON o.doctor_id = d.doctor_id
                           WHERE o.patient_id = ? AND d.user_id = ?
                           ORDER BY o.order_date DESC");
    $stmt->execute([$patient_id, (int)getUserData()['user_id']]);
} else {
    $stmt = $pdo->prepare("SELECT o.* FROM lab_orders o WHERE o.patient_id = ? ORDER BY o.order_date DESC");
    $stmt->execute([$patient_id]);
}
$patient_orders = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .detail-card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 20px; }
    .profile-header { display: flex; align-items: center; gap: 20px; }
    .profile-avatar { width: 80px; height: 80px; border-radius: 50%; background: #667eea; color: white; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: bold; }
    .order-item { padding: 12px; border-bottom: 1px solid #f0f0f0; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <?php if ($patient): ?>
    <div class="detail-card">
        <div class="profile-header">
            <div class="profile-avatar"><?php echo strtoupper(substr($patient['full_name'], 0, 1)); ?></div>
            <div>
                <h2><?php echo htmlspecialchars($patient['full_name']); ?></h2>
                <div class="text-muted">
                    <?php if ($patient['dob']): ?>
                    Age: <?php echo date_diff(date_create($patient['dob']), date_create('today'))->y; ?> years
                    <?php endif; ?>
                    <?php if ($patient['gender']): ?> • Gender: <?php echo $patient['gender']; ?><?php endif; ?>
                    <?php if ($patient['phone']): ?> • Phone: <?php echo $patient['phone']; ?><?php endif; ?>
                </div>
                <?php if ($patient['address']): ?>
                <div class="text-muted">📍 <?php echo htmlspecialchars($patient['address']); ?></div>
                <?php endif; ?>
                <small class="text-muted">Registered: <?php echo date('M d, Y', strtotime($patient['registered_at'])); ?></small>
            </div>
        </div>
    </div>
    
    <div class="detail-card">
        <h5>Order History</h5>
        <?php if (empty($patient_orders)): ?>
        <p class="text-muted">No orders found for this patient</p>
        <?php else: ?>
            <?php foreach ($patient_orders as $order): ?>
            <div class="order-item">
                <div class="row">
                    <div class="col-md-4">
                        <strong>Order #<?php echo $order['lab_order_id']; ?></strong>
                    </div>
                    <div class="col-md-3">
                        <?php echo date('M d, Y', strtotime($order['order_date'])); ?>
                    </div>
                    <div class="col-md-3">
                        <span class="badge bg-<?php echo $order['status'] == 'completed' ? 'success' : 'warning'; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                    <div class="col-md-2 text-end">
                        <a href="order_details.php?id=<?php echo $order['lab_order_id']; ?>" class="btn btn-sm btn-outline-primary">
                            View
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <?php else: ?>
    <div class="alert alert-danger">Patient not found</div>
    <?php endif; ?>
    
    <a href="patients.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Patients</a>
</div>

<?php include '../includes/footer.php'; ?>