<?php
require_once '../includes/config.php';
requirePageAccess();
requireRole('admin');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $test_name = trim($_POST['test_name']);
    $department_id = (int)$_POST['department_id'];
    $sample_type_id = (int)$_POST['sample_type_id'];
    $unit = trim($_POST['unit']);
    $normal_range_min = !empty($_POST['normal_range_min']) ? (float)$_POST['normal_range_min'] : null;
    $normal_range_max = !empty($_POST['normal_range_max']) ? (float)$_POST['normal_range_max'] : null;
    $price = (float)$_POST['price'];
    $turnaround_hours = (int)$_POST['turnaround_hours'];
    
    $stmt = $pdo->prepare("INSERT INTO test_catalog (test_name, department_id, sample_type_id, unit, normal_range_min, normal_range_max, price, turnaround_hours)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$test_name, $department_id, $sample_type_id, $unit, $normal_range_min, $normal_range_max, $price, $turnaround_hours])) {
        $success = 'Test added successfully!';
    } else {
        $error = 'Failed to add test';
    }
}

$tests = $pdo->query("SELECT t.*, d.name as department_name, s.name as sample_type_name
                      FROM test_catalog t
                      LEFT JOIN departments d ON t.department_id = d.department_id
                      LEFT JOIN sample_types s ON t.sample_type_id = s.sample_type_id
                      ORDER BY t.test_name")->fetchAll();

$depts = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
$sampleTypes = $pdo->query("SELECT * FROM sample_types ORDER BY name")->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .table-container { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>📋 Test Catalog Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTestModal">
            <i class="fas fa-plus"></i> Add New Test
        </button>
    </div>
    
    <?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="table-container">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Test Name</th>
                    <th>Department</th>
                    <th>Sample Type</th>
                    <th>Normal Range</th>
                    <th>Price</th>
                    <th>Turnaround</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tests)): ?>
                <tr><td colspan="7" class="text-center">No tests found</td></tr>
                <?php else: ?>
                    <?php foreach ($tests as $test): ?>
                    <tr>
                        <td><?php echo $test['test_id']; ?></td>
                        <td><?php echo htmlspecialchars($test['test_name']); ?></td>
                        <td><?php echo htmlspecialchars($test['department_name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($test['sample_type_name'] ?? 'N/A'); ?></td>
                        <td>
                            <?php if ($test['normal_range_min'] && $test['normal_range_max']): ?>
                            <?php echo $test['normal_range_min']; ?> - <?php echo $test['normal_range_max']; ?> <?php echo $test['unit']; ?>
                            <?php else: ?>
                            N/A
                            <?php endif; ?>
                        </td>
                        <td><?php echo formatCurrency($test['price']); ?></td>
                        <td><?php echo $test['turnaround_hours']; ?>h</td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addTestModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Test</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Test Name *</label>
                        <input type="text" name="test_name" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department *</label>
                            <select name="department_id" class="form-control" required>
                                <option value="">Select Department</option>
                                <?php foreach ($depts as $dept): ?>
                                <option value="<?php echo $dept['department_id']; ?>">
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Sample Type *</label>
                            <select name="sample_type_id" class="form-control" required>
                                <option value="">Select Sample Type</option>
                                <?php foreach ($sampleTypes as $st): ?>
                                <option value="<?php echo $st['sample_type_id']; ?>">
                                    <?php echo htmlspecialchars($st['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Unit</label>
                            <input type="text" name="unit" class="form-control" placeholder="e.g., g/dL">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Normal Range Min</label>
                            <input type="number" step="0.01" name="normal_range_min" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Normal Range Max</label>
                            <input type="number" step="0.01" name="normal_range_max" class="form-control">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Price (UGX) *</label>
                            <input type="number" step="1" min="0" name="price" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Turnaround Hours *</label>
                            <input type="number" name="turnaround_hours" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add Test</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>