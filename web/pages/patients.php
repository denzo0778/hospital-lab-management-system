<?php
require_once '../includes/config.php';
requirePageAccess();

$action = isset($_GET['action']) ? $_GET['action'] : '';
$error = '';
$openAddPatientModal = $action === 'add';
$patientForm = ['full_name' => '', 'dob' => '', 'gender' => 'M', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        requireRole(['admin', 'receptionist']);
        $openAddPatientModal = true;
        foreach ($patientForm as $field => $default) {
            if (isset($_POST[$field]) && is_string($_POST[$field])) {
                $patientForm[$field] = $_POST[$field];
            }
        }
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !hash_equals(getCSRFToken(), $csrfToken)) {
            $error = 'Your form session expired. Please try again.';
        } else {
            $fullName = trim($_POST['full_name'] ?? '');
            $dobInput = trim($_POST['dob'] ?? '');
            $dob = $dobInput !== '' ? $dobInput : null;
            $gender = $_POST['gender'] ?? '';
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');

            if ($fullName === '' || strlen($fullName) > 100) {
                $error = 'Enter the patient’s full name (100 characters or fewer).';
            } elseif (!in_array($gender, ['M', 'F', 'Other'], true)) {
                $error = 'Select a valid gender.';
            } elseif ($dob !== null && (
                !DateTime::createFromFormat('!Y-m-d', $dob)
                || DateTime::createFromFormat('!Y-m-d', $dob)->format('Y-m-d') !== $dob
                || $dob > date('Y-m-d')
            )) {
                $error = 'Enter a valid date of birth that is not in the future.';
            } elseif ($phone !== '' && !isValidPhone($phone)) {
                $error = 'Enter a valid 10-digit phone number.';
            } elseif (strlen($address) > 255) {
                $error = 'Address must be 255 characters or fewer.';
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO patients (full_name, dob, gender, phone, address)
                                           VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$fullName, $dob, $gender, $phone, $address]);
                    logInfo('Patient registered from website', [
                        'patient_id' => $pdo->lastInsertId(),
                        'user_id' => $_SESSION['user_id'],
                    ]);
                    header('Location: patients.php?success=1');
                    exit();
                } catch (PDOException $e) {
                    logError('Website patient registration failed', ['error' => $e->getMessage()]);
                    $error = 'Could not register this patient. Please try again.';
                }
            }
        }
    }
}

if (currentUserRole() === 'doctor') {
    $stmt = $pdo->prepare("SELECT DISTINCT p.*
                           FROM patients p
                           JOIN lab_orders o ON p.patient_id = o.patient_id
                           JOIN doctors d ON o.doctor_id = d.doctor_id
                           WHERE d.user_id = ?
                           ORDER BY p.registered_at DESC");
    $stmt->execute([(int)getUserData()['user_id']]);
    $patients = $stmt->fetchAll();
} else {
    $patients = $pdo->query("SELECT * FROM patients ORDER BY registered_at DESC")->fetchAll();
}
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .patient-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    .patient-avatar { width: 50px; height: 50px; border-radius: 50%; background: #667eea; color: white; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: bold; }
    .modal-lg { max-width: 600px; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>👨‍⚕️ Patients</h2>
        <?php if (in_array(currentUserRole(), ['admin', 'receptionist'], true)): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPatientModal">
        <i class="fas fa-user-plus"></i> Register Patient
        </button>
        <?php endif; ?>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">Patient registered successfully.</div>
    <?php endif; ?>
    <?php if (empty($patients)): ?>
    <div class="alert alert-info">No patients found</div>
    <?php else: ?>
        <?php foreach ($patients as $patient): ?>
        <div class="patient-card">
            <div class="row align-items-center">
                <div class="col-auto">
                    <div class="patient-avatar"><?php echo strtoupper(substr($patient['full_name'], 0, 1)); ?></div>
                </div>
                <div class="col">
                    <h5 class="mb-0"><?php echo htmlspecialchars($patient['full_name']); ?></h5>
                    <div class="text-muted small">
                        <?php if ($patient['dob']): ?>
                        Age: <?php echo date_diff(date_create($patient['dob']), date_create('today'))->y; ?> years
                        <?php endif; ?>
                        <?php if ($patient['gender']): ?> • Gender: <?php echo $patient['gender']; ?><?php endif; ?>
                        <?php if ($patient['phone']): ?> • Phone: <?php echo $patient['phone']; ?><?php endif; ?>
                    </div>
                    <?php if ($patient['address']): ?>
                    <div class="text-muted small">📍 <?php echo htmlspecialchars($patient['address']); ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-auto">
                    <a href="patient_details.php?id=<?php echo $patient['patient_id']; ?>" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-eye"></i> View
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="modal fade" id="addPatientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Register Patient</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(getCSRFToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" class="form-control" maxlength="100" value="<?php echo htmlspecialchars($patientForm['full_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="dob" class="form-control" value="<?php echo htmlspecialchars($patientForm['dob'], ENT_QUOTES, 'UTF-8'); ?>" max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-control">
                                <option value="M" <?php echo $patientForm['gender'] === 'M' ? 'selected' : ''; ?>>Male</option>
                                <option value="F" <?php echo $patientForm['gender'] === 'F' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo $patientForm['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" class="form-control" placeholder="0712345678" pattern="0[0-9]{9}" maxlength="10" value="<?php echo htmlspecialchars($patientForm['phone'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2" maxlength="255" placeholder="Enter address"><?php echo htmlspecialchars($patientForm['address'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Register Patient</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($openAddPatientModal): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalElement = document.getElementById('addPatientModal');
        if (modalElement) {
            bootstrap.Modal.getOrCreateInstance(modalElement).show();
        }
    });
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>