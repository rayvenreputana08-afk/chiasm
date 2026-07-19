<?php
/**
 * Save Vitals
 */
require_once '../classes/Vitals.php';

// Check if user is logged in and has permission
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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $vitals = new Vitals();
    $vitals->encounter_id = $_POST['encounter_id'];
    $vitals->weight_kg = $_POST['weight_kg'] ?: null;
    $vitals->height_cm = $_POST['height_cm'] ?: null;
    $vitals->blood_pressure = $_POST['blood_pressure'];
    $vitals->heart_rate = $_POST['heart_rate'] ?: null;
    $vitals->temp_celsius = $_POST['temp_celsius'] ?: null;
    $vitals->muac_cm = $_POST['muac_cm'] ?: null;
    
    if ($vitals->create()) {
        header('Location: view.php?id=' . $_POST['encounter_id'] . '&msg=vitals_saved');
    } else {
        header('Location: view.php?id=' . $_POST['encounter_id'] . '&msg=error');
    }
} else {
    header('Location: index.php');
}
?>