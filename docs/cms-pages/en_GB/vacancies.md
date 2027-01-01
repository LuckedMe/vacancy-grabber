# Vacancies

The page at `/vacancies`: the help text under the vacancy list. Only logged-in users see it.

## CMS fields

| Field | Value |
|---|---|
| slug | `vacancies` |
| type | page |
| isHomepage | `false` |
| title | Vacancies |
| metaTitle | Vacancies · Vacancy Grabber |
| metaDescription | Find, filter and track the vacancies the grabber found: status, notes, resume and deadline. |
| metaKeywords | vacancies, Djinni, DOU, Laravel Ukraine, applications, Vacancy Grabber |
| ogTitle | Your vacancies in one place |
| ogDescription | Filter vacancies, add notes and track every application. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Every vacancy the grabber found, with your status, notes and resume tracking.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Find a vacancy</v-card-title>
            <v-card-text>
                Open the filters to narrow the list by <strong>Vacancy</strong> (status, source, company, viewed), <strong>Created</strong> dates, <strong>Resume</strong> (sent or not, and when) and <strong>Deadline</strong>. A click on a company name shows only its vacancies. New vacancies come from your <a href="/sources">sources</a>.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Work with a vacancy</v-card-title>
            <v-card-text>
                Use the switch to mark a vacancy as viewed. The buttons under it add details, vacancy notes and company notes, show the notes, change the <strong>Status</strong>, <strong>Edit</strong> or <strong>Delete</strong> the vacancy. You can also create a vacancy yourself with <strong>Create</strong>.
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

- The CMS slug is `vacancies`. `/vacancies` is the address of the screen, not a slug.
- The screen itself comes from the application. This page only adds the help text under it, so keep it short.
- Only logged-in users see this page, so it is not indexed and not in the sitemap.
- The FAQ of this page ([docs/cms-faq/en_GB/vacancies.md](../../cms-faq/en_GB/vacancies.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `vacancies` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `vacancies`.
