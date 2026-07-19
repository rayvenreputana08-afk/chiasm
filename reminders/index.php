<?php
/**
 * Reminder Management
 */
require_once '../classes/Reminder.php';
require_once '../classes/Patient.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$reminder = new Reminder();
$patient = new Patient();

$patientFilter = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : null;
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reminder->patient_id = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : null;
    $reminder->reminder_type = trim($_POST['reminder_type'] ?? 'Immunization');
    $reminder->title = trim($_POST['title'] ?? 'Reminder');
    $reminder->message = trim($_POST['message'] ?? 'Please attend your scheduled visit.');
    $reminder->scheduled_for = trim($_POST['scheduled_for'] ?? date('Y-m-d'));
    $reminder->notification_method = trim($_POST['notification_method'] ?? 'in_app');
    $reminder->status = 'pending';

    if (empty($reminder->title)) {
        $errorMessage = 'Please enter a reminder title.';
    } elseif (empty($reminder->scheduled_for)) {
        $errorMessage = 'Please select a reminder date.';
    } elseif ($reminder->create()) {
        $successMessage = 'Reminder created successfully.';
        $reminder->reminder_id = null;
    } else {
        $errorMessage = 'Unable to create reminder.';
    }
}

if (isset($_GET['mark_sent']) && !empty($_GET['mark_sent'])) {
    $reminder->reminder_id = (int)$_GET['mark_sent'];
    if ($reminder->sendNotification()) {
        $successMessage = 'Reminder notification processed.';
    } else {
        $errorMessage = 'Unable to process reminder notification.';
    }
}

if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $reminder->reminder_id = (int)$_GET['delete'];
    if ($reminder->delete()) {
        $successMessage = 'Reminder removed.';
    } else {
        $errorMessage = 'Unable to remove reminder.';
    }
}

$dueReminders = $reminder->getPendingDue();
foreach ($dueReminders as $dueReminder) {
    $reminder->reminder_id = (int)$dueReminder['reminder_id'];
    $reminder->patient_id = (int)$dueReminder['patient_id'];
    $reminder->notification_method = $dueReminder['notification_method'];
    $reminder->sendNotification();
}

$reminders = $patientFilter ? $reminder->getByPatient($patientFilter) : $reminder->readAll();
$patients = []; 
$patientQuery = $patient->readAll();
if (!empty($patientQuery)) {
    foreach ($patientQuery as $item) {
        $patients[$item['patient_id']] = $item['first_name'] . ' ' . $item['last_name'];
    }
}

$page_title = 'Reminders';
$active_page = 'reminders';
include '../includes/header.php';
?>
<div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><i class="bi bi-bell me-2"></i>Reminder Center</h2>
                <p class="text-muted mb-0">Schedule vaccine or follow-up reminders and keep patients informed.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="../settings/sms.php" class="btn btn-outline-primary"><i class="bi bi-phone me-2"></i>SMS Settings</a>
                <a href="../patients/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Back to Patients</a>
            </div>
        </div>

        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
        <?php endif; ?>
        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>

        <div class="alert alert-info">
            SMS reminders use Twilio. Set <strong>TWILIO_ACCOUNT_SID</strong>, <strong>TWILIO_AUTH_TOKEN</strong>, and <strong>TWILIO_FROM_NUMBER</strong> in your server environment to send real messages.
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Create Reminder</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Patient</label>
                                <select name="patient_id" class="form-select">
                                    <option value="">General reminder</option>
                                    <?php foreach ($patients as $id => $name): ?>
                                        <option value="<?php echo $id; ?>" <?php echo ($patientFilter == $id ? 'selected' : ''); ?>><?php echo htmlspecialchars($name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Reminder Type</label>
                                <select name="reminder_type" class="form-select">
                                    <option value="Immunization">Immunization</option>
                                    <option value="Follow-up">Follow-up</option>
                                    <option value="Appointment">Appointment</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Title</label>
                                <input type="text" name="title" class="form-control" placeholder="Upcoming immunization" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Message</label>
                                <textarea name="message" class="form-control" rows="3" placeholder="Reminder to attend the next immunization schedule."></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Scheduled Date</label>
                                <input type="date" name="scheduled_for" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notification Method</label>
                                <select name="notification_method" class="form-select">
                                    <option value="in_app">In-system notification</option>
                                    <option value="sms">SMS</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-bell me-2"></i>Save Reminder</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-list-check me-2"></i>Reminder List</h5>
                        <span class="badge bg-primary"><?php echo count($reminders); ?></span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($reminders)): ?>
                            <div class="text-center text-muted py-4">No reminders have been created yet.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Patient</th>
                                            <th>Type</th>
                                            <th>Title</th>
                                            <th>Scheduled</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reminders as $row): ?>
                                            <tr>
                                                <td>
                                                    <?php if (!empty($row['patient_id'])): ?>
                                                        <a href="../patients/view.php?id=<?php echo $row['patient_id']; ?>" class="text-decoration-none">
                                                            <?php echo htmlspecialchars(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')); ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">General</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($row['reminder_type'] ?? 'Immunization'); ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($row['title'] ?? 'Reminder'); ?></strong>
                                                    <div class="small text-muted"><?php echo htmlspecialchars($row['message'] ?? ''); ?></div>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($row['scheduled_for'])); ?></td>
                                                <td>
                                                    <?php
                                                    $badge = 'secondary';
                                                    if ($row['status'] === 'sent') { $badge = 'success'; }
                                                    elseif ($row['status'] === 'queued') { $badge = 'warning'; }
                                                    elseif ($row['status'] === 'pending') { $badge = 'primary'; }
                                                    ?>
                                                    <span class="badge bg-<?php echo $badge; ?>"><?php echo htmlspecialchars(ucfirst($row['status'] ?? 'pending')); ?></span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="index.php?mark_sent=<?php echo $row['reminder_id']; ?>" class="btn btn-outline-success"><i class="bi bi-send"></i></a>
                                                        <a href="index.php?delete=<?php echo $row['reminder_id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Delete this reminder?');"><i class="bi bi-trash"></i></a>
                                                    </div>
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
<?php include '../includes/footer.php'; ?>
