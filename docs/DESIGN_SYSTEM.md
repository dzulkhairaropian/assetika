# Assetika Design System

This is the shared design guide for Assetika. Use it when creating or reviewing a Blade page. The [IT Dashboard](../resources/views/pages/dashboard/it-assets.blade.php) is the first reference implementation. Other modules adopt these patterns as they are updated. Keep all interface copy in English.

## Inspect the running components

Sign in as an IT Admin or Super Admin and open **System Administration → Design System** or **System Settings → Design System Preview**. The named route is `settings.design-system` at `/settings/design-system`.

| Page | What to check |
| --- | --- |
| Foundations | Current brand ramp, status colors, measured font sizes, spacing, corners and shadows |
| Components | Button sizes and states, input validation, select, dialog, alerts and badges |
| Data Display | Responsive inventory rows, working pagination and empty states using sample data |

The theme switch uses the existing browser preference. The sample controls do not submit inventory or settings changes. To change the organization’s brand, save the primary color in System Settings.

## Typography

Use **Outfit** for the shell, content, controls and charts. Use **JetBrains Mono** for asset tags, serial numbers and other identifiers. The [local WOFF2 files and licenses](../resources/fonts/) come from Fontsource Variable 5.3.1. Keep the paths in [design-system.css](../resources/css/design-system.css) relative to the stylesheet so Vite bundles the fonts for intranet and production builds.

| Role | Size / line height | Weight | Shared class |
| --- | --- | --- | --- |
| KPI on desktop | 30 / 38 px | 700 | `ui-metric` |
| KPI below 640 px | 24 / 32 px | 700 | `ui-metric` |
| Page title | 24 / 32 px | 600 | `ui-page-title` |
| Panel or chart title | 18 / 28 px | 600 | `ui-title` |
| Body, table values and descriptions | 14 / 20 px | 400 | `text-theme-sm`, `ui-muted` |
| Navigation, field labels and buttons | 14 / 20 px | 500 | `text-theme-sm font-medium`, `ui-label` |
| Table headings and status badges | 12 / 18 px | 500 | `text-theme-xs font-medium` |
| Secondary information and helper text | 12 / 18 px | 400 | `ui-meta` |
| Identifiers | 12 / 18 px | 500 | `font-mono text-theme-xs font-medium` |

Use spacing and column placement to improve density. Preserve readable primary text, full identifiers and access to long values. Use tabular numerals for aligned quantities. The preview measures size, line height and weight from rendered examples.

## Theme and layout

The [Tailwind theme](../resources/css/app.css) defines the palette, type scale, breakpoints and shadows. [Shared styles](../resources/css/design-system.css) define component roles. Keep component recipes there or in the matching Blade component. Limit page CSS to layout and behavior specific to that page.

| Purpose | Tokens and behavior |
| --- | --- |
| Primary action | `bg-brand-500 text-on-brand hover:bg-brand-hover`. The default is `#465fff`. |
| Links and selection | `text-brand-600 dark:text-brand-400` on neutral surfaces |
| Status | Success for ready or complete, warning for expiring or in service, error for overdue or failed, blue-light for information. Include a text label. |
| Surface | Gray 50 canvas and white panels in light mode. Gray 950 canvas and white at 3% opacity for panels in dark mode. |
| Borders and elevation | Gray 200 / gray 800 borders, `shadow-theme-xs` for controls and `shadow-theme-xl` for dialogs |
| Corners | `rounded-control` 8 px, `rounded-panel` 16 px, `rounded-3xl` 24 px for dialogs, `rounded-full` for badges |
| Spacing | Use the 4 px scale. Allow 8–12 px between controls, 16–24 px between sections and 20–24 px inside panels. |

[BrandPalette](../app/Support/BrandPalette.php) calculates readable foregrounds and hover colors. [The theme component](../resources/views/components/brand-theme.blade.php) publishes the saved palette. Read `brandColor()` from `resources/js/brand.js` for canvas charts or `AppSetting::get('brand_color')` for server-side colors. Reuse Chart.js font defaults.

The shell uses a sticky header and a 290 px sidebar that collapses to 90 px at desktop sizes. Below 1280 px use the mobile drawer. Keep `p-4 md:p-6` on the main container and avoid adding a second page gutter. Use `ui-panel` for the surface and `ui-panel-body` for its padding.

## Component usage

| Component | Behavior |
| --- | --- |
| `x-ui.button` | Native button by default. Pass `href` for navigation or `type="submit"` for a form. Variants are primary, outline, secondary and danger. Sizes are sm, md and lg. Default height is 44 px. |
| `x-ui.input` | Supply a visible label or an accessible name. Pass `hint` or `error` for a linked description. Use `type="select"` with option children. |
| `x-ui.badge` | Light or solid treatment. Pass a semantic color or validated status hex. Use a visible status name. |
| `x-ui.alert` | Use success, info, warning or error. Set `:auto-close="false"` for information that must remain visible. |
| `x-ui.modal` | Give the dialog a specific `label`. Listen for a unique Alpine event and set `open = true`. Close with Escape, the close button or `open = false`. |
| `x-ui.table` | Supply `caption` and `columns`. Use `asset-identity` on the main cell and matching `data-label` attributes on mobile fields. The `compact` option leaves cell padding to the host. |
| `x-common.table-pagination` | Pass a length-aware paginator. Preserve filters and reset the page when the page size changes. Validate supported sizes in the request handler. |
| `x-empty-state` | Supply a title, description and optional action. Inside a table pass the column count. Distinguish an empty inventory from a filter with no matches. |

```blade
<section class="ui-panel ui-panel-body">
    <h2 class="ui-title">Inventory</h2>
    <form class="mt-4 flex flex-wrap items-end gap-3" method="GET" action="{{ route('assets.index') }}">
        <div class="min-w-0 flex-1">
            <x-ui.input name="search" type="search" label="Search assets" :value="request('search')" />
        </div>
        <x-ui.button type="submit">Search</x-ui.button>
    </form>
</section>
```

## Page references

| Page | Local TailAdmin demo | Assetika conventions |
| --- | --- | --- |
| Dashboard | [Analytics](tailadmin-demo/analytics.html), [eCommerce](tailadmin-demo/index.html) | Lead with metrics, exceptions and trends. Keep filters, time ranges, totals, chart legends and drill-downs consistent. Provide a data view for chart values. |
| List | [Data tables](tailadmin-demo/data-tables.html) | Group tabs, search, filters and actions with the table. Keep selection actions and pagination in context. |
| Create and edit | [Form layout](tailadmin-demo/form-layout.html) | Group related fields, keep labels visible and preserve validation and dependent selections. Stack side panels on mobile. |
| Detail | [Profile](tailadmin-demo/profile.html) | Lead with identity and status, then related records, assignment history and authorized actions. |
| Authentication | [Sign in](tailadmin-demo/signin.html) | Preserve password manager support, Microsoft sign-in and recovery links. |
| Support | [Ticket reply](tailadmin-demo/support-ticket-reply.html) | Preserve conversation order, attachments, ticket details and reply permissions. |

Follow [CRUD conventions](CRUD_STANDARDIZATION.md) for filters and forms, and [architecture rules](ARCHITECTURE.md) for scope and permissions. Use real values, including zero and missing states. Do not change business logic to match a demo.

## Administration and operational pages

- Use `x-assets.page-header` for the page title, breadcrumb, description and optional actions. Use `x-common.page-breadcrumb` alone when the page needs custom feedback or navigation.
- Put `x-assets.list-toolbar` and `x-common.table-pagination` in the same `asset-surface`. Supply only the filters and sorts supported by the controller. Keep zero-valued filters such as inactive status when changing tabs.
- Use `asset-grid ui-table ui-directory` for responsive directories. Mark the primary cell with `asset-identity`. Add meaningful `data-label` values to secondary cells, `asset-wide` for long values, and `asset-row-menu` for a single `x-assets.row-actions` menu. Keep bulk checkboxes out of the empty state on small screens.
- Use `ui-table` for tables that keep their native layout. Both `ui-table` and `asset-grid` supply the full row hover color. Bind `aria-selected` on each selectable row to the same state as its checkbox. Keep cell backgrounds transparent and let sticky actions inherit the row color. Mark empty states and inline detail forms with `empty-row`.
- Use `asset-form` and `asset-panel` for edit screens. Place `x-common.form-actions` after the fields and enable the extra save action only when the controller supports `create_another`.
- See the Users directory for multiple roles and scoped selection. See the Roles editor for grouped checkboxes, partial selection and preserving values while filtering.

## Review before shipping

- Open the affected page in both themes and with a custom brand color. Check normal text contrast of at least 4.5 to 1 and visible keyboard focus.
- Check at 320, 375, 768, 1024, 1280 and 1440 px. Test long names and identifiers, enlarged text, and touch targets of at least 44 px for primary controls.
- Use Tab, Enter and Escape. Check dialog focus return, input descriptions, icon button names and reduced motion.
- Verify authorized and unauthorized roles, filter and pagination state, empty data, error feedback and links to details.
- Run `vendor/bin/pint`, `php artisan test` and `npm run build`. Keep this guide, the shared implementation and the live preview aligned when a rule changes.
