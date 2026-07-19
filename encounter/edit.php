<?php
/**
 * Edit Health Service
 */
require_once '../classes/HealthService.php';
require_once '../classes/Patient.php';

// Check if user is logged in and is admin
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

$page_title = 'Edit Health Service';
$active_page = 'encounters';
$base_path = '../';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$encounter = new HealthService();
$encounter->encounter_id = $_GET['id'];
$encounterData = $encounter->readOne();

if (!$encounterData) {
    header('Location: index.php');
    exit;
}

$patient = new Patient();
$patients = $patient->readAll();

$message = '';
$alertType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $encounter->patient_id = $_POST['patient_id'];
    $natureOfVisit = trim($_POST['purpose_of_visit'] ?? '');
    if ($natureOfVisit === 'Other' && !empty($_POST['other_description'])) {
        $natureOfVisit = 'Other: ' . trim($_POST['other_description']);
    }
    $encounter->nature_of_visit = $natureOfVisit;
    $encounter->date_submitted = $_POST['date_submitted'];
    $encounter->overall_status = $_POST['overall_status'];

        if ($encounter->update()) {
            header('Location: index.php?msg=updated');
            exit;
        } else {
            $message = 'Error updating health service.';
            $alertType = 'danger';
            $encounterData = $encounter->readOne();
        }
    }

require_once '../includes/header.php';
?>

        <div class="mb-3">
            <a href="index.php" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Health Services
            </a>
        </div>
        
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Health Service #<?php echo $encounterData['encounter_id']; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Patient *</label>
                                <select name="patient_id" class="form-select" required>
                                    <option value="">Select Patient...</option>
                                    <?php foreach ($patients as $p): ?>
                                    <option value="<?php echo $p['patient_id']; ?>" <?php echo $encounterData['patient_id'] == $p['patient_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($p['last_name'] . ', ' . $p['first_name'] . ' (' . $p['philhealth_no'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Purpose of Visit *</label>
                                <?php
                                $selectedPurpose = '';
                                $otherDescriptionText = '';
                                if (!empty($encounterData['nature_of_visit'])) {
                                    if (strpos($encounterData['nature_of_visit'], 'Other:') === 0) {
                                        $selectedPurpose = 'Other';
                                        $otherDescriptionText = trim(substr($encounterData['nature_of_visit'], 6));
                                    } else {
                                        $selectedPurpose = trim($encounterData['nature_of_visit']);
                                    }
                                }
                                ?>
                                <select name="purpose_of_visit" id="purposeOfVisit" class="form-select" required>
                                    <option value="">Select purpose...</option>
                                    <option value="Consultation" <?php echo $selectedPurpose === 'Consultation' ? 'selected' : ''; ?>>Consultation</option>
                                    <option value="Check-up" <?php echo $selectedPurpose === 'Check-up' ? 'selected' : ''; ?>>Check-up</option>
                                    <option value="Follow-up" <?php echo $selectedPurpose === 'Follow-up' ? 'selected' : ''; ?>>Follow-up</option>
                                    <option value="Prenatal" <?php echo $selectedPurpose === 'Prenatal' ? 'selected' : ''; ?>>Prenatal Care</option>
                                    <option value="Immunization" <?php echo $selectedPurpose === 'Immunization' ? 'selected' : ''; ?>>Immunization</option>
                                    <option value="Family Planning" <?php echo $selectedPurpose === 'Family Planning' ? 'selected' : ''; ?>>Family Planning</option>
                                    <option value="Other" <?php echo $selectedPurpose === 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                                <div id="otherDescription" class="mt-2" style="display: <?php echo $selectedPurpose === 'Other' ? 'block' : 'none'; ?>;">
                                    <input type="text" name="other_description" id="otherDescriptionInput" class="form-control form-control-sm" placeholder="Describe other purpose" value="<?php echo htmlspecialchars($otherDescriptionText); ?>">
                                </div>
                                <small class="form-text text-muted d-block mt-2">Select one purpose</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Date Submitted *</label>
                                <input type="date" name="date_submitted" class="form-control" required value="<?php echo htmlspecialchars($encounterData['date_submitted']); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Overall Status</label>
                                <select name="overall_status" class="form-select">
                                    <option value="Pending" <?php echo $encounterData['overall_status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="In Progress" <?php echo $encounterData['overall_status'] == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="Completed" <?php echo $encounterData['overall_status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="Cancelled" <?php echo $encounterData['overall_status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <div></div>
                        <div class="d-flex gap-2">
                            <a href="index.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle me-1"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i>Update Health Service
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function(){
        var purposeSelect = document.getElementById('purposeOfVisit');
        var otherDescription = document.getElementById('otherDescription');
        var otherDescriptionInput = document.getElementById('otherDescriptionInput');
        var patientSelect = document.querySelector('[name="patient_id"]');
        var form = document.querySelector('form');

        function updateOtherField() {
            if (purposeSelect.value === 'Other') {
                otherDescription.style.display = '';
                otherDescriptionInput.focus();
            } else {
                otherDescription.style.display = 'none';
                otherDescriptionInput.value = '';
            }
        }

        purposeSelect.addEventListener('change', updateOtherField);

        form.addEventListener('submit', function(e) {
            if (!patientSelect.value) {
                e.preventDefault();
                alert('Please select a patient first.');
                patientSelect.focus();
                return false;
            }

            if (!purposeSelect.value) {
                e.preventDefault();
                alert('Please select a purpose of visit.');
                purposeSelect.focus();
                return false;
            }
            if (purposeSelect.value === 'Other' && !otherDescriptionInput.value.trim()) {
                e.preventDefault();
                alert('Please describe the other purpose of visit.');
                otherDescriptionInput.focus();
                return false;
            }
        });

        updateOtherField();
    })();
    </script>

<?php require_once '../includes/footer.php'; ?>
