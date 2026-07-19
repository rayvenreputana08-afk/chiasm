<?php
/**
 * Delete Health Worker
 */
require_once '../classes/HealthWorker.php';

// Check if user is logged in and is admin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: health_worker.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: health_worker.php');
    exit;
}

$worker = new HealthWorker();
$worker->worker_id = $_GET['id'];

// Get worker data before deleting for display
$workerData = $worker->readOne();

if (!$workerData) {
    header('Location: health_worker.php');
    exit;
}

// Perform deletion
if ($worker->delete()) {
    header('Location: health_worker.php?msg=deleted');
} else {
    header('Location: view.php?id=' . $_GET['id'] . '&msg=delete_error');
}
exit;
?>
