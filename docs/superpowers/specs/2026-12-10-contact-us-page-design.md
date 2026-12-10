# Contact us page: design

## Intent

Anyone, logged in or not, can send a message from the site. Admins and supervisors get it in Telegram.

## Approaches

1. Save each message, list it in admin, and notify by Telegram. Nothing gets lost; needs a table and an admin page.
2. **Telegram only (chosen by the user).** Much less code; a message exists only in the Telegram chats.

## Design

- Page `/contact-us`, route `web.contact_us`, public. API `POST /api/contact-us`, public.
- Required fields: name (max 100), email (valid, max 180), message (max 2000, so it fits in one Telegram message). Name and email are prefilled for a logged-in user and can be edited.
- Optional field: Telegram username (`name`, `@name` or a `t.me/name` link), prefilled from the profile; shown as a `Telegram: @name` line under "From".
- Cloudflare Turnstile, checked on the server with the existing `CaptchaVerifier`.
- Rate limit: 5 messages per hour per IP.
- Recipients: every active admin and supervisor with Telegram connected (`findAllAdminsWithTelegramChat()`).
- Telegram text, plain (no markup):

  ```
  Contact us message
  From: <name> <<email>>

  <message>
  ```

- Sent during the request, not through the queue, so the visitor learns the result. Delivered to at least one person: success, the form is replaced by a thank-you text. Delivered to nobody (bot off, no recipients, Telegram down): an error, and the typed text stays in the form. Each failed send is logged.
- "Contact us" link on the homepage and the login page.

## Non-goals

No storage, no admin page, no email, no reply from inside the app.

## Left to the builder

File layout (follow the sign-up feature), wording of labels and errors, tests, README line.
