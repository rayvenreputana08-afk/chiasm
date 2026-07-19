<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$page_title = 'Reports';
$active_page = 'reports';
$base_path = '';

require_once 'config/database.php';
require_once 'classes/Patient.php';
require_once 'classes/HealthService.php';
require_once 'classes/HealthWorker.php';
require_once 'includes/header.php';

$connection = getConnection();

$summary = [];
$summary['patients'] = $connection->query("SELECT COUNT(*) as total FROM patient")->fetch_assoc()['total'];
$summary['encounters'] = $connection->query("SELECT COUNT(*) as total FROM health_service")->fetch_assoc()['total'];
$summary['workers'] = $connection->query("SELECT COUNT(*) as total FROM health_worker")->fetch_assoc()['total'];
$summary['daily_services'] = $connection->query("SELECT COUNT(*) as total FROM health_service WHERE date_submitted = CURDATE()")->fetch_assoc()['total'];
$summary['weekly_services'] = $connection->query("SELECT COUNT(*) as total FROM health_service WHERE date_submitted >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND date_submitted <= CURDATE()")->fetch_assoc()['total'];
$summary['monthly_services'] = $connection->query("SELECT COUNT(*) as total FROM health_service WHERE MONTH(date_submitted) = MONTH(CURDATE()) AND YEAR(date_submitted) = YEAR(CURDATE())")->fetch_assoc()['total'];
$summary['yearly_services'] = $connection->query("SELECT COUNT(*) as total FROM health_service WHERE YEAR(date_submitted) = YEAR(CURDATE())")->fetch_assoc()['total'];

$patients_by_sex = $connection->query("SELECT IFNULL(sex, 'Unknown') as label, COUNT(*) as total FROM patient GROUP BY sex")->fetch_all(MYSQLI_ASSOC);
$encounters_by_status = $connection->query("SELECT IFNULL(overall_status, 'Unknown') as label, COUNT(*) as total FROM health_service GROUP BY overall_status")->fetch_all(MYSQLI_ASSOC);

$recent_patients = $connection->query("SELECT patient_id, last_name, first_name, birth_date, sex FROM patient ORDER BY patient_id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$recent_encounters = $connection->query("SELECT se.encounter_id, se.date_submitted, se.nature_of_visit, se.overall_status, p.first_name, p.last_name FROM health_service se LEFT JOIN patient p ON se.patient_id = p.patient_id ORDER BY se.date_submitted DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-12">
            <h2><i class="bi bi-file-earmark-bar-graph me-2"></i>Reports Dashboard</h2>
            <p class="text-muted">Review the latest counts, status breakdowns, and recent activity for the Barangay Health Station.</p>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card patients p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h5>Patients</h5>
                        <p class="mb-0 text-muted">Manage patient records</p>
                    </div>
                    <div class="icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
                <a href="patients/index.php" class="stretched-link text-decoration-none"></a>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card encounters p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                            <h5>Health Services</h5>
                            <p class="mb-0 text-muted">Track health service visits</p>
                    </div>
                    <div class="icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-clipboard2-pulse"></i>
                    </div>
                </div>
                <a href="encounter/index.php" class="stretched-link text-decoration-none"></a>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card workers p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h5>Health Workers</h5>
                        <p class="mb-0 text-muted">Manage staff profiles</p>
                    </div>
                    <div class="icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-person-badge"></i>
                    </div>
                </div>
                <a href="healthworker/health_worker.php" class="stretched-link text-decoration-none"></a>
            </div>
        </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card p-4 h-100">
                <h6 class="text-uppercase text-muted mb-3">Today</h6>
                <h2><?php echo number_format($summary['daily_services']); ?></h2>
                <p class="text-muted mb-0">Health services submitted today</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card p-4 h-100">
                <h6 class="text-uppercase text-muted mb-3">Last 7 Days</h6>
                <h2><?php echo number_format($summary['weekly_services']); ?></h2>
                <p class="text-muted mb-0">Health services in the last week</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card p-4 h-100">
                <h6 class="text-uppercase text-muted mb-3">This Month</h6>
                <h2><?php echo number_format($summary['monthly_services']); ?></h2>
                <p class="text-muted mb-0">Health services this month</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card p-4 h-100">
                <h6 class="text-uppercase text-muted mb-3">This Year</h6>
                <h2><?php echo number_format($summary['yearly_services']); ?></h2>
                <p class="text-muted mb-0">Health services this year</p>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-3 col-md-6">
            <div class="card p-4 h-100">
                <h6 class="text-uppercase text-muted mb-3">Patients</h6>
                <h2><?php echo number_format($summary['patients']); ?></h2>
                <p class="text-muted mb-0">Total registered patients</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card p-4 h-100">
                <h6 class="text-uppercase text-muted mb-3">Health Services</h6>
                <h2><?php echo number_format($summary['encounters']); ?></h2>
                <p class="text-muted mb-0">Total health services</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card p-4 h-100">
                <h6 class="text-uppercase text-muted mb-3">Workers</h6>
                <h2><?php echo number_format($summary['workers']); ?></h2>
                <p class="text-muted mb-0">Total health workers</p>
            </div>
        </div>

    </div>

    <div class="row g-4 mt-4">
        <div class="col-xl-3 col-md-6">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Patients by Sex</h6>
                </div>
                <div class="card-body">
                    <canvas id="patientsSexChart" height="220"></canvas>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Health Services by Status</h6>
                </div>
                <div class="card-body">
                    <canvas id="encountersStatusChart" height="220"></canvas>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Recent Patients</h6>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($recent_patients as $patient): ?>
                        <div class="list-group-item">
                            <div class="fw-semibold"><?php echo htmlspecialchars($patient['last_name'] . ', ' . $patient['first_name']); ?></div>
                            <small class="text-muted">DOB: <?php echo date('M d, Y', strtotime($patient['birth_date'])); ?> • <?php echo htmlspecialchars($patient['sex'] ?: 'Unknown'); ?></small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Recent Health Services</h6>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($recent_encounters as $enc): ?>
                        <div class="list-group-item">
                            <div class="fw-semibold"><?php echo htmlspecialchars($enc['nature_of_visit']); ?></div>
                            <small class="text-muted"><?php echo date('M d, Y', strtotime($enc['date_submitted'])); ?> • <?php echo htmlspecialchars($enc['overall_status']); ?> • <?php echo htmlspecialchars($enc['first_name'] . ' ' . $enc['last_name']); ?></small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const patientsSexData = {
    labels: <?php echo json_encode(array_column($patients_by_sex, 'label')); ?>,
    datasets: [{
        data: <?php echo json_encode(array_column($patients_by_sex, 'total')); ?>,
        backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#6c757d'],
        borderColor: '#ffffff',
        borderWidth: 2,
    }]
};
const encountersStatusData = {
    labels: <?php echo json_encode(array_column($encounters_by_status, 'label')); ?>,
    datasets: [{
        label: 'Encounters',
        data: <?php echo json_encode(array_column($encounters_by_status, 'total')); ?>,
        backgroundColor: '#0dcaf0',
        borderColor: '#0b7285',
        borderWidth: 1,
    }]
};
new Chart(document.getElementById('patientsSexChart'), {
    type: 'doughnut',
    data: patientsSexData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
new Chart(document.getElementById('encountersStatusChart'), {
    type: 'bar',
    data: encountersStatusData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { precision: 0 }
            }
        }
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>