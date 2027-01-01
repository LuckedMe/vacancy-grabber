# Log in

The page at `/auth/login` with the login form, the demo account and the way to sign up. The form comes from the application and is placed by the page content.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-login` |
| type | page |
| isHomepage | `false` |
| title | Log in |
| metaTitle | Log in · Vacancy Grabber |
| metaDescription | Log in to Vacancy Grabber to see your new Djinni, DOU and Laravel Ukraine vacancies and track your applications. |
| metaKeywords | log in, sign in, Vacancy Grabber, account |
| ogTitle | Log in to Vacancy Grabber |
| ogDescription | Your Djinni, DOU and Laravel Ukraine vacancies and every application in one place. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Log in to see your new vacancies and keep track of your applications.
</p>

<v-row>
    <v-col cols="12" md="8">

        <div class="cms-embed auth-login-form" contenteditable="false" data-cms-embed-id="auth-login-form">
            <div class="cms-embed-label">Auth Login Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Auth Login Form Embed Content</div>
        </div>

        <p class="text-body-1 mb-4">
            <a href="/auth/forgot-password">Forgot password?</a>
        </p>
        
        <p class="text-body-1 mb-4">
            No account yet?
            <a href="/auth/register">Register</a>. An administrator approves every new account.
        </p>
        
    </v-col>
    <v-col cols="12" md="4">

        <v-card variant="outlined">
            <v-alert title="Just looking?" type="info" variant="tonal"><a href="/auth/login">Log in</a> with the demo
                account <strong>demo@example.com</strong> / <strong>demo</strong>. It is reset every day.
            </v-alert>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Questions?</v-card-title>
            <v-card-text>
                Waiting for approval too long, or something does not work?
                <a href="/contact-us">Contact us</a>.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- The CMS slug is `auth-login`, with a hyphen. `/auth/login` is the address of the screen, not a slug.
- `<auth-login-form></auth-login-form>` is the form. The "Forgot password?" link is part of the content, not of the form: keep it. If the content lacks the tag, or the page does not exist, the application shows the form with its links itself, so nobody is locked out.
- A visitor who is logged in never sees this page: the application sends them to the homepage.
- The FAQ of this page ([docs/cms-faq/en_GB/auth-login.md](../../cms-faq/en_GB/auth-login.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `auth-login` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `auth-login`.
