# User messages: design

## Intent

Contact Us messages are kept in the app's own database, so admins can see every message, see the messages of one user, and answer a message through the app's Telegram bot. This reverses the non-goals of [the Contact Us design](2026-12-10-contact-us-page-design.md) ("no storage, no admin page, no reply").

## Goals

- A `user_messages` table; one user has many messages; a message of a visitor without an account has `user = null`.
- Every accepted Contact Us submission is saved **before** it is sent to Telegram and to the CMS.
- Admin area: list of all messages, the messages of one user, a show page with the reply history, a reply action that sends through the Telegram bot.

## Non-goals

- No change to registration or the profile (the Telegram-required field was dropped from the request).
- No edit or delete of messages in admin, no inbox for users, no email replies.
- No matching of a visitor to a user by email or by Telegram username.

## Approaches

1. **Store in the handler, reply as a command (chosen).** `SendContactMessageHandler` saves a `UserMessage`; the reply is a `ReplyToUserMessageCommand` sent over the `MessageBus` from a Sonata admin action. Fits the DDD layers and the existing bus; small.
2. Store through a Messenger event after Telegram. Rejected: a message must be saved first, so a Telegram failure loses nothing.
3. Only a `reply` text column on the message. Rejected: no history, and a failed send leaves no trace.

## Design (calls made, change any of them)

- **Link to the user:** the account whose email is the email typed in the form (`findOneByIdentifier($command->email)`), logged in or not; otherwise null. (Step 1 used the logged-in user from the JWT; changed on request.)
- **Saved even when delivery fails.** After the captcha and the rate limit pass, the message is saved, then Telegram is tried. `deliveredToAdmins` records the result; the visitor still gets today's error when nobody received it. The CMS copy is posted only after a successful Telegram send, as before.
- **Reply** needs a user with a linked chat (`telegramChatId`); `telegram_notifications_enabled` is ignored. Without it the admin sees why and the stored email / Telegram username. Every attempt is stored as a `UserMessageReply` with status `sent` or `failed`.
- **Admin:** list (date, user, name, email, Telegram, excerpt, delivered, replies), filters (user, email, delivered, date), "Messages" link on the user screens that opens the list filtered by that user.

## Data

- `user_messages`: `id` uuid, `user_id` nullable FK to `users` (`ON DELETE SET NULL`), `name`, `email`, `telegram_username` nullable, `message` text, `delivered_to_admins` bool, `created_at`, `updated_at`.
- `user_message_replies`: `id`, `message_id` FK (`ON DELETE CASCADE`), `admin_id` nullable FK to `users` (`SET NULL`), `text`, `status` (`sent`/`failed`), `error` nullable, `created_at`.

## As built

- The command bus wraps handlers in `doctrine_transaction`, so a thrown handler rolls its saves back. `SendContactMessageHandler` therefore returns `false` when no admin got the message and `ContactUsController` raises the 422; `ReplyToUserMessageHandler` returns the Telegram error text and the admin action shows it. Refusals (captcha, limit, no chat, blank text) still throw: nothing was saved yet.
- A reply is at most 3500 characters (Telegram's limit is 4096, the wrapper and the quoted first line of the original add the rest).
- Admin texts exist in English only, like every other admin screen; bot and validator texts exist in all `LOCALES`.

## Step 2: one conversation per user (2026-12-21)

A logged-in user who writes again must not create a new item for the admins: one conversation with many messages from the user and many to them.

- `user_conversations` (one per user, unique `user_id`; a visitor without an account gets one conversation per message, no matching by email) holds the latest name, email and Telegram username and `last_message_at`.
- `user_messages` now belongs to a conversation and has a `direction` (`from_user` / `to_user`), a `status` (`saved`, `delivered`, `sent`, `failed`), `error`, the answering `admin` and an optional `reply_to` (the incoming message an answer is about; the bot quotes it). `user_message_replies` is gone: its rows became outgoing messages in migration `Version20261221190000`.
- Admin: *Conversations* (list, thread, reply form) and *All Messages* (flat read-only list).
- The Telegram text to the admins is unchanged except for step 3 below.

## Step 3: link to the conversation (2026-12-21)

The Telegram message to the admins (`CONTACT_US.MESSAGE`) has a `Conversation: <link>` line after the Telegram line, before the message: `<DEFAULT_URI>/admin/user-conversation/<id>/show`. A logged-in user's later messages link to the same conversation; each message of a visitor links to its own. The handler builds the link from the `DEFAULT_URI` env var (as the sign-up notice does) after the first save, when the conversation has its id.

## Step 4: quote only a chosen message (2026-12-21)

`USER_MESSAGE.REPLY` (with `%original%`, the first line of the message) is sent only when the admin chose a message in "About the message". Without a choice, or with one that is not an incoming message of the conversation, the bot sends `USER_MESSAGE.REPLY_GENERAL` (no `%original%`) and `reply_to` stays empty; there is no default to the latest message any more.

## Step 5: start a conversation from the user lists (2026-12-21)

The **Messages** column of the admin user lists shows **Start conversation** for a user with a linked Telegram chat and no conversation. It is a POST button (`admin.user_conversation_start`, CSRF token `user_conversation_start`), because it creates data; `StartConversationHandler` opens an empty conversation with the user's name (full name or email, at most 100 characters), email and Telegram username, or returns the existing one, so a double click cannot create two. A user without a linked chat is refused (the bot cannot write to them) and the button is not shown. The admin lands on the thread and the first message is an ordinary answer; an empty conversation without an answer has no `last_message_at` and sorts last in the list.

## Step 6: deleting (2026-12-21)

Conversations and single messages can be deleted (Sonata's `delete` route with its confirmation page and CSRF token, role `..._ALL`): from `/admin/user-conversation/list`, `/admin/user-message/list` and, per message, from the thread. A conversation goes with its messages (database cascade); a message goes alone: `UserConversation::forget()` runs before the row is removed and moves `last_message_at` back to the newest message that is left, an answer that was about the deleted message keeps its text and loses the link (`reply_to` is set to null by the database). Nothing is sent to the user. Both lists keep Sonata's batch actions (checkboxes, batch "Delete"); the message list has its own controller because the batch delete skips the admin's `preRemove`, so it makes each conversation forget the selected messages first.

## Step 7: the user is found by the form's email

`ContactUsController` no longer reads the signed-in user. `SendContactMessageHandler` looks the user up with `UserRepository::findOneByIdentifier($command->email)`. Consequence to know: the form is public, so anybody who types the email of an account is added to that account's conversation (and an admin's answer goes to that account's Telegram chat); a logged-in user who types another email is a visitor.

## Left to the builder

Wording of labels and Telegram texts (all `LOCALES`), the exact Sonata layout of the show page.
