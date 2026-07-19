<?php
/**
 * View Health Worker Details
 */
require_once '../classes/HealthWorker.php';

// Check if user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$page_title = 'Health Worker Details';
$active_page = 'workers';
$base_path = '../';
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: health_worker.php');
    exit;
}

$worker = new HealthWorker();
$worker->worker_id = $_GET['id'];
$workerData = $worker->readOne();

if (!$workerData) {
    header('Location: health_worker.php');
    exit;
}

$message = isset($_GET['msg']) ? $_GET['msg'] : '';
$alertType = $message == 'created' ? 'success' : ($message == 'updated' ? 'success' : 'info');

require_once '../includes/header.php';
?>
    
    <div class="container mt-4">
        <?php if ($message == 'created'): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>Health worker created successfully.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php elseif ($message == 'updated'): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>Health worker updated successfully.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="bi bi-person-circle me-2"></i><?php echo htmlspecialchars($workerData['full_name']); ?></h4>
                        <?php if ($isAdmin): ?>
                        <a href="edit.php?id=<?php echo $workerData['worker_id']; ?>" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-pencil me-1"></i>Edit
                        </a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="info-section">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <span class="info-label">Role:</span>
                                        <p><?php echo htmlspecialchars($workerData['role'] ?? 'N/A'); ?></p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <span class="info-label">Provider:</span>
                                        <p><?php echo htmlspecialchars($workerData['provider_name'] ?? 'Not Assigned'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="info-section">
                            <span class="info-label">Email:</span>
                            <?php if (!empty($workerData['email'])): ?>
                            <p>
                                <a href="mailto:<?php echo htmlspecialchars($workerData['email']); ?>">
                                    <?php echo htmlspecialchars($workerData['email']); ?>
                                </a>
                            </p>
                            <?php else: ?>
                            <p class="text-muted">No email on file</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="info-section">
                            <span class="info-label">Worker ID:</span>
                            <p><?php echo $workerData['worker_id']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Actions</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($isAdmin): ?>
                        <div class="d-grid gap-2">
                            <a href="edit.php?id=<?php echo $workerData['worker_id']; ?>" class="btn btn-warning">
                                <i class="bi bi-pencil me-1"></i>Edit Health Worker
                            </a>
                            <a href="delete.php?id=<?php echo $workerData['worker_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this health worker?')">
                                <i class="bi bi-trash me-1"></i>Delete Health Worker
                            </a>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center">Only administrators can edit or delete health worker records.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

<?php require_once '../includes/footer.php'; ?>
