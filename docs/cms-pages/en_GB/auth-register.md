# Sign up

The page at `/auth/register`: what to fill in, that an administrator approves the account, what to do after that, and the sign-up form. The form comes from the application and is placed by the page content.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-register` |
| type | page |
| isHomepage | `false` |
| title | Sign up |
| metaTitle | Sign up · Vacancy Grabber |
| metaDescription | Create a Vacancy Grabber account to collect Djinni, DOU and Laravel Ukraine vacancies and track your applications. |
| metaKeywords | sign up, register, Vacancy Grabber, account |
| ogTitle | Create your Vacancy Grabber account |
| ogDescription | Collect Djinni, DOU and Laravel Ukraine vacancies and keep track of every application. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<v-row class="mt-2">
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>1. Fill in the form</v-card-title>
            <v-card-text> Your email and a password of at least 8 characters, entered twice. First and last name are
                optional. Then pass the check that you are human.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>2. Wait for approval</v-card-title>
            <v-card-text> An administrator approves every new account. No message is sent when that happens, so try to
                <a href="/auth/login">log in</a> a bit later.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>3. Connect Telegram</v-card-title>
            <v-card-text> After the first login open your <a href="/auth/profile">profile</a> and press <strong>Connect
                Telegram</strong>. It lets you get grab reports and reset a forgotten password.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>

<v-row>
    <v-col cols="12" md="8">
        
        <div class="cms-embed auth-register-form" contenteditable="false" data-cms-embed-id="auth-register-form">
            <div class="cms-embed-label">Auth Register Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Auth Register Form Embed Content</div>
        </div>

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

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Already have an account?</v-card-title>
            <v-card-text>
                <a href="/auth/login">Log in</a>.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- The CMS slug is `auth-register`, with a hyphen. `/auth/register` is the address of the screen, not a slug.
- `<auth-register-form></auth-register-form>` is the form, with its fields and the Turnstile check: do not build a form of your own in the content. If the content lacks the tag, or the page does not exist, the application shows the form itself.
- A visitor who is logged in never sees this page: the application sends them to their profile.
- Sign-ups that passed the check are limited to 5 per hour from one IP address.
- The application sends the new user no message on approval. Change step 2 if that changes.
- Grab reports also need notifications switched on in the profile.
- The FAQ of this page ([docs/cms-faq/en_GB/auth-register.md](../../cms-faq/en_GB/auth-register.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `auth-register` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `auth-register`.
