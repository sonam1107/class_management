-- ============================================================
--  Class Management System - database schema
--  Database : db_cls
-- ============================================================

CREATE DATABASE IF NOT EXISTS db_cls
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_cls;

-- ------------------------------------------------------------
-- 1. department
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS department (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    department_name VARCHAR(100)  NOT NULL,
    description     TEXT          NULL,
    location        VARCHAR(150)  NULL,
    status          ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    PRIMARY KEY (id),
    UNIQUE KEY uq_department_name (department_name)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. course
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS course (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    course_name   VARCHAR(100)     NOT NULL,
    duration      VARCHAR(50)      NOT NULL,          -- e.g. "3 Years"
    no_of_sem     TINYINT UNSIGNED NOT NULL,
    department_id INT UNSIGNED     NOT NULL,
    description   TEXT             NULL,
    status        ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    PRIMARY KEY (id),
    KEY idx_course_department (department_id),
    CONSTRAINT fk_course_department
        FOREIGN KEY (department_id) REFERENCES department (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. class
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS class (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    class_name VARCHAR(100)     NOT NULL,
    course_id  INT UNSIGNED     NOT NULL,
    semester   TINYINT UNSIGNED NOT NULL,
    section    VARCHAR(10)      NOT NULL,
    PRIMARY KEY (id),
    KEY idx_class_course (course_id),
    CONSTRAINT fk_class_course
        FOREIGN KEY (course_id) REFERENCES course (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. faculty
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS faculty (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    faculty_name  VARCHAR(100) NOT NULL,
    mobile_no     VARCHAR(15)  NOT NULL,
    address       TEXT         NULL,
    department_id INT UNSIGNED NOT NULL,
    email         VARCHAR(150) NOT NULL,
    status        ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    PRIMARY KEY (id),
    UNIQUE KEY uq_faculty_email (email),
    KEY idx_faculty_department (department_id),
    CONSTRAINT fk_faculty_department
        FOREIGN KEY (department_id) REFERENCES department (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Sample data (optional - safe to remove)
-- ------------------------------------------------------------
INSERT IGNORE INTO department (id, department_name, description, location, status) VALUES
 (1, 'Computer Science', 'Department of Computer Science and IT', 'Block A', 'Active'),
 (2, 'Commerce',         'Department of Commerce and Management', 'Block B', 'Active');

INSERT IGNORE INTO course (id, course_name, duration, no_of_sem, department_id, description, status) VALUES
 (1, 'BCA',  '3 Years', 6, 1, 'Bachelor of Computer Applications', 'Active'),
 (2, 'B.Com','3 Years', 6, 2, 'Bachelor of Commerce',              'Active');

INSERT IGNORE INTO class (id, class_name, course_id, semester, section) VALUES
 (1, 'BCA 1st Year', 1, 1, 'A'),
 (2, 'B.Com 2nd Year', 2, 3, 'B');

INSERT IGNORE INTO faculty (id, faculty_name, mobile_no, address, department_id, email, status) VALUES
 (1, 'Ravi Kumar',  '9876543210', 'Sector 12, Delhi', 1, 'ravi.kumar@example.com',  'Active'),
 (2, 'Anita Verma', '9123456780', 'MG Road, Agra',    2, 'anita.verma@example.com', 'Active');
