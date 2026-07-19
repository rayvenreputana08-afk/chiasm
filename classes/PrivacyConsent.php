<?php
/**
 * Privacy consent logging helper.
 */

require_once __DIR__ . '/../config/database.php';

class PrivacyConsent {
    private $conn;
    private $table_name = 'privacy_consent_log';

    public $consent_id;
    public $patient_id;
    public $consent_scope;
    public $consent_given;
    public $consent_note;
    public $collected_by;
    public $consented_at;

    public function __construct() {
        $this->conn = getConnection();
    }

    public function __destruct() {
        closeConnection($this->conn);
    }

    public function create() {
        $query = 'INSERT INTO ' . $this->table_name . ' (patient_id, consent_scope, consent_given, consent_note, collected_by) VALUES (?, ?, ?, ?, ?)';
        $stmt = $this->conn->prepare($query);
        if ($stmt === false) {
            return false;
        }

        $patient_id = $this->patient_id ? (int)$this->patient_id : null;
        $consent_given = $this->consent_given ? 1 : 0;
        $stmt->bind_param('issss', $patient_id, $this->consent_scope, $consent_given, $this->consent_note, $this->collected_by);

        if ($stmt->execute()) {
            $this->consent_id = $this->conn->insert_id;
            return true;
        }

        return false;
    }

    public function readAll() {
        $query = 'SELECT c.*, p.first_name, p.last_name FROM ' . $this->table_name . ' c LEFT JOIN patient p ON p.patient_id = c.patient_id ORDER BY c.consented_at DESC';
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
