# Milk Collection Management System

A complete, professional Milk Collection Management System built for a dairy cooperative / milk collection centre. The system manages farmers, daily milk collections, milk quality, farmer payments, users, and reports.

## Technology Stack
- **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5, Font Awesome
- **Backend:** PHP 8+ (procedural with PDO)
- **Database:** PostgreSQL (Supabase-compatible) - primary data store
- **Server:** Apache/Nginx + PHP (or Vercel)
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

## Run on Vercel + Supabase (PostgreSQL) (deployable setup)

> This project is PHP and supports **PostgreSQL/Supabase on Vercel** and **MySQL on local XAMPP**. Vercel can run the PHP pages using the `vercel-php` community runtime (`vercel.json` is included), but **you must provide a hosted PostgreSQL database** (Supabase recommended).

**Important (Hobby plan limit):** Vercel Hobby allows max 12 Serverless Functions per deployment. This project uses a single router function (`api/index.php`) so the whole app deploys as 1 function.

1. Create a Supabase project (PostgreSQL).
2. In Supabase SQL Editor, run/import `database/milk_management_db_postgres.sql` (or `database/milk_management_db.sql`, same PostgreSQL schema).
3. Push this project to GitHub and import it in Vercel.
4. In Vercel Project Settings -> Environment Variables, set:
   - `DB_DRIVER` = `pgsql`
   - `DB_HOST` = Supabase DB host (e.g. `db.<project-ref>.supabase.co` or pooler host)
   - `DB_PORT` = `5432` (or `6543` if using Supabase pooler)
   - `DB_NAME` = `postgres` (or your DB name)
   - `DB_USER` = your Supabase DB user
   - `DB_PASS` = your Supabase DB password
   - `DB_SSLMODE` = `require`
   (Alternatively set `DATABASE_URL` / `SUPABASE_DB_URL`.)
5. Redeploy the latest `main` commit.
6. Open the deployed URL and login with `admin` / `Admin@123`.

Notes / limits on Vercel:
- `vercel-php` is a community runtime (not official Vercel PHP support), but it works for this project structure.
- PHP sessions are stored in `/tmp` (ephemeral) - fine for demo, not ideal for production.
- Logo file upload to local `assets/images/uploads/` is not persistent on serverless.
- The database must be reachable from Vercel.

## Run with Docker (recommended alternative)

> Works on Windows (Docker Desktop), Linux, or a VPS (e.g. Contabo). The PostgreSQL database is imported automatically on first start.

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
- DB config is read from env vars (`DB_HOST/DB_PORT/DB_NAME/DB_USER/DB_PASS/DB_SSLMODE` or `DATABASE_URL`) with local defaults as fallback.
- On a Contabo VPS, run the same commands and open `http://YOUR_VPS_IP:8080/milk_management/login.php` (allow port 8080 in the firewall).

## Local Installation (PHP + PostgreSQL)

### 1. Requirements
- PHP 8+ with `pdo_pgsql` enabled
- PostgreSQL (local install) or a Supabase PostgreSQL database
- Web server (Apache/Nginx) or PHP built-in server
- Web browser (Chrome / Edge / Firefox)

### 2. Place the project
Put the `milk_management` folder in your web root (or any folder). Example:

```text
C:\xampp\htdocs\milk_management
```

(Any PHP-capable web root works; this is just an example path.)

### 3. Create/import the database
Create a PostgreSQL database (for example `milk_management_db`) and run/import:

```text
database/milk_management_db.sql
```

You can do this with pgAdmin, `psql`, or the Supabase SQL Editor.

### 4. Configure database connection
Set environment variables (recommended), especially for Supabase/Vercel:

- `DB_HOST`
- `DB_PORT` (usually `5432`)
- `DB_NAME`
- `DB_USER`
- `DB_PASS`
- `DB_SSLMODE` (`require` for Supabase, `disable` for local Postgres)

Or set `DATABASE_URL`. For local development, you can also edit the defaults in `config/database.php`.

### 5. Run the application
Open:

```text
http://localhost/milk_management/
```

You will be redirected to the login page.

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
- **Google Sheets (optional):** Set a **Google Sheets Webhook URL** in **Settings** (Admin). Report pages include a **Send to Google Sheets** button that posts the report data (JSON: report name, headers, rows) to that webhook. If no webhook is configured, the app shows a friendly warning. CSV/Print remain available and the database remains the primary store.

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
- Set strong PostgreSQL/Supabase credentials (use env vars, do not hardcode secrets).
- Use HTTPS and secure hosting configuration.