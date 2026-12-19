# Notes

The page at `/notes`: the help text under the note list. Only logged-in users see it.

## CMS fields

| Field | Value |
|---|---|
| slug | `notes` |
| type | page |
| isHomepage | `false` |
| title | Notes |
| metaTitle | Notes · Vacancy Grabber |
| metaDescription | Your notes on vacancies and companies in one list, each with its company. |
| metaKeywords | notes, companies, vacancies, Vacancy Grabber |
| ogTitle | Your notes in one list |
| ogDescription | Every note with the company it belongs to. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Your notes in one list, each with the company it belongs to.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Find a note</v-card-title>
            <v-card-text>
                Filter the list by company. A note shows its company; <strong>Vacancies</strong> lists that company's vacancies and <strong>Company Notes</strong> its notes.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Write a note</v-card-title>
            <v-card-text>
                Notes are added on the <a href="/vacancies">Vacancies</a> page, about a vacancy or its company, and on the <a href="/companies">Companies</a> page, about a company.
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

- The CMS slug is `notes`. `/notes` is the address of the screen, not a slug.
- The screen itself comes from the application. This page only adds the help text under it, so keep it short.
- Only logged-in users see this page, so it is not indexed and not in the sitemap.
- The FAQ of this page ([docs/cms-faq/en_GB/notes.md](../../cms-faq/en_GB/notes.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `notes` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `notes`.
