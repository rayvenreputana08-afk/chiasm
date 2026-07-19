<?php
/**
 * Health Worker Management
 */
require_once '../classes/HealthWorker.php';
require_once '../classes/MedicalProvider.php';

// Check if user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$page_title = 'Health Workers';
$active_page = 'workers';
$base_path = '../';
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

$message = '';
$alertType = '';

// Get all health workers
$healthWorker = new HealthWorker();
$workers = $healthWorker->readAll();

// Get all medical providers for filter
$medicalProvider = new MedicalProvider();
$providers = $medicalProvider->readAll();

$filterProvider = isset($_GET['provider']) ? $_GET['provider'] : '';

require_once '../includes/header.php';
?>
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $alertType; ?> alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="bi bi-people-fill me-2"></i>Health Workers Directory</h2>
            </div>
            <div class="col-md-6 text-end">
                <?php if ($isAdmin): ?>
                <a href="create.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>Add Health Worker
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <?php if (empty($workers)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>No health workers found. <a href="create.php">Create one now</a>.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th><i class="bi bi-person me-2"></i>Name</th>
                                <th><i class="bi bi-briefcase me-2"></i>Role</th>
                                <th><i class="bi bi-hospital me-2"></i>Provider</th>
                                <th><i class="bi bi-envelope me-2"></i>Email</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($workers as $worker): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($worker['full_name']); ?></strong>
                                </td>
                                <td><span class="badge bg-info"><?php echo htmlspecialchars($worker['role'] ?? 'N/A'); ?></span></td>
                                <td><?php echo htmlspecialchars($worker['provider_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php if (!empty($worker['email'])): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($worker['email']); ?>">
                                        <?php echo htmlspecialchars($worker['email']); ?>
                                    </a>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="view.php?id=<?php echo $worker['worker_id']; ?>" class="btn btn-sm btn-outline-primary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($isAdmin): ?>
                                    <a href="edit.php?id=<?php echo $worker['worker_id']; ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="delete.php?id=<?php echo $worker['worker_id']; ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

<?php require_once '../includes/footer.php'; ?>