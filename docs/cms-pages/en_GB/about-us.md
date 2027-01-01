# About us

The page at `/about-us`: why Vacancy Grabber exists, what it does and how it treats job boards and user data.

## CMS fields

| Field | Value |
|---|---|
| slug | `about-us` |
| type | page |
| isHomepage | `false` |
| title | About Vacancy Grabber |
| metaTitle | About Vacancy Grabber |
| metaDescription | Why Vacancy Grabber exists: one place to collect Djinni, DOU and Laravel Ukraine vacancies and keep track of every application. |
| metaKeywords | about, Vacancy Grabber, job search tool, vacancy tracker |
| ogTitle | About Vacancy Grabber |
| ogDescription | One place to collect vacancies and keep track of every application. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<h2 class="text-h4 mb-4">Why we built it</h2>
<p class="text-body-1 mb-4">
    Looking for a job means checking several job boards every day, opening the same vacancies again
    and keeping a spreadsheet of where you sent your resume. Sooner or later something gets lost:
    a vacancy you liked disappears, a deadline passes, or you apply to the same company twice.
</p>
<p class="text-body-1 mb-8">
    Vacancy Grabber does the routine part for you. You describe what you are looking for once,
    and it brings the vacancies to you and remembers what you did with each of them.
</p>
<!-- TODO: add a sentence about the author or the team, if you want to -->

<h2 class="text-h4 mb-4">What it does</h2>
<v-list class="mb-8" lines="two">
    <v-list-item title="Collects vacancies" subtitle="From your Djinni, DOU and Laravel Ukraine searches, on a schedule or on demand."></v-list-item>
    <v-list-item title="Tracks applications" subtitle="Status, viewed flag, resume sent date, deadline and notes for every vacancy."></v-list-item>
    <v-list-item title="Remembers companies" subtitle="Notes on a company are shown on all its vacancies."></v-list-item>
    <v-list-item title="Shows your progress" subtitle="A dashboard with vacancy statuses and resumes sent per day and month."></v-list-item>
    <v-list-item title="Keeps you informed" subtitle="Telegram reports after every grab and a bot for instant updates."></v-list-item>
</v-list>

<h2 class="text-h4 mb-4">How we work</h2>
<v-row class="mb-8">
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Polite to job boards</v-card-title>
            <v-card-text>
                We read only the public search pages you add, and grabbing is rate limited,
                so the job boards are not flooded with requests.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Your data is yours</v-card-title>
            <v-card-text>
                Other users cannot see your sources, statuses and notes.
                The administrators of the service can, to run and support it.
                <!-- TODO: add here what you promise about the data (publishing, sharing, deletion), as in your privacy policy -->
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Approved accounts</v-card-title>
            <v-card-text>
                Every new account is approved by an administrator.
                It keeps the service small, fast and free of spam.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>

<v-sheet class="text-center py-8" rounded="lg" variant="outlined">
    <h2 class="text-h5 mb-4">See it for yourself</h2>
    <v-btn color="primary" class="ma-2" href="/auth/register">Sign up</v-btn>
    <v-btn color="primary" class="ma-2" variant="outlined" href="/auth/login">Try the demo</v-btn>
    <v-btn class="ma-2" variant="outlined" href="/contact-us">Contact us</v-btn>
    <p class="text-body-2 mt-4">Demo account: <strong>demo@example.com</strong> / <strong>demo</strong>.</p>
</v-sheet>
```

## Notes for editors

- "Your data is yours" describes the access rules: administrators (`ROLE_ADMIN`, `ROLE_SUPERVISOR`) can see every account's data. Add promises such as "we do not sell it" only if the privacy policy says so.
- The draft names no company, team or dates on purpose; add them where the TODO comment is.
- The FAQ of this page ([docs/cms-faq/en_GB/about-us.md](../../cms-faq/en_GB/about-us.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `about-us` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `about-us`.
