# Sources

The page at `/sources`: the help text under the source list. Only logged-in users see it.

## CMS fields

| Field | Value |
|---|---|
| slug | `sources` |
| type | page |
| isHomepage | `false` |
| title | Sources |
| metaTitle | Sources · Vacancy Grabber |
| metaDescription | Add Djinni and DOU searches, grab them right away and switch them on or off. |
| metaKeywords | sources, Djinni, DOU, grab, Vacancy Grabber |
| ogTitle | Your Djinni and DOU searches |
| ogDescription | Add a search, grab it now or let it run on a schedule. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    A source is one search on a supported job board. The grabber reads it and saves the vacancies it finds.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Add a source</v-card-title>
            <v-card-text>
                Press <strong>Create</strong>, enter a <strong>Source Name</strong>, choose the <strong>Handler</strong> for the job board (Djinni or DOU) and enter the <strong>URL</strong> of your search results. Laravel Ukraine is not available at the moment: the site refuses our requests.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Grab it</v-card-title>
            <v-card-text>
                <strong>Grab</strong> reads a source right away, after you confirm, and tells you how many vacancies were created and updated. Active sources are also grabbed on a schedule; switching <strong>Active</strong> off takes a source out of it. The list shows when each source was grabbed last. Every run appears in the <a href="/grab-logs">grab logs</a>.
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

- The CMS slug is `sources`. `/sources` is the address of the screen, not a slug.
- The screen itself comes from the application. This page only adds the help text under it, so keep it short.
- Only logged-in users see this page, so it is not indexed and not in the sitemap.
- The FAQ of this page ([docs/cms-faq/en_GB/sources.md](../../cms-faq/en_GB/sources.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `sources` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `sources`.
