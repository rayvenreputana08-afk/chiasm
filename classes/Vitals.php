<?php
/**
 * Vitals Class
 * Handles all vitals-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class Vitals {
    private $conn;
    private $table_name = "vitals";
    
    // Properties
    public $vitals_id;
    public $encounter_id;
    public $weight_kg;
    public $height_cm;
    public $bmi;
    public $blood_pressure;
    public $heart_rate;
    public $temp_celsius;
    public $muac_cm;
    
    public function __construct() {
        $this->conn = getConnection();
    }
    
    public function __destruct() {
        closeConnection($this->conn);
    }
    
    // Calculate BMI
    public function calculateBMI($weight_kg, $height_cm) {
        if ($weight_kg > 0 && $height_cm > 0) {
            $height_m = $height_cm / 100;
            return round($weight_kg / ($height_m * $height_m), 2);
        }
        return null;
    }
    
    // Create new vitals record
    public function create() {
        // Auto-calculate BMI if weight and height are provided
        if ($this->weight_kg && $this->height_cm) {
            $this->bmi = $this->calculateBMI($this->weight_kg, $this->height_cm);
        }
        
        $query = "INSERT INTO " . $this->table_name . "
                (encounter_id, weight_kg, height_cm, bmi, blood_pressure, 
                heart_rate, temp_celsius, muac_cm)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("idddsddd", 
            $this->encounter_id,
            $this->weight_kg,
            $this->height_cm,
            $this->bmi,
            $this->blood_pressure,
            $this->heart_rate,
            $this->temp_celsius,
            $this->muac_cm
        );
        
        if ($stmt->execute()) {
            $this->vitals_id = $this->conn->insert_id;
            return true;
        }
        return false;
    }
    
    // Read all vitals
    public function readAll() {
        $query = "SELECT v.*, hs.patient_id, p.last_name, p.first_name
            FROM " . $this->table_name . " v
            LEFT JOIN health_service hs ON v.encounter_id = hs.encounter_id
            LEFT JOIN patient p ON hs.patient_id = p.patient_id
            ORDER BY v.created_at DESC";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Read single vitals record
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE vitals_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->vitals_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Get vitals by encounter
    public function getByEncounter($encounter_id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE encounter_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $encounter_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Update vitals
    public function update() {
        // Auto-calculate BMI if weight and height are provided
        if ($this->weight_kg && $this->height_cm) {
            $this->bmi = $this->calculateBMI($this->weight_kg, $this->height_cm);
        }
        
        $query = "UPDATE " . $this->table_name . "
                SET encounter_id = ?, weight_kg = ?, height_cm = ?, bmi = ?,
                blood_pressure = ?, heart_rate = ?, temp_celsius = ?, muac_cm = ?
                WHERE vitals_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("idddsdddi",
            $this->encounter_id,
            $this->weight_kg,
            $this->height_cm,
            $this->bmi,
            $this->blood_pressure,
            $this->heart_rate,
            $this->temp_celsius,
            $this->muac_cm,
            $this->vitals_id
        );
        
        return $stmt->execute();
    }
    
    // Delete vitals
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE vitals_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->vitals_id);
        return $stmt->execute();
    }
    
    // Get BMI Category
    public function getBMICategory($bmi) {
        if ($bmi < 18.5) return "Underweight";
        if ($bmi < 25) return "Normal";
        if ($bmi < 30) return "Overweight";
        return "Obese";
    }
}
?>