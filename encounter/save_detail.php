<?php
/**
 * Save Encounter Detail
 */
require_once '../classes/EncounterDetail.php';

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
    // basic validation: encounter_id is required
    if (empty($_POST['encounter_id'])) {
        header('Location: index.php');
        exit;
    }

    $detail = new EncounterDetail();
    $detail->encounter_id = $_POST['encounter_id'];
    $detail->worker_id = (isset($_POST['worker_id']) && $_POST['worker_id'] !== '') ? $_POST['worker_id'] : null;
    $detail->treatment_medication = isset($_POST['treatment_medication']) ? trim($_POST['treatment_medication']) : '';
    
    if ($detail->create()) {
        header('Location: view.php?id=' . $detail->encounter_id . '&msg=detail_saved');
        exit;
    } else {
        header('Location: view.php?id=' . $detail->encounter_id . '&msg=error');
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}
?>