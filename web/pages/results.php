<?php
require_once '../includes/config.php';
requirePageAccess();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_result'])) {
	requireRole(['admin', 'pathologist']);
	$resultId = (int)$_POST['result_id'];
	$stmt = $pdo->prepare("UPDATE results SET status = 'verified', verified_by = ?, verified_at = NOW() WHERE result_id = ?");
	$stmt->execute([$_SESSION['user_id'], $resultId]);
}

$stmt = $pdo->query("SELECT o.lab_order_id, o.order_date, p.full_name as patient_name,
						   lot.lab_order_test_id, t.test_name, d.name as department_name,
						   r.result_id, r.result_value, r.status as result_status,
						   r.verified_by, r.verified_at
					FROM lab_orders o
					JOIN patients p ON o.patient_id = p.patient_id
					JOIN lab_order_tests lot ON o.lab_order_id = lot.lab_order_id
					JOIN test_catalog t ON lot.test_id = t.test_id
					LEFT JOIN departments d ON t.department_id = d.department_id
					JOIN results r ON lot.lab_order_test_id = r.lab_order_test_id
					ORDER BY o.order_date DESC");
$resultRows = $stmt->fetchAll();
$orders = [];
foreach ($resultRows as $row) {
	$orderId = (int)$row['lab_order_id'];
	if (!isset($orders[$orderId])) {
		$orders[$orderId] = [
			'lab_order_id' => $orderId,
			'order_date' => $row['order_date'],
			'patient_name' => $row['patient_name'],
			'tests' => []
		];
	}
	$orders[$orderId]['tests'][] = $row;
}
$ordersWithResults = array_filter($orders, function ($order) {
	foreach ($order['tests'] ?? [] as $test) {
		return true;
	}
	return false;
});
?>
<?php include '../includes/header.php'; ?>
<style>
	.container-fluid { margin-left: 250px; padding: 20px; }
	.result-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
	.result-table th { background: #f8f9fa; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
	<h2 class="mb-4">Test Results</h2>

	<?php if (empty($ordersWithResults)): ?>
	<div class="alert alert-info">No test results found</div>
	<?php else: ?>
		<?php foreach ($ordersWithResults as $order): ?>
		<div class="result-card">
			<div class="d-flex justify-content-between align-items-center mb-3">
				<div>
					<h5 class="mb-1">Order #<?php echo (int)$order['lab_order_id']; ?></h5>
					<div>Patient: <?php echo htmlspecialchars($order['patient_name'] ?? 'N/A'); ?></div>
				</div>
				<span class="badge bg-success">Completed</span>
			</div>
			<div class="table-responsive">
				<table class="table result-table mb-0">
					<thead>
						<tr><th>Test</th><th>Department</th><th>Result</th><th>Status</th></tr>
					</thead>
					<tbody>
						<?php foreach ($order['tests'] ?? [] as $test): ?>
							<tr>
								<td><?php echo htmlspecialchars($test['test_name']); ?></td>
								<td><?php echo htmlspecialchars($test['department_name'] ?? 'N/A'); ?></td>
								<td><?php echo htmlspecialchars((string)$test['result_value']); ?></td>
								<td>
									<span class="badge bg-<?php echo ($test['result_status'] ?? '') === 'verified' ? 'success' : 'warning'; ?>">
										<?php echo htmlspecialchars(ucfirst($test['result_status'] ?? 'recorded')); ?>
									</span>
									<?php if (in_array(currentUserRole(), ['admin', 'pathologist'], true) && ($test['result_status'] ?? '') !== 'verified'): ?>
									<form method="POST" class="d-inline ms-2">
										<input type="hidden" name="result_id" value="<?php echo (int)$test['result_id']; ?>">
										<button type="submit" name="verify_result" class="btn btn-sm btn-outline-success">Verify</button>
									</form>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php endforeach; ?>
	<?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
