# Homepage

The first page visitors see at `/`. It explains what Vacancy Grabber does in a few seconds and leads to sign-up or the demo account.

## CMS fields

| Field | Value |
|---|---|
| slug | `homepage` |
| type | page |
| isHomepage | `true` |
| title | Vacancy Grabber |
| metaTitle | Vacancy Grabber: track IT vacancies in one place |
| metaDescription | Collect vacancies from Djinni, DOU and Laravel Ukraine, track statuses, resumes and deadlines, and get Telegram reports about new jobs. |
| metaKeywords | vacancy tracker, job search, Djinni, DOU, Laravel Ukraine, IT jobs, resume tracking, Telegram job alerts |
| ogTitle | Vacancy Grabber: your job search in one place |
| ogDescription | Add a Djinni, DOU or Laravel Ukraine search once. New vacancies come to you, with statuses, notes and Telegram reports. |
| ogImage | <!-- TODO: 1200×630 image, for example a dashboard screenshot --> empty for now |
| indexed | `true` |
| sitemap | change frequency: monthly, priority: 1.0 |
| sources | empty |

## content

```html
<v-sheet class="text-center py-10 px-4" rounded="lg" color="info" variant="flat">
    <h1 class="text-h3 font-weight-bold mb-4">Stop refreshing job boards</h1>
    <p class="text-h6 mb-6 mx-auto" style="max-width: 720px;">
        Vacancy Grabber collects new vacancies from Djinni, DOU and Laravel Ukraine for you,
        keeps track of where you sent your resume and tells you in Telegram when something new appears.
    </p>
    <v-btn color="primary" size="large" class="ma-2" style="border: 1px solid white;" href="/auth/register">Sign up</v-btn>
    <v-btn color="white" size="large" class="ma-2" variant="outlined" href="/auth/login">Try the demo</v-btn>
    <p class="text-body-2 mt-4">
        Demo account: <strong>demo@example.com</strong> / <strong>demo</strong>.
        It is reset every day, so feel free to click around.
    </p>
</v-sheet>

<h2 class="text-h4 text-center mt-12 mb-6">How it works</h2>
<v-row>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="outlined">
            <v-card-title>1. Add a source</v-card-title>
            <v-card-text>
                Run a search on Djinni, DOU or Laravel Ukraine with your filters (technology, level, remote)
                and paste its URL into Vacancy Grabber. One account can have as many sources as you need.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="outlined">
            <v-card-title>2. Vacancies come to you</v-card-title>
            <v-card-text>
                Sources are grabbed on a schedule, or right away with one click or the <code>/grab</code> command
                of the Telegram bot. New vacancies are added and changed ones are updated.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="outlined">
            <v-card-title>3. Track your applications</v-card-title>
            <v-card-text>
                Mark vacancies as viewed, set a status, note when you sent your resume and when the deadline is,
                and get a Telegram report after every grab.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>

<h2 class="text-h4 text-center mt-12 mb-6">Everything for your job search</h2>
<v-row>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Sources and grabbing</v-card-title>
            <v-card-text>Djinni, DOU and Laravel Ukraine searches imported automatically, with a grab log for every run.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Vacancy tracking</v-card-title>
            <v-card-text>Statuses, viewed flag, resume sent date and deadline for every vacancy, with filters and sorting.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title class="text-wrap">Notes on vacancies and companies</v-card-title>
            <v-card-text>Keep interview notes on a vacancy, and notes on a company that you see on all its vacancies.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Dashboard</v-card-title>
            <v-card-text>See how many vacancies are pending, in progress and done, and how many resumes you sent per day and month.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Telegram bot</v-card-title>
            <v-card-text>Reports after every grab, the <code>/grab</code> command to get updates now, and password reset through Telegram.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Companies</v-card-title>
            <v-card-text>Every vacancy is linked to its company, so you see all openings of a company in one list.</v-card-text>
        </v-card>
    </v-col>
</v-row>

<v-alert class="mt-12" type="info" variant="tonal" title="Supported job boards">
    Djinni, DOU and Laravel Ukraine. Want another one? <a href="/contact-us">Tell us</a>.
</v-alert>

<v-sheet class="text-center py-10 mt-12" rounded="lg" variant="outlined">
    <h2 class="text-h4 mb-4">Ready to start?</h2>
    <p class="mb-6">
        Sign up for free. An administrator approves new accounts:
        once yours is active, you can log in.
    </p>
    <v-btn color="primary" size="large" class="ma-2" href="/auth/register">Create an account</v-btn>
    <v-btn size="large" class="ma-2" variant="outlined" href="/contact-us">Questions? Contact us</v-btn>
</v-sheet>
```

## Notes for editors

- The "Try the demo" button opens the login page; the demo credentials are shown under the buttons.
- Keep the job boards list in step with the grabbers (`Djinni`, `DOU`, `Laravel Ukraine`).
- The application sends no message when an account is approved, so do not promise one.
- The FAQ of this page ([docs/cms-faq/en_GB/homepage.md](../../cms-faq/en_GB/homepage.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `homepage` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `homepage`.
