# New password

The page at `/auth/reset-password`, opened from the link in the Telegram message: the form that sets a new password. The form comes from the application and is placed by the page content.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-reset-password` |
| type | page |
| isHomepage | `false` |
| title | New password |
| metaTitle | New password · Vacancy Grabber |
| metaDescription | Set a new password for your Vacancy Grabber account. |
| metaKeywords | new password, reset password, Vacancy Grabber, account |
| ogTitle | Set a new Vacancy Grabber password |
| ogDescription | Set a new password with the link you got in Telegram. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Choose a new password of at least 8 characters and enter it twice.
</p>

<v-row>
    <v-col cols="12" md="8">

        <div class="cms-embed auth-reset-password-form" contenteditable="false" data-cms-embed-id="auth-reset-password-form">
            <div class="cms-embed-label">Auth Reset Password Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Auth Reset Password Form Embed Content</div>
        </div>

        <p class="text-body-1 mb-4">
            <a href="/auth/login">Log in</a> · <a href="/auth/forgot-password">Ask for a new link</a>
        </p>

    </v-col>
    <v-col cols="12" md="4">

        <v-card variant="tonal">
            <v-card-title>About the link</v-card-title>
            <v-card-text>
                It works once, for 30 minutes. If it has expired, ask for a new one.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Questions?</v-card-title>
            <v-card-text>
                Something does not work? <a href="/contact-us">Contact us</a>.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- The CMS slug is `auth-reset-password`, with hyphens. `/auth/reset-password` is the address of the screen, not a slug.
- `<auth-reset-password-form></auth-reset-password-form>` is the form. If the content lacks it, or the page does not exist, the application shows the form itself.
- Keep the address of the screen unchanged: the Telegram message links to it, with the one-time token after `#`.
