<?php
/**
 * Delete Encounter Detail
 */
require_once '../classes/EncounterDetail.php';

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

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['id'])) {
    $detail_id = $_GET['id'];
    $encounter_id = isset($_GET['encounter_id']) ? $_GET['encounter_id'] : null;

    if (!$detail_id || !$encounter_id) {
        header('Location: index.php');
        exit;
    }

    $detail = new EncounterDetail();
    $detail->encounter_detail_id = $detail_id;

    if ($detail->delete()) {
        header('Location: view.php?id=' . $encounter_id . '&msg=detail_deleted');
        exit;
    } else {
        header('Location: view.php?id=' . $encounter_id . '&msg=error');
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}
?>