-- Web-Based Clearance Management System for CBIT Students (Saint Joseph Institute of Technology)
-- Import in phpMyAdmin (Import tab). It creates its own database: sjit_clearance
CREATE DATABASE IF NOT EXISTS sjit_clearance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sjit_clearance;

-- step 1 = any order, step 2 = College Dean (after all step 1), step 3 = Registrar (after the Dean)
CREATE TABLE offices(
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(80) NOT NULL UNIQUE,
 grp ENUM('Offices','Laboratories') NOT NULL,
 step TINYINT NOT NULL,
 sort TINYINT NOT NULL
);
CREATE TABLE users(
 id INT AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(100) NOT NULL,
 username VARCHAR(50) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','office','student') NOT NULL,
 office_id INT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY(office_id) REFERENCES offices(id)
);
CREATE TABLE students(
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_no VARCHAR(20) NOT NULL UNIQUE,
 full_name VARCHAR(100) NOT NULL,
 program VARCHAR(20) NOT NULL,
 year_level TINYINT NOT NULL,
 user_id INT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE terms(
 id INT AUTO_INCREMENT PRIMARY KEY,
 school_year VARCHAR(9) NOT NULL,
 semester ENUM('1st Semester','2nd Semester','Summer') NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 0,
 UNIQUE KEY one_term(school_year,semester)
);
CREATE TABLE clearances(
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 term_id INT NOT NULL,
 status ENUM('In progress','Completed') NOT NULL DEFAULT 'In progress',
 requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 completed_at DATETIME NULL,
 UNIQUE KEY one_per_term(student_id,term_id),
 FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE,
 FOREIGN KEY(term_id) REFERENCES terms(id)
);
CREATE TABLE clearance_items(
 id INT AUTO_INCREMENT PRIMARY KEY,
 clearance_id INT NOT NULL,
 office_id INT NOT NULL,
 status ENUM('Pending','Cleared','On hold') NOT NULL DEFAULT 'Pending',
 remarks VARCHAR(255) NOT NULL DEFAULT '',
 acted_by INT NULL,
 acted_at DATETIME NULL,
 UNIQUE KEY one_per_office(clearance_id,office_id),
 FOREIGN KEY(clearance_id) REFERENCES clearances(id) ON DELETE CASCADE,
 FOREIGN KEY(office_id) REFERENCES offices(id),
 FOREIGN KEY(acted_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE activity_log(
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NULL,
 action VARCHAR(40) NOT NULL,
 details VARCHAR(255),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
);
INSERT INTO offices(name,grp,step,sort) VALUES
('Library','Offices',1,1),('Student Personnel Services','Offices',1,2),('Book Center','Offices',1,3),('Assessment','Offices',1,4),
('Computer Laboratory','Laboratories',1,5),('College Governor','Laboratories',1,6),('Supreme Student Council','Laboratories',1,7),
('College Dean','Offices',2,8),('Registrar','Offices',3,9);
INSERT INTO terms(school_year,semester,is_active) VALUES('2026-2027','1st Semester',1);
-- Demo accounts and sample clearances are created automatically on the first page visit.
