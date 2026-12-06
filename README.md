# Milk Collection Management System

A complete, professional Milk Collection Management System built for a dairy cooperative / milk collection centre. The system manages farmers, daily milk collections, milk quality, farmer payments, users, and reports.

## Technology Stack
- **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5, Font Awesome
- **Backend:** PHP 8+ (procedural with PDO)
- **Database:** MySQL (`milk_management_db`) — primary data store
- **Server:** Apache (XAMPP)
- **Charts:** Chart.js (CDN)
- **Exports:** CSV export, Print / Save as PDF (browser print)

## Main Features
- Secure authentication (login/logout), PHP sessions, password hashing (`password_hash`/`password_verify`), CSRF protection, prepared statements, and role-based access control.
- **Roles:** Administrator, Milk Collector, Accountant.
- Dashboard with real database statistics and charts (monthly/weekly collections, payment status).
- Farmer management: register, view, edit, deactivate/delete (FK-safe).
- Milk collection management: record, edit, delete, filter/search, automatic total calculation (`Quantity × Price Per Litre`).
- Milk quality management: accepted/rejected/pending, rejection reason, synced with collection records.
- Payment management: payable based on **accepted milk only**, outstanding balance tracking, duplicate/overpayment safeguards.
- Reports: Daily, Weekly/Range, Monthly, Farmer, Milk Quality, Payments, Outstanding Payments (filter, print, CSV export).
- User management (admin): add/edit/deactivate users, reset passwords, activity log.
- Settings: cooperative profile, default milk price, currency, logo upload, change password.

## Project Structure
```text
milk_management/
├── index.php
├── login.php
├── logout.php
├── dashboard.php
├── config/
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── farmers/
│   ├── index.php
│   ├── add.php
│   ├── edit.php
│   ├── view.php
│   └── delete.php
├── collections/
│   ├── index.php
│   ├── add.php
│   ├── edit.php
│   └── delete.php
├── quality/
│   ├── index.php
│   └── edit.php
├── payments/
│   ├── index.php
│   ├── add.php
│   └── history.php
├── reports/
│   ├── index.php
│   ├── _helpers.php
│   ├── daily.php
│   ├── weekly.php
│   ├── monthly.php
│   ├── farmer.php
│   ├── quality.php
│   ├── payments.php
│   └── outstanding.php
├── users/
│   ├── index.php
│   ├── add.php
│   ├── edit.php
│   ├── delete.php
│   └── activity.php
├── settings/
│   └── index.php
├── assets/
│   ├── css/style.css
│   ├── js/script.js
│   └── images/
└── database/
    └── milk_management_db.sql
```

## Run on Vercel (serverless PHP)

> This project is PHP + MySQL. Vercel can run the PHP pages using the `vercel-php` runtime (`vercel.json` is included), but **you must provide a hosted MySQL database** (Vercel does not provide MySQL).

**Important (Hobby plan limit):** Vercel Hobby allows max 12 Serverless Functions per deployment. This project uses a single router function (`api/index.php`) so the whole app deploys as 1 function.

1. Create a hosted MySQL database (e.g. Railway MySQL, Aiven, PlanetScale/MySQL-compatible, or your VPS MySQL). Import `database/milk_management_db.sql`.
2. Push this project to GitHub.
3. In Vercel, **Import** the GitHub repo.
4. Add Environment Variables in Vercel Project Settings:
   - `DB_HOST` = your MySQL host
   - `DB_PORT` = your MySQL port (usually `3306`)
   - `DB_NAME` = `milk_management_db` (or your DB name)
   - `DB_USER` = your MySQL user
   - `DB_PASS` = your MySQL password
5. Deploy the latest `main` commit.

Notes / limits on Vercel:
- `vercel-php` is a community runtime (not official Vercel PHP support), but it works for this project structure.
- PHP sessions are stored in `/tmp` (ephemeral) — fine for demo, not ideal for production.
- Logo file upload to local `assets/images/uploads/` is not persistent on serverless (the app will show a warning on Vercel).
- The database must be reachable from Vercel (public/allowed host & SSL settings depend on your DB provider).

## Run with Docker (recommended alternative)

> Works on Windows (Docker Desktop), Linux, or a VPS (e.g. Contabo). The MySQL database is imported automatically on first start.

1. Install Docker Desktop (Windows) / Docker Engine (Linux) and make sure `docker compose` works.
2. Open a terminal in the project folder (`milk_management`).
3. Start:
   ```bash
   docker compose up -d --build
   ```
4. Open the app:
   - `http://localhost:8080/milk_management/login.php`
5. Login:
   - **Username:** `admin`
   - **Password:** `Admin@123`

Notes:
- The DB is auto-created/imported from `database/milk_management_db.sql` on the **first** run (volume is empty). To reset: `docker compose down -v` then `docker compose up -d --build`.
- DB config is read from env vars (`DB_HOST/DB_NAME/DB_USER/DB_PASS`) and falls back to XAMPP defaults, so the same code works in Docker and XAMPP.
- On a Contabo VPS, run the same commands and open `http://YOUR_VPS_IP:8080/milk_management/login.php` (allow port 8080 in the firewall).

## Installation (XAMPP on Windows)

### 1. Requirements
- XAMPP (Apache + MySQL + PHP 8+)
- Web browser (Chrome / Edge / Firefox)

### 2. Copy the project
Copy the `milk_management` folder into your XAMPP `htdocs` directory:

```text
C:\xampp\htdocs\milk_management
```

If the project is currently in `Documents\school work\milk_management`, copy or move the whole `milk_management` folder to `htdocs`.

### 3. Start services
1. Open **XAMPP Control Panel**.
2. Start **Apache** and **MySQL**.

### 4. Import the database
1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click **Import**.
3. Select the file: `milk_management/database/milk_management_db.sql`
4. Click **Go**.

This creates the `milk_management_db` database, tables, default settings, and the default administrator account.

### 5. Configure database connection (if needed)
Open `config/database.php` and confirm:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'milk_management_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Change these values only if your MySQL credentials are different.

### 6. Run the application
Open:

```text
http://localhost/milk_management/
```

You will be redirected to the login page.

## Default Login Credentials
- **Username:** `admin`
- **Password:** `Admin@123`
- **Role:** Administrator

> Important: Change the default admin password after first login (**Settings > Change Password**).

## User Roles & Permissions
- **Administrator:** Full access (users, farmers, collections, quality, payments, reports, settings).
- **Milk Collector:** Record/view milk collections and quality, view farmers/payments/reports as allowed.
- **Accountant:** Record/view payments, view collections/quality and reports.

## Reports & Export
- Reports support filters (date range/farmer/status where applicable).
- **Print / Save PDF:** Use the report's **Print / Save PDF** button (browser print dialog).
- **CSV Export:** Use **Export CSV** on report pages.
- **Google Sheets (optional):** Set a **Google Sheets Webhook URL** in **Settings** (Admin). Report pages include a **Send to Google Sheets** button that posts the report data (JSON: report name, headers, rows) to that webhook. If no webhook is configured, the app shows a friendly warning. CSV/Print remain available and MySQL remains the primary database.

## Security Notes
- Passwords hashed with PHP `password_hash()`.
- PDO prepared statements for database operations.
- CSRF tokens on forms.
- Session-based authentication and role-based access control.
- Output escaping with `htmlspecialchars()`.
- Friendly DB error page; detailed errors logged.

## Testing Checklist
- Login/logout (valid/invalid credentials)
- Farmer registration/edit/view/deactivate (unique code/ID)
- Milk collection add/edit/delete + auto total calculation
- Quality status updates (accepted/rejected/pending) and rejection reason
- Payment recording, balance calculation, duplicate/overpayment protection
- Reports filtering, totals, CSV export, print/save PDF
- User creation/edit/deactivation/password reset (admin)
- Dashboard stats update from real database records

## Notes for Production
- Change default admin credentials immediately.
- Set a MySQL password and update `config/database.php`.
- Use HTTPS and secure hosting configuration.