<?php
/**
 * Edit Household
 */
require_once '../classes/Household.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$page_title = 'Edit Household';
$active_page = 'households';
$base_path = '../';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$household = new Household();
$household->household_id = (int)$_GET['id'];
$householdData = $household->readOne();

if (!$householdData) {
    header('Location: index.php');
    exit;
}

$message = '';
$alertType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $household->household_name = trim($_POST['household_name'] ?? '');
    $household->household_head = trim($_POST['household_head'] ?? '');
    $household->address = trim($_POST['address'] ?? '');
    $household->contact_no = trim($_POST['contact_no'] ?? '');
    $household->notes = trim($_POST['notes'] ?? '');

    if ($household->update()) {
        header('Location: index.php');
        exit;
    }

    $message = 'Unable to update household.';
    $alertType = 'danger';
}

require_once '../includes/header.php';
?>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-house-gear me-2"></i>Edit Household</h5>
    </div>
    <div class="card-body">
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $alertType; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Household / Family Name *</label>
                    <input type="text" name="household_name" class="form-control" value="<?php echo htmlspecialchars($_POST['household_name'] ?? $householdData['household_name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Household Head</label>
                    <input type="text" name="household_head" class="form-control" value="<?php echo htmlspecialchars($_POST['household_head'] ?? $householdData['household_head'] ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($_POST['address'] ?? $householdData['address'] ?? ''); ?></textarea>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Contact No.</label>
                    <input type="text" name="contact_no" class="form-control" value="<?php echo htmlspecialchars($_POST['contact_no'] ?? $householdData['contact_no'] ?? ''); ?>">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($_POST['notes'] ?? $householdData['notes'] ?? ''); ?></textarea>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Household</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
