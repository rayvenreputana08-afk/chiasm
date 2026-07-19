<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

require_once '../config/database.php';
require_once '../config/audit.php';

if (!in_array($_SESSION['role'] ?? 'admin', ['admin', 'nurse'], true)) {
    header('Location: ../index.php');
    exit;
}

$conn = getConnection();
$logs = $conn->query('SELECT * FROM system_logs ORDER BY created_at DESC LIMIT 100')->fetch_all(MYSQLI_ASSOC);
closeConnection($conn);

$page_title = 'Audit Log';
$active_page = 'audit';
include '../includes/header.php';
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-journal-text me-2"></i>Audit Trail</h2>
            <p class="text-muted mb-0">Review access and modification activity across the system.</p>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-list-columns me-2"></i>Recent Activity</h5>
        </div>
        <div class="card-body">
            <?php if (empty($logs)): ?>
                <p class="text-muted mb-0">No activity recorded yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Table</th><th>Details</th><th>IP</th></tr></thead>
                        <tbody>
                            <?php foreach ($logs as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                    <td><?php echo htmlspecialchars($row['user_id'] ?? 'system'); ?></td>
                                    <td><?php echo htmlspecialchars($row['action']); ?></td>
                                    <td><?php echo htmlspecialchars($row['table_name'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($row['details'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($row['ip_address'] ?? ''); ?></td>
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
