<?php
require_once '../includes/config.php';
requirePageAccess();

$invoices = $pdo->query("SELECT i.*, p.full_name as patient_name
                         FROM invoices i
                         LEFT JOIN patients p ON i.patient_id = p.patient_id
                         ORDER BY i.created_at DESC")->fetchAll();

$total_revenue = 0;
$total_paid = 0;
$total_unpaid = 0;
foreach ($invoices as $inv) {
    $amount = (float)$inv['total_amount'];
    $total_revenue += $amount;
    if ($inv['payment_status'] == 'paid') {
        $total_paid += $amount;
    } else {
        $total_unpaid += $amount;
    }
}
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .invoice-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    .stat-box { background: #f8f9fa; border-radius: 8px; padding: 15px; text-align: center; }
    .stat-box .number { font-size: 24px; font-weight: bold; }
    .stat-box .label { color: #666; font-size: 14px; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <h2 class="mb-4">💰 Invoices</h2>
    
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-box">
                <div class="number text-primary"><?php echo formatCurrency($total_revenue); ?></div>
                <div class="label">Total Revenue</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-box">
                <div class="number text-success"><?php echo formatCurrency($total_paid); ?></div>
                <div class="label">Paid</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-box">
                <div class="number text-danger"><?php echo formatCurrency($total_unpaid); ?></div>
                <div class="label">Unpaid</div>
            </div>
        </div>
    </div>
    
    <?php if (empty($invoices)): ?>
    <div class="alert alert-info">No invoices found</div>
    <?php else: ?>
        <?php foreach ($invoices as $invoice): ?>
        <div class="invoice-card">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <h6>Invoice #<?php echo $invoice['invoice_id']; ?></h6>
                    <p class="mb-0"><strong>Patient:</strong> <?php echo htmlspecialchars($invoice['patient_name'] ?? 'N/A'); ?></p>
                </div>
                <div class="col-md-3">
                    <p class="mb-0"><strong>Order #:</strong> <?php echo $invoice['lab_order_id']; ?></p>
                    <p class="mb-0"><strong>Date:</strong> <?php echo date('M d, Y', strtotime($invoice['created_at'])); ?></p>
                </div>
                <div class="col-md-3">
                    <h5 class="text-primary"><?php echo formatCurrency($invoice['total_amount']); ?></h5>
                </div>
                <div class="col-md-3 text-end">
                    <span class="badge bg-<?php echo $invoice['payment_status'] == 'paid' ? 'success' : ($invoice['payment_status'] == 'partial' ? 'warning' : 'danger'); ?>">
                        <?php echo strtoupper($invoice['payment_status']); ?>
                    </span>
                    <br>
                    <a href="invoice_details.php?id=<?php echo $invoice['invoice_id']; ?>" class="btn btn-sm btn-outline-primary mt-2">
                        <i class="fas fa-eye"></i> View
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>