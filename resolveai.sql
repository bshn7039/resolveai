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
  ai_context TEXT NULL,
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

CREATE TABLE platform_settings (
  setting_key VARCHAR(64) PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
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

-- Initial Platform Admin & Global AI Context (no fake/demo companies or tickets)
-- Admin Login: admin@resolveai.io / Admin@123
INSERT INTO users (workspace_id, full_name, job_title, department, email, phone, password_hash, role) VALUES
(NULL, 'Jordan Vance', 'ResolveAI Platform Lead', 'Platform Engineering', 'admin@resolveai.io', '', '$2y$10$1Lu00rhgXpvCcvLW5T5go.alsWhtRDRdNf2rOM.P/47ST6nJmqUrW', 'platform_admin');

INSERT INTO platform_settings (setting_key, setting_value) VALUES
('global_ai_context', 'Be friendly, clear, and concise. Answer using the company context first. Never ask for passwords, card numbers, or API keys. Give practical step-by-step help before escalating. If the customer asks you to open, create, or fill a support ticket form, set fill_form to true and populate ticket_draft with every detail available from the conversation.');
