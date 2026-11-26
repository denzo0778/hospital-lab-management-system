<?php
require_once '../includes/config.php';
requirePageAccess();
requireRole(['admin', 'technician']);

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$error = '';
$success = '';

$ordersStmt = $pdo->query("SELECT o.lab_order_id, p.full_name as patient_name
                           FROM lab_orders o
                           JOIN patients p ON o.patient_id = p.patient_id
                           WHERE o.status = 'in_progress'
                           ORDER BY o.order_date DESC");
$orders = $ordersStmt->fetchAll();
foreach ($orders as &$order) {
    $testStmt = $pdo->prepare("SELECT lot.lab_order_test_id, lot.test_id, t.test_name, t.unit,
                                      t.normal_range_min, t.normal_range_max, r.result_value
                               FROM lab_order_tests lot
                               JOIN test_catalog t ON lot.test_id = t.test_id
                               LEFT JOIN results r ON lot.lab_order_test_id = r.lab_order_test_id
                               WHERE lot.lab_order_id = ?");
    $testStmt->execute([$order['lab_order_id']]);
    $order['tests'] = $testStmt->fetchAll();
}
unset($order);

$selected_order = null;
if ($order_id) {
    foreach ($orders as $o) {
        if ($o['lab_order_id'] == $order_id) {
            $selected_order = $o;
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = (int)$_POST['order_id'];
    $results = $_POST['results'] ?? [];
    
    try {
        $pdo->beginTransaction();
        foreach ($results as $test_id => $value) {
            if ($value === '') {
                continue;
            }
            $stmt = $pdo->prepare("SELECT lot.lab_order_test_id, t.normal_range_min, t.normal_range_max
                                   FROM lab_order_tests lot
                                   JOIN test_catalog t ON lot.test_id = t.test_id
                                   WHERE lot.lab_order_id = ? AND lot.test_id = ?");
            $stmt->execute([$order_id, (int)$test_id]);
            $test = $stmt->fetch();
            if (!$test) {
                continue;
            }
            $labOrderTestId = $test['lab_order_test_id'];
            $numericValue = (float)$value;
            $isAbnormal = ($test['normal_range_min'] !== null && $numericValue < (float)$test['normal_range_min'])
                || ($test['normal_range_max'] !== null && $numericValue > (float)$test['normal_range_max']);
            $resultStatus = 'normal';
            if ($isAbnormal) {
                $resultStatus = 'abnormal';
                $min = $test['normal_range_min'] !== null ? (float)$test['normal_range_min'] : null;
                $max = $test['normal_range_max'] !== null ? (float)$test['normal_range_max'] : null;
                $width = ($min !== null && $max !== null) ? max($max - $min, 1) : 1;
                $deviation = $min !== null && $numericValue < $min ? $min - $numericValue : ($max !== null ? $numericValue - $max : 0);
                if ($deviation >= $width * 0.5) $resultStatus = 'critical';
            }
            $stmt = $pdo->prepare("SELECT result_id FROM results WHERE lab_order_test_id = ?");
            $stmt->execute([$labOrderTestId]);
            $resultId = $stmt->fetchColumn();
            if ($resultId) {
                $stmt = $pdo->prepare("UPDATE results SET result_value = ?, entered_by = ?, is_abnormal = ?, result_status = ?, status = 'draft', verified_by = NULL, verified_at = NULL WHERE result_id = ?");
                $stmt->execute([$numericValue, $_SESSION['user_id'], (int)$isAbnormal, $resultStatus, $resultId]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO results (lab_order_test_id, result_value, entered_by, is_abnormal, result_status, status)
                                       VALUES (?, ?, ?, ?, ?, 'draft')");
                $stmt->execute([$labOrderTestId, $numericValue, $_SESSION['user_id'], (int)$isAbnormal, $resultStatus]);
            }
        }
        $stmt = $pdo->prepare("UPDATE lab_orders SET status = 'in_progress' WHERE lab_order_id = ?");
        $stmt->execute([$order_id]);
        $pdo->commit();
        $success = 'Results submitted successfully!';
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = 'Failed to submit results';
    }
}
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .result-form { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    .result-input { max-width: 200px; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <h2>📝 Enter Test Results</h2>
    
    <?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="result-form">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Select Order</label>
                <select name="order_id" class="form-control" onchange="this.form.submit()">
                    <option value="">Select an in-progress order...</option>
                    <?php foreach ($orders as $order): ?>
                    <option value="<?php echo $order['lab_order_id']; ?>" <?php echo $order_id == $order['lab_order_id'] ? 'selected' : ''; ?>>
                        Order #<?php echo $order['lab_order_id']; ?> - <?php echo htmlspecialchars($order['patient_name'] ?? 'N/A'); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <?php if ($selected_order && !empty($selected_order['tests'])): ?>
            <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
            <hr>
            <h5>Patient: <?php echo htmlspecialchars($selected_order['patient_name'] ?? 'N/A'); ?></h5>
            <p class="text-muted">Enter results for each test below</p>
            
            <?php foreach ($selected_order['tests'] as $test): ?>
            <div class="row align-items-center mb-3">
                <div class="col-md-4">
                    <strong><?php echo htmlspecialchars($test['test_name']); ?></strong>
                    <?php if ($test['normal_range_min'] && $test['normal_range_max']): ?>
                    <br><small class="text-muted">
                        Normal: <?php echo $test['normal_range_min']; ?> - <?php echo $test['normal_range_max']; ?> <?php echo $test['unit']; ?>
                    </small>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <input type="number" step="0.01" name="results[<?php echo $test['test_id']; ?>]" 
                           class="form-control result-input" placeholder="Enter value">
                </div>
                <div class="col-md-4">
                    <span class="text-muted">Unit: <?php echo $test['unit'] ?? 'N/A'; ?></span>
                </div>
            </div>
            <?php endforeach; ?>
            
            <button type="submit" class="btn btn-success mt-3">
                <i class="fas fa-check"></i> Submit All Results
            </button>
            <?php endif; ?>
        </form>
        
        <?php if ($selected_order && empty($selected_order['tests'])): ?>
        <div class="alert alert-warning mt-3">No tests found for this order</div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>