# Forgot Password Page Design

## Intent

Someone who forgot their password can set a new one without an admin, using a link the Telegram bot sends them.

## Approaches

1. Link by email. Works for everyone, but needs a mailer and an SMTP account, and the app has neither.
2. **Link by Telegram (chosen).** Nothing new to set up. Only works for accounts with a connected Telegram chat.
3. Ask an admin, who sets a new password by hand. Least to build, manual every time.

## What it does

**Ask for a link** — `/auth/forgot-password` (route `web.auth.forgot_password`, already exists as a placeholder).
Email, Cloudflare Turnstile, a send button. The answer is the same whether or not the email exists or has Telegram:
"If this account has Telegram connected, we sent a link there. No message? Ask an administrator."
The login page links here.

**Set a new password** — `/auth/reset-password`, opened from the Telegram message.
New password twice, at least 8 characters. Then "Password changed" with a link to log in.

## Rules

- A link is sent only to an active account whose user connected Telegram themselves ("Connect Telegram" on the
  profile). A chat matched by username or typed in by an admin does not count: it may be somebody else's.
  Waiting-for-approval and deactivated accounts get nothing.
- It is sent even if the user switched vacancy notifications off.
- The link works once, for 30 minutes. A newer link replaces the older one. Only a hash of it is stored.
- At most 3 links per hour for one account and 5 requests per hour from one IP.
- Changing the password signs out other sessions by revoking their refresh tokens.
- A Telegram failure is logged and does not change what the page says.

## Not included

Email delivery, changing the password from the profile page, ending already issued access tokens (they still expire
on their own, after up to 7 days).

## Constraints

Follow the DDD layers and the register page pattern.
