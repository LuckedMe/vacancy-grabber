# Plan: user messages, step 4 — quote the original only when "About the message" is chosen

## Context

Steps 1–3 are built (branch `feature/user-messages`, uncommitted). When an admin answers a conversation, `ReplyToConversationHandler` always quotes an incoming message through `USER_MESSAGE.REPLY` (`%original%`): the chosen one, or the user's **latest** one when the admin left "About the message" on its default. The new requirement: `%original%` must be filled **only when an "About the message" option was chosen**; otherwise a slightly different message **without** `%original%` is sent.

## Calls I made (change any of them)

1. **New bot text** `USER_MESSAGE.REPLY_GENERAL` for the no-choice case; `USER_MESSAGE.REPLY` stays as is and is used only with a chosen message. Texts:
   - en_GB `REPLY_GENERAL`: `"Reply to your message:\n\n%reply%"` (with a chosen message: `Reply to your message "%original%":\n\n%reply%`, unchanged)
   - uk_UA: `"Відповідь на ваше повідомлення:\n\n%reply%"`; ru_UA: `"Ответ на ваше сообщение:\n\n%reply%"`
2. **"Chosen" means a valid choice:** an incoming message that belongs to this conversation. An unknown id, a message of another conversation or an outgoing message counts as no choice (plain text, no quote), as before except that it no longer falls back to the latest message.
3. **No default quote any more:** with no choice the stored outgoing message has `reply_to = NULL` (it used to point at the latest incoming message), so the thread shows no "In reply to" line for it.
4. **Admin select:** the empty option is renamed from "The latest message of the user" to "No particular message" (`USER_MESSAGE_ENTITY.REPLY.ABOUT_LATEST` → `ABOUT_NONE`), so the screen says what happens. "Reply to this" links still preselect a message.
5. **No migration:** old outgoing rows keep their `reply_to`; only new answers change.

## Files

- `src/Application/UserMessage/MessageHandler/Command/ReplyToConversationHandler.php`: `resolveInReplyTo()` loses the `$latest` parameter and returns `null` unless the chosen message is valid; `compose()` uses `USER_MESSAGE.REPLY` with `%original%` when `$inReplyTo !== null`, else `USER_MESSAGE.REPLY_GENERAL` (no `%original%` parameter passed). Update the class and command docblocks (`ReplyToConversationCommand::$inReplyToMessageId`: "empty means the answer is about nothing in particular").
- `translations/telegram.en_GB.yaml`, `telegram.uk_UA.yaml`, `telegram.ru_UA.yaml`: add `USER_MESSAGE.REPLY_GENERAL`; extend the comment above `USER_MESSAGE` (`%original%` only in `REPLY`).
- `src/Presentation/UserMessage/Resources/translations/admin-messages.en_GB.yaml` and `Resources/templates/admin/CRUD/show__thread.html.twig`: rename `ABOUT_LATEST` to `ABOUT_NONE` ("No particular message").
- Docs: step 2 in `docs/superpowers/specs/2026-12-21-user-messages-design.md` says "by default the latest"; fix it and add a "Step 4" paragraph; README sentence on answers ("which the bot quotes") says the quote appears only for a chosen message.

## Tests (change first, watch them fail)

- unit `ReplyToConversationHandlerTest`:
  - rename `testQuotesTheLatestIncomingMessageByDefault` → `testWithoutAChosenMessageThereIsNoQuote`: the text equals `"Reply to your message:\n\nThanks"`, contains neither `Second question` nor `First question` nor `"`-quoted original, and `getReplyTo()` is `null`;
  - `testQuotesTheChosenMessage`: unchanged expectations, plus the exact text `Reply to your message "First question":\n\nThanks`;
  - `testMessageOfAnotherConversationIsIgnored`: now the plain text and `replyTo` null;
  - new `testAnOutgoingMessageCannotBeChosen` (the found message has direction ToUser → plain text, null) and `testAnUnknownMessageIdGivesThePlainText` (repository returns `null`).
- api `Admin/UserMessageAdminCest`: `replyIsSentThroughTheBotAndQuotesTheLatestMessage` → `replyWithoutAChosenMessageHasNoQuote` (the Telegram text lacks `Latest question`; the stored outgoing message has `getReplyTo() === null`); `replyCanBeAboutAChosenMessage` keeps asserting the quote and that the other message is absent; the select shows "No particular message".
- `make lint`, `bash .claude/skills/ddd-structure/scripts/check.sh`, `bin/console lint:yaml translations`, all three suites.

## Verification

1. `docker compose exec -T php-fpm ./vendor/bin/codecept run unit`, `run api`, `run web`.
2. Manual: open a conversation, answer with "No particular message" and see `Reply to your message:` in Telegram with no quote; use "Reply to this" on one message and see it quoted by its first line; check the thread shows "In reply to" only for the second answer.
