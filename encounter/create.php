<?php
/**
 * Create New Health Service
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

$page_title = 'Create Health Service';
$active_page = 'encounters';
$base_path = '../';

$message = '';
$alertType = '';

// Pre-select patient if provided
$preselected_patient = isset($_GET['patient_id']) ? $_GET['patient_id'] : '';

// Get all patients for dropdown
$patient = new Patient();
$patients = $patient->readAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $encounter = new HealthService();
    $encounter->patient_id = $_POST['patient_id'];
    
    $natureOfVisit = trim($_POST['purpose_of_visit'] ?? '');
    if ($natureOfVisit === 'Other' && !empty($_POST['other_description'])) {
        $natureOfVisit = 'Other: ' . trim($_POST['other_description']);
    }
    $encounter->nature_of_visit = $natureOfVisit;
    $encounter->date_submitted = $_POST['date_submitted'];
    $encounter->overall_status = $_POST['overall_status'];
    
    if ($encounter->create()) {
        header('Location: index.php?msg=created');
        exit;
    } else {
        $message = "Error creating health service.";
        $alertType = "danger";
    }
}

require_once '../includes/header.php';
?>
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $alertType; ?> alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php // Back button placed above the form/card ?>
        <div class="mb-3">
            <?php if (!empty($preselected_patient)): ?>
            <a href="../patients/view.php?id=<?php echo $preselected_patient; ?>" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Health Services
            </a>
            <?php else: ?>
            <a href="index.php" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Encounter
            </a>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-clipboard-plus me-2"></i>Health Service Form</h5>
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
                                    <option value="<?php echo $p['patient_id']; ?>" 
                                            <?php echo $preselected_patient == $p['patient_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($p['last_name'] . ', ' . $p['first_name'] . ' (' . $p['philhealth_no'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Purpose of Visit *</label>
                                <select name="purpose_of_visit" id="purposeOfVisit" class="form-select" required>
                                    <option value="">Select purpose...</option>
                                    <option value="Consultation">Consultation</option>
                                    <option value="Check-up">Check-up</option>
                                    <option value="Follow-up">Follow-up</option>
                                    <option value="Prenatal">Prenatal Care</option>
                                    <option value="Immunization">Immunization</option>
                                    <option value="Family Planning">Family Planning</option>
                                    <option value="Other">Other</option>
                                </select>
                                <div id="otherDescription" class="mt-2" style="display:none;">
                                    <input type="text" name="other_description" id="otherDescriptionInput" class="form-control form-control-sm" placeholder="Describe other purpose">
                                </div>
                             </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Date Submitted *</label>
                                <input type="date" name="date_submitted" class="form-control" required
                                       value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Overall Status</label>
                                <select name="overall_status" class="form-select">
                                    <option value="Pending">Pending</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Cancelled">Cancelled</option>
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
                                <i class="bi bi-check-circle me-1"></i>Create Health Service
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function(){
        var form = document.querySelector('form');
        var purposeSelect = document.getElementById('purposeOfVisit');
        var otherDescription = document.getElementById('otherDescription');
        var otherDescriptionInput = document.getElementById('otherDescriptionInput');
        var patientSelect = document.querySelector('[name="patient_id"]');

        function updateOtherField(){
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

            var patientId = patientSelect.value;
            if (!patientId) {
                e.preventDefault();
                alert('Please select a patient first.');
                patientSelect.focus();
                return false;
            }

            if (purposeSelect.value === 'Prenatal') {
                e.preventDefault();
                window.location.href = 'prenatal_form.php?patient_id=' + patientId;
                return false;
            }

            if (purposeSelect.value === 'Immunization') {
                e.preventDefault();
                window.location.href = 'itr_form.php?patient_id=' + patientId;
                return false;
            }
        });

        updateOtherField();
    })();
    </script>

<?php require_once '../includes/footer.php'; ?>