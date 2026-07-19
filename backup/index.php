<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? 'admin') !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require_once '../config/audit.php';

$backupDir = __DIR__ . '/../backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$successMessage = '';
$errorMessage = '';
$backups = [];
if (is_dir($backupDir)) {
    $files = scandir($backupDir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        $path = $backupDir . DIRECTORY_SEPARATOR . $file;
        if (is_file($path)) {
            $backups[] = [
                'name' => $file,
                'size' => filesize($path),
                'modified' => date('Y-m-d H:i:s', filemtime($path))
            ];
        }
    }
    usort($backups, function ($a, $b) {
        return strcmp($b['name'], $a['name']);
    });
}

logActivity($_SESSION['username'] ?? 'system', 'access', 'backup', null, 'Viewed backup and recovery page', $_SERVER['REMOTE_ADDR'] ?? 'unknown');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['backup'])) {
        $fileName = 'health_system_' . date('Ymd_His') . '.sql';
        $backupPath = $backupDir . DIRECTORY_SEPARATOR . $fileName;
        $command = '"' . str_replace('/', DIRECTORY_SEPARATOR, 'C:/xampp/mysql/bin/mysqldump.exe') . '" --user=root --password= --databases health_system --result-file="' . str_replace('/', DIRECTORY_SEPARATOR, $backupPath) . '"';
        exec($command, $output, $code);
        if ($code === 0 && file_exists($backupPath)) {
            logActivity($_SESSION['username'] ?? 'system', 'create', 'backup', null, 'Database backup created', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
            $successMessage = 'Backup created successfully.';
        } else {
            $errorMessage = 'Backup failed. Please verify mysqldump is available.';
        }
    }

    if (isset($_POST['restore'])) {
        $selectedFile = trim($_POST['backup_file'] ?? '');
        if ($selectedFile === '') {
            $errorMessage = 'Please select a backup file.';
        } else {
            $restorePath = $backupDir . DIRECTORY_SEPARATOR . $selectedFile;
            if (!file_exists($restorePath)) {
                $errorMessage = 'Backup file was not found.';
            } else {
                $command = '"' . str_replace('/', DIRECTORY_SEPARATOR, 'C:/xampp/mysql/bin/mysql.exe') . '" --user=root --password= health_system < "' . str_replace('/', DIRECTORY_SEPARATOR, $restorePath) . '"';
                exec($command, $output, $code);
                if ($code === 0) {
                    logActivity($_SESSION['username'] ?? 'system', 'restore', 'backup', null, 'Database backup restored from ' . $selectedFile, $_SERVER['REMOTE_ADDR'] ?? 'unknown');
                    $successMessage = 'Backup restored successfully.';
                } else {
                    $errorMessage = 'Restore failed. Please verify mysql is available.';
                }
            }
        }
    }
}

$page_title = 'Backup & Restore';
$active_page = 'backup';
include '../includes/header.php';
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-cloud-arrow-down me-2"></i>Backup & Recovery</h2>
            <p class="text-muted mb-0">Create database backups and restore from a previous snapshot.</p>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
    <?php endif; ?>
    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-download me-2"></i>Create Backup</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">Create a full SQL backup of the health_system database.</p>
                    <form method="POST">
                        <input type="hidden" name="backup" value="1">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-hdd-fill me-2"></i>Create Backup</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-upload me-2"></i>Restore Backup</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="restore" value="1">
                        <div class="mb-3">
                            <label class="form-label">Select Backup File</label>
                            <select name="backup_file" class="form-select">
                                <option value="">Choose a backup</option>
                                <?php foreach ($backups as $backup): ?>
                                    <option value="<?php echo htmlspecialchars($backup['name']); ?>"><?php echo htmlspecialchars($backup['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-arrow-clockwise me-2"></i>Restore Selected Backup</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-files me-2"></i>Available Backups</h5>
        </div>
        <div class="card-body">
            <?php if (empty($backups)): ?>
                <p class="text-muted mb-0">No backup files found yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>File</th><th>Size</th><th>Modified</th></tr></thead>
                        <tbody>
                            <?php foreach ($backups as $backup): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($backup['name']); ?></td>
                                    <td><?php echo number_format($backup['size'] / 1024, 2); ?> KB</td>
                                    <td><?php echo htmlspecialchars($backup['modified']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
