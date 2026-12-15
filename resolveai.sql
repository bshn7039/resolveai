-- ResolveAI Enterprise Service Desk — MySQL Schema & Commercial Seed Data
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
  company_name VARCHAR(100) NOT NULL,
  job_title VARCHAR(80) NOT NULL DEFAULT 'Team Member',
  department VARCHAR(60) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user', 'agent', 'admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_code VARCHAR(20) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  assigned_to INT NULL,
  product_area VARCHAR(80) NOT NULL DEFAULT 'Core Platform',
  title VARCHAR(150) NOT NULL,
  category ENUM('Network & VPN', 'Hardware & Devices', 'Software & SaaS', 'Access & SSO', 'Billing & Ops', 'Other') NOT NULL DEFAULT 'Other',
  priority ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
  description TEXT NOT NULL,
  location VARCHAR(100) NULL,
  status ENUM('Open', 'In Progress', 'Waiting on Customer', 'Resolved') NOT NULL DEFAULT 'Open',
  sla_due_at DATETIME NOT NULL,
  resolved_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_tickets_assignee FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE ticket_replies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  sender_id INT NOT NULL,
  is_internal TINYINT(1) NOT NULL DEFAULT 0,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_replies_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  CONSTRAINT fk_replies_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Commercial Demo Credentials:
-- Admin:    admin@resolveai.io / Admin@123
-- Agent:    maya@resolveai.io / Support@123
-- Customer: alex@acme-cloud.com / Demo@123
-- Customer: priya@fintechops.io / Demo@123
INSERT INTO users (full_name, company_name, job_title, department, email, phone, password_hash, role) VALUES
('Jordan Vance', 'ResolveAI HQ', 'Head of IT Operations', 'IT & Security', 'admin@resolveai.io', '4155550100', '$2y$10$SKYz8wXU3PTjPEcOBwTBSej.OUGAvPZQXUcUlILGeoy7gWeCtMRIu', 'admin'),
('Maya Lin', 'ResolveAI HQ', 'Senior Support Engineer', 'Customer Operations', 'maya@resolveai.io', '4155550101', '$2y$10$faYjGsur3sp29k2hYfd4Mu/9CTu4zQby9YjEektOYiHbsm5jXxEwy', 'agent'),
('Alex Mercer', 'Acme Cloud Inc.', 'DevOps Lead', 'Engineering', 'alex@acme-cloud.com', '4155550142', '$2y$10$weelENSr7Oj7oXVpa7lMcugHyo9LhzANSDzhLV7ahEVQIhFNAVVMW', 'user'),
('Priya Nair', 'FinTech Ops', 'Finance Systems Manager', 'Finance', 'priya@fintechops.io', '4155550188', '$2y$10$weelENSr7Oj7oXVpa7lMcugHyo9LhzANSDzhLV7ahEVQIhFNAVVMW', 'user');

INSERT INTO tickets (ticket_code, user_id, assigned_to, product_area, title, category, priority, description, location, status, sla_due_at, resolved_at) VALUES
('INC-1001', 3, 2, 'Cloud VPN', 'Production VPN gateway dropping EU-West tunnels', 'Network & VPN', 'Critical', 'Site-to-site WireGuard tunnel resets every 180 seconds affecting 40 engineers.', 'San Francisco HQ · Floor 4', 'Open', DATE_ADD(NOW(), INTERVAL 2 HOUR), NULL),
('INC-1002', 3, 2, 'SSO & Identity', 'Okta SAML assertion failing for new engineering hires', 'Access & SSO', 'High', 'New hires receive Invalid NameID format after provisioning in Workspace.', 'Remote · 37.77490, -122.41940', 'In Progress', DATE_ADD(NOW(), INTERVAL 4 HOUR), NULL),
('INC-1003', 4, 1, 'Billing & API', 'Invoice webhook returning 502 on Stripe renewal events', 'Billing & Ops', 'High', 'Automated monthly renewal webhooks time out after 5 seconds on v2 endpoint.', 'New York Office · Suite 12', 'Waiting on Customer', DATE_ADD(NOW(), INTERVAL 6 HOUR), NULL),
('INC-1004', 3, 2, 'Workstation Fleet', 'MacBook Pro M4 MDM profile stuck on FileVault escrow', 'Hardware & Devices', 'Medium', 'Device enrolled in MDM but key escrow status remains pending after reboot.', 'Austin Hub · Desk B14', 'Resolved', DATE_SUB(NOW(), INTERVAL 2 HOUR), NOW()),
('INC-1005', 4, 1, 'Core Platform', 'Enable SOC-2 audit log retention export for Q4', 'Software & SaaS', 'Low', 'Requesting scheduled XML/CSV export access for quarterly compliance review.', 'New York Office', 'Resolved', DATE_SUB(NOW(), INTERVAL 12 HOUR), NOW());

INSERT INTO ticket_replies (ticket_id, sender_id, is_internal, message) VALUES
(1, 2, 1, 'Internal note: Correlating packet loss spikes on edge router gw-eu-02 before notifying customer.'),
(1, 2, 0, 'We have identified intermittent BGP flapping on our EU-West gateway and are failing over traffic now.'),
(2, 2, 0, 'Please share a redacted SAML XML trace from one affected user so we can verify the NameID attribute.'),
(3, 1, 0, 'We increased webhook timeout to 15s and replayed the failed events. Can you confirm receipt on your endpoint?'),
(4, 2, 0, 'Re-issued the MDM recovery key escrow command and verified compliance.');
