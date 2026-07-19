<?php
/**
 * Prenatal Health Service Form
 * Barangay Health Station - Prenatal Assessment
 */
require_once '../classes/HealthService.php';
require_once '../classes/Patient.php';
require_once '../classes/Vitals.php';

// Check if user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

// Only admins can access prenatal form editing
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$page_title = 'Prenatal Health Service Form';
$active_page = 'encounters';
$base_path = '../';

$message = '';
$alertType = '';

// Get patient ID from GET parameter
$patient_id = isset($_GET['patient_id']) ? $_GET['patient_id'] : '';
$encounter_id = isset($_GET['encounter_id']) ? $_GET['encounter_id'] : '';

// Get patient details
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

// Get encounter if editing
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
    $encounter->nature_of_visit = 'Prenatal Care';
    $encounter->date_submitted = $_POST['date_of_visit'];
    $encounter->overall_status = $_POST['overall_status'] ?? 'Completed';
    
    // Store prenatal-specific data as JSON in notes
    $prenatal_data = [
        'age' => calculateAgeFromBirthDate($patient_data['birth_date'] ?? ''),
        'philhealth_no' => $patient_data['philhealth_no'] ?? '',
        'ob_history' => $_POST['ob_history'] ?? '',
        'menstrual_history' => $_POST['menstrual_history'] ?? '',
        'past_medical_history' => $_POST['past_medical_history'] ?? '',
        'height' => $_POST['height'] ?? '',
        'weight' => $_POST['weight'] ?? '',
        'blood_pressure' => $_POST['blood_pressure'] ?? '',
        'menarche_age' => $_POST['menarche_age'] ?? '',
        'menarche_duration' => $_POST['menarche_duration'] ?? '',
        'partner_name' => $_POST['partner_name'] ?? '',
        'civil_status' => $patient_data['civil_status'] ?? '',
        'contact_no' => $patient_data['phone_no'] ?? '',
        'purrok' => $patient_data['purrok'] ?? '',
        'cycles' => $_POST['cycles'] ?? '',
        'family_no' => $patient_data['family_no'] ?? '',
        'doctors_orders' => $_POST['doctors_orders'] ?? '',
        'lab_requests' => $_POST['lab_requests'] ?? '',
        'nurses_notes' => $_POST['nurses_notes'] ?? '',
        'aog' => $_POST['aog'] ?? '',
        'examination_findings' => $_POST['examination_findings'] ?? ''
    ];
    
    $encounter->encounter_notes = json_encode($prenatal_data);
    
    if ($encounter_id) {
            if ($encounter->update()) {
            header('Location: view.php?id=' . $encounter_id . '&msg=updated');
            exit;
        } else {
            $message = "Error updating prenatal health service.";
            $alertType = "danger";
        }
    } else {
        if ($encounter->create()) {
            header('Location: view.php?id=' . $encounter->encounter_id . '&msg=created');
            exit;
        } else {
            $message = "Error creating prenatal health service.";
            $alertType = "danger";
        }
    }
}

// Pre-fill data if editing
$prenatal_data = [];
if ($encounter_data && !empty($encounter_data['encounter_notes'])) {
    $prenatal_data = json_decode($encounter_data['encounter_notes'], true);
}

require_once '../includes/header.php';
?>

<style>
    .prenatal-form {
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
    
    .divider {
        border-top: 2px solid #dee2e6;
        margin: 25px 0;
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
    
    .field-group.half {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .field-group.third {
        grid-template-columns: repeat(3, 1fr);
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
        <i class="bi bi-arrow-left me-1"></i>Back to Health Services
    </a>
    <?php endif; ?>
</div>

<div class="prenatal-form">
    <div class="mb-4">
        <h4><i class="bi bi-hospital me-2"></i>Barangay Health Station - Prenatal Assessment</h4>
        <p class="text-muted mb-0">Comprehensive Prenatal Care Form</p>
    </div>
    
    <form method="POST" id="prenatalForm">
        <input type="hidden" name="patient_id" value="<?php echo htmlspecialchars($patient_id); ?>">
        
        <!-- PATIENT INFORMATION SECTION -->
        <div class="form-section">
            <h6><i class="bi bi-person-badge me-2"></i>Patient Information</h6>
            
            <div class="field-group half">
                <div>
                    <label class="form-label required">Patient Name</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars(trim(($patient_data['first_name'] ?? '') . ' ' . ($patient_data['last_name'] ?? ''))); ?>" disabled>
                </div>
                <div>
                    <label class="form-label required">Age</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars(calculateAgeFromBirthDate($patient_data['birth_date'] ?? '')); ?>" disabled>
                </div>
            </div>
            
            <div class="field-group half">
                <div>
                    <label class="form-label">PhilHealth No.</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($patient_data['philhealth_no'] ?? ''); ?>" disabled>
                </div>
                <div>
                    <label class="form-label">Family No.</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($patient_data['family_no'] ?? $prenatal_data['family_no'] ?? ''); ?>" disabled>
                </div>
            </div>
            
            <div class="field-group half">
                <div>
                    <label class="form-label">Contact No.</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($patient_data['phone_no'] ?? ''); ?>" disabled>
                </div>
                <div>
                    <label class="form-label">Civil Status</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($patient_data['civil_status'] ?? $prenatal_data['civil_status'] ?? ''); ?>" disabled>
                </div>
            </div>
            
            <div class="field-group half">
                <div>
                    <label class="form-label">Partner's Name</label>
                    <input type="text" name="partner_name" class="form-control" value="<?php echo $prenatal_data['partner_name'] ?? ''; ?>">
                </div>
                <div>
                    <label class="form-label">Purok</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($patient_data['purrok'] ?? $prenatal_data['purrok'] ?? ''); ?>" disabled>
                </div>
            </div>
        </div>
        
        <!-- OB/MEDICAL HISTORY SECTION -->
        <div class="form-section">
            <h6><i class="bi bi-clipboard-list me-2"></i>Obstetric & Medical History</h6>
            
            <div class="field-group full">
                <div>
                    <label class="form-label">OB History (Gravida/Para)</label>
                    <input type="text" name="ob_history" class="form-control" placeholder="e.g., G2P1" value="<?php echo $prenatal_data['ob_history'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="field-group full">
                <div>
                    <label class="form-label">Menstrual History</label>
                    <textarea name="menstrual_history" class="form-control" placeholder="Last menstrual period, regularity, duration..."><?php echo $prenatal_data['menstrual_history'] ?? ''; ?></textarea>
                </div>
            </div>
            
            <div class="field-group third">
                <div>
                    <label class="form-label">Menarche Age</label>
                    <input type="number" name="menarche_age" class="form-control" value="<?php echo $prenatal_data['menarche_age'] ?? ''; ?>" placeholder="years">
                </div>
                <div>
                    <label class="form-label">Cycle Duration</label>
                    <input type="text" name="menarche_duration" class="form-control" value="<?php echo $prenatal_data['menarche_duration'] ?? ''; ?>" placeholder="days">
                </div>
                <div>
                    <label class="form-label">Cycles/Dysmenorrhea</label>
                    <input type="text" name="cycles" class="form-control" value="<?php echo $prenatal_data['cycles'] ?? ''; ?>" placeholder="Describe if present">
                </div>
            </div>
            
            <div class="field-group full">
                <div>
                    <label class="form-label">Past Medical History</label>
                    <textarea name="past_medical_history" class="form-control" placeholder="Previous illnesses, surgeries, allergies..."><?php echo $prenatal_data['past_medical_history'] ?? ''; ?></textarea>
                </div>
            </div>
        </div>
        
        <!-- PHYSICAL EXAMINATION SECTION -->
        <div class="form-section">
            <h6><i class="bi bi-heart-pulse me-2"></i>Physical Examination</h6>
            
            <div class="field-group third">
                <div>
                    <label class="form-label required">Height (cm)</label>
                    <input type="number" name="height" class="form-control" step="0.1" value="<?php echo $prenatal_data['height'] ?? ''; ?>" required>
                </div>
                <div>
                    <label class="form-label required">Weight (kg)</label>
                    <input type="number" name="weight" class="form-control" step="0.1" value="<?php echo $prenatal_data['weight'] ?? ''; ?>" required>
                </div>
                <div>
                    <label class="form-label">Blood Pressure</label>
                    <input type="text" name="blood_pressure" class="form-control" placeholder="mmHg (e.g., 120/80)" value="<?php echo $prenatal_data['blood_pressure'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="field-group full">
                <div>
                    <label class="form-label">Age of Gestation (AOG) / Weeks</label>
                    <input type="text" name="aog" class="form-control" placeholder="e.g., 28 weeks" value="<?php echo $prenatal_data['aog'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="field-group full">
                <div>
                    <label class="form-label">Examination Findings</label>
                    <textarea name="examination_findings" class="form-control" placeholder="Physical examination findings, abnormalities noted..."><?php echo $prenatal_data['examination_findings'] ?? ''; ?></textarea>
                </div>
            </div>
        </div>
        
        <!-- CLINICAL MANAGEMENT SECTION -->
        <div class="form-section">
            <h6><i class="bi bi-prescription2 me-2"></i>Clinical Management</h6>
            
            <div class="field-group full">
                <div>
                    <label class="form-label">Doctor's Orders</label>
                    <textarea name="doctors_orders" class="form-control" placeholder="e.g., FESO4 + Folic Acid, Laboratory requests, Advised to deliver at..."><?php echo $prenatal_data['doctors_orders'] ?? ''; ?></textarea>
                </div>
            </div>
            
            <div class="field-group full">
                <div>
                    <label class="form-label">Laboratory Requests</label>
                    <textarea name="lab_requests" class="form-control" placeholder="e.g., CBC, UA, HBS Ag, HIV Test, ABO/RH, Blood Type..."><?php echo $prenatal_data['lab_requests'] ?? ''; ?></textarea>
                </div>
            </div>
            
            <div class="field-group full">
                <div>
                    <label class="form-label">Nurses' Notes</label>
                    <textarea name="nurses_notes" class="form-control" placeholder="Documentation of nursing care, instructions given, follow-up plans..."><?php echo $prenatal_data['nurses_notes'] ?? ''; ?></textarea>
                </div>
            </div>
        </div>
        
        <!-- VISIT INFORMATION SECTION -->
        <div class="form-section">
            <h6><i class="bi bi-calendar-event me-2"></i>Visit Information</h6>
            
            <div class="field-group half">
                <div>
                    <label class="form-label required">Date of Visit</label>
                    <input type="date" name="date_of_visit" class="form-control" 
                           value="<?php echo $encounter_data ? $encounter_data['date_submitted'] : date('Y-m-d'); ?>" required>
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
        
        <div class="divider"></div>
        
        <!-- ACTION BUTTONS -->
        <div class="d-flex justify-content-between align-items-center">
            <div></div>
            <div class="d-flex gap-2">
                <a href="<?php echo $patient_id ? '../patients/view.php?id=' . $patient_id : 'index.php'; ?>" class="btn btn-secondary">
                    <i class="bi bi-x-circle me-1"></i>Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i><?php echo $encounter_id ? 'Update Prenatal Encounter' : 'Create Prenatal Encounter'; ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Form validation
    document.getElementById('prenatalForm').addEventListener('submit', function(e) {
        const requiredFields = {
            'age': 'Age',
            'height': 'Height',
            'weight': 'Weight',
            'date_of_visit': 'Date of Visit'
        };
        
        let isValid = true;
        for (const [fieldName, fieldLabel] of Object.entries(requiredFields)) {
            const field = document.querySelector(`[name="${fieldName}"]`);
            if (!field.value.trim()) {
                alert(`Please fill in: ${fieldLabel}`);
                field.focus();
                isValid = false;
                break;
            }
        }
        
        if (!isValid) {
            e.preventDefault();
        }
    });
    
    // Auto-calculate BMI
    const heightInput = document.querySelector('[name="height"]');
    const weightInput = document.querySelector('[name="weight"]');
    
    function calculateBMI() {
        const height = parseFloat(heightInput.value) / 100;
        const weight = parseFloat(weightInput.value);
        
        if (height && weight && height > 0) {
            const bmi = (weight / (height * height)).toFixed(1);
            console.log(`BMI: ${bmi}`);
        }
    }
    
    if (heightInput) heightInput.addEventListener('change', calculateBMI);
    if (weightInput) weightInput.addEventListener('change', calculateBMI);
</script>
</body>
</html>
