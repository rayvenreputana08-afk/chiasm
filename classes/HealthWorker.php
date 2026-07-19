<?php
/**
 * HealthWorker Class
 * Handles all health worker-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class HealthWorker {
    private $conn;
    private $table_name = "health_worker";
    
    // Properties
    public $worker_id;
    public $provider_id;
    public $full_name;
    public $role;
    public $email;
    
    public function __construct() {
        $this->conn = getConnection();
    }
    
    public function __destruct() {
        closeConnection($this->conn);
    }
    
    // Create new health worker
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                (provider_id, full_name, role, email)
                VALUES (?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("isss", 
            $this->provider_id,
            $this->full_name,
            $this->role,
            $this->email
        );
        
        if ($stmt->execute()) {
            $this->worker_id = $this->conn->insert_id;
            return true;
        }
        return false;
    }
    
    // Read all health workers
    public function readAll() {
        $query = "SELECT hw.*, mp.provider_name, mp.designation 
                FROM " . $this->table_name . " hw
                LEFT JOIN medical_provider mp ON hw.provider_id = mp.provider_id
                ORDER BY hw.full_name";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Read single health worker
    public function readOne() {
        $query = "SELECT hw.*, mp.provider_name, mp.designation 
                FROM " . $this->table_name . " hw
                LEFT JOIN medical_provider mp ON hw.provider_id = mp.provider_id
                WHERE hw.worker_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->worker_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Update health worker
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET provider_id = ?, full_name = ?, role = ?, email = ?
                WHERE worker_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("isssi",
            $this->provider_id,
            $this->full_name,
            $this->role,
            $this->email,
            $this->worker_id
        );
        
        return $stmt->execute();
    }
    
    // Delete health worker
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE worker_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->worker_id);
        return $stmt->execute();
    }
    
    // Get workers by role
    public function getByRole($role) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE role = ? ORDER BY full_name";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $role);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>