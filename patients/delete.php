<?php
/**
 * Delete Patient
 */
require_once '../classes/Patient.php';

// Check if user is logged in and is admin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

if (!in_array($_SESSION['role'] ?? '', ['admin', 'nurse'], true)) {
    header('Location: index.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$patient = new Patient();
$patient->patient_id = $_GET['id'];

if ($patient->delete()) {
    header('Location: index.php?msg=deleted');
} else {
    header('Location: index.php?msg=error');
}
?>