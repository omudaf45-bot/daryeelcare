-- database/phase2_departments.sql
-- DaryeelCare · Phase 2 (Chapter 8 CRUD): departments and doctors
-- Run it once in phpMyAdmin: click daryeelcare_db > SQL tab > paste > Go

USE daryeelcare_db;

-- 3. departments: the sections of the clinic
CREATE TABLE departments (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80)  NOT NULL UNIQUE,      -- two departments cannot have the same name
  description VARCHAR(255) NULL,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,   -- 1 = active, 0 = deactivated
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. doctors: extra details for users with role 'doctor' (1 user : 1 doctor)
CREATE TABLE doctors (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL UNIQUE,
  department_id  INT NOT NULL,
  specialization VARCHAR(100) NULL,
  FOREIGN KEY (user_id)       REFERENCES users(id),
  FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

-- First departments
INSERT INTO departments (name, description) VALUES
('General Medicine', 'Common illnesses, check-ups and first treatment'),
('Paediatrics',      'Medical care for babies and children'),
('Maternity',        'Pregnancy check-ups and care for mothers');

-- Dr. Abdi (user 2 from Phase 1) works in General Medicine
INSERT INTO doctors (user_id, department_id, specialization)
SELECT id, 1, 'General practitioner' FROM users WHERE phone = '0907000002';
