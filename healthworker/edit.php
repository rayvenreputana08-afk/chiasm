<?php
/**
 * Edit Health Worker
 */
require_once '../classes/HealthWorker.php';
require_once '../classes/MedicalProvider.php';

// Check if user is logged in and is admin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: health_worker.php');
    exit;
}

$page_title = 'Edit Health Worker';
$active_page = 'workers';
$base_path = '../';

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

$provider = new MedicalProvider();
$providers = $provider->readAll();

$message = '';
$alertType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (empty($_POST['full_name']) || empty($_POST['role'])) {
        $message = "Full name and role are required.";
        $alertType = "danger";
    } else {
        $worker->provider_id = !empty($_POST['provider_id']) ? $_POST['provider_id'] : null;
        $worker->full_name = trim($_POST['full_name']);
        $worker->role = trim($_POST['role']);
        $worker->email = !empty($_POST['email']) ? trim($_POST['email']) : '';
        
        if ($worker->update()) {
            header('Location: health_worker.php?msg=updated');
            exit;
        } else {
            $message = "Error updating health worker.";
            $alertType = "danger";
        }
    }
}

require_once '../includes/header.php';
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Health Worker - CHIASM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f5f7fa; }
        .navbar { background: linear-gradient(135deg, #2c7a7b, #38a169); }
        .card { border-radius: 15px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container mt-4">
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $alertType; ?> alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <div class="mb-3">
            <a href="view.php?id=<?php echo $workerData['worker_id']; ?>" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to View
            </a>
        </div>
        
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pencil me-2"></i>Edit Health Worker</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" required 
                                       value="<?php echo htmlspecialchars($workerData['full_name']); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Role *</label>
                                <select name="role" class="form-select" required>
                                    <option value="Nurse" <?php echo $workerData['role'] == 'Nurse' ? 'selected' : ''; ?>>Nurse</option>
                                    <option value="Doctor" <?php echo $workerData['role'] == 'Doctor' ? 'selected' : ''; ?>>Doctor</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Medical Provider</label>
                                <select name="provider_id" class="form-select">
                                    <option value="">Select Provider...</option>
                                    <?php foreach ($providers as $p): ?>
                                    <option value="<?php echo $p['provider_id']; ?>" 
                                            <?php echo $workerData['provider_id'] == $p['provider_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($p['provider_name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($workerData['email']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <div></div>
                        <div class="d-flex gap-2">
                            <a href="health_worker.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle me-1"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i>Update Health Worker
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
