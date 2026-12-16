# FAQ: Forgot password

| Field | Value |
|---|---|
| page | `auth-forgot-password` |
| CMS FAQ id | TODO: fill in after creating it in the CMS |
| title | Password reset |

## Why did no message arrive?

```html
<p>A link is sent only to an active account with Telegram connected, and at most 3 times an hour. The page answers the same whether or not the account exists.</p>
```

## How long does the link work?

```html
<p>For 30 minutes, and only once. After that, <a href="/auth/forgot-password">ask for a new one</a>.</p>
```

## The page says the link is incomplete or no longer valid

```html
<p>Open it from the Telegram message itself and check that the whole address was copied. If it is old or already used, <a href="/auth/forgot-password">ask for a new one</a>.</p>
```

## I never connected Telegram

```html
<p>Then we cannot send you a link. <a href="/contact-us">Contact us</a> and an administrator will set a new password.</p>
```
