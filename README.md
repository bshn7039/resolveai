# ResolveAI — Enterprise AI Service Desk & Support Ticketing Platform

**ResolveAI** is a multi-organization IT & Product Support Ticketing System built with **PHP 8**, **MySQL**, **ES6 JavaScript**, **HTML5/CSS3**, and a **Python Flask + DeepSeek AI** microservice.

## Core Commercial Capabilities
- **Customer Portal & Agent Operations Console:** Role-based access (`user`, `agent`, `admin`) with organization isolation and session security (`HttpOnly`, `SameSite=Lax`, ID regeneration).
- **DeepSeek AI Diagnostics & Agent Drafting:** Automated Level-1 troubleshooting, Category/Product Area/Severity triage, and one-click AI reply drafting for support engineers (with deterministic offline fallback).
- **SLA Timers & Agent Routing:** Priority-based SLA due timestamps (`Critical` 2h, `High` 4h, `Medium` 24h, `Low` 48h), breach indicators, engineer assignment, and **Internal Agent Notes** hidden from customer views and customer exports.
- **Real-Time Queue Filtering & Analytics:** Live AJAX search + Status/Priority/Category filters, live KPI strip, and dynamic HTML5 Canvas queue chart.
- **Compliance & Reporting Exports:** Download full queue reports as **CSV** (`php/export_csv.php`, with formula-injection protection) or individual ticket audit logs as **XML** (`php/export_xml.php`).

## Quick Deployment (Apache/XAMPP + MySQL + Flask)
1. Place `ResolveAI/` in your web root (e.g. `C:\xampp\htdocs\ResolveAI\`).
2. Start **Apache** and **MySQL**, then import [resolveai.sql](resolveai.sql) into MySQL (`resolveai` database).
3. Start the DeepSeek AI microservice (optional—PHP proxy also includes an offline triage fallback):
   ```powershell
   cd flask_ai
   py -m pip install -r requirements.txt
   copy .env.example .env   # Add your DEEPSEEK_API_KEY
   py app.py
   ```
4. Open `http://localhost/ResolveAI/index.html`.

## Demo Workspace Accounts
- **Admin:** `admin@resolveai.io` / `Admin@123`
- **Support Agent:** `maya@resolveai.io` / `Support@123`
- **Customer (Acme Cloud Inc.):** `alex@acme-cloud.com` / `Demo@123`
- **Customer (FinTech Ops):** `priya@fintechops.io` / `Demo@123`
