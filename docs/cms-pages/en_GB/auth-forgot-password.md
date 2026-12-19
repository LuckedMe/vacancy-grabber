# Forgot password

The page at `/auth/forgot-password`: the form that asks for a password reset link, and what to do when the link does not arrive. The form comes from the application and is placed by the page content.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-forgot-password` |
| type | page |
| isHomepage | `false` |
| title | Forgot password |
| metaTitle | Forgot password · Vacancy Grabber |
| metaDescription | Get a link in Telegram to set a new password for your Vacancy Grabber account. |
| metaKeywords | forgot password, reset password, Vacancy Grabber, account |
| ogTitle | Reset your Vacancy Grabber password |
| ogDescription | We send a link to set a new password to your Telegram. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.3 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    We will send a link to set a new password to your Telegram.
</p>

<v-row>
    <v-col cols="12" md="8">

        <div class="cms-embed auth-forgot-password-form" contenteditable="false" data-cms-embed-id="auth-forgot-password-form">
            <div class="cms-embed-label">Auth Forgot Password Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Auth Forgot Password Form Embed Content</div>
        </div>

        <p class="text-body-1 mb-4">
            Remembered it? <a href="/auth/login">Log in</a>.
        </p>

    </v-col>
    <v-col cols="12" md="4">

        <v-card variant="tonal">
            <v-card-title>How it works</v-card-title>
            <v-card-text>
                The link works once, for 30 minutes. It is sent only if you pressed
                <strong>Connect Telegram</strong> on your profile before.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>No message?</v-card-title>
            <v-card-text>
                Your account is not active yet or has no Telegram connected, or you asked too often.
                <a href="/contact-us">Contact us</a> and an administrator will set a new password.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- The CMS slug is `auth-forgot-password`, with hyphens. `/auth/forgot-password` is the address of the screen, not a slug.
- `<auth-forgot-password-form></auth-forgot-password-form>` is the form. If the content lacks it, or the page does not exist, the application shows the form itself.
- The form answers the same whether the account exists or not: do not promise a message for every email address.
- A link goes only to an active account that was connected with **Connect Telegram**. At most 3 links per hour are sent to one account, and 5 requests per hour are accepted from one IP address.
- A visitor who is logged in never sees this page: the application sends them to the homepage.
- The FAQ of this page ([docs/cms-faq/en_GB/auth-forgot-password.md](../../cms-faq/en_GB/auth-forgot-password.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `auth-forgot-password` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `auth-forgot-password`.
