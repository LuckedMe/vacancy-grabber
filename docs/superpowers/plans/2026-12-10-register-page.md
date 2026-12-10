# Register Page Plan

**Spec:** `docs/superpowers/specs/2026-12-10-register-page-design.md`. Do not commit.

- [x] Task 1: pending sign-up. `User::signUp`, `pendingApproval` (cleared by `activate`), migration, `UserChecker` says "waiting for approval" only after the password is checked.
- [x] Task 2: `POST /api/auth/register` with `CaptchaVerifier` port (Turnstile; fake in tests) and a 5 per hour per IP limit.
- [x] Task 3: Telegram message to admins; admin list column and filter.
- [x] Task 4: `/auth/register` page, menu item, link from login.
