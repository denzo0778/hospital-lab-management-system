<?php
require_once '../includes/config.php';
requirePageAccess();

$role = currentUserRole();
$user = getUserData();
$canViewFinance = in_array($role, ['admin', 'receptionist'], true);
$orderScope = '1 = 1';
$orderScopeParams = [];
if ($role === 'doctor') {
    $orderScope = 'EXISTS (SELECT 1 FROM doctors scoped_doctor
                           WHERE scoped_doctor.doctor_id = o.doctor_id
                             AND scoped_doctor.user_id = ?)';
    $orderScopeParams[] = (int)$user['user_id'];
}
$patientCountQuery = $role === 'doctor'
    ? "SELECT COUNT(DISTINCT o.patient_id) FROM lab_orders o WHERE $orderScope"
    : "SELECT COUNT(*) FROM patients";

$stats = [];
$statQueries = [
    'totalOrders' => "SELECT COUNT(*) FROM lab_orders o WHERE $orderScope",
    'pendingOrders' => "SELECT COUNT(*) FROM lab_orders o WHERE $orderScope AND o.status = 'pending'",
    'completedOrders' => "SELECT COUNT(*) FROM lab_orders o WHERE $orderScope AND o.status = 'completed'",
    'totalPatients' => $patientCountQuery,
    'totalTests' => "SELECT COUNT(*) FROM test_catalog",
];
foreach ($statQueries as $key => $query) {
    $stmt = $pdo->prepare($query);
    $stmt->execute(strpos($query, '?') !== false ? $orderScopeParams : []);
    $stats[$key] = (float)$stmt->fetchColumn();
}

$ordersStmt = $pdo->prepare("SELECT o.lab_order_id, o.order_date,
                              (SELECT COUNT(*) FROM lab_order_tests WHERE lab_order_id = o.lab_order_id) as test_count
                       FROM lab_orders o WHERE $orderScope ORDER BY o.order_date DESC");
$ordersStmt->execute($orderScopeParams);
$orders = $ordersStmt->fetchAll();

$invoices = [];
if ($canViewFinance) {
    $statQueries['totalRevenue'] = "SELECT COALESCE(SUM(total_amount), 0) FROM invoices";
    $statQueries['paidRevenue'] = "SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE payment_status = 'paid'";
    $statQueries['unpaidRevenue'] = "SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE payment_status != 'paid'";
    foreach (['totalRevenue', 'paidRevenue', 'unpaidRevenue'] as $key) {
        $stats[$key] = (float)$pdo->query($statQueries[$key])->fetchColumn();
    }
    $invoices = $pdo->query("SELECT created_at, total_amount FROM invoices ORDER BY created_at DESC")->fetchAll();
}

$monthlyOrders = [];
$monthlyRevenue = [];
foreach ($orders as $order) {
    $month = date('Y-m', strtotime($order['order_date']));
    if (!isset($monthlyOrders[$month])) {
        $monthlyOrders[$month] = 0;
    }
    $monthlyOrders[$month]++;
}

foreach ($invoices as $inv) {
    $month = date('Y-m', strtotime($inv['created_at']));
    if (!isset($monthlyRevenue[$month])) {
        $monthlyRevenue[$month] = 0;
    }
    $monthlyRevenue[$month] += (float)$inv['total_amount'];
}

ksort($monthlyOrders);
ksort($monthlyRevenue);

$months = array_slice(array_keys($monthlyOrders), -6);
$orderCounts = array_slice($monthlyOrders, -6);
$revenueMonths = array_slice(array_keys($monthlyRevenue), -6);
$revenueData = array_slice($monthlyRevenue, -6);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="laboratory_report.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Order ID', 'Order Date', 'Test Count']);
    foreach ($orders as $order) {
        fputcsv($output, [$order['lab_order_id'], $order['order_date'], $order['test_count']]);
    }
    fclose($output);
    exit();
}
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .report-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    .stat-number { font-size: 32px; font-weight: bold; }
    .chart-container { height: 300px; }
    .bar { display: flex; align-items: flex-end; height: 200px; gap: 20px; padding: 20px 0; }
    .bar-item { flex: 1; display: flex; flex-direction: column; align-items: center; }
    .bar-fill { width: 40px; background: #667eea; border-radius: 4px 4px 0 0; transition: height 0.5s; }
    .bar-label { margin-top: 8px; font-size: 12px; color: #666; }
    .bar-value { font-size: 12px; font-weight: bold; color: #333; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>📊 Reports & Analytics</h2>
        <a href="reports.php?export=csv" class="btn btn-success"><i class="fas fa-file-csv"></i> Export CSV</a>
    </div>
    
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="report-card text-center">
                <div class="stat-number text-primary"><?php echo $stats['totalOrders'] ?? 0; ?></div>
                <p class="text-muted">Total Orders</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="report-card text-center">
                <div class="stat-number text-success"><?php echo $stats['totalPatients'] ?? 0; ?></div>
                <p class="text-muted">Total Patients</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="report-card text-center">
                <div class="stat-number text-info"><?php echo $stats['totalTests'] ?? 0; ?></div>
                <p class="text-muted">Test Catalog</p>
            </div>
        </div>
        <?php if ($canViewFinance): ?>
        <div class="col-md-3">
            <div class="report-card text-center">
                <div class="stat-number text-success"><?php echo formatCurrency($stats['totalRevenue'] ?? 0); ?></div>
                <p class="text-muted">Total Revenue</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="report-card">
                <h5>Monthly Orders (Last 6 Months)</h5>
                <div class="bar">
                    <?php foreach ($orderCounts as $i => $count): ?>
                    <div class="bar-item">
                        <div class="bar-value"><?php echo $count; ?></div>
                        <div class="bar-fill" style="height: <?php echo ($count / max(1, max($orderCounts ?: [0])) * 180); ?>px;"></div>
                        <div class="bar-label"><?php echo date('M', strtotime($months[$i] . '-01')); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php if ($canViewFinance): ?>
        <div class="col-md-6">
            <div class="report-card">
                <h5>Monthly Revenue (Last 6 Months)</h5>
                <div class="bar">
                    <?php foreach ($revenueData as $i => $amount): ?>
                    <div class="bar-item">
                        <div class="bar-value"><?php echo formatCurrency($amount); ?></div>
                        <div class="bar-fill" style="height: <?php echo ($amount / max(1, max($revenueData ?: [0])) * 180); ?>px; background: #28a745;"></div>
                        <div class="bar-label"><?php echo date('M', strtotime($revenueMonths[$i] . '-01')); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="row">
        <?php if ($canViewFinance): ?>
        <div class="col-md-6">
            <div class="report-card">
                <h5>Revenue Summary</h5>
                <table class="table">
                    <tr>
                        <td><strong>Total Revenue</strong></td>
                        <td class="text-end"><strong><?php echo formatCurrency($stats['totalRevenue'] ?? 0); ?></strong></td>
                    </tr>
                    <tr>
                        <td>Paid</td>
                        <td class="text-end text-success"><?php echo formatCurrency($stats['paidRevenue'] ?? 0); ?></td>
                    </tr>
                    <tr>
                        <td>Unpaid</td>
                        <td class="text-end text-danger"><?php echo formatCurrency($stats['unpaidRevenue'] ?? 0); ?></td>
                    </tr>
                    <tr>
                        <td>Collection Rate</td>
                        <td class="text-end">
                            <?php 
                            $total = $stats['totalRevenue'] ?? 1;
                            $paid = $stats['paidRevenue'] ?? 0;
                            $rate = ($total > 0) ? ($paid / $total * 100) : 0;
                            echo number_format($rate, 1) . '%';
                            ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        <?php endif; ?>
        <div class="col-md-6">
            <div class="report-card">
                <h5>Order Statistics</h5>
                <table class="table">
                    <tr>
                        <td><strong>Pending Orders</strong></td>
                        <td class="text-end text-warning"><?php echo $stats['pendingOrders'] ?? 0; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Completed Orders</strong></td>
                        <td class="text-end text-success"><?php echo $stats['completedOrders'] ?? 0; ?></td>
                    </tr>
                    <tr>
                        <td>Completion Rate</td>
                        <td class="text-end">
                            <?php 
                            $total = $stats['totalOrders'] ?? 1;
                            $completed = $stats['completedOrders'] ?? 0;
                            $rate = ($total > 0) ? ($completed / $total * 100) : 0;
                            echo number_format($rate, 1) . '%';
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Average Tests per Order</td>
                        <td class="text-end">
                            <?php 
                            $total_tests = 0;
                            foreach ($orders as $order) {
                                $total_tests += $order['test_count'] ?? 0;
                            }
                            $avg = (count($orders) > 0) ? ($total_tests / count($orders)) : 0;
                            echo number_format($avg, 1);
                            ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>