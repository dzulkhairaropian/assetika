# ARCHITECTURE-ITASSETAPP.md — Technical Architecture & Engineering Guide

> **Scope**: Technical architecture for the **Unified IT Operations, Asset & Service Management Platform** (`Next.js 15+ App Router · TypeScript · PostgreSQL · Drizzle ORM · Better Auth · shadcn/ui`).

---

## 1. Architectural Style: Modular Monolith with Registry

The application is built as a **Modular Monolith** inside a single Next.js repository. Every business domain lives in an isolated vertical slice under `src/modules/<module>/` and communicates across modules through explicit interfaces in `src/core/`.

### 1.1 Directory Structure
```text
├── docker-compose.yml              # PostgreSQL 16, MinIO (S3), Mailpit (SMTP), App, Worker
├── .env.example
├── drizzle.config.ts
├── src/
│   ├── app/
│   │   ├── (auth)/                 # /signin, /signup (flagged), /forgot-password, /reset-password
│   │   ├── (public)/scan/[token]/  # Opaque UUID public QR asset scan
│   │   ├── (app)/                  # Authenticated shell (Sidebar, Header, Cmd+K)
│   │   │   ├── page.tsx            # IT Assets Dashboard
│   │   │   ├── dashboards/         # /tickets, /finance
│   │   │   ├── assets/             # Inventory, [id], replacements, transfers, transactions
│   │   │   ├── my-assets/          # Employee self-service held assets & BAST downloads
│   │   │   ├── inventory/          # /consumables, /components, /licenses, /kits, /stock-counts
│   │   │   ├── requests/           # Service Catalog + Unified Service Requests
│   │   │   ├── tickets/            # ITSM Tickets + SLA Policies
│   │   │   ├── kb/                 # Knowledge Base (full CRUD + search)
│   │   │   ├── projects/           # IT Projects & Kanban/Task Board
│   │   │   ├── renewals/           # Domains, SSL, Software, Cloud & Contract Renewals
│   │   │   ├── calendar/           # Unified FullCalendar view
│   │   │   ├── master/             # Org, Catalog, Lookups, Statuses, Priorities
│   │   │   ├── admin/              # Users, Roles, Import, Backups, Settings
│   │   │   └── profile/            # Self profile (org/role fields immutable)
│   │   └── api/
│   │       ├── auth/[...all]/      # Better Auth route handler
│   │       ├── pdf/                # BAST Handover/Return, Loan Form PDF streaming
│   │       ├── export/             # XLSX/CSV streaming exports
│   │       ├── uploads/presign/    # S3/MinIO presigned upload/download endpoints
│   │       └── health/             # Container healthcheck
│   ├── core/
│   │   ├── module-registry.ts      # Declarative registry (Requestable, Kitable, Calendar, Search, Dashboard)
│   │   ├── event-bus.ts            # Typed in-process domain events -> activity_logs & notifications
│   │   ├── scope.ts                # ActorContext & mandatory withOrgScope() query helpers
│   │   ├── auth/                   # Better Auth config + CASL ability factory + role hierarchy guards
│   │   ├── pdf/                    # @react-pdf/renderer document templates
│   │   ├── storage/                # S3 client + file validation (MIME/size allowlist)
│   │   ├── mail/                   # Nodemailer transport + @react-email/components templates
│   │   └── jobs/                   # pg-boss worker entrypoints & cron schedules
│   ├── db/
│   │   ├── index.ts                # Drizzle client + pg Pool
│   │   ├── schema/                 # Domain schema files (no pgEnum allowed)
│   │   └── seed.ts                 # Clean baseline seeder
│   ├── modules/
│   │   ├── org/                    # groups, companies, departments, locations, positions, settings
│   │   ├── catalog/                # master_categories, categories, statuses, priorities, lookups, products
│   │   ├── assets/                 # ITAM core, checkouts, maintenances, transfers, replacement planner
│   │   ├── consumables/            # stock, transactions ledger, opname export/import
│   │   ├── components/             # component_units (serialized) & component_stocks (pooled)
│   │   ├── licenses/               # licenses & non-destructive license_seats
│   │   ├── kits/                   # multi-module kits & atomic checkout
│   │   ├── stock-counts/           # physical audit sessions & verification
│   │   ├── requests/               # unified service_requests & fulfillment
│   │   ├── tickets/                # ITSM tickets, SLA pause/breach engine, comments, histories
│   │   ├── kb/                     # knowledge base categories, articles, full-text search
│   │   ├── projects/               # projects, tasks, weighted progress, ticket sync
│   │   ├── renewals/               # IT expirations & reminders
│   │   ├── calendar/               # aggregated calendar feed + custom events
│   │   └── admin/                  # users, roles, csv import, backups, ldap sync
│   └── components/
│       ├── ui/                     # shadcn/ui primitives
│       ├── data-table/             # <DataTable>, <SummaryTabs>, <FilterBar>, <BulkActionBar>
│       ├── charts/                 # shadcn/recharts wrappers
│       └── layout/                 # Sidebar, Header, CommandMenu, ThemeToggle
└── tests/
    ├── unit/                       # Vitest domain & state machine tests
    └── e2e/                        # Playwright critical flow tests
```

---

## 2. Multi-Tenancy & Authorization Architecture

### 2.1 Request & Action Security Pipeline
Every Server Action, RSC query, and Route Handler follows a mandatory 4-step pipeline:
1. **Authenticate (`requireSession`)**: Resolves `user` via Better Auth and verifies `user.isActive === true`.
2. **Build `ActorContext`**: `{ userId, roles, groupId, companyId, ability }`.
3. **Authorize (`assertAbility(ability, action, subject)`)**: Powered by `@casl/ability` loaded from `role_permissions` + role hierarchy rules (`super_admin` global, `group_admin` group-scoped, `it_admin` company-scoped, `user` self-scoped).
4. **Enforce Data Scope (`withOrgScope(actor, table)`)**:
   - `super_admin`: unrestricted (or filtered by selected company switcher).
   - `group_admin`: `inArray(table.companyId, groupCompanyIds)`.
   - `it_admin` / `user`: `eq(table.companyId, actor.companyId)` (plus `requester_user_id === actor.userId` for personal endpoints).

### 2.2 Role & Profile Safeguards
- `/profile` uses a strict Zod schema omitting `companyId`, `departmentId`, `locationId`, `positionId`, `roles`, and `isActive`.
- `users` mutations validate that non-`super_admin` actors cannot assign `super_admin`/`group_admin` roles or touch users outside their `companyId`.

---

## 3. Enum-Free Modular Design

### 3.1 Lookup & Behavioral Flag Pattern
Instead of PostgreSQL `ENUM`s or brittle string checks on display names:
- Every domain registers a `master_category` (`it_asset`, `ticket`, `asset_transfer`, `service_request`, `stock_count`, `project`, `project_task`, `renewal`).
- `statuses` stores **behavioral flags** (`is_initial`, `is_deployable`, `is_deployed`, `is_in_repair`, `is_broken`, `is_paused`, `is_closed`, `is_terminal`).
- State machines evaluate these flags (e.g., `assert(currentStatus.isDeployable)` before checkout; `if (targetStatus.isPaused)` pause SLA timer) so admins can rename/recolor/add statuses in Master Data safely.
- `transaction_types` stores `stock_direction` (`-1`, `0`, `+1`) so custom stock movement types work deterministically.

### 3.2 Module Registry (`src/core/module-registry.ts`)
Cross-cutting features never hardcode imports or `switch` statements over concrete tables:
- **Unified Service Requests & Kits**: Call registered `ModuleHandler.checkAvailability()` and `ModuleHandler.fulfill()` / `ModuleHandler.reverse()` inside the caller's DB transaction.
- **Calendar**: Queries each registered `CalendarSourceProvider` in parallel within the user's `ActorContext` date window.
- **Global `Cmd+K` Search**: Fans out debounced search queries to registered `SearchProvider`s scoped by `ActorContext`.

---

## 4. Concurrency, Tagging & Ledger Patterns

1. **Atomic Sequences (`tag_sequences`)**:
   - Asset tags, component tags, ticket `request_id`s, and BAST numbers use `INSERT ... ON CONFLICT DO UPDATE SET last_seq = last_seq + 1 RETURNING last_seq` inside the same DB transaction—eliminating `COUNT(*) + 1` race conditions and soft-delete collisions.
2. **Row-Level Locking (`FOR UPDATE`)**:
   - Asset checkout/checkin/replace/retire, consumable restock/checkout/reversal, component allocation, and license seat assignment acquire row locks (`SELECT ... FOR UPDATE`) inside `db.transaction(async (tx) => ...)`.
3. **Immutable Audit & Event Ledgers**:
   - `asset_events`, `consumable_transactions`, `ticket_histories`, and `activity_logs` are append-only. Corrections use compensating reversal entries rather than mutating history.

---

## 5. Server Actions vs Route Handlers, Storage, PDF & Workers

| Concern | Mechanism | Details |
| :--- | :--- | :--- |
| **Reads / Listings** | React Server Components + Drizzle | Single SQL aggregation for KPI tabs (`COUNT(*) FILTER (WHERE ...)`), URL state via `nuqs`, `revalidateTag` keyed by `companyId`. |
| **Mutations** | Next.js Server Actions + Zod | Returns typed `{ ok: true, data } \| { ok: false, error, fieldErrors }`, emits events to `activity_logs` & `notifications`. |
| **PDF Generation** | Route Handler (`/api/pdf/...`) | Streams `@react-pdf/renderer` buffers (`Handover BAST`, `Return BAST`, `Loan Form`) with `Content-Disposition` filename & signatory settings from `organization_settings`. |
| **Exports / Imports** | Route Handler (`/api/export/...`) + Server Action | Streams `exceljs` workbooks; CSV import parses via `papaparse`, validates every row with Zod, previews errors, and commits in a transaction. |
| **File Storage** | S3 / MinIO Presigned URLs | Client uploads directly to S3 via presigned PUT URL (MIME + max-size checked); downloads authorized via short-lived presigned GET URL after `withOrgScope` check. |
| **Background Jobs** | `pg-boss` Worker Process | Runs as a dedicated container/process in `docker-compose.yml`: SLA breach scanner (every 5m), expiry reminders (daily: licenses, warranties, renewals), `ldapts` sync (scheduled), and `pg_dump` → S3 backup (scheduled). |

---

## 6. Caching & Performance Rules

1. **Tenant-Scoped Cache Keys**: Every cached dashboard metric or lookup includes scope in its key (`dashboard:itam:${scopeKey}`), invalidated on relevant mutations via `revalidateTag`.
2. **No Full-Table In-Memory Scans**: All dashboard charts, aging buckets, and book-value calculations run in PostgreSQL (`SUM`, `DATE_TRUNC`, `CASE WHEN`) rather than loading whole tables into Node memory.
3. **Async Comboboxes**: Foreign-key selectors (`User`, `Asset`, `Product`) fetch top 20 matches on demand (`?q=...`) rather than embedding full datasets in RSC payloads.
