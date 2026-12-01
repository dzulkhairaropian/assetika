# DESIGN-ITASSETAPP.md — Enterprise UI & shadcn/ui Design System

> **Creative North Star**: *"The Precision IT Operations Console"* — High-density, high-scanability enterprise interface built on **Next.js App Router + Tailwind CSS v4 + shadcn/ui**, optimized for rapid ITAM & ITSM triage with full native Light/Dark mode.

---

## 1. Design Principles

1. **Single Primary Accent Rule**: Electric Indigo (`#465fff`) is reserved strictly for primary CTAs, active navigation states, selected tabs, and focus rings. Status signals use semantic colors exclusively.
2. **Data Density Over Decoration**: Prioritize clean tabular alignment, clear typographic hierarchy, and monospace tags (`asset_tag`, `request_id`, `serial_number`) over ornamental shadows or gradients.
3. **Full Native Dark Mode**: Every component, chart, table, and modal must use CSS variables and semantic tokens (`bg-background`, `bg-card`, `text-foreground`, `border-border`) so Light and Dark modes work identically.
4. **Accessible by Default (WCAG AA)**: Keyboard navigation, visible focus rings, proper `aria-label`s, and `>= 4.5:1` text contrast across all badges and muted labels.

---

## 2. Color Tokens & Tailwind v4 CSS Variables

### 2.1 Brand & Surface Palette
| Token | Light Mode | Dark Mode | Usage |
| :--- | :--- | :--- | :--- |
| `--primary` (Electric Indigo) | `#465fff` | `#465fff` | Primary buttons, active sidebar items, active tab underline, focus ring |
| `--primary-hover` | `#3641f5` | `#5b73ff` | Hover state for primary actions |
| `--primary-soft` | `#f0f2ff` | `rgba(70, 95, 255, 0.14)` | Selected table rows, active nav pill tint |
| `--background` (Canvas) | `#f9fafb` | `#0c111d` | Main application canvas |
| `--card` (Surface) | `#ffffff` | `#161f30` | Cards, data tables, sidebar, sheets, dialogs |
| `--muted` | `#f2f4f7` | `#1e293b` | Table header background, subtle input fills |
| `--foreground` | `#101828` | `#f8fafc` | Primary headings, body text, KPI numbers |
| `--muted-foreground` | `#667085` | `#94a3b8` | Subtitles, column headers, helper text |
| `--border` | `#e4e7ec` | `#293548` | Card borders, table dividers, input outlines |

### 2.2 Semantic Status Tokens (Driven by `statuses.color` & `priorities.color`)
| Semantic Key | Light Badge (`bg` / `text`) | Dark Badge (`bg` / `text`) | Typical Domain Usage |
| :--- | :--- | :--- | :--- |
| `emerald` (Success) | `#ecfdf3` / `#027a48` | `rgba(18,183,106,0.15)` / `#32d583` | Ready to Deploy, In Stock, Fulfilled, Completed, Approved |
| `blue` (Info / Active) | `#eff8ff` / `#175cd3` | `rgba(59,130,246,0.15)` / `#60a5fa` | Deployed, In Progress, Open, Released |
| `amber` (Warning) | `#fffaeb` / `#b54708` | `rgba(247,144,9,0.15)` / `#fdb022` | In Repair, Pending (Paused), Low Stock, Expiring Soon |
| `rose` (Danger) | `#fef3f2` / `#b42318` | `rgba(240,68,56,0.15)` / `#f97066` | Broken, Out of Stock, SLA Breached, Rejected, Destructive CTA |
| `purple` (Loan / Review) | `#f4f3ff` / `#5925dc` | `rgba(139,92,246,0.15)` / `#a78bfa` | Borrowed / Loaner, In Review |
| `slate` (Neutral) | `#f2f4f7` / `#344054` | `rgba(148,163,184,0.15)` / `#cbd5e1` | Draft, Retired, Closed, Cancelled |

---

## 3. Typography & Shape Scale

- **UI Font**: `Outfit` (Google Font / `next/font/google`) with `sans-serif` fallback.
- **Monospace Font**: `JetBrains Mono` / `ui-monospace` (`font-mono tabular-nums`) for `asset_tag`, `serial_number`, ticket `#REQ-...`, currency amounts, and durations.

| Style | Size / Line Height | Weight | Usage |
| :--- | :--- | :--- | :--- |
| **KPI Metric** | `30px` / `38px` | `700` (Bold) | Dashboard stat card numbers (`tabular-nums`) |
| **Page Title** | `22px` / `30px` | `600` (SemiBold) | Top page header |
| **Card / Section Title** | `16px` / `24px` | `600` (SemiBold) | Card headers, modal/sheet titles |
| **Body / Input** | `14px` / `20px` | `400` / `500` | Form labels, descriptions, primary copy |
| **Table Cell / Compact** | `13px` / `18px` | `400` / `500` | Dense table rows, metadata lists |
| **Badge / Column Header** | `11px` / `16px` | `600` | Status pills, uppercase tracking table headers |

- **Radius**: `rounded-lg` (`8px`) for buttons/inputs, `rounded-xl` (`12px`) for cards/tables, `rounded-2xl` (`16px`) for dialogs/drawers, `rounded-full` for status pills.
- **Spacing**: Strict `4px` / `8px` grid (`p-4 md:p-6` page padding, `gap-4 md:gap-6` layout grid).

---

## 4. App Shell & Navigation Layout

```text
┌───────────────────────────────────────────────────────────────────────────────┐
│ STICKY HEADER (h-16, backdrop-blur, border-b)                                 │
│ [Sidebar Trigger] [Org/Company Switcher]   [Cmd+K Search] [Theme] [Bell] [Me] │
├─────────────────────┬─────────────────────────────────────────────────────────┤
│ SIDEBAR (w-[280px]  │ MAIN CONTENT (p-4 md:p-6, max-w-[1600px] mx-auto)       │
│  / collapsed 72px)  │                                                         │
│ - Brand & Version   │  1. PageHeader (Breadcrumb, Title, Primary/Export CTA)  │
│ - Role-Filtered Nav │  2. SummaryTabs (KPI filter tabs with count badges)     │
│ - Grouped Sections: │  3. BulkActionBar (sticky when selectedRows.length > 0) │
│   • Overview        │  4. Card Wrapper:                                       │
│   • IT Assets       │     - Toolbar (Search, Quick Filters, Advanced Sheet)   │
│   • Inventory       │     - <DataTable /> (@tanstack/react-table)             │
│   • Service Desk    │     - Pagination Footer (10/25/50/100/250 rows)         │
│   • Master Data     │                                                         │
│   • Administration  │                                                         │
└─────────────────────┴─────────────────────────────────────────────────────────┘
```

### Mandatory Navigation Rules
- **Permission-Synchronized Sidebar**: Sidebar items must derive from the exact same CASL/RBAC permission checks as routes—never render a link that yields `403`.
- **Global Command Palette (`Cmd+K` / `Ctrl+K`)**: Powered by `cmdk` + registered Search Providers (`Assets` by tag/serial, `Tickets` by `#REQ-...`, `Users`, `Projects`, `KB Articles`).

---

## 5. Standardized shadcn/ui Component Patterns

### 5.1 List / CRUD Page Pattern
1. **`<PageHeader>`**: Breadcrumb + Title + Subtitle on left; `Export` / `Import` (`variant="outline"`) + primary `+ New ...` (`bg-primary`) on right.
2. **`<SummaryTabs>`**: `<Tabs>` synced to `?tab=...` via `nuqs`, displaying counts fetched in a single SQL `COUNT(*) FILTER (WHERE ...)` query.
3. **`<FilterBar>` + `<AdvancedFilterSheet>`**: Instant debounced search input, inline quick `<Select>` / `<AsyncCombobox>` filters, plus slide-over `<Sheet>` for date ranges, multi-selects, and aging filters, with active filter count badge and `Clear all`.
4. **`<BulkActionBar>`**: Floating/inline action bar visible when `selectedIds.length > 0` (`Bulk Edit`, `Bulk Checkout`, `Print Labels`, `Delete Selected` with `<AlertDialog>` confirmation).
5. **`<DataTable>`**: Server-side sorting & pagination (`@tanstack/react-table`), column visibility dropdown, sticky action column (`<DropdownMenu>`), and clean `<EmptyState>` with CTA when zero records match.

### 5.2 Create / Edit Form Pattern
- **2-Column Asymmetric Layout**: `grid gap-6 xl:grid-cols-[minmax(0,1.75fr)_360px]`.
  - **Left Column**: Main form `<Card>` grouped into clear `<Separator>` sections using `react-hook-form` + `zod`.
  - **Right Column**: Sticky summary/action `<Card>` with `Save`, `Save & Create Another`, `Save as Draft` (where applicable), and `Cancel`.
- **Async Combobox (`<Popover>` + `<Command>`)**: Never preload thousands of users/assets/products into HTML `<select>` options; use debounced async search Comboboxes for all FK pickers.

### 5.3 Detail & Operational Workflows
- **Tabs + Timeline**: Asset, Ticket, and Project detail pages use `<Tabs>` (`Overview`, `History / Events`, `Checkouts / BAST`, `Maintenance`, `Attachments / Comments`).
- **Action Modals / Drawers**: Operational flows (`Checkout`, `Checkin`, `Start Maintenance`, `Mark Broken`, `Swap/Replace`, `Transfer`) open in `<Dialog>` or `<Sheet>` with inline validation and immediate PDF download (`Handover BAST` / `Return BAST` / `Loan Form`).

### 5.4 Dashboard & Chart Pattern (`recharts` + `shadcn/ui Charts`)
- **Top KPI Row**: `grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4`, showing real SQL metric, `tabular-nums`, and period trend pill.
- **Analytics Row**: `<ChartContainer>` wrapping `recharts` (`AreaChart`, `BarChart`, `PieChart` donut) with `<ChartTooltip>` and `<Skeleton>` Suspense boundaries.
- **Empty State Policy**: If a company has zero records for a period, render a clear empty chart state (`"No data recorded for this period"`)—never substitute fake or hardcoded data.
