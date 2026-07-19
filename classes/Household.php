<?php
/**
 * Household Class
 * Handles household and family linkage for patients.
 */

require_once __DIR__ . '/../config/database.php';

class Household {
    private $conn;
    private $table_name = 'household';

    public $household_id;
    public $household_name;
    public $household_head;
    public $address;
    public $contact_no;
    public $notes;

    public function __construct() {
        $this->conn = getConnection();
    }

    public function __destruct() {
        closeConnection($this->conn);
    }

    public function create() {
        $query = 'INSERT INTO ' . $this->table_name . ' (household_name, household_head, address, contact_no, notes) VALUES (?, ?, ?, ?, ?)';
        $stmt = $this->conn->prepare($query);

        if ($stmt === false) {
            return false;
        }

        $stmt->bind_param('sssss', $this->household_name, $this->household_head, $this->address, $this->contact_no, $this->notes);

        if ($stmt->execute()) {
            $this->household_id = $this->conn->insert_id;
            return true;
        }

        return false;
    }

    public function readAll() {
        $query = 'SELECT * FROM ' . $this->table_name . ' ORDER BY household_name';
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function readOne() {
        $query = 'SELECT * FROM ' . $this->table_name . ' WHERE household_id = ?';
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('i', $this->household_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function update() {
        $query = 'UPDATE ' . $this->table_name . ' SET household_name = ?, household_head = ?, address = ?, contact_no = ?, notes = ? WHERE household_id = ?';
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('sssssi', $this->household_name, $this->household_head, $this->address, $this->contact_no, $this->notes, $this->household_id);
        return $stmt->execute();
    }

    public function delete() {
        $memberCount = $this->getMemberCount();
        if ($memberCount > 0) {
            return false;
        }

        $query = 'DELETE FROM ' . $this->table_name . ' WHERE household_id = ?';
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('i', $this->household_id);
        return $stmt->execute();
    }

    public function getMemberCount() {
        $query = 'SELECT COUNT(*) as total FROM patient WHERE household_id = ?';
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('i', $this->household_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return (int)($row['total'] ?? 0);
    }

    public function getMembers() {
        $query = 'SELECT patient_id, last_name, first_name, middle_name, sex, birth_date, phone_no FROM patient WHERE household_id = ? ORDER BY last_name, first_name';
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('i', $this->household_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>