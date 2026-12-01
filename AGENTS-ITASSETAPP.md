# AGENTS-ITASSETAPP.md — Engineering Rules & AI Coding Guidelines

> **Purpose**: Mandatory rules for developers and AI coding agents working on the **Unified IT Operations, Asset & Service Management Platform** (`Next.js + TypeScript + Drizzle ORM + shadcn/ui`).

---

## 1. Non-Negotiable Architecture & Security Rules

1. **Zero Database Enums (`pgEnum` Forbidden)**:
   - Never create PostgreSQL `ENUM` types or Drizzle `pgEnum` columns.
   - Always use modular lookup tables (`statuses`, `priorities`, `lookup_items`, `transaction_types`) with behavioral flags (`is_initial`, `is_deployable`, `is_paused`, `is_closed`, `stock_direction`) or open `varchar` Module Registry keys.
2. **Mandatory Tenant Scoping (`withOrgScope`)**:
   - Every query, mutation, export, PDF endpoint, search query, and background notification must pass through `withOrgScope(actor, table)` in `src/core/scope.ts`.
   - Never cache cross-tenant data under a shared cache key; always include `actor` scope (`companyId` / `groupId` / `global`).
3. **Authorization on Every Entry Point**:
   - Check CASL permissions (`assertAbility`) inside every Server Action and API Route Handler—UI hiding is never sufficient.
   - Never allow `/profile` to mutate `roles`, `companyId`, `departmentId`, `locationId`, `positionId`, or `isActive`.
   - Only `super_admin` may create or assign `super_admin` or `group_admin` roles.
4. **Concurrency & Ledger Safety**:
   - Wrap asset state transitions, stock deductions/reversals, license seat allocations, and kit checkouts in `db.transaction()` with `FOR UPDATE` row locks.
   - Never mutate or hard-delete historical ledger rows (`asset_events`, `consumable_transactions`, `license_seats`, `activity_logs`).
5. **ITAM vs ITSM Separation**:
   - Routine `checkout`, `checkin`, component attach/detach, and successful maintenance completion log to `asset_events`—never generate fake pre-closed `tickets`.
   - On ticket close, compute SLA `FULFILLED` vs `BREACHED` strictly from `completedAt <= slaDueAt` (accounting for `slaPausedMinutes`).
6. **Zero Hardcoded Org Data or Fake Metrics**:
   - Never hardcode person names (signatories), currencies, company names, or dummy chart fallback arrays. Read from `organization_settings` or render clean empty states.
7. **English-Only Code & UI**:
   - All UI labels, validation messages, notifications, PDF templates, comments, and documentation must be written in clear English (`en`).

---

## 2. Code Quality & Modularity Standards

- **Module Isolation**: Keep domain code inside `src/modules/<module>/` (`schema.ts`, `validators.ts`, `service.ts`, `queries.ts`, `actions.ts`, `permissions.ts`, `components/`, `index.ts`). Cross-module integrations go through `src/core/module-registry.ts` or `src/core/event-bus.ts`.
- **Single Source of Truth Validation**: Define Zod schemas once in `validators.ts` and reuse them in both `react-hook-form` and Server Actions.
- **No Duplicated Logic**: Extract shared query filters, state transition guards, and UI table toolbars into reusable helpers/components.
- **Keep Functions Focused**: Prefer early returns, shallow nesting, and explicit error types over giant monolithic handlers.
- **UI Consistency**: Follow `DESIGN-ITASSETAPP.md` (`shadcn/ui` primitives & admin ergonomics styled with Warm Paper & Charcoal Ink tokens `#faf9f5`/`#141413`/`#d97757`, `Plus Jakarta Sans`/`Inter` + `font-mono` for tags/IDs, `nuqs` URL state, async `<AsyncCombobox>` for FK pickers, and full dark-mode semantic tokens).

---

## 3. Git & Verification Workflow

Before starting work:
1. Pull latest changes (`git pull --ff-only`).
2. Review `PRD-ITASSETAPP.md`, `DESIGN-ITASSETAPP.md`, and `ARCHITECTURE-ITASSETAPP.md` before modifying schemas or core flows.

Before finishing any task:
1. Run linter/formatter:
   ```bash
   npx biome check --write .
   ```
2. Run typecheck & unit/integration tests:
   ```bash
   npx tsc --noEmit
   npm run test
   ```
3. Verify production Next.js build when routes, components, or server actions change:
   ```bash
   npm run build
   ```
4. Run Playwright E2E tests for affected critical flows (`npm run test:e2e`).
5. Summarize all modified folders/files accurately based only on verified tool output.
