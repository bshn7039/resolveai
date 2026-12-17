# ResolveAI — AI Customer Support & Embeddable Helpdesk

**ResolveAI** lets any business embed an AI support chatbot and ticketing desk onto their website with one `<script>` tag.

## Who Logs In vs. Who Doesn't
- **Customers (No Login Required):** Visit a company's Help Page (`portal.php?workspace=<slug>`) or click the floating **ResolveAI Widget** (`widget.js`) embedded on any website to chat with AI, open tickets, and track replies by ticket code + email.
- **Company Managers (`dashboard.php`):** Sign up at `register.php` or sign in at `login.php` to manage **only** their company's tickets, customize their widget/help page, draft replies with DeepSeek AI, and copy their 1-line website embed code.
- **ResolveAI Admin (`admin.php`):** Platform operator console with visibility across all companies and tickets.

## Quick Setup (XAMPP / Apache + MySQL + Flask)
1. Place `ResolveAI/` inside `C:\xampp\htdocs\ResolveAI\`.
2. Start **Apache** and **MySQL**, then import [resolveai.sql](resolveai.sql) into MySQL.
3. *(Optional for live DeepSeek AI; PHP fallback works offline too)*:
   ```powershell
   cd flask_ai
   py -m pip install -r requirements.txt
   copy .env.example .env   # Add your DEEPSEEK_API_KEY
   py app.py
   ```
4. Open `http://localhost/ResolveAI/index.html`.

## Embed Widget on Any Website
```html
<script src="http://localhost/ResolveAI/widget.js" data-workspace="acme-cloud"></script>
```

## Demo Logins (Team Only)
- **ResolveAI Admin:** `admin@resolveai.io` / `Admin@123`
- **Acme Cloud Manager:** `alex@acme-cloud.com` / `Manager@123`
- **FinTech Ops Manager:** `priya@fintechops.io` / `Manager@123`
