<?php
/**
 * Household Directory
 */
require_once '../classes/Household.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$page_title = 'Households';
$active_page = 'households';
$base_path = '../';
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$canAddHousehold = in_array($_SESSION['role'] ?? '', ['admin', 'nurse'], true);

$household = new Household();
$households = $household->readAll();

require_once '../includes/header.php';
?>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-house-door me-2"></i>Household Directory</h5>
        <?php if ($canAddHousehold): ?>
        <a href="create.php" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-circle me-1"></i>Add Household
        </a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (empty($households)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-house-door" style="font-size: 48px;"></i>
            <p class="mt-2">No households have been created yet.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Household</th>
                        <th>Head</th>
                        <th>Address</th>
                        <th>Contact</th>
                        <th>Members</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($households as $item): ?>
                    <?php $memberHousehold = new Household(); $memberHousehold->household_id = $item['household_id']; $memberCount = $memberHousehold->getMemberCount(); ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($item['household_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($item['household_head'] ?: 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($item['address'] ?: 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($item['contact_no'] ?: 'N/A'); ?></td>
                        <td><span class="badge bg-info-subtle text-info-emphasis"><?php echo $memberCount; ?></span></td>
                        <td>
                            <a href="view.php?id=<?php echo $item['household_id']; ?>" class="btn btn-info btn-sm"><i class="bi bi-eye"></i></a>
                            <?php if ($isAdmin): ?>
                            <a href="edit.php?id=<?php echo $item['household_id']; ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i></a>
                            <a href="delete.php?id=<?php echo $item['household_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this household?')"><i class="bi bi-trash"></i></a>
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
