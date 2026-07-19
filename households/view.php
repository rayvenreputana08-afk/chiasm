<?php
/**
 * View Household Profile
 */
require_once '../classes/Household.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$page_title = 'Household Profile';
$active_page = 'households';
$base_path = '../';
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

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

$members = $household->getMembers();
require_once '../includes/header.php';
?>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-house-door me-2"></i><?php echo htmlspecialchars($householdData['household_name']); ?></h5>
        <?php if ($isAdmin): ?>
        <a href="edit.php?id=<?php echo $householdData['household_id']; ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p class="mb-2"><strong>Head:</strong> <?php echo htmlspecialchars($householdData['household_head'] ?: 'N/A'); ?></p>
                <p class="mb-2"><strong>Address:</strong> <?php echo htmlspecialchars($householdData['address'] ?: 'N/A'); ?></p>
                <p class="mb-2"><strong>Contact:</strong> <?php echo htmlspecialchars($householdData['contact_no'] ?: 'N/A'); ?></p>
            </div>
            <div class="col-md-6">
                <p class="mb-2"><strong>Notes:</strong> <?php echo nl2br(htmlspecialchars($householdData['notes'] ?: 'No notes')); ?></p>
                <p class="mb-0"><strong>Members:</strong> <?php echo count($members); ?></p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-people me-2"></i>Linked Patients</h6>
        <?php if ($isAdmin): ?>
        <a href="../patients/create.php?household_id=<?php echo $householdData['household_id']; ?>" class="btn btn-sm btn-primary"><i class="bi bi-person-plus me-1"></i>Add Patient</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (empty($members)): ?>
        <p class="text-muted mb-0">No patients linked to this household yet.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Sex</th>
                        <th>Birth Date</th>
                        <th>Phone No.</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $member): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($member['last_name'] . ', ' . $member['first_name']); ?></td>
                        <td><?php echo htmlspecialchars($member['sex'] ?: 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($member['birth_date'] ?: 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($member['phone_no'] ?: 'N/A'); ?></td>
                        <td><a href="../patients/view.php?id=<?php echo $member['patient_id']; ?>" class="btn btn-info btn-sm"><i class="bi bi-eye"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
