<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

if (strtolower(trim((string)($_SESSION['role'] ?? ''))) === 'patient') {
    header('Location: patients/create.php');
    exit;
}

$page_title = 'Dashboard';
$active_page = 'dashboard';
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

$patients_by_sex = $connection->query("SELECT IFNULL(sex, 'Unknown') as label, COUNT(*) as total FROM patient GROUP BY sex")->fetch_all(MYSQLI_ASSOC);
$encounters_by_status = $connection->query("SELECT IFNULL(overall_status, 'Unknown') as label, COUNT(*) as total FROM health_service GROUP BY overall_status")->fetch_all(MYSQLI_ASSOC);
$purpose_of_visit = $connection->query("SELECT IFNULL(nature_of_visit, 'Unknown') as label, COUNT(*) as total FROM health_service GROUP BY nature_of_visit ORDER BY total DESC")->fetch_all(MYSQLI_ASSOC);

// Purpose of Visit by time periods
$purpose_daily = $connection->query("SELECT DATE(se.date_submitted) as date, IFNULL(se.nature_of_visit, 'Unknown') as purpose, COUNT(*) as total, GROUP_CONCAT(DISTINCT CONCAT(p.first_name, ' ', p.last_name) ORDER BY p.last_name SEPARATOR ', ') as names FROM health_service se LEFT JOIN patient p ON se.patient_id = p.patient_id WHERE se.date_submitted >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(se.date_submitted), se.nature_of_visit ORDER BY date DESC")->fetch_all(MYSQLI_ASSOC);
$purpose_weekly = $connection->query("SELECT YEAR(se.date_submitted) as year, WEEK(se.date_submitted) as week, IFNULL(se.nature_of_visit, 'Unknown') as purpose, COUNT(*) as total, GROUP_CONCAT(DISTINCT CONCAT(p.first_name, ' ', p.last_name) ORDER BY p.last_name SEPARATOR ', ') as names FROM health_service se LEFT JOIN patient p ON se.patient_id = p.patient_id WHERE se.date_submitted >= DATE_SUB(CURDATE(), INTERVAL 12 WEEK) GROUP BY YEAR(se.date_submitted), WEEK(se.date_submitted), se.nature_of_visit ORDER BY se.date_submitted DESC")->fetch_all(MYSQLI_ASSOC);
$purpose_monthly = $connection->query("SELECT DATE_FORMAT(se.date_submitted, '%Y-%m') as month, IFNULL(se.nature_of_visit, 'Unknown') as purpose, COUNT(*) as total, GROUP_CONCAT(DISTINCT CONCAT(p.first_name, ' ', p.last_name) ORDER BY p.last_name SEPARATOR ', ') as names FROM health_service se LEFT JOIN patient p ON se.patient_id = p.patient_id WHERE se.date_submitted >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY DATE_FORMAT(se.date_submitted, '%Y-%m'), se.nature_of_visit ORDER BY month DESC")->fetch_all(MYSQLI_ASSOC);
$purpose_yearly = $connection->query("SELECT YEAR(se.date_submitted) as year, IFNULL(se.nature_of_visit, 'Unknown') as purpose, COUNT(*) as total, GROUP_CONCAT(DISTINCT CONCAT(p.first_name, ' ', p.last_name) ORDER BY p.last_name SEPARATOR ', ') as names FROM health_service se LEFT JOIN patient p ON se.patient_id = p.patient_id GROUP BY YEAR(se.date_submitted), se.nature_of_visit ORDER BY year DESC")->fetch_all(MYSQLI_ASSOC);

$recent_patients = $connection->query("SELECT patient_id, last_name, first_name, birth_date, sex FROM patient ORDER BY patient_id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$recent_encounters = $connection->query("SELECT se.encounter_id, se.date_submitted, se.nature_of_visit, se.overall_status, p.first_name, p.last_name FROM health_service se LEFT JOIN patient p ON se.patient_id = p.patient_id ORDER BY se.date_submitted DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$username = htmlspecialchars($_SESSION['username'] ?? 'admin');
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="welcome-banner">
                <h2 class="mb-2">Dashboard</h2>
                <p class="mb-0 opacity-75">Manage patients, encounters, and health workers from this central hub.</p>
            </div>
        </div>
    </div>

<div class="row g-4 mb-4 justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card stat-card patients p-4 position-relative">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h5>Patients</h5>
                    <p class="mb-0 text-muted">Total registered patients</p>
                </div>
                <div class="icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-people"></i>
                </div>
            </div>
            <h2 class="mt-3"><?php echo number_format($summary['patients']); ?></h2>
            <a href="patients/index.php" class="stretched-link"></a>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card stat-card encounters p-4 position-relative">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                        <h5>Health Services</h5>
                        <p class="mb-0 text-muted">Total health services</p>
                </div>
                <div class="icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-clipboard2-pulse"></i>
                </div>
            </div>
            <h2 class="mt-3"><?php echo number_format($summary['encounters']); ?></h2>
            <a href="encounter/index.php" class="stretched-link"></a>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card stat-card workers p-4 position-relative">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h5>Health Workers</h5>
                    <p class="mb-0 text-muted">Total health workers</p>
                </div>
                <div class="icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-person-badge"></i>
                </div>
            </div>
            <h2 class="mt-3"><?php echo number_format($summary['workers']); ?></h2>
            <a href="healthworker/health_worker.php" class="stretched-link"></a>
        </div>
    </div>
</div>

<div class="row g-4">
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
                    <a href="patients/view.php?id=<?php echo $patient['patient_id']; ?>" class="list-group-item list-group-item-action">
                        <div class="fw-semibold"><?php echo htmlspecialchars($patient['last_name'] . ', ' . $patient['first_name']); ?></div>
                        <small class="text-muted">DOB: <?php echo date('M d, Y', strtotime($patient['birth_date'])); ?> • <?php echo htmlspecialchars($patient['sex'] ?: 'Unknown'); ?></small>
                    </a>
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
                    <a href="encounter/view.php?id=<?php echo $enc['encounter_id']; ?>" class="list-group-item list-group-item-action">
                        <div class="fw-semibold"><?php echo htmlspecialchars($enc['nature_of_visit']); ?></div>
                        <small class="text-muted"><?php echo date('M d, Y', strtotime($enc['date_submitted'])); ?> • <?php echo htmlspecialchars($enc['overall_status']); ?> • <?php echo htmlspecialchars($enc['first_name'] . ' ' . $enc['last_name']); ?></small>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-4">
    <div class="col-xl-6 col-md-12">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Purpose of Visit Breakdown</h6>
                <span class="badge bg-success">Total Visits: <?php echo $summary['encounters']; ?></span>
            </div>
            <div class="card-body">
                <canvas id="purposeOfVisitChart" height="260"></canvas>
            </div>
        </div>
    </div>
    <div class="col-xl-6 col-md-12">
        <div class="card h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0">Purpose of Visit Report</h6>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs" id="visitReportTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="daily-tab" data-bs-toggle="tab" data-bs-target="#daily-report" type="button" role="tab">Daily</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="weekly-tab" data-bs-toggle="tab" data-bs-target="#weekly-report" type="button" role="tab">Weekly</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="monthly-tab" data-bs-toggle="tab" data-bs-target="#monthly-report" type="button" role="tab">Monthly</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="yearly-tab" data-bs-toggle="tab" data-bs-target="#yearly-report" type="button" role="tab">Yearly</button>
                    </li>
                </ul>
                <div class="tab-content" id="visitReportTabContent">
                    <div class="tab-pane fade show active" id="daily-report" role="tabpanel">
                        <div class="table-responsive mt-3">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Purpose</th>
                                        <th>Name</th>
                                        <th>Count</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $current_date = '';
                                    foreach ($purpose_daily as $row): 
                                        if ($current_date !== $row['date']) {
                                            $current_date = $row['date'];
                                    ?>
                                    <tr>
                                        <td><strong><?php echo date('M d, Y', strtotime($row['date'])); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                        <td><?php echo htmlspecialchars($row['names']); ?></td>
                                        <td><span class="badge bg-info"><?php echo $row['total']; ?></span></td>
                                    </tr>
                                    <?php } else { ?>
                                    <tr>
                                        <td></td>
                                        <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                        <td><?php echo htmlspecialchars($row['names']); ?></td>
                                        <td><span class="badge bg-info"><?php echo $row['total']; ?></span></td>
                                    </tr>
                                    <?php } endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="weekly-report" role="tabpanel">
                        <div class="table-responsive mt-3">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Week</th>
                                        <th>Purpose</th>
                                        <th>Name</th>
                                        <th>Count</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $current_week = '';
                                    foreach ($purpose_weekly as $row): 
                                        $week_label = 'Week ' . $row['week'] . ', ' . $row['year'];
                                        if ($current_week !== $week_label) {
                                            $current_week = $week_label;
                                    ?>
                                    <tr>
                                        <td><strong><?php echo $week_label; ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                        <td><?php echo htmlspecialchars($row['names']); ?></td>
                                        <td><span class="badge bg-warning"><?php echo $row['total']; ?></span></td>
                                    </tr>
                                    <?php } else { ?>
                                    <tr>
                                        <td></td>
                                        <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                        <td><?php echo htmlspecialchars($row['names']); ?></td>
                                        <td><span class="badge bg-warning"><?php echo $row['total']; ?></span></td>
                                    </tr>
                                    <?php } endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="monthly-report" role="tabpanel">
                        <div class="table-responsive mt-3">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th>Purpose</th>
                                        <th>Name</th>
                                        <th>Count</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $current_month = '';
                                    foreach ($purpose_monthly as $row): 
                                        $month_label = date('M Y', strtotime($row['month'] . '-01'));
                                        if ($current_month !== $month_label) {
                                            $current_month = $month_label;
                                    ?>
                                    <tr>
                                        <td><strong><?php echo $month_label; ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                        <td><?php echo htmlspecialchars($row['names']); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $row['total']; ?></span></td>
                                    </tr>
                                    <?php } else { ?>
                                    <tr>
                                        <td></td>
                                        <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                        <td><?php echo htmlspecialchars($row['names']); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $row['total']; ?></span></td>
                                    </tr>
                                    <?php } endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="yearly-report" role="tabpanel">
                        <div class="table-responsive mt-3">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Year</th>
                                        <th>Purpose</th>
                                        <th>Name</th>
                                        <th>Count</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $current_year = '';
                                    foreach ($purpose_yearly as $row): 
                                        if ($current_year !== $row['year']) {
                                            $current_year = $row['year'];
                                    ?>
                                    <tr>
                                        <td><strong><?php echo $row['year']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                        <td><?php echo htmlspecialchars($row['names']); ?></td>
                                        <td><span class="badge bg-success"><?php echo $row['total']; ?></span></td>
                                    </tr>
                                    <?php } else { ?>
                                    <tr>
                                        <td></td>
                                        <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                        <td><?php echo htmlspecialchars($row['names']); ?></td>
                                        <td><span class="badge bg-success"><?php echo $row['total']; ?></span></td>
                                    </tr>
                                    <?php } endforeach; ?>
                                </tbody>
                            </table>
                        </div>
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
const purposeOfVisitData = {
    labels: <?php echo json_encode(array_column($purpose_of_visit, 'label')); ?>,
    datasets: [{
        data: <?php echo json_encode(array_column($purpose_of_visit, 'total')); ?>,
        backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#6610f2', '#fd7e14', '#20c997', '#6f42c1'],
        borderColor: '#ffffff',
        borderWidth: 2,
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
new Chart(document.getElementById('purposeOfVisitChart'), {
    type: 'pie',
    data: purposeOfVisitData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
</script>

<?php require_once 'includes/footer.php';
?>
