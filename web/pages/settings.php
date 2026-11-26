<?php
require_once '../includes/config.php';
requirePageAccess();

$user = getUserData();
if ($user['role_name'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';
$settings = [
    'system_name' => 'Hospital Lab Management System',
    'timezone' => 'Africa/Nairobi',
    'email_notifications' => '1',
    'sms_notifications' => '0'
];
$mysqlVersion = 'Unavailable';
$systemUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
    . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $savedSettings = $pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll();
    foreach ($savedSettings as $savedSetting) {
        if (array_key_exists($savedSetting['setting_key'], $settings)) {
            $settings[$savedSetting['setting_key']] = $savedSetting['setting_value'];
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $systemName = trim($_POST['system_name'] ?? '');
        $timezone = trim($_POST['timezone'] ?? '');
        $validTimezones = DateTimeZone::listIdentifiers();

        if ($systemName === '' || strlen($systemName) > 150) {
            $error = 'System name is required and must be 150 characters or fewer.';
        } elseif (!in_array($timezone, $validTimezones, true)) {
            $error = 'Please select a valid time zone.';
        } else {
            $settingsToSave = [
                'system_name' => $systemName,
                'timezone' => $timezone,
                'email_notifications' => isset($_POST['email_notifications']) ? '1' : '0',
                'sms_notifications' => isset($_POST['sms_notifications']) ? '1' : '0'
            ];
            $saveSetting = $pdo->prepare('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');

            $pdo->beginTransaction();
            foreach ($settingsToSave as $key => $value) {
                $saveSetting->execute([$key, $value]);
            }
            $pdo->commit();
            $settings = $settingsToSave;
            $success = 'Settings saved successfully.';
        }
    }

    date_default_timezone_set($settings['timezone']);
    $mysqlVersion = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error = 'Database version could not be read.';
}
?>
<?php include '../includes/header.php'; ?>
<style>
    .container-fluid { margin-left: 250px; padding: 20px; }
    .settings-card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 20px; }
</style>
<?php include '../includes/sidebar.php'; ?>

<div class="container-fluid">
    <h2 class="mb-4">⚙️ System Settings</h2>
    
    <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="settings-card">
        <h5>General Settings</h5>
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">System Name</label>
                    <input type="text" name="system_name" class="form-control" value="<?php echo htmlspecialchars($settings['system_name'], ENT_QUOTES, 'UTF-8'); ?>" maxlength="150" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Time Zone</label>
                    <select name="timezone" class="form-control" required>
                        <?php foreach (DateTimeZone::listIdentifiers() as $timezone): ?>
                        <option value="<?php echo htmlspecialchars($timezone, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $settings['timezone'] === $timezone ? 'selected' : ''; ?>><?php echo htmlspecialchars($timezone, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <h5 class="mt-4">Notification Settings</h5>
            <div class="form-check mb-2">
                <input type="checkbox" name="email_notifications" class="form-check-input" <?php echo $settings['email_notifications'] === '1' ? 'checked' : ''; ?>>
                <label class="form-check-label">Email notifications for new orders</label>
            </div>
            <div class="form-check mb-2">
                <input type="checkbox" name="sms_notifications" class="form-check-input" <?php echo $settings['sms_notifications'] === '1' ? 'checked' : ''; ?>>
                <label class="form-check-label">SMS notifications for urgent orders</label>
            </div>
            
            <h5 class="mt-4">System Information</h5>
            <table class="table table-borderless">
                <tr>
                    <td><strong>PHP Version:</strong></td>
                    <td><?php echo phpversion(); ?></td>
                </tr>
                <tr>
                    <td><strong>MySQL Version:</strong></td>
                    <td><?php echo htmlspecialchars($mysqlVersion, ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <td><strong>System URL:</strong></td>
                    <td><a href="<?php echo htmlspecialchars($systemUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($systemUrl, ENT_QUOTES, 'UTF-8'); ?></a></td>
                </tr>
            </table>
            
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
            <p class="text-muted mt-2"><small>Changes are saved to the database.</small></p>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>