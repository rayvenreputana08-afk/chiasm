<?php
/**
 * Reminder Class
 * Handles reminder scheduling and notification tracking.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sms.php';

class Reminder {
    private $conn;
    private $table_name = 'reminder';

    public $reminder_id;
    public $patient_id;
    public $reminder_type;
    public $title;
    public $message;
    public $scheduled_for;
    public $notification_method;
    public $status;
    public $delivery_note;
    public $sent_at;
    public $created_at;

    public function __construct() {
        $this->conn = getConnection();
    }

    public function __destruct() {
        closeConnection($this->conn);
    }

    public function create() {
        $query = 'INSERT INTO ' . $this->table_name . ' (patient_id, reminder_type, title, message, scheduled_for, notification_method, status) VALUES (?, ?, ?, ?, ?, ?, ?)';
        $stmt = $this->conn->prepare($query);

        if ($stmt === false) {
            return false;
        }

        $patient_id = $this->patient_id ? (int)$this->patient_id : null;
        $reminder_type = $this->reminder_type ?: 'Immunization';
        $title = $this->title ?: 'Reminder';
        $message = $this->message ?: 'Please attend your scheduled visit.';
        $scheduled_for = $this->scheduled_for ?: date('Y-m-d');
        $notification_method = $this->notification_method ?: 'in_app';
        $status = $this->status ?: 'pending';

        $stmt->bind_param('issssss', $patient_id, $reminder_type, $title, $message, $scheduled_for, $notification_method, $status);

        if ($stmt->execute()) {
            $this->reminder_id = $this->conn->insert_id;
            return true;
        }

        return false;
    }

    public function readAll() {
        $query = 'SELECT r.*, p.first_name, p.last_name, p.phone_no FROM ' . $this->table_name . ' r LEFT JOIN patient p ON p.patient_id = r.patient_id ORDER BY r.scheduled_for ASC, r.status ASC';
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getByPatient($patient_id) {
        $query = 'SELECT * FROM ' . $this->table_name . ' WHERE patient_id = ? ORDER BY scheduled_for ASC, reminder_id DESC';
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('i', $patient_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getUpcoming($daysAhead = 14, $patient_id = null) {
        $query = 'SELECT r.*, p.first_name, p.last_name, p.phone_no FROM ' . $this->table_name . ' r LEFT JOIN patient p ON p.patient_id = r.patient_id WHERE r.status = ? AND r.scheduled_for BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)';
        if ($patient_id) {
            $query .= ' AND r.patient_id = ?';
        }
        $query .= ' ORDER BY r.scheduled_for ASC';

        $stmt = $this->conn->prepare($query);
        $status = 'pending';
        if ($patient_id) {
            $stmt->bind_param('sii', $status, $daysAhead, $patient_id);
        } else {
            $stmt->bind_param('si', $status, $daysAhead);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getPendingDue() {
        $query = 'SELECT * FROM ' . $this->table_name . ' WHERE status = ? AND scheduled_for <= CURDATE() ORDER BY scheduled_for ASC';
        $stmt = $this->conn->prepare($query);
        $status = 'pending';
        $stmt->bind_param('s', $status);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function markAsSent() {
        $query = 'UPDATE ' . $this->table_name . ' SET status = ?, sent_at = NOW() WHERE reminder_id = ?';
        $stmt = $this->conn->prepare($query);
        $status = 'sent';
        $stmt->bind_param('si', $status, $this->reminder_id);
        return $stmt->execute();
    }

    public function updateStatus($status) {
        $query = 'UPDATE ' . $this->table_name . ' SET status = ? WHERE reminder_id = ?';
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('si', $status, $this->reminder_id);
        return $stmt->execute();
    }

    public function delete() {
        $query = 'DELETE FROM ' . $this->table_name . ' WHERE reminder_id = ?';
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('i', $this->reminder_id);
        return $stmt->execute();
    }

    public function sendNotification() {
        $patientQuery = 'SELECT first_name, last_name, phone_no FROM patient WHERE patient_id = ?';
        $patientStmt = $this->conn->prepare($patientQuery);
        $patientStmt->bind_param('i', $this->patient_id);
        $patientStmt->execute();
        $patientData = $patientStmt->get_result()->fetch_assoc();

        if ($this->notification_method === 'sms') {
            if (!empty($patientData['phone_no'])) {
                $message = $this->message ?: 'This is a reminder from CHIASM.';
                $result = sendSmsMessage($patientData['phone_no'], $message);

                if ($result['success']) {
                    $this->status = 'sent';
                    $this->delivery_note = 'SMS sent to ' . $patientData['phone_no'] . '.';
                } elseif ($result['status'] === 'not_configured') {
                    $this->status = 'queued';
                    $this->delivery_note = 'SMS is not configured. Reminder is queued until Twilio credentials are set.';
                } else {
                    $this->status = 'failed';
                    $this->delivery_note = 'SMS failed: ' . $result['message'];
                }
            } else {
                $this->status = 'queued';
                $this->delivery_note = 'SMS could not be sent because no phone number is on file.';
            }
        } else {
            $this->status = 'sent';
            $this->delivery_note = 'Notification queued for in-system display.';
        }

        $query = 'UPDATE ' . $this->table_name . ' SET status = ?, delivery_note = ?, sent_at = NOW() WHERE reminder_id = ?';
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('ssi', $this->status, $this->delivery_note, $this->reminder_id);
        return $stmt->execute();
    }
}
?>
