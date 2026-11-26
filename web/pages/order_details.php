<?php
require_once '../includes/config.php';
requirePageAccess();

if (isset($_GET['action']) && $_GET['action'] === 'create') {
    requireRole(['admin', 'doctor', 'receptionist']);
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

$orderQuery = "SELECT o.*, p.full_name as patient_name, du.name as doctor_name,
                      (SELECT COUNT(*) FROM lab_order_tests WHERE lab_order_id = o.lab_order_id) as test_count
               FROM lab_orders o
               LEFT JOIN patients p ON o.patient_id = p.patient_id
               LEFT JOIN doctors doc ON o.doctor_id = doc.doctor_id
               LEFT JOIN users du ON doc.user_id = du.user_id
               WHERE o.lab_order_id = ?";
$orderParams = [$order_id];
if (currentUserRole() === 'doctor') {
    $orderQuery .= ' AND du.user_id = ?';
    $orderParams[] = (int)getUserData()['user_id'];
}
$orderStmt = $pdo->prepare($orderQuery);
$orderStmt->execute($orderParams);
$order = $orderStmt->fetch();
if ($order) {
    $stmt = $pdo->prepare("SELECT lot.*, t.test_name, t.unit, r.result_value,
                                  r.result_id, r.status as result_status
                           FROM lab_order_tests lot
                           JOIN test_catalog t ON lot.test_id = t.test_id
                           LEFT JOIN results r ON lot.lab_order_test_id = r.lab_order_test_id
                           WHERE lot.lab_order_id = ?");
    $stmt->execute([$order_id]);
    $order['tests'] = $stmt->fetchAll();
}

$sampleTypes = $pdo->query("SELECT sample_type_id, name FROM sample_types ORDER BY name")->fetchAll();

if ($action == 'create') {
    if (currentUserRole() === 'doctor') {
        $patientStmt = $pdo->prepare("SELECT DISTINCT p.patient_id, p.full_name FROM patients p
                                      JOIN lab_orders o ON p.patient_id = o.patient_id
                                      JOIN doctors d ON o.doctor_id = d.doctor_id
                                      WHERE d.user_id = ? ORDER BY p.full_name");
        $patientStmt->execute([(int)getUserData()['user_id']]);
        $patients = $patientStmt->fetchAll();
    } else {
        $patients = $pdo->query("SELECT patient_id, full_name FROM patients ORDER BY full_name")->fetchAll();
    }
    $tests = $pdo->query("SELECT test_id, test_name, price FROM test_catalog ORDER BY test_name")->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['collect_sample'])) {
        requireRole(['admin', 'technician']);
        $sampleTypeId = (int)($_POST['sample_type_id'] ?? 0);
        $orderId = (int)($_POST['order_id'] ?? 0);
        if ($sampleTypeId > 0 && $orderId > 0) {
            $code = 'SMP-' . date('Ymd') . '-' . str_pad((string)$orderId, 6, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("INSERT INTO samples (lab_order_id, sample_type_id, sample_code, collected_by, collected_at, status)
                                   VALUES (?, ?, ?, ?, NOW(), 'collected')
                                   ON DUPLICATE KEY UPDATE sample_type_id = VALUES(sample_type_id), collected_by = VALUES(collected_by), collected_at = NOW(), status = 'collected'");
            $stmt->execute([$orderId, $sampleTypeId, $code, (int)getUserData()['user_id']]);
            $pdo->prepare("UPDATE lab_orders SET status = 'sample_collected' WHERE lab_order_id = ?")
                ->execute([$orderId]);
            header('Location: order_details.php?id=' . $orderId . '&success=Sample recorded');
            exit();
        }
        $error = 'Please select a sample type';
    } elseif (isset($_POST['cancel_order'])) {
        requireRole(['admin', 'doctor', 'receptionist']);
        $reason = trim($_POST['cancellation_reason'] ?? '');
        $orderId = (int)($_POST['order_id'] ?? 0);
        if ($reason !== '' && $orderId > 0) {
            $stmt = $pdo->prepare("UPDATE lab_orders SET status = 'cancelled', cancellation_reason = ?, cancelled_by = ?, cancelled_at = NOW()
                                   WHERE lab_order_id = ? AND status NOT IN ('completed', 'cancelled')");
            $stmt->execute([$reason, (int)getUserData()['user_id'], $orderId]);
            if ($stmt->rowCount()) {
                header('Location: orders.php?success=Order cancelled');
                exit();
            }
        }
        $error = 'Cancellation reason is required and the order must be active';
    } else {
    $patient_id = (int)$_POST['patient_id'];
    $urgency = $_POST['urgency'] ?? 'routine';
    $selected_tests = $_POST['tests'] ?? [];
    
    if (empty($patient_id) || empty($selected_tests)) {
        $error = 'Please select a patient and at least one test';
    } else {
        try {
            $pdo->beginTransaction();
            $doctorId = null;
            if (currentUserRole() === 'doctor') {
                $doctorStmt = $pdo->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
                $doctorStmt->execute([(int)getUserData()['user_id']]);
                $doctorId = $doctorStmt->fetchColumn();
                if (!$doctorId) {
                    throw new RuntimeException('Your account is not linked to a doctor profile.');
                }
            }
            $stmt = $pdo->prepare("INSERT INTO lab_orders (patient_id, doctor_id, urgency, status) VALUES (?, ?, ?, 'pending')");
            $stmt->execute([$patient_id, $doctorId, $urgency]);
            $newOrderId = $pdo->lastInsertId();
            $stmt = $pdo->prepare("INSERT INTO lab_order_tests (lab_order_id, test_id) VALUES (?, ?)");
            foreach ($selected_tests as $testId) {
                $stmt->execute([$newOrderId, (int)$testId]);
            }
            $pdo->commit();
            header('Location: orders.php?success=Order created');
            exit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to create order';
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }
    }
}
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .detail-card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 20px; }
    .detail-label { font-weight: 600; color: #666; font-size: 14px; }
    .detail-value { font-size: 16px; margin-bottom: 8px; }
    .test-item { padding: 10px; border-bottom: 1px solid #f0f0f0; }
    .test-item:last-child { border-bottom: none; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <?php if ($action == 'create'): ?>
    <h2>📋 Create New Order</h2>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="detail-card">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Patient *</label>
                <select name="patient_id" class="form-control" required>
                    <option value="">Select Patient</option>
                    <?php foreach ($patients as $patient): ?>
                    <option value="<?php echo $patient['patient_id']; ?>">
                        <?php echo htmlspecialchars($patient['full_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Urgency</label>
                <select name="urgency" class="form-control">
                    <option value="routine">Routine</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Select Tests *</label>
                <div class="row">
                    <?php foreach ($tests as $test): ?>
                    <div class="col-md-4">
                        <div class="form-check">
                            <input type="checkbox" name="tests[]" value="<?php echo $test['test_id']; ?>" class="form-check-input" id="test_<?php echo $test['test_id']; ?>">
                            <label class="form-check-label" for="test_<?php echo $test['test_id']; ?>">
                                <?php echo htmlspecialchars($test['test_name']); ?>
                                <small class="text-muted">(<?php echo formatCurrency($test['price']); ?>)</small>
                            </label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">Create Order</button>
            <a href="orders.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
    
    <?php elseif ($order): ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Order #<?php echo $order['lab_order_id']; ?></h2>
        <div>
            <span class="order-status status-<?php echo str_replace('_', '', $order['status']); ?>">
                <?php echo str_replace('_', ' ', ucfirst($order['status'])); ?>
            </span>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="detail-card">
                <h5>Patient Information</h5>
                <p><span class="detail-label">Name:</span> <?php echo htmlspecialchars($order['patient_name'] ?? 'N/A'); ?></p>
                <p><span class="detail-label">Doctor:</span> <?php echo htmlspecialchars($order['doctor_name'] ?? 'N/A'); ?></p>
                <p><span class="detail-label">Order Date:</span> <?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></p>
                <p><span class="detail-label">Urgency:</span> 
                    <span class="badge <?php echo $order['urgency'] == 'urgent' ? 'bg-danger' : 'bg-success'; ?>">
                        <?php echo ucfirst($order['urgency']); ?>
                    </span>
                </p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="detail-card">
                <h5>Tests Ordered</h5>
                <?php if (!empty($order['tests'])): ?>
                    <?php foreach ($order['tests'] as $test): ?>
                    <div class="test-item">
                        <div class="d-flex justify-content-between">
                            <span><?php echo htmlspecialchars($test['test_name']); ?></span>
                            <span class="badge <?php echo !empty($test['result_id']) ? 'bg-success' : 'bg-warning'; ?>">
                                <?php echo !empty($test['result_id']) ? '✅ Result Entered' : '⏳ Pending'; ?>
                            </span>
                        </div>
                        <small class="text-muted"><?php echo htmlspecialchars($test['department_name'] ?? 'N/A'); ?></small>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">No tests found</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="mt-3">
        <a href="orders.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Orders</a>
        <?php if (in_array(currentUserRole(), ['admin', 'technician'], true) && in_array($order['status'], ['pending', 'sample_collected', 'in_progress'], true)): ?>
        <form method="POST" class="d-inline-block ms-2">
            <input type="hidden" name="collect_sample" value="1">
            <input type="hidden" name="order_id" value="<?php echo $order['lab_order_id']; ?>">
            <select name="sample_type_id" class="form-select d-inline-block" style="width:auto" required>
                <option value="">Select sample type</option>
                <?php foreach ($sampleTypes as $sampleType): ?>
                <option value="<?php echo $sampleType['sample_type_id']; ?>"><?php echo htmlspecialchars($sampleType['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary"><i class="fas fa-vial"></i> Record Sample</button>
        </form>
        <?php endif; ?>
        <?php if (in_array(currentUserRole(), ['admin', 'technician'], true)): ?>
        <a href="enter_results.php?order_id=<?php echo $order['lab_order_id']; ?>" class="btn btn-success">
            <i class="fas fa-check-circle"></i> Enter Results
        </a>
        <?php endif; ?>
        <?php if (currentUserRole() === 'admin'): ?>
        <a href="invoices.php?order_id=<?php echo $order['lab_order_id']; ?>" class="btn btn-info text-white">
            <i class="fas fa-file-invoice"></i> Generate Invoice
        </a>
        <?php endif; ?>
        <?php if (in_array(currentUserRole(), ['admin', 'doctor', 'receptionist'], true) && !in_array($order['status'], ['completed', 'cancelled'], true)): ?>
        <form method="POST" class="d-inline-block ms-2" onsubmit="return confirm('Cancel this order?');">
            <input type="hidden" name="cancel_order" value="1">
            <input type="hidden" name="order_id" value="<?php echo $order['lab_order_id']; ?>">
            <input type="text" name="cancellation_reason" class="form-control d-inline-block" style="width:220px" placeholder="Cancellation reason" required>
            <button type="submit" class="btn btn-danger"><i class="fas fa-ban"></i> Cancel Order</button>
        </form>
        <?php endif; ?>
    </div>
    
    <?php else: ?>
    <div class="alert alert-danger">Order not found</div>
    <a href="orders.php" class="btn btn-secondary">Back to Orders</a>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>