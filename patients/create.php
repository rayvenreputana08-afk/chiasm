<?php
/**
 * Create New Patient
 */
require_once '../classes/Patient.php';
require_once '../classes/Household.php';

// Check if user is logged in and has access to the registration form
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$userRole = strtolower(trim((string)($_SESSION['role'] ?? '')));
if (!in_array($userRole, ['admin', 'nurse', 'patient'], true)) {
    header('Location: index.php');
    exit;
}

$page_title = 'Add Patient';
$active_page = 'patients';
$base_path = '../';

$message = '';
$alertType = '';

$householdModel = new Household();
$households = $householdModel->readAll();
$selectedHouseholdId = isset($_GET['household_id']) ? (int)$_GET['household_id'] : '';

function add_id_prefix(string $value, string $prefix): string {
    $value = trim($value);
    return $value === '' || str_starts_with(strtoupper($value), $prefix)
        ? $value
        : $prefix . ltrim($value, '-');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient = new Patient();
    $patient->philhealth_no = add_id_prefix($_POST['philhealth_no'], 'PH-');
    $patient->nhts_id = add_id_prefix($_POST['nhts_id'], 'NHTS-');
    $patient->last_name = $_POST['last_name'];
    $patient->first_name = $_POST['first_name'];
    $patient->middle_name = $_POST['middle_name'];
    $patient->sex = $_POST['sex'];
    $patient->birth_date = $_POST['birth_date'];
    $patient->address = $_POST['address'];
    $patient->phone_no = $_POST['phone_no'];
    $patient->family_no = $_POST['family_no'];
    $patient->purrok = $_POST['purok'];
    $patient->civil_status = $_POST['civil_status'];
    $patient->educ_attainment = $_POST['educ_attainment'];
    $patient->employment_status = $_POST['employment_status'];
    $patient->is_4ps = isset($_POST['is_4ps']) ? 1 : 0;
    $patient->has_philhealth = isset($_POST['has_philhealth']) ? 1 : (!empty($_POST['philhealth_no']) ? 1 : 0);
    $patient->is_indigent = isset($_POST['is_indigent']) ? 1 : 0;
    $patient->is_subsidized = isset($_POST['is_subsidized']) ? 1 : 0;

    $selectedHouseholdId = trim($_POST['household_id'] ?? '');
    $newHouseholdName = trim($_POST['new_household_name'] ?? '');
    $newHouseholdHead = trim($_POST['new_household_head'] ?? '');
    $newHouseholdAddress = trim($_POST['new_household_address'] ?? '');
    $newHouseholdContact = trim($_POST['new_household_contact'] ?? '');

    $patient->household_id = null;

    if ($selectedHouseholdId !== '' && $selectedHouseholdId !== '0') {
        $patient->household_id = (int)$selectedHouseholdId;
    } elseif ($newHouseholdName !== '') {
        $newHousehold = new Household();
        $newHousehold->household_name = $newHouseholdName;
        $newHousehold->household_head = $newHouseholdHead;
        $newHousehold->address = $newHouseholdAddress;
        $newHousehold->contact_no = $newHouseholdContact;

        if ($newHousehold->create()) {
            $patient->household_id = $newHousehold->household_id;
        } else {
            $message = "Error creating the household linkage.";
            $alertType = "danger";
        }
    }

    if ($message === '' && $patient->create()) {
        header('Location: qr_code.php?patient_id=' . $patient->patient_id);
        exit;
    } elseif ($message === '') {
        $message = "Error creating patient. Please check all required fields are filled correctly.";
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
        
        <div class="card">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0"><i class="bi bi-person-plus me-2"></i>Patient Registration Form</h5>
                    <small class="text-muted">Offline drafts are saved automatically on this device.</small>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" data-offline-form="true" data-draft-key="patient_create_form">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Personal Information</h6>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">PhilHealth No.</label>
                                    <input type="text" id="philhealth_no" name="philhealth_no" class="form-control" placeholder="PH-XXXXXXXX" value="<?php echo isset($_POST['philhealth_no']) ? htmlspecialchars($_POST['philhealth_no']) : ''; ?>">
                                    <div class="form-check mt-2">
                                        <input type="checkbox" name="has_philhealth" value="1" class="form-check-input" id="has_philhealth" <?php echo isset($_POST['has_philhealth']) || !empty($_POST['philhealth_no']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="has_philhealth">PhilHealth Member</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">NHTS ID</label>
                                    <input type="text" id="nhts_id" name="nhts_id" class="form-control" placeholder="NHTS-XXX" value="<?php echo isset($_POST['nhts_id']) ? htmlspecialchars($_POST['nhts_id']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Last Name *</label>
                                    <input type="text" name="last_name" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">First Name *</label>
                                    <input type="text" name="first_name" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Middle Name</label>
                                    <input type="text" name="middle_name" class="form-control">
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Sex *</label>
                                    <select name="sex" class="form-select" required>
                                        <option value="">Select...</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Birth Date *</label>
                                    <input type="date" name="birth_date" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Phone No.</label>
                                    <input type="text" name="phone_no" class="form-control" placeholder="09-XXXXXXXX" value="<?php echo isset($_POST['phone_no']) ? htmlspecialchars($_POST['phone_no']) : ''; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Family No.</label>
                                    <input type="text" name="family_no" class="form-control" value="<?php echo isset($_POST['family_no']) ? htmlspecialchars($_POST['family_no']) : ''; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Other Details</h6>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Civil Status</label>
                                    <select name="civil_status" class="form-select">
                                        <option value="Single">Single</option>
                                        <option value="Married">Married</option>
                                        <option value="Widowed">Widowed</option>
                                        <option value="Separated">Separated</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Educational Attainment</label>
                                    <select name="educ_attainment" class="form-select">
                                        <option value="">Select...</option>
                                        <option value="No Formal Education">No Formal Education</option>
                                        <option value="Elementary">Elementary</option>
                                        <option value="High School">High School</option>
                                        <option value="Vocational">Vocational</option>
                                        <option value="College Graduate">College Graduate</option>
                                        <option value="Post Graduate">Post Graduate</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Employment Status</label>
                                    <select name="employment_status" class="form-select">
                                        <option value="">Select...</option>
                                        <option value="Employed">Employed</option>
                                        <option value="Self-employed">Self-employed</option>
                                        <option value="Unemployed">Unemployed</option>
                                        <option value="Retired">Retired</option>
                                        <option value="Student">Student</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Program Flags</label>
                                    <div class="form-check mt-2">
                                        <input type="checkbox" name="is_4ps" value="1" class="form-check-input" id="is_4ps" <?php echo isset($_POST['is_4ps']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_4ps">4Ps Beneficiary</label>
                                    </div>
                                    <div class="form-check">
                                        <input type="checkbox" name="is_indigent" value="1" class="form-check-input" id="is_indigent" <?php echo isset($_POST['is_indigent']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_indigent">Indigent / Subsidized</label>
                                    </div>
                                    <div class="form-check">
                                        <input type="checkbox" name="is_subsidized" value="1" class="form-check-input" id="is_subsidized" <?php echo isset($_POST['is_subsidized']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_subsidized">Subsidized Program</label>
                                    </div>
                                </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Purok</label>
                                    <input type="text" name="purok" class="form-control" value="<?php echo isset($_POST['purok']) ? htmlspecialchars($_POST['purok']) : ''; ?>">
                                </div>
                                <div class="col-md-6"></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Household Linkage</label>
                                <select name="household_id" class="form-select">
                                    <option value="">Create a new household later</option>
                                    <?php foreach ($households as $household): ?>
                                        <option value="<?php echo $household['household_id']; ?>" <?php echo (($selectedHouseholdId !== '' ? $selectedHouseholdId : ($_POST['household_id'] ?? '')) == $household['household_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($household['household_name'] . ' - ' . $household['address']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Select an existing household or create a new one below for community mapping.</small>
                            </div>

                            <div class="border rounded p-3 bg-light">
                                <h6 class="mb-3">Create New Household</h6>
                                <div class="mb-3">
                                    <label class="form-label">Household / Family Name</label>
                                    <input type="text" name="new_household_name" class="form-control" value="<?php echo isset($_POST['new_household_name']) ? htmlspecialchars($_POST['new_household_name']) : ''; ?>" placeholder="e.g. Santos Family">
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Household Head</label>
                                        <input type="text" name="new_household_head" class="form-control" value="<?php echo isset($_POST['new_household_head']) ? htmlspecialchars($_POST['new_household_head']) : ''; ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Contact No.</label>
                                        <input type="text" name="new_household_contact" class="form-control" value="<?php echo isset($_POST['new_household_contact']) ? htmlspecialchars($_POST['new_household_contact']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea name="new_household_address" class="form-control" rows="2"><?php echo isset($_POST['new_household_address']) ? htmlspecialchars($_POST['new_household_address']) : ''; ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-1"></i>Save 
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                function normalizePrefix(input, prefix) {
                    var value = input.value.trim().toUpperCase();
                    if (value === '') {
                        input.value = '';
                        return;
                    }
                    if (!value.startsWith(prefix)) {
                        value = prefix + (value.startsWith('-') ? value.slice(1) : value);
                    }
                    input.value = value;
                }

                var philhealthInput = document.getElementById('philhealth_no');
                var nhtsInput = document.getElementById('nhts_id');

                if (philhealthInput) {
                    philhealthInput.addEventListener('blur', function() {
                        normalizePrefix(philhealthInput, 'PH-');
                    });
                }
                if (nhtsInput) {
                    nhtsInput.addEventListener('blur', function() {
                        normalizePrefix(nhtsInput, 'NHTS-');
                    });
                }
            });
        </script>

<?php require_once '../includes/footer.php'; ?>