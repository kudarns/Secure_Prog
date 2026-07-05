-- =====================================================================
-- SECR4483 SECURE PROGRAMMING: ALTERNATIVE ASSESSMENT
-- SECURE DB SCHEMA & INITIALIZATION SCRIPT: medic_vault_db
-- Refactor notes vs. the legacy schema.sql:
--   1. staff_credentials.auth_key_hash now stores Argon2id hashes
--      (PASSWORD_ARGON2ID via PHP password_hash()), not MD5.
--   2. A dedicated least-privilege application role is created instead of
--      the application connecting as root (see GRANTs at the bottom).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `medic_vault_db`
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE `medic_vault_db`;

-- ---------------------------------------------------------------------
-- TABLE STRUCTURE FOR: patient_records
-- Used by: search.php and crypto_vault.php
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `patient_records`;
CREATE TABLE `patient_records` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `illness_history` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TABLE STRUCTURE FOR: staff_credentials
-- Used by: auth.php
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `staff_credentials`;
CREATE TABLE `staff_credentials` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `auth_key_hash` VARCHAR(255) NOT NULL, -- Argon2id hash (PASSWORD_ARGON2ID)
  `role` VARCHAR(50) NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SEED DATA
-- =====================================================================

INSERT INTO `patient_records` (`name`, `illness_history`) VALUES
('John Doe', 'DIAGNOSIS: Stage-2 Carcinoma. TREATMENT: Chemotherapy cycle 1. STATUS: Critical.'),
('Jane Smith', 'DIAGNOSIS: Stage-2 Carcinoma. TREATMENT: Radiation therapy. STATUS: Stable.'),
('Robert Thorne', 'DIAGNOSIS: Acute Type-2 Diabetes. TREATMENT: Insulin regimen. STATUS: Managed.'),
('Siti Aminah', 'DIAGNOSIS: Acute Type-2 Diabetes. TREATMENT: Metformin regimen. STATUS: Monitored.');

-- Argon2id hashes below were generated with:
--   password_hash($key, PASSWORD_ARGON2ID, ['memory_cost' => 1<<17, 'time_cost' => 4, 'threads' => 2])
-- Plaintext auth keys (for grading/demo purposes only -- never store plaintext in production):
--   'testkey123'   -> dr_faizal
--   'doctorsecret' -> dr_sharifah
INSERT INTO `staff_credentials` (`username`, `auth_key_hash`, `role`) VALUES
('dr_faizal', '$argon2id$v=19$m=131072,t=4,p=2$OEFzZWthOXRxbk51Zk9ITQ$vpaMlC21CrrhbK1UurSu0m4oRanJdAZExbAyonKvOLA', 'Consultant Physician'),
('dr_sharifah', '$argon2id$v=19$m=131072,t=4,p=2$VjBDWTlHRDJDcXVDVlZrUA$j/HNIA181btoloo8FDw7M/jkGO4PVYfwrZxWj7dvXak', 'Chief Medical Officer');

-- =====================================================================
-- LEAST-PRIVILEGE APPLICATION ROLE
-- The legacy deployment connected to MySQL as `root` (see case study,
-- search.php comment). The application should never hold DDL, GRANT, or
-- cross-schema privileges -- only the exact DML it needs.
-- =====================================================================
CREATE USER IF NOT EXISTS 'app_medvault_reader'@'localhost' IDENTIFIED BY 'change-me-to-a-strong-generated-password';
GRANT SELECT, INSERT, UPDATE ON `medic_vault_db`.`patient_records` TO 'app_medvault_reader'@'localhost';
GRANT SELECT ON `medic_vault_db`.`staff_credentials` TO 'app_medvault_reader'@'localhost';
FLUSH PRIVILEGES;

-- =====================================================================
-- END OF SCRIPT
-- =====================================================================
