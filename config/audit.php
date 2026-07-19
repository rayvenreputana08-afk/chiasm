<?php
/**
 * Audit trail helper for CHIASM.
 */

require_once __DIR__ . '/database.php';

function logActivity($username, $action, $tableName, $recordId = null, $details = '', $ipAddress = null) {
    $conn = getConnection();
    if (!$conn) {
        return false;
    }

    $tableExists = false;
    $check = $conn->query("SHOW TABLES LIKE 'system_logs'");
    if ($check && $check->num_rows > 0) {
        $tableExists = true;
    }

    if (!$tableExists) {
        closeConnection($conn);
        return false;
    }

    $userId = null;
    $userStmt = $conn->prepare('SELECT user_id FROM users WHERE username = ? LIMIT 1');
    if ($userStmt) {
        $userStmt->bind_param('s', $username);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        if ($row = $userResult->fetch_assoc()) {
            $userId = (int)$row['user_id'];
        }
        $userStmt->close();
    }

    $recordValue = $recordId !== null ? (int)$recordId : 0;
    $ipValue = $ipAddress ?: ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $detailsValue = trim($details) !== '' ? $details : 'No additional details';

    $stmt = $conn->prepare('INSERT INTO system_logs (user_id, action, table_name, record_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('ississ', $userId, $action, $tableName, $recordValue, $detailsValue, $ipValue);
    $stmt->execute();
    $stmt->close();
    closeConnection($conn);
    return true;
}
