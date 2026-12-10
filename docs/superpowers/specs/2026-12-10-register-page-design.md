# Register page (`web.auth.register`)

## Intent

Anyone can sign up. Nobody can log in until an admin approves the account.

## Approaches

1. **Inactive plus a "waiting for approval" marker (chosen).** Sign-ups are easy to find in the admin; needs a migration.
2. **Just inactive.** No migration, but new sign-ups look like disabled accounts.

## Design

**Page** `/auth/register` (route `web.auth.register`), public; a logged-in user is redirected to the homepage.

```
First name        [              ]
Last name         [              ]
Email             [              ]
Password          [              ]
Repeat password   [              ]
[ Cloudflare Turnstile ]
                     [ Register ]
Already have an account? Log in
```

After submit: "Thanks! You can log in once your account is approved."

A **Register** item appears in the menu for logged-out visitors.

**API** `POST /api/auth/register`, public.

- Email: required, valid, not already used.
- Password: required, at least 8 characters, both fields equal.
- First and last name: optional.
- Turnstile token: required, verified with Cloudflare on the server.
- The account gets the regular user role only, is inactive and is marked pending. Any other fields sent are ignored.
- At most 5 attempts that pass the CAPTCHA per hour from one IP address.

**Cloudflare Turnstile**

- Settings `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY`.
- Development and tests use Cloudflare's public test keys.
- If the keys are empty, or Cloudflare cannot be reached, registration is refused with a message. It is never accepted unchecked.

**Approval**

- The admin user list can filter to accounts waiting for approval.
- Switching an account to Active approves it and removes the marker.
- Logging in with the right password before approval says the account is waiting for approval.
- Admins with a linked Telegram chat get a message about each new sign-up. A Telegram failure never fails the sign-up.

## Not included

Email confirmation (the app sends no email), password reset, social login, a message to the user when approved.

## Constraints

Follow the existing DDD layers and the page pattern used by the profile page.

## Change, 2026-12-10

The separate "waiting for approval" marker was removed on request: a sign-up is simply an inactive account. The admin
finds them with the **Active: no** filter, and logging in to any inactive account (with the right password) says it is
not active and has to be approved.
