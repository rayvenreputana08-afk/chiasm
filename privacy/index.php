<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

require_once '../classes/PrivacyConsent.php';
require_once '../classes/DataAccessRequest.php';
require_once '../classes/Patient.php';
require_once '../config/audit.php';

if (($role = $_SESSION['role'] ?? 'admin') !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$consent = new PrivacyConsent();
$request = new DataAccessRequest();
$patient = new Patient();
$patients = $patient->readAll();

$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['consent_form'])) {
        $consent->patient_id = !empty($_POST['patient_id']) ? (int)$_POST['patient_id'] : null;
        $consent->consent_scope = trim($_POST['consent_scope'] ?? 'General');
        $consent->consent_given = !empty($_POST['consent_given']);
        $consent->consent_note = trim($_POST['consent_note'] ?? '');
        $consent->collected_by = $_SESSION['username'] ?? 'system';

        if ($consent->create()) {
            $successMessage = 'Consent record saved.';
        } else {
            $errorMessage = 'Unable to save consent record.';
        }
    }

    if (isset($_POST['request_form'])) {
        $request->patient_id = !empty($_POST['patient_id']) ? (int)$_POST['patient_id'] : null;
        $request->requester_name = trim($_POST['requester_name'] ?? '');
        $request->request_type = trim($_POST['request_type'] ?? 'Access');
        $request->request_details = trim($_POST['request_details'] ?? '');
        $request->status = 'pending';
        $request->response_note = '';

        if ($request->create()) {
            $successMessage = 'Data access request logged.';
        } else {
            $errorMessage = 'Unable to log data access request.';
        }
    }
}

logActivity($_SESSION['username'] ?? 'system', 'access', 'privacy_consent_log', null, 'Viewed privacy and compliance page', $_SERVER['REMOTE_ADDR'] ?? 'unknown');

$consentLogs = $consent->readAll();
$requests = $request->readAll();

$page_title = 'Privacy & Security';
$active_page = 'privacy';
include '../includes/header.php';
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-shield-lock me-2"></i>Privacy & Security</h2>
            <p class="text-muted mb-0">Track consent, manage access requests, and maintain privacy compliance.</p>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
    <?php endif; ?>
    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-check2-circle me-2"></i>Consent Logging</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="consent_form" value="1">
                        <div class="mb-3">
                            <label class="form-label">Patient</label>
                            <select name="patient_id" class="form-select">
                                <option value="">General / No patient</option>
                                <?php foreach ($patients as $patientRow): ?>
                                    <option value="<?php echo $patientRow['patient_id']; ?>"><?php echo htmlspecialchars($patientRow['first_name'] . ' ' . $patientRow['last_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Consent Scope</label>
                            <input type="text" name="consent_scope" class="form-control" value="General Health Data Processing" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Consent Given</label>
                            <select name="consent_given" class="form-select">
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="consent_note" class="form-control" rows="3"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Save Consent</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-envelope-open me-2"></i>Data Access Requests</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="request_form" value="1">
                        <div class="mb-3">
                            <label class="form-label">Patient</label>
                            <select name="patient_id" class="form-select">
                                <option value="">General / No patient</option>
                                <?php foreach ($patients as $patientRow): ?>
                                    <option value="<?php echo $patientRow['patient_id']; ?>"><?php echo htmlspecialchars($patientRow['first_name'] . ' ' . $patientRow['last_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Requester Name</label>
                            <input type="text" name="requester_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Request Type</label>
                            <select name="request_type" class="form-select">
                                <option value="Access">Access</option>
                                <option value="Correction">Correction</option>
                                <option value="Deletion">Deletion</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Request Details</label>
                            <textarea name="request_details" class="form-control" rows="3" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-primary w-100">Log Request</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-table me-2"></i>Recent Consents</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($consentLogs)): ?>
                        <p class="text-muted mb-0">No consent logs yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr><th>Patient</th><th>Scope</th><th>Status</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($consentLogs as $entry): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(($entry['first_name'] ?? '') . ' ' . ($entry['last_name'] ?? '')); ?></td>
                                            <td><?php echo htmlspecialchars($entry['consent_scope']); ?></td>
                                            <td><span class="badge bg-<?php echo !empty($entry['consent_given']) ? 'success' : 'secondary'; ?>"><?php echo !empty($entry['consent_given']) ? 'Granted' : 'Denied'; ?></span></td>
                                            <td><?php echo date('M d, Y', strtotime($entry['consented_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-list-check me-2"></i>Access Requests</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($requests)): ?>
                        <p class="text-muted mb-0">No requests logged yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr><th>Requester</th><th>Type</th><th>Status</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($requests as $entry): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($entry['requester_name']); ?></td>
                                            <td><?php echo htmlspecialchars($entry['request_type']); ?></td>
                                            <td><span class="badge bg-warning text-dark"><?php echo htmlspecialchars($entry['status']); ?></span></td>
                                            <td><?php echo date('M d, Y', strtotime($entry['requested_at'])); ?></td>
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
