<?php
require 'config/database.php';
$conn = getConnection();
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
$result = $conn->query($sql);
echo $result ? 'created' : 'failed';
echo PHP_EOL;
echo $conn->error;
closeConnection($conn);
