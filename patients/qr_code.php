<?php
require_once '../classes/Patient.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
if ($patientId <= 0) {
    header('Location: create.php');
    exit;
}

$patient = new Patient();
$patient->patient_id = $patientId;
$patientData = $patient->readOne();

if (!$patientData) {
    header('Location: create.php');
    exit;
}

$page_title = 'Patient QR Code';
$active_page = 'patients';
$base_path = '../';

require_once '../includes/header.php';

$qrValue = 'CHIASM|patient|' . $patientData['patient_id'];
$qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($qrValue);
?>
<div class="container py-4">
    <div class="card shadow-sm border-0">
        <div class="card-body text-center p-4">
            <div class="mb-3">
                <i class="bi bi-person-badge-fill text-success" style="font-size: 3rem;"></i>
            </div>
            <h3 class="mb-2">Registration Complete</h3>
            <p class="text-muted mb-4">Your personal QR code is ready. Keep it safe for clinic visits and identification.</p>

            <div class="d-flex justify-content-center mb-4">
                <img src="<?php echo htmlspecialchars($qrImageUrl); ?>" alt="Patient QR code" class="img-fluid rounded border p-2 bg-white" style="max-width: 240px;">
            </div>

            <div class="alert alert-light border text-start mx-auto" style="max-width: 480px;">
                <div class="fw-semibold mb-2">Patient Details</div>
                <div><strong>Name:</strong> <?php echo htmlspecialchars(trim(($patientData['first_name'] ?? '') . ' ' . ($patientData['last_name'] ?? ''))); ?></div>
                <div><strong>Patient ID:</strong> <?php echo htmlspecialchars($patientData['patient_id']); ?></div>
                <div><strong>Birthday:</strong> <?php echo htmlspecialchars($patientData['birth_date'] ?? ''); ?></div>
            </div>

            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <a href="create.php" class="btn btn-outline-secondary">Register Another Patient</a>
                <a href="../logout.php" class="btn btn-success" onclick="return confirm('Are you sure you want to finish and sign out?');">Finish</a>
            </div>
        </div>
    </div>
</div>
