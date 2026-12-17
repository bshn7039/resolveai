-- ResolveAI Multi-Tenant B2B2C Service Desk — MySQL Schema & Seed Data
CREATE DATABASE IF NOT EXISTS resolveai
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE resolveai;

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
  brand_color VARCHAR(20) NOT NULL DEFAULT '#4f46e5',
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
  category ENUM('Network & VPN', 'Hardware & Devices', 'Software & SaaS', 'Access & SSO', 'Billing & Ops', 'Other') NOT NULL DEFAULT 'Other',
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

-- Seed Workspaces
INSERT INTO workspaces (name, slug, product_name, plan, brand_color, welcome_message, deflections_count, is_active) VALUES
('Acme Cloud Inc.', 'acme-cloud', 'Acme Cloud & VPN Suite', 'Enterprise', '#4f46e5', 'Welcome to Acme Cloud Support! Chat with our AI assistant for instant setup & outage help.', 14, 1),
('FinTech Ops', 'fintech-ops', 'FinTech Billing & Ledger API', 'Business AI', '#0d9488', 'Need help with webhooks, API keys, or invoices? Ask FinTech Ops AI first.', 9, 1);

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
(1, 'INC-1001', 4, 2, 'Acme Cloud VPN', 'EU-West WireGuard tunnel dropping every 3 minutes', 'Network & VPN', 'Critical', 'Our remote engineering team loses connectivity on gateway eu-west-2 every 180 seconds.', 'London Office · Floor 3', 'Open', DATE_ADD(NOW(), INTERVAL 2 HOUR), NULL),
(1, 'INC-1002', 4, 2, 'Acme SSO', 'Okta SAML NameID error for newly invited admins', 'Access & SSO', 'High', 'New admins see Invalid NameID format when signing in through Okta SAML.', 'Remote · 51.50720, -0.12760', 'In Progress', DATE_ADD(NOW(), INTERVAL 4 HOUR), NULL),
(1, 'INC-1003', 4, 2, 'Acme MDM Agent', 'macOS Sequoia MDM FileVault escrow pending', 'Hardware & Devices', 'Medium', 'Two M4 MacBooks stay stuck on FileVault key escrow pending after enrollment.', 'Austin Hub', 'Resolved', DATE_SUB(NOW(), INTERVAL 2 HOUR), NOW()),
(2, 'INC-1004', 5, 3, 'Billing Webhook API', 'Stripe renewal webhook returning 502 timeout on v2', 'Billing & Ops', 'High', 'Monthly subscription renewal webhooks time out after 5 seconds on our live endpoint.', 'New York Office', 'Waiting on Customer', DATE_ADD(NOW(), INTERVAL 5 HOUR), NULL),
(2, 'INC-1005', 5, 3, 'Ledger Export', 'Enable automated XML audit exports for Q4 close', 'Software & SaaS', 'Low', 'Requesting XML export permissions enabled for our finance audit team.', 'New York Office', 'Resolved', DATE_SUB(NOW(), INTERVAL 10 HOUR), NOW());

INSERT INTO ticket_replies (ticket_id, sender_id, is_internal, message) VALUES
(1, 2, 1, 'Internal manager note: Checking edge router bgp-eu-02 telemetry before posting ETA.'),
(1, 2, 0, 'Hi Dana, we detected intermittent BGP flapping on eu-west-2 and are failing traffic over now.'),
(2, 2, 0, 'Could you paste a redacted SAML XML assertion from one affected login attempt?'),
(4, 3, 0, 'We raised your webhook timeout ceiling to 15s and replayed the last 3 failed events. Please confirm.');
