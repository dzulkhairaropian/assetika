# Assetika OSS — Product Requirements Document (PRD), System Audit & Next.js + shadcn/ui Blueprint

> **Document Purpose**: Dokumen ini berfungsi ganda sebagai **Audit Teknis** atas codebase Assetika saat ini (Laravel 13 + Blade/Alpine + Tailwind CSS v4) sekaligus **Product Requirements Document (PRD)** dan **Blueprint Arsitektur** untuk membangun ulang Assetika menjadi proyek **Open-Source** berbasis **Next.js (App Router) + shadcn/ui + PostgreSQL**.

| Metadata | Detail |
| :--- | :--- |
| **Product Name** | Assetika (Open-Source Unified ITAM, GA Fleet & ITSM Platform) |
| **Target Stack** | Next.js 15+ (App Router), TypeScript, Tailwind CSS v4, shadcn/ui, PostgreSQL, Drizzle ORM |
| **Target License** | MIT / Apache-2.0 |
| **Deployment Model** | Self-hosted Docker Compose (Next.js + PostgreSQL + MinIO S3 + Mailpit/SMTP) & Cloud-ready |
| **Primary Language** | English (`en`) UI & domain copy, dengan dukungan i18n & mata uang/signatory terkonfigurasi |

---

## 1. Executive Summary & Open-Source Readiness

Assetika has an impressive **functional breadth** for an internal Enterprise Asset & Service Management suite—combining **ITAM**, **GA Fleet/Facilities**, **Consumables/Components/Licenses/Kits**, **ITSM Helpdesk + SLA**, **Knowledge Base**, **Stock Opname**, **IT Projects**, **Renewals**, and **BAST PDF generation**.

However, auditing the implementation reveals that **it is not yet safe or clean to open-source as-is**, and blindly porting its current flows to Next.js would carry over serious architectural flaws:

| Dimension | Current State | Key Blocker for Open-Source / Next.js Port |
| :--- | :--- | :--- |
| **Multi-Tenancy & Security** | Critical Gaps | Only `Asset` and `Department` use `HasDataScope`; `ProfileController` allows self-editing `company_id`; `DashboardController` shares one global cache key across tenants; `/asset/{id}` leaks sequential IDs. |
| **State Machines & Data Integrity** | High Risk | `AssetService::processCheckin()` has no lock/checked-out guard; `ConsumableRequestController` allows rejecting/reopening approved requests without restoring stock; `LicenseService::checkinSeat()` hard-deletes audit history. |
| **ITAM vs ITSM Coupling** | Architectural Flaw | Every routine asset checkout, checkin, and component install creates a pre-resolved Helpdesk Ticket with `FULFILLED` SLA—polluting ITSM KPIs and SLA compliance. |
| **Dead / Half-Wired Modules** | Medium Risk | `KbController` is missing CRUD methods; `ConsumableRequestController` is missing `create`/`store`; `AssetRequest` and `ConsumableRequest` duplicate each other; `eulas`, `custom_fields`, `asset_reservations` exist only in migrations. |
| **Hardcoded Org Artifacts** | OSS Blocker | Hardcoded real person name (`Afrizal Rajab`) in `BastService`, Indonesian dummy arrays mixed into real charts in `GaDashboardController`, hardcoded `Rp` currency formatting, and mixed EN/ID copy. |

---

## 2. Product Requirements Document (PRD) — Next.js Open-Source Edition

### 2.1 Product Vision & Goals
Membangun platform **Enterprise Asset, Inventory, Facility/Fleet & IT Service Management** open-source yang:
1. **Multi-tenant sejak awal** (`Holding/Group → Company → Department/Location`) tanpa kebocoran data lintas entitas.
2. **Zero hardcoded organization artifacts** (tanpa nama pejabat statis, tanpa mata uang hardcoded, tanpa dummy data di dashboard).
3. **Self-hostable dalam 1 perintah** (`docker compose up -d`) dengan UX modern berbasis `shadcn/ui`.

### 2.2 Target Personas & RBAC Matrix
| Role | Scope Akses | Tanggung Jawab Utama |
| :--- | :--- | :--- |
| **`super_admin`** | Global (semua Group & Company) | Pengaturan sistem, Role & Permission, Backups, LDAP/OIDC, manajemen semua tenant. |
| **`group_admin`** | Seluruh Company di bawah `group_id`-nya | Monitoring lintas anak usaha, approval transfer lintas company, manajemen admin company. |
| **`it_admin`** | Terbatas pada `company_id` miliknya | ITAM (Assets, Checkout/Checkin/BAST, Maintenance, Retire, Replace), Consumables, Components, Licenses, Kits, Stock Audit, Tickets, KB, Projects. |
| **`ga_admin`** | Terbatas pada `company_id` miliknya | General Affairs Assets, BAST GA, Vehicle Fleet & pajak/STNK/plat, GA Maintenance. |
| **`user` (Employee)** | Personal & self-service | `My Assets` (+ download BAST miliknya), ajukan `Service Request`, buat & pantau `Tickets` miliknya, baca `Knowledge Base`. |

### 2.3 Functional Requirements (FR) & Acceptance Criteria

| ID | Modul | Requirement & Acceptance Criteria (Target v1.0 OSS) |
| :--- | :--- | :--- |
| **FR-01** | **Auth, Org & RBAC** | Sign-in via Credentials + OIDC/SSO (opsional LDAP sync); public `/signup` nonaktif default (`ALLOW_PUBLIC_SIGNUP=false`); `/profile` dilarang mengubah `role`, `company_id`, `department_id`, `is_active`; hanya `super_admin` yang boleh assign `super_admin`/`group_admin`. |
| **FR-02** | **IT Asset Lifecycle** | CRUD Asset (Draft, Active, Clone), atomic tag generator via `tag_sequences`, Checkout/Checkin dengan row-lock & guard state machine, Bulk Checkout/Edit, Maintenance Start/Complete, Mark Broken, Atomic Swap/Replacement (Permanent/Loaner), Retire/Sale. Semua event tercatat di immutable `asset_events` (bukan tiket). |
| **FR-03** | **BAST & Loan PDF** | Generate PDF Handover BAST, Return BAST, dan Equipment Loan Form dengan penomoran sekuensial per company/tahun yang konsisten, nama & jabatan signatory diambil dari `OrganizationSettings` (bukan hardcoded). |
| **FR-04** | **Cross-Company Transfer** | Transfer antar departemen/company wajib memilih `to_company_id` & `to_department_id` valid; wajib `DB transaction`, validasi status aset masih eligible saat approval, dan opsional 2-step approval (Release → Accept). |
| **FR-05** | **Inventory Sub-Modules** | **Consumables**: ledger stok atomik (`restock`, `checkout`, `reversal`) + export/import Stock Opname CSV/XLSX. **Components**: pisahkan unit terserial vs stok pooled. **Licenses**: seat history non-destruktif (`checked_in_at`, tanpa hard delete) + guard `seats >= used_seats`. **Kits**: checkout transaksional untuk semua tipe item (Assets, Licenses, Components, Consumables). **Stock Audit**: verifikasi lokasi & buat incident/discrepancy action saat status `missing`. |
| **FR-06** | **Unified Service Requests** | Gabungkan `AssetRequest` & `ConsumableRequest` menjadi satu modul `ServiceRequest` (Catalog Hardware, Consumable, License) dengan state machine `pending → approved → fulfilled / rejected / cancelled`, kepemilikan strict per user, dan restock otomatis jika request yang sudah potong stok dibatalkan. |
| **FR-07** | **ITSM, SLA & KB** | Ticketing dengan `first_responded_at`, kalkulasi `FULFILLED` vs `BREACHED` akurat (`completed_at <= sla_due_at`), dukungan pause timer (`is_paused`), dan integrasi penuh Knowledge Base (full CRUD + suggestions saat user membuat tiket). |
| **FR-08** | **GA Assets & Fleet** | Terhubung ke `company_id`/`department_id`/`location_id`, tracking kendaraan (`license_plate`, `tax_due_date`, `plate_expiry_date`, `insurance_expiry_date`), GA BAST PDF, dan reminder otomatis sebelum jatuh tempo. |
| **FR-09** | **Projects, Renewals & Calendar** | Project & Kanban Task (sync progress & linked ticket), Renewal expiry tracker, dan Calendar terpadu (Renewal, Ticket SLA, Task Due, Custom Events scoped per tenant). |
| **FR-10** | **Dashboards, Import & Backups** | 4 Dashboard berbasis SQL aggregation (IT, Ticket, Finance, GA) dengan cache terisolasi per tenant dan **zero dummy data**; Bulk CSV Import tervalidasi Zod; Backup DB PostgreSQL otomatis ke S3/MinIO; Public QR Scan memakai `public_token` UUID (bukan ID sekuensial). |

### 2.4 Non-Functional Requirements (NFR)
- **NFR-01 Tenant Isolation**: 100% query & mutation wajib melewati `withOrgScope(actor)` di layer data/service.
- **NFR-02 Portability**: Semua query tanggal/agregasi menggunakan SQL standar PostgreSQL (tidak ada `YEAR()`/`TIMESTAMPDIFF()` MySQL-only).
- **NFR-03 Concurrency Safety**: Mutasi stok, seat lisensi, checkout aset, dan generator nomor tag wajib memakai database transaction + lock/atomic upsert.
- **NFR-04 Auditability**: Perubahan status aset, transaksi stok, assignment lisensi, dan aktivitas admin tercatat lengkap dengan `actor_id` dan timestamp.
- **NFR-05 OSS Developer Experience**: Tersedia `.env.example`, `docker-compose.yml`, seed data generik (tanpa PII nyata), unit test (`vitest`) + E2E (`playwright`), dan pre-commit check (`husky` + `biome`).

---

## 3. Inventory of Existing Flows (Core → Minor)

### A. Authentication, RBAC & Multi-Tenancy
- **Auth (`LoginController`, `RegisterController`, `PasswordResetController`, `EnsureUserIsActive`)**:
  - Public routes: `/signin`, `/signup`, `/forgot-password`, `/reset-password/{token}`.
  - `RegisterController::register()` openly creates active users assigned the `user` role.
  - `EnsureUserIsActive` logs out deactivated users mid-session.
- **RBAC (`routes/web.php`, `RoleController`, `UserController`, `MenuHelper`)**:
  - 5 seeded/referenced roles: `super_admin`, `group_admin`, `it_admin`, `ga_admin`, `user`.
  - `User::hasPermissionTo()` bypasses checks for `super_admin`.
- **Multi-Organization Scoping (`DataScope`, `HasDataScope`)**:
  - Hierarchy: `Group (Holding)` → `Company` → `Department` → `User` / `Asset`.
  - `DataScope` allows `super_admin` globally, `group_admin` across companies in their `group_id`, and other roles to their `user->company_id`.

### B. Core IT Asset Management (ITAM)
- **Asset Creation & Tagging (`AssetController`, `AssetService`, `Asset::booted`)**:
  - Supports **Normal** (`product_id`, `status_id`, `department_id`, `serial_number`, `release_date` required), **Draft** (`is_draft=1`, almost all fields nullable, forces `Draft` status), and **Clone** (`/assets/{asset}/clone`).
  - Auto-generates `asset_tag` (`[COMPANY]/[CATEGORY]/[YYMMDD]/[SEQ]`) and `device_name` (`[COMPANY][CATEGORY][DEPT]-[SEQ]`) on `creating` and `updating`.
- **Checkout & Checkin (`AssetManagementController`, `AssetService`, `BastService`)**:
  - **Checkout**: Row-locks asset (`lockForUpdate()`), blocks statuses (`broken`, `service`, `in repair`, `maintenance`, `retired`, `disposed`, `sold`), creates `AssetCheckout`, updates asset (`current_checkout_id`, `assigned_to_user_id`, `department_id`, `location_id`, status → `Deployed`), creates a resolved `Ticket`, and sends `AssetCheckoutMail`.
  - **Bulk Checkout**: `AssetController::bulkCheckout()` loops `Ready to Deploy` assets and calls `processCheckout()`.
  - **Checkin**: Updates `AssetCheckout`, resets asset assignment fields, applies operator-selected `status_id`, creates a resolved `Ticket`, and sends `AssetCheckinMail`.
  - **BAST & Loan Form PDFs**: `BastService` renders `pdf.bast` (handover), `pdf.bast_checkin` (return), and `pdf.loan_form` (individual or multi-asset pre-checkout form) via DomPDF. Admins can also edit BAST signatories via `editBAST`/`updateBAST`.
- **Maintenance, Broken, Replace & Retire**:
  - **Start Maintenance**: Creates `AssetMaintenance`, auto-closes active `AssetCheckout` if asset was deployed, sets status to `Service`/`In Repair`, transitions open `Asset Broken:` tickets to `In Progress`, creates `Send to Service:` ticket, emails holder.
  - **Complete Maintenance**: Updates `completion_date`/`cost`/`notes`, sets target status (`Ready to Deploy`, `Broken`, `Retired`, etc.). If `Retired`, sets `retired_at` and closes all open tickets; if `Broken`, ensures an open `Asset Broken:` ticket exists; otherwise closes open service/broken tickets and creates a resolved `Service Completed` ticket.
  - **Mark Broken**: Creates `Asset Broken:` ticket, sets status `Broken`, optionally appends to `asset.notes` and/or checks in from current holder.
  - **Hardware Replacement (`replaceAsset`)**: Atomically checks in `currentAsset` and checks out `replacementAsset` (supports `permanent` or `loaner` with `expected_return_date`) to the same user.
  - **Hardware Replacement Planner (`AssetController::replacements`)**: Scores eligible assets (`age_years` vs `category.useful_life_years`, `Broken`/`Service` status, `maintenances_count`, repair cost ratio, `tickets_count`) into `Critical`/`High`/`Medium`/`Low` tiers.
  - **Retire**: Closes active checkout, clears holder, sets `Retired` status + `retired_at`, closes open tickets.
- **Asset Transfers (`AssetTransferController`)**:
  - Submit pending transfer (`from_company/dept/location` → `to_company/dept/location`), then `approve` (mutates `asset.department_id` & `location_id`) or `reject`.
- **Public QR Scan & Labels (`AssetController::publicScan`, `AssetLabelController`)**:
  - Public routes `/scan/asset/{asset}` and `/asset/{asset}` render asset details + masked holder info; printable QR labels support batch copies.
- **My Assets (`AssetController::myAssets`)**:
  - Employee self-service view of currently held assets + BAST download count.

### C. Inventory Sub-Modules (Consumables, Components, Licenses, Kits, Stock Audit)
- **Consumables (`ConsumableController`, `ConsumableService`, `ConsumableTransactionController`)**:
  - Tracks `quantity` and `low_threshold` per `Product` (`IT Consumable`). `Consumable::saving` auto-syncs `status_id` (`In Stock`, `Low Stock`, `Out of Stock`).
  - `processRestock()`, `processCheckout()`, `processBulkCheckout()` use `lockForUpdate()`, record `ConsumableTransaction` (`quantity_before`, `quantity_after`, `unit_cost`, `total_cost`), and trigger low-stock `SystemNotification`s.
  - Exports Stock Opname templates (`.xlsx` / `.csv`) and transaction logs.
- **Components (`ComponentController`, `ComponentService`)**:
  - `createBatch()` creates `qty` individual `Component` rows (`qty=1` each) with auto-generated `component_tag`.
  - `checkout()` / `checkin()` attaches/detaches a component to an `Asset` (`assigned_asset_id`) and triggers `AssetTicketService`.
- **Software Licenses (`LicenseController`, `LicenseService`)**:
  - Tracks `seats`, `product_key`, `expiration_date`; assigns polymorphic `LicenseSeat` to `User` or `Asset`; checkin deletes the `LicenseSeat` row.
- **Asset Kits (`KitController`, `KitService`)**:
  - Bundles `assets`, `licenses`, `components`, and `consumables` for onboarding/provisioning; `checkout()` assigns kit items to a user.
- **Stock Count / Audit (`StockCountController`)**:
  - Creates audit sessions (optionally by `location_id`), adds assets (`expected_status`: `available` vs `checked_out`), verifies each item (`found_status`, `notes`), and auto-completes session when all items are verified.

### D. Self-Service Requests (Two Separate Systems)
1. **Unified Catalog Request (`AssetRequestController`)**: `/requestable-assets` & `/asset-requests` — users request a Hardware `Category`, `Consumable`, or `License` (`qty`, `notes`); admins approve/reject.
2. **Consumable Request (`ConsumableRequestController`)**: `/consumable-requests` — multi-item `ConsumableRequest` (`request_number`, `ConsumableRequestStatus`: `pending` → `approved` → `completed` / `rejected`), with stock deduction on `approve`.

### E. Service Desk (ITSM), SLA & Knowledge Base
- **Ticketing (`TicketController`, `TicketService`, `AssetTicketService`)**:
  - Staff create tickets for any requester or backdate `created_at`; non-staff create tickets forced to `requester_user_id = auth()->id()`, status `New`, source `Portal`, type `Incident`.
  - Supports `takeTicket` (claim + move `New` → `In Progress`), `updateStatus` (quick transition), full `update`, public/internal `comment` with attachments, `TicketHistory`, `first_responded_at` / `response_time_minutes`, `resolution_time_hours`, `export`, and `bulkDestroy`.
- **SLA Policies (`SlaPolicyController`, `Ticket::isSlaOverdue`)**:
  - Maps `Priority` → `response_target_minutes` + `resolution_target_hours` (fallback 72h). Computes `sla_due_at` on create/update.
- **Knowledge Base (`KbController`)**:
  - Lists published articles (`is_published`), article detail view with `views_count` increment, and JSON `suggestions` endpoint (for ticket deflection).

### F. General Affairs (GA) & Vehicle Fleet
- **GA Assets (`GaAssetController`, `GaAssetCategoryController`, `GaAssetSubcategoryController`)**:
  - Separate from IT `Asset` table; supports `qty > 1`, `total_asset_value = purchase_price + additional_cost`, string-based `status` (`Available`, `Deployed`, `In Repair`, `Disposed`), and optional `GaAssetVehicle` 1:1 sub-record (`license_plate`, `chassis_number`, `stnk_number`, `tax_due_date`, `plate_expiry_date`, `insurance_expiry_date`).
  - Supports `checkout` / `checkin` (`GaAssetAssignment`), GA BAST PDF (`pdf.ga_bast`), `maintenance` (`GaMaintenanceLog`), and `renewVehicleTax` (STNK 1-year / Plate 5-year renewal + optional cost log).

### G. Projects, Tasks & Calendar
- **Projects (`ProjectController`, `ProjectService`, `Project::syncAutoStatus`)**:
  - Auto-generates `PRJ-YYYYMM-XXXX` code, manages `ProjectTask` items (linked optionally to `Asset` & `Ticket`), computes `progress_percentage` (`todo=0`, `in_progress=50`, `review=80`, `done=100`), auto-syncs parent `Project` status (`planning` / `in_progress` / `completed`), and auto-closes linked `Ticket` when a task moves to `done`.
  - Supports one-click ticket creation for a project, a task, or bulk-creating tickets for all unlinked tasks.
- **Calendar (`CalendarController`)**:
  - Aggregates 4 sources into FullCalendar JSON: `Renewal` expiries, custom `CalendarEvent`s (CRUD), `Ticket` SLA due dates, and `ProjectTask` due dates.

### H. Minor & Supporting Modules
- **Dashboards**: `DashboardController` (IT Assets), `TicketDashboardController` (ITSM), `FinanceDashboardController` (Book value & Capex), `GaDashboardController` (GA & Fleet).
- **Bulk Import / Export**: `ImportController` + `ImportService` (CSV parsing + preview/process for 11 entity types + downloadable templates) and 6 `Maatwebsite\Excel` exports.
- **LDAP / Active Directory (`LdapService`, Artisan commands, `SettingController`)**: Connection test, user sync, and computer object sync (supports `LDAP_ENABLED=false` dummy mode).
- **Renewals (`RenewalController`)**: Tracks domain/SSL/software/contract expiration dates with `reminder_days_before` & `auto_renew`.
- **Backups (`BackupController`, `routes/console.php`)**: Triggers `spatie/laravel-backup` (with custom PDO MySQL dump fallback), downloads/deletes ZIPs, saves schedule config to `storage/app/backup_settings.json`.
- **Settings, Notifications & Master Data**: `AppSetting` branding/logo upload, `NotificationController` (`markAsRead` / `markAllAsRead`), and 13 IT/Org master CRUDs + 7 Ticketing admin lookup CRUDs.

---

## 4. Logical Fallacies, Bugs & Security Flaws

### Severity: CRITICAL (Must Fix Before Open-Sourcing or Porting)

1. **Multi-Tenancy (`DataScope`) Only Covers 2 Models**
   - *Evidence*: `HasDataScope` is used **only** in `app/Models/Asset.php` and `app/Models/Department.php`.
   - *Impact*: `Ticket`, `GaAsset`, `Consumable`, `ConsumableTransaction`, `ConsumableRequest`, `Component`, `License`, `Kit`, `StockCount`, `Project`, `AssetTransfer`, `AssetRequest`, `Renewal`, `User`, `Company`, `Location`, `CalendarEvent`, and `ActivityLog` have **zero company/group isolation**. An `it_admin` or `ga_admin` of Company A can view, edit, export, and delete records of Company B.

2. **Horizontal Tenant Escape via `/profile` (`ProfileController::update`)**
   - *Evidence*: `ProfileController.php` lines 34–37 validate and update `company_id`, `department_id`, `location_id`, `position_id` from user input.
   - *Impact*: Any `it_admin` or `group_admin` can open their own Profile, change their `company_id` to another company, and immediately gain `DataScope` access to that company's assets and departments.

3. **Privilege Escalation & Cross-Tenant User Control (`UserController`)**
   - *Evidence*: `routes/web.php` line 272 gives `it_admin` access to `/users`. `UserController::store()`/`update()` accept any `roles[]` (including `super_admin`) and any `company_id` without checking if the actor is `super_admin`.
   - *Impact*: Any `it_admin` can promote themselves or another account to `super_admin`.

4. **Cross-Tenant Dashboard Cache Poisoning (`DashboardController::index`)**
   - *Evidence*: `Cache::remember('dashboard_metrics_summary', 60, ...)` uses a single static cache key.
   - *Impact*: If `super_admin` loads `/` first, Company B's `it_admin` or `group_admin` receives `super_admin`'s global asset counts for 60 seconds.

5. **IDOR & Broken Authorization in Self-Service Requests (`AssetRequestController` & `ConsumableRequestController`)**
   - *Evidence*:
     - `routes/web.php` line 236 exposes `asset-requests` to all authenticated users (`user` role included), yet `AssetRequestController::index()` never filters `where('user_id', auth()->id())` for non-admins. Every employee sees all colleagues' requests.
     - `routes/web.php` line 170 places `Route::resource('consumable-requests', ConsumableRequestController::class)` outside admin middleware. `ConsumableRequestController` has no `create()`/`store()`, yet `index()`, `show()`, and `destroy()` have **no role or ownership check**—any regular user can view or `DELETE` any consumable request.

6. **Double-Deduction / Lost-Stock Exploit in `ConsumableRequestController::process()`**
   - *Evidence*: `approve` deducts `Consumable::quantity` immediately (lines 70–111). However, `reject` explicitly allows `APPROVED` requests (`in_array($status, [PENDING, APPROVED])`, line 137) without restoring stock, and `reopen` (lines 180–188) resets **any** status back to `PENDING` without restoring stock.
   - *Impact*: Admin can `approve` → `reopen` → `approve` repeatedly to drain inventory and create phantom checkout transactions; rejecting an approved request permanently loses stock. Furthermore, if *all* items fail stock check (`empty($fulfilled)`), it still sets the request status to `APPROVED`.

7. **Public QR Scan Enumeration + Dropped Columns (`AssetController::publicScan`, `public-scan.blade.php`)**
   - *Evidence*: `/asset/{asset}` and `/scan/asset/{asset}` use sequential auto-increment IDs (`Asset::withoutGlobalScopes()->findOrFail($assetId)`). Also lines 127–144 read `$asset->processor`, `$asset->ram`, `$asset->storage`, which were dropped in migration `2026_10_31_150000_drop_obsolete_columns_from_assets_table.php`.
   - *Impact*: Unauthenticated enumeration of `/asset/1..N` exposes serial numbers, purchase dates, locations, departments, maintenance issues, and partially masked holder names/emails (`Str::mask` still reveals first 2 chars + initial + length).

8. **Open Self-Registration (`RegisterController`)**
   - *Evidence*: `/signup` allows anyone to create an active account (`is_active` defaults active) with role `user`, immediately granting access to `/tickets`, `/asset-requests`, `/consumable-requests`, `/kb`, and `/calendar`.

---

### Severity: HIGH (Broken Business Logic, Race Conditions & Runtime Errors)

9. **ITAM Events Pollute ITSM Helpdesk KPIs (`AssetTicketService`)**
   - *Evidence*: `AssetService::processCheckout()`, `processCheckin()`, `processCompleteMaintenance()`, and `ComponentService::checkout()`/`checkin()` all generate pre-closed `Ticket` rows (`is_completed = true`, `sla_status_id = FULFILLED`). Additionally, `completeOpenTicketsForRetiredAsset()` marks unresolved tickets on unrepairable retired assets as `Resolved` + `FULFILLED`.
   - *Impact*: Helpdesk ticket volume, First-Contact Resolution, and SLA Fulfillment % are artificially inflated by routine inventory movements and unrepairable hardware write-offs.

10. **SLA Status Always Marked `FULFILLED` on Close (`TicketController`)**
    - *Evidence*: `TicketController::updateStatus()` (lines 520–525) and `update()` (lines 743–748) set `sla_status_id` to `FULFILLED` whenever `sla_status_id` is empty on closing—**never comparing `completed_at` against `sla_due_at`**.
    - *Impact*: A ticket resolved 2 weeks late is still recorded as SLA `FULFILLED`. Meanwhile, `TicketStatus::is_paused` is checked in `isSlaOverdue()`, but `sla_due_at` is never paused/extended when a ticket enters or exits `Pending`.

11. **`AssetService::processCheckin()` Missing Lock & State Guard**
    - *Evidence*: Unlike `processCheckout()` (which uses `lockForUpdate()` and `isCurrentlyCheckedOut()`), `processCheckin()` has neither.
    - *Impact*: Double-submitting or refreshing check-in creates duplicate `Checkin Asset` tickets, sends duplicate emails, and can overwrite `status_id` on an already checked-in asset.

12. **Silent Cross-Company Asset Drift on Checkout & Transfer**
    - *Evidence*:
      - `AssetService::processCheckout()` overwrites `asset.department_id` and `location_id` from `$toUser` / `$params` without validating `department.company_id === asset.department.company_id`. Checking out Company A's laptop to a Company B user silently moves the asset out of Company A's `DataScope`!
      - `AssetTransferController::approve()` sets `department_id => $transfer->to_department_id`, where `to_department_id` is `nullable` in validation (`store()` line 79). Approving a transfer with `to_department_id = null` strips the asset's department, making it **invisible to all non-`super_admin` users** under `DataScope`. It also lacks a `DB::transaction` and fails to verify the asset wasn't checked out/retired while pending.

13. **Soft-Deleted Asset Tag Collision (`Asset::nextAssetTagSequence`)**
    - *Evidence*: `Asset.php` uses `SoftDeletes`, so `static::query()->where('asset_tag', $candidate)->exists()` ignores soft-deleted rows, while the DB `UNIQUE` constraint on `asset_tag` enforces uniqueness across all rows.
    - *Impact*: If the highest-numbered tag in a year is soft-deleted, `count() + 1` collides with the soft-deleted row and crashes with an SQL integrity constraint violation. Same sequential race exists in `TicketService` / `AssetTicketService` (`nextSeq = 1` loop without lock).

14. **`KitController::checkout()` Incomplete & Bypasses `AssetService`**
    - *Evidence*: `KitController::store()` omits `assets` validation while `update()` includes it; `KitController::checkout()` **completely ignores `components` and `consumables`**, ignores license `qty` on the pivot table, and manually calls `$asset->checkouts()->create()` instead of `AssetService::processCheckout()` (skipping status guards, `status_id = Deployed`, `department_id`/`location_id`, checkout tickets, emails, and row locking).

15. **Broken Sort Queries (`ComponentController` & `TicketController`)**
    - *Evidence*:
      - `ComponentController::index()` line 106 runs `$query->orderBy('quantity', $sortDir)`, but the table column is `qty` → SQL `Unknown column 'quantity'` error.
      - `TicketController::index()` line 161 sorts by `tickets.category_id` instead of `ticket_category_id` (mismatching the column populated by `store()`).

16. **Component Hybrid Data Model Conflict (`Component`, `ComponentService`)**
    - *Evidence*: `components` table has pooled `qty`/`min_qty` + `component_asset` many-to-many pivot + `assigned_asset_id` single FK. `ComponentService::createBatch()` always creates `N` rows with `qty=1` (mutating `serial` to `serial-2`), `checkout()` doesn't check `assigned_asset_id` inside a lock, and `DashboardController` mixes `Component::sum('qty')` with `Component::whereNull('assigned_asset_id')->count()`.

17. **License Audit Trail Destruction & Negative Seat Bug (`LicenseController`, `LicenseService`)**
    - *Evidence*: `LicenseController` injects `LicenseService` but never calls it (duplicates logic). `checkin()` hard-deletes `LicenseSeat`, erasing historical seat assignment records. `update()` does not validate `seats >= active_seats_count`, allowing negative available seats.

18. **Dead / Broken Routes in `KbController` & `MenuHelper` vs `routes/web.php` Mismatches**
    - *Evidence*:
      - `KbController` only implements `index`, `show`, `suggestions`, `bulkDestroy`—yet `routes/web.php` registers `kb.create`, `kb.store`, `kb.edit`, `kb.update`, `kb.destroy`. Worse, `kb/{kb}` is registered *before* `kb/create`, and `KbController::show(KbArticle $article)` checks `hasRole(['Admin', 'Superadmin'])` (non-existent role names!).
      - `MenuHelper` displays `Users`, `Roles`, `Backups`, `Settings` to `group_admin`, but `routes/web.php` blocks `group_admin` with `403` (`roles`/`backups` require `super_admin`; `users`/`settings` require `super_admin|it_admin`). Conversely, `it_admin` has route access to `users`, `settings`, `import`, `renewals`, `consumable-requests`, and `calendar`, yet they are omitted from `it_admin`'s sidebar in `MenuHelper`.

19. **Hardcoded Org Artifacts, Dummy Data & Mixed Locale**
    - *Evidence*:
      - `BastService.php` hardcodes `'it_manager_name' => 'Afrizal Rajab'` in 3 places (lines 83, 124, 236).
      - `GaDashboardController.php` injects hardcoded Indonesian dummy metrics (`$totalVehicles = 12`, `$vehicleFleet` with fake plates, `$facilityReservations`, and `$sampleMonthlyData` injected into any zero-spend month in the real chart!).
      - `AssetTicketService.php` formats costs in `Rp` and writes Indonesian phrases (`"ke {$userName}"`, `"Kondisi:"`), while `GaAssetController` uses Indonesian enums (`Pembelian`, `Hibah`, `Sewa`) and Indonesian flash messages—violating English-only OSS standards.

---

### Severity: MEDIUM / LOW (Performance, Portability & Maintainability)

20. **SQL Dialect Lock-in**: `Asset::scopeFilter` (`TIMESTAMPDIFF`), `FinanceDashboardController`, `TicketDashboardController`, and `GaDashboardController` (`YEAR()`, `MONTH()`) use MySQL-only SQL, breaking PostgreSQL/SQLite despite SQLite checks elsewhere.
21. **In-Memory Table Scans in `DashboardController`**: Calls `Asset::all()`, `AssetCheckout::all()`, `AssetMaintenance::all()`, and `ConsumableTransaction::all()` without date/tenant bounds—will OOM at scale.
22. **Duplicate Request Validation (`AssetRequestController::store`)**: `requestable_id` is only validated as `integer`, not verified to exist in `categories`/`consumables`/`licenses`.
23. **GA Assets Isolated from Org & Master Data**: `GaAsset` lacks `company_id`/`department_id`/`location_id`, uses raw string statuses instead of `Status` table, and `GaAssetController::update()` deletes the `GaAssetVehicle` row if plate & chassis are empty.
24. **Stock Count Discrepancy Dead-End**: `StockCountController::verifyItem()` records `missing` / `wrong_location` statuses but triggers no asset status update, location fix, or incident ticket, and doesn't block edits after `status = completed`.
25. **Inconsistent Aging & Book Value Math**: `Asset::getBookValueAttribute()` only checks `release_date` (ignoring `purchase_date` fallback); `tab=aged` hardcodes 4 years (ignoring `category.useful_life_years`); `Asset::getAgeYearsAttribute()` does not guard against future `release_date`.
26. **Unimplemented Migration Tables**: `eulas`, `custom_fields`, `fieldsets`, `asset_reservations` exist in `database/migrations/` with no active UI/controller flows.
27. **LDAP & Backup Limitations**: `LdapService` live AD sync methods are empty stubs returning `0`; `BackupController::fallbackDbBackup()` only works on MySQL (`SHOW TABLES`, `SHOW CREATE TABLE`); `NotificationController::markAsRead` redirects directly to `$notification->data['url']` without path validation.
28. **Sequential `BastService` Numbering Fragility**: Counts `id <= $checkout->id` across all companies in `checked_in_at` year—breaks when check-ins occur out of checkout order, and `bastUrlSlug()` uses `$checkout->id` while `generateBastPdf()` uses the computed `$seqStr`.

---

## 5. Prioritized Improvements (Before/During Rewrite)

### Phase A — Domain & Business Logic Fixes
1. **Decouple ITAM Audit Ledger from ITSM Tickets**:
   - Keep `AssetTransaction` / `AuditLog` as the immutable history for Checkouts, Checkins, Transfers, and Component installs.
   - Only auto-create **Helpdesk Tickets** for incidents (`Broken`, `Maintenance` repair, or user-submitted `Service Requests` that require technician fulfillment).
   - Never auto-mark unresolved incident tickets on retired-beyond-repair assets as SLA `FULFILLED`—introduce a distinct `Closed - Unrepairable / Retired` or `Cancelled` outcome excluded from positive SLA rate.
2. **Merge `AssetRequest` + `ConsumableRequest` into One Unified Fulfillment Flow**:
   - Single `ServiceRequest` header + `ServiceRequestItem` lines supporting Hardware (`Category`/`Product`), `Consumable`, and `License`.
   - Enforce strict state machine (`draft` → `pending_approval` → `approved` → `partially_fulfilled` / `fulfilled` | `rejected` | `cancelled`).
   - Deduct stock/seats **only on fulfillment** (or reserve via `reserved_qty` on approval), and require an explicit **Restock/Reversal Ledger Entry** if a fulfilled item is cancelled/returned.
3. **Strict Asset & Transfer State Machines**:
   - Guard all transitions (`checkOut`, `checkIn`, `startMaintenance`, `completeMaintenance`, `markBroken`, `retire`, `dispose`) inside a single domain service with optimistic/row locking.
   - Require `to_company_id` + `to_department_id` belonging to that company on `AssetTransfer`, and verify `asset.status` is transferable at both submission and approval time. Optionally require **2-step approval** (Source Admin release → Destination Admin accept) for cross-company transfers.
4. **Fix Hybrid Sub-Modules**:
   - **Components**: Separate serialized parts (`ComponentUnit` with `serial`, `component_tag`, `assigned_asset_id`) from bulk/pooled spares (`ComponentStock` with `qty` ledger).
   - **Licenses**: Replace hard-delete on `LicenseSeat` with `checked_in_at` + `checked_in_by_user_id` so seat assignment history is preserved. Enforce `seats >= active_seats_count` on update.
   - **Kits**: Make `KitCheckout` transactional across all 4 item types (`assets`, `licenses`, `components`, `consumables`) using each module's service.
   - **SLA Engine**: Compare `resolved_at <= sla_due_at` to set `FULFILLED` vs `BREACHED`; track `paused_at` / `total_paused_minutes` when status `is_paused = true`.
5. **Unify IT & GA Asset Core (or Clean Polymorphism)**:
   - Share `company_id`, `department_id`, `location_id`, `status_id`, and `AssetAssignment` patterns between IT Assets and GA Assets, keeping `VehicleDetails` (STNK/Plate/Insurance) as an extension table/category module.
6. **Configurable Settings (Zero Hardcoding)**:
   - Move IT Manager / Approver signatory name & title, currency (`IDR`/`USD`/etc.), locale, date format, tag format templates, and self-registration toggle (`ALLOW_PUBLIC_SIGNUP=false` by default) into `OrganizationSettings` / `.env`.
   - Remove all dummy fallback arrays from `GaDashboardController` and replace with clean empty states.

### Phase B — Security & Multi-Tenancy Hardening
1. **Tenant-Aware Authorization Everywhere**: Every query, mutation, export, dashboard cache key (`metrics:{tenantScope}:{companyId}`), and dropdown must filter by the user's `Group`/`Company` scope.
2. **Lock Profile Org Fields**: Users cannot modify their own `role`, `company_id`, `department_id`, or `is_active` via `/profile`.
3. **Role Hierarchy Guard**: Only `super_admin` can create/assign `super_admin` or `group_admin` roles.
4. **Opaque QR Scan Tokens**: Replace `/asset/{id}` with `/scan/{public_token}` (UUIDv4 or HMAC-signed token) and add a setting to toggle whether public scan requires auth or hides holder PII completely.

---

## 6. Technical Architecture, Package Mapping & Migration Blueprint (Next.js + shadcn/ui)

### 6.1 Laravel → Next.js Package & Ecosystem Mapping
Tabel ini memetakan seluruh library/package dari `composer.json` dan `package.json` Assetika saat ini ke padanan open-source di ekosistem **Next.js + TypeScript + shadcn/ui**:

| Package / Fitur di Assetika (Laravel) | Padanan di Next.js + shadcn/ui | Peran & Catatan Implementasi |
| :--- | :--- | :--- |
| **`spatie/laravel-permission`** (Roles, Permissions, Multi-Company Guard) | **`better-auth`** (plugins: `organization`, `admin`, `accessControl`) + **`@casl/ability`** (`@casl/react`) | `better-auth` menangani autentikasi, org/company (`Group → Company`), dan role/permission dasar; tambahkan **`CASL`** jika ingin role-permission dinamis dari UI `/roles` sekaligus conditional rule per-record (`company_id`, `requester_user_id`, status tiket). |
| **Eloquent ORM, Migrations & Seeders** | **`drizzle-orm`** + **`drizzle-kit`** *(atau **Prisma**)* + **`pg`** | Type-safe SQL untuk PostgreSQL, mendukung partial unique index (`WHERE deleted_at IS NULL`) dan atomic `INSERT ... ON CONFLICT DO UPDATE` untuk `tag_sequences`. |
| **`livewire/livewire` + `alpinejs`** | **Next.js App Router (RSC + Server Actions)** + **`@tanstack/react-table`** + **`nuqs`** | `@tanstack/react-table` menangani DataTable, sorting, dan bulk select; `nuqs` menyinkronkan filter/tab/pagination dengan URL query string. |
| **Laravel `Request::validate()`** | **`zod`** + **`react-hook-form`** + **`@hookform/resolvers`** | Satu schema Zod dipakai bersama untuk validasi client-side form dan server-side mutation. |
| **`barryvdh/laravel-dompdf`** (Handover BAST, Return BAST, Loan Form PDF) | **`@react-pdf/renderer`** *(atau **`playwright`** HTML-to-PDF)* | `@react-pdf/renderer` merender dokumen PDF langsung dari komponen JSX di Node tanpa dependency headless browser; gunakan `playwright` jika butuh CSS Tailwind penuh. |
| **`maatwebsite/excel`** (XLSX/CSV Export & Stock Opname) | **`exceljs`** + **`papaparse`** | `exceljs` untuk export `.xlsx` terformat (Assets, Transactions, Tickets, Opname Template); `papaparse` untuk CSV parsing & preview saat bulk import. |
| **`spatie/laravel-backup`** + `routes/console.php` | **`pg-boss`** + **`archiver`** + **`@aws-sdk/client-s3`** | `pg-boss` adalah scheduler & job queue berbasis PostgreSQL (tanpa butuh Redis) untuk menjalankan `pg_dump` backup ke S3/MinIO, SLA breach checker, dan reminder expiry. |
| **Laravel `Mail` & `Notifications`** | **`nodemailer`** + **`@react-email/components`** | `nodemailer` wajib untuk proyek open-source self-hosted (kompatibel dengan SMTP apa pun + Mailpit lokal); `react-email` menyusun template email pakai React/JSX. |
| **LDAP / Active Directory (`LdapService`)** | **`ldapts`** | Client LDAP/AD TypeScript modern (pengganti `ext-ldap` PHP) untuk sinkronisasi domain user dan computer objects. |
| **`chart.js`** / ApexCharts | **`recharts`** (`shadcn/ui Charts`) | Konsisten dengan token warna & dark mode `shadcn/ui`. |
| **`flatpickr`** | **`react-day-picker`** (`<Calendar>` bawaan `shadcn/ui`) | Date picker & range picker aksesibel dengan Radix Popover. |
| **`@fullcalendar/*`** | **`@fullcalendar/react`** + `@fullcalendar/daygrid` + `@fullcalendar/timegrid` | Wrapper resmi React untuk FullCalendar agar seluruh modul Calendar tetap mulus. |
| **QR Code (`qrcode.min.js`)** | **`qrcode.react`** + **`qrcode`** | `qrcode.react` untuk tampilan UI & print label; `qrcode` untuk generate data URL/SVG di dalam PDF. |
| **Laravel `public` Disk Storage** | **`@aws-sdk/client-s3`** (MinIO / AWS S3 / Cloudflare R2) | Upload evidence BAST, lampiran tiket, dan logo company via presigned URL agar stateless di Docker/cloud. |
| **Global Search / Quick Nav** | **`cmdk`** (`<Command>` bawaan `shadcn/ui`) | Command palette `Cmd+K` untuk lompat cepat ke Asset Tag, Tiket `#REQ-...`, atau User. |
| **`laravel/pint` + `pestphp/pest`** | **`biome`** *(atau `eslint` + `prettier`)* + **`vitest`** + **`@playwright/test`** + **`husky`** + **`lint-staged`** | Code formatting/linting cepat, unit test state machine, E2E test flow utama, dan pre-commit hook bagi kontributor open-source. |

---

### 6.2 Core Stack Summary
| Layer | Recommended Choice | Why (OSS Friendly & Production-Grade) |
| :--- | :--- | :--- |
| **Framework** | **Next.js 15+ (App Router)** + TypeScript | Unified full-stack DX, Server Components for fast tables/dashboards, Server Actions + Route Handlers for PDF/export/webhooks. |
| **UI & Styling** | **shadcn/ui** + **Tailwind CSS v4** + `lucide-react` | Copy-pasteable, accessible Radix/Base UI primitives, full theming via CSS variables, zero vendor lock-in. |
| **Tables & Filters** | **TanStack Table v8** + `nuqs` (URL query state) | Standardized filterable/sortable/paginated DataTables with bulk selection & URL-shareable tabs/filters. |
| **Charts** | **shadcn/ui Charts (`recharts`)** | Consistent light/dark tokens, responsive containers, zero ApexCharts/bundle bloat. |
| **Forms & Validation** | **React Hook Form** + **Zod** | Single source of truth schemas shared between UI forms and Server Actions/API routes. |
| **ORM & Database** | **PostgreSQL** + **Drizzle ORM** (or **Prisma**) | PostgreSQL handles multi-tenant indexing, JSONB custom fields, and `DATE_TRUNC`/`INTERVAL` cleanly; Drizzle gives zero-overhead type-safe SQL. |
| **Auth & RBAC** | **Better Auth** + **CASL** (optional ABAC) | Built-in Credentials, OAuth/OIDC SSO, Organization/Team RBAC plugin, active-user hooks, and fine-grained resource conditions. |
| **PDF & Exports** | `@react-pdf/renderer` + `exceljs` + `papaparse` + `qrcode.react` | Pure Node/TS PDF generation for BAST & Loan Forms (no PHP DomPDF quirks), streaming XLSX/CSV exports. |
| **File Storage** | S3-compatible (`@aws-sdk/client-s3` + MinIO in Docker) | Works locally with MinIO in `docker-compose` and in production with AWS S3 / Cloudflare R2 via presigned URLs. |
| **Background Jobs** | **pg-boss** (Postgres-only) or **BullMQ** (Redis) | Runs SLA breach checks, warranty/STNK/license expiry notifications, LDAP sync, and scheduled DB dumps—no extra infra needed with `pg-boss`. |

---

### 6.3 Proposed Repository Structure (OSS-Ready)

```text
assetika-next/
├── docker-compose.yml              # Postgres, MinIO (S3), Mailpit, Next.js app
├── .env.example                    # Documented env vars (ALLOW_SIGNUP=false, etc.)
├── src/
│   ├── app/
│   │   ├── (auth)/                 # /signin, /signup (feature-flagged), /reset-password
│   │   ├── (public)/scan/[token]/  # Opaque-token QR scan page
│   │   └── (app)/                  # Authenticated layout (Sidebar, Header, Cmd+K)
│   │       ├── page.tsx            # IT Asset Dashboard
│   │       ├── dashboards/         # /tickets, /finance, /ga
│   │       ├── assets/             # Inventory, [id], checkout, checkin, replacements, transfers, transactions
│   │       ├── ga-assets/          # GA inventory, vehicles, categories
│   │       ├── inventory/          # /consumables, /components, /licenses, /kits, /stock-counts
│   │       ├── requests/           # Unified Service Requests + Catalog
│   │       ├── tickets/            # ITSM Tickets + SLA Policies
│   │       ├── kb/                 # Knowledge Base (full CRUD + search)
│   │       ├── projects/           # Projects & Kanban/Task Board
│   │       ├── calendar/           # Unified Expiry, SLA & Task Calendar
│   │       ├── renewals/           # Contracts, Domains, SSL, Licenses
│   │       ├── master/             # Org (Groups/Companies/Depts/Locations) & Catalog/Lookups
│   │       └── admin/              # Users, Roles, Import/Export, Backups, Settings
│   ├── modules/                    # Domain-driven vertical slices (service + zod + actions + queries)
│   │   ├── assets/
│   │   ├── inventory/
│   │   ├── requests/
│   │   ├── tickets/
│   │   ├── ga-assets/
│   │   ├── projects/
│   │   └── org-rbac/
│   ├── components/
│   │   ├── ui/                     # shadcn/ui primitives
│   │   ├── data-table/             # Reusable TanStack DataTable + FilterBar + BulkBar + SummaryTabs
│   │   ├── charts/                 # shadcn/recharts wrappers
│   │   └── command-menu.tsx        # Cmd+K global search & QR quick jump
│   ├── db/
│   │   ├── schema/                 # Drizzle/Prisma tables + relations
│   │   ├── scope.ts                # Mandatory tenant scope helper (withOrgScope)
│   │   └── seed.ts                 # Clean OSS demo seed (no real personal names)
│   └── lib/
│       ├── auth/                   # Session + Permission + Role hierarchy guards
│       ├── pdf/                    # @react-pdf/renderer templates (BAST, Loan Form, GA BAST)
│       ├── storage/                # S3 / MinIO presigned upload & download proxy
│       └── jobs/                   # pg-boss cron workers (SLA, Renewals, STNK, LDAP)
└── tests/                          # Vitest (unit/domain) + Playwright (E2E critical flows)
```

---

### 6.4 Key Database Schema Improvements (PostgreSQL)

1. **Unified Tenant Ownership (`company_id` + `group_id`)**:
   - Add `company_id` (not null) to `assets`, `ga_assets`, `consumables`, `components`, `licenses`, `kits`, `tickets`, `stock_counts`, `projects`, `renewals`, `service_requests`, and `asset_transfers`.
   - Enforce scoping inside `src/db/scope.ts` so every query builder requires `ActorContext` (`userId`, `role`, `groupId`, `companyId`).
2. **Eliminate Soft-Delete Unique Collisions**:
   - Use **partial unique indexes** in PostgreSQL:
     `CREATE UNIQUE INDEX assets_tag_unique ON assets (asset_tag) WHERE deleted_at IS NULL;`
   - Replace `COUNT(*) + 1` tag generation with an atomic `tag_sequences` table (`company_id, category_id, year, last_seq` updated via `INSERT ... ON CONFLICT DO UPDATE SET last_seq = last_seq + 1 RETURNING last_seq`).
3. **Clean Ledger Tables**:
   - `consumable_transactions`: Immutable ledger (`restock`, `checkout`, `adjustment`, `reversal`); never mutate past rows.
   - `license_seats`: Keep historical rows using `checked_in_at` & `checked_in_by_user_id` instead of `DELETE`.
   - `asset_events`: Immutable ITAM lifecycle timeline (`created`, `checked_out`, `checked_in`, `transferred`, `maintenance_started`, `maintenance_completed`, `broken`, `retired`), separate from `tickets`.
4. **Normalize Redundant Columns**:
   - Remove legacy `assets.user_name` (derive from `assigned_to_user_id` or `current_checkout`), remove duplicate `tickets.category_id` vs `ticket_category_id`, and unify `projects.status` string + `status_id` into a proper enum or FK.
   - Add `public_token UUID DEFAULT gen_random_uuid()` on `assets` for public QR scanning.
5. **Implement or Drop Orphaned Tables**:
   - Either build UI for `custom_fields` (using typed JSONB validation per `Category`) and `asset_reservations`, or drop unused `eulas`/`custom_fields`/`asset_reservations` from the initial v1.0 OSS schema to keep the codebase lean.

---

### 6.5 UI/UX Mapping (TailAdmin Blade → shadcn/ui)

| Current TailAdmin / Blade Pattern | Next.js + shadcn/ui Equivalent | UX Improvement |
| :--- | :--- | :--- |
| Blade CRUD table + Alpine filter drawer | `<DataTable>` (`@tanstack/react-table`) + `nuqs` URL state + `<Sheet>` filter drawer | Instant SPA sorting/filtering, column visibility toggle, keyboard-accessible bulk action bar. |
| Summary KPI Tab Bar (`total`, `ready`, `deployed`, ...) | `<Tabs>` with badge counts computed via a single SQL `FILTER (WHERE ...)` aggregation | Eliminates 8–10 separate `COUNT(*)` queries per page load. |
| TomSelect / manual `<select>` options | shadcn `<Popover>` + `<Command>` Combobox (async server search) | Handles 10,000+ users/assets without serializing huge JSON arrays into HTML. |
| ApexCharts (`DashboardController` inline JS) | shadcn `<ChartContainer>` + `recharts` + Server Component Suspense streaming | Independent widget loading skeletons, automatic dark mode via CSS variables. |
| Multi-step modal/page redirects for Checkout/BAST | `<Dialog>` / `<Drawer>` with `react-hook-form`, digital signature `<canvas>`, and immediate BAST PDF preview | Smoother operator flow with instant printable BAST download. |
| Header notification dropdown (`url` redirect) | Notification `<Popover>` + `Cmd+K` global command palette (`cmdk`) | Jump directly to any asset tag, ticket `#REQ-...`, or scan QR from keyboard. |

---

### 6.6 Phased Migration & Open-Source Release Roadmap

1. **Phase 0 — OSS Hygiene & Schema Design (Week 1)**
   - Finalize PostgreSQL Drizzle/Prisma schema, `tag_sequences`, partial unique indexes, and English-only domain copy + i18n-ready structure (`next-intl` optional).
   - Add `LICENSE` (MIT or Apache-2.0), `CODE_OF_CONDUCT.md`, `CONTRIBUTING.md`, `.env.example`, and `docker-compose.yml` (Postgres + MinIO + Mailpit).
2. **Phase 1 — Auth, Org Hierarchy & Master Data (Week 2)**
   - Better Auth / Auth.js + Organization/Company RBAC middleware + `withOrgScope()` helper + protected `/profile`.
   - Master Data CRUDs (Groups, Companies, Departments, Locations, Categories, Brands, Products, Vendors, Statuses).
3. **Phase 2 — Core ITAM & Document Engine (Weeks 3–4)**
   - Assets CRUD (with Draft/Clone), atomic Tag Generator, Checkout/Checkin/Maintenance/Broken/Replace/Retire state machine, Transfer workflow (2-step), `@react-pdf/renderer` BAST & Loan Form, and UUID QR public scan.
4. **Phase 3 — Inventory & Unified Requests (Week 5)**
   - Consumables (atomic ledger + Stock Opname CSV/XLSX), Serialized vs Pooled Components, Licenses (non-destructive seat history), Kits (full 4-type checkout), Stock Counts, and Unified `ServiceRequest` catalog.
5. **Phase 4 — ITSM, SLA & Knowledge Base (Week 6)**
   - Ticketing, accurate SLA calculation (`FULFILLED` vs `BREACHED` + pause tracking), Comments/Attachments, Ticket Deflection via full-CRUD Knowledge Base.
6. **Phase 5 — GA Fleet, Projects, Dashboards & Workers (Weeks 7–8)**
   - GA Assets & Vehicle STNK/Plate tracker, Projects & Kanban tasks, Calendar, Renewals, 4 SQL-aggregated Dashboards (zero dummy data), `pg-boss` scheduled jobs (SLA alerts, expiry emails, LDAP sync, backup trigger), and Vitest + Playwright E2E suite.
