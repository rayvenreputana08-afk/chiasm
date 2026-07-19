<?php
/**
 * Health Services List
 */
require_once '../classes/HealthService.php';

// Check if user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$page_title = 'Health Services';
$active_page = 'encounters';
$base_path = '../';
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$canManageEncounters = in_array($_SESSION['role'] ?? '', ['admin', 'nurse'], true);

$encounter = new HealthService();

// Handle error messages
$errorMessage = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'not_found') {
        $errorMessage = 'The health service record could not be found.';
    } elseif ($_GET['error'] === 'invalid_id') {
        $errorMessage = 'Invalid health service ID.';
    } elseif ($_GET['error'] === 'deleted') {
        $errorMessage = 'Health service deleted successfully.';
    }
}

// Handle filtering
$filters = [];
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $filters['status'] = $_GET['status'];
}
if (isset($_GET['patient_name']) && !empty($_GET['patient_name'])) {
    $filters['patient_name'] = $_GET['patient_name'];
}
if (isset($_GET['purpose']) && !empty($_GET['purpose'])) {
    $filters['purpose'] = $_GET['purpose'];
}
if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
    $filters['date_from'] = $_GET['date_from'];
}

// Get filtered encounters
if (!empty($filters)) {
    $encounters = $encounter->getFiltered($filters);
} else {
    $encounters = $encounter->readAll();
}

function renderEncounterRows($encounters, $canManageEncounters, $isAdmin) {
    ob_start();
    foreach ($encounters as $enc): ?>
        <tr>
            <td><?php echo $enc['encounter_id']; ?></td>
            <td>
                <a href="../patients/view.php?id=<?php echo $enc['patient_id']; ?>">
                    <?php echo htmlspecialchars($enc['last_name'] . ', ' . $enc['first_name']); ?>
                </a>
            </td>
            <td><?php echo htmlspecialchars($enc['nature_of_visit']); ?></td>
            <td><?php echo $enc['date_submitted']; ?></td>
            <td>
                <?php 
                $status_class = $enc['overall_status'] == 'Completed' ? 'success' : 
                               ($enc['overall_status'] == 'Pending' ? 'warning' : 
                               ($enc['overall_status'] == 'In Progress' ? 'info' : 'secondary'));
                ?>
                <span class="badge bg-<?php echo $status_class; ?>"><?php echo $enc['overall_status']; ?></span>
            </td>
            <td>
                <a href="view.php?id=<?php echo $enc['encounter_id']; ?>" class="btn btn-sm btn-info">
                    <i class="bi bi-eye"></i>
                </a>
                <?php if ($canManageEncounters): ?>
                <a href="edit.php?id=<?php echo $enc['encounter_id']; ?>" class="btn btn-sm btn-warning">
                    <i class="bi bi-pencil"></i>
                </a>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                <a href="delete.php?id=<?php echo $enc['encounter_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this health service?')">
                    <i class="bi bi-trash"></i>
                </a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach;
    return ob_get_clean();
}

function renderResultsSummary($filters, $count) {
    if (empty($filters)) {
        return '';
    }

    $active_filters = [];
    if (!empty($filters['status'])) $active_filters[] = "Status: " . $filters['status'];
    if (!empty($filters['patient_name'])) $active_filters[] = "Patient: " . htmlspecialchars($filters['patient_name']);
    if (!empty($filters['purpose'])) $active_filters[] = "Purpose: " . $filters['purpose'];
    if (!empty($filters['date_from'])) $active_filters[] = "From: " . $filters['date_from'];

    ob_start(); ?>
    <div class="alert alert-info py-2 mb-3" id="resultsSummary">
        <small>
            <i class="bi bi-info-circle me-1"></i>
            Showing <?php echo $count; ?> encounter(s)
            <?php if (!empty($active_filters)): ?>filtered by: <?php echo implode(', ', $active_filters); ?><?php endif; ?>
        </small>
    </div>
    <?php return ob_get_clean();
}

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'rows' => renderEncounterRows($encounters, $canManageEncounters, $isAdmin),
        'summary' => renderResultsSummary($filters, count($encounters)),
    ]);
    exit;
}

require_once '../includes/header.php';
?>
        
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-start flex-wrap gap-2">
                <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Health Service List</h5>
                <?php if ($canManageEncounters): ?>
                <div class="ms-auto text-end">
                    <a href="create.php" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>New Health Service
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-body pt-3">
                <!-- Error Message -->
                <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-<?php echo isset($_GET['error']) && $_GET['error'] === 'deleted' ? 'success' : 'warning'; ?> alert-dismissible fade show mb-3">
                    <i class="bi bi-<?php echo isset($_GET['error']) && $_GET['error'] === 'deleted' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i><?php echo $errorMessage; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Filter Form -->
                <div class="mb-3">
                    <form id="filterForm" method="GET" class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label small">Status</label>
                            <select id="statusFilter" name="status" class="form-select form-select-sm">
                                <option value="">All Status</option>
                                <option value="Pending" <?php echo isset($_GET['status']) && $_GET['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="In Progress" <?php echo isset($_GET['status']) && $_GET['status'] == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="Completed" <?php echo isset($_GET['status']) && $_GET['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="Cancelled" <?php echo isset($_GET['status']) && $_GET['status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Patient Name</label>
                            <input id="patientNameFilter" type="text" name="patient_name" class="form-control form-control-sm" 
                                   value="<?php echo isset($_GET['patient_name']) ? htmlspecialchars($_GET['patient_name']) : ''; ?>" 
                                   placeholder="Search patient...">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Purpose of Visit</label>
                            <select name="purpose" class="form-select form-select-sm">
                                <option value="">All Purposes</option>
                                <option value="Consultation" <?php echo isset($_GET['purpose']) && $_GET['purpose'] == 'Consultation' ? 'selected' : ''; ?>>Consultation</option>
                                <option value="Check-up" <?php echo isset($_GET['purpose']) && $_GET['purpose'] == 'Check-up' ? 'selected' : ''; ?>>Check-up</option>
                                <option value="Follow-up" <?php echo isset($_GET['purpose']) && $_GET['purpose'] == 'Follow-up' ? 'selected' : ''; ?>>Follow-up</option>
                                <option value="Prenatal" <?php echo isset($_GET['purpose']) && $_GET['purpose'] == 'Prenatal' ? 'selected' : ''; ?>>Prenatal Care</option>
                                <option value="Immunization" <?php echo isset($_GET['purpose']) && $_GET['purpose'] == 'Immunization' ? 'selected' : ''; ?>>Immunization</option>
                                <option value="Family Planning" <?php echo isset($_GET['purpose']) && $_GET['purpose'] == 'Family Planning' ? 'selected' : ''; ?>>Family Planning</option>
                                <option value="Other" <?php echo isset($_GET['purpose']) && $_GET['purpose'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Date From</label>
                            <input type="date" name="date_from" class="form-control form-control-sm" 
                                   value="<?php echo isset($_GET['date_from']) ? $_GET['date_from'] : ''; ?>">
                        </div>
                        <div class="col-md-auto">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-search me-1"></i>Filter
                            </button>
                            <a href="index.php" class="btn btn-sm btn-outline-secondary ms-1">
                                <i class="bi bi-x-circle me-1"></i>Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card-body">
                
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Patient</th>
                                <th>Purpose of Visit</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="encounterTableBody">
                            <?php foreach ($encounters as $enc): ?>
                            <tr>
                                <td><?php echo $enc['encounter_id']; ?></td>
                                <td>
                                    <a href="../patients/view.php?id=<?php echo $enc['patient_id']; ?>">
                                        <?php echo htmlspecialchars($enc['last_name'] . ', ' . $enc['first_name']); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($enc['nature_of_visit']); ?></td>
                                <td><?php echo $enc['date_submitted']; ?></td>
                                <td>
                                    <?php 
                                    $status_class = $enc['overall_status'] == 'Completed' ? 'success' : 
                                                   ($enc['overall_status'] == 'Pending' ? 'warning' : 
                                                   ($enc['overall_status'] == 'In Progress' ? 'info' : 'secondary'));
                                    ?>
                                    <span class="badge bg-<?php echo $status_class; ?>"><?php echo $enc['overall_status']; ?></span>
                                </td>
                                <td>
                                    <a href="view.php?id=<?php echo $enc['encounter_id']; ?>" class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($canManageEncounters): ?>
                                    <a href="edit.php?id=<?php echo $enc['encounter_id']; ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php endif; ?>
                                    <?php if ($isAdmin): ?>
                                    <a href="delete.php?id=<?php echo $enc['encounter_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this health service?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div id="noMatches" class="text-center py-3 text-muted d-none">
                    <i class="bi bi-clipboard2-pulse" style="font-size: 28px;"></i>
                    <p class="mt-2 mb-0">No health services match your search.</p>
                </div>
                
                <?php if (empty($encounters)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-clipboard2-pulse" style="font-size: 48px;"></i>
                    <p class="mt-2">No health services found</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

<script>
(function() {
    var filterForm = document.getElementById('filterForm');
    var statusFilter = document.getElementById('statusFilter');
    var purposeFilter = document.querySelector('[name="purpose"]');
    var patientNameFilter = document.getElementById('patientNameFilter');
    var encounterTableBody = document.getElementById('encounterTableBody');
    var typingTimeout;

    function getPatientRedirectUrl() {
        if (!encounterTableBody) return null;
        var rows = encounterTableBody.querySelectorAll('tr');
        var patientId = null;
        var differentPatientFound = false;

        rows.forEach(function(row) {
            var link = row.querySelector('td a[href*="../patients/view.php?id="]');
            if (!link) return;
            var match = link.getAttribute('href').match(/id=(\d+)/);
            if (!match) return;
            var id = match[1];
            if (patientId === null) {
                patientId = id;
            } else if (patientId !== id) {
                differentPatientFound = true;
            }
        });

        if (patientId && !differentPatientFound && rows.length > 0) {
            return '../patients/view.php?id=' + patientId;
        }
        return null;
    }

    function submitAjax() {
        if (!filterForm) return;

        var formData = new FormData(filterForm);
        formData.set('ajax', '1');
        var params = new URLSearchParams();

        formData.forEach(function(value, key) {
            if (value !== null && value !== '') {
                params.append(key, value);
            }
        });

        fetch(filterForm.action + '?' + params.toString(), {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            }
        })
        .then(function(response) {
            return response.json();
        })
        .then(function(data) {
            if (encounterTableBody && data.rows !== undefined) {
                encounterTableBody.innerHTML = data.rows;
            }
        })
        .catch(function(error) {
            console.error('Filter request failed:', error);
        });
    }
    function filterLocal(query) {
        if (!encounterTableBody) return;
        var rows = encounterTableBody.querySelectorAll('tbody tr, tr');
        var visible = 0;
        query = query.toLowerCase();
        rows.forEach(function(row) {
            var nameCell = row.querySelector('td:nth-child(2)');
            var text = nameCell ? nameCell.textContent.toLowerCase() : row.textContent.toLowerCase();
            var match = text.indexOf(query) !== -1;
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });
        var noMatches = document.getElementById('noMatches');
        if (noMatches) noMatches.classList.toggle('d-none', visible > 0);
    }

    if (statusFilter && filterForm) {
        statusFilter.addEventListener('change', function() {
            submitAjax();
        });
    }

    if (purposeFilter && filterForm) {
        purposeFilter.addEventListener('change', function() {
            submitAjax();
        });
    }

    if (patientNameFilter && filterForm) {
        patientNameFilter.addEventListener('input', function() {
            var q = this.value.trim();
            if (q === '') {
                // fallback to server results when cleared
                submitAjax();
            } else {
                filterLocal(q);
            }
        });
    }
})();
</script>

<?php require_once '../includes/footer.php'; ?>