# README-ITASSETAPP.md — Unified IT Operations, Asset & Service Management Platform

An all-in-one, multi-company **IT Operations, Asset & Service Management** platform built with **Next.js (App Router)**, **TypeScript**, **Tailwind CSS v4**, **shadcn/ui**, **PostgreSQL**, and **Drizzle ORM**.

---

## Core Modules

- **IT Asset Management (ITAM)**: Auto-tagged hardware lifecycle (`Draft`, `Ready to Deploy`, `Deployed`, `In Repair`, `Broken`, `Retired`, `Sold`), atomic Checkout/Checkin, Handover & Return BAST + Loan Form PDFs, Maintenance tracking, Hardware Replacement Planner & Swap, Cross-Company Transfers, and UUID QR public scan.
- **Inventory & Stock Control**: Consumables with immutable transaction ledger & Stock Opname export/import, Serialized & Pooled Components, Software Licenses with non-destructive seat history, Multi-Resource Asset Kits, and Physical Stock Audit sessions.
- **Unified IT Service Requests**: Employee catalog & request workflow for Hardware, Consumables, and Licenses with reservation/fulfillment tracking.
- **ITSM Helpdesk, SLA & Knowledge Base**: Ticket lifecycle, `Take Ticket`, public/internal comments & attachments, pause-aware SLA engine (`FULFILLED` vs `BREACHED`), and Knowledge Base with ticket deflection.
- **IT Projects, Renewals & Calendar**: Project & Kanban task tracking with weighted progress and ticket sync, Domain/SSL/Software/Contract renewal reminders, and unified FullCalendar view.
- **Analytics, Import & Operations**: 3 SQL-aggregated Dashboards (IT Assets, Service Desk, Finance/Book Value), bulk CSV import/XLSX export, S3/MinIO backups, and `pg-boss` background workers (plus optional LDAP/AD sync).

---

## Tech Stack

- **Frontend / Full-Stack**: Next.js 15+ (App Router), React, TypeScript, Tailwind CSS v4, `shadcn/ui`, `@tanstack/react-table`, `nuqs`, `recharts`, `cmdk`, `react-hook-form`, `zod`
- **Backend / Data**: PostgreSQL 16+, Drizzle ORM, Better Auth (`organization`, `admin`, `accessControl`), `@casl/ability`
- **Documents / Files / Jobs**: `@react-pdf/renderer`, `exceljs`, `papaparse`, `qrcode.react`, `@aws-sdk/client-s3`, `pg-boss`, `nodemailer`, `@react-email/components`, `ldapts`
- **Tooling / QA**: Biome, Vitest, Playwright, Docker Compose

---

## Documentation Suite

| Document | Purpose |
| :--- | :--- |
| `PRD-ITASSETAPP.md` | Product requirements, RBAC, PostgreSQL Data Dictionary, state machines & roadmap |
| `DESIGN-ITASSETAPP.md` | Color tokens, typography, app shell, and standardized `shadcn/ui` patterns |
| `ARCHITECTURE-ITASSETAPP.md` | Modular monolith layout, Module Registry, tenant scoping, PDF/S3/worker architecture |
| `AGENTS-ITASSETAPP.md` | Engineering guardrails, enum-free rules, and verification workflow |

---

## Quick Start (Local Development)

### 1. Prerequisites
- Node.js 20+
- Docker & Docker Compose (for PostgreSQL, MinIO S3, and Mailpit)

### 2. Start Infrastructure Services
```bash
cp .env.example .env
docker compose up -d postgres minio mailpit
```

### 3. Install Dependencies & Push Schema
```bash
npm install
npx drizzle-kit push
npm run db:seed
```

### 4. Run Development Server & Worker
```bash
# Terminal 1: Next.js app
npm run dev

# Terminal 2: pg-boss background worker
npm run worker:dev
```

Open `http://localhost:3000` (Mailpit inbox at `http://localhost:8025`, MinIO console at `http://localhost:9001`).

---

## Available Scripts

| Command | Description |
| :--- | :--- |
| `npm run dev` | Start Next.js development server |
| `npm run build` | Build production Next.js bundle |
| `npm run start` | Start production server |
| `npm run worker:dev` / `worker:start` | Run `pg-boss` background scheduler & queue worker |
| `npx drizzle-kit generate` / `push` | Generate or apply PostgreSQL migrations |
| `npm run db:seed` | Seed baseline roles, master categories, statuses, and sample data |
| `npx biome check --write .` | Lint & format codebase |
| `npm run test` | Run Vitest unit & integration suite |
| `npm run test:e2e` | Run Playwright E2E tests |
