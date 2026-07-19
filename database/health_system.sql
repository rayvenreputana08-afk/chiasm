-- =============================================
-- Community Health Information and Analytics
-- Database Schema for XAMPP MySQL
-- =============================================

-- Create Database
-- Create Database
CREATE DATABASE IF NOT EXISTS health_system;
USE health_system;

-- Disable checks and drop existing tables to allow re-import
SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE;

DROP TABLE IF EXISTS system_logs;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS service_program;
DROP TABLE IF EXISTS bhw_household_visit;
DROP TABLE IF EXISTS vitals;
DROP TABLE IF EXISTS encounter_detail;
DROP TABLE IF EXISTS health_service;
DROP TABLE IF EXISTS patient;
DROP TABLE IF EXISTS reminder;
DROP TABLE IF EXISTS household;
DROP TABLE IF EXISTS health_worker;
DROP TABLE IF EXISTS medical_provider;

-- =============================================
-- TABLE: MEDICAL_PROVIDER
-- =============================================
CREATE TABLE medical_provider (
    provider_id INT AUTO_INCREMENT PRIMARY KEY,
    provider_name VARCHAR(100) NOT NULL,
    address TEXT,
    designation ENUM('Clinic', 'Station') DEFAULT 'Clinic',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- TABLE: HEALTH_WORKER
-- =============================================
CREATE TABLE health_worker (
    worker_id INT AUTO_INCREMENT PRIMARY KEY,
    provider_id INT,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('Nurse', 'Doctor') NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (provider_id) REFERENCES medical_provider(provider_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- TABLE: HOUSEHOLD
-- =============================================
CREATE TABLE household (
    household_id INT AUTO_INCREMENT PRIMARY KEY,
    household_name VARCHAR(100) NOT NULL,
    household_head VARCHAR(100),
    address TEXT,
    contact_no VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- TABLE: PATIENT
-- =============================================
CREATE TABLE patient (
    patient_id INT AUTO_INCREMENT PRIMARY KEY,
    philhealth_no VARCHAR(50),
    nhts_id VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    sex ENUM('Male', 'Female') NOT NULL,
    birth_date DATE NOT NULL,
    address TEXT,  
    phone_no VARCHAR(50),
    family_no VARCHAR(50),
    purrok VARCHAR(100),
    civil_status ENUM('Single', 'Married', 'Widowed', 'Separated') DEFAULT 'Single',
    educ_attainment VARCHAR(50),
    employment_status VARCHAR(50),
    is_4ps BOOLEAN DEFAULT FALSE,
    has_philhealth BOOLEAN DEFAULT FALSE,
    is_indigent BOOLEAN DEFAULT FALSE,
    is_subsidized BOOLEAN DEFAULT FALSE,
    household_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (household_id) REFERENCES household(household_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- TABLE: PRIVACY_CONSENT_LOG
-- =============================================
CREATE TABLE privacy_consent_log (
    consent_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NULL,
    consent_scope VARCHAR(100) NOT NULL,
    consent_given BOOLEAN DEFAULT TRUE,
    consent_note TEXT,
    collected_by VARCHAR(100) NOT NULL,
    consented_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patient(patient_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- TABLE: DATA_ACCESS_REQUEST
-- =============================================
CREATE TABLE data_access_request (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NULL,
    requester_name VARCHAR(100) NOT NULL,
    request_type VARCHAR(50) NOT NULL,
    request_details TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    response_note TEXT,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patient(patient_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- TABLE: REMINDER
-- =============================================
CREATE TABLE reminder (
    reminder_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NULL,
    reminder_type VARCHAR(50) NOT NULL DEFAULT 'Immunization',
    title VARCHAR(100) NOT NULL,
    message TEXT,
    scheduled_for DATE NOT NULL,
    notification_method VARCHAR(20) NOT NULL DEFAULT 'in_app',
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    delivery_note TEXT,
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patient(patient_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- TABLE: HEALTH_SERVICE
-- =============================================
CREATE TABLE health_service (
    encounter_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    nature_of_visit VARCHAR(100),
    date_submitted DATE,
    overall_status ENUM('Pending', 'In Progress', 'Completed', 'Cancelled') DEFAULT 'Pending',
    encounter_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patient(patient_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- TABLE: ENCOUNTER_DETAIL
-- =============================================
CREATE TABLE encounter_detail (
    encounter_detail_id INT AUTO_INCREMENT PRIMARY KEY,
    encounter_id INT NOT NULL,
    worker_id INT,
    purpose_of_visit TEXT,
    symptoms_illness TEXT,
    treatment_medication TEXT,
    date_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (encounter_id) REFERENCES health_service(encounter_id) ON DELETE CASCADE,
    FOREIGN KEY (worker_id) REFERENCES health_worker(worker_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- TABLE: VITALS
-- =============================================
CREATE TABLE vitals (
    vitals_id INT AUTO_INCREMENT PRIMARY KEY,
    encounter_id INT NOT NULL,
    weight_kg DECIMAL(5,2),
    height_cm DECIMAL(5,2),
    bmi DECIMAL(4,2),
    blood_pressure VARCHAR(20),
    heart_rate INT,
    temp_celsius DECIMAL(4,2),
    muac_cm DECIMAL(4,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (encounter_id) REFERENCES health_service(encounter_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- TABLE: BHW_HOUSEHOLD_VISIT
-- =============================================
CREATE TABLE bhw_household_visit (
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
) ENGINE=InnoDB;

-- =============================================
-- TABLE: SERVICE_PROGRAM
-- =============================================
CREATE TABLE service_program (
    program_id INT AUTO_INCREMENT PRIMARY KEY,
    encounter_detail_id INT NOT NULL,
    program_type ENUM('NIP', 'Prenatal', 'FP') NOT NULL,
    fp_method_accepted VARCHAR(50),
    nip_vaccine_dose VARCHAR(100),
    feeding_type ENUM('EBF', 'IBF', 'Mixed') DEFAULT 'EBF',
    obstetric_g_p VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (encounter_detail_id) REFERENCES encounter_detail(encounter_detail_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- TABLE: USERS
-- =============================================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'nurse', 'doctor', 'patient') DEFAULT 'patient',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- TABLE: SYSTEM_LOGS
-- =============================================
CREATE TABLE system_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- INDEXES for better performance
-- =============================================
CREATE INDEX idx_patient_name ON patient(last_name, first_name);
CREATE INDEX idx_health_service_patient ON health_service(patient_id);
CREATE INDEX idx_health_service_date ON health_service(date_submitted);
CREATE INDEX idx_patient_household ON patient(household_id);
CREATE INDEX idx_detail_encounter ON encounter_detail(encounter_id);
CREATE INDEX idx_vitals_encounter ON vitals(encounter_id);
CREATE INDEX idx_program_detail ON service_program(encounter_detail_id);
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_logs_user ON system_logs(user_id);
CREATE INDEX idx_logs_created ON system_logs(created_at);

-- =============================================
-- SAMPLE DATA
-- =============================================

-- Insert default providers for sample health workers
INSERT INTO medical_provider (provider_name, address, designation) VALUES
('Main Health Center', '123 Barangay Road, Municipality', 'Clinic'),
('Rural Outreach Station', '456 Sitio St., Municipality', 'Station');

-- Insert default admin user
INSERT IGNORE INTO users (username, email, password_hash, role) VALUES
('admin', 'admin@healthsystem.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample health workers
INSERT IGNORE INTO health_worker (provider_id, full_name, role, email) VALUES
(1, 'MA. Cecilia E. Bayot', 'Nurse', 'cecilia@healthsystem.com'),
(2, 'Lovely  T . Lanza', 'Nurse', 'Lovelylanza@healthsystem.com'),
(3, 'Dr. Jose Emnanuel D. diaz ', 'Doctor', 'JoseEmnanuel@healthsystem.com');

-- Restore session settings
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
SET SQL_MODE=@OLD_SQL_MODE;