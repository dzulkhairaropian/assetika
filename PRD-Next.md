# Assetika — Product Requirements Document (Next.js + shadcn/ui Open-Source Edition)

> **Status**: Ready for Implementation (v1.0 Open-Source Specification)
> **Target Stack**: Next.js 15+ (App Router) · TypeScript · Tailwind CSS v4 · shadcn/ui · PostgreSQL · Drizzle ORM · Better Auth
> **License**: MIT / Apache-2.0

---

## 1. Product Vision & Goals

**Assetika** is an open-source, self-hostable **Unified Enterprise Asset, Inventory, Facility/Fleet & IT Service Management** platform designed for single organizations and multi-company holdings.

### Core Objectives
1. **Multi-Tenant by Default**: Enforce strict organization isolation (`Holding/Group → Company → Department/Location`) across every query, mutation, export, dashboard, and background worker.
2. **Zero Hardcoded Artifacts**: All branding, signatory names/titles, currency, locale, date formats, and asset tag patterns must be configurable per organization or instance. Zero hardcoded sample/dummy metrics in production views.
3. **Strict Domain Integrity**: Enforce explicit state machines, row-level locking/transactions, and immutable audit ledgers for asset lifecycles, stock movements, license seats, and SLA metrics.
4. **Clean Decoupling**: Separate **ITAM Event History** (`asset_events`) from **ITSM Helpdesk Tickets** (`tickets`) so routine inventory checkouts/checkins do not distort service-desk KPIs or SLA compliance.
5. **1-Command Open-Source DX**: Boot locally in minutes via `docker compose up -d` (Next.js + PostgreSQL + MinIO S3 + Mailpit).

---

## 2. Target Tech Stack & Packages

### 2.1 Core Stack
| Layer | Package / Tool | Purpose |
| :--- | :--- | :--- |
| **Framework** | `next` (App Router, RSC, Server Actions), `react`, `typescript` | Full-stack application shell, SSR tables/dashboards, API route handlers |
| **UI & Styling** | `shadcn/ui`, `tailwindcss` v4, `lucide-react` | Accessible Radix/Base UI primitives, CSS-variable theming, dark/light mode |
| **Tables & URL State** | `@tanstack/react-table`, `nuqs` | Standardized DataTables, sorting, pagination, bulk selection, URL-synced filters/tabs |
| **Forms & Validation** | `react-hook-form`, `zod`, `@hookform/resolvers` | Single-source-of-truth validation shared between client forms and server actions |
| **Charts & Command** | `recharts` (`shadcn/ui Charts`), `cmdk` | Responsive charts + global `Cmd+K` command palette |
| **ORM & Database** | `drizzle-orm`, `drizzle-kit`, `pg` (PostgreSQL 16+) | Type-safe SQL, partial unique indexes, transactions, atomic sequence counters |
| **Auth, Org & RBAC** | `better-auth` (`organization`, `admin`, `accessControl`), `@casl/ability`, `@casl/react` | Session auth, OIDC/SSO, multi-company scoping, dynamic role permissions + conditional row rules |
| **PDF & QR** | `@react-pdf/renderer`, `qrcode.react`, `qrcode` | Handover BAST, Return BAST, Equipment Loan Form, GA BAST, and printable QR labels |
| **Import / Export** | `exceljs`, `papaparse` | Formatted `.xlsx` reports, Stock Opname templates, streaming CSV parsing & preview |
| **Jobs & Scheduler** | `pg-boss` | Postgres-backed cron/queue (SLA breach checks, renewal/STNK reminders, LDAP sync, DB backups) |
| **Email** | `nodemailer`, `@react-email/components` | SMTP-agnostic transactional notifications & React-based email templates |
| **Storage & Backups** | `@aws-sdk/client-s3`, `archiver` | S3/MinIO/R2 presigned file uploads (evidence, attachments, logos) & zipped `pg_dump` backups |
| **Calendar & Dates** | `@fullcalendar/react` (+ daygrid/timegrid/list), `react-day-picker`, `date-fns` | Unified schedule view & shadcn date/range pickers |
| **LDAP / AD (Optional)** | `ldapts` | TypeScript Active Directory user & computer object sync |
| **DX & QA** | `biome`, `vitest`, `@playwright/test`, `husky`, `lint-staged` | Linting, formatting, unit/state-machine tests, E2E flow tests, pre-commit checks |

---

## 3. Organization Hierarchy, Multi-Tenancy & RBAC

### 3.1 Organization Hierarchy
```text
Instance Settings
 └── Group / Holding (optional parent container)
      └── Company (primary tenant boundary; owns code, logo, currency, signatories)
           ├── Departments (cost centers / divisions)
           ├── Locations (offices, warehouses, branches)
           └── Users, Assets, Inventory, Tickets, Projects, Renewals
```

### 3.2 Roles & Scope Boundaries
| Role | Data Scope | Capabilities |
| :--- | :--- | :--- |
| **`super_admin`** | Global (all Groups & Companies) | Full system access: system settings, roles & permissions, backups, LDAP/OIDC config, user & tenant management. |
| **`group_admin`** | All Companies sharing `user.groupId` | Cross-subsidiary oversight, company/dept/user management within group, cross-company transfer approvals, dashboards. |
| **`it_admin`** | Single `user.companyId` | Full ITAM (Assets, Transfers, Maintenance, Replacements, Transactions), Consumables, Components, Licenses, Kits, Stock Audit, ITSM Tickets, SLA, KB, Projects, Renewals, Company Users (`user` role only). |
| **`ga_admin`** | Single `user.companyId` | General Affairs Assets, GA Categories, Vehicle Fleet & Tax/Plate Renewals, GA Assignments/BAST, GA Maintenance, Organization Locations/Depts (read). |
| **`user`** | Personal (`userId` / `companyId`) | `My Assets` (view + download own BAST), `Service Catalog & My Requests`, `My Tickets` (create, view, comment, edit while open), `Knowledge Base` (read). |

### 3.3 Mandatory Security Rules
1. **Universal Scoping (`withOrgScope`)**: Every database query, mutation, export, search, dropdown, and dashboard cache key (`metrics:{scopeKey}`) must require a resolved `ActorContext` (`userId`, `role`, `groupId`, `companyId`).
2. **Immutable Self-Profile Org Fields**: Authenticated users updating `/profile` may only edit `name`, `phone`, `avatar`, and `password`. `role`, `company_id`, `department_id`, `location_id`, `position_id`, and `is_active` are **strictly immutable** from self-service profile endpoints.
3. **Role Hierarchy Guard**: Only `super_admin` may create, edit, or assign `super_admin` or `group_admin` roles. `it_admin` may only manage users within their own `company_id` and may not elevate privileges.
4. **Closed-by-Default Registration**: Public `/signup` is disabled by default (`ALLOW_PUBLIC_SIGNUP=false`). Users are provisioned by admins, OIDC SSO, or LDAP sync.
5. **Opaque Public QR Tokens**: Public asset scan pages use `/scan/[publicToken]` (`UUIDv4`), never sequential integer IDs. Instance settings control whether public scan hides holder PII completely or requires login.

---

## 4. Core PostgreSQL Data Model (Drizzle Schema Guidelines)

### 4.1 Multi-Tenant & Uniqueness Conventions
- **Tenant Column**: Every business entity (`assets`, `ga_assets`, `consumables`, `component_units`, `component_stocks`, `licenses`, `kits`, `tickets`, `service_requests`, `stock_counts`, `projects`, `renewals`, `asset_transfers`, `calendar_events`) includes a non-null `company_id` foreign key.
- **Partial Unique Indexes**: All soft-deletable unique identifiers use PostgreSQL partial unique indexes so deleted records never block new tags/codes:
  - `assets (asset_tag) WHERE deleted_at IS NULL`
  - `assets (serial_number) WHERE deleted_at IS NULL AND serial_number IS NOT NULL`
  - `companies (code) WHERE deleted_at IS NULL`
- **Atomic Tag Sequences**: Table `tag_sequences (company_id, category_id, year, last_seq)` incremented atomically via `INSERT ... ON CONFLICT DO UPDATE SET last_seq = tag_sequences.last_seq + 1 RETURNING last_seq`. Never use `COUNT(*) + 1`.
- **Standardized Timestamps & Audit**: `created_at`, `updated_at`, `deleted_at` (where soft-delete applies), plus immutable `activity_logs (company_id, actor_id, entity_type, entity_id, action, diff_json, created_at)`.

### 4.2 Domain Tables Summary
1. **Organization & Auth**: `groups`, `companies`, `departments`, `locations`, `positions`, `users`, `roles`, `permissions`, `role_permissions`, `organization_settings` (currency, date format, BAST signatory name/title, tag templates, public QR policy).
2. **Catalog & Lookups**: `master_categories`, `categories` (with `code`, `useful_life_years`, `device_type`), `brands`, `products`, `operating_systems`, `vendors`, `depreciations`, `maintenance_types`, `statuses` (typed by domain: `it_asset`, `ga_asset`, `component`, `project`, `project_task`).
3. **ITAM Core**:
   - `assets` (`id`, `company_id`, `department_id`, `location_id`, `product_id`, `status_id`, `vendor_id`, `operating_system_id`, `depreciation_id`, `parent_asset_id`, `public_token` UUID, `asset_tag`, `serial_number`, `device_name`, `specification` JSONB, `accessories`, `is_components_stripped`, `purchase_date`, `release_date`, `warranty_expiry_date`, `purchase_cost`, `sale_price`, `buyer_name`, `sale_date`, `retired_at`, `retirement_reason`, `assigned_to_user_id`, `current_checkout_id`, `notes`).
   - `asset_checkouts` (checkout & checkin timestamps, actor IDs, `supervisor_user_id`, `department_id`, `location_id`, `expected_return_date`, `condition_report`, `checkin_status_id`, `checkout_evidence_key`, `checkin_evidence_key`, `bast_sequence_number`).
   - `asset_maintenances` (`asset_id`, `vendor_id`, `maintenance_type_id`, `service_provider_name`, `cost`, `start_date`, `completion_date`, `description`, `notes`, `evidence_key`, `outcome_status_id`).
   - `asset_transfers` (`company_id`, `asset_id`, `from_company_id`, `from_department_id`, `from_location_id`, `to_company_id`, `to_department_id`, `to_location_id`, `status`, `requested_by_id`, `released_by_id`, `accepted_by_id`, `reason`, `notes`).
   - `asset_events` (immutable ITAM audit timeline: `created`, `updated`, `checked_out`, `checked_in`, `transferred`, `maintenance_started`, `maintenance_completed`, `broken`, `replaced`, `retired`, `sold`).
4. **Inventory Sub-Modules**:
   - `consumables` (`company_id`, `product_id`, `quantity`, `reserved_quantity`, `low_threshold`, `unit_cost`) + `consumable_transactions` (immutable ledger: `restock`, `checkout`, `adjustment`, `reversal`, `opname` with `qty_before`, `qty_after`, `unit_cost`, `total_cost`).
   - `component_units` (serialized individual parts: `company_id`, `product_id`, `component_tag`, `serial`, `status_id`, `assigned_asset_id`, `purchase_cost`, `warranty_months`) **and** `component_stocks` (pooled/bulk non-serialized parts: `qty`, `min_qty`, `component_stock_allocations`).
   - `licenses` (`company_id`, `name`, `product_key`, `seats`, `manufacturer`, `purchase_date`, `expiration_date`, `purchase_cost`) + `license_seats` (`license_id`, `assigned_to_type`, `assigned_to_id`, `checked_out_at`, `checked_out_by_id`, `checked_in_at`, `checked_in_by_id`, `notes`).
   - `kits` (`company_id`, `name`, `description`) + `kit_items` (`kit_id`, `item_type`, `item_id`, `qty`).
   - `stock_counts` (`company_id`, `name`, `location_id`, `status`, `start_date`, `end_date`, `created_by_id`) + `stock_count_items` (`stock_count_id`, `asset_id`, `expected_status`, `found_status`, `verified_by_id`, `verified_at`, `resolution_action`, `notes`).
5. **Unified Service Requests**:
   - `service_requests` (`company_id`, `request_number`, `requester_id`, `department_id`, `location_id`, `status`, `processed_by_id`, `processed_at`, `notes`, `admin_notes`) + `service_request_items` (`request_id`, `item_type` [`hardware_category` | `consumable` | `license`], `item_id`, `qty_requested`, `qty_fulfilled`, `status`).
6. **ITSM, SLA & Knowledge Base**:
   - `ticket_types`, `ticket_categories`, `ticket_subcategories`, `priorities`, `ticket_statuses` (`is_closed`, `is_paused`), `sla_statuses` (`IN_PROGRESS`, `PAUSED`, `FULFILLED`, `BREACHED`), `sla_policies` (`company_id`, `priority_id`, `response_target_minutes`, `resolution_target_hours`), `labels`, `sources`.
   - `tickets` (`company_id`, `request_id`, `subject`, `problem_description`, `ticket_type_id`, `ticket_category_id`, `ticket_subcategory_id`, `priority_id`, `status_id`, `sla_status_id`, `source_id`, `label_id`, `requester_user_id`, `assigned_to_id`, `created_by_id`, `asset_id`, `sla_due_at`, `sla_paused_at`, `sla_paused_minutes`, `first_responded_at`, `response_time_minutes`, `completed_at`, `resolution_time_hours`, `resolution_notes`, `internal_notes`, `estimated_hours`, `actual_hours`).
   - `ticket_comments`, `ticket_histories`, `attachments` (polymorphic S3 object keys).
   - `kb_categories`, `kb_articles` (`company_id`, `category_id`, `author_id`, `title`, `slug`, `content`, `is_published`, `views_count`), `kb_tags`.
7. **GA Assets & Fleet**:
   - `ga_asset_categories`, `ga_asset_subcategories`, `ga_assets` (`company_id`, `department_id`, `location_id`, `asset_code`, `name`, `category_id`, `subcategory_id`, `qty`, `status_id`, `purchase_date`, `purchase_price`, `additional_cost`, `total_asset_value`, `warranty_expiry_date`, `current_holder_id`, `image_key`, `retired_at`, `retirement_reason`).
   - `ga_asset_vehicles` (`ga_asset_id`, `license_plate`, `chassis_number`, `engine_number`, `bpkb_number`, `stnk_number`, `tax_due_date`, `plate_expiry_date`, `last_service_date`, `last_odometer`, `insurance_policy_number`, `insurance_expiry_date`).
   - `ga_asset_assignments`, `ga_maintenance_logs`.
8. **Projects, Renewals & Calendar**:
   - `projects` (`company_id`, `code`, `name`, `description`, `owner_id`, `status_id`, `priority`, `start_date`, `due_date`, `budget`, `ticket_id`) + `project_tasks` (`project_id`, `title`, `description`, `assigned_to_id`, `status_id`, `priority`, `due_date`, `ticket_id`, `asset_id`).
   - `renewals` (`company_id`, `name`, `type`, `vendor_id`, `responsible_user_id`, `issued_date`, `expiration_date`, `reminder_days_before`, `cost`, `auto_renew`, `status`, `notes`).
   - `calendar_events` (`company_id`, `user_id`, `title`, `start_at`, `end_at`, `all_day`, `category_color`).

---

## 5. Strict State Machines & Domain Invariants

### 5.1 IT Asset Lifecycle State Machine
- **Allowed Transitions**:
  - `Draft` → `Ready to Deploy` (once required fields `product_id`, `department_id`, `serial_number`, `release_date` are present)
  - `Ready to Deploy` → `Deployed` / `Borrowed` (via `checkout` only, with `SELECT ... FOR UPDATE` row lock)
  - `Deployed` / `Borrowed` → `Ready to Deploy` | `Broken` | `In Repair` (via `checkin`, verifying `isCurrentlyCheckedOut()` inside row lock)
  - `Ready to Deploy` | `Deployed` → `In Repair` (via `startMaintenance`; if `Deployed`, atomically closes active checkout first)
  - `In Repair` → `Ready to Deploy` | `Broken` | `Retired` (via `completeMaintenance`)
  - `Ready to Deploy` | `Deployed` | `In Repair` → `Broken` (via `markBroken`, creating 1 open Incident Ticket)
  - `Ready to Deploy` | `Broken` | `In Repair` → `Retired` | `For Sale` → `Sold` (via `retire` / `sell`, closing any active checkout & open maintenances)
- **Cross-Company Guard**: `checkout` validates that `department.company_id === asset.company_id`. Cross-company moves **must** go through `AssetTransfer`.
- **No Fake Tickets**: `checkout`, `checkin`, `component attach/detach`, and `completeMaintenance (success)` record immutable `asset_events` and email notifications—they do **not** generate pre-closed ITSM tickets.

### 5.2 Cross-Company Asset Transfer State Machine
- **States**: `pending` → `approved` (or 2-step `released` → `accepted`) | `rejected` | `cancelled`.
- **Invariants**:
  - `to_company_id` and `to_department_id` are both required, and `to_department.company_id` must equal `to_company_id`.
  - Asset must be `Ready to Deploy` (not checked out, not in repair, not retired) both at request creation and inside the approval transaction.

### 5.3 Unified Service Request State Machine
- **States**: `pending` → `approved` → `partially_fulfilled` | `fulfilled` | `rejected` | `cancelled`.
- **Invariants**:
  - `approve` checks availability (does not mark `approved` if 0 items can be reserved/fulfilled).
  - Stock deduction happens atomically with `ConsumableTransaction (type: checkout)` (or reserves `reserved_quantity` on approval and deducts on handover).
  - Rejecting or cancelling an already-deducted request **must** execute a compensating `ConsumableTransaction (type: reversal)` / `LicenseSeat` check-in inside the same DB transaction.
  - Reopening an `approved`/`fulfilled` request is prohibited unless reversed first.

### 5.4 ITSM Ticket & SLA State Machine
- **First Response**: Set `first_responded_at` and `response_time_minutes` on the first public staff reply, status move to `In Progress`, or `takeTicket` (when `actorId !== requesterUserId`).
- **SLA Pause**: When moving into a status with `is_paused = true` (e.g., `Pending`), store `sla_paused_at = now()`. When moving out of a paused status, add elapsed paused minutes to `sla_paused_minutes` and shift `sla_due_at` forward accordingly.
- **SLA Resolution Check**: On closing (`is_closed = true`), compute `sla_status_id`:
  - `FULFILLED` if `completed_at <= sla_due_at`
  - `BREACHED` if `completed_at > sla_due_at`
  - Never blindly default to `FULFILLED`.
  - If a ticket is closed automatically because its linked asset was `Retired (Broken Beyond Repair)`, mark resolution outcome explicitly (`Closed - Asset Retired`) so SLA metrics stay accurate.

---

## 6. Module Functional Requirements (FR-01 to FR-12)

- **FR-01 Auth, Profile & Users**: Credentials + OIDC/SSO login, inactive-user session invalidation, password reset, admin user CRUD with company scoping and role hierarchy enforcement, immutable org fields on `/profile`.
- **FR-02 Master Data**: CRUD + bulk delete + search/pagination for Groups, Companies, Departments, Positions, Locations, Master Categories, Categories (`useful_life_years`, `device_type`), Brands, Products, Operating Systems, Vendors, Depreciations, Maintenance Types, Asset Statuses, and Ticket Lookups.
- **FR-03 IT Assets & Replacement Planner**: Inventory DataTable (summary KPI tabs, multi-faceted filters, sorting, bulk edit/delete/checkout), Draft & Clone creation, Asset Detail timeline (`asset_events`, checkouts, maintenances, installed components, linked tickets), Hardware Replacement Planner (risk scoring + atomic Permanent/Loaner swap), and QR label printing (`copies` + batch PDF/print).
- **FR-04 BAST & Loan Form PDF**: Generate Handover BAST, Return BAST, and Equipment Loan Form PDFs via `@react-pdf/renderer`, using per-company sequential numbering (`bast_sequences`), configurable signatory metadata from `organization_settings`, and consistent download filenames.
- **FR-05 Consumables & Stock Opname**: Consumable inventory (`In Stock` / `Low Stock` / `Out of Stock` computed automatically), atomic Restock / Checkout / Bulk Checkout with evidence upload, low-stock admin notifications, immutable Transaction Ledger + XLSX export, and Stock Opname template export/reconciliation import.
- **FR-06 Components, Licenses & Kits**:
  - Serialized `component_units` + pooled `component_stocks` with atomic attach/detach to Assets.
  - Licenses with `seats >= activeSeatsCount` validation, seat assignment to User or Asset, and non-destructive check-in preserving seat history.
  - Kits bundling Assets, Licenses, Components, and Consumables with single atomic multi-resource checkout.
- **FR-07 Stock Count / Physical Audit**: Location-scoped audit sessions, barcode/QR scan verification (`found`, `missing`, `wrong_location`), lock session on `completed`, and optional follow-up action (update location or open missing-asset ticket).
- **FR-08 Unified Service Requests**: Employee catalog (browse requestable Hardware Categories, Consumables, Licenses), request cart/submission, personal `My Requests` view, and admin fulfillment queue.
- **FR-09 Ticketing, SLA & Knowledge Base**: Staff & self-service ticket portal, `Take Ticket`, quick status transitions, public/internal comments with attachments, SLA policy matrix per Priority, and full-CRUD Knowledge Base (`index`, `show`, `create`, `edit`, `delete`, `suggestions` during ticket creation).
- **FR-10 GA Assets & Vehicle Fleet**: Company-scoped GA inventory, vehicle details (`plate`, `STNK`, `tax_due_date`, `plate_expiry_date`, `insurance_expiry_date`), 1-year tax / 5-year plate renewal workflow with maintenance cost log, GA Checkout/Checkin + GA BAST PDF, and expiry alerts.
- **FR-11 Projects, Renewals & Calendar**: Projects with auto-generated codes (`PRJ-YYYYMM-XXXX`), Kanban/list tasks with weighted progress (`todo=0%`, `in_progress=50%`, `review=80%`, `done=100%`), task-to-ticket sync, Renewals expiry tracker, and FullCalendar aggregating Renewals, Ticket SLA due dates, Task due dates, and tenant-scoped custom events.
- **FR-12 Dashboards, Bulk Import, Backups & Workers**:
  - 4 SQL-aggregated Dashboards (**IT Assets**, **Service Desk**, **Finance/Book Value**, **GA Fleet**) with tenant-scoped caching and clean empty states (zero hardcoded numbers).
  - Bulk CSV Import with preview, Zod row validation, error report download, and downloadable templates.
  - PostgreSQL + MinIO backup trigger/download/schedule (`super_admin` only) and `pg-boss` cron workers for SLA breach alerts, license/warranty/STNK/renewal expiry notifications, and optional `ldapts` AD sync.

---

## 7. UI/UX & shadcn/ui Design Standards

- **Visual Tokens**: Enterprise palette anchored on `#465fff` primary brand accent, neutral slate surfaces, semantic status colors (`emerald` Ready, `blue` Deployed, `amber` Service, `red` Broken/Breached, `slate` Retired), `Outfit` / `Inter` typography, WCAG AA contrast, and seamless Dark/Light mode.
- **Standardized CRUD Pattern**:
  1. **Page Header**: Title, description, primary CTA (`New ...`), secondary actions (`Import`, `Export`).
  2. **KPI Summary Tabs**: `<Tabs>` with single-query SQL `FILTER (WHERE ...)` counts.
  3. **Filter & Bulk Bar**: URL-synced search & multi-select filters (`nuqs`) + slide-over `<Sheet>` for advanced filters + sticky `<BulkActionBar>` when rows are checked.
  4. **DataTable**: `@tanstack/react-table` with server-side pagination/sorting, column visibility toggle, and row actions `<DropdownMenu>`.
  5. **Global Navigation**: Collapsible role-aware sidebar (100% synchronized with route permissions—no links leading to `403`), header notification `<Popover>`, and `Cmd+K` `<CommandDialog>` search.

---

## 8. Non-Functional Requirements & Environment Setup

### 8.1 Environment Variables (`.env.example`)
```env
APP_NAME="Assetika"
APP_URL="http://localhost:3000"
ALLOW_PUBLIC_SIGNUP="false"
PUBLIC_SCAN_SHOW_HOLDER="false"

DATABASE_URL="postgresql://assetika:secret@localhost:5432/assetika"
BETTER_AUTH_SECRET="replace-with-32-char-random-secret"
BETTER_AUTH_URL="http://localhost:3000"

S3_ENDPOINT="http://localhost:9000"
S3_REGION="us-east-1"
S3_BUCKET="assetika-uploads"
S3_ACCESS_KEY_ID="minioadmin"
S3_SECRET_ACCESS_KEY="minioadmin"

SMTP_HOST="localhost"
SMTP_PORT="1025"
SMTP_USER=""
SMTP_PASS=""
SMTP_FROM="noreply@assetika.local"

LDAP_ENABLED="false"
LDAP_URL="ldaps://dc.example.com:636"
LDAP_BIND_DN=""
LDAP_BIND_PASSWORD=""
LDAP_BASE_DN=""
```

### 8.2 Phased Delivery Roadmap & Definition of Done
1. **Phase 0 — Repo Bootstrap & Schema**: Next.js + shadcn/ui + Drizzle PostgreSQL schema + `tag_sequences` + `withOrgScope` + `docker-compose.yml` + clean OSS demo seed + `LICENSE` / `CONTRIBUTING.md`.
2. **Phase 1 — Auth, Org & Master Data**: `better-auth` + CASL RBAC, locked `/profile`, Users/Roles, Organization & Catalog Master CRUDs.
3. **Phase 2 — ITAM Core & PDFs**: IT Assets, atomic Checkout/Checkin/Maintenance/Broken/Replace/Retire, 2-step Transfer, `@react-pdf/renderer` BAST & Loan Forms, UUID QR Scan.
4. **Phase 3 — Inventory & Unified Requests**: Consumables + Opname, Component Units & Stocks, Non-destructive License Seats, Full Kit Checkout, Stock Audit, Unified Service Requests.
5. **Phase 4 — ITSM, SLA & KB**: Tickets, Pause-aware SLA Engine (`FULFILLED`/`BREACHED`), Comments/Attachments, Full-CRUD Knowledge Base + Ticket Deflection.
6. **Phase 5 — GA Fleet, Projects, Dashboards & Workers**: GA Assets & STNK tracker, Projects & Tasks, Calendar, Renewals, 4 SQL Dashboards, Bulk CSV Import, S3 Backups, `pg-boss` workers, and Vitest + Playwright E2E test suite passing in CI.
