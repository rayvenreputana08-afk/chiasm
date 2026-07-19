<?php
/**
 * View Patient Details
 */
require_once '../classes/Patient.php';
require_once '../classes/HealthService.php';
require_once '../classes/EncounterDetail.php';
require_once '../classes/Reminder.php';

// Check if user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$canEditPatients = in_array($_SESSION['role'] ?? '', ['admin', 'nurse'], true);

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$patient = new Patient();
$patient->patient_id = $_GET['id'];
$patientData = $patient->readOne();

if (!$patientData) {
    header('Location: index.php');
    exit;
}

// Get patient health services
$encounter = new HealthService();
$encounters = $encounter->getByPatient($_GET['id']);
$timelineItems = $encounter->getTimelineByPatient($_GET['id']);

$reminder = new Reminder();
$patientReminders = $reminder->getByPatient($_GET['id']);

// Calculate age
function calculateAge($birthDate) {
    $today = new DateTime();
    $birth = new DateTime($birthDate);
    $age = $today->diff($birth);
    return $age->y;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Patient - CHIASM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f5f7fa; }
        .navbar { background: linear-gradient(135deg, #2c7a7b, #38a169); }
        .card { border-radius: 15px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .profile-header {
            background: linear-gradient(135deg, #2c7a7b, #38a169);
            color: white;
            border-radius: 15px;
            padding: 30px;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
        }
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
            <span class="text-white"><i class="bi bi-person me-2"></i>Patient Details</span>
        </div>
    </nav>
    
    <div class="container mt-4">
        <!-- Profile Header -->
        <div class="profile-header mb-4">
            <div class="row align-items-center">
                <div class="col-auto">
                    <div class="profile-avatar">
                        <i class="bi bi-person-fill"></i>
                    </div>
                </div>
                <div class="col">
                    <h2><?php echo htmlspecialchars($patientData['last_name'] . ', ' . $patientData['first_name'] . ' ' . $patientData['middle_name']); ?></h2>
                    <p class="mb-1">
                        <i class="bi bi-<?php echo $patientData['sex'] == 'Male' ? 'male' : 'female'; ?> me-1"></i>
                        <?php echo $patientData['sex']; ?> | 
                        <i class="bi bi-calendar me-1"></i>
                        <?php echo calculateAge($patientData['birth_date']); ?> years old
                    </p>
                    <p class="mb-0 opacity-75">
                        <i class="bi bi-geo-alt me-1"></i>
                        <?php echo htmlspecialchars($patientData['address']); ?>
                  </p>
                </div>
                <div class="col-auto">
                    <?php if ($canEditPatients): ?>
                    <a href="edit.php?id=<?php echo $patientData['patient_id']; ?>" class="btn btn-light">
                        <i class="bi bi-pencil me-1"></i>Edit
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Patient Info -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Patient Information</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless table-sm">
                            <tr>
                                <td class="text-muted">Patient ID:</td>
                                <td><strong><?php echo $patientData['patient_id']; ?></strong></td>
                            </tr>
                            <tr>
                                <td class="text-muted">PhilHealth No:</td>
                                <td><?php echo htmlspecialchars($patientData['philhealth_no'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">NHTS ID:</td>
                                <td><?php echo htmlspecialchars($patientData['nhts_id'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Household:</td>
                                <td>
                                    <?php if (!empty($patientData['household_id'])): ?>
                                        <a href="../households/view.php?id=<?php echo $patientData['household_id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($patientData['household_name'] ?: 'Household'); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Unlinked</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Program Tag:</td>
                                <td>
                                    <?php $tagList = []; if (!empty($patientData['has_philhealth']) || !empty($patientData['philhealth_no'])) { $tagList[] = '<span class="badge bg-success">PhilHealth</span>'; } if (!empty($patientData['is_4ps'])) { $tagList[] = '<span class="badge bg-primary">4Ps</span>'; } if (!empty($patientData['is_indigent']) || !empty($patientData['is_subsidized'])) { $tagList[] = '<span class="badge bg-warning text-dark">Indigent/Subsidized</span>'; } echo implode(' ', $tagList) ?: '<span class="text-muted">None</span>'; ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Birth Date:</td>
                                <td><?php echo date('F d, Y', strtotime($patientData['birth_date'])); ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Phone No.:</td>
                                <td><?php echo htmlspecialchars($patientData['phone_no'] ?? 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Civil Status:</td>
                                <td><?php echo $patientData['civil_status']; ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Education:</td>
                                <td><?php echo htmlspecialchars($patientData['educ_attainment'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Employment:</td>
                                <td><?php echo htmlspecialchars($patientData['employment_status'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">4Ps Beneficiary:</td>
                                <td>
                                    <?php if ($patientData['is_4ps']): ?>
                                        <span class="badge bg-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h6 class="mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h6>
                    </div>
                    <div class="card-body d-grid gap-2">
                        <a href="../encounter/create.php?patient_id=<?php echo $patientData['patient_id']; ?>" class="btn btn-outline-primary">
                            <i class="bi bi-clipboard-plus me-2"></i>New Health Service
                        </a>
                        <a href="../reminders/index.php?patient_id=<?php echo $patientData['patient_id']; ?>" class="btn btn-outline-warning">
                            <i class="bi bi-bell me-2"></i>Create Reminder
                        </a>
                        <?php if (!empty($patientData['household_id'])): ?>
                        <a href="../households/view.php?id=<?php echo $patientData['household_id']; ?>" class="btn btn-outline-success">
                            <i class="bi bi-house me-2"></i>View Household
                        </a>
                        <?php endif; ?>
                        <a href="../patients/index.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left-circle me-2"></i>Return to Patients
                        </a>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-bell me-2"></i>Upcoming Reminders</h6>
                        <span class="badge bg-warning text-dark"><?php echo count($patientReminders); ?></span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($patientReminders)): ?>
                            <p class="text-muted mb-0">No reminders scheduled.</p>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach (array_slice($patientReminders, 0, 4) as $reminderItem): ?>
                                    <li class="list-group-item px-0">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <div>
                                                <strong><?php echo htmlspecialchars($reminderItem['title']); ?></strong>
                                                <div class="small text-muted"><?php echo htmlspecialchars($reminderItem['reminder_type']); ?></div>
                                            </div>
                                            <span class="badge bg-<?php echo $reminderItem['status'] === 'sent' ? 'success' : ($reminderItem['status'] === 'queued' ? 'warning' : 'primary'); ?>">
                                                <?php echo htmlspecialchars(ucfirst($reminderItem['status'])); ?>
                                            </span>
                                        </div>
                                        <div class="small text-muted mt-1">Due: <?php echo date('M d, Y', strtotime($reminderItem['scheduled_for'])); ?></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <!-- Medical History Timeline -->
                <div class="card mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Medical History Timeline</h6>
                        <span class="badge bg-primary"><?php echo count($timelineItems); ?></span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($timelineItems)): ?>
                        <p class="text-muted text-center mb-0">No medical history recorded yet.</p>
                        <?php else: ?>
                        <div class="position-relative">
                            <?php foreach ($timelineItems as $item): ?>
                            <?php
                                $statusClass = $item['overall_status'] == 'Completed' ? 'success' : ($item['overall_status'] == 'Pending' ? 'warning' : 'info');
                                $isFollowUp = stripos($item['nature_of_visit'] ?? '', 'follow') !== false || stripos($item['encounter_notes'] ?? '', 'follow') !== false;
                            ?>
                            <div class="d-flex mb-4">
                                <div class="flex-shrink-0 me-3">
                                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                        <i class="bi bi-clipboard2-pulse"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 border-start ps-3">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($item['nature_of_visit'] ?: 'Consultation'); ?></h6>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y', strtotime($item['date_submitted'])); ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <?php if ($isFollowUp): ?>
                                            <span class="badge bg-warning text-dark me-1">Follow-up</span>
                                            <?php endif; ?>
                                            <span class="badge bg-<?php echo $statusClass; ?>"><?php echo htmlspecialchars($item['overall_status']); ?></span>
                                        </div>
                                    </div>
                                    <?php if (!empty($item['encounter_notes'])): ?>
                                    <p class="mt-2 mb-2 text-muted">
                                        <?php echo nl2br(htmlspecialchars($item['encounter_notes'])); ?>
                                    </p>
                                    <?php endif; ?>
                                    <?php if (!empty($item['treatments'])): ?>
                                    <div class="small">
                                        <strong>Treatment:</strong> <?php echo htmlspecialchars($item['treatments']); ?>
                                    </div>
                                    <?php endif; ?>
                                    <a href="../encounter/view.php?id=<?php echo $item['encounter_id']; ?>" class="btn btn-sm btn-outline-info mt-2">
                                        <i class="bi bi-eye me-1"></i>View Record
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Health Services -->
                <div class="card mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-clipboard2-pulse me-2"></i>Health Services</h6>
                        <span class="badge bg-primary"><?php echo count($encounters); ?></span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($encounters)): ?>
                        <p class="text-muted text-center mb-0">No health services yet</p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Purpose of Visit</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($encounters as $enc): ?>
                                    <tr>
                                        <td><?php echo $enc['date_submitted']; ?></td>
                                        <td><?php echo htmlspecialchars($enc['nature_of_visit']); ?></td>
                                        <td>
                                            <?php 
                                            $status_class = $enc['overall_status'] == 'Completed' ? 'success' : 
                                                           ($enc['overall_status'] == 'Pending' ? 'warning' : 'info');
                                            ?>
                                            <span class="badge bg-<?php echo $status_class; ?>"><?php echo $enc['overall_status']; ?></span>
                                        </td>
                                        <td>
                                            <a href="../encounter/view.php?id=<?php echo $enc['encounter_id']; ?>" class="btn btn-sm btn-outline-info">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>