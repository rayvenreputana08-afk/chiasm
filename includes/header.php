<?php
/**
 * Shared Header and Sidebar for all pages
 */

if (!isset($base_path)) {
    $appRoot = realpath(__DIR__ . '/../');
    $currentDir = dirname(realpath($_SERVER['SCRIPT_FILENAME']));
    $depth = 0;
    while ($currentDir !== false && $currentDir !== $appRoot) {
        $currentDir = dirname($currentDir);
        $depth++;
    }
    $base_path = str_repeat('../', max(0, $depth));
}

require_once __DIR__ . '/../config/privacy.php';
privacyStartSession();
if (!empty($_SESSION['logged_in'])) {
    enforceSessionTimeout($base_path . 'login.php');
}

$userRole = strtolower(trim((string)($_SESSION['role'] ?? 'admin')));
$patientAllowedPages = ['create.php', 'qr_code.php'];
$currentScript = basename($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($userRole === 'patient' && $currentScript !== '' && !in_array($currentScript, $patientAllowedPages, true)) {
    header('Location: ' . $base_path . 'patients/create.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2c7a7b">
    <title><?php echo isset($page_title) ? $page_title . ' - CHIASM' : 'CHIASM - Community Health Information System'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="manifest" href="<?php echo $base_path; ?>assets/manifest.json">
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/chiasm-mobile.css">
    <style>
        :root {
            --primary-color: #2c7a7b;
            --secondary-color: #38a169;
            --accent-color: #ed8936;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #ffffff;
            font-weight: 700;
        }

        .navbar-brand small {
            color: rgb(252, 252, 252);
            font-weight: 500;
        }

        .navbar-logo {
            height: 56px;
            width: auto;
            display: inline-block;
            border-radius: 50%;
            background: rgba(255,255,255,0.14);
            padding: 6px;
            box-shadow: 0 0 0 1px rgba(255,255,255,0.08);
            transition: transform 0.25s ease, background 0.25s ease;
        }

        .navbar-brand:hover .navbar-logo {
            transform: scale(1.05);
            background: rgba(255,255,255,0.24);
        }

        .topbar {
            background: #f3f4f8;
            position: sticky;
            top: 56px;
            z-index: 995;
            display: flex;
            justify-content: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #d1d5db;
        }
        
        .topbar-inner {
            width: 100%;
            max-width: 1180px;
            padding: 0;
            display: flex;
            justify-content: center;
        }
        
        .topbar .nav {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.6rem;
            justify-content: center;
        }
        
        .topbar .nav-link {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #334155;
            background: transparent;
            border: 1px solid transparent;
            border-radius: 12px;
            padding: 0.68rem 1.2rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.08em;
            transition: transform 0.25s ease, background 0.25s ease, color 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
            overflow: hidden;
            min-width: 145px;
            max-width: 145px;
            text-align: center;
            box-sizing: border-box;
        }
        
        .topbar .nav-link::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 10px;
            width: 0;
            height: 3px;
            background: #38a169;
            border-radius: 999px;
            transition: width 0.25s ease, left 0.25s ease;
        }
        
        .topbar .nav-link span {
            position: relative;
            z-index: 1;
        }
        
        .topbar .nav-link:hover {
            color: #0f172a;
            transform: translateY(-2px);
            background: #ffffff;
            border-color: rgba(15, 23, 42, 0.08);
            box-shadow: 0 14px 28px rgba(15,23,42,0.08);
        }
        
        .topbar .nav-link:hover::after {
            width: 56%;
            left: 22%;
        }
        
        .topbar .nav-link.active {
            color: #ffffff;
            background: #38a169;
            border-color: #2f855a;
            box-shadow: 0 16px 30px rgba(56,161,105,0.24);
        }
        
        .topbar .nav-link.active::after {
            width: 60%;
            left: 20%;
            background: rgba(255,255,255,0.9);
        }
        
        body.sidebar-small .topbar .nav-link {
            font-size: 0.84rem;
        }
        
        body.sidebar-medium .topbar .nav-link {
            font-size: 0.98rem;
        }
        
        body.sidebar-large .topbar .nav-link {
            font-size: 1.12rem;
        }
        
        .main-content {
            padding: 20px;
            margin-top: 0;
        }
        
        .stat-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card .icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
        
        .stat-card.patients .icon { background: rgba(44, 122, 123, 0.1); color: var(--primary-color); }
        .stat-card.encounters .icon { background: rgba(56, 161, 105, 0.1); color: var(--secondary-color); }
        .stat-card.workers .icon { background: rgba(237, 137, 54, 0.1); color: var(--accent-color); }
        
        .card-header {
            background: white;
            border-bottom: 1px solid #eee;
        }
        
        .welcome-banner {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 15px;
            color: white;
            padding: 30px;
            margin-bottom: 20px;
        }
        .navbar-brand .brand-logo {
            width: 42px;
            height: 42px;
            object-fit: cover;
            border-radius: 50%;
            margin-right: 0.75rem;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="<?php echo $base_path; ?>index.php">
                <img src="<?php echo $base_path; ?>logo.jpg" alt="CHIASM logo" class="brand-logo">
                <div>
                    <div>CHIASM</div>
                    <small class="d-block" style="font-size:0.85rem; line-height:1.2; color:#ffffff;">Community Health Information and Analytics System for Service Management</small>
                </div>
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="text-white d-flex align-items-center">
                    <i class="bi bi-calendar me-1"></i>
                    <?php echo date('F d, Y'); ?>
                </span>
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle text-white text-decoration-none d-flex align-items-center gap-2 p-0" type="button" id="adminDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle" style="font-size:1.2rem;"></i>
                        <span><?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Admin'; ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="adminDropdown">
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Top Navigation -->
    <div class="topbar">
        <div class="topbar-inner">
            <nav class="nav">
                <?php if ($userRole === 'patient'): ?>
                    <a class="nav-link active" href="<?php echo $base_path; ?>patients/create.php"><span>Registration</span></a>
                <?php else: ?>
                    <a class="nav-link <?php echo isset($active_page) && $active_page === 'dashboard' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>index.php"><span>Dashboard</span></a>
                    <a class="nav-link <?php echo isset($active_page) && $active_page === 'patients' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>patients/index.php"><span>Patients</span></a>
                    <a class="nav-link <?php echo isset($active_page) && $active_page === 'households' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>households/index.php"><span>Households</span></a>
                    <a class="nav-link <?php echo isset($active_page) && $active_page === 'encounters' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>encounter/index.php"><span>Health Services</span></a>
                    <a class="nav-link <?php echo isset($active_page) && $active_page === 'reminders' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>reminders/index.php"><span>Reminders</span></a>
                    <?php if ($userRole === 'admin' || $userRole === 'nurse'): ?>
                        <a class="nav-link <?php echo isset($active_page) && $active_page === 'audit' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>audits/index.php"><span>Audit Log</span></a>
                    <?php endif; ?>
                    <?php if ($userRole === 'admin'): ?>
                        <a class="nav-link <?php echo isset($active_page) && $active_page === 'privacy' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>privacy/index.php"><span>Privacy</span></a>
                        <a class="nav-link <?php echo isset($active_page) && $active_page === 'backup' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>backup/index.php"><span>Backup</span></a>
                    <?php endif; ?>
                    <?php if ($userRole === 'bhw' || $userRole === 'admin' || $userRole === 'nurse'): ?>
                        <a class="nav-link <?php echo isset($active_page) && $active_page === 'visits' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>bhw_visits/index.php"><span>Visits</span></a>
                    <?php endif; ?>
                    <?php if ($userRole === 'admin' || $userRole === 'nurse'): ?>
                        <a class="nav-link <?php echo isset($active_page) && $active_page === 'workers' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>healthworker/health_worker.php"><span>Health Workers</span></a>
                    <?php endif; ?>
                    <a class="nav-link <?php echo isset($active_page) && $active_page === 'maintenance' ? 'active' : ''; ?>" href="<?php echo $base_path; ?>maintenance.php"><span>Maintenance</span></a>
                <?php endif; ?>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
    
    <!-- Main Content -->
    <div class="main-content">
