<?php
/**
 * Privacy and security helpers for CHIASM.
 */

if (!defined('SESSION_TIMEOUT_MINUTES')) {
    define('SESSION_TIMEOUT_MINUTES', 30);
}

function privacyStartSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function enforceSessionTimeout($loginUrl = 'login.php') {
    privacyStartSession();

    if (empty($_SESSION['logged_in'])) {
        return;
    }

    $timeoutSeconds = SESSION_TIMEOUT_MINUTES * 60;
    $now = time();

    if (empty($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = $now;
        return;
    }

    if (($now - (int)$_SESSION['last_activity']) > $timeoutSeconds) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: ' . $loginUrl);
        exit;
    }

    $_SESSION['last_activity'] = $now;
}
