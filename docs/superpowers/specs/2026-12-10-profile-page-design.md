# Profile page (`web.auth.profile`)

## Intent

A logged-in user can edit their own first name, last name, email and Telegram settings without going through the admin.

## Scope

**Goals**
- Page at `/auth/profile`, route `web.auth.profile`, for logged-in users only.
- The existing "Profile" item in the user menu links to it.
- Edit: first name, last name, email, Telegram username, Telegram notifications (on/off).
- Show read-only: Telegram phone and whether a chat is linked (the bot sets both).

**Non-goals:** password change, Google Authenticator, roles, deleting the account.

**Must not happen:** a user reading or changing anyone else's profile.

## Approaches

1. **Vue page with a new API (chosen).** Matches the other pages and shows errors per field; more files.
2. **Symfony form rendered by Twig.** Less code, but looks and behaves differently from the rest of the app.

## Design

**API**, always acting on the current user (no user ID in the URL or body):
- `GET` profile: first name, last name, email, Telegram username, notifications flag, phone, chat linked (yes/no).
- `PUT` profile: first name, last name, email, Telegram username, notifications flag, current password (only needed when the email changes).

**Validation**
- Email: required, valid, not used by another user.
- Current password: required and correct when the email changes.
- Telegram username: optional, not used by another user. Accepts `@name`, `name` or a `t.me` link, as the admin does.
- First and last name: optional.

**Behaviour on save**
- Email changed: the user is logged out and signs in with the new email.
- Telegram username changed or cleared: the old chat is unlinked. For a new username the app tries to link it the same way the admin does; otherwise the user sends `/start` to the bot.

**Page**

```
Account
  First name      [                    ]
  Last name       [                    ]
  Email           [                    ]
  Current password[                    ]   <- appears when the email is edited

Telegram
  Username        [                    ]
  Notifications   ( on / off )
  Phone           +380…      (read-only)
  Chat            linked     (read-only)
                              [ Save ]
```

## Constraints

- Follow the existing DDD layers: controllers in `Presentation/User`, command/query handlers in `Application/User`, changes to the user through `User` entity methods.
- Follow the existing page pattern in `assets/js/page/` (entry point, store, Vuetify components).

## Left to the builder

Exact API path and route names, file layout, wording of labels and messages.
