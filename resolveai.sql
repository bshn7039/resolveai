-- ResolveAI Multi-Tenant B2B2C Service Desk — MySQL Schema & Seed Data
CREATE DATABASE IF NOT EXISTS resolveai
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE resolveai;

DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS ticket_replies;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS workspaces;

-- 1. Businesses / Product Workspaces using ResolveAI
CREATE TABLE workspaces (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(60) NOT NULL UNIQUE,
  product_name VARCHAR(100) NOT NULL,
  plan ENUM('Growth', 'Business AI', 'Enterprise') NOT NULL DEFAULT 'Business AI',
  brand_color VARCHAR(20) NOT NULL DEFAULT '#c91845',
  welcome_message VARCHAR(255) NOT NULL DEFAULT 'Hi! Ask our AI assistant anything or open a support ticket.',
  deflections_count INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Three Roles:
--    platform_admin   -> ResolveAI owner/developer (sees ALL businesses & tickets)
--    business_manager -> Business using ResolveAI for their product (sees ONLY their workspace)
--    customer         -> End-customer of a specific business (uses portal chatbot & sees ONLY their own tickets)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  workspace_id INT NULL,
  full_name VARCHAR(100) NOT NULL,
  job_title VARCHAR(80) NOT NULL DEFAULT 'Member',
  department VARCHAR(60) NOT NULL DEFAULT 'General',
  email VARCHAR(120) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('platform_admin', 'business_manager', 'customer') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3. Support Tickets scoped strictly by workspace_id & customer_id
CREATE TABLE tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  workspace_id INT NOT NULL,
  ticket_code VARCHAR(20) NOT NULL UNIQUE,
  customer_id INT NOT NULL,
  assigned_to INT NULL,
  product_area VARCHAR(80) NOT NULL DEFAULT 'Core Product',
  title VARCHAR(150) NOT NULL,
  category ENUM('Billing', 'Account', 'Product', 'Other') NOT NULL DEFAULT 'Other',
  priority ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
  description TEXT NOT NULL,
  location VARCHAR(100) NULL,
  status ENUM('Open', 'In Progress', 'Waiting on Customer', 'Resolved') NOT NULL DEFAULT 'Open',
  sla_due_at DATETIME NOT NULL,
  resolved_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_tickets_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
  CONSTRAINT fk_tickets_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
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

CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(120) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  INDEX idx_attempts_email_time (email, attempted_at),
  INDEX idx_attempts_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB;

-- Seed Workspaces
INSERT INTO workspaces (name, slug, product_name, plan, brand_color, welcome_message, deflections_count, is_active) VALUES
('Acme Cloud Inc.', 'acme-cloud', 'Acme Cloud', 'Enterprise', '#c91845', 'Welcome to Acme Cloud Support. Ask a question, or open a ticket if you still need a person.', 14, 1),
('FinTech Ops', 'fintech-ops', 'FinTech Billing', 'Business AI', '#0f766e', 'Need help with a payment or an invoice? Start here.', 9, 1);

-- Demo Accounts across all 3 views:
-- View 1 (Platform Admin):    admin@resolveai.io / Admin@123
-- View 2 (Acme Manager):      alex@acme-cloud.com / Manager@123
-- View 2 (FinTech Manager):   priya@fintechops.io / Manager@123
-- View 3 (Acme Customer):     dana@client-acme.com / Customer@123
-- View 3 (FinTech Customer):  sam@client-fintech.io / Customer@123
INSERT INTO users (workspace_id, full_name, job_title, department, email, phone, password_hash, role) VALUES
(NULL, 'Jordan Vance', 'ResolveAI Platform Lead', 'Platform Engineering', 'admin@resolveai.io', '4155550100', '$2y$10$1Lu00rhgXpvCcvLW5T5go.alsWhtRDRdNf2rOM.P/47ST6nJmqUrW', 'platform_admin'),
(1, 'Alex Mercer', 'Head of Support', 'Customer Operations', 'alex@acme-cloud.com', '4155550142', '$2y$10$Ss0ncrQ4JNRxrrzyENocdeKjt2OawPdcwXidY5PXZUj4WaQigO72i', 'business_manager'),
(2, 'Priya Nair', 'Support Operations Lead', 'Customer Operations', 'priya@fintechops.io', '4155550188', '$2y$10$Ss0ncrQ4JNRxrrzyENocdeKjt2OawPdcwXidY5PXZUj4WaQigO72i', 'business_manager'),
(1, 'Dana Brooks', 'IT Systems Buyer', 'Infrastructure', 'dana@client-acme.com', '4155550166', '$2y$10$nO5wrV3BDZE4sx8sWQYEMOaAwL.kJFO1pj0ZN826IcTbFgbzP.PxO', 'customer'),
(2, 'Samira Khan', 'Payments Engineer', 'Engineering', 'sam@client-fintech.io', '4155550177', '$2y$10$nO5wrV3BDZE4sx8sWQYEMOaAwL.kJFO1pj0ZN826IcTbFgbzP.PxO', 'customer');

INSERT INTO tickets (workspace_id, ticket_code, customer_id, assigned_to, product_area, title, category, priority, description, location, status, sla_due_at, resolved_at) VALUES
(1, 'INC-1001', 4, 2, 'Acme Cloud', 'Cannot sign in after a password reset', 'Account', 'High', 'I reset my password and still see an error when I try to sign in.', 'London', 'Open', DATE_ADD(NOW(), INTERVAL 4 HOUR), NULL),
(1, 'INC-1002', 4, 2, 'Acme Cloud', 'Report download stays blank', 'Product', 'Medium', 'The monthly report opens, but the page stays empty.', 'Remote', 'In Progress', DATE_ADD(NOW(), INTERVAL 24 HOUR), NULL),
(1, 'INC-1003', 4, 2, 'Acme Cloud', 'Need a copy of last month’s invoice', 'Billing', 'Low', 'Please resend the invoice from last month to this email.', 'Austin', 'Resolved', DATE_SUB(NOW(), INTERVAL 2 HOUR), NOW()),
(2, 'INC-1004', 5, 3, 'FinTech Billing', 'Card was charged twice', 'Billing', 'High', 'Our card shows two charges for the same monthly plan.', 'New York', 'Waiting on Customer', DATE_ADD(NOW(), INTERVAL 5 HOUR), NULL),
(2, 'INC-1005', 5, 3, 'FinTech Billing', 'Please add a teammate to the account', 'Account', 'Low', 'We need one more person to view invoices.', 'New York', 'Resolved', DATE_SUB(NOW(), INTERVAL 10 HOUR), NOW());

INSERT INTO ticket_replies (ticket_id, sender_id, is_internal, message) VALUES
(1, 2, 1, 'Asked Dana to try the reset link from a private window before we reply again.'),
(1, 2, 0, 'Hi Dana, we sent a fresh sign-in link. Please try that and tell us if it still fails.'),
(2, 2, 0, 'Which report were you opening, and about what time did the page go blank?'),
(4, 3, 0, 'We found the extra charge and started a refund. Please confirm once it appears on your card.');
