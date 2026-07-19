<?php
/**
 * ServiceProgram Class
 * Handles all service program-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class ServiceProgram {
    private $conn;
    private $table_name = "service_program";
    
    // Properties
    public $program_id;
    public $encounter_detail_id;
    public $program_type;
    public $fp_method_accepted;
    public $nip_vaccine_dose;
    public $feeding_type;
    public $obstetric_g_p;
    
    public function __construct() {
        $this->conn = getConnection();
    }
    
    public function __destruct() {
        closeConnection($this->conn);
    }
    
    // Create new service program
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                (encounter_detail_id, program_type, fp_method_accepted, 
                nip_vaccine_dose, feeding_type, obstetric_g_p)
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("isssss", 
            $this->encounter_detail_id,
            $this->program_type,
            $this->fp_method_accepted,
            $this->nip_vaccine_dose,
            $this->feeding_type,
            $this->obstetric_g_p
        );
        
        if ($stmt->execute()) {
            $this->program_id = $this->conn->insert_id;
            return true;
        }
        return false;
    }
    
    // Read all service programs
    public function readAll() {
        $query = "SELECT sp.*, ed.encounter_id
                FROM " . $this->table_name . " sp
                LEFT JOIN encounter_detail ed ON sp.encounter_detail_id = ed.encounter_detail_id
                ORDER BY sp.created_at DESC";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Read single service program
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE program_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->program_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Get programs by type
    public function getByType($program_type) {
        $query = "SELECT sp.*, ed.encounter_id, se.patient_id, p.last_name, p.first_name
                FROM " . $this->table_name . " sp
                LEFT JOIN encounter_detail ed ON sp.encounter_detail_id = ed.encounter_detail_id
                LEFT JOIN health_service hs ON ed.encounter_id = hs.encounter_id
                LEFT JOIN patient p ON hs.patient_id = p.patient_id
                WHERE sp.program_type = ?
                ORDER BY sp.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $program_type);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get programs by encounter detail
    public function getByEncounterDetail($encounter_detail_id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE encounter_detail_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $encounter_detail_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Update service program
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET encounter_detail_id = ?, program_type = ?, fp_method_accepted = ?,
                nip_vaccine_dose = ?, feeding_type = ?, obstetric_g_p = ?
                WHERE program_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("isssssi",
            $this->encounter_detail_id,
            $this->program_type,
            $this->fp_method_accepted,
            $this->nip_vaccine_dose,
            $this->feeding_type,
            $this->obstetric_g_p,
            $this->program_id
        );
        
        return $stmt->execute();
    }
    
    // Delete service program
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE program_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->program_id);
        return $stmt->execute();
    }
    
    // Get program statistics
    public function getStatistics() {
        $query = "SELECT 
                program_type,
                COUNT(*) as total_count
                FROM " . $this->table_name . "
                GROUP BY program_type";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>