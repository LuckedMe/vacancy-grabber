# Verified Telegram linking

## Intent
Nobody can get another person's Telegram chat linked to their account by typing that person's username.

## Design (approved)
- Profile has **Connect Telegram**: `POST /api/profile/telegram-link` returns `https://t.me/<bot>?start=<code>`.
- The code works once and expires after 15 minutes; only its SHA-256 is stored.
- `/start <code>` in a private chat links that chat to the account, and unlinks it from any other account.
- A plain `/start` no longer links by username.
- Usernames entered on the profile are marked self-entered and never linked by username.
  Usernames entered by an admin are still linked by the admin save and by `app:telegram:link-users`.
- Chats that are already linked stay linked.

## Approaches
1. One-time bot link (chosen): proves control of both the account and the chat.
2. Keep username matching: no work, but anyone can claim any username.
