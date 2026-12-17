# ResolveAI — Multi-Tenant B2B2C AI Service Desk

**ResolveAI** is a three-tier commercial support platform built with **PHP 8**, **MySQL**, **ES6 JavaScript**, **HTML5/CSS3**, and a **Python Flask + DeepSeek AI** microservice.

## Three Distinct Role-Isolated Views
1. **View 1 — ResolveAI Platform Admin (`admin.php`, `role = platform_admin`):**
   - Full visibility across **every business workspace** and **every ticket** on the platform.
   - Provision new business workspaces, pause/activate tenants, filter the global queue by business, and export global CSVs.
2. **View 2 — Business / Product Manager (`dashboard.php`, `role = business_manager`):**
   - Isolated strictly to **that business's own `workspace_id`** (never sees other businesses).
   - Customize their Customer Portal branding (`product_name`, `brand_color`, greeting), manage customer tickets, add **Internal Notes** hidden from customers, generate **DeepSeek AI reply drafts**, and export CSV/XML.
3. **View 3 — End-Customer Support Portal (`portal.php?workspace=<slug>`, `role = customer`):**
   - Branded self-service portal for a business's end-customers.
   - Multi-turn **DeepSeek AI Support Chatbot** with one-click **"This solved my issue"** deflection tracking and **"Escalate to Support Ticket"** pre-fill, plus personal ticket history in `ticket_view.php` (never exposes internal notes).

## Quick Deployment (Apache/XAMPP + MySQL + Flask)
1. Place `ResolveAI/` inside your web root (e.g., `C:\xampp\htdocs\ResolveAI\`).
2. Start **Apache** and **MySQL**, then import [resolveai.sql](resolveai.sql) into MySQL (`resolveai` database).
3. Start the DeepSeek Flask microservice (optional—PHP proxies include deterministic fallbacks):
   ```powershell
   cd flask_ai
   py -m pip install -r requirements.txt
   copy .env.example .env   # Add your DEEPSEEK_API_KEY
   py app.py
   ```
4. Open `http://localhost/ResolveAI/index.html`.

## Demo Credentials (All 3 Views)
- **View 1 (Platform Admin):** `admin@resolveai.io` / `Admin@123`
- **View 2 (Acme Cloud Manager):** `alex@acme-cloud.com` / `Manager@123`
- **View 2 (FinTech Ops Manager):** `priya@fintechops.io` / `Manager@123`
- **View 3 (Acme Cloud Customer):** `dana@client-acme.com` / `Customer@123` (or open `portal.php?workspace=acme-cloud`)
- **View 3 (FinTech Ops Customer):** `sam@client-fintech.io` / `Customer@123` (or open `portal.php?workspace=fintech-ops`)
