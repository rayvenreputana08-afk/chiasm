<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

require_once '../classes/BHWVisit.php';
require_once '../classes/Household.php';
require_once '../classes/Patient.php';
require_once '../config/audit.php';

$visit = new BHWVisit();
$household = new Household();
$patient = new Patient();

$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $visit->bhw_name = trim($_POST['bhw_name'] ?? $_SESSION['username'] ?? 'BHW');
    $visit->household_id = !empty($_POST['household_id']) ? (int)$_POST['household_id'] : null;
    $visit->patient_id = !empty($_POST['patient_id']) ? (int)$_POST['patient_id'] : null;
    $visit->visit_date = trim($_POST['visit_date'] ?? date('Y-m-d'));
    $visit->activity_type = trim($_POST['activity_type'] ?? 'Community Outreach');
    $visit->notes = trim($_POST['notes'] ?? '');
    $visit->outcome = trim($_POST['outcome'] ?? '');
    $visit->follow_up_date = trim($_POST['follow_up_date'] ?? '');

    if ($visit->create()) {
        logActivity($_SESSION['username'] ?? 'system', 'create', 'bhw_household_visit', $visit->visit_id, 'BHW household visit logged', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $successMessage = 'Household visit logged.';
    } else {
        $errorMessage = 'Unable to log household visit.';
    }
}

$households = $household->readAll();
$patients = $patient->readAll();
$visits = $visit->readAll();

$page_title = 'BHW Visits';
$active_page = 'visits';
include '../includes/header.php';
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-house-heart me-2"></i>BHW Household Visits</h2>
            <p class="text-muted mb-0">Record community outreach activities and follow-up actions.</p>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
    <?php endif; ?>
    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Log Visit</h5>
                </div>
                <div class="card-body">
                    <form method="POST" data-offline-form="true" data-draft-key="bhw_visit_form">
                        <div class="mb-3">
                            <label class="form-label">BHW Name</label>
                            <input type="text" name="bhw_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['username'] ?? 'BHW'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Household</label>
                            <select name="household_id" class="form-select">
                                <option value="">Select household</option>
                                <?php foreach ($households as $item): ?>
                                    <option value="<?php echo $item['household_id']; ?>"><?php echo htmlspecialchars($item['household_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Patient</label>
                            <select name="patient_id" class="form-select">
                                <option value="">Select patient</option>
                                <?php foreach ($patients as $item): ?>
                                    <option value="<?php echo $item['patient_id']; ?>"><?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Visit Date</label>
                            <input type="date" name="visit_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Activity Type</label>
                            <input type="text" name="activity_type" class="form-control" value="Community Outreach" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Outcome</label>
                            <input type="text" name="outcome" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Follow-up Date</label>
                            <input type="date" name="follow_up_date" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Save Visit</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Recent Visits</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($visits)): ?>
                        <p class="text-muted mb-0">No visits logged yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead><tr><th>BHW</th><th>Household</th><th>Activity</th><th>Date</th><th>Outcome</th></tr></thead>
                                <tbody>
                                    <?php foreach ($visits as $row): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['bhw_name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['household_name'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($row['activity_type']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($row['visit_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($row['outcome'] ?: 'Pending'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
