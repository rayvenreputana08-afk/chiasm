<?php
/**
 * EncounterDetail Class
 * Handles all encounter detail-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class EncounterDetail {
    private $conn;
    private $table_name = "encounter_detail";
    
    // Properties
    public $encounter_detail_id;
    public $encounter_id;
    public $worker_id;
    public $treatment_medication;
    
    public function __construct() {
        $this->conn = getConnection();
    }
    
    public function __destruct() {
        closeConnection($this->conn);
    }
    
    // Create new encounter detail
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                (encounter_id, worker_id, treatment_medication)
                VALUES (?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return false;
        }
        
        // types: encounter_id (int), worker_id (int|null), treatment_medication (string)
        $stmt->bind_param("iis",
            $this->encounter_id,
            $this->worker_id,
            $this->treatment_medication
        );
        
        if ($stmt->execute()) {
            $this->encounter_detail_id = $this->conn->insert_id;
            return true;
        }
        return false;
    }
    
    // Read all encounter details
    public function readAll() {
        $query = "SELECT ed.*, hw.full_name as worker_name, hw.role
                FROM " . $this->table_name . " ed
                LEFT JOIN health_worker hw ON ed.worker_id = hw.worker_id
                ORDER BY ed.date_updated DESC";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Read single encounter detail
    public function readOne() {
        $query = "SELECT ed.*, hw.full_name as worker_name, hw.role
                FROM " . $this->table_name . " ed
                LEFT JOIN health_worker hw ON ed.worker_id = hw.worker_id
                WHERE ed.encounter_detail_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->encounter_detail_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Get details by encounter
    public function getByEncounter($encounter_id) {
        $query = "SELECT ed.*, hw.full_name as worker_name, hw.role
                FROM " . $this->table_name . " ed
                LEFT JOIN health_worker hw ON ed.worker_id = hw.worker_id
                WHERE ed.encounter_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $encounter_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Update encounter detail
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET encounter_id = ?, worker_id = ?,
                treatment_medication = ?
                WHERE encounter_detail_id = ?";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param("iisi",
            $this->encounter_id,
            $this->worker_id,
            $this->treatment_medication,
            $this->encounter_detail_id
        );
        
        return $stmt->execute();
    }
    
    // Delete encounter detail
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE encounter_detail_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->encounter_detail_id);
        return $stmt->execute();
    }
}
?>