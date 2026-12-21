# Contact us page: design

## Intent

Anyone, logged in or not, can send a message from the site. Admins and supervisors get it in Telegram, and a copy is kept in the CMS.

## Approaches

1. Save each message, list it in admin, and notify by Telegram. Nothing gets lost; needs a table and an admin page.
2. **Telegram only (chosen by the user).** Much less code; a message exists only in the Telegram chats.

Later the CMS took over the storage part of approach 1: each message is also posted to the CMS, which keeps it. Since 2026-12-21 the app stores each message too.

## Design

- **Page.** `/contact-us` is a CMS page (route `web.cms`, slug `contact-us`, rendered by `CmsController` with `web/cms/page.html.twig`). Its content, edited in the CMS, embeds the form as `<contact-us-form></contact-us-form>`. `RouteGenerator.contactUs()` builds the link.
- **Form component.** `assets/js/page/cms-page/cms-embed/contact-us-form/ContactUsForm.vue`, registered as an async component in the `cms-page` entry point. It has no props: on mount it reads the Turnstile site key and the logged-in user's name, email and Telegram username from the `data-turnstile-site-key` and `data-user-*` attributes that `page.html.twig` puts on `<cms-page>`. `CmsPage.vue` has several roots, so it sets `inheritAttrs: false` and binds `$attrs` on its sheets explicitly.
- **API.** `POST /api/cms/contact-us`, route `api.cms.contact_us`, controller `Presentation/Shared/Controller/Api/Cms/ContactUsController.php`, request `Presentation/Shared/ControllerRequest/ContactUsRequest.php`. Public through the `^/api/cms` access rule.
- **Required fields:** name (trimmed, tags stripped, max 100), email (trimmed, valid, max 180), message (trimmed, max 2000, so it fits in one Telegram message). Name and email are prefilled for a logged-in user and can be edited.
- **Optional field:** Telegram username (`name`, `@name` or a `t.me/name` link), prefilled from the profile; shown as a `Telegram: @name` line under "From".
- Cloudflare Turnstile, checked on the server with the existing `CaptchaVerifier`.
- **Rate limits:** 15 messages per hour per IP that passed the CAPTCHA (limiter `contact_us`, answered with 422). On top of it, every request to the API counts, before the CAPTCHA and validation: 30 per hour per IP by default (`RATE_LIMIT_CONTACT_US_MAX_REQUESTS`, `RATE_LIMIT_CONTACT_US_INTERVAL`, limiter `contact_us_request`, checked in `ContactUsRequestLimiterSubscriber`), answered with 429 and `Retry-After`.
- **Recipients:** every active admin and supervisor with Telegram connected (`findAllAdminsWithTelegramChat()`).
- **Telegram text,** plain (no markup):

  ```
  Contact us message
  From: <name> <<email>>
  Telegram: @<username>      (only when given)
  Conversation: <DEFAULT_URI>/admin/user-conversation/<id>/show

  <message>
  ```

- **Delivery.** Telegram is sent during the request, not through the queue, so the visitor learns the result. Delivered to at least one person: success, the form is replaced by a thank-you text. Delivered to nobody (bot off, no recipients, Telegram down): an error, and the typed text stays in the form. Each failed send is logged.
- **CMS copy.** After a successful Telegram send, `PostContactCommand` is dispatched to the async queue; `PostContactHandler` posts name, email, Telegram username and message to the CMS contacts API and throws on a CMS error, so the worker retries.
- **Links:** "Contact us" on the homepage, the login page and in the app header.

## Non-goals

No email. (Storage, an admin page and replies were added later, see [user messages](2026-12-21-user-messages-design.md).)

## History

- 2026-12-10: first version, a standalone Vue page `/contact-us` (`web.contact_us`, `ContactUsPage.vue`) and `POST /api/contact-us` (`api.contact_us`) in the User module; 5 messages per hour.
- Later: Telegram username field; CMS copy through `PostContactCommand`; limit raised to 15 per hour.
- 2026-12-12: the page became a CMS page with an embedded `ContactUsForm`; the standalone controller, template and `contact-us-page` assets were removed; the API moved to `/api/cms/contact-us` (`api.cms.contact_us`) in `Presentation/Shared`.

## Left to the builder

Wording of labels and errors, tests, README line.
- 2026-12-21: messages are stored before Telegram, in one conversation per logged-in user, with an admin thread and replies through the bot: [user messages design](2026-12-21-user-messages-design.md).
