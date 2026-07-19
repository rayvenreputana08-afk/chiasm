    <?php
/**
 * Edit Patient
 */
require_once '../classes/Patient.php';
require_once '../classes/Household.php';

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

$patient = new Patient();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$patient->patient_id = $_GET['id'];
$patientData = $patient->readOne();

if (!$patientData) {
    header('Location: index.php');
    exit;
}

$message = '';
$alertType = '';

$householdModel = new Household();
$households = $householdModel->readAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient->philhealth_no = $_POST['philhealth_no'];
    $patient->nhts_id = $_POST['nhts_id'];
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
    } else {
        $patient->household_id = $patientData['household_id'] ?? null;
    }
    
    if ($message === '' && $patient->update()) {
        header('Location: index.php');
        exit;
    } elseif ($message === '') {
        $message = "Error updating patient.";
        $alertType = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Patient - CHIASM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f5f7fa; }
        .navbar { background: linear-gradient(135deg, #2c7a7b, #38a169); }
        .card { border-radius: 15px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .brand-logo {
            width: 36px;
            height: 36px;
            object-fit: cover;
            border-radius: 50%;
            margin-right: 0.75rem;
            box-shadow: 0 8px 18px rgba(0,0,0,0.12);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="../index.php">
                <img src="../logo.jpg" alt="CHIASM logo" class="brand-logo">
                CHIASM
            </a>
            <span class="text-white"><i class="bi bi-pencil me-2"></i>Edit Patient</span>
        </div>
    </nav>
    
    <div class="container mt-4">
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $alertType; ?> alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pencil me-2"></i>Edit Patient: <?php echo htmlspecialchars(($patientData['last_name'] ?? '') . ', ' . ($patientData['first_name'] ?? '')); ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" data-offline-form="true" data-draft-key="patient_edit_form">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Personal Information</h6>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">PhilHealth No.</label>
                                    <input type="text" id="philhealth_no" name="philhealth_no" class="form-control" placeholder="PH-XXXXXXXX"
                                           value="<?php echo htmlspecialchars($_POST['philhealth_no'] ?? $patientData['philhealth_no'] ?? ''); ?>">
                                    <div class="form-check mt-2">
                                        <input type="checkbox" name="has_philhealth" value="1" class="form-check-input" id="has_philhealth" <?php echo isset($_POST['has_philhealth']) ? 'checked' : (!empty($patientData['has_philhealth']) ? 'checked' : ''); ?>>
                                        <label class="form-check-label" for="has_philhealth">PhilHealth Member</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">NHTS ID</label>
                                    <input type="text" id="nhts_id" name="nhts_id" class="form-control" placeholder="NHTS-XXX"
                                           value="<?php echo htmlspecialchars($_POST['nhts_id'] ?? $patientData['nhts_id'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Last Name *</label>
                                    <input type="text" name="last_name" class="form-control" required
                                           value="<?php echo htmlspecialchars($patientData['last_name'] ?? ''); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">First Name *</label>
                                    <input type="text" name="first_name" class="form-control" required
                                           value="<?php echo htmlspecialchars($patientData['first_name'] ?? ''); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Middle Name</label>
                                    <input type="text" name="middle_name" class="form-control"
                                           value="<?php echo htmlspecialchars($patientData['middle_name'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Sex *</label>
                                    <select name="sex" class="form-select" required>
                                        <option value="">Select...</option>
                                        <option value="Male" <?php echo ($_POST['sex'] ?? $patientData['sex'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo ($_POST['sex'] ?? $patientData['sex'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Birth Date *</label>
                                    <input type="date" name="birth_date" class="form-control" required
                                           value="<?php echo htmlspecialchars($patientData['birth_date'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($patientData['address'] ?? ''); ?></textarea>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Phone No.</label>
                                     <input type="text" name="phone_no" class="form-control" placeholder="09-XXXXXXXX"
                                         value="<?php echo htmlspecialchars($_POST['phone_no'] ?? $patientData['phone_no'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Family No.</label>
                                     <input type="text" name="family_no" class="form-control"
                                         value="<?php echo htmlspecialchars($_POST['family_no'] ?? $patientData['family_no'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Other Details</h6>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Civil Status</label>
                                    <select name="civil_status" class="form-select">
                                        <option value="Single" <?php echo ($patientData['civil_status'] ?? '') == 'Single' ? 'selected' : ''; ?>>Single</option>
                                        <option value="Married" <?php echo ($patientData['civil_status'] ?? '') == 'Married' ? 'selected' : ''; ?>>Married</option>
                                        <option value="Widowed" <?php echo ($patientData['civil_status'] ?? '') == 'Widowed' ? 'selected' : ''; ?>>Widowed</option>
                                        <option value="Separated" <?php echo ($patientData['civil_status'] ?? '') == 'Separated' ? 'selected' : ''; ?>>Separated</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Educational Attainment</label>
                                    <select name="educ_attainment" class="form-select">
                                        <option value="">Select...</option>
                                        <option value="No Formal Education" <?php echo ($patientData['educ_attainment'] ?? '') == 'No Formal Education' ? 'selected' : ''; ?>>No Formal Education</option>
                                        <option value="Elementary" <?php echo ($patientData['educ_attainment'] ?? '') == 'Elementary' ? 'selected' : ''; ?>>Elementary</option>
                                        <option value="High School" <?php echo ($patientData['educ_attainment'] ?? '') == 'High School' ? 'selected' : ''; ?>>High School</option>
                                        <option value="Vocational" <?php echo ($patientData['educ_attainment'] ?? '') == 'Vocational' ? 'selected' : ''; ?>>Vocational</option>
                                        <option value="College Graduate" <?php echo ($patientData['educ_attainment'] ?? '') == 'College Graduate' ? 'selected' : ''; ?>>College Graduate</option>
                                        <option value="Post Graduate" <?php echo ($patientData['educ_attainment'] ?? '') == 'Post Graduate' ? 'selected' : ''; ?>>Post Graduate</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Employment Status</label>
                                    <select name="employment_status" class="form-select">
                                        <option value="">Select...</option>
                                        <option value="Employed" <?php echo ($patientData['employment_status'] ?? '') == 'Employed' ? 'selected' : ''; ?>>Employed</option>
                                        <option value="Self-employed" <?php echo ($patientData['employment_status'] ?? '') == 'Self-employed' ? 'selected' : ''; ?>>Self-employed</option>
                                        <option value="Unemployed" <?php echo ($patientData['employment_status'] ?? '') == 'Unemployed' ? 'selected' : ''; ?>>Unemployed</option>
                                        <option value="Retired" <?php echo ($patientData['employment_status'] ?? '') == 'Retired' ? 'selected' : ''; ?>>Retired</option>
                                        <option value="Student" <?php echo ($patientData['employment_status'] ?? '') == 'Student' ? 'selected' : ''; ?>>Student</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Program Flags</label>
                                    <div class="form-check mt-2">
                                        <input type="checkbox" name="is_4ps" value="1" class="form-check-input" id="is_4ps"
                                            <?php echo isset($_POST['is_4ps']) ? 'checked' : (!empty($patientData['is_4ps']) ? 'checked' : ''); ?>>
                                        <label class="form-check-label" for="is_4ps">4Ps Beneficiary</label>
                                    </div>
                                    <div class="form-check">
                                        <input type="checkbox" name="is_indigent" value="1" class="form-check-input" id="is_indigent"
                                            <?php echo isset($_POST['is_indigent']) ? 'checked' : (!empty($patientData['is_indigent']) ? 'checked' : ''); ?>>
                                        <label class="form-check-label" for="is_indigent">Indigent / Subsidized</label>
                                    </div>
                                    <div class="form-check">
                                        <input type="checkbox" name="is_subsidized" value="1" class="form-check-input" id="is_subsidized"
                                            <?php echo isset($_POST['is_subsidized']) ? 'checked' : (!empty($patientData['is_subsidized']) ? 'checked' : ''); ?>>
                                        <label class="form-check-label" for="is_subsidized">Subsidized Program</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Purok</label>
                                    <input type="text" name="purok" class="form-control"
                                           value="<?php echo htmlspecialchars($patientData['purrok'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6"></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Household Linkage</label>
                                <select name="household_id" class="form-select">
                                    <option value="">Create a new household later</option>
                                    <?php foreach ($households as $household): ?>
                                        <option value="<?php echo $household['household_id']; ?>" <?php echo ((($_POST['household_id'] ?? $patientData['household_id'] ?? '') == $household['household_id']) ? 'selected' : ''); ?>>
                                            <?php echo htmlspecialchars($household['household_name'] . ' - ' . $household['address']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Assign the patient to an existing household or create a new household below.</small>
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
                            <i class="bi bi-check-circle me-1"></i>Update Patient
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
</body>
</html>