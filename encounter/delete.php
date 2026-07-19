<?php
/**
 * Delete Health Service
 */
require_once '../classes/HealthService.php';

// Check if user is logged in and is admin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php?error=invalid_id');
    exit;
}

$encounter = new HealthService();
$encounter->encounter_id = $_GET['id'];

// Verify the encounter exists before deleting
$encounterData = $encounter->readOne();
if (!$encounterData) {
    header('Location: index.php?error=not_found');
    exit;
}

// Delete the encounter
if ($encounter->delete()) {
    header('Location: index.php?error=deleted');
    exit;
} else {
    header('Location: edit.php?id=' . $encounter->encounter_id . '&error=delete_failed');
    exit;
}
?>
