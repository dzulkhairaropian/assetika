# Authentication UI audit

## Scope and reference

Reviewed the authentication views against the bundled TailAdmin sign-in/sign-up demo in `docs/tailadmin-free-tailwind-dashboard-template-main/src/`. Retained its split layout, navy brand panel, grid decoration, primary indigo action, and Outfit typography. Changes apply to sign-in, registration, password recovery, password reset, and the shared authentication shell.

## Changes

- Restore a full 448px form measure on desktop, with mobile gutters and content-driven page height.
- Share field and submit components to keep labels, errors, password visibility, and pending states consistent.
- Use 44px password controls, visible keyboard focus, native password types before JavaScript loads, autocomplete, and 16px mobile input text.
- Associate validation messages with fields and expose invalid states. Preserve the remember-me selection after validation.
- Show reset-link failures above the form with a recovery link; previously errors for the hidden email field were invisible.
- Validate registration password confirmation on the server and explain the minimum length beside new-password fields.
- Keep Microsoft sign-in visible and disabled, with a persistent English explanation. No SSO integration is implemented.
- Keep status messages visible until dismissed, and provide pending feedback with duplicate-submit prevention.
- Improve logo contrast using its original artwork on a white background, expose theme switching on mobile, and remove a head-script access to `document.body` before it exists.
- Give each active auth page its own document title and remove the inaccurate debug-only registration notice: the current registration route accepts new accounts.

## Remaining limitations

- Two-factor setup, challenge, and recovery-code views are static mockups without routes or a working backend. They must not be presented as active account protection.
- The inactive-account mockup contains a placeholder support email. Actual inactive-account handling redirects to sign-in with an email-field error.
- Public registration remains enabled as before. Changing account provisioning policy needs a separate product decision.
- Password-reset email delivery and Microsoft SSO were not exercised against external services.

## Verification

- Laravel Pint completed.
- Full suite: 65 tests passed, including seven auth regressions covering page rendering, reset-error presentation, and password confirmation.
- Vite production build passed; the existing large JavaScript chunk warning remains.
- Browser checks: desktop split layout, 375px sign-in with the Microsoft button, recovery navigation, light/dark theme switching, and password-visibility state.
