<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$page_title = 'Maintenance';
$active_page = 'maintenance';
$base_path = '';

require_once 'config/database.php';
require_once 'includes/header.php';

$connection = getConnection();
$user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

function tableExists($connection, $tableName) {
    $tableName = $connection->real_escape_string($tableName);
    $result = $connection->query("SHOW TABLES LIKE '" . $tableName . "'");
    return $result && $result->num_rows > 0;
}

function getCount($connection, $query) {
    $result = $connection->query($query);
    if ($result && $row = $result->fetch_assoc()) {
        return (int) $row['total'];
    }
    return 0;
}

$hasLogsTable = tableExists($connection, 'system_logs');

$tasks = [];

// Clean up orphaned encounter details and related programs.
$tasks['orphaned_details'] = $connection->query(
    "DELETE ed FROM encounter_detail ed LEFT JOIN health_service se ON ed.encounter_id = se.encounter_id WHERE se.encounter_id IS NULL"
);
$tasks['orphaned_programs'] = $connection->query(
    "DELETE sp FROM service_program sp LEFT JOIN encounter_detail ed ON sp.encounter_detail_id = ed.encounter_detail_id WHERE ed.encounter_detail_id IS NULL"
);
$tasks['orphaned_vitals'] = $connection->query(
    "DELETE v FROM vitals v LEFT JOIN health_service se ON v.encounter_id = se.encounter_id WHERE se.encounter_id IS NULL"
);

if ($hasLogsTable) {
    $tasks['purge_old_logs'] = $connection->query(
        "DELETE FROM system_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)"
    );
}

// Optimize tables to reclaim space and keep performance good.
$tasks['optimize'] = $connection->query(
    "OPTIMIZE TABLE patient, health_service, encounter_detail, vitals, service_program"
);

// Build text summary and log maintenance action.
$summary = [];
foreach ($tasks as $task => $result) {
    if ($result === false) {
        $summary[$task] = 'failed';
        continue;
    }

    if (is_object($result)) {
        $rows = isset($result->num_rows) ? $result->num_rows : null;
        if ($rows !== null) {
            $summary[$task] = $rows . ' rows returned';
        } else {
            $summary[$task] = 'completed';
        }
        if (method_exists($result, 'free')) {
            $result->free();
        }
    } else {
        $summary[$task] = 'completed';
    }
}

$total_patients = getCount($connection, "SELECT COUNT(*) AS total FROM patient");
$total_encounters = getCount($connection, "SELECT COUNT(*) AS total FROM health_service");
$total_logs = $hasLogsTable ? getCount($connection, "SELECT COUNT(*) AS total FROM system_logs") : 0;
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 rounded-4 text-white" style="background: linear-gradient(135deg, #6d28d9, #9333ea);">
            <h2 class="mb-2">Auto Maintenance System</h2>
                    <p class="mb-0 opacity-75">Maintenance tasks ran automatically when this page loaded. This includes cleanup of orphaned records and table optimization.</p>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card p-4 h-100">
            <h6 class="text-uppercase text-muted mb-3">Patients</h6>
            <h2><?php echo number_format($total_patients); ?></h2>
            <p class="text-muted mb-0">Current patient records</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-4 h-100">
            <h6 class="text-uppercase text-muted mb-3">Encounters</h6>
            <h2><?php echo number_format($total_encounters); ?></h2>
            <p class="text-muted mb-0">Current encounter records</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-4 h-100">
            <h6 class="text-uppercase text-muted mb-3">System Logs</h6>
            <h2><?php echo number_format($total_logs); ?></h2>
            <p class="text-muted mb-0">Total system log entries</p>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0">Maintenance Tasks Summary</h6>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <?php foreach ($summary as $task => $status): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><?php echo ucfirst(str_replace('_', ' ', $task)); ?></span>
                        <span class="badge bg-<?php echo $status === 'failed' ? 'danger' : 'success'; ?> rounded-pill"><?php echo htmlspecialchars($status); ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <div class="mt-3">
                    <a href="maintenance.php" class="btn btn-primary">Run Maintenance Again</a>
                    <a href="system_overview.php" class="btn btn-outline-secondary ms-2">Back to Reports</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php';
