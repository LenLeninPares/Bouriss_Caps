-- ============================================================
--  SCMS - Student Concern Management System
--  Database: scms_db
-- ============================================================

CREATE DATABASE IF NOT EXISTS scms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE scms_db;

DROP TABLE IF EXISTS sla_escalations;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS attachments;
DROP TABLE IF EXISTS concerns;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(180) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('superadmin','admin','staff') DEFAULT 'staff',
    department  ENUM('Academic','Financial','Welfare','IT') DEFAULT 'Academic',
    is_active   TINYINT(1) DEFAULT 1,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE concerns (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    ticket_no       VARCHAR(20) NOT NULL UNIQUE,
    student_name    VARCHAR(120),
    student_email   VARCHAR(180),
    student_id      VARCHAR(30),
    program         VARCHAR(80),
    is_anonymous    TINYINT(1) DEFAULT 0,
    category        ENUM('Academic','Financial','Welfare') NOT NULL,
    subject         VARCHAR(200) NOT NULL,
    description     TEXT NOT NULL,
    urgency         ENUM('Low','Medium','High','Critical') DEFAULT 'Medium',
    status          ENUM('Submitted','Routed','Read','Screened','Resolved','Escalated') DEFAULT 'Submitted',
    assigned_to     INT NULL,
    department      ENUM('Academic','Financial','Welfare') NOT NULL,
    sla_deadline_read       DATETIME,
    sla_deadline_screening  DATETIME,
    resolution_note TEXT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE attachments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    concern_id  INT NOT NULL,
    filename    VARCHAR(255) NOT NULL,
    filepath    VARCHAR(400) NOT NULL,
    filetype    VARCHAR(60),
    filesize    INT,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (concern_id) REFERENCES concerns(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE audit_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    concern_id  INT NULL,
    actor_id    INT NULL,
    actor_name  VARCHAR(120),
    action      VARCHAR(80) NOT NULL,
    old_value   TEXT,
    new_value   TEXT,
    ip_address  VARCHAR(45),
    notes       TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    concern_id  INT NOT NULL,
    recipient   VARCHAR(180) NOT NULL,
    type        ENUM('email','system') DEFAULT 'system',
    subject     VARCHAR(200),
    message     TEXT,
    is_sent     TINYINT(1) DEFAULT 0,
    sent_at     DATETIME,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (concern_id) REFERENCES concerns(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE sla_escalations (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    concern_id   INT NOT NULL,
    rule         VARCHAR(80),
    triggered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (concern_id) REFERENCES concerns(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE admin_notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    concern_id  INT NOT NULL,
    ticket_no   VARCHAR(20) NOT NULL,
    type        ENUM('SLA_WARNING','SLA_BREACH','ESCALATED') DEFAULT 'SLA_WARNING',
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_concern (concern_id),
    INDEX idx_read (is_read),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (concern_id) REFERENCES concerns(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Seed Users  (password = "password") ──────────────────────
INSERT INTO users (name, email, password, role, department) VALUES
('Super Admin',    'admin@scms.edu',     '$2y$10$oajv3KjQV2cDSN3uZ5SRg.tG8rrYKP8/484nbZp94FmymZwuXVEXm', 'superadmin', 'Academic'),
('Academic Staff', 'academic@scms.edu',  '$2y$10$oajv3KjQV2cDSN3uZ5SRg.tG8rrYKP8/484nbZp94FmymZwuXVEXm', 'staff',      'Academic'),
('Finance Staff',  'finance@scms.edu',   '$2y$10$oajv3KjQV2cDSN3uZ5SRg.tG8rrYKP8/484nbZp94FmymZwuXVEXm', 'staff',      'Financial'),
('Welfare Staff',  'welfare@scms.edu',   '$2y$10$oajv3KjQV2cDSN3uZ5SRg.tG8rrYKP8/484nbZp94FmymZwuXVEXm', 'staff',      'Welfare');
