<?php
/**
 * Create Household
 */
require_once '../classes/Household.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

if (!in_array($_SESSION['role'] ?? '', ['admin', 'nurse'], true)) {
    header('Location: index.php');
    exit;
}

$page_title = 'Add Household';
$active_page = 'households';
$base_path = '../';

$message = '';
$alertType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $household = new Household();
    $household->household_name = trim($_POST['household_name'] ?? '');
    $household->household_head = trim($_POST['household_head'] ?? '');
    $household->address = trim($_POST['address'] ?? '');
    $household->contact_no = trim($_POST['contact_no'] ?? '');
    $household->notes = trim($_POST['notes'] ?? '');

    if ($household->create()) {
        header('Location: index.php');
        exit;
    }

    $message = 'Unable to create household.';
    $alertType = 'danger';
}

require_once '../includes/header.php';
?>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-house-add me-2"></i>Create Household</h5>
    </div>
    <div class="card-body">
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $alertType; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Household / Family Name *</label>
                    <input type="text" name="household_name" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Household Head</label>
                    <input type="text" name="household_head" class="form-control">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control" rows="3"></textarea>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Contact No.</label>
                    <input type="text" name="contact_no" class="form-control">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="3"></textarea>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Household</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
