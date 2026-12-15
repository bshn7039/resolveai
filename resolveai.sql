-- ResolveAI Database Schema & Seed Data (Exp 10)
CREATE DATABASE IF NOT EXISTS resolveai
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE resolveai;

DROP TABLE IF EXISTS ticket_replies;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  roll_emp_id VARCHAR(30) NOT NULL,
  department VARCHAR(60) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_code VARCHAR(20) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  category ENUM('Network', 'Hardware', 'Software', 'Account', 'Other') NOT NULL DEFAULT 'Other',
  priority ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
  description TEXT NOT NULL,
  location VARCHAR(100) NULL,
  status ENUM('Open', 'In Progress', 'Resolved') NOT NULL DEFAULT 'Open',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ticket_replies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  sender_id INT NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_replies_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  CONSTRAINT fk_replies_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed Accounts:
-- Admin: admin@campus.edu / Admin@123
-- User 1: aarav@campus.edu / Student@123
-- User 2: priya@campus.edu / Student@123
INSERT INTO users (full_name, roll_emp_id, department, email, phone, password_hash, role) VALUES
('IT System Admin', 'EMP-IT-001', 'Administration', 'admin@campus.edu', '9999900001', '$2y$10$Onsu6HE5iOQqyQMHBfhrD.xbG8MUwcKViTY6uQ0YmC2tOUndngVo2', 'admin'),
('Aarav Sharma', 'CE2026-042', 'Computer Engineering', 'aarav@campus.edu', '9876543210', '$2y$10$oYaRZvzZFTOIxMgbs3JK1e1VdovvGnj0nZiyA6TBglVM7xHrw6zvW', 'user'),
('Priya Patel', 'IT2026-019', 'Information Technology', 'priya@campus.edu', '9876543211', '$2y$10$oYaRZvzZFTOIxMgbs3JK1e1VdovvGnj0nZiyA6TBglVM7xHrw6zvW', 'user');

INSERT INTO tickets (ticket_code, user_id, title, category, priority, description, location, status) VALUES
('TKT-1001', 2, 'Lab 302 Wi-Fi dropping every 5 minutes', 'Network', 'High', 'Campus-5G disconnects across row B machines during practical lab.', 'Lab 302, Block B', 'Open'),
('TKT-1002', 2, 'Classroom 104 projector HDMI no signal', 'Hardware', 'Medium', 'Projector powers on but displays No Signal from podium HDMI cable.', 'Room 104, Main Building', 'In Progress'),
('TKT-1003', 3, 'Student portal password reset locked', 'Account', 'Medium', 'Account locked after three attempts while updating semester form.', '19.07600, 72.87770', 'Resolved'),
('TKT-1004', 2, 'XAMPP Apache port 80 conflict on PC-12', 'Software', 'Low', 'Apache fails to start in XAMPP control panel on workstation 12.', 'CE Lab 2', 'Resolved');

INSERT INTO ticket_replies (ticket_id, sender_id, message) VALUES
(1, 1, 'Thanks for reporting. Checking access point AP-B302 channel congestion now.'),
(2, 1, 'Technician assigned with spare HDMI-to-DisplayPort adapter.'),
(3, 1, 'Portal lockout cleared. Please sign in with your updated password.'),
(3, 3, 'Confirmed, I can sign in now. Thank you!');
