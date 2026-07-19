<?php
/**
 * Immunization / ITR Health Service Form
 */
require_once '../classes/HealthService.php';
require_once '../classes/Patient.php';

// Check if user is logged in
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

$page_title = 'Immunization / ITR Health Service Form';
$active_page = 'encounters';
$base_path = '../';

$message = '';
$alertType = '';

$patient_id = isset($_GET['patient_id']) ? $_GET['patient_id'] : '';
$encounter_id = isset($_GET['encounter_id']) ? $_GET['encounter_id'] : '';

$patient = new Patient();
$patient->patient_id = $patient_id;
$patient_data = $patient->readOne() ?? [];

function calculateAgeFromBirthDate($birthDate) {
    if (empty($birthDate)) {
        return '';
    }
    $dob = new DateTime($birthDate);
    $today = new DateTime();
    return $dob->diff($today)->y;
}

$encounter_data = null;
if ($encounter_id) {
    $encounter = new HealthService();
    $encounter->encounter_id = $encounter_id;
    $encounter_data = $encounter->readOne();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $encounter = new HealthService();
    if ($encounter_id) {
        $encounter->encounter_id = $encounter_id;
    }

    $encounter->patient_id = $_POST['patient_id'];
    $encounter->nature_of_visit = 'Immunization';
    $encounter->date_submitted = $_POST['date_submitted'];
    $encounter->overall_status = $_POST['overall_status'] ?? 'Completed';

    $prenatal_data = [
        'mother_name' => $_POST['mother_name'] ?? '',
        'mother_age' => $_POST['mother_age'] ?? '',
        'mother_occupation' => $_POST['mother_occupation'] ?? '',
        'father_name' => $_POST['father_name'] ?? '',
        'father_age' => $_POST['father_age'] ?? '',
        'father_occupation' => $_POST['father_occupation'] ?? '',
        'pre_natal_place' => $_POST['pre_natal_place'] ?? '',
        'delivery_place' => $_POST['delivery_place'] ?? '',
        'family_planning_method' => $_POST['family_planning_method'] ?? '',
        'cp_no' => $_POST['cp_no'] ?? '',
        'birth_weight' => $_POST['birth_weight'] ?? '',
        'birth_length' => $_POST['birth_length'] ?? '',
        'feeding_type' => $_POST['feeding_type'] ?? '',
        'immunizations' => [
            'bcg' => ['date' => $_POST['bcg_date'] ?? '', 'age' => $_POST['bcg_age'] ?? ''],
            'hepb' => ['date' => $_POST['hepb_date'] ?? '', 'age' => $_POST['hepb_age'] ?? ''],
            'pentavalent1' => ['date' => $_POST['pentavalent1_date'] ?? '', 'age' => $_POST['pentavalent1_age'] ?? ''],
            'pentavalent2' => ['date' => $_POST['pentavalent2_date'] ?? '', 'age' => $_POST['pentavalent2_age'] ?? ''],
            'pentavalent3' => ['date' => $_POST['pentavalent3_date'] ?? '', 'age' => $_POST['pentavalent3_age'] ?? ''],
            'pcv1' => ['date' => $_POST['pcv1_date'] ?? '', 'age' => $_POST['pcv1_age'] ?? ''],
            'pcv2' => ['date' => $_POST['pcv2_date'] ?? '', 'age' => $_POST['pcv2_age'] ?? ''],
            'pcv3' => ['date' => $_POST['pcv3_date'] ?? '', 'age' => $_POST['pcv3_age'] ?? ''],
            'opv1' => ['date' => $_POST['opv1_date'] ?? '', 'age' => $_POST['opv1_age'] ?? ''],
            'opv2' => ['date' => $_POST['opv2_date'] ?? '', 'age' => $_POST['opv2_age'] ?? ''],
            'opv3' => ['date' => $_POST['opv3_date'] ?? '', 'age' => $_POST['opv3_age'] ?? ''],
            'ipv1' => ['date' => $_POST['ipv1_date'] ?? '', 'age' => $_POST['ipv1_age'] ?? ''],
            'ipv2' => ['date' => $_POST['ipv2_date'] ?? '', 'age' => $_POST['ipv2_age'] ?? ''],
            'ipv3' => ['date' => $_POST['ipv3_date'] ?? '', 'age' => $_POST['ipv3_age'] ?? ''],
            'mmr' => ['date' => $_POST['mmr_date'] ?? '', 'age' => $_POST['mmr_age'] ?? ''],
            'vitk' => $_POST['vitk'] ?? '',
            'nbs' => $_POST['nbs'] ?? '',
            'tt1' => $_POST['tt1'] ?? '',
            'tt2' => $_POST['tt2'] ?? '',
            'tt3' => $_POST['tt3'] ?? '',
            'tta' => $_POST['tta'] ?? ''
        ],
        'notes' => $_POST['notes'] ?? ''
    ];

    $encounter->encounter_notes = json_encode($prenatal_data);

    if ($encounter_id) {
        if ($encounter->update()) {
            header('Location: view.php?id=' . $encounter_id . '&msg=updated');
            exit;
        } else {
            $message = "Error updating immunization health service.";
            $alertType = "danger";
        }
    } else {
        if ($encounter->create()) {
            header('Location: view.php?id=' . $encounter->encounter_id . '&msg=created');
            exit;
        } else {
            $message = "Error creating immunization health service.";
            $alertType = "danger";
        }
    }
}

$prenatal_data = [];
if ($encounter_data && !empty($encounter_data['encounter_notes'])) {
    $prenatal_data = json_decode($encounter_data['encounter_notes'], true);
}

require_once '../includes/header.php';
?>

<style>
    .itr-form {
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 20px;
    }
    .form-section {
        background-color: #fff;
        border-left: 4px solid #0d6efd;
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 4px;
    }
    .form-section h6 {
        color: #0d6efd;
        font-weight: 600;
        margin-bottom: 15px;
        text-transform: uppercase;
        font-size: 0.9rem;
    }
    .field-group {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 15px;
        margin-bottom: 15px;
    }
    .field-group.full {
        grid-template-columns: 1fr;
    }
    .field-group.third {
        grid-template-columns: repeat(3, 1fr);
    }
    .field-group.fourth {
        grid-template-columns: repeat(4, 1fr);
    }
    .form-control:focus,
    .form-select:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
    }
    textarea.form-control {
        min-height: 80px;
        resize: vertical;
    }
    .immunization-table {
        width: 100%;
        border-collapse: collapse;
    }
    .immunization-table th,
    .immunization-table td {
        border: 1px solid #dee2e6;
        padding: 8px;
    }
    .immunization-table th {
        background: #f1f5f9;
        text-align: center;
        font-weight: 600;
    }
    .required::after {
        content: ' *';
        color: #dc3545;
    }
</style>

<?php if ($message): ?>
<div class="alert alert-<?php echo $alertType; ?> alert-dismissible fade show">
    <?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="mb-3">
    <?php if (!empty($patient_id)): ?>
    <a href="../patients/view.php?id=<?php echo $patient_id; ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Patient
    </a>
    <?php else: ?>
    <a href="index.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Encounters
    </a>
    <?php endif; ?>
</div>

<div class="itr-form">
    <div class="mb-4">
        <h4><i class="bi bi-file-medical-fill me-2"></i>Immunization / ITR Record</h4>
        <p class="text-muted mb-0">Record immunization and maternal-child health data for the selected patient.</p>
    </div>

    <form method="POST">
        <input type="hidden" name="patient_id" value="<?php echo htmlspecialchars($patient_id); ?>">
        <div class="form-section">
            <h6>Patient Information</h6>
            <div class="field-group half">
                <div>
                    <label class="form-label required">Patient Name</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars(trim(($patient_data['first_name'] ?? '') . ' ' . ($patient_data['last_name'] ?? ''))); ?>" disabled>
                </div>
                <div>
                    <label class="form-label">Birth Date</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($patient_data['birth_date'] ?? ''); ?>" disabled>
                </div>
            </div>
            <div class="field-group half">
                <div>
                    <label class="form-label">Age</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars(calculateAgeFromBirthDate($patient_data['birth_date'] ?? '')); ?>" disabled>
                </div>
                <div>
                    <label class="form-label">Sex</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($patient_data['sex'] ?? ''); ?>" disabled>
                </div>
            </div>
            <div class="field-group full">
                <div>
                    <label class="form-label">Address</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($patient_data['address'] ?? ''); ?>" disabled>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h6>Family Details</h6>
            <div class="field-group half">
                <div>
                    <label class="form-label">Mother's Name</label>
                    <input type="text" name="mother_name" class="form-control" value="<?php echo $prenatal_data['mother_name'] ?? ''; ?>">
                </div>
                <div>
                    <label class="form-label">Mother's Age</label>
                    <input type="text" name="mother_age" class="form-control" value="<?php echo $prenatal_data['mother_age'] ?? ''; ?>">
                </div>
            </div>
            <div class="field-group half">
                <div>
                    <label class="form-label">Mother's Occupation</label>
                    <input type="text" name="mother_occupation" class="form-control" value="<?php echo $prenatal_data['mother_occupation'] ?? ''; ?>">
                </div>
                <div>
                    <label class="form-label">Father's Name</label>
                    <input type="text" name="father_name" class="form-control" value="<?php echo $prenatal_data['father_name'] ?? ''; ?>">
                </div>
            </div>
            <div class="field-group half">
                <div>
                    <label class="form-label">Father's Age</label>
                    <input type="text" name="father_age" class="form-control" value="<?php echo $prenatal_data['father_age'] ?? ''; ?>">
                </div>
                <div>
                    <label class="form-label">Father's Occupation</label>
                    <input type="text" name="father_occupation" class="form-control" value="<?php echo $prenatal_data['father_occupation'] ?? ''; ?>">
                </div>
            </div>
        </div>

        <div class="form-section">
            <h6>Visit Details</h6>
            <div class="field-group half">
                <div>
                    <label class="form-label">Place of Pre-Natal</label>
                    <input type="text" name="pre_natal_place" class="form-control" value="<?php echo $prenatal_data['pre_natal_place'] ?? ''; ?>">
                </div>
                <div>
                    <label class="form-label">Place of Delivery</label>
                    <input type="text" name="delivery_place" class="form-control" value="<?php echo $prenatal_data['delivery_place'] ?? ''; ?>">
                </div>
            </div>
            <div class="field-group half">
                <div>
                    <label class="form-label">PHILHEALTH No.</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($patient_data['philhealth_no'] ?? ''); ?>" disabled>
                </div>
                <div>
                    <label class="form-label">NHTS No.</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($patient_data['nhts_id'] ?? ''); ?>" disabled>
                </div>
            </div>
            <div class="field-group half">
                <div>
                    <label class="form-label">CP No.</label>
                    <input type="text" name="cp_no" class="form-control" value="<?php echo $prenatal_data['cp_no'] ?? ''; ?>">
                </div>
                <div>
                    <label class="form-label">Family Planning Method</label>
                    <input type="text" name="family_planning_method" class="form-control" value="<?php echo $prenatal_data['family_planning_method'] ?? ''; ?>">
                </div>
            </div>
            <div class="field-group half">
                <div>
                    <label class="form-label">Birth Weight</label>
                    <input type="text" name="birth_weight" class="form-control" value="<?php echo $prenatal_data['birth_weight'] ?? ''; ?>">
                </div>
                <div>
                    <label class="form-label">Birth Length</label>
                    <input type="text" name="birth_length" class="form-control" value="<?php echo $prenatal_data['birth_length'] ?? ''; ?>">
                </div>
            </div>
        </div>

        <div class="form-section">
            <h6>Immunization Record</h6>
            <table class="immunization-table">
                <thead>
                    <tr>
                        <th>Vaccine</th>
                        <th>Date</th>
                        <th>Age</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $vaccines = [
                        ['key' => 'bcg', 'label' => 'BCG'],
                        ['key' => 'hepb', 'label' => 'Hepa B'],
                        ['key' => 'pentavalent1', 'label' => 'Pentavalent 1'],
                        ['key' => 'pentavalent2', 'label' => 'Pentavalent 2'],
                        ['key' => 'pentavalent3', 'label' => 'Pentavalent 3'],
                        ['key' => 'pcv1', 'label' => 'PCV 1'],
                        ['key' => 'pcv2', 'label' => 'PCV 2'],
                        ['key' => 'pcv3', 'label' => 'PCV 3'],
                        ['key' => 'opv1', 'label' => 'OPV 1'],
                        ['key' => 'opv2', 'label' => 'OPV 2'],
                        ['key' => 'opv3', 'label' => 'OPV 3'],
                        ['key' => 'ipv1', 'label' => 'IPV 1'],
                        ['key' => 'ipv2', 'label' => 'IPV 2'],
                        ['key' => 'ipv3', 'label' => 'IPV 3'],
                        ['key' => 'mmr', 'label' => 'MMR / MR']
                    ];
                    foreach ($vaccines as $vaccine):
                        $value = $prenatal_data['immunizations'][$vaccine['key']] ?? ['date' => '', 'age' => ''];
                    ?>
                    <tr>
                        <td><?php echo $vaccine['label']; ?></td>
                        <td><input type="date" name="<?php echo $vaccine['key']; ?>_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($value['date']); ?>"></td>
                        <td><input type="text" name="<?php echo $vaccine['key']; ?>_age" class="form-control form-control-sm" value="<?php echo htmlspecialchars($value['age']); ?>"></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td>Vitamin K</td>
                        <td colspan="2"><input type="text" name="vitk" class="form-control" value="<?php echo $prenatal_data['immunizations']['vitk'] ?? ''; ?>"></td>
                    </tr>
                    <tr>
                        <td>NBS</td>
                        <td colspan="2"><input type="text" name="nbs" class="form-control" value="<?php echo $prenatal_data['immunizations']['nbs'] ?? ''; ?>"></td>
                    </tr>
                    <tr>
                        <td>TT1</td>
                        <td colspan="2"><input type="text" name="tt1" class="form-control" value="<?php echo $prenatal_data['immunizations']['tt1'] ?? ''; ?>"></td>
                    </tr>
                    <tr>
                        <td>TT2</td>
                        <td colspan="2"><input type="text" name="tt2" class="form-control" value="<?php echo $prenatal_data['immunizations']['tt2'] ?? ''; ?>"></td>
                    </tr>
                    <tr>
                        <td>TT3</td>
                        <td colspan="2"><input type="text" name="tt3" class="form-control" value="<?php echo $prenatal_data['immunizations']['tt3'] ?? ''; ?>"></td>
                    </tr>
                    <tr>
                        <td>TTA</td>
                        <td colspan="2"><input type="text" name="tta" class="form-control" value="<?php echo $prenatal_data['immunizations']['tta'] ?? ''; ?>"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="form-section">
            <h6>Feeding</h6>
            <div class="field-group half">
                <div>
                    <label class="form-label">Feeding Type</label>
                    <select name="feeding_type" class="form-select">
                        <option value="">Select...</option>
                        <option value="BF" <?php echo ($prenatal_data['feeding_type'] ?? '') === 'BF' ? 'selected' : ''; ?>>Breastfed Only</option>
                        <option value="MF" <?php echo ($prenatal_data['feeding_type'] ?? '') === 'MF' ? 'selected' : ''; ?>>Mixed Feeding</option>
                        <option value="NBF" <?php echo ($prenatal_data['feeding_type'] ?? '') === 'NBF' ? 'selected' : ''; ?>>Bottle Feeding</option>
                        <option value="CF" <?php echo ($prenatal_data['feeding_type'] ?? '') === 'CF' ? 'selected' : ''; ?>>Complementary Feeding</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Additional Notes</label>
                    <textarea name="notes" class="form-control"><?php echo $prenatal_data['notes'] ?? ''; ?></textarea>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h6>Visit Information</h6>
            <div class="field-group half">
                <div>
                    <label class="form-label required">Date Submitted</label>
                    <input type="date" name="date_submitted" class="form-control" required value="<?php echo $encounter_data ? htmlspecialchars($encounter_data['date_submitted']) : date('Y-m-d'); ?>">
                </div>
                <div>
                    <label class="form-label">Overall Status</label>
                    <select name="overall_status" class="form-select">
                        <option value="Pending" <?php echo ($prenatal_data['overall_status'] ?? '') === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="In Progress" <?php echo ($prenatal_data['overall_status'] ?? '') === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="Completed" <?php echo ($prenatal_data['overall_status'] ?? '') === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="Cancelled" <?php echo ($prenatal_data['overall_status'] ?? '') === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center">
            <div></div>
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-x-circle me-1"></i>Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i><?php echo $encounter_id ? 'Update ITR Record' : 'Create ITR Record'; ?>
                </button>
            </div>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
