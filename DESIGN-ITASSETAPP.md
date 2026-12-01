# DESIGN-ITASSETAPP.md — shadcn/ui Design System (Warm Paper & Ink Theme)

> **Creative Direction**: *"Warm Editorial Precision"* — Standard **shadcn/ui** admin dashboard ergonomics, typography density, and component architecture, styled with a calm **Warm Paper & Charcoal Ink** aesthetic (inspired by `anthropic.com` / Claude Console) instead of harsh pure-white or generic blue templates.

---

## 1. Design Principles

1. **shadcn/ui Ergonomics, Warm Paper Surfaces**: Keep crisp `shadcn/ui` admin panel proportions (compact DataTables, clear toolbars, `14px` UI copy, `13px` table rows) on top of warm ivory surfaces (`#faf9f5` / `#f5f4ed`) that reduce eye strain during all-day IT operations.
2. **Charcoal Primary + Clay Highlight Discipline**:
   - **Primary CTA (`--primary`)** uses **Charcoal Ink (`#141413` light / `#faf9f5` dark)** so primary actions (`Save`, `Checkout`, `Create Ticket`) feel crisp, high-contrast, and never clash with warning/error signals.
   - **Terracotta Clay (`#d97757`)** is reserved strictly as a subtle brand accent (active sidebar indicator, active tab underline, brand icon/highlight)—**never** used for warning/danger badges.
   - **Sky Focus Ring (`#6a9bcc`)** provides calm, unmistakable keyboard focus accessibility (`2px` `focus-visible` ring).
3. **1px Hairline Structure Over Heavy Shadows**: Define hierarchy using subtle `1px` warm stone borders (`#e8e6dc` / `#dedcd1`) and tonal surface steps (`#faf9f5` → `#f5f4ed` → `#f0eee6`) rather than heavy drop shadows.
4. **Full Native Dark Mode**: Every surface, chart, table, badge, and popover adapts to warm charcoal dark mode (`#141413` canvas, `#1c1b19` card, `#2c2b28` border).
5. **Accessible by Default (WCAG AA)**: Keyboard navigation, `>= 4.5:1` contrast, lining tabular numerals (`tabular-nums`), and clear `aria-label`s.

---

## 2. Color Tokens & `shadcn/ui` Tailwind v4 Variables

### 2.1 Brand, Surface & Neutral Palette
| Token | Light Mode | Dark Mode | Usage |
| :--- | :--- | :--- | :--- |
| `--background` (Canvas) | `#faf9f5` | `#141413` | Main workspace background |
| `--card` / `--popover` | `#ffffff` | `#1c1b19` | Primary cards, dialogs, dropdowns, data tables |
| `--secondary` / `--muted` | `#f5f4ed` | `#252421` | Subtle card surfaces, table headers, hover fills |
| `--accent` (Warm Hover) | `#f0eee6` | `#2d2c28` | Row hover, command palette highlight, pill fills |
| `--foreground` | `#141413` | `#faf9f5` | Primary headings, body text, KPI figures |
| `--muted-foreground` | `#5e5d59` | `#a6a49d` | Table headers, subtitles, helper descriptions |
| `--border` / `--input` | `#e8e6dc` | `#2f2e2a` | `1px` hairline card dividers, table lines, input strokes |
| `--primary` (Charcoal Ink) | `#141413` | `#faf9f5` | Primary CTA buttons (`+ New Asset`, `Submit`), active toggles |
| `--primary-foreground` | `#faf9f5` | `#141413` | Text/icons inside Primary buttons |
| `--brand-accent` (Clay) | `#d97757` | `#e08567` | Brand mark, active nav bar indicator, active tab underline |
| `--ring` (Sky Focus) | `#6a9bcc` | `#6a9bcc` | Keyboard `focus-visible` ring (`2px`) |

### 2.2 Ready-to-Use `globals.css` Tokens (`shadcn/ui` + Tailwind v4)
```css
:root {
  --radius: 0.5rem;
  --background: #faf9f5;
  --foreground: #141413;
  --card: #ffffff;
  --card-foreground: #141413;
  --popover: #ffffff;
  --popover-foreground: #141413;
  --primary: #141413;
  --primary-foreground: #faf9f5;
  --secondary: #f5f4ed;
  --secondary-foreground: #141413;
  --muted: #f5f4ed;
  --muted-foreground: #5e5d59;
  --accent: #f0eee6;
  --accent-foreground: #141413;
  --destructive: #c93b32;
  --destructive-foreground: #faf9f5;
  --border: #e8e6dc;
  --input: #dedcd1;
  --ring: #6a9bcc;
  --brand-accent: #d97757;
  --chart-1: #141413;
  --chart-2: #d97757;
  --chart-3: #6a9bcc;
  --chart-4: #788c5d;
  --chart-5: #c46686;
  --sidebar: #f5f4ed;
  --sidebar-foreground: #141413;
  --sidebar-primary: #141413;
  --sidebar-primary-foreground: #faf9f5;
  --sidebar-accent: #eae7dc;
  --sidebar-accent-foreground: #141413;
  --sidebar-border: #e8e6dc;
  --sidebar-ring: #6a9bcc;
}

.dark {
  --background: #141413;
  --foreground: #faf9f5;
  --card: #1c1b19;
  --card-foreground: #faf9f5;
  --popover: #1c1b19;
  --popover-foreground: #faf9f5;
  --primary: #faf9f5;
  --primary-foreground: #141413;
  --secondary: #252421;
  --secondary-foreground: #faf9f5;
  --muted: #252421;
  --muted-foreground: #a6a49d;
  --accent: #2d2c28;
  --accent-foreground: #faf9f5;
  --destructive: #e0554c;
  --destructive-foreground: #faf9f5;
  --border: #2f2e2a;
  --input: #3a3934;
  --ring: #6a9bcc;
  --brand-accent: #e08567;
  --chart-1: #faf9f5;
  --chart-2: #e08567;
  --chart-3: #6a9bcc;
  --chart-4: #8fa670;
  --chart-5: #d47a98;
  --sidebar: #181715;
  --sidebar-foreground: #faf9f5;
  --sidebar-primary: #faf9f5;
  --sidebar-primary-foreground: #141413;
  --sidebar-accent: #262522;
  --sidebar-accent-foreground: #faf9f5;
  --sidebar-border: #2f2e2a;
  --sidebar-ring: #6a9bcc;
}
```

### 2.3 Semantic Status Tokens & Mandatory Prefix Icon Rule
Every status, priority, SLA state, and warranty/aging badge **must render a `12px–14px` Lucide prefix icon** (`gap-1.5`, `statuses.icon` / semantic icon) before its label—never a plain text-only or dot-only pill. Muted earthy/clear tones harmonize with Warm Paper surfaces while preserving instant operational legibility:

| Semantic Key | Light Badge (`bg` / `text` / `border`) | Dark Badge (`bg` / `text` / `border`) | Typical Domain Usage |
| :--- | :--- | :--- | :--- |
| `emerald` / `olive` | `#eef5ec` / `#2f5d31` / `#c9dfc4` | `rgba(120,140,93,0.18)` / `#a8c686` / `#3f4d30` | Ready to Deploy, In Stock, Fulfilled, Completed, Approved |
| `blue` / `sky` | `#eef4fb` / `#184f95` / `#cde2fb` | `rgba(106,155,204,0.18)` / `#90c3f6` / `#2c4966` | Deployed, In Progress, Open, Released |
| `amber` / `oat` | `#fdf6e7` / `#8a5200` / `#f0dcb4` | `rgba(217,119,87,0.18)` / `#f3b37a` / `#5c3f24` | In Repair, Pending (Paused), Low Stock, Expiring Soon |
| `rose` / `crimson` | `#fceeed` / `#a3241d` / `#f3c9c5` | `rgba(224,85,76,0.18)` / `#f6938c` / `#5d2b27` | Broken, Out of Stock, SLA Breached, Rejected, Destructive |
| `purple` / `fig` | `#f5eff8` / `#6b2d6c` / `#e3cde5` | `rgba(196,102,134,0.18)` / `#e39cb4` / `#573041` | Borrowed / Loaner, In Review |
| `slate` / `stone` | `#f0eee6` / `#4d4c48` / `#dedcd1` | `rgba(166,164,157,0.14)` / `#c4c2ba` / `#383733` | Draft, Retired, Closed, Cancelled |

---

## 3. shadcn/ui Admin Typography & Shape Scale

Keep **standard shadcn/ui admin dashboard typography** (compact, high-scanability sans-serif + monospace; avoid oversized marketing headings or serif body copy):

- **UI Sans Font**: `Plus Jakarta Sans` or `Inter` (`next/font/google`, `font-sans`, with `font-feature-settings: "cv02", "cv03", "cv04", "cv11"`).
- **Monospace Font**: `JetBrains Mono` (`font-mono tabular-nums`) for `asset_tag`, `serial_number`, ticket `#REQ-...`, cost/depreciation figures, and SLA timers.
- **Optional Serif Accent**: `Newsreader` *only* for Knowledge Base article reader titles if desired—never inside DataTables, forms, or dashboards.

| Role | Size / Line Height | Weight | Usage |
| :--- | :--- | :--- | :--- |
| **KPI Metric** | `28px` / `34px` | `700` (Bold) | Dashboard stat card numbers (`tabular-nums`) |
| **Page Title** | `20px` / `28px` | `600` (SemiBold) | Top workspace header (`tracking-tight`) |
| **Card / Dialog Title** | `16px` / `24px` | `600` (SemiBold) | Card headers, modal/sheet titles |
| **Body / Form Control** | `14px` / `20px` | `400` / `500` | Form labels, inputs, descriptions |
| **Table Cell / Meta** | `13px` / `18px` | `400` / `500` | Dense DataTable rows, metadata lists |
| **Badge / Column Head** | `12px` / `16px` | `500` / `600` | Status pills, `uppercase tracking-wider` table headers |

- **Radius**: `rounded-md` (`6px`) for badges/small controls, `rounded-lg` (`8px`) for buttons/inputs, `rounded-xl` (`12px`) for cards/tables/dialogs (`1px solid var(--border)`).
- **Spacing**: Strict `4px` / `8px` grid (`p-4 md:p-6` main canvas, `gap-4 md:gap-5` grid gaps).

---

## 4. App Shell & Navigation Layout (`shadcn/ui` `<SidebarProvider>`)

```text
┌───────────────────────────────────────────────────────────────────────────────┐
│ STICKY HEADER (h-14, bg-background/85 backdrop-blur, border-b border-border)  │
│ [SidebarTrigger] [Breadcrumb / Company Switcher]  [Cmd+K] [Theme] [Bell] [Me] │
├─────────────────────┬─────────────────────────────────────────────────────────┤
│ SIDEBAR (w-[260px]  │ MAIN CONTENT (p-4 md:p-6, max-w-[1600px] mx-auto)       │
│  / icon 56px,       │                                                         │
│  bg-sidebar)        │  1. PageHeader (Title, Subtitle, Primary/Export CTA)    │
│ - Org Logo & Name   │  2. SummaryTabs (KPI filter tabs with count badges)     │
│ - Active item has   │  3. BulkActionBar (sticky when selectedRows.length > 0) │
│   2px clay bar +    │  4. Main Surface Card (bg-card, border, rounded-xl):    │
│   warm tint fill    │     - Toolbar (Search, Quick Filters, Advanced Sheet)   │
│ - Grouped Sections: │     - <DataTable /> (@tanstack/react-table)             │
│   • Overview        │     - Pagination Footer (10/25/50/100/250 rows)         │
│   • IT Assets       │                                                         │
│   • Inventory       │                                                         │
│   • Service Desk    │                                                         │
│   • Master Data     │                                                         │
│   • Administration  │                                                         │
└─────────────────────┴─────────────────────────────────────────────────────────┘
```

### Navigation Rules
- **Permission-Synchronized Sidebar**: Sidebar items derive from the exact same CASL/RBAC permission checks as routes—never render a link that yields `403`.
- **Global Command Palette (`Cmd+K` / `Ctrl+K`)**: Styled with warm paper/charcoal `<CommandDialog>` querying registered Search Providers (`Assets`, `Tickets`, `Projects`, `Users`, `KB`).

---

## 5. Standardized `shadcn/ui` Component Patterns

### 5.1 List / CRUD Page Pattern
- **No Decorative Stat Cards Rule**: Index/List pages must **never** render separate KPI Stat Cards above the table (Stat Cards belong exclusively on Dashboards). All segment counts live inside **`<SummaryPillTabs>`** within the single **Unified Table Card**.
- **Outside Card**: `<PageHeader>`, `<Toast / Alert>`, and `<BulkActionBar>` sit above the Unified Table Card.
- **Inside Unified Table Card (`bg-card border rounded-xl`)**:
  1. **`<SummaryPillTabs>`**: Scrollable horizontal `<Tabs>` synced to `?tab=...` via `nuqs`, active tab accented with `2px` `--brand-accent` (`#d97757`) underline and count badges from a single SQL `COUNT(*) FILTER (WHERE ...)` query.
  2. **`<DataTableToolbar>`**: Left = debounced `<SearchInput>` + `<FilterPopover>`/`<FilterSheet>` (with active filter count badge); Right = secondary utilities (`Loan Form`, `Import`, `Export Excel`) + primary `+ New ...` (`variant="default"`, Charcoal `#141413` / `#faf9f5`).
  3. **`<DataTable>`**: `@tanstack/react-table` with permission-gated checkbox column (only shown if bulk actions are permitted), `<SortableColumnHeader>`, `1px` horizontal hairline row dividers, `bg-muted/60` header row, subtle `hover:bg-accent/60`, column visibility toggle, `<DropdownMenu>` row actions, and `<EmptyState>`.
  4. **`<DataTablePagination>`**: `"Showing X–Y of Z"`, per-page selector (`10/25/50/100/250`), and page buttons.
- **`<BulkActionBar>`**: Warm tinted bar (`bg-secondary border`) visible when `selectedIds.length > 0` (`Export Selected`, `Bulk Delete` via `<AlertDialog>`, plus module-specific bulk actions).

### 5.2 Create / Edit Form Pattern
- **2-Column Asymmetric Layout**: `grid gap-6 xl:grid-cols-[minmax(0,1.75fr)_340px]`.
  - **Left Column**: Main form `<Card>` divided into clean sections via `1px` `<Separator />` hairlines (`react-hook-form` + `zod`).
  - **Right Column**: Sticky action/summary `<Card>` (`bg-secondary/50`) containing `Save`, `Save & Create Another`, `Save as Draft`, and `Cancel`.
- **Async Combobox (`<Popover>` + `<Command>`)**: Debounced server search for all FK pickers (`User`, `Asset`, `Product`, `Vendor`).

### 5.3 Detail & Operational Workflows
- **Hairline Metadata Key-Value Lists**: Inspired by Anthropic's clean metadata cards—pair left-aligned muted labels (`text-muted-foreground`) with right-aligned `font-medium` / `font-mono` values separated by `1px` `border-border` dividers inside Asset Detail, Ticket Inspector, and SLA sidebars.
- **Action Modals / Drawers**: `Checkout`, `Checkin`, `Start Maintenance`, `Mark Broken`, `Swap/Replace`, and `Transfer` open in `<Dialog>` / `<Sheet>` with immediate PDF download (`Handover BAST` / `Return BAST` / `Loan Form`).

### 5.4 Dashboard & Chart Pattern (`recharts` + `shadcn/ui Charts`)
- **Top KPI Row**: `grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4`, showing real SQL metric (`tabular-nums`), hairline card border, and period trend pill.
- **Analytics Row**: `<ChartContainer>` wrapping `recharts` using `--chart-1`..`--chart-5` (`#141413`, `#d97757`, `#6a9bcc`, `#788c5d`, `#c46686`) with `<ChartTooltip>` and `<Skeleton>` Suspense loading.
- **Empty State Policy**: Render clean empty states (`"No data recorded for this period"`) when zero records exist—never substitute dummy metrics.

---

## 6. Core CRUD Page Blueprint (Reference Implementation: IT Assets)

The **IT Assets** module defines the canonical component architecture reused across all other CRUD modules (`Tickets`, `Consumables`, `Components`, `Licenses`, `Kits`, `Projects`, `Users`, and `Master Data`).

### 6.1 Reusable Global Primitives (`src/components/crud/`)
- `<PageHeader />`: Breadcrumb, title, subtitle, optional back link.
- `<SummaryPillTabs />`: Horizontal scrollable pill tabs with SQL `FILTER` count badges + `?tab=` URL sync (`nuqs`).
- `<DataTableToolbar />` + `<FilterPopover />` / `<FilterSheet />`: Debounced search, multi-select `<AsyncCombobox />`, date range picker, active filter count badge, `Clear All`, `Apply`, and right-side CTA buttons.
- `<BulkActionBar />`: Sticky/inline bar shown when `selectedIds.length > 0` (`Export`, `Bulk Delete` via `<ConfirmDeleteDialog />`, plus module-specific slot).
- `<DataTable />` + `<SortableHeader />` + `<DataTablePagination />` + `<EmptyState />`.
- `<FormShell />` + `<FormActionPanel />` + `<CloneBanner />`: Asymmetric 2-column form layout (`1.75fr / 340px`) with sticky save/draft/cancel card.
- `<EntityHeaderCard />` + `<MetadataList />`: Entity hero card with monospace tag, status badges, operational action toolbar, and `1px` hairline key-value rows.

### 6.2 Asset Page Component Breakdown
1. **Index (`/assets`)**:
   - *Outside Card*: `<PageHeader />`, `<Toast />`, `<BulkActionBar />` (`Copies` input, `Bulk Checkout`, `Bulk Edit` dialog, `Print Labels`, `Loan Form PDF`, `Export Selected`, `Delete`).
   - *Unified Card*: `<SummaryPillTabs />` (`All`, `Added Today`, `Draft`, `Ready to Deploy`, `Deployed`, `In Repair`, `Broken`, `Retired`, `Sold / For Sale`, `Aged`), `<DataTableToolbar />` (Search + Multi-Filters: `Company`, `Status`, `Category`, `Product`, `Department`, `Location`, `Year`, `Aging`, `Created Date Range` + `Loan Form` / `Export Excel` / `+ Add Asset`), `<DataTable />` (Checkbox, `Asset Tag / Device`, `Hardware & Serial`, `Status`, `Notes`, `Assigned Holder`, `Age & Acquisition`, `Warranty`, `Actions` dropdown), and `<DataTablePagination />`.
2. **Create / Clone / Edit (`/assets/create`, `/assets/create?clone_from=id`, `/assets/[id]/edit`)**:
   - `<CloneBanner />` (when cloning; auto-focuses `Serial Number`).
   - Left Form Cards: *Identification & Assignment* (`Product`, `Status`, `Serial Number` + random generator, `Department`, `Location`), *Hardware & Software Specs* (`OS`, `Specification`, `Accessories`, `Notes`, `Components Stripped` switch), *Procurement & Depreciation* (`Vendor`, `Purchase Date`, `Release Date`, `Warranty Expiry`, `Purchase Cost`, `Depreciation`), and conditional *Disposal / Sale Details* (shown when terminal `Sold` status is selected).
   - Right Sticky `<FormActionPanel />`: `Save / Update`, `Save & Create Another`, `Save as Draft`, `Cancel`.
3. **Details (`/assets/[id]`)**:
   - Conditional `<ReplacementDueBanner />` when `age >= useful_life_years`.
   - `<EntityHeaderCard />` (`asset_tag` mono, status & warning badges, primary operational CTA `Check-out` / `Check-in` / `Complete Repair`, secondary `Maintenance`, `Edit`, `Clone`, `Print Label`, and `More` menu: `Transfer`, `Replace/Swap`, `Mark Broken`, `Retire`, `Delete`).
   - Left `1/3` Inspector: *Current / Last Holder* card, *Financial & Book Value* card, *Lifecycle & Warranty* card, and *QR Scan Label* card (`<QRCodeSVG />`).
   - Right `2/3` Segmented `<Tabs>`: `Specifications`, `Components`, `Movement & BAST`, `Maintenance`, `Tickets`, and `Asset Events`.
4. **Dialogs / Drawers**: `<ConfirmDeleteDialog />`, `<BulkEditDialog />`, `<LoanFormDialog />`, `<AssetCheckoutDialog />`, `<AssetCheckinDialog />`, `<BrokenDialog />`, `<RetireDialog />`.
