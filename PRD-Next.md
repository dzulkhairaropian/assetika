# Unified IT Operations, Asset & Service Management Platform — PRD (Next.js + shadcn/ui)

> **Status**: Ready for Implementation (v1.0 Specification)
> **Target Stack**: Next.js 15+ (App Router) · TypeScript · Tailwind CSS v4 · shadcn/ui · PostgreSQL · Drizzle ORM · Better Auth

---

## 1. Product Vision & Goals

An **All-in-One IT Operations, Asset & Service Management Platform** built to unify **IT Helpdesk / Ticketing**, **IT Projects & Tasks**, **IT Asset Management (ITAM)**, **Consumables**, **Components**, **Software Licenses**, **Asset Kits**, **Physical Stock Audits**, **Knowledge Base**, and **IT Renewals** into a single cohesive system.

### Core Objectives
1. **Multi-Tenant by Default**: Enforce strict organization isolation (`Holding/Group → Company → Department/Location`) across every query, mutation, export, dashboard, and background worker.
2. **Zero Hardcoded Artifacts**: All branding, signatory names/titles, currency, locale, date formats, and asset tag patterns must be configurable per organization or instance. Zero hardcoded sample/dummy metrics in production views.
3. **Strict Domain Integrity**: Enforce explicit state machines, row-level locking/transactions, and immutable audit ledgers for asset lifecycles, stock movements, license seats, and SLA metrics.
4. **Clean Decoupling**: Separate **ITAM Event History** (`asset_events`) from **ITSM Helpdesk Tickets** (`tickets`) so routine inventory checkouts/checkins do not distort service-desk KPIs or SLA compliance.
5. **Zero Database Enums & Modular Feature Architecture**: Never use PostgreSQL `ENUM` types (`pgEnum`) or hardcoded status/type/priority unions. All statuses, types, priorities, and categories live in configurable lookup tables with behavioral flags, and every feature lives in a self-contained module (`src/modules/<domain>/`) wired through a central Module Registry & Event Bus.
6. **Turnkey Deployment**: Boot locally or on-prem in minutes via `docker compose up -d` (Next.js + PostgreSQL + MinIO S3 + Mailpit/SMTP).

---

## 2. Target Tech Stack & Packages

| Layer | Package / Tool | Purpose |
| :--- | :--- | :--- |
| **Framework** | `next` (App Router, RSC, Server Actions), `react`, `typescript` | Full-stack application shell, SSR tables/dashboards, API route handlers |
| **UI & Styling** | `shadcn/ui`, `tailwindcss` v4, `lucide-react` | Accessible Radix/Base UI primitives, CSS-variable theming, dark/light mode |
| **Tables & URL State** | `@tanstack/react-table`, `nuqs` | Standardized DataTables, sorting, pagination, bulk selection, URL-synced filters/tabs |
| **Forms & Validation** | `react-hook-form`, `zod`, `@hookform/resolvers` | Single-source-of-truth validation shared between client forms and server actions |
| **Charts & Command** | `recharts` (`shadcn/ui Charts`), `cmdk` | Responsive charts + global `Cmd+K` command palette |
| **ORM & Database** | `drizzle-orm`, `drizzle-kit`, `pg` (PostgreSQL 16+) | Type-safe SQL, partial unique indexes, transactions, atomic sequence counters |
| **Auth, Org & RBAC** | `better-auth` (`organization`, `admin`, `accessControl`), `@casl/ability`, `@casl/react` | Session auth, OIDC/SSO, multi-company scoping, dynamic role permissions + conditional row rules |
| **PDF & QR** | `@react-pdf/renderer`, `qrcode.react`, `qrcode` | Handover BAST, Return BAST, Equipment Loan Form, and printable QR labels |
| **Import / Export** | `exceljs`, `papaparse` | Formatted `.xlsx` reports, Stock Opname templates, streaming CSV parsing & preview |
| **Jobs & Scheduler** | `pg-boss` | Postgres-backed cron/queue (SLA breach checks, license/domain/warranty reminders, LDAP sync, DB backups) |
| **Email** | `nodemailer`, `@react-email/components` | SMTP transactional notifications & React-based email templates |
| **Storage & Backups** | `@aws-sdk/client-s3`, `archiver` | S3/MinIO/R2 presigned file uploads (evidence, attachments, logos) & zipped `pg_dump` backups |
| **Calendar & Dates** | `@fullcalendar/react` (+ daygrid/timegrid/list), `react-day-picker`, `date-fns` | Unified IT calendar & shadcn date/range pickers |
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
           ├── Locations (offices, data centers, branches)
           └── Users, IT Assets, Inventory, Tickets, Projects, Renewals
```

### 3.2 Roles & Scope Boundaries
| Role | Data Scope | Capabilities |
| :--- | :--- | :--- |
| **`super_admin`** | Global (all Groups & Companies) | Full system access: system settings, roles & permissions, backups, LDAP/OIDC config, user & tenant management. |
| **`group_admin`** | All Companies sharing `user.groupId` | Cross-subsidiary oversight, company/dept/user management within group, cross-company transfer approvals, dashboards. |
| **`it_admin`** | Single `user.companyId` | Full ITAM (Assets, Transfers, Maintenance, Replacements, Transactions), Consumables, Components, Licenses, Kits, Stock Audit, ITSM Tickets, SLA, KB, Projects, Renewals, Company Users (`user` role only). |
| **`user`** | Personal (`userId` / `companyId`) | `My Assets` (view + download own BAST), `Service Catalog & My Requests`, `My Tickets` (create, view, comment, edit while open), `Knowledge Base` (read). |

### 3.3 Mandatory Security Rules
1. **Universal Scoping (`withOrgScope`)**: Every database query, mutation, export, search, dropdown, and dashboard cache key (`metrics:{scopeKey}`) must require a resolved `ActorContext` (`userId`, `role`, `groupId`, `companyId`).
2. **Immutable Self-Profile Org Fields**: Authenticated users updating `/profile` may only edit `name`, `phone`, `avatar`, and `password`. `role`, `company_id`, `department_id`, `location_id`, `position_id`, and `is_active` are **strictly immutable** from self-service profile endpoints.
3. **Role Hierarchy Guard**: Only `super_admin` may create, edit, or assign `super_admin` or `group_admin` roles. `it_admin` may only manage users within their own `company_id` and may not elevate privileges.
4. **Closed-by-Default Registration**: Public `/signup` is disabled by default (`ALLOW_PUBLIC_SIGNUP=false`). Users are provisioned by admins, OIDC SSO, or LDAP sync.
5. **Opaque Public QR Tokens**: Public asset scan pages use `/scan/[publicToken]` (`UUIDv4`), never sequential integer IDs. Instance settings control whether public scan hides holder PII completely or requires login.

---

## 4. Core PostgreSQL Data Model (Drizzle Schema Guidelines)

### 4.1 Modular & Multi-Tenant Database Conventions
- **No Database Enums (`pgEnum` Forbidden)**: All domain classifications (statuses, priorities, transaction types, renewal types, depreciation methods, ticket types, audit findings) use relational lookup tables (`statuses`, `priorities`, `lookup_items`, `transaction_types`) keyed by `domain` / `master_category_id`. State machines read **behavioral boolean flags** (e.g., `is_initial`, `is_deployable`, `is_paused`, `is_closed`, `is_terminal`, `stock_direction`) rather than hardcoded names or enums.
- **Modular Polymorphism via Registry**: Cross-module discriminators (`item_type`, `entity_type`, `attachable_type`, `target_type`) are stored as open `varchar(50)` module keys registered in `src/core/module-registry.ts`—allowing new modules to plug into Kits, Service Requests, Attachments, Calendar, Search, and Dashboards without schema migrations.
- **Tenant Column**: Every business entity (`assets`, `consumables`, `component_units`, `component_stocks`, `licenses`, `kits`, `tickets`, `service_requests`, `stock_counts`, `projects`, `renewals`, `asset_transfers`, `calendar_events`) includes a non-null `company_id` foreign key.
- **Partial Unique Indexes**: All soft-deletable unique identifiers use PostgreSQL partial unique indexes so deleted records never block new tags/codes:
  - `assets (asset_tag) WHERE deleted_at IS NULL`
  - `assets (serial_number) WHERE deleted_at IS NULL AND serial_number IS NOT NULL`
  - `companies (code) WHERE deleted_at IS NULL`
- **Atomic Tag Sequences**: Table `tag_sequences (company_id, category_id, year, last_seq)` incremented atomically via `INSERT ... ON CONFLICT DO UPDATE SET last_seq = tag_sequences.last_seq + 1 RETURNING last_seq`. Never use `COUNT(*) + 1`.
- **Standardized Timestamps & Audit**: `created_at`, `updated_at`, `deleted_at` (where soft-delete applies), plus immutable `activity_logs (company_id, actor_id, entity_type, entity_id, action, diff_json, created_at)`.

### 4.2 Data Dictionary & Relationship Spec (PostgreSQL / Drizzle-Ready)

> **Type & Delete Conventions**:
> - Primary Keys: `id` (`bigserial` or `uuid`), plus `created_at timestamptz`, `updated_at timestamptz`, and `deleted_at timestamptz` (only on soft-deletable entities).
> - Monetary values: `numeric(14, 2)` (never `float`).
> - Foreign key delete rules: `[R]` = `ON DELETE RESTRICT`, `[C]` = `ON DELETE CASCADE`, `[N]` = `ON DELETE SET NULL`.

#### A. Organization, Auth & Settings
| Table | Key Columns & Types | Relations (`FK`) & Delete Rules | Indexes & Constraints |
| :--- | :--- | :--- | :--- |
| `groups` | `name varchar(150)`, `code varchar(20)`, `logo_key text`, `description text` | — | Partial unique `code WHERE deleted_at IS NULL` |
| `companies` | `group_id` `[N]`, `name varchar(150)`, `code varchar(16)`, `email`, `phone`, `website`, `address text`, `logo_key text` | `group_id → groups.id` | Partial unique `code WHERE deleted_at IS NULL` |
| `departments` | `company_id` `[R]`, `name varchar(150)`, `code varchar(20)`, `description text` | `company_id → companies.id` | Partial unique `(company_id, code) WHERE deleted_at IS NULL` |
| `locations` | `company_id` `[R]`, `name varchar(150)`, `code varchar(20)`, `address text`, `city`, `country` | `company_id → companies.id` | Index `(company_id, name)` |
| `positions` | `company_id` `[N]`, `name varchar(120)`, `level int` | `company_id → companies.id` | Index `(company_id)` |
| `users` | `company_id` `[R]`, `department_id` `[N]`, `location_id` `[N]`, `position_id` `[N]`, `name varchar(150)`, `email varchar(255)`, `password_hash text`, `phone varchar(30)`, `avatar_key text`, `is_active boolean DEFAULT true`, `external_id varchar(150)` | `company_id → companies.id`, `department_id → departments.id`, `location_id → locations.id`, `position_id → positions.id` | Unique `email`; Index `(company_id, is_active)` |
| `roles` | `name varchar(64)`, `display_name varchar(100)`, `is_system boolean DEFAULT false` | — | Unique `name` |
| `permissions` | `key varchar(100)` (e.g. `assets.checkout`), `module varchar(50)`, `description text` | — | Unique `key` |
| `role_permissions` | `role_id` `[C]`, `permission_id` `[C]`, `conditions jsonb` (optional CASL rules) | `role_id → roles.id`, `permission_id → permissions.id` | PK `(role_id, permission_id)` |
| `user_roles` | `user_id` `[C]`, `role_id` `[C]` | `user_id → users.id`, `role_id → roles.id` | PK `(user_id, role_id)` |
| `organization_settings` | `company_id` `[C]` (nullable for global default), `app_name`, `currency_code varchar(8) DEFAULT 'USD'`, `locale varchar(16) DEFAULT 'en-US'`, `date_format varchar(24)`, `signatory_name`, `signatory_title`, `asset_tag_template varchar(80)`, `public_scan_show_holder boolean DEFAULT false`, `branding_json jsonb` | `company_id → companies.id` | Unique `company_id` (null-distinct or single global row) |

#### B. Modular Catalog, Lookups, Statuses & Priorities
| Table | Key Columns & Types | Relations (`FK`) & Delete Rules | Indexes & Constraints |
| :--- | :--- | :--- | :--- |
| `master_categories` | `name varchar(80)`, `slug varchar(50)` (e.g. `it_asset`, `it_consumable`, `it_component`, `asset_transfer`, `service_request`, `stock_count`, `ticket`, `project`, `project_task`, `renewal`) | — | Unique `slug` |
| `categories` | `master_category_id` `[R]`, `name varchar(120)`, `code varchar(20)`, `useful_life_years smallint DEFAULT 4`, `is_replaceable boolean DEFAULT false`, `description text` | `master_category_id → master_categories.id` | Unique `(master_category_id, code)` |
| `lookup_items` | `master_category_id` `[N]`, `group_key varchar(50)` (e.g. `depreciation_method`, `renewal_type`, `audit_finding`, `resolution_outcome`, `sla_state`), `code varchar(40)`, `name varchar(120)`, `color varchar(24)`, `metadata jsonb`, `sort_order int DEFAULT 0`, `is_active boolean DEFAULT true` | `master_category_id → master_categories.id` | Unique `(group_key, code)`; Index `(group_key, is_active)` |
| `statuses` | `master_category_id` `[R]`, `name varchar(80)`, `slug varchar(60)`, `color varchar(24)`, `icon varchar(40)`, `sort_order int DEFAULT 0`, `is_initial boolean DEFAULT false`, `is_deployable boolean DEFAULT false`, `is_deployed boolean DEFAULT false`, `is_in_repair boolean DEFAULT false`, `is_broken boolean DEFAULT false`, `is_paused boolean DEFAULT false`, `is_closed boolean DEFAULT false`, `is_terminal boolean DEFAULT false` | `master_category_id → master_categories.id` | Unique `(master_category_id, slug)`; Index `(master_category_id, sort_order)` |
| `priorities` | `master_category_id` `[N]` (null = shared across Tickets & Projects), `name varchar(60)`, `code varchar(24)`, `color varchar(24)`, `level smallint`, `sort_order int DEFAULT 0` | `master_category_id → master_categories.id` | Unique `(master_category_id, code)` |
| `transaction_types` | `master_category_id` `[R]`, `code varchar(32)` (e.g. `restock`, `checkout`, `adjustment`, `reversal`, `opname`), `name varchar(100)`, `stock_direction smallint NOT NULL` (`-1`, `0`, `+1`), `is_system boolean DEFAULT false` | `master_category_id → master_categories.id` | Unique `(master_category_id, code)`; Check `stock_direction IN (-1, 0, 1)` |
| `brands` | `name varchar(120)`, `website`, `support_url` | — | Unique `name` |
| `products` | `master_category_id` `[R]`, `category_id` `[R]`, `brand_id` `[N]`, `name varchar(180)`, `model_number varchar(120)`, `product_type varchar(80)`, `description text` | `master_category_id → master_categories.id`, `category_id → categories.id`, `brand_id → brands.id` | Index `(master_category_id, category_id)` |
| `operating_systems` | `name varchar(120)`, `version varchar(60)`, `family varchar(40)` | — | Unique `(name, version)` |
| `vendors` | `company_id` `[N]`, `name varchar(150)`, `email`, `contact_person`, `phone`, `website`, `address text`, `tax_id_number`, `tax_id_name`, `bank_name`, `bank_account_number`, `bank_account_name`, `notes text` | `company_id → companies.id` | Index `(company_id, name)` |
| `depreciations` | `method_id` `[R]`, `name varchar(120)`, `months int NOT NULL`, `salvage_percent numeric(5,2) DEFAULT 0` | `method_id → lookup_items.id` | Check `months > 0` |
| `maintenance_types` | `name varchar(100)`, `description text` | — | Unique `name` |
| `tag_sequences` | `company_id` `[C]`, `category_id` `[C]`, `year smallint`, `last_seq int DEFAULT 0` | `company_id → companies.id`, `category_id → categories.id` | PK `(company_id, category_id, year)` |

#### C. IT Asset Core (ITAM)
| Table | Key Columns & Types | Relations (`FK`) & Delete Rules | Indexes & Constraints |
| :--- | :--- | :--- | :--- |
| `assets` | `company_id` `[R]`, `department_id` `[N]`, `location_id` `[N]`, `product_id` `[N]`, `status_id` `[R]`, `vendor_id` `[N]`, `operating_system_id` `[N]`, `depreciation_id` `[N]`, `parent_asset_id` `[N]`, `assigned_to_user_id` `[N]`, `current_checkout_id` `[N]`, `public_token uuid DEFAULT gen_random_uuid()`, `asset_tag varchar(80)`, `serial_number varchar(120)`, `device_name varchar(120)`, `specification jsonb`, `accessories text`, `is_components_stripped boolean DEFAULT false`, `purchase_date date`, `release_date date`, `warranty_expiry_date date`, `purchase_cost numeric(14,2)`, `sale_price numeric(14,2)`, `buyer_name varchar(150)`, `sale_date date`, `retired_at timestamptz`, `retirement_reason varchar(255)`, `retirement_notes text`, `notes text` | `company_id → companies.id`, `department_id → departments.id`, `location_id → locations.id`, `product_id → products.id`, `status_id → statuses.id`, `parent_asset_id → assets.id`, `assigned_to_user_id → users.id` | Unique `public_token`; Partial unique `asset_tag WHERE deleted_at IS NULL`; Partial unique `serial_number WHERE deleted_at IS NULL AND serial_number IS NOT NULL`; Index `(company_id, status_id)` |
| `asset_checkouts` | `company_id` `[R]`, `asset_id` `[C]`, `checked_out_to_user_id` `[R]`, `checked_out_by_user_id` `[R]`, `supervisor_user_id` `[N]`, `department_id` `[R]`, `location_id` `[N]`, `checked_out_at timestamptz`, `expected_return_date date`, `checkout_notes text`, `checkout_evidence_key text`, `checked_in_at timestamptz`, `checked_in_by_user_id` `[N]`, `checkin_status_id` `[N]`, `condition_report text`, `checkin_notes text`, `checkin_evidence_key text`, `bast_handover_no varchar(64)`, `bast_return_no varchar(64)` | `asset_id → assets.id`, `checked_out_to_user_id → users.id`, `checkin_status_id → statuses.id` | Index `(asset_id, checked_in_at)`; Index `(checked_out_to_user_id, checked_in_at)` |
| `asset_maintenances` | `company_id` `[R]`, `asset_id` `[C]`, `vendor_id` `[N]`, `maintenance_type_id` `[N]`, `service_provider varchar(150)`, `start_date date`, `completion_date date`, `cost numeric(14,2) DEFAULT 0`, `description text`, `notes text`, `outcome_status_id` `[N]`, `evidence_key text` | `asset_id → assets.id`, `vendor_id → vendors.id`, `maintenance_type_id → maintenance_types.id`, `outcome_status_id → statuses.id` | Index `(asset_id, completion_date)` |
| `asset_transfers` | `company_id` `[R]`, `asset_id` `[R]`, `from_company_id` `[R]`, `from_department_id` `[R]`, `from_location_id` `[N]`, `to_company_id` `[R]`, `to_department_id` `[R]`, `to_location_id` `[N]`, `status_id` `[R]` (domain: `asset_transfer`), `requested_by_id` `[R]`, `released_by_id` `[N]`, `accepted_by_id` `[N]`, `transferred_at timestamptz`, `reason text`, `notes text` | `asset_id → assets.id`, `status_id → statuses.id`, `from_company_id → companies.id`, `to_company_id → companies.id`, `to_department_id → departments.id` | Index `(status_id, to_company_id)` |
| `asset_events` | `company_id` `[R]`, `asset_id` `[C]`, `actor_id` `[N]`, `event_key varchar(60)` (registered event slug), `payload jsonb`, `created_at timestamptz` | `asset_id → assets.id`, `actor_id → users.id` | Index `(asset_id, created_at DESC)` |

#### D. Inventory Sub-Modules (Consumables, Components, Licenses, Kits, Stock Audit)
| Table | Key Columns & Types | Relations (`FK`) & Delete Rules | Indexes & Constraints |
| :--- | :--- | :--- | :--- |
| `consumables` | `company_id` `[R]`, `product_id` `[R]`, `status_id` `[R]`, `quantity int DEFAULT 0`, `reserved_quantity int DEFAULT 0`, `low_threshold int DEFAULT 5`, `unit_cost numeric(14,2)`, `notes text` | `company_id → companies.id`, `product_id → products.id`, `status_id → statuses.id` | Partial unique `(company_id, product_id) WHERE deleted_at IS NULL`; Check `quantity >= 0` |
| `consumable_transactions` | `company_id` `[R]`, `consumable_id` `[R]`, `transaction_type_id` `[R]`, `actor_id` `[R]`, `recipient_user_id` `[N]`, `quantity int`, `qty_before int`, `qty_after int`, `unit_cost numeric(14,2)`, `total_cost numeric(14,2)`, `evidence_key text`, `notes text`, `transaction_date timestamptz` | `consumable_id → consumables.id`, `transaction_type_id → transaction_types.id`, `actor_id → users.id`, `recipient_user_id → users.id` | Index `(consumable_id, transaction_date DESC)` |
| `component_units` | `company_id` `[R]`, `product_id` `[R]`, `status_id` `[R]`, `assigned_asset_id` `[N]`, `vendor_id` `[N]`, `location_id` `[N]`, `component_tag varchar(80)`, `serial varchar(120)`, `purchase_cost numeric(14,2)`, `purchase_date date`, `warranty_months int`, `notes text` | `product_id → products.id`, `assigned_asset_id → assets.id`, `status_id → statuses.id` | Unique `component_tag`; Index `(assigned_asset_id)` |
| `component_stocks` | `company_id` `[R]`, `product_id` `[R]`, `location_id` `[N]`, `qty int DEFAULT 0`, `min_qty int DEFAULT 2`, `unit_cost numeric(14,2)` | `product_id → products.id`, `location_id → locations.id` | Check `qty >= 0` |
| `component_stock_allocations` | `component_stock_id` `[C]`, `asset_id` `[C]`, `qty int`, `allocated_at timestamptz`, `allocated_by_id` `[R]`, `returned_at timestamptz` | `component_stock_id → component_stocks.id`, `asset_id → assets.id` | Index `(asset_id, returned_at)` |
| `licenses` | `company_id` `[R]`, `vendor_id` `[N]`, `name varchar(180)`, `product_key text`, `seats int NOT NULL`, `license_email varchar(255)`, `manufacturer varchar(120)`, `purchase_date date`, `expiration_date date`, `purchase_cost numeric(14,2)`, `notes text` | `company_id → companies.id`, `vendor_id → vendors.id` | Check `seats >= 1`; Index `(company_id, expiration_date)` |
| `license_seats` | `license_id` `[C]`, `target_module varchar(40)` (Module Registry key: `users` \| `assets`), `target_id bigint NOT NULL`, `checked_out_at timestamptz`, `checked_out_by_id` `[R]`, `checked_in_at timestamptz`, `checked_in_by_id` `[N]`, `notes text` | `license_id → licenses.id`, `checked_out_by_id → users.id` | Index `(license_id, checked_in_at)`; Index `(target_module, target_id)` |
| `kits` | `company_id` `[R]`, `name varchar(150)`, `description text` | `company_id → companies.id` | Index `(company_id)` |
| `kit_items` | `kit_id` `[C]`, `item_module varchar(40)` (Module Registry key), `item_id bigint`, `qty int DEFAULT 1` | `kit_id → kits.id` | Unique `(kit_id, item_module, item_id)` |
| `stock_counts` | `company_id` `[R]`, `location_id` `[N]`, `status_id` `[R]` (domain: `stock_count`), `created_by_id` `[R]`, `name varchar(180)`, `start_date date`, `end_date date`, `notes text` | `company_id → companies.id`, `location_id → locations.id`, `status_id → statuses.id`, `created_by_id → users.id` | Index `(company_id, status_id)` |
| `stock_count_items` | `stock_count_id` `[C]`, `asset_id` `[R]`, `expected_status_id` `[R]`, `finding_id` `[N]`, `resolution_action_id` `[N]`, `verified_by_id` `[N]`, `verified_at timestamptz`, `notes text` | `stock_count_id → stock_counts.id`, `asset_id → assets.id`, `expected_status_id → statuses.id`, `finding_id → lookup_items.id`, `resolution_action_id → lookup_items.id` | Unique `(stock_count_id, asset_id)` |

#### E. Unified IT Service Requests
| Table | Key Columns & Types | Relations (`FK`) & Delete Rules | Indexes & Constraints |
| :--- | :--- | :--- | :--- |
| `service_requests` | `company_id` `[R]`, `requester_id` `[R]`, `department_id` `[N]`, `location_id` `[N]`, `status_id` `[R]` (domain: `service_request`), `processed_by_id` `[N]`, `request_number varchar(40)`, `requested_at timestamptz`, `processed_at timestamptz`, `notes text`, `admin_notes text` | `company_id → companies.id`, `requester_id → users.id`, `status_id → statuses.id`, `processed_by_id → users.id` | Unique `request_number`; Index `(company_id, status_id, requester_id)` |
| `service_request_items` | `service_request_id` `[C]`, `item_module varchar(40)` (Module Registry key), `item_id bigint`, `status_id` `[R]`, `qty_requested int`, `qty_fulfilled int DEFAULT 0` | `service_request_id → service_requests.id`, `status_id → statuses.id` | Index `(service_request_id)` |

#### F. ITSM Helpdesk, SLA & Knowledge Base
| Table | Key Columns & Types | Relations (`FK`) & Delete Rules | Indexes & Constraints |
| :--- | :--- | :--- | :--- |
| `ticket_types` | `name varchar(80)`, `code varchar(20)` | — | Unique `code` |
| `ticket_categories` | `name varchar(120)`, `code varchar(24)`, `is_active boolean DEFAULT true`, `sort_order int DEFAULT 0` | — | Unique `code` |
| `ticket_subcategories` | `ticket_category_id` `[C]`, `name varchar(120)`, `is_active boolean DEFAULT true` | `ticket_category_id → ticket_categories.id` | Index `(ticket_category_id)` |
| `sla_policies` | `company_id` `[C]`, `priority_id` `[C]`, `response_target_minutes int`, `resolution_target_hours int` | `company_id → companies.id`, `priority_id → priorities.id` | Unique `(company_id, priority_id)` |
| `labels` / `sources` | `name varchar(80)`, `code varchar(24)`, `color varchar(24)` | — | Unique `code` |
| `tickets` | `company_id` `[R]`, `request_id varchar(32)`, `subject varchar(255)`, `problem_description text`, `ticket_type_id` `[R]`, `ticket_category_id` `[N]`, `ticket_subcategory_id` `[N]`, `priority_id` `[R]`, `status_id` `[R]` (domain: `ticket`), `sla_status_id` `[N]` (`lookup_items`: `sla_state`), `source_id` `[N]`, `label_id` `[N]`, `requester_user_id` `[R]`, `assigned_to_id` `[N]`, `created_by_id` `[R]`, `asset_id` `[N]`, `sla_due_at timestamptz`, `sla_paused_at timestamptz`, `sla_paused_minutes int DEFAULT 0`, `first_responded_at timestamptz`, `response_time_minutes int`, `completed_at timestamptz`, `resolution_time_hours numeric(8,2)`, `resolution_outcome_id` `[N]`, `resolution_notes text`, `internal_notes text`, `estimated_hours numeric(8,2)`, `actual_hours numeric(8,2)` | `company_id → companies.id`, `requester_user_id → users.id`, `assigned_to_id → users.id`, `asset_id → assets.id`, `status_id → statuses.id`, `sla_status_id → lookup_items.id`, `resolution_outcome_id → lookup_items.id`, `priority_id → priorities.id` | Partial unique `request_id WHERE deleted_at IS NULL`; Index `(company_id, status_id, assigned_to_id)`; Index `(sla_due_at)` |
| `ticket_comments` | `ticket_id` `[C]`, `user_id` `[R]`, `body text`, `is_internal boolean DEFAULT false` | `ticket_id → tickets.id`, `user_id → users.id` | Index `(ticket_id, created_at)` |
| `ticket_histories` | `ticket_id` `[C]`, `user_id` `[N]`, `action varchar(60)`, `field varchar(60)`, `old_value text`, `new_value text`, `description text` | `ticket_id → tickets.id`, `user_id → users.id` | Index `(ticket_id, created_at)` |
| `attachments` | `company_id` `[R]`, `attachable_module varchar(40)` (Module Registry key), `attachable_id bigint`, `uploaded_by_id` `[R]`, `filename varchar(255)`, `object_key text`, `mime_type varchar(120)`, `size_bytes bigint` | `company_id → companies.id`, `uploaded_by_id → users.id` | Index `(attachable_module, attachable_id)` |
| `kb_categories` | `company_id` `[R]`, `name varchar(120)`, `slug varchar(120)`, `is_active boolean DEFAULT true` | `company_id → companies.id` | Unique `(company_id, slug)` |
| `kb_articles` | `company_id` `[R]`, `category_id` `[R]`, `author_id` `[R]`, `title varchar(255)`, `slug varchar(255)`, `content text`, `is_published boolean DEFAULT false`, `views_count int DEFAULT 0` | `company_id → companies.id`, `category_id → kb_categories.id`, `author_id → users.id` | Unique `(company_id, slug)`; GIN index on `to_tsvector('english', title || ' ' || content)` |
| `kb_tags` / `kb_article_tags` | `kb_tags (name, slug)`; `kb_article_tags (article_id [C], tag_id [C])` | `article_id → kb_articles.id`, `tag_id → kb_tags.id` | PK `(article_id, tag_id)` |

#### G. IT Projects, Renewals, Calendar & System Logs
| Table | Key Columns & Types | Relations (`FK`) & Delete Rules | Indexes & Constraints |
| :--- | :--- | :--- | :--- |
| `projects` | `company_id` `[R]`, `owner_id` `[N]`, `status_id` `[R]` (domain: `project`), `priority_id` `[R]`, `ticket_id` `[N]`, `code varchar(32)`, `name varchar(255)`, `description text`, `start_date date`, `due_date date`, `budget numeric(14,2)` | `company_id → companies.id`, `owner_id → users.id`, `status_id → statuses.id`, `priority_id → priorities.id`, `ticket_id → tickets.id` | Partial unique `code WHERE deleted_at IS NULL` |
| `project_tasks` | `project_id` `[C]`, `assigned_to_id` `[N]`, `status_id` `[R]` (domain: `project_task`), `priority_id` `[R]`, `ticket_id` `[N]`, `asset_id` `[N]`, `title varchar(255)`, `description text`, `due_date date` | `project_id → projects.id`, `assigned_to_id → users.id`, `status_id → statuses.id`, `priority_id → priorities.id`, `ticket_id → tickets.id`, `asset_id → assets.id` | Index `(project_id, status_id)` |
| `renewals` | `company_id` `[R]`, `renewal_type_id` `[R]`, `status_id` `[R]` (domain: `renewal`), `vendor_id` `[N]`, `responsible_user_id` `[N]`, `name varchar(200)`, `issued_date date`, `expiration_date date`, `reminder_days_before int DEFAULT 30`, `cost numeric(14,2)`, `auto_renew boolean DEFAULT false`, `notes text` | `company_id → companies.id`, `renewal_type_id → categories.id` (or `lookup_items.id`), `status_id → statuses.id`, `vendor_id → vendors.id`, `responsible_user_id → users.id` | Index `(company_id, expiration_date)` |
| `calendar_events` | `company_id` `[R]`, `user_id` `[R]`, `title varchar(255)`, `start_at timestamptz`, `end_at timestamptz`, `all_day boolean DEFAULT false`, `calendar_color varchar(24)` | `company_id → companies.id`, `user_id → users.id` | Index `(company_id, start_at)` |
| `notifications` | `id uuid PK`, `company_id` `[R]`, `user_id` `[C]`, `title varchar(180)`, `message text`, `route_path varchar(255)`, `module_key varchar(40)`, `icon varchar(40)`, `read_at timestamptz`, `created_at timestamptz` | `user_id → users.id` | Index `(user_id, read_at, created_at DESC)` |
| `activity_logs` | `company_id` `[N]`, `actor_id` `[N]`, `entity_module varchar(60)`, `entity_id bigint`, `action varchar(40)`, `changes jsonb`, `ip_address inet`, `created_at timestamptz` | `company_id → companies.id`, `actor_id → users.id` | Index `(company_id, entity_module, entity_id, created_at DESC)` |

### 4.3 Modular Feature Architecture (`src/modules/*` + Module Registry)
Every domain feature is structured as an isolated module under `src/modules/<module>/`:
- **Standard Module Layout**: `schema.ts`, `validators.ts`, `service.ts`, `queries.ts`, `actions.ts`, `permissions.ts`, `components/`, `index.ts`.
- **Central Module Registry (`src/core/module-registry.ts`)**: Modules register capabilities declaratively instead of hardcoding cross-module switches or enums:
  - `registerRequestable()` (Consumables, Licenses, Hardware Categories → feeds Unified Service Catalog)
  - `registerKitable()` (Assets, Licenses, Components, Consumables → feeds Kits)
  - `registerCalendarSource()` (Renewals, Ticket SLAs, Project Tasks, Custom Events → feeds FullCalendar)
  - `registerSearchProvider()` (Assets, Tickets, Projects, Users, KB → feeds `Cmd+K` Global Search)
  - `registerDashboardWidget()` (ITAM, ITSM, Finance → feeds Dashboards)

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

### 5.3 Unified IT Service Request State Machine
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

## 6. Module Functional Requirements (FR-01 to FR-11)

- **FR-01 Auth, Profile & Users**: Credentials + OIDC/SSO login, inactive-user session invalidation, password reset, admin user CRUD with company scoping and role hierarchy enforcement, immutable org fields on `/profile`.
- **FR-02 Modular Master Data**: CRUD + bulk delete + search/pagination for Groups, Companies, Departments, Positions, Locations, Master Categories (domains), Categories (`useful_life_years`, `is_replaceable`), Lookup Items (`depreciation_method`, `renewal_type`, `audit_finding`, `resolution_outcome`, `sla_state`), Transaction Types (`stock_direction`), Brands, Products, Operating Systems, Vendors, Depreciations, Maintenance Types, Domain Statuses (with behavioral flags), Priorities, and Ticket Lookups.
- **FR-03 IT Assets & Replacement Planner**: Inventory DataTable (summary KPI tabs, multi-faceted filters, sorting, bulk edit/delete/checkout), Draft & Clone creation, Asset Detail timeline (`asset_events`, checkouts, maintenances, installed components, linked tickets), Hardware Replacement Planner (risk scoring + atomic Permanent/Loaner swap), and QR label printing (`copies` + batch PDF/print).
- **FR-04 BAST & Loan Form PDF**: Generate Handover BAST, Return BAST, and Equipment Loan Form PDFs via `@react-pdf/renderer`, using per-company sequential numbering (`bast_sequences`), configurable signatory metadata from `organization_settings`, and consistent download filenames.
- **FR-05 Consumables & Stock Opname**: Consumable inventory (`In Stock` / `Low Stock` / `Out of Stock` computed automatically), atomic Restock / Checkout / Bulk Checkout with evidence upload, low-stock admin notifications, immutable Transaction Ledger + XLSX export, and Stock Opname template export/reconciliation import.
- **FR-06 Components, Licenses & Kits**:
  - Serialized `component_units` + pooled `component_stocks` with atomic attach/detach to IT Assets.
  - Licenses with `seats >= activeSeatsCount` validation, seat assignment to User or Asset, and non-destructive check-in preserving seat history.
  - Kits bundling IT Assets, Licenses, Components, and Consumables with single atomic multi-resource checkout.
- **FR-07 Stock Count / Physical Audit**: Location-scoped audit sessions, barcode/QR scan verification (`found`, `missing`, `wrong_location`), lock session on `completed`, and optional follow-up action (update location or open missing-asset ticket).
- **FR-08 Unified IT Service Requests**: Employee catalog (browse requestable Hardware Categories, Consumables, Licenses), request submission, personal `My Requests` view, and admin fulfillment queue.
- **FR-09 Ticketing, SLA & Knowledge Base**: Staff & self-service ticket portal, `Take Ticket`, quick status transitions, public/internal comments with attachments, SLA policy matrix per Priority, and full-CRUD Knowledge Base (`index`, `show`, `create`, `edit`, `delete`, `suggestions` during ticket creation).
- **FR-10 IT Projects, Renewals & Calendar**: Projects with auto-generated codes (`PRJ-YYYYMM-XXXX`), Kanban/list tasks with weighted progress (`todo=0%`, `in_progress=50%`, `review=80%`, `done=100%`), task-to-ticket sync, IT Renewals tracker (domains, SSL, software, cloud, contracts), and FullCalendar aggregating Renewals, Ticket SLA due dates, Task due dates, and tenant-scoped custom events.
- **FR-11 Dashboards, Bulk Import, Backups & Workers**:
  - 3 SQL-aggregated Dashboards (**IT Assets**, **Service Desk**, **Finance / Book Value**) with tenant-scoped caching and clean empty states (zero hardcoded numbers).
  - Bulk CSV Import with preview, Zod row validation, error report download, and downloadable templates.
  - PostgreSQL + MinIO backup trigger/download/schedule (`super_admin` only) and `pg-boss` cron workers for SLA breach alerts, license/warranty/renewal expiry notifications, and optional `ldapts` AD sync.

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

## 8. Environment Variables & Delivery Roadmap

### 8.1 Environment Variables (`.env.example`)
```env
APP_NAME="IT Ops Platform"
APP_URL="http://localhost:3000"
ALLOW_PUBLIC_SIGNUP="false"
PUBLIC_SCAN_SHOW_HOLDER="false"

DATABASE_URL="postgresql://app:secret@localhost:5432/it_platform"
BETTER_AUTH_SECRET="replace-with-32-char-random-secret"
BETTER_AUTH_URL="http://localhost:3000"

S3_ENDPOINT="http://localhost:9000"
S3_REGION="us-east-1"
S3_BUCKET="it-platform-uploads"
S3_ACCESS_KEY_ID="minioadmin"
S3_SECRET_ACCESS_KEY="minioadmin"

SMTP_HOST="localhost"
SMTP_PORT="1025"
SMTP_USER=""
SMTP_PASS=""
SMTP_FROM="noreply@company.local"

LDAP_ENABLED="false"
LDAP_URL="ldaps://dc.example.com:636"
LDAP_BIND_DN=""
LDAP_BIND_PASSWORD=""
LDAP_BASE_DN=""
```

### 8.2 Phased Delivery Roadmap & Definition of Done
1. **Phase 0 — Project Bootstrap & Schema**: Next.js + shadcn/ui + Drizzle PostgreSQL schema + `tag_sequences` + `withOrgScope` + `docker-compose.yml` + clean demo seed.
2. **Phase 1 — Auth, Org & Master Data**: `better-auth` + CASL RBAC, locked `/profile`, Users/Roles, Organization & Catalog Master CRUDs.
3. **Phase 2 — ITAM Core & PDFs**: IT Assets, atomic Checkout/Checkin/Maintenance/Broken/Replace/Retire, 2-step Transfer, `@react-pdf/renderer` BAST & Loan Forms, UUID QR Scan.
4. **Phase 3 — Inventory & Unified Requests**: Consumables + Opname, Component Units & Stocks, Non-destructive License Seats, Full Kit Checkout, Stock Audit, Unified Service Requests.
5. **Phase 4 — ITSM, SLA & KB**: Tickets, Pause-aware SLA Engine (`FULFILLED`/`BREACHED`), Comments/Attachments, Full-CRUD Knowledge Base + Ticket Deflection.
6. **Phase 5 — Projects, Renewals, Dashboards & Workers**: IT Projects & Tasks, Calendar, Renewals, 3 SQL Dashboards, Bulk CSV Import, S3 Backups, `pg-boss` workers, and Vitest + Playwright E2E test suite passing in CI.
