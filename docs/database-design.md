# FixFlow — Database Design

FixFlow uses **MySQL 8** with **InnoDB** tables, `utf8mb4` encoding and foreign keys. The complete schema and demo data live in [`database/fixflow.sql`](../database/fixflow.sql). Importing that file creates the `fixflow_db` database, all 15 tables and the seed rows.

## 1. Design Goals

- Keep operational data normalized: users, properties, units, assignments, requests, attachments, messages, notifications and expenses are separate entities.
- Enforce relational integrity with foreign keys and `ON DELETE` rules that match the business meaning.
- Preserve history: timeline updates, activity logs and notifications are append-only records; deleting a request cascades its dependent timeline and messages, while deleting a user keeps expenses/requests consistent through cascades or `SET NULL`.
- Support filtering, sorting, pagination and analytics with indexes on frequent lookup columns and date fields.
- Keep demo data realistic and clearly separate from application logic.

## 2. Conventions

| Convention | Value |
| --- | --- |
| Primary keys | `id` `INT UNSIGNED AUTO_INCREMENT` (or `BIGINT` for `activity_logs`) |
| Timestamps | `created_at` / `updated_at` `DATETIME`, UTC by default |
| Soft state | `status` / `is_active` columns instead of deleting most business records |
| Money | `DECIMAL(10,2)` with the currency symbol configured in `platform_settings` |
| Enum values | Lowercase snake_case (`in_progress`, `under_review`) |
| Foreign key naming | `fk_<table>_<reference>` and indexes `idx_<table>_<purpose>` |
| Unique keys | `uq_<table>_<purpose>` |

## 3. Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ PROPERTIES : owns
    USERS ||--o{ TENANT_ASSIGNMENTS : "tenant in"
    USERS ||--o{ MAINTENANCE_REQUESTS : submits
    USERS ||--o{ REQUEST_ATTACHMENTS : uploads
    USERS ||--o{ TECHNICIAN_ASSIGNMENTS : "assigned as technician"
    USERS ||--o{ MESSAGES : sends
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ MAINTENANCE_EXPENSES : records
    USERS ||--o{ MAINTENANCE_UPDATES : authors
    USERS ||--o{ ACTIVITY_LOGS : performs

    PROPERTIES ||--o{ PROPERTY_UNITS : contains
    PROPERTIES ||--o{ MAINTENANCE_REQUESTS : has
    PROPERTIES ||--o{ MAINTENANCE_EXPENSES : incurs

    PROPERTY_UNITS ||--o{ TENANT_ASSIGNMENTS : assigned
    PROPERTY_UNITS ||--o{ MAINTENANCE_REQUESTS : "reported for"

    MAINTENANCE_CATEGORIES ||--o{ MAINTENANCE_REQUESTS : classifies

    MAINTENANCE_REQUESTS ||--o{ REQUEST_ATTACHMENTS : includes
    MAINTENANCE_REQUESTS ||--o| TECHNICIAN_ASSIGNMENTS : "current assignment"
    MAINTENANCE_REQUESTS ||--o{ MAINTENANCE_UPDATES : timeline
    MAINTENANCE_REQUESTS ||--o{ MESSAGES : thread
    MAINTENANCE_REQUESTS ||--o{ MAINTENANCE_EXPENSES : "cost for"

    USERS {
      int id PK
      varchar full_name
      varchar email UK
      varchar phone
      varchar password_hash
      enum role
      varchar avatar
      enum status
      datetime last_login_at
    }

    PROPERTIES {
      int id PK
      int landlord_id FK
      varchar name
      varchar address
      varchar city
      enum property_type
      smallint total_units
      text description
      varchar image
      enum status
    }

    PROPERTY_UNITS {
      int id PK
      int property_id FK
      varchar unit_number
      tinyint bedrooms
      decimal bathrooms
      decimal rent_amount
      enum status
    }

    TENANT_ASSIGNMENTS {
      int id PK
      int unit_id FK
      int tenant_id FK
      int assigned_by FK
      date start_date
      date end_date
      enum status
    }

    MAINTENANCE_CATEGORIES {
      int id PK
      varchar name UK
      varchar slug UK
      varchar icon
      smallint sort_order
      tinyint is_active
    }

    MAINTENANCE_REQUESTS {
      int id PK
      int property_id FK
      int unit_id FK
      int tenant_id FK
      int category_id FK
      varchar title
      text description
      text additional_notes
      enum priority
      enum status
      text ai_summary
      enum ai_mode
      varchar rejection_reason
      datetime approved_at
      datetime completed_at
    }

    REQUEST_ATTACHMENTS {
      int id PK
      int request_id FK
      int uploaded_by FK
      varchar file_path
      varchar original_name
      varchar mime_type
      int file_size
      enum kind
    }

    TECHNICIAN_ASSIGNMENTS {
      int id PK
      int request_id FK "unique"
      int technician_id FK
      int assigned_by FK
      enum status
      text notes
      datetime assigned_at
      datetime accepted_at
      datetime started_at
      datetime completed_at
    }

    MAINTENANCE_UPDATES {
      int id PK
      int request_id FK
      int user_id FK
      enum type
      text message
    }

    MESSAGES {
      int id PK
      int request_id FK
      int sender_id FK
      int receiver_id FK
      text body
      datetime read_at
    }

    NOTIFICATIONS {
      int id PK
      int user_id FK
      varchar type
      varchar title
      text body
      varchar link
      datetime read_at
    }

    MAINTENANCE_EXPENSES {
      int id PK
      int landlord_id FK
      int property_id FK
      int request_id FK
      varchar category
      varchar vendor
      varchar description
      decimal amount
      date expense_date
    }

    ACTIVITY_LOGS {
      bigint id PK
      int user_id FK
      varchar action
      varchar entity_type
      int entity_id
      varchar description
      varchar ip_address
    }

    PLATFORM_SETTINGS {
      varchar setting_key PK
      text setting_value
    }

    CONTACT_MESSAGES {
      int id PK
      varchar name
      varchar email
      varchar subject
      text message
      enum status
      datetime created_at
    }
```

## 4. Table Reference

### 4.1 `users`

Stores every platform account: tenants, landlords, technicians and administrators.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Account ID |
| `full_name` | VARCHAR(120) | Display name |
| `email` | VARCHAR(190) UNIQUE | Login identifier, case-insensitive collation |
| `phone` | VARCHAR(30) NULL | Contact number |
| `password_hash` | VARCHAR(255) | Bcrypt hash via `password_hash()` |
| `role` | ENUM(`tenant`,`landlord`,`technician`,`admin`) | Authorization role |
| `avatar` | VARCHAR(255) NULL | Relative upload path |
| `status` | ENUM(`active`,`inactive`) | Inactive users cannot log in |
| `last_login_at` | DATETIME NULL | Updated on successful login |
| `created_at`, `updated_at` | DATETIME | Timestamps |

Index: `idx_users_role_status (role, status)`.

### 4.2 `platform_settings`

Key/value store for admin-editable platform settings.

| Column | Type | Notes |
| --- | --- | --- |
| `setting_key` | VARCHAR(80) PK | `platform_name`, `support_email`, `currency_symbol`, `maintenance_sla_hours`, `allow_public_registration` |
| `setting_value` | TEXT | Raw value; `settings()` helper caches and reads values |
| `updated_at` | DATETIME | Auto-updated |

### 4.3 `maintenance_categories`

Issue categories used in request forms, filters and AI suggestions.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Category ID |
| `name` | VARCHAR(80) UNIQUE | Display name (e.g. Plumbing) |
| `slug` | VARCHAR(80) UNIQUE | Stable identifier (e.g. plumbing) |
| `icon` | VARCHAR(60) | Bootstrap Icon class |
| `sort_order` | SMALLINT UNSIGNED | Admin-controlled order |
| `is_active` | TINYINT(1) | Inactive categories are hidden from new requests |
| `created_at`, `updated_at` | DATETIME | Timestamps |

Deleting a category is refused while requests reference it; `maintenance_requests.category_id` would otherwise become `NULL`.

### 4.4 `properties`

Landlord-owned buildings or homes.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Property ID |
| `landlord_id` | INT UNSIGNED FK → `users.id` | Owner; `ON DELETE CASCADE` |
| `name` | VARCHAR(160) | Property name |
| `address` | VARCHAR(255) | Street address |
| `city` | VARCHAR(100) | City/region text |
| `property_type` | ENUM(`Apartment Building`,`Townhouse`,`Single Family Home`,`Commercial`,`Condo`) | Type |
| `total_units` | SMALLINT UNSIGNED | Kept in sync with units added/removed |
| `description` | TEXT NULL | Optional description |
| `image` | VARCHAR(255) NULL | Uploaded cover photo |
| `status` | ENUM(`active`,`inactive`,`under_maintenance`) | Admin can suspend/reactivate |
| `created_at`, `updated_at` | DATETIME | Timestamps |

Indexes: `idx_properties_landlord`, `idx_properties_city`.

### 4.5 `property_units`

Individual rentable units inside a property.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Unit ID |
| `property_id` | INT UNSIGNED FK → `properties.id` | `ON DELETE CASCADE` |
| `unit_number` | VARCHAR(30) | Unique per property (`uq_unit_per_property`) |
| `bedrooms` | TINYINT UNSIGNED | Default 1 |
| `bathrooms` | DECIMAL(3,1) | Default 1.0 |
| `rent_amount` | DECIMAL(10,2) | Monthly rent, default 0 |
| `status` | ENUM(`vacant`,`occupied`,`maintenance`) | Unit state |
| `created_at`, `updated_at` | DATETIME | Timestamps |

### 4.6 `tenant_assignments`

Links a tenant to a unit for a period of time.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Assignment ID |
| `unit_id` | INT UNSIGNED FK → `property_units.id` | `ON DELETE CASCADE` |
| `tenant_id` | INT UNSIGNED FK → `users.id` | Tenant; `ON DELETE CASCADE` |
| `assigned_by` | INT UNSIGNED FK → `users.id` NULL | Landlord/admin who assigned; `ON DELETE SET NULL` |
| `start_date` | DATE | Start of tenancy |
| `end_date` | DATE NULL | End date when ended |
| `status` | ENUM(`active`,`ended`) | Active tenancy drives tenant property access |
| `created_at`, `updated_at` | DATETIME | Timestamps |

Indexes: `idx_assignments_unit (unit_id, status)`, `idx_assignments_tenant (tenant_id, status)`.

### 4.7 `maintenance_requests`

Core workflow table. One row per reported issue.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Request ID |
| `property_id` | INT UNSIGNED FK → `properties.id` | `ON DELETE CASCADE` |
| `unit_id` | INT UNSIGNED FK → `property_units.id` NULL | `ON DELETE SET NULL` |
| `tenant_id` | INT UNSIGNED FK → `users.id` | Reporter; `ON DELETE CASCADE` |
| `category_id` | INT UNSIGNED FK → `maintenance_categories.id` NULL | `ON DELETE SET NULL` |
| `title` | VARCHAR(180) | Short issue title |
| `description` | TEXT | Tenant's issue description |
| `additional_notes` | TEXT NULL | Access instructions etc. |
| `priority` | ENUM(`low`,`medium`,`high`,`urgent`) | Default `medium` |
| `status` | ENUM(`submitted`,`under_review`,`approved`,`assigned`,`in_progress`,`completed`,`rejected`) | Workflow state |
| `ai_summary` | TEXT NULL | Generated summary shown to staff |
| `ai_mode` | ENUM(`ai`,`demo`) NULL | Which assistant produced the summary |
| `rejection_reason` | VARCHAR(500) NULL | Required when rejecting |
| `approved_at` | DATETIME NULL | Set on approval |
| `completed_at` | DATETIME NULL | Set on completion |
| `created_at`, `updated_at` | DATETIME | Timestamps |

Indexes: `idx_requests_property`, `idx_requests_tenant`, `idx_requests_status`, `idx_requests_priority`, `idx_requests_created`.

### 4.8 `request_attachments`

Issue, before, after and evidence photos.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Attachment ID |
| `request_id` | INT UNSIGNED FK → `maintenance_requests.id` | `ON DELETE CASCADE` |
| `uploaded_by` | INT UNSIGNED FK → `users.id` | `ON DELETE CASCADE` |
| `file_path` | VARCHAR(255) | Stored relative path under `uploads/maintenance` |
| `original_name` | VARCHAR(255) | Sanitized original file name |
| `mime_type` | VARCHAR(100) | Detected with `finfo` |
| `file_size` | INT UNSIGNED | Size in bytes |
| `kind` | ENUM(`issue`,`before`,`after`,`evidence`) | Stage of the photo |
| `created_at` | DATETIME | Upload time |

### 4.9 `technician_assignments`

Current technician assigned to a request, plus acceptance and completion timestamps. `uq_assignment_request` enforces one active assignment row per request; reassignment updates the existing row and resets its status to `assigned`.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Assignment ID |
| `request_id` | INT UNSIGNED FK → `maintenance_requests.id` UNIQUE | `ON DELETE CASCADE` |
| `technician_id` | INT UNSIGNED FK → `users.id` | `ON DELETE CASCADE` |
| `assigned_by` | INT UNSIGNED FK → `users.id` NULL | `ON DELETE SET NULL` |
| `status` | ENUM(`assigned`,`accepted`,`in_progress`,`completed`) | Technician-side state |
| `notes` | TEXT NULL | Reserved for assignment notes |
| `assigned_at` | DATETIME | Defaults to current time |
| `accepted_at` | DATETIME NULL | Set when technician accepts |
| `started_at` | DATETIME NULL | Set when repair starts |
| `completed_at` | DATETIME NULL | Set when repair completes |
| `created_at`, `updated_at` | DATETIME | Timestamps |

Index: `idx_assignment_technician (technician_id, status)`.

### 4.10 `maintenance_updates`

Append-only timeline for each request.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Update ID |
| `request_id` | INT UNSIGNED FK → `maintenance_requests.id` | `ON DELETE CASCADE` |
| `user_id` | INT UNSIGNED FK → `users.id` NULL | Author; `ON DELETE SET NULL` |
| `type` | ENUM(`status`,`note`,`approval`,`rejection`,`assignment`,`completion`,`system`) | Event type |
| `message` | TEXT | Human-readable entry |
| `created_at` | DATETIME | Event time |

Index: `idx_updates_request (request_id, created_at)`.

### 4.11 `messages`

Secure request-linked conversation. A message always belongs to one request and names an explicit sender and receiver. Participants are the request's tenant, the landlord who owns the property, the currently assigned technician and administrators. Access is checked server-side in `api/messages.php`.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Message ID |
| `request_id` | INT UNSIGNED FK → `maintenance_requests.id` | `ON DELETE CASCADE` |
| `sender_id` | INT UNSIGNED FK → `users.id` | `ON DELETE CASCADE` |
| `receiver_id` | INT UNSIGNED FK → `users.id` | `ON DELETE CASCADE` |
| `body` | TEXT | Message text |
| `read_at` | DATETIME NULL | Receiver's read timestamp |
| `created_at` | DATETIME | Sent time |

Indexes: `idx_messages_request (request_id, created_at)`, `idx_messages_receiver (receiver_id, read_at)`.

### 4.12 `notifications`

In-app notifications shown in the top bar and history page.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Notification ID |
| `user_id` | INT UNSIGNED FK → `users.id` | Recipient; `ON DELETE CASCADE` |
| `type` | VARCHAR(50) | `request`, `message`, `assignment`, `system`, etc. |
| `title` | VARCHAR(180) | Bold headline |
| `body` | TEXT | Details |
| `link` | VARCHAR(255) NULL | Relative app link |
| `read_at` | DATETIME NULL | NULL means unread |
| `created_at` | DATETIME | Created time |

Index: `idx_notifications_user (user_id, read_at, created_at)`.

### 4.13 `maintenance_expenses`

Landlord-recorded repair and maintenance costs.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Expense ID |
| `landlord_id` | INT UNSIGNED FK → `users.id` | `ON DELETE CASCADE` |
| `property_id` | INT UNSIGNED FK → `properties.id` | `ON DELETE CASCADE` |
| `request_id` | INT UNSIGNED FK → `maintenance_requests.id` NULL | Optional link; `ON DELETE SET NULL` |
| `category` | VARCHAR(80) | Free-text category, default `General` |
| `vendor` | VARCHAR(120) NULL | Contractor/vendor name |
| `description` | VARCHAR(500) NULL | Work description |
| `amount` | DECIMAL(10,2) | Cost |
| `expense_date` | DATE | Used for monthly analytics and filters |
| `created_at`, `updated_at` | DATETIME | Timestamps |

Indexes: `idx_expenses_landlord (landlord_id, expense_date)`, `idx_expenses_property`.

### 4.14 `activity_logs`

Audit trail for security and operations.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | BIGINT UNSIGNED PK, AI | Log ID |
| `user_id` | INT UNSIGNED FK → `users.id` NULL | Actor; `ON DELETE SET NULL` |
| `action` | VARCHAR(80) | e.g. `auth.login`, `request.created`, `request.approved`, `job.completed`, `expense.created` |
| `entity_type` | VARCHAR(60) NULL | e.g. `request`, `property`, `user`, `category`, `settings` |
| `entity_id` | INT UNSIGNED NULL | Related record ID |
| `description` | VARCHAR(500) | Human-readable summary |
| `ip_address` | VARCHAR(45) | IPv4 or IPv6 |
| `created_at` | DATETIME | Event time |

Indexes: `idx_activity_user`, `idx_activity_created`.

### 4.15 `contact_messages`

Messages sent from the public Contact page and shown in Admin → Contact Inbox.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INT UNSIGNED PK, AI | Message ID |
| `name` | VARCHAR(120) | Sender name |
| `email` | VARCHAR(190) | Sender email |
| `subject` | VARCHAR(180) | Subject |
| `message` | TEXT | Body |
| `status` | ENUM(`new`,`read`) | Inbox state |
| `created_at` | DATETIME | Received time |

Index: `idx_contact_status`.

## 5. Relationship Summary

| Parent | Child | Cardinality | Delete rule |
| --- | --- | --- | --- |
| `users` (landlord) | `properties` | 1 → many | CASCADE |
| `properties` | `property_units` | 1 → many | CASCADE |
| `property_units` | `tenant_assignments` | 1 → many | CASCADE |
| `users` (tenant) | `tenant_assignments` | 1 → many | CASCADE |
| `users` (landlord) | `maintenance_requests` via `properties` | 1 → many | CASCADE through property |
| `users` (tenant) | `maintenance_requests` | 1 → many | CASCADE |
| `property_units` | `maintenance_requests` | 1 → many (optional) | SET NULL |
| `maintenance_categories` | `maintenance_requests` | 1 → many (optional) | SET NULL |
| `maintenance_requests` | `request_attachments` | 1 → many | CASCADE |
| `maintenance_requests` | `technician_assignments` | 1 → 0..1 | CASCADE |
| `users` (technician) | `technician_assignments` | 1 → many | CASCADE |
| `maintenance_requests` | `maintenance_updates` | 1 → many | CASCADE |
| `maintenance_requests` | `messages` | 1 → many | CASCADE |
| `maintenance_requests` | `maintenance_expenses` | 1 → many (optional) | SET NULL |
| `users` | `notifications` | 1 → many | CASCADE |
| `properties`, `users` (landlord) | `maintenance_expenses` | 1 → many | CASCADE |
| `users` | `activity_logs` | 1 → many (optional) | SET NULL |

## 6. Workflow State Machines

### Request status (`maintenance_requests.status`)

```text
submitted ──► under_review ──► approved ──► assigned ──► in_progress ──► completed
    │              │              │
    └──────────────┴──────────────┴──► rejected
```

- A new tenant request starts at `submitted` (or `under_review` when appropriate).
- The landlord approves to `approved`, then assigns a technician, which sets `assigned`.
- The technician's assignment must be accepted and started; the first start sets request `in_progress`.
- Completion sets request `completed`, assignment `completed`, and `completed_at`.
- Rejection requires a reason and is only possible before work starts.

### Technician assignment status (`technician_assignments.status`)

```text
assigned ──► accepted ──► in_progress ──► completed
```

Reassigning a request resets the row's technician and status to `assigned`, clearing `accepted_at`, `started_at` and `completed_at`. The old technician loses future access; their existing timeline entries remain.

### Unit status (`property_units.status`)

`vacant` ↔ `occupied`, plus `maintenance`. Assigning a tenant marks the unit `occupied`; ending the tenancy marks it `vacant` unless another active assignment exists.

## 7. Seed Data (Demo)

`database/fixflow.sql` seeds:

| Table | Rows | Notes |
| --- | --- | --- |
| `users` | 10 | 1 admin, 2 landlords, 4 tenants, 3 technicians; password `DemoPass123!` |
| `platform_settings` | 5 | Platform name, support email, currency, maintenance SLA hours, public registration |
| `maintenance_categories` | 8 | Plumbing, Electrical, HVAC, Painting, Cleaning, Structural, Appliances, Other |
| `properties` | 4 | 2 per landlord across Portland and Seattle |
| `property_units` | 12 | With rent, beds, baths and occupancy state |
| `tenant_assignments` | 4 | One active unit per tenant |
| `maintenance_requests` | 15 | Covers submitted, under_review, approved, assigned, in_progress, completed and rejected |
| `request_attachments` | 2 | Demo evidence files under `uploads/maintenance` |
| `technician_assignments` | 10 | Mixed assigned, accepted, in_progress and completed |
| `maintenance_updates` | 41 | Timeline history for demo requests |
| `messages` | 9 | Request-linked threads between tenants, landlords and technicians |
| `notifications` | 15 | Read and unread |
| `maintenance_expenses` | 8 | Linked to properties and some requests |
| `activity_logs` | 11 | Seeded history; grows as users sign in and act |
| `contact_messages` | 1 | Demo contact enquiry |

Counts are from the delivered seed state; rows for `activity_logs`, `notifications` and `messages` grow as the application is used.

## 8. Importing and Resetting

```bash
# From the project root (XAMPP CLI or any MySQL client)
mysql -u root -p < database/fixflow.sql
```

The SQL file starts with `CREATE DATABASE IF NOT EXISTS fixflow_db` and `USE fixflow_db`, drops existing tables in dependency-safe order, recreates them and inserts the seed rows. Re-importing resets all database content.

Uploaded files are not removed by re-import. To clear them, delete files under `uploads/maintenance`, `uploads/properties` and `uploads/profiles` while keeping the `.htaccess` files.

## 9. Analytics Queries

All charts and dashboard cards read from MySQL at request time using aggregate queries:

- Request volume by month: `COUNT(*)` grouped by `DATE_FORMAT(created_at, '%Y-%m')` over the last six months.
- Spending by month: `SUM(amount)` grouped by `DATE_FORMAT(expense_date, '%Y-%m')`.
- Status mix: `COUNT(*)` grouped by `status`.
- Category mix: join `maintenance_categories`; count requests per category.
- Property comparison: requests total/completed and expenses per property using conditional aggregation.
- Average resolution time: `AVG(TIMESTAMPDIFF(HOUR, created_at, completed_at))` for completed requests.
- Completion rate: completed ÷ non-rejected or total requests as displayed; the UI labels the figure.

No chart data is hardcoded in JavaScript.

## 10. Data Integrity Notes

- A tenant can only create requests for their own actively assigned property/unit; this is enforced in PHP before insert.
- A request can have at most one technician assignment row (`uq_assignment_request`).
- Attachment files are validated by MIME and image dimensions before insert; rows and files are kept consistent by the upload helper.
- `total_units` on `properties` is updated transactionally whenever a unit is added or deleted.
- Category deletion is blocked if `maintenance_requests` references it, even though the FK is `ON DELETE SET NULL`, to avoid silently stripping historical classification.
- Status and priority values are validated against the allowed enums before writes.
