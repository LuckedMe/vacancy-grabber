# Forgot Password Page Plan

**Spec:** `docs/superpowers/specs/2026-12-10-forgot-password-page-design.md`. Do not commit.

- [x] Task 1: reset token on `User` (hash only, 30 minutes, single use, active accounts with a chat), migration.
- [x] Task 2: `POST /api/auth/forgot-password` (captcha, 5 per hour per IP, same answer always); the lookup and
  Telegram message run in a queued command (3 per hour per account), so timing does not reveal accounts.
- [x] Task 3: `POST /api/auth/reset-password`, revokes refresh tokens.
- [x] Task 4: both pages, link from login.

## Review Focus

- A token used twice, expired, replaced, or belonging to an account deactivated since it was sent.
- Anything that tells a stranger whether an email is registered.
- Telegram down or not configured.
