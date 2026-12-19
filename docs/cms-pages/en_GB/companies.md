# Companies

The page at `/companies`: the help text under the company list. Only logged-in users see it.

## CMS fields

| Field | Value |
|---|---|
| slug | `companies` |
| type | page |
| isHomepage | `false` |
| title | Companies |
| metaTitle | Companies · Vacancy Grabber |
| metaDescription | The companies behind your vacancies, with your notes about them. |
| metaKeywords | companies, employers, notes, Vacancy Grabber |
| ogTitle | The companies behind your vacancies |
| ogDescription | Every company the grabber found, with your notes. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Every company the grabber found, with your notes about it.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>What you can do</v-card-title>
            <v-card-text>
                The company name opens its page on the job board. <strong>Vacancies</strong> shows only its vacancies and <strong>All Notes</strong> lists its notes on the Notes page. <strong>Add Company Note</strong> adds a note, and <strong>Notes</strong> opens the company's notes right from the list, to read, edit or delete them.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Where companies come from</v-card-title>
            <v-card-text>
                The grabber creates companies together with their vacancies. The <a href="/grab-logs">grab logs</a> count how many each run created.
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

- The CMS slug is `companies`. `/companies` is the address of the screen, not a slug.
- The screen itself comes from the application. This page only adds the help text under it, so keep it short.
- Only logged-in users see this page, so it is not indexed and not in the sitemap.
- The FAQ of this page ([docs/cms-faq/en_GB/companies.md](../../cms-faq/en_GB/companies.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `companies` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `companies`.
