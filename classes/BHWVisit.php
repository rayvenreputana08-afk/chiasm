<?php
/**
 * BHW household visit logging class.
 */

require_once __DIR__ . '/../config/database.php';

class BHWVisit {
    private $conn;
    private $table_name = 'bhw_household_visit';

    public $visit_id;
    public $bhw_name;
    public $household_id;
    public $patient_id;
    public $visit_date;
    public $activity_type;
    public $notes;
    public $outcome;
    public $follow_up_date;

    public function __construct() {
        $this->conn = getConnection();
    }

    public function __destruct() {
        closeConnection($this->conn);
    }

    public function create() {
        $this->ensureTableExists();

        $query = 'INSERT INTO ' . $this->table_name . ' (bhw_name, household_id, patient_id, visit_date, activity_type, notes, outcome, follow_up_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = $this->conn->prepare($query);
        if ($stmt === false) {
            return false;
        }

        $household_id = $this->household_id ? (int)$this->household_id : null;
        $patient_id = $this->patient_id ? (int)$this->patient_id : null;
        $visit_date = $this->visit_date ?: date('Y-m-d');
        $stmt->bind_param('siiissss', $this->bhw_name, $household_id, $patient_id, $visit_date, $this->activity_type, $this->notes, $this->outcome, $this->follow_up_date);

        if ($stmt->execute()) {
            $this->visit_id = $this->conn->insert_id;
            return true;
        }

        return false;
    }

    public function readAll() {
        $this->ensureTableExists();

        $query = 'SELECT v.*, h.household_name, p.first_name, p.last_name FROM ' . $this->table_name . ' v LEFT JOIN household h ON h.household_id = v.household_id LEFT JOIN patient p ON p.patient_id = v.patient_id ORDER BY v.visit_date DESC, v.visit_id DESC';
        $result = $this->conn->query($query);
        if ($result === false) {
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    private function ensureTableExists() {
        $check = $this->conn->query("SHOW TABLES LIKE 'bhw_household_visit'");
        if ($check && $check->num_rows > 0) {
            return;
        }

        $sql = "CREATE TABLE IF NOT EXISTS bhw_household_visit (
            visit_id INT AUTO_INCREMENT PRIMARY KEY,
            bhw_name VARCHAR(100) NOT NULL,
            household_id INT NULL,
            patient_id INT NULL,
            visit_date DATE NOT NULL,
            activity_type VARCHAR(100) NOT NULL,
            notes TEXT,
            outcome VARCHAR(100),
            follow_up_date DATE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (household_id) REFERENCES household(household_id) ON DELETE SET NULL,
            FOREIGN KEY (patient_id) REFERENCES patient(patient_id) ON DELETE SET NULL
        ) ENGINE=InnoDB";

        $this->conn->query($sql);
    }
}
