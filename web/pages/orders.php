<?php
require_once '../includes/config.php';
requirePageAccess();

$user = getUserData();
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$query = "SELECT o.*, p.full_name as patient_name, du.name as doctor_name,
                 (SELECT COUNT(*) FROM lab_order_tests WHERE lab_order_id = o.lab_order_id) as test_count
          FROM lab_orders o
          LEFT JOIN patients p ON o.patient_id = p.patient_id
          LEFT JOIN doctors doc ON o.doctor_id = doc.doctor_id
          LEFT JOIN users du ON doc.user_id = du.user_id";
$params = [];
$conditions = [];
if (currentUserRole() === 'doctor') {
    $conditions[] = 'du.user_id = ?';
    $params[] = (int)getUserData()['user_id'];
}
if ($status_filter && $status_filter !== 'all') {
    $conditions[] = 'o.status = ?';
    $params[] = $status_filter;
}
if ($conditions) {
    $query .= ' WHERE ' . implode(' AND ', $conditions);
}
$query .= " ORDER BY o.order_date DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .order-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    .order-status { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .status-pending { background: #fff3cd; color: #856404; }
    .status-in_progress { background: #cce5ff; color: #004085; }
    .status-completed { background: #d4edda; color: #155724; }
    .status-cancelled { background: #f8d7da; color: #721c24; }
    .status-sample_collected { background: #d1ecf1; color: #0c5460; }
    .filter-tabs { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
    .filter-tabs a { padding: 8px 20px; border-radius: 20px; text-decoration: none; color: #666; background: #f0f0f0; }
    .filter-tabs a.active { background: #667eea; color: white; }
    .filter-tabs a:hover { background: #667eea; color: white; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>📋 Lab Orders</h2>
        <?php if (in_array(currentUserRole(), ['admin', 'doctor', 'receptionist'], true)): ?>
        <a href="order_details.php?action=create" class="btn btn-primary">
            <i class="fas fa-plus"></i> New Order
        </a>
        <?php endif; ?>
    </div>
    
    <div class="filter-tabs">
        <a href="orders.php" class="<?php echo !$status_filter ? 'active' : ''; ?>">All</a>
        <a href="orders.php?status=pending" class="<?php echo $status_filter == 'pending' ? 'active' : ''; ?>">Pending</a>
        <a href="orders.php?status=sample_collected" class="<?php echo $status_filter == 'sample_collected' ? 'active' : ''; ?>">Sample Collected</a>
        <a href="orders.php?status=in_progress" class="<?php echo $status_filter == 'in_progress' ? 'active' : ''; ?>">In Progress</a>
        <a href="orders.php?status=completed" class="<?php echo $status_filter == 'completed' ? 'active' : ''; ?>">Completed</a>
        <a href="orders.php?status=cancelled" class="<?php echo $status_filter == 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
    </div>
    
    <?php if (empty($orders)): ?>
    <div class="alert alert-info">No orders found</div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
        <div class="order-card">
            <div class="row">
                <div class="col-md-6">
                    <h5>Order #<?php echo $order['lab_order_id']; ?></h5>
                    <p class="mb-1"><strong>Patient:</strong> <?php echo htmlspecialchars($order['patient_name'] ?? 'N/A'); ?></p>
                    <p class="mb-1"><strong>Doctor:</strong> <?php echo htmlspecialchars($order['doctor_name'] ?? 'N/A'); ?></p>
                    <p class="mb-0"><strong>Date:</strong> <?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></p>
                </div>
                <div class="col-md-3">
                    <p class="mb-1"><strong>Tests:</strong> <?php echo $order['test_count'] ?? 0; ?></p>
                    <p class="mb-1"><strong>Urgency:</strong> 
                        <span class="badge <?php echo $order['urgency'] == 'urgent' ? 'bg-danger' : 'bg-success'; ?>">
                            <?php echo ucfirst($order['urgency']); ?>
                        </span>
                    </p>
                </div>
                <div class="col-md-3 text-end">
                    <span class="order-status status-<?php echo str_replace('_', '', $order['status']); ?>">
                        <?php echo str_replace('_', ' ', ucfirst($order['status'])); ?>
                    </span>
                    <br>
                    <a href="order_details.php?id=<?php echo $order['lab_order_id']; ?>" class="btn btn-sm btn-outline-primary mt-2">
                        <i class="fas fa-eye"></i> View
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>