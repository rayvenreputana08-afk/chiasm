<?php
/**
 * SMS settings page for configuring Twilio credentials.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $configFile = __DIR__ . '/../config/sms_config.php';
    $sid = trim($_POST['twilio_account_sid'] ?? '');
    $token = trim($_POST['twilio_auth_token'] ?? '');
    $from = trim($_POST['twilio_from_number'] ?? '');

    $content = "<?php\n";
    $content .= "/**\n";
    $content .= " * Local SMS settings for CHIASM.\n";
    $content .= " */\n";
    $content .= "\n";
    $content .= "putenv('TWILIO_ACCOUNT_SID=' . '" . addslashes($sid) . "');\n";
    $content .= "putenv('TWILIO_AUTH_TOKEN=' . '" . addslashes($token) . "');\n";
    $content .= "putenv('TWILIO_FROM_NUMBER=' . '" . addslashes($from) . "');\n";
    $content .= "?>\n";

    if (@file_put_contents($configFile, $content) !== false) {
        $successMessage = 'SMS settings saved.';
    } else {
        $errorMessage = 'Unable to save SMS settings. Please check folder permissions.';
    }
}

require_once __DIR__ . '/../config/sms.php';
$config = getSmsConfig();

$page_title = 'SMS Settings';
$active_page = 'settings';
include '../includes/header.php';
?>
<div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><i class="bi bi-phone me-2"></i>SMS Settings</h2>
                <p class="text-muted mb-0">Configure Twilio credentials for reminder SMS delivery.</p>
            </div>
            <a href="../reminders/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Back to Reminders</a>
        </div>

        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
        <?php endif; ?>
        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Twilio Account SID</label>
                        <input type="text" name="twilio_account_sid" class="form-control" value="<?php echo htmlspecialchars($config['sid']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Twilio Auth Token</label>
                        <input type="password" name="twilio_auth_token" class="form-control" value="<?php echo htmlspecialchars($config['token']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Twilio From Number</label>
                        <input type="text" name="twilio_from_number" class="form-control" value="<?php echo htmlspecialchars($config['from']); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Save Settings</button>
                </form>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
