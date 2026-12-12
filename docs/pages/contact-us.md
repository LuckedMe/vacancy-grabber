# Contact us

The page at `/contact-us` with the contact form. Messages go to the admins and supervisors in Telegram and are saved in the CMS.

## CMS fields

| Field | Value |
|---|---|
| slug | `contact-us` |
| type | page |
| isHomepage | `false` |
| title | Contact us |
| metaTitle | Contact us · Vacancy Grabber |
| metaDescription | Questions, access requests, bug reports or a job board you want us to support: write to the Vacancy Grabber team. |
| metaKeywords | contact, support, Vacancy Grabber, feedback |
| ogTitle | Contact the Vacancy Grabber team |
| ogDescription | Questions, access requests, bug reports or ideas: send us a message. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Have a question, waiting for your account to be approved, found a bug,
    or want Vacancy Grabber to support another job board? Write to us.
</p>

<v-row>
    <v-col cols="12" md="8">
        <contact-us-form></contact-us-form>
    </v-col>
    <v-col cols="12" md="4">
        <v-card variant="tonal">
            <v-card-title>What happens next</v-card-title>
            <v-card-text>
                <p class="mb-2">Your message goes straight to the team in Telegram, so we usually see it quickly.</p>
                <p class="mb-2">If you are logged in, your name, email and Telegram username are filled in for you.</p>
                <p>We answer by email or Telegram, whichever you leave us.</p>
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Already a user?</v-card-title>
            <v-card-text>
                Start the Vacancy Grabber bot in Telegram with <code>/start</code> to get grab reports
                and to use <code>/grab</code> for instant updates.
                <!-- TODO: add the bot link, for example https://t.me/<bot_username> -->
            </v-card-text>
        </v-card>
    </v-col>
</v-row>
```

## Notes for editors

- `<contact-us-form></contact-us-form>` must stay in the content: it is the form. It takes no attributes; the CAPTCHA key and the user data come from the page itself.
- The form is protected by a Cloudflare Turnstile CAPTCHA and limited to 30 messages per hour per IP (`RATE_LIMIT_CONTACT_US_*`).
- The bot username is not in the project files, so the link is left as a TODO.
