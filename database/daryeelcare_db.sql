-- database/daryeelcare_db.sql
-- DaryeelCare · Phase 1: the database and the first two tables (users, patients)
-- Import in phpMyAdmin: Import > Choose file > Go   (or paste in the SQL tab)

CREATE DATABASE IF NOT EXISTS daryeelcare_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE daryeelcare_db;

-- 1. users: everyone who logs in (admin, doctor, patient)
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  phone         VARCHAR(20)  NOT NULL UNIQUE,          -- used to log in
  email         VARCHAR(100) NULL,
  password_hash VARCHAR(255) NOT NULL,                 -- from password_hash(), never the real password
  role          ENUM('admin','doctor','patient') NOT NULL DEFAULT 'patient',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,       -- 0 = account blocked
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. patients: extra details for users with role 'patient' (1 user : 1 patient)
CREATE TABLE patients (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL UNIQUE,
  gender        ENUM('male','female') NOT NULL,
  date_of_birth DATE NULL,
  address       VARCHAR(150) NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- First accounts (password for both: Daryeel@2026)
INSERT INTO users (full_name, phone, email, password_hash, role) VALUES
('Amina Hassan',     '0907000001', 'admin@daryeelcare.so', '$2y$10$ezdz58UNZMnFe3kOYEuh1eAtQXc6TgqhWYXlIMNBoGXolEKKKLXei', 'admin'),
('Dr. Abdi Warsame', '0907000002', 'abdi@daryeelcare.so',  '$2y$10$ezdz58UNZMnFe3kOYEuh1eAtQXc6TgqhWYXlIMNBoGXolEKKKLXei', 'doctor');
