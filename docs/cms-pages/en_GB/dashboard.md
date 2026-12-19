# Dashboard

The page at `/dashboard`: the help text under the charts. Only logged-in users see it.

## CMS fields

| Field | Value |
|---|---|
| slug | `dashboard` |
| type | page |
| isHomepage | `false` |
| title | Dashboard |
| metaTitle | Dashboard · Vacancy Grabber |
| metaDescription | Your vacancies by status and the resumes you sent: the last 30 days, by month and all time. |
| metaKeywords | dashboard, statistics, resumes sent, Vacancy Grabber |
| ogTitle | Your job search in numbers |
| ogDescription | Vacancies by status and resumes sent over time. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Your job search in numbers: vacancies by status and the resumes you have sent.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>What the charts show</v-card-title>
            <v-card-text>
                <strong>Vacancy Status</strong> counts your vacancies by status: Pending, In Progress and Done. <strong>Last 30 Days Resume Sent</strong>, <strong>Monthly Resume Sent</strong> and <strong>All-Time Daily Resume Sent</strong> show how many resumes you sent. A chart with no sent resume shows a short note instead.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Where the numbers come from</v-card-title>
            <v-card-text>
                Change the status of a vacancy or mark its resume as sent on the <a href="/vacancies">Vacancies</a> page, and the charts follow. New vacancies come from your <a href="/sources">sources</a>.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card variant="outlined">
            <v-card-title>Questions?</v-card-title>
            <v-card-text>
                Something does not work? <a href="/contact-us">Contact us</a>.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>
```

## Notes for editors

- The CMS slug is `dashboard`. `/dashboard` is the address of the screen, not a slug.
- The screen itself comes from the application. This page only adds the help text under it, so keep it short.
- Only logged-in users see this page, so it is not indexed and not in the sitemap.
- The FAQ of this page ([docs/cms-faq/en_GB/dashboard.md](../../cms-faq/en_GB/dashboard.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `dashboard` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `dashboard`.
