<?php
/**
 * Data access request management helper.
 */

require_once __DIR__ . '/../config/database.php';

class DataAccessRequest {
    private $conn;
    private $table_name = 'data_access_request';

    public $request_id;
    public $patient_id;
    public $requester_name;
    public $request_type;
    public $request_details;
    public $status;
    public $response_note;
    public $requested_at;

    public function __construct() {
        $this->conn = getConnection();
    }

    public function __destruct() {
        closeConnection($this->conn);
    }

    public function create() {
        $query = 'INSERT INTO ' . $this->table_name . ' (patient_id, requester_name, request_type, request_details, status, response_note) VALUES (?, ?, ?, ?, ?, ?)';
        $stmt = $this->conn->prepare($query);
        if ($stmt === false) {
            return false;
        }

        $patient_id = $this->patient_id ? (int)$this->patient_id : null;
        $status = $this->status ?: 'pending';
        $stmt->bind_param('isssss', $patient_id, $this->requester_name, $this->request_type, $this->request_details, $status, $this->response_note);

        if ($stmt->execute()) {
            $this->request_id = $this->conn->insert_id;
            return true;
        }

        return false;
    }

    public function readAll() {
        $query = 'SELECT r.*, p.first_name, p.last_name FROM ' . $this->table_name . ' r LEFT JOIN patient p ON p.patient_id = r.patient_id ORDER BY r.requested_at DESC';
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function updateStatus($status, $response_note) {
        $query = 'UPDATE ' . $this->table_name . ' SET status = ?, response_note = ? WHERE request_id = ?';
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('ssi', $status, $response_note, $this->request_id);
        return $stmt->execute();
    }
}
