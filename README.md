# FixFlow

**Smart Property Maintenance Management Platform**  
_Property Maintenance, Simplified._

FixFlow is a complete, database-driven property maintenance SaaS platform that connects **landlords**, **tenants**, **maintenance technicians** and **platform administrators** in one workspace. Tenants report issues, AI helps classify them, landlords approve and assign work, technicians complete jobs with photo evidence, and every action is tracked in MySQL.

The application is built with plain **PHP 8.2+**, **MySQL 8**, **PDO**, **Bootstrap 5**, **Bootstrap Icons**, **Chart.js** and vanilla JavaScript. It has no Node.js backend, no React/Vue/Angular and no fake frontend-only data.

> The included data is clearly marked **demonstration data** for portfolio and interview use. Every demo account uses the password `DemoPass123!` stored as a secure bcrypt hash in `database/fixflow.sql`.

![FixFlow home page](docs/screenshots/home.png)

---

## Table of Contents

- [Screenshots](#screenshots)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Project Structure](#project-structure)
- [Installation with XAMPP](#installation-with-xampp)
- [Database Setup](#database-setup)
- [Demo Credentials](#demo-credentials)
- [Guided Demo Workflow](#guided-demo-workflow)
- [AI Configuration](#ai-configuration)
- [SMTP / Email Configuration](#smtp--email-configuration)
- [Security](#security)
- [Testing Performed](#testing-performed)
- [Documentation](#documentation)
- [Known Limitations](#known-limitations)

---

## Screenshots

| Public website | Login |
| --- | --- |
| ![Features page](docs/screenshots/features.png) | ![Login page](docs/screenshots/login.png) |

| Tenant dashboard | Tenant request form with AI assistant |
| --- | --- |
| ![Tenant dashboard](docs/screenshots/tenant-dashboard.png) | ![New request with AI suggestions](docs/screenshots/tenant-new-request.png) |

| Landlord dashboard | Landlord analytics |
| --- | --- |
| ![Landlord dashboard](docs/screenshots/landlord-dashboard.png) | ![Landlord analytics](docs/screenshots/landlord-analytics.png) |

| Technician dashboard | Technician jobs |
| --- | --- |
| ![Technician dashboard](docs/screenshots/technician-dashboard.png) | ![Technician jobs](docs/screenshots/technician-jobs.png) |

| Admin dashboard | Admin user management |
| --- | --- |
| ![Admin dashboard](docs/screenshots/admin-dashboard.png) | ![Admin user management](docs/screenshots/admin-users.png) |

| Request workflow and timeline | Mobile tenant dashboard |
| --- | --- |
| ![Request detail](docs/screenshots/request-workflow.png) | ![Mobile tenant dashboard](docs/screenshots/mobile-tenant-dashboard.png) |

More screenshots are in [`docs/screenshots/`](docs/screenshots): properties, property detail, expenses, requests, messages, admin properties, admin requests, admin analytics, categories, settings and inbox.

---

## Features

### Public Marketing Website

- Premium landing page with a custom emerald, navy, ivory, gold and sage design system.
- Separate pages: **Home, Features, How It Works, Pricing, About, Contact, Login, Register**.
- Property photography, dashboard preview, role benefits, statistics, testimonials, FAQ and footer.
- Three sample plans: **Starter ($29)**, **Professional ($79)**, **Business ($199)**. No payment gateway is connected and prices are labelled as sample figures.
- Contact form saves messages to the database and feeds the admin inbox.
- Public registration can be opened or closed from **Admin → Settings**.

### Authentication and Roles

- Registration, login, logout, bcrypt password hashing and verification.
- Server-side sessions with `HttpOnly`, `SameSite=Lax` cookies and strict session mode.
- Role-based access control for `tenant`, `landlord`, `technician` and `admin`.
- Profile editing, avatar upload and password change.
- Duplicate email prevention, login attempt throttling, inactive-account blocking and CSRF protection.
- Role-aware redirects after login.

### Tenant Workspace

- Dashboard with welcome message, assigned property/unit card, request totals, recent activity and updates.
- New maintenance request form: property, unit, title, category, description, priority, additional notes and image upload.
- AI description assistant: improve description, analyze category/priority and apply suggestions.
- Request list with search, status/category/priority filters, sorting and pagination.
- Request detail page with status tracker, assigned technician, timeline, photos, messages and notifications.

### Landlord Workspace

- Overview cards: properties, units, tenants, pending requests, active repairs, completed repairs, monthly and total spending.
- Property CRUD with image upload, status management, unit management and tenant assignment/unassignment.
- Maintenance management: search, filters, sorting, pagination, approve, reject with a reason, assign/reassign technicians, notes, evidence review and status tracking.
- Expense manager: add, edit and delete maintenance expenses, filter by property, month or search term, view monthly totals.
- Reports: CSV export for requests and expenses.
- Analytics with **live database data**: request trends, spending trend, status mix, category breakdown, monthly expenses and property comparison.
- Internal messaging and notifications.

### Technician Workspace

- Dashboard with open jobs, jobs awaiting acceptance, in-progress jobs, completed jobs and average time on site.
- Job list with tabs, search, priority/status filters, sorting and pagination.
- Job detail page: property, issue, priority, authorized tenant contact details, timeline, messages and evidence.
- Workflow: accept job → start repair → add repair notes → upload before/after photos → mark completed.
- Completion requires at least one **after photo** as evidence.
- Technicians can only view jobs assigned to them.

### Admin Workspace

- Platform overview: total users, landlords, tenants, technicians, properties, requests, active/completed requests and new contact messages.
- Charts for request trends, status mix and user mix.
- User management: search, filter, create users, activate/deactivate accounts (with self-deactivation and last-admin protection).
- Property management: search, filter, view maintenance workload and spending, suspend/reactivate properties.
- All-requests view with every filter and full request access.
- Platform analytics: trends, spending, status, categories, user mix and property comparison.
- Category management: add, edit, sort, activate/deactivate and delete unused categories.
- Contact inbox: search, filter, mark read/unread, delete and reply by email.
- Activity log audit trail with filters and pagination.
- Platform settings: platform name, support email, currency symbol, response target and public registration switch; system status panel for AI, SMTP, PHP and MySQL.

### AI-Powered Features

- **Smart categorization** from the issue description.
- **Priority recommendation** with safety warnings for sparks, smoke, gas, flooding and other hazards.
- **Description assistant** that turns rough notes into clear reports.
- **Request summary** stored with each new request for landlords and technicians.
- Real AI via any OpenAI-compatible Chat Completions API, called only from PHP.
- A transparent **Demo mode** rule-based fallback when no API key is set or the API fails. The UI always labels which mode produced the result.

### Notifications and Messaging

- Database-backed notifications for new requests, approval, rejection, assignment, repair started, repair completed, messages, notes and admin actions.
- Notification dropdown with unread badge, history page, mark-one-read and mark-all-read.
- Request-linked messaging between tenant, landlord and assigned technician with read/unread state.
- Server-side authorization for every conversation and attachment.

### Responsive Design and UX

- Desktop, laptop, tablet and mobile layouts with an off-canvas sidebar.
- Responsive tables, forms, charts and cards.
- Search, filtering, sorting, pagination, loading states, confirm dialogs, toasts, alerts, breadcrumbs and empty states.
- Accessible labels, skip link, keyboard-friendly modals and visible focus styles.

---

## Tech Stack

| Layer | Technology |
| --- | --- |
| Frontend | HTML5, CSS3 (custom design system), vanilla JavaScript, Bootstrap 5.3, Bootstrap Icons 1.11, Chart.js 4 |
| Backend | PHP 8.2+ (tested on PHP 8.3.6), PDO, PHP sessions, Fetch API / AJAX |
| Database | MySQL 8.0+ (tested on MySQL 8.0.46), InnoDB, utf8mb4 |
| Email | Optional SMTP or PHP `mail()`; in-app notifications always work |
| AI | Optional OpenAI-compatible Chat Completions API; rule-based demo fallback |
| Fonts | Manrope and Fraunces via Google Fonts |

No Composer or npm install is required to run FixFlow. Frontend libraries load from jsDelivr; replace the CDN links in `includes/header.php` and `includes/app_header.php` with local copies if you need a fully offline setup.

---

## Architecture

FixFlow follows a simple layered PHP structure:

1. **Bootstrap and configuration** — `config/app.php` loads `.env`, starts the hardened session, defines helpers and detects `BASE_URL`.
2. **Data layer** — `config/database.php` exposes a PDO singleton with prepared statements and exceptions enabled.
3. **Domain helpers** — `includes/functions.php`, `includes/auth.php`, `includes/ai.php` and `includes/mailer.php` contain escaping, CSRF, uploads, notifications, RBAC, AI and email logic.
4. **Controllers and views** — top-level pages and role folders (`tenant/`, `landlord/`, `technician/`, `admin/`) handle a request, write to MySQL and render an HTML view.
5. **JSON APIs** — `api/ai.php`, `api/notifications.php`, `api/messages.php` and `media.php` serve the JavaScript layer with CSRF and authorization checks.
6. **Presentation** — `includes/header.php` / `footer.php` for marketing pages; `includes/app_header.php`, `sidebar.php` and `app_footer.php` for authenticated pages.

Key design decisions:

- Authorization is always re-checked on the server for each record ID. `request_for_user()` returns only requests the current user is allowed to see.
- Uploaded maintenance evidence is private. The files are stored under `uploads/maintenance/` and served through `media.php` only after a participant check; `uploads/maintenance/.htaccess` also denies direct web access on Apache.
- AI and SMTP credentials exist only in server-side `.env`. The browser never receives a secret.
- Every workflow transition writes a `maintenance_updates` row, a notification and an `activity_logs` entry.

See [`docs/architecture.md`](docs/architecture.md) for the full architecture document and [`docs/database-design.md`](docs/database-design.md) for the database design.

---

## Project Structure

```text
fixflow/
├── index.php                  # Marketing home
├── features.php               # Marketing features
├── how-it-works.php           # Workflow explanation
├── pricing.php                # Sample pricing plans
├── about.php                  # About FixFlow
├── contact.php                # Public contact form -> database
├── login.php / register.php / logout.php
├── request.php                # Shared, permission-checked request detail + workflow actions
├── messages.php               # Request-linked secure messenger
├── notifications.php          # Notification history
├── profile.php                # Profile, avatar and password change
├── media.php                  # Authorized attachment gateway
├── config/
│   ├── app.php                # Env loader, session, URL helpers
│   ├── database.php           # PDO connection
│   └── .htaccess
├── includes/
│   ├── header.php / footer.php        # Public shell
│   ├── auth_top.php / auth_bottom.php # Auth shell
│   ├── app_header.php / app_footer.php / sidebar.php
│   ├── functions.php          # Core helpers
│   ├── auth.php               # Sessions + RBAC
│   ├── ai.php                 # AI integration + demo fallback
│   ├── mailer.php             # SMTP / mail() delivery
│   └── .htaccess
├── tenant/
│   ├── dashboard.php
│   ├── request-new.php
│   └── requests.php
├── landlord/
│   ├── dashboard.php
│   ├── properties.php
│   ├── property-edit.php
│   ├── property-view.php
│   ├── requests.php
│   ├── expenses.php
│   ├── analytics.php
│   └── report.php             # CSV export
├── technician/
│   ├── dashboard.php
│   └── jobs.php
├── admin/
│   ├── dashboard.php
│   ├── users.php
│   ├── properties.php
│   ├── requests.php
│   ├── analytics.php
│   ├── categories.php
│   ├── inbox.php
│   ├── activity.php
│   └── settings.php
├── api/
│   ├── ai.php
│   ├── notifications.php
│   └── messages.php
├── assets/
│   ├── css/style.css, dashboard.css, responsive.css
│   ├── js/main.js, dashboard.js, maintenance.js, notifications.js, messages.js
│   └── images/                # Bundled property photography + favicon
├── database/
│   ├── fixflow.sql            # Full schema + demo seed data
│   └── .htaccess
├── docs/
│   ├── architecture.md
│   ├── database-design.md
│   └── screenshots/
├── uploads/
│   ├── maintenance/           # Private issue + evidence photos
│   ├── properties/            # Landlord property photos
│   └── profiles/              # Avatars
├── .env.example
├── .gitignore
├── .htaccess
└── README.md
```

---

## Installation with XAMPP

### Requirements

- XAMPP with **PHP 8.2 or newer** (PHP 8.3 recommended) and **MySQL 8 / MariaDB 10.4+**.
- PHP extensions: `pdo_mysql`, `fileinfo`, `mbstring`, `openssl` (for HTTPS/SMTP), `curl` (for real AI calls), `session`.
- A modern browser.

### Steps

1. **Start XAMPP services**  
   Open the XAMPP Control Panel and start **Apache** and **MySQL**.

2. **Copy the project**  
   Extract the project into `C:\xampp\htdocs\fixflow` (Windows) or `/opt/lampp/htdocs/fixflow` (Linux). The web root is the folder that contains `index.php`.

3. **Import the database**  
   Open `http://localhost/phpmyadmin`, go to **Import**, choose `database/fixflow.sql` and run it. The script creates the `fixflow_db` database, all tables and the demo data.  
   CLI alternative:

   ```bash
   mysql -u root -p < database/fixflow.sql
   ```

4. **Create the `.env` file**  
   Copy `.env.example` to `.env`. For a default XAMPP setup use:

   ```env
   APP_ENV=local
   APP_DEBUG=0
   APP_URL=
   APP_TIMEZONE=UTC
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=fixflow_db
   DB_USER=root
   DB_PASS=
   ```

   If you created a dedicated MySQL user, set its credentials instead. Keep `APP_URL` blank when serving from `http://localhost/fixflow`; FixFlow detects the base path automatically. Set it to your full URL on a hosted domain.

5. **Check folder permissions**  
   `uploads/` must be writable by the web server (`uploads/maintenance`, `uploads/properties`, `uploads/profiles`). On XAMPP Windows this normally works without changes. On Linux/macOS give the web user write access to `uploads/`.

6. **Open FixFlow**  
   Visit `http://localhost/fixflow/`. Sign in with a demo account below.

### Without XAMPP (PHP built-in server)

After importing the SQL file and configuring `.env`:

```bash
php -S 127.0.0.1:8000
```

Then open `http://127.0.0.1:8000/`. The built-in server is for local demos only; use Apache/Nginx for production because `.htaccess` rules and direct upload protection rely on Apache.

### Apache virtual host (optional)

```apache
<VirtualHost *:80>
    ServerName fixflow.local
    DocumentRoot "C:/xampp/htdocs/fixflow"
    <Directory "C:/xampp/htdocs/fixflow">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add `127.0.0.1 fixflow.local` to your hosts file if needed.

---

## Database Setup

- Database name: `fixflow_db`
- Charset: `utf8mb4` / `utf8mb4_unicode_ci`
- Engine: InnoDB with foreign keys
- Full schema and demo seed: [`database/fixflow.sql`](database/fixflow.sql)

Tables:

`users`, `maintenance_categories`, `properties`, `property_units`, `tenant_assignments`, `maintenance_requests`, `request_attachments`, `technician_assignments`, `maintenance_updates`, `messages`, `notifications`, `maintenance_expenses`, `activity_logs`, `platform_settings`, `contact_messages`.

Seed data includes 1 admin, 2 landlords, 4 tenants, 3 technicians, 4 properties, 12 units, 15 requests across every workflow status, messages, notifications, updates, expenses, activity logs and a contact message.

To reset the demo database at any time, re-import `database/fixflow.sql`. It drops and recreates all tables. Any files you uploaded under `uploads/` are left on disk; remove them if you want a completely clean state.

See [`docs/database-design.md`](docs/database-design.md) for the ERD, columns, relationships, constraints and indexes.

---

## Demo Credentials

All demo accounts use the password **`DemoPass123!`** (stored as a bcrypt hash in the SQL file).

| Role | Name | Email | Notes |
| --- | --- | --- | --- |
| Administrator | Avery Morgan | `admin@fixflow.demo` | Full platform control |
| Landlord | Sarah Mitchell | `landlord@fixflow.demo` | Owns Maple Court Residences and The Hartwell Townhomes |
| Landlord | Daniel Okafor | `daniel@fixflow.demo` | Owns Oakline Residences and Cedar & Vine Lofts |
| Tenant | Emma Collins | `tenant@fixflow.demo` | Maple Court Residences, Unit 1A |
| Tenant | James Carter | `james@fixflow.demo` | Maple Court Residences, Unit 1B |
| Tenant | Priya Nair | `priya@fixflow.demo` | The Hartwell Townhomes, Unit 14 |
| Tenant | Lucas Meyer | `lucas@fixflow.demo` | Oakline Residences, Unit 7A |
| Technician | Marcus Rivera | `marcus@fixflow.demo` | Completed and active jobs incl. request #1 |
| Technician | Sophie Laurent | `sophie@fixflow.demo` | In-progress request #2 and #11 |
| Technician | Ethan Brooks | `ethan@fixflow.demo` | Assigned request #3, completed jobs |

The login page has one-click demo fill buttons for the four main accounts. New public registrations can choose Tenant, Landlord or Technician; Administrator accounts are created only by an existing administrator.

---

## Guided Demo Workflow

This is the end-to-end workflow verified against MySQL during testing:

1. Open FixFlow and sign in as **Emma Collins** (`tenant@fixflow.demo`).
2. Go to **New Request**, click **Improve description** and **Analyze with AI**, then apply the suggestion.
3. Fill the remaining fields, upload an issue photo and submit. The request is saved with an AI summary and a `submitted` status; the landlord gets a notification.
4. Sign out and sign in as **Sarah Mitchell** (`landlord@fixflow.demo`).
5. Open the new request, **Approve** it, then **Assign** an active technician (for example Sophie Laurent).
6. Sign out and sign in as that technician (for example `sophie@fixflow.demo`).
7. Open **My Jobs**, open the job and **Accept job**, then **Start repair**.
8. Add a repair note, upload a **Before photo**, upload an **After photo**, and click **Mark work completed**. Completion is blocked until an after photo exists.
9. Sign out and sign back in as the tenant. The request now shows **Completed** with the full timeline, technician notes, before/after evidence and messages.
10. Sign in as the landlord to record the repair cost under **Expenses** and review it in **Analytics**.
11. Sign in as the administrator to review all activity, users, properties, categories, settings and the contact inbox.

You can also sign in as any other demo account to explore existing requests in every status.

---

## AI Configuration

FixFlow works without any AI key. When no key is configured, the assistant runs in **Demo mode** using transparent rule-based logic and labels every result as Demo mode in the UI and in the database (`ai_mode = 'demo'`).

To connect a real AI service, set these values in `.env`:

```env
AI_API_KEY=your_secret_key
AI_BASE_URL=https://api.openai.com/v1
AI_MODEL=gpt-4o-mini
```

- `AI_BASE_URL` must be the base URL that exposes an OpenAI-compatible `/chat/completions` endpoint. The app appends `/chat/completions`.
- Any compatible provider can be used (OpenAI, OpenRouter, Groq, Together, local gateways, etc.).
- The API key stays on the server in `includes/ai.php`; it is never sent to JavaScript.
- When the API call fails or returns invalid JSON, FixFlow automatically falls back to Demo mode rules and tells the user.
- The assistant never invents facts: its prompt asks for a clear rewrite of the tenant's own description.
- Safety warnings are always shown for potential electrical, fire, gas or flooding hazards, with instructions to contact emergency services where needed.

The live AI path is implemented but was not exercised during local testing because no external API key was configured. Demo mode was tested end to end.

---

## SMTP / Email Configuration

In-app notifications are always stored in MySQL. Email is an optional extra.

```env
SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USER=apikey-or-username
SMTP_PASS=your_password
SMTP_ENCRYPTION=tls
SMTP_FROM=no-reply@fixflow.example
SMTP_FROM_NAME=FixFlow
MAIL_ENABLED=0
```

- `SMTP_ENCRYPTION` accepts `tls` (STARTTLS, usually port 587) or `ssl` (usually port 465).
- When `SMTP_HOST` is blank and `MAIL_ENABLED=1`, FixFlow tries PHP `mail()`.
- When neither is usable, notifications still work in the app and email failures are logged without breaking the workflow.
- Email content uses the built-in `includes/mailer.php` SMTP client. PHPMailer is not required.
- Email delivery was not tested against a live mailbox because no SMTP credentials were available; the in-app notification system and database records were tested.

---

## Security

- **SQL injection:** PDO prepared statements everywhere; no user input is concatenated into SQL values.
- **Passwords:** `password_hash()` with bcrypt; verified with `password_verify()`; rehashed when needed.
- **CSRF:** Token on every state-changing form; `X-CSRF-Token` header for JSON APIs; invalid tokens return 419.
- **XSS:** All output escaped with `e()` (`htmlspecialchars` with `ENT_QUOTES`), including attributes and JavaScript-embedded data where applicable.
- **Authorization:** Role checks on every role folder; record-level checks in `request_for_user()`, `media.php`, messages API and notification API. Changing an ID in the URL does not grant access.
- **Sessions:** `HttpOnly`, `SameSite=Lax`, `Secure` when HTTPS, strict mode, session regeneration on login, login attempt throttling.
- **File uploads:** Validated extension-independent MIME type via `finfo`, `getimagesize()` check, 5 MB limit, random file names, only JPG/PNG/WebP/GIF accepted, scripts denied in upload folders.
- **Private evidence:** Maintenance photos are served through `media.php` after a participant check; `.htaccess` denies direct access to `uploads/maintenance`.
- **Secrets:** AI keys, DB password and SMTP credentials live only in `.env`; `.env` and SQL files are blocked by `.htaccess` and listed in `.gitignore`.
- **Admin safety:** Admins cannot deactivate themselves; the last active admin cannot be deactivated.
- **Uploads and paths:** `realpath()` checks ensure `media.php` only serves files inside allowed directories.
- **Audit trail:** Login, approvals, rejections, assignments, job updates, expense changes, user management, category changes and settings changes are logged in `activity_logs`.

For production: serve over HTTPS, set `APP_DEBUG=0`, use a least-privilege MySQL user, point `APP_URL` to your HTTPS domain, keep the CDN/local assets under your control and schedule database backups.

---

## Testing Performed

The application was run locally on **PHP 8.3.6** and **MySQL 8.0.46** with the schema imported from `database/fixflow.sql`. Checks performed:

- PHP syntax check (`php -l`) on every PHP file: passed.
- Public pages (`index.php`, `features.php`, `how-it-works.php`, `pricing.php`, `about.php`, `contact.php`, `login.php`, `register.php`): HTTP 200 with no PHP warnings or errors.
- Tenant, landlord, technician and admin pages: HTTP 200 after login with the correct role and no PHP errors.
- Registration, duplicate-email rejection, logout and inactive-account login blocking.
- Full maintenance workflow using real HTTP requests: tenant submits with image → landlord approves → landlord assigns → technician accepts → starts → adds note → completion blocked without after photo → uploads after photo → completes → tenant sees completed history and evidence. Database rows confirmed the final status, assignment and three attachments.
- AI Demo mode: “sparks from an electrical socket” returned Electrical + urgent + a safety warning; “Pipe problem kitchen water” was rewritten into a clearer description.
- Messaging API send + read/unread, notifications API mark-as-read, and unauthorized access attempts: unrelated technician got HTTP 403 for thread read/send; tenant got 404 for another tenant's request and was redirected away from the admin dashboard; a guest was redirected to login.
- Property CRUD: create with image, edit, add unit, delete; all redirected and updated MySQL correctly.
- Admin actions: activate/deactivate user (and blocked login while inactive), settings save, category add/update/toggle/delete, used-category deletion refusal, inbox read/unread status.
- Public contact form saved a message to the database.
- CSRF: POST without a valid token returned HTTP 419.
- Invalid upload: a text file disguised as `fake.jpg` was rejected and no request was created.
- Browser rendering: 27 screenshots captured with headless Chromium at 1440×900, plus a 390×844 mobile screenshot of the tenant dashboard. The rendered pages were inspected visually for layout and chart output.
- Responsive layout was spot-checked through the mobile screenshot of the tenant dashboard; other pages were not tested at every breakpoint or on physical devices.

Not tested: live AI provider calls (no key configured), real SMTP delivery (no mail server configured), and Apache-specific behaviour on XAMPP (local testing used PHP's built-in server with Apache `.htaccess` files present but not evaluated). Test on XAMPP once after copying if you rely on `.htaccess` rules.

---

## Documentation

- [`docs/architecture.md`](docs/architecture.md) — application layers, request lifecycle, authorization model, AI, messaging, uploads, security and extension points.
- [`docs/database-design.md`](docs/database-design.md) — ERD, table-by-table design, relationships, constraints, indexes and seed data.
- [`docs/screenshots/`](docs/screenshots) — screenshots used in this README.

---

## Known Limitations

- **Demo data and sample pricing:** all properties, people, costs and testimonials are demonstration data. Plans are sample prices; no payment gateway is included.
- **AI live mode:** requires an OpenAI-compatible key. Without it, the labeled Demo mode rules are used. The live API request path was not tested without credentials.
- **Email:** SMTP/mail delivery is optional and was not tested against a real provider. In-app notifications are fully functional.
- **No password reset by email:** users can change their password from Profile. A “forgot password” flow would need a configured mail service.
- **Property locations:** the platform stores address and city as text and does not include an interactive map.
- **Reassigning a technician:** history from the previous technician stays in the request timeline, but the assignment table keeps only the current technician per request by design.
- **Uploads on reset:** re-importing the SQL file resets database rows but does not delete files already in `uploads/`.
- **Built-in PHP server:** suitable for local demos only; `.htaccess` protections need Apache (or equivalent Nginx rules).
- **Currency formatting:** the configured currency symbol is prefixed to `number_format()` output; locale-specific separators are not implemented.

---

## License

This project is provided for portfolio, demonstration and educational use. Add a license of your choice before distributing it commercially.
