<?php
/**
 * MedicalProvider Class
 * Handles all medical provider-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class MedicalProvider {
    private $conn;
    private $table_name = "medical_provider";
    
    // Properties
    public $provider_id;
    public $provider_name;
    public $address;
    public $designation;
    
    public function __construct() {
        $this->conn = getConnection();
    }
    
    public function __destruct() {
        closeConnection($this->conn);
    }
    
    // Create new medical provider
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                (provider_name, address, designation)
                VALUES (?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sss", 
            $this->provider_name,
            $this->address,
            $this->designation
        );
        
        if ($stmt->execute()) {
            $this->provider_id = $this->conn->insert_id;
            return true;
        }
        return false;
    }
    
    // Read all medical providers
    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY provider_name";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Read single medical provider
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE provider_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->provider_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Update medical provider
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET provider_name = ?, address = ?, designation = ?
                WHERE provider_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sssi",
            $this->provider_name,
            $this->address,
            $this->designation,
            $this->provider_id
        );
        
        return $stmt->execute();
    }
    
    // Delete medical provider
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE provider_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->provider_id);
        return $stmt->execute();
    }
}
?>