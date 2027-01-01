# Telegram webhook (luzrain/telegram-bot-bundle)

Notes on how the bot receives messages. Outgoing notifications are described in `telegram-notifications.md`.

## Bundle overview

- Package: `luzrain/telegram-bot-bundle` ^2.3 (Symfony bundle over `luzrain/telegram-bot-api`), needs PHP >= 8.2.
- Needs a PSR-18 HTTP client and PSR-17 factories. `nyholm/psr7` is installed; its factory is registered for
  autowiring in `config/packages/nyholm_psr7.yaml`.
- Registered in `config/bundles.php`; config in `config/packages/telegram_bot.yaml`.
- Updates can be received by webhook (recommended, production) or by a polling daemon (dev).
- Handlers are controllers with `#[OnCommand('/start')]` (extend `TelegramCommand`) or `#[OnEvent(Event\Message::class)]`.
- Commands: `telegram:webhook:update|info|delete`, `telegram:polling:start`, `telegram:button:update|delete`.
- Full option list: `bin/console config:dump-reference telegram_bot`.

## What was added

| File | Purpose |
|------|---------|
| `config/packages/telegram_bot.yaml` | token + `webhook.url` + `webhook.secret_token` from env |
| `config/routes/telegram_bot.yaml` | `POST /telegram/webhook` -> `telegram_bot.webhook_controller` |
| `config/packages/security.yaml` | `^/telegram/webhook` is `PUBLIC_ACCESS` (Telegram has no session) |
| `.env`, `.env.prod.dist` | `TELEGRAM_WEBHOOK_URL`, `TELEGRAM_WEBHOOK_SECRET` |

The bundle and `TelegramNotifier` share one token, `TELEGRAM_API_TOKEN` (renamed from `TELEGRAM_BOT_TOKEN`).

## Setup

1. Pick a secret: `openssl rand -hex 32` -> `TELEGRAM_WEBHOOK_SECRET` (only `A-Z a-z 0-9 _ -`, 1-256 chars).
2. Set `TELEGRAM_WEBHOOK_URL=https://<your-domain>/telegram/webhook` (must be public HTTPS, port 443/80/88/8443,
   valid certificate).
3. Register it in Telegram:
   ```bash
   bin/console telegram:webhook:update
   bin/console telegram:webhook:info     # check url / last error
   ```
   Run `telegram:webhook:update` again after every change of the webhook or `allowed_updates` config
   (put it in the deploy script).
4. Remove: `bin/console telegram:webhook:delete` (also drops pending updates).

Webhook and `getUpdates` are mutually exclusive: while a webhook is set, `app:telegram:link-users` (which uses
`getUpdates`) gets no data; users link themselves with `/start` instead.

## Local development

Telegram cannot reach `localhost`: use a tunnel (`ngrok http 80`) and pass `--url`, or use polling instead:

```bash
bin/console telegram:webhook:update --url=https://<tunnel>/telegram/webhook
bin/console telegram:polling:start    # alternative, no public URL needed
```

single local command 
```bash 
php bin/console telegram:button:delete && php bin/console telegram:button:update && php bin/console telegram:polling:start
```

## /start handler

`src/Presentation/User/Telegram/StartCommandController.php` (`#[OnCommand('/start')]`, autowired like any class in `src/`):

- `/start <code>` in a private chat: links the chat to the account that issued the code with **Connect Telegram** on
  `/auth/profile` (`telegram.me/<bot>?start=<code>`). The code works once and expires after 15 minutes; the chat is removed
  from any other account.
- plain `/start`: only shows the menu. A matching Telegram username no longer links anything, because a username typed
  on the profile page proves nothing.

The bot name in the link comes from `TELEGRAM_BOT_USERNAME`, or from Telegram (`getMe`) when it is empty.
Apply the migration `Version20261210120000`.

## /share_phone handler

`src/Presentation/User/Telegram/SharePhoneCommandController.php`:

1. `/share_phone` (private chat, chat already linked from the profile page) replies with a one-time keyboard button
   **Share my phone** (`KeyboardButton(requestContact: true)`). Telegram asks the user to confirm sending.
2. A second handler (`#[OnEvent(Event\Message::class)]`) catches messages with a `contact`. It accepts only the
   sender's own contact (`contact.user_id === from.id`), so a forwarded or typed contact is rejected.
3. The number is saved to `users.telegram_phone` (migration `Version20261116120000`; shown in the admin user form
   as **Telegram phone**, editable). The bot confirms it and, in the same message, replaces the one-time keyboard with
   the `/start` menu (`StartCommandController::buildKeyboard()`), so the user lands in the main menu.

Changing the number: sharing again overwrites it. `/share_phone` with a saved number shows it and a button
**Update my phone**; the `/start` menu has the same one-tap `request_contact` button (**Share my phone** while the
number is empty, **Update my phone** afterwards). The reply says whether the number was saved, updated
("updated: new (was old)") or was the same ("already saved, nothing changed").

Name: the name on the shared Telegram contact (`first_name`, `last_name`) fills the user's **First name** / **Last name**
only where they are empty (each field on its own, an entered name is never overwritten); the reply then adds
"Your name is filled in from Telegram: ...".

The chat must be linked first: the user is found by `telegram_chat_id` (`UserRepository::findOneByTelegramChatId`).
Messages without a contact are passed on (`continue()`), so other handlers still run.
Apply the migration: `bin/console doctrine:migrations:migrate`.

## /buttons handler

`src/Presentation/User/Telegram/ButtonsCommandController.php`: `/buttons` sends "Choose a button:" with an inline
keyboard (Button 1, Button 2, Button 3, one per row). Each button has `callback_data` `button:N`, handled by
`#[OnCallback('button:N')]`, which answers the callback query with a notification "You pressed button N"
(this also stops the loading spinner on the button). To add real actions, put them into the `button1..3` methods;
callback data is limited to 64 bytes.

## /keyboard handler

`src/Presentation/User/Telegram/KeyboardCommandController.php`: `/keyboard` shows a persistent reply keyboard under
the input field (Button 1 and Button 2 in the first row, Button 3 in the second). Unlike the inline buttons of
`/buttons`, a reply keyboard button just sends its text as a normal message, so an `#[OnEvent(Event\Message::class)]`
method matches the text and replies "You pressed Button N"; any other message is passed on (`continue()`).
`/keyboard_hide` removes the keyboard (`ReplyKeyboardRemove`; the command is not published to the menu).

## The "Contact Us" button

`src/Presentation/User/Telegram/ContactUsCommandController.php` has no command, only the **Contact Us** button of the
`/start` keyboard. It is a reply keyboard button, so it only sends its text as a message; a bot cannot open a link from
it. The controller therefore matches that text (`#[OnEvent(Event\Message::class)]`, in every language), deletes the
pressed message and replies with the link to the `/contact-us` page of the site (`CONTACT_US.REPLY`), in the language of
the linked user (the default language when the chat is not linked). Other messages are passed on with `continue()`.
`StartCommandController::pressed()` does not know this button and passes it on too.

## /start keyboard buttons

`StartCommandController` shows **Get Updates** (answered by `GrabCommandController`), **Status**, **Enable/Disable notifications** (depends on `telegram_notifications_enabled`),
**Share my phone** / **Update my phone** (linked users), **Contact Us** and **Cancel**. Every pressed button deletes the user's message from the chat. Enable/Disable saves the
setting, confirms and redraws the keyboard; **Get Updates** replies with the names of the sources it queued, and each one later reports its result: a site that refuses the request (401, 403, 404, 410) is reported at once and not retried, any other failure after the last retry; **Status** replies with the linked account, the profile link, whether notifications are
enabled, the shared phone (or "not shared") and the list of the sources that can be grabbed (active, with a grabber and a URL), with **Vacancies**, **Sources** and **Dashboard** link buttons below, or says the chat is not linked; Contact Us is answered by `ContactUsCommandController`; **Cancel** replies
"Menu closed" and shrinks the keyboard to a single **Start** button; **Start** (like `/start`) shows the full menu again.

Publish the commands to the bot menu button: `bin/console telegram:button:update` (only `/start` is published; `/grab` and `/share_phone` have `publish: false` and work when typed or through their buttons).

`app:telegram:link-users` needs `getUpdates`, so it does not work while the webhook is active; use the profile link.

Note: `bin/console` was not run while writing this (no `php` on the host), so verify inside the container:
`bin/console debug:router telegram_webhook` and `bin/console lint:container`.
