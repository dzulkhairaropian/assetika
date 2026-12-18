---
name: Assetika Design System
description: TailAdmin-based Enterprise Asset & Maintenance Management UI system
colors:
  primary: "#465fff"
  primary-hover: "#3641f5"
  neutral-bg: "#f9fafb"
  neutral-card: "#ffffff"
  neutral-text: "#101828"
  neutral-muted: "#667085"
  neutral-border: "#e4e7ec"
  success: "#12b76a"
  error: "#f04438"
  warning: "#f79009"
typography:
  display:
    fontFamily: "Outfit, sans-serif"
    fontSize: "30px"
    fontWeight: 700
    lineHeight: "38px"
  headline:
    fontFamily: "Outfit, sans-serif"
    fontSize: "24px"
    fontWeight: 600
    lineHeight: "32px"
  title:
    fontFamily: "Outfit, sans-serif"
    fontSize: "18px"
    fontWeight: 600
    lineHeight: "28px"
  body:
    fontFamily: "Outfit, sans-serif"
    fontSize: "14px"
    fontWeight: 400
    lineHeight: "20px"
  label:
    fontFamily: "Outfit, sans-serif"
    fontSize: "12px"
    fontWeight: 500
    lineHeight: "18px"
rounded:
  sm: "6px"
  md: "8px"
  lg: "16px"
  full: "9999px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "16px"
  lg: "24px"
  xl: "32px"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "#ffffff"
    rounded: "{rounded.md}"
    padding: "12px 16px"
  button-primary-hover:
    backgroundColor: "{colors.primary-hover}"
  card:
    backgroundColor: "{colors.neutral-card}"
    textColor: "{colors.neutral-text}"
    rounded: "{rounded.lg}"
    padding: "24px"
  input:
    backgroundColor: "{colors.neutral-card}"
    textColor: "{colors.neutral-text}"
    rounded: "{rounded.md}"
    padding: "10px 16px"
---

# Assetika visual reference

Use the [Design System guide](DESIGN_SYSTEM.md) for the current design rules, responsive sizes, Blade examples, page references and review checklist. This file keeps a compact, machine-readable snapshot of the default desktop theme. The selected company color and its accessible foreground override the defaults at runtime.

- [Theme tokens](../resources/css/app.css) define the Tailwind palette and typography.
- [Shared component styles](../resources/css/design-system.css) define panels, controls, tables and type roles.
- [IT Dashboard](../resources/views/pages/dashboard/it-assets.blade.php) demonstrates the first full application of the system.
- [Design System Preview](../resources/views/pages/settings/design-system.blade.php) uses the production Blade components. Open `/settings/design-system` from System Settings to inspect the rendered styles.

For page structure and filter behavior, follow the [CRUD guide](CRUD_STANDARDIZATION.md). Keep role checks, scope, hidden fields, business validations and drill-down links intact when adopting the design system.
