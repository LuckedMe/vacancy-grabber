# Contact us

The page at `/contact-us` with the contact form. Messages go to the admins and supervisors in Telegram and are saved in the application and in the CMS.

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

        <div class="cms-embed contact-us-form" contenteditable="false" data-cms-embed-id="contact-us-form">
            <div class="cms-embed-label">Contact Us Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Contact Us Form Embed Content</div>
        </div>
        
    </v-col>
    <v-col cols="12" md="4">
        <v-card variant="tonal">
            <v-card-title>What happens next</v-card-title>
            <v-card-text>
                <p class="mb-2">Your message goes straight to the team in Telegram, so we usually see it quickly.</p>
                <p class="mb-2">If you are logged in, your name, email and Telegram username are filled in for you.</p>
                <p>We answer by email or Telegram, whichever you leave us. If you write with the email of your account and have connected Telegram, our answer comes to you in the Vacancy Grabber bot.</p>
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Already a user?</v-card-title>
            <v-card-text>
                Press <strong>Connect Telegram</strong> on your <a href="/auth/profile">profile page</a> and switch
                notifications on to get grab reports from the
                <a href="https://telegram.me/VacancyGrabberLuckedMeBot" target="_blank" rel="noopener">Vacancy Grabber bot</a>.
                Send it <code>/grab</code> for instant updates.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>
```

## Notes for editors

- `<contact-us-form></contact-us-form>` must stay in the content: it is the form. It takes no attributes; the CAPTCHA key and the user data come from the page itself.
- The form is protected by a Cloudflare Turnstile CAPTCHA and limited per IP to 15 sent messages and 30 attempts per hour (`config/packages/rate_limiter.yaml`, `RATE_LIMIT_CONTACT_US_*`).
- The bot link opens `VacancyGrabberLuckedMeBot`, the same bot the application's menu links to (`HeaderNavigationExtension`). Change both together.
- The FAQ of this page ([docs/cms-faq/en_GB/contact-us.md](../../cms-faq/en_GB/contact-us.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `contact-us` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `contact-us`.
