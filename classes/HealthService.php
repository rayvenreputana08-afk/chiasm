<?php
/**
 * HealthService Class
 * Handles all health service-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class HealthService {
    private $conn;
    private $table_name = "health_service";
    
    // Properties
    public $encounter_id;
    public $patient_id;
    public $nature_of_visit;
    public $date_submitted;
    public $overall_status;
    public $encounter_notes;
    
    public function __construct() {
        $this->conn = getConnection();
        $this->table_name = $this->resolveTableName();
    }

    private function resolveTableName() {
        $preferred = 'health_service';
        $fallback = 'service_encounter';

        $result = $this->conn->query("SHOW TABLES LIKE '$preferred'");
        if ($result && $result->num_rows === 1) {
            return $preferred;
        }

        $result = $this->conn->query("SHOW TABLES LIKE '$fallback'");
        if ($result && $result->num_rows === 1) {
            return $fallback;
        }

        return $preferred;
    }
    
    public function __destruct() {
        closeConnection($this->conn);
    }
    
    // Create new health service
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                (patient_id, nature_of_visit, date_submitted, overall_status, encounter_notes)
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("issss", 
            $this->patient_id,
            $this->nature_of_visit,
            $this->date_submitted,
            $this->overall_status,
            $this->encounter_notes
        );
        
        if ($stmt->execute()) {
            $this->encounter_id = $this->conn->insert_id;
            return true;
        }
        return false;
    }
    
    // Read all health services
    public function readAll() {
        $query = "SELECT se.*, p.last_name, p.first_name, p.sex
                FROM " . $this->table_name . " se
                LEFT JOIN patient p ON se.patient_id = p.patient_id
                ORDER BY se.date_submitted DESC";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Read single health service with full details
    public function readOne() {
        $query = "SELECT se.*, p.last_name, p.first_name, p.sex, p.birth_date, p.address
                FROM " . $this->table_name . " se
                LEFT JOIN patient p ON se.patient_id = p.patient_id
                WHERE se.encounter_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->encounter_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Update health service
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET patient_id = ?, nature_of_visit = ?, date_submitted = ?, overall_status = ?, encounter_notes = ?
                WHERE encounter_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("issssi",
            $this->patient_id,
            $this->nature_of_visit,
            $this->date_submitted,
            $this->overall_status,
            $this->encounter_notes,
            $this->encounter_id
        );
        
        return $stmt->execute();
    }
    
    // Delete health service
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE encounter_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->encounter_id);
        return $stmt->execute();
    }
    
    // Get services by patient
    public function getByPatient($patient_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                WHERE patient_id = ? ORDER BY date_submitted DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getTimelineByPatient($patient_id) {
        $query = "SELECT hs.encounter_id, hs.patient_id, hs.nature_of_visit, hs.date_submitted, hs.overall_status, hs.encounter_notes,
                GROUP_CONCAT(DISTINCT ed.treatment_medication SEPARATOR ' | ') as treatments
                FROM " . $this->table_name . " hs
                LEFT JOIN encounter_detail ed ON ed.encounter_id = hs.encounter_id
                WHERE hs.patient_id = ?
                GROUP BY hs.encounter_id, hs.patient_id, hs.nature_of_visit, hs.date_submitted, hs.overall_status, hs.encounter_notes
                ORDER BY hs.date_submitted ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get services by status
    public function getByStatus($status) {
        $query = "SELECT se.*, p.last_name, p.first_name
                FROM " . $this->table_name . " se
                LEFT JOIN patient p ON se.patient_id = p.patient_id
                WHERE se.overall_status = ?
                ORDER BY se.date_submitted DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $status);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Advanced filtering with multiple criteria
    public function getFiltered($filters = []) {
        $query = "SELECT se.*, p.last_name, p.first_name, p.sex
                FROM " . $this->table_name . " se
                LEFT JOIN patient p ON se.patient_id = p.patient_id
                WHERE 1=1";
        
        $params = [];
        $types = "";
        
        // Status filter
        if (!empty($filters['status'])) {
            $query .= " AND se.overall_status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        
        // Patient name search
        if (!empty($filters['patient_name'])) {
            $query .= " AND CONCAT(p.last_name, ' ', p.first_name) LIKE ?";
            $params[] = "%" . $filters['patient_name'] . "%";
            $types .= "s";
        }
        
        // Purpose of visit filter
        if (!empty($filters['purpose'])) {
            $query .= " AND se.nature_of_visit LIKE ?";
            $params[] = "%" . $filters['purpose'] . "%";
            $types .= "s";
        }
        
        // Date range filter
        if (!empty($filters['date_from'])) {
            $query .= " AND se.date_submitted >= ?";
            $params[] = $filters['date_from'];
            $types .= "s";
        }
        
        if (!empty($filters['date_to'])) {
            $query .= " AND se.date_submitted <= ?";
            $params[] = $filters['date_to'];
            $types .= "s";
        }
        
        $query .= " ORDER BY se.date_submitted DESC";
        
        $stmt = $this->conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>
