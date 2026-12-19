# Grab logs

The page at `/grab-logs`: the help text under the log list. Only logged-in users see it.

## CMS fields

| Field | Value |
|---|---|
| slug | `grab-logs` |
| type | page |
| isHomepage | `false` |
| title | Grab logs |
| metaTitle | Grab logs · Vacancy Grabber |
| metaDescription | What every grab did: companies and vacancies created, vacancies updated. |
| metaKeywords | grab logs, grab history, Vacancy Grabber |
| ogTitle | What every grab did |
| ogDescription | Companies and vacancies created or updated by each grab. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    One entry for every grab: when it ran and what it changed.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Read a log</v-card-title>
            <v-card-text>
                Each entry shows when it ran and three counters: <strong>Company Created</strong>, <strong>Vacancy Created</strong> and <strong>Vacancy Updated</strong>. Filter the list by source and by date.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>See the result</v-card-title>
            <v-card-text>
                <strong>All Not Viewed Vacancies</strong> opens the <a href="/vacancies">vacancies</a> you have not viewed yet. <strong>See Grabbed Vacancies</strong> opens the not viewed vacancies created on the day of that log.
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

- The CMS slug is `grab-logs`. `/grab-logs` is the address of the screen, not a slug.
- The screen itself comes from the application. This page only adds the help text under it, so keep it short.
- Only logged-in users see this page, so it is not indexed and not in the sitemap.
- The FAQ of this page ([docs/cms-faq/en_GB/grab-logs.md](../../cms-faq/en_GB/grab-logs.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `grab-logs` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `grab-logs`.
