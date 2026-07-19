<?php
/**
 * Patients List Page
 */
require_once '../classes/Patient.php';

// Check if user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$page_title = 'Patients Management';
$active_page = 'patients';
$base_path = '../';
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$canEditPatients = in_array($_SESSION['role'] ?? '', ['admin', 'nurse'], true);
$canAddPatients = in_array($_SESSION['role'] ?? '', ['admin', 'nurse'], true);

$patient = new Patient();
$patients = $patient->readAll();

// Handle search
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $searchTerm = trim($_GET['search']);
    $parsedPatientId = null;

    if (preg_match('/(?:^|\|)CHIASM\|patient\|(\d+)(?:\||$)/i', $searchTerm, $matches)) {
        $parsedPatientId = (int)$matches[1];
    } elseif (preg_match('/^\s*(?:patient[:#-]?)?(\d+)\s*$/i', $searchTerm, $matches)) {
        $parsedPatientId = (int)$matches[1];
    }

    if ($parsedPatientId) {
        header('Location: view.php?id=' . $parsedPatientId);
        exit;
    }

    $patients = $patient->search($searchTerm);
}

require_once '../includes/header.php';
?>

        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Patient List</h5>
                <div class="d-flex flex-wrap gap-2">
                    <form id="patientSearchForm" method="GET" class="d-flex flex-wrap gap-2">
                        <input id="patientSearchInput" type="text" name="search" class="form-control form-control-sm" 
                               placeholder="Search patients..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-search"></i>
                        </button>
                        <button type="button" id="scanPatientBtn" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-upc-scan me-1"></i>Scan ID
                        </button>
                    </form>
                    <?php if ($canAddPatients): ?>
                    <a href="create.php" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Add Patient
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="patientsTable" class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>PhilHealth No.</th>
                                <th>Name</th>
                                <th>Phone No.</th>
                                <th>Household</th>
                                <th>Program Tag</th>
                                <th>Sex</th>
                                <th>Birth Date</th>
                                <th>Civil Status</th>
                                <th>4Ps</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $p): ?>
                            <tr>
                                <td><?php echo $p['patient_id']; ?></td>
                                <td><?php echo htmlspecialchars($p['philhealth_no']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($p['last_name'] . ', ' . $p['first_name']); ?></strong>
                                    <?php if ($p['middle_name']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($p['middle_name']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $p['phone_no'] !== '' ? htmlspecialchars($p['phone_no']) : 'N/A'; ?></td>
                                <td>
                                    <?php if (!empty($p['household_name'])): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis"><?php echo htmlspecialchars($p['household_name']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Unlinked</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php $tags = []; if (!empty($p['has_philhealth']) || !empty($p['philhealth_no'])) { $tags[] = '<span class="badge bg-success-subtle text-success-emphasis">PhilHealth</span>'; } if (!empty($p['is_4ps'])) { $tags[] = '<span class="badge bg-primary-subtle text-primary-emphasis">4Ps</span>'; } if (!empty($p['is_indigent']) || !empty($p['is_subsidized'])) { $tags[] = '<span class="badge bg-warning-subtle text-warning-emphasis">Indigent</span>'; } echo implode(' ', $tags) ?: '<span class="text-muted">None</span>'; ?>
                                </td>
                                <td><?php echo $p['sex']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($p['birth_date'])); ?></td>
                                <td><?php echo $p['civil_status']; ?></td>
                                <td>
                                    <?php if ($p['is_4ps']): ?>
                                        <span class="badge bg-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No</span>
                                    <?php endif; ?>
                                </td>
                                <td class="table-actions">
                                    <a href="view.php?id=<?php echo $p['patient_id']; ?>" class="btn btn-info btn-sm">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($canEditPatients): ?>
                                    <a href="edit.php?id=<?php echo $p['patient_id']; ?>" class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php endif; ?>
                                    <?php if ($canEditPatients): ?>
                                    <a href="delete.php?id=<?php echo $p['patient_id']; ?>" class="btn btn-danger btn-sm"
                                       onclick="return confirm('Are you sure you want to delete this patient?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div id="noPatientsSearchResults" class="text-center py-5 text-muted d-none">
                    <i class="bi bi-people" style="font-size: 48px;"></i>
                    <p class="mt-2">No patients match your search.</p>
                </div>
                
                <?php if (empty($patients)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-people" style="font-size: 48px;"></i>
                    <p class="mt-2">No patients found</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

<div class="modal fade" id="scannerModal" tabindex="-1" aria-labelledby="scannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="scannerModalLabel"><i class="bi bi-upc-scan me-2"></i>Scan QR / Barcode</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <video id="scannerVideo" autoplay playsinline muted class="w-100 rounded"></video>
                <div id="scannerStatus" class="small text-muted mt-2">Allow camera access to scan a patient ID.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var searchInput = document.getElementById('patientSearchInput');
        var searchForm = document.getElementById('patientSearchForm');
        var patientsTable = document.getElementById('patientsTable');
        var noResults = document.getElementById('noPatientsSearchResults');
        var scanButton = document.getElementById('scanPatientBtn');
        var scannerModal = document.getElementById('scannerModal');
        var scannerVideo = document.getElementById('scannerVideo');
        var scannerStatus = document.getElementById('scannerStatus');
        var stream = null;
        var scannerTimer = null;

        function filterPatients() {
            var query = searchInput.value.trim().toLowerCase();
            var rows = patientsTable ? patientsTable.querySelectorAll('tbody tr') : [];
            var visibleCount = 0;

            rows.forEach(function(row) {
                var text = row.textContent.toLowerCase();
                var matches = query === '' || text.indexOf(query) !== -1;
                row.style.display = matches ? '' : 'none';
                if (matches) {
                    visibleCount++;
                }
            });

            if (noResults) {
                noResults.classList.toggle('d-none', visibleCount > 0);
            }
        }

        async function startScanner() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                scannerStatus.textContent = 'Camera access is not supported in this browser. Please enter the patient ID manually.';
                return;
            }

            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                scannerVideo.srcObject = stream;
                scannerVideo.play();
                scannerStatus.textContent = 'Point the camera at a QR or barcode to look up a patient.';
                scannerTimer = setInterval(scanFrame, 500);
            } catch (error) {
                scannerStatus.textContent = 'Camera permission was denied. Please allow access or type the patient ID manually.';
            }
        }

        function stopScanner() {
            if (scannerTimer) {
                clearInterval(scannerTimer);
                scannerTimer = null;
            }
            if (stream) {
                stream.getTracks().forEach(function(track) { track.stop(); });
                stream = null;
            }
        }

        function scanFrame() {
            if (!scannerVideo || !window.jsQR || scannerVideo.videoWidth === 0) {
                return;
            }

            var canvas = document.createElement('canvas');
            canvas.width = scannerVideo.videoWidth;
            canvas.height = scannerVideo.videoHeight;
            var context = canvas.getContext('2d');
            context.drawImage(scannerVideo, 0, 0, canvas.width, canvas.height);
            var imageData = context.getImageData(0, 0, canvas.width, canvas.height);
            var code = window.jsQR(imageData.data, imageData.width, imageData.height);

            if (code) {
                var scannedValue = code.data ? code.data.trim() : '';
                var patientIdMatch = scannedValue.match(/(?:^|\|)CHIASM\|patient\|(\d+)(?:\||$)/i);
                var fallbackPatientIdMatch = scannedValue.match(/^\s*(?:patient[:#-]?)?(\d+)\s*$/i);

                if (patientIdMatch && patientIdMatch[1]) {
                    stopScanner();
                    var modal = bootstrap.Modal.getInstance(scannerModal);
                    if (modal) {
                        modal.hide();
                    }
                    window.location.href = 'view.php?id=' + encodeURIComponent(patientIdMatch[1]);
                    return;
                }

                if (fallbackPatientIdMatch && fallbackPatientIdMatch[1]) {
                    stopScanner();
                    var modal = bootstrap.Modal.getInstance(scannerModal);
                    if (modal) {
                        modal.hide();
                    }
                    window.location.href = 'view.php?id=' + encodeURIComponent(fallbackPatientIdMatch[1]);
                    return;
                }

                if (searchInput) {
                    searchInput.value = scannedValue;
                    if (searchForm) {
                        searchForm.submit();
                    }
                }
                stopScanner();
                modal = bootstrap.Modal.getInstance(scannerModal);
                if (modal) {
                    modal.hide();
                }
            }
        }

        if (searchInput && patientsTable) {
            searchInput.addEventListener('input', filterPatients);
            filterPatients();
        }

        if (scanButton && scannerModal) {
            scanButton.addEventListener('click', function () {
                var modal = new bootstrap.Modal(scannerModal);
                modal.show();
                startScanner();
            });

            scannerModal.addEventListener('hidden.bs.modal', function () {
                stopScanner();
            });
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>