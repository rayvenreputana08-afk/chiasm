<?php
/**
 * Patient Class
 * Handles all patient-related database operations
 */

require_once __DIR__ . '/../config/database.php';

class Patient {
    private $conn;
    private $table_name = "patient";
    
    // Properties
    public $patient_id;
    public $philhealth_no;
    public $nhts_id;
    public $last_name;
    public $first_name;
    public $middle_name;
    public $sex;
    public $birth_date;
    public $address;
    public $phone_no;
    public $family_no;
    public $purrok;
    public $civil_status;
    public $educ_attainment;
    public $employment_status;
    public $is_4ps;
    public $has_philhealth;
    public $is_indigent;
    public $is_subsidized;
    public $household_id;
    
    public function __construct() {
        $this->conn = getConnection();
    }
    
    public function __destruct() {
        closeConnection($this->conn);
    }
    
    // Create new patient
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                (philhealth_no, nhts_id, last_name, first_name, middle_name, 
                sex, birth_date, address, phone_no, family_no, purrok, civil_status, educ_attainment, 
                employment_status, is_4ps, has_philhealth, is_indigent, is_subsidized, household_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);

        if ($stmt === false) {
            return false;
        }

        $is_4ps = $this->is_4ps ? 1 : 0;
        $has_philhealth = $this->has_philhealth ? 1 : 0;
        $is_indigent = $this->is_indigent ? 1 : 0;
        $is_subsidized = $this->is_subsidized ? 1 : 0;
        $household_id = $this->household_id !== null && $this->household_id !== '' ? (int)$this->household_id : null;
        $types = str_repeat('s', 14) . 'iiiii';
        $stmt->bind_param($types, 
            $this->philhealth_no,
            $this->nhts_id,
            $this->last_name,
            $this->first_name,
            $this->middle_name,
            $this->sex,
            $this->birth_date,
            $this->address,
            $this->phone_no,
            $this->family_no,
            $this->purrok,
            $this->civil_status,
            $this->educ_attainment,
            $this->employment_status,
            $is_4ps,
            $has_philhealth,
            $is_indigent,
            $is_subsidized,
            $household_id
        );
        
        if ($stmt->execute()) {
            $this->patient_id = $this->conn->insert_id;
            return true;
        }
        return false;
    }
    
    // Read all patients
    public function readAll() {
        $query = "SELECT p.*, h.household_name, h.address AS household_address, h.contact_no AS household_contact_no 
                FROM " . $this->table_name . " p
                LEFT JOIN household h ON p.household_id = h.household_id
                ORDER BY p.last_name, p.first_name";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Read single patient
    public function readOne() {
        $query = "SELECT p.*, h.household_name, h.address AS household_address, h.contact_no AS household_contact_no 
                FROM " . $this->table_name . " p
                LEFT JOIN household h ON p.household_id = h.household_id
                WHERE p.patient_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->patient_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Update patient
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET philhealth_no = ?, nhts_id = ?, last_name = ?, first_name = ?,
                middle_name = ?, sex = ?, birth_date = ?, address = ?, phone_no = ?,
                family_no = ?, purrok = ?, civil_status = ?, educ_attainment = ?, employment_status = ?, is_4ps = ?, has_philhealth = ?, is_indigent = ?, is_subsidized = ?, household_id = ?
                WHERE patient_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $is_4ps = $this->is_4ps ? 1 : 0;
        $has_philhealth = $this->has_philhealth ? 1 : 0;
        $is_indigent = $this->is_indigent ? 1 : 0;
        $is_subsidized = $this->is_subsidized ? 1 : 0;
        $household_id = $this->household_id !== null && $this->household_id !== '' ? (int)$this->household_id : null;
        $types = str_repeat('s', 14) . 'iiiiii';
        $stmt->bind_param($types,
            $this->philhealth_no,
            $this->nhts_id,
            $this->last_name,
            $this->first_name,
            $this->middle_name,
            $this->sex,
            $this->birth_date,
            $this->address,
            $this->phone_no,
            $this->family_no,
            $this->purrok,
            $this->civil_status,
            $this->educ_attainment,
            $this->employment_status,
            $is_4ps,
            $has_philhealth,
            $is_indigent,
            $is_subsidized,
            $household_id,
            $this->patient_id
        );
        
        return $stmt->execute();
    }
    
    // Delete patient
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE patient_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->patient_id);
        return $stmt->execute();
    }
    
    // Search patients
    public function search($keyword) {
        $query = "SELECT p.*, h.household_name, h.address AS household_address, h.contact_no AS household_contact_no 
                FROM " . $this->table_name . " p
                LEFT JOIN household h ON p.household_id = h.household_id
                WHERE p.last_name LIKE ? OR p.first_name LIKE ? OR p.philhealth_no LIKE ? OR p.phone_no LIKE ? OR p.patient_id LIKE ? OR p.nhts_id LIKE ?
                ORDER BY p.last_name, p.first_name";
        
        $keyword = "%$keyword%";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ssssss", $keyword, $keyword, $keyword, $keyword, $keyword, $keyword);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>