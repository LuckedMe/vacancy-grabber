# Profile

The page at `/auth/profile`: the user's name, email, language and Telegram settings. The form comes from the application and is placed by the page content.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-profile` |
| type | page |
| isHomepage | `false` |
| title | Profile |
| metaTitle | Profile · Vacancy Grabber |
| metaDescription | Your name, email, language and Telegram settings. |
| metaKeywords | profile, account, Telegram, Vacancy Grabber |
| ogTitle | Your Vacancy Grabber profile |
| ogDescription | Your name, email, language and Telegram settings. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Keep your details up to date, choose the language of the site and of your Telegram messages, and connect Telegram to hear about new vacancies.
</p>

<v-row>
    <v-col cols="12" md="8">

        <div class="cms-embed auth-profile-form" contenteditable="false" data-cms-embed-id="auth-profile-form">
            <div class="cms-embed-label">Auth Profile Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Auth Profile Form Embed Content</div>
        </div>

    </v-col>
    <v-col cols="12" md="4">

        <v-card variant="tonal">
            <v-card-title>Telegram reports</v-card-title>
            <v-card-text>
                Press <strong>Connect Telegram</strong>, then Start in the bot, and switch
                <strong>Notifications</strong> on. You get a report after every grab, and you can reset
                a forgotten password.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Changing your email</v-card-title>
            <v-card-text>
                The email is your login. To change it, enter your current password; you are then logged out
                and sign in with the new one.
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

- The CMS slug is `auth-profile`, with a hyphen. `/auth/profile` is the address of the screen, not a slug.
- `<auth-profile-form></auth-profile-form>` is the form. If the content lacks it, or the page does not exist, the application shows the form itself.
- Only logged-in users see this page.
- The FAQ of this page ([docs/cms-faq/en_GB/auth-profile.md](../../cms-faq/en_GB/auth-profile.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `auth-profile` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `auth-profile`.
