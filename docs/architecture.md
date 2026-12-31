# FixFlow — Application Architecture

This document explains how FixFlow is put together: the request lifecycle, folder responsibilities, authorization model, AI integration, messaging, file storage, security controls and extension points.

## 1. High-Level View

```text
Browser (HTML + Bootstrap + vanilla JS + Chart.js)
        │  HTML forms, Fetch/AJAX JSON, image URLs
        ▼
Apache / PHP built-in server
        │
        ├── Public pages (index, features, pricing, about, contact, login, register)
        ├── Authenticated pages (tenant/, landlord/, technician/, admin/, request.php, messages.php, ...)
        ├── JSON API (api/ai.php, api/notifications.php, api/messages.php)
        └── Media gateway (media.php)
        │
        ├── includes/  → helpers, auth/RBAC, AI service, mailer, layout partials
        ├── config/    → environment loader, session bootstrap, PDO singleton
        ▼
MySQL 8 (fixflow_db)  +  uploads/ (private maintenance evidence, public property images and avatars)
```

FixFlow is a classic server-rendered PHP application. Each page is a controller and a view: it validates the session and role, performs any POST action, queries MySQL with PDO, then includes the shared header and footer. JavaScript handles progressive enhancements — modals, toasts, charts, AI assistant calls, notifications and chat polling — while all business rules and permissions stay on the server.

## 2. Folder Responsibilities

| Path | Responsibility |
| --- | --- |
| `config/app.php` | Loads `.env`, defines constants (`BASE_URL`, app name, timezone, mail and AI settings), starts the session with hardened cookie settings, sets security headers |
| `config/database.php` | PDO singleton (`db()`), `ERRMODE_EXCEPTION`, emulated prepares off, utf8mb4 |
| `includes/functions.php` | Escaping (`e()`), URL building, CSRF helpers, flash messages, formatting, status/priority metadata, request access helper, notification creator, activity logger, image upload helper, pagination helper |
| `includes/auth.php` | `current_user()`, `require_login()`, `require_role()`, tenant unit lookup, role redirects |
| `includes/ai.php` | Prompt construction, Chat Completions HTTP call (cURL), robust JSON parsing, Demo mode fallback rules, safety detection |
| `includes/mailer.php` | Optional SMTP client (STARTTLS/SSL) and `mail()` fallback; failures are logged and never break the user flow |
| `includes/header.php`, `footer.php` | Marketing page shell, navigation, design system CSS/JS includes |
| `includes/app_header.php`, `sidebar.php`, `app_footer.php` | Authenticated workspace shell: top bar, notification menu, role-aware sidebar and scripts |
| `includes/auth_top.php`, `auth_bottom.php` | Login/register split-screen layout |
| `tenant/`, `landlord/`, `technician/`, `admin/` | Role-specific dashboards and management pages |
| `request.php` | Shared request detail, timeline and all workflow actions (POST handlers); access is narrowed per user by `request_for_user()` |
| `messages.php`, `notifications.php`, `profile.php` | Shared authenticated pages for messaging, notification history and profile settings |
| `api/` | JSON endpoints used by the JS layer |
| `media.php` | Streams private maintenance attachments after verifying request participation |
| `assets/` | Custom CSS design system, dashboard styles, responsive rules, JS modules, bundled photography and favicon |
| `database/fixflow.sql` | Schema + demo seed |
| `uploads/` | Writable storage with per-folder `.htaccess` rules |

## 3. Request Lifecycle

1. **Web server** routes the request (Apache `.htaccess` or PHP built-in server). Static assets are served directly.
2. **Bootstrap** — the page includes `config/app.php`. `.env` is parsed, session starts with `httponly`, `samesite=Lax`, `secure` when HTTPS and strict mode. Timezone is set.
3. **Authentication** — `require_login()` or `require_role('landlord')` runs before any business logic. Guests are redirected to `login.php` with a safe `next` target; wrong roles are redirected to their own dashboard or receive 404 for record-specific pages.
4. **Action handling** — POST requests validate the CSRF token first (invalid tokens return HTTP 419), validate input and business rules, then write to MySQL. Successful mutations set a flash message and redirect (Post/Redirect/Get).
5. **Data loading** — the page loads only the records the user is allowed to see, using prepared statements and owner/participant constraints.
6. **Rendering** — shared header/sidebar output is followed by the page content. All dynamic text passes through `e()`.
7. **Client enhancement** — `dashboard.js`, `maintenance.js`, `messages.js` and `notifications.js` attach behavior on `DOMContentLoaded`.

JSON API calls follow the same bootstrap and auth steps, then return JSON with the correct HTTP status (`200`, `400`, `403`, `404`, `419`, `422`, `500`).

## 4. Authentication and Authorization

### Sessions

- Passwords are stored with `password_hash(..., PASSWORD_DEFAULT)` (bcrypt) and checked with `password_verify()`.
- Session ID regenerates on login; logout clears session data and expires the cookie.
- Each login writes `users.last_login_at` and an `activity_logs` entry.
- Inactive accounts are blocked at login and on subsequent requests once detected.

### Role boundaries

| Area | Tenant | Landlord | Technician | Admin |
| --- | --- | --- | --- | --- |
| Public pages | yes | yes | yes | yes |
| Submit request | own property/unit | no | no | no |
| View a request | own requests | requests on own properties | requests assigned to them | all |
| Approve / reject / assign | no | own property requests | no | via own request view (read-only admin role by design) |
| Accept / start / complete job | no | no | assigned requests | no |
| Create / edit properties, units, tenants | no | own properties | no | no (admin can suspend/reactivate) |
| Expenses, landlord reports, analytics | no | own properties | no | platform analytics |
| Users, categories, settings, inbox, activity log | no | no | no | yes |

### Record-level checks

- `request_for_user($id)` joins property, tenant and technician assignment and returns the request only when the current user is the tenant, the property's landlord, the assigned technician or an administrator. Unauthorized IDs return 404 to avoid leaking existence.
- `api/messages.php` checks the current user against the request participants before listing or sending a message. A technician must be the currently assigned technician to read or post in that thread; unrelated technicians receive 403.
- `media.php` resolves the attachment's request, applies the same participant check, then verifies the resolved file path is inside `uploads/maintenance` before streaming.
- Landlord pages add `landlord_id = current user` or `properties.landlord_id = current user` predicates to every query.
- Tenant pages resolve the tenant's active assignment and only accept property/unit IDs from that assignment.
- Admin deactivation refuses to deactivate the current admin or the last active admin.

### CSRF

- `csrf_token()` stores a per-session token. Forms embed it as a hidden field; JavaScript reads the meta tag and sends it as `X-CSRF-Token`.
- `verify_csrf()` compares with `hash_equals()`; failure returns 419 and stops the action.
- State-changing GET requests do not exist; deletes and updates use POST forms or POST JSON.

## 5. Core Workflow

```text
Tenant creates request
   ├─ validates assignment, fields, CSRF, upload
   ├─ AI summary/priority/category (if requested) with ai_mode
   ├─ INSERT maintenance_requests (status submitted)
   ├─ INSERT request_attachments (kind issue) if a photo was provided
   ├─ INSERT maintenance_updates (request submitted)
   ├─ notify landlord(s) and admins + optional email
   └─ log activity
Landlord opens request
   ├─ Approve: status under_review/approved, approved_at, timeline, notification to tenant
   ├─ Reject: requires reason, status rejected, timeline, notification
   └─ Assign technician: validates technician role and active status, upserts technician_assignments (assigned), sets request assigned, notifies technician and tenant
Technician opens My Jobs
   ├─ Accept: assignment accepted; request assigned; timeline + notify landlord/tenant
   ├─ Start: assignment in_progress; request in_progress; started_at; timeline + notifications
   ├─ Add note / upload before photo / message
   ├─ Upload after photo (required before completion)
   └─ Complete: requires after photo; sets request completed, completed_at; assignment completed; completion timeline; notifications; log
Landlord records expense (optional) and analytics update automatically from the database
```

Every transition is idempotent-guarded: a stale tab or repeated POST cannot perform an invalid transition such as completing an already rejected request or accepting an unassigned job.

## 6. AI Subsystem

`includes/ai.php` provides three operations used by both the page and `api/ai.php`:

- **Rewrite description** — turns short notes into a clear, factual issue description while preserving the tenant's meaning.
- **Analyze request** — suggests category, priority, safety flag and summary from the title/description.
- **Summarize** — a concise request summary for staff.

Flow:

1. If `AI_API_KEY` is empty, run the Demo mode classifier/rewriter and return `mode: "demo"`.
2. Otherwise call `{AI_BASE_URL}/chat/completions` with the configured model using cURL, a strict JSON-only system prompt, a timeout and a small payload.
3. Parse and validate the JSON response against allowed categories/priorities. Invalid or failed responses fall back to Demo mode with a visible note.
4. Save the result with `ai_summary` and `ai_mode` (`ai` or `demo`) when the request is created.
5. The UI labels the mode in the AI panel, on request views and in the stored record.

Demo mode rules include keyword groups per category, urgency keywords, a priority heuristic and explicit safety terms (sparks, exposed wiring, burning smell, smoke, gas, flooding). Safety flags always surface an urgent warning and advise contacting emergency services or the landlord immediately. The fallback is intentionally transparent and is not presented as a live AI result.

## 7. Notifications and Email

`notify_user($userId, $type, $title, $body, $link)` inserts a `notifications` row. Higher-level helpers create notifications for workflow events and duplicate the important ones to email when mail is enabled. The top bar fetches unread notifications and count via `api/notifications.php`; actions mark one or all as read. A notification history page lists all items with filters.

Email delivery is isolated in `includes/mailer.php`. SMTP calls are wrapped so a mail failure is logged to the PHP error log and does not abort the request or roll back the in-app notification. `MAIL_ENABLED=0` disables outbound mail entirely.

## 8. Messaging

- Messages are always tied to a request (`messages.request_id`).
- The messenger page (`messages.php`) lists threads the user participates in, shows the conversation and allows replies. `api/messages.php` provides list/send/mark-read actions for polling and optimistic sending.
- Participants are computed from the request: tenant, property landlord, currently assigned technician and admins. The server checks membership on every API call, not only when the thread list is built.
- Sending a message inserts the row and creates a notification for the recipient with a link to the request thread.
- Read state is tracked per message with `read_at`. Unread counts are per user and request.
- Message bodies are stored as plain text and escaped at render time; no HTML from users is trusted.

## 9. File Storage and Image Handling

| Folder | Visibility | Used for |
| --- | --- | --- |
| `uploads/maintenance/` | Private; direct access denied by `.htaccess`; served only by `media.php` | Issue photos, before/after/evidence photos |
| `uploads/properties/` | Public | Landlord property cover images |
| `uploads/profiles/` | Public | User avatars |

Upload validation in the helper:

1. Check the PHP upload error code and size limit (5 MB).
2. Detect MIME with `finfo_file()` and allow only `image/jpeg`, `image/png`, `image/webp`, `image/gif`.
3. Confirm the file is a real image with `getimagesize()`.
4. Generate a random file name with the correct extension from the detected MIME (never trust the original extension).
5. Store with `move_uploaded_file()` and insert metadata into `request_attachments`.
6. Old property/avatar images are not deleted automatically when replaced, to avoid breaking references; cleanup can be added if needed.

`media.php` loads the attachment, checks request access, builds a path relative to the uploads root and compares `realpath()` against the allowed base before sending the correct `Content-Type`. Path traversal is therefore blocked even if a database value were corrupted.

## 10. Frontend Architecture

- **Design system** — `assets/css/style.css` defines CSS variables for the brand palette (Emerald `#123D32`, Navy `#172A3A`, Ivory `#F5F0E7`, Gold `#C6A66B`, Sage `#DCE8E1`, Terracotta `#B65E48`), typography, buttons, cards, forms and marketing sections.
- **Workspace styles** — `dashboard.css` covers the authenticated shell, stat cards, tables, charts, timeline, messenger, kanban pills and settings; `responsive.css` handles breakpoints and the mobile off-canvas sidebar.
- **Scripts** — `main.js` (reveal animations, password toggles, demo credential fill, alert auto-dismiss), `dashboard.js` (Chart.js initialization from JSON embedded by PHP, sidebar toggle, confirms, toasts), `maintenance.js` (AI assistant, multi-step job photo UI, filters), `messages.js` (thread switching, polling, send), `notifications.js` (dropdown fetch, mark read).
- **Chart data** — PHP aggregates MySQL data and passes labels/datasets as JSON to Chart.js. No chart values are hardcoded.
- **Progressive enhancement** — core forms (login, request creation, approval, assignment, job updates, expenses, admin actions) work as normal HTML POST forms; JavaScript adds convenience but is not the security boundary.

## 11. Error Handling and Logging

- Database errors throw PDO exceptions; in production (`APP_DEBUG=0`) users see a generic error page/flash while details go to the PHP error log. During local development `APP_DEBUG=1` surfaces messages.
- Validation errors are returned to the form with preserved input and a clear message.
- Access violations return 403/404 with a friendly error page rather than a blank screen.
- `activity_logs` records key business actions (login, request transitions, assignment, job completion, expense changes, property changes, user/category/settings changes).
- Mail and AI failures degrade gracefully: notifications persist in-app; AI falls back to Demo mode with a visible label.

## 12. Security Controls Summary

| Threat | Control |
| --- | --- |
| SQL injection | PDO prepared statements with bound parameters; no dynamic value concatenation |
| XSS | Output escaping with `e()`; JSON encoded with `json_encode` flags; plain-text chat |
| CSRF | Per-session token in forms and `X-CSRF-Token` header; 419 on mismatch |
| Broken access control | Role guards per folder plus record-level checks; 404 for unauthorized IDs |
| Session hijacking | Regenerated ID on login, `HttpOnly`/`SameSite`/`Secure` cookies, strict mode |
| Brute force | Login attempt throttling per session/IP key |
| File upload abuse | MIME + image validation, size cap, randomized names, image-only allowlist, script execution denied in uploads |
| Private attachment leak | `.htaccess` deny plus `media.php` participant check and `realpath()` boundary |
| Secret exposure | `.env` only on server; env files and SQL blocked by `.htaccess`; `.gitignore` excludes `.env` |
| Privilege escalation | Admin role cannot be self-assigned at registration; last-admin protection |
| Path traversal | `realpath()` containment check in `media.php` |

## 13. Extension Points

- **Real AI provider** — set `AI_API_KEY`, `AI_BASE_URL`, `AI_MODEL`. To add fields to the analysis result, extend the JSON schema in `includes/ai.php` and the matching UI panel in `tenant/request-new.php`.
- **Email templates** — centralize HTML bodies in helper functions in `includes/mailer.php` / notification helpers.
- **Payments** — the three pricing plans are sample figures; integrate a payment provider outside the current scope.
- **Password reset** — add a token table and a route that uses the existing mailer.
- **Local assets for offline use** — download Bootstrap, Bootstrap Icons, Chart.js and fonts into `assets/vendor/` and update the links in the header partials.
- **REST API** — `api/` endpoints show the pattern for JSON + CSRF + session auth; new endpoints should reuse `require_login()` and participant helpers.
- **Multi-property tenants** — `tenant_assignments` already supports multiple active rows; UI assumes the primary active unit but queries can be extended to list all.

## 14. Deployment Notes

- Point the document root at the project root (or a subfolder for shared hosting). Ensure `AllowOverride All` on Apache so the `.htaccess` rules apply.
- Set `APP_ENV=production`, `APP_DEBUG=0`, `APP_URL=https://your-domain`, and valid MySQL, SMTP and optional AI credentials.
- Use HTTPS; secure cookies switch on automatically when HTTPS is detected.
- Make `uploads/` writable by the web server but keep PHP execution disabled there (already blocked by `.htaccess`).
- Back up `fixflow_db` and `uploads/` together, since attachment rows reference files on disk.
- Log rotation and a disk quota for `uploads/` are recommended for long-running deployments.
- For Nginx, mirror the `.htaccess` rules: deny direct access to `uploads/maintenance`, `config`, `includes`, `database`, `docs` and dotfiles, and route PHP to FPM.
