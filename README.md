# ResolveAI — AI-Powered IT Helpdesk & Support Ticketing System

**Course:** CE 209 Web Programming (Semester IV)  
**Stack:** HTML5, CSS3, ES6 JavaScript, AJAX, JSON, XML, PHP 8, MySQL, Python Flask, DeepSeek API

## Quick Setup (XAMPP + Flask)

1. **Copy to XAMPP:** Place `ResolveAI/` inside `C:\xampp\htdocs\ResolveAI\` (or configure an Apache Alias).
2. **Start Apache & MySQL** in XAMPP Control Panel.
3. **Import Database:** Open `http://localhost/phpmyadmin`, import `resolveai.sql`.
4. **Run Flask AI Microservice (Optional — PHP proxy has an offline fallback too):**
   ```powershell
   cd flask_ai
   py -m pip install -r requirements.txt
   copy .env.example .env   # Add your DEEPSEEK_API_KEY
   py app.py
   ```
5. **Open App:** Visit `http://localhost/ResolveAI/index.html`.

## Seeded Demo Accounts
- **Admin:** `admin@campus.edu` / `Admin@123`
- **Student:** `aarav@campus.edu` / `Student@123`
- **Student:** `priya@campus.edu` / `Student@123`

## Personal Code Progression Journal
See [CODE_JOURNAL.md](CODE_JOURNAL.md) for the complete Practical 1–12 code-by-code progression, Git diffs, 2 Programming Assignments, and viva Q&A.
