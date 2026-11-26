<?php
require_once '../includes/config.php';
requirePageAccess();

$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT i.*, p.full_name as patient_name
                       FROM invoices i
                       LEFT JOIN patients p ON i.patient_id = p.patient_id
                       WHERE i.invoice_id = ?");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    $status = $_POST['payment_status'] ?? '';
    $amount = (float)($_POST['paid_amount'] ?? 0);
    if (in_array($status, ['unpaid', 'paid', 'partial'], true)) {
        $total = (float)$invoice['total_amount'];
        if ($status === 'paid') $amount = $total;
        if ($status === 'unpaid') $amount = 0;
        if ($amount < 0 || $amount > $total || ($status === 'partial' && ($amount <= 0 || $amount >= $total))) {
            header('Location: invoice_details.php?id=' . $invoice_id . '&error=Invalid payment amount');
            exit();
        }
        $updateStmt = $pdo->prepare('UPDATE invoices SET payment_status = ?, paid_amount = ?, payment_date = ?, paid_by = ? WHERE invoice_id = ?');
        $updateStmt->execute([$status, $amount, $amount > 0 ? date('Y-m-d H:i:s') : null, $amount > 0 ? $_SESSION['user_id'] : null, $invoice_id]);
        header('Location: invoice_details.php?id=' . $invoice_id . '&success=1');
        exit();
    }
}
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .invoice-detail { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    .invoice-header { border-bottom: 2px solid #f0f0f0; padding-bottom: 20px; margin-bottom: 20px; }
    .invoice-total { font-size: 32px; font-weight: bold; color: #1A237E; }
    .status-select { max-width: 200px; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">Payment status updated successfully!</div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>
    
    <?php if ($invoice): ?>
    <div class="invoice-detail">
        <div class="invoice-header">
            <div class="row">
                <div class="col-md-6">
                    <h2>Invoice #<?php echo $invoice['invoice_id']; ?></h2>
                    <p class="text-muted">Generated: <?php echo date('F d, Y H:i', strtotime($invoice['created_at'])); ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <span class="badge bg-<?php echo $invoice['payment_status'] == 'paid' ? 'success' : 'danger'; ?>" style="font-size: 16px; padding: 8px 20px;">
                        <?php echo strtoupper($invoice['payment_status']); ?>
                    </span>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <h5>Patient Information</h5>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($invoice['patient_name'] ?? 'N/A'); ?></p>
                <p><strong>Order #:</strong> <?php echo $invoice['lab_order_id']; ?></p>
            </div>
            <div class="col-md-6">
                <h5>Payment Details</h5>
                <div class="invoice-total"><?php echo formatCurrency($invoice['total_amount']); ?></div>
                <form method="POST" class="mt-3">
                    <div class="row">
                        <div class="col-md-8">
                            <select name="payment_status" class="form-control status-select">
                                <option value="unpaid" <?php echo $invoice['payment_status'] == 'unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                                <option value="paid" <?php echo $invoice['payment_status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="partial" <?php echo $invoice['payment_status'] == 'partial' ? 'selected' : ''; ?>>Partial</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" name="update_payment" class="btn btn-primary w-100">Update</button>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Paid amount</label>
                        <input type="number" name="paid_amount" class="form-control" min="0" step="0.01" value="<?php echo htmlspecialchars($invoice['paid_amount'] ?? 0); ?>">
                        <small class="text-muted">Balance: <?php echo formatCurrency(max((float)$invoice['total_amount'] - (float)($invoice['paid_amount'] ?? 0), 0)); ?></small>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="invoices.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Invoices</a>
            <button class="btn btn-info text-white" onclick="window.print()">
                <i class="fas fa-print"></i> Print Invoice
            </button>
        </div>
    </div>
    <?php else: ?>
    <div class="alert alert-danger">Invoice not found</div>
    <a href="invoices.php" class="btn btn-secondary">Back to Invoices</a>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>