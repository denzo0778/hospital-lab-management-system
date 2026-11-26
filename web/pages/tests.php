<?php
require_once '../includes/config.php';
requirePageAccess();

$tests = $pdo->query("SELECT t.*, d.name as department_name, s.name as sample_type_name
                      FROM test_catalog t
                      LEFT JOIN departments d ON t.department_id = d.department_id
                      LEFT JOIN sample_types s ON t.sample_type_id = s.sample_type_id
                      ORDER BY t.test_name")->fetchAll();

$departments = [];
foreach ($tests as $test) {
    $dept = $test['department_name'] ?? 'Other';
    if (!isset($departments[$dept])) {
        $departments[$dept] = [];
    }
    $departments[$dept][] = $test;
}
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .test-card { background: white; border-radius: 10px; padding: 15px 20px; margin-bottom: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
    .test-card:hover { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .dept-header { background: #f8f9fa; padding: 10px 20px; border-radius: 8px; margin: 20px 0 10px 0; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>🧪 Test Catalog</h2>
        <?php if (currentUserRole() === 'admin'): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTestModal">
            <i class="fas fa-plus"></i> Add Test
        </button>
        <?php endif; ?>
    </div>
    
    <?php if (empty($tests)): ?>
    <div class="alert alert-info">No tests found</div>
    <?php else: ?>
        <?php foreach ($departments as $dept => $dept_tests): ?>
        <div class="dept-header">
            <h5 class="mb-0"><?php echo htmlspecialchars($dept); ?></h5>
        </div>
        <?php foreach ($dept_tests as $test): ?>
        <div class="test-card">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <strong><?php echo htmlspecialchars($test['test_name']); ?></strong>
                </div>
                <div class="col-md-3">
                    <small class="text-muted">Sample: <?php echo htmlspecialchars($test['sample_type_name'] ?? 'N/A'); ?></small>
                </div>
                <div class="col-md-3">
                    <?php if ($test['normal_range_min'] && $test['normal_range_max']): ?>
                    <small class="text-muted">
                        Normal: <?php echo $test['normal_range_min']; ?> - <?php echo $test['normal_range_max']; ?> <?php echo $test['unit']; ?>
                    </small>
                    <?php endif; ?>
                </div>
                <div class="col-md-2 text-end">
                    <strong class="text-primary"><?php echo formatCurrency($test['price']); ?></strong>
                    <br>
                    <small class="text-muted"><?php echo $test['turnaround_hours']; ?>h</small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="modal fade" id="addTestModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Test</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="test_catalog.php">
                <div class="modal-body">
                    <p class="text-muted">Please use the test catalog management page.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="test_catalog.php" class="btn btn-primary">Go to Catalog Manager</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>