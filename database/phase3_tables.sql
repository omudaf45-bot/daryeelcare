-- database/phase3_tables.sql
-- DaryeelCare · Part B: the last four tables. Run once: daryeelcare_db > SQL tab > paste > Go

USE daryeelcare_db;

-- 5. doctor_schedules: the days and hours each doctor works
CREATE TABLE doctor_schedules (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id    INT NOT NULL,
  day_of_week  TINYINT NOT NULL,              -- 1 = Monday ... 7 = Sunday (same as PHP date('N'))
  start_time   TIME NOT NULL,                 -- e.g. 08:00
  end_time     TIME NOT NULL,                 -- e.g. 12:00
  slot_minutes TINYINT NOT NULL DEFAULT 20,   -- length of one appointment
  UNIQUE (doctor_id, day_of_week),            -- one schedule per doctor per day
  FOREIGN KEY (doctor_id) REFERENCES doctors(id)
) ENGINE=InnoDB;

-- 6. appointments: every booking
CREATE TABLE appointments (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  patient_id       INT NOT NULL,
  doctor_id        INT NOT NULL,
  appointment_date DATE NOT NULL,
  appointment_time TIME NOT NULL,
  reason           VARCHAR(255) NULL,
  status           ENUM('booked','completed','cancelled','no_show') NOT NULL DEFAULT 'booked',
  cancel_reason    VARCHAR(255) NULL,
  slot_active      TINYINT(1) NULL DEFAULT 1,  -- 1 = time is taken, NULL = cancelled (time is free again)
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (doctor_id, appointment_date, appointment_time, slot_active),   -- no double booking (BR-2)
  FOREIGN KEY (patient_id) REFERENCES patients(id),
  FOREIGN KEY (doctor_id)  REFERENCES doctors(id)
) ENGINE=InnoDB;

-- 7. visits: what the doctor recorded (one visit per appointment)
CREATE TABLE visits (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT NOT NULL UNIQUE,
  diagnosis      VARCHAR(255) NOT NULL,
  prescription   TEXT NULL,
  notes          TEXT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;

-- 8. lab_results: tests of a visit, with an optional file
CREATE TABLE lab_results (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  visit_id   INT NOT NULL,
  test_name  VARCHAR(100) NOT NULL,
  result     VARCHAR(255) NULL,
  file_path  VARCHAR(255) NULL,               -- random file name inside uploads/
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (visit_id) REFERENCES visits(id)
) ENGINE=InnoDB;
