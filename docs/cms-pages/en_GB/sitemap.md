# Sitemap

The page at `/sitemap`: every page of the site as a tree.

## CMS fields

| Field | Value |
|---|---|
| slug | `sitemap` |
| type | page |
| isHomepage | `false` |
| title | Sitemap |
| metaTitle | Sitemap |
| metaDescription | All pages of Vacancy Grabber in one list. |
| metaKeywords | sitemap, pages, Vacancy Grabber |
| ogTitle | Sitemap |
| ogDescription | All pages of Vacancy Grabber in one list. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: monthly, priority: 0.3 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">All pages of the site in one place.</p>
<div class="cms-embed sitemap" contenteditable="false" data-cms-embed-id="sitemap">
    <div class="cms-embed-label">Sitemap</div>
    <div class="cms-embed-help">Sitemap Embed Content</div>
</div>
```

## Notes for editors

- The tree is the CMS sitemap. A page shows up when it is `indexed` and has a title; its place in the tree follows the CMS. A hidden page is left out, its visible children move up.
- Pages that need a login are listed for guests too while they are `indexed`.
- The FAQ of this page ([docs/cms-faq/en_GB/sitemap.md](../../cms-faq/en_GB/sitemap.md)) is not part of the content: the CSV import puts the FAQ embed with the slug `sitemap` into the `sub_content` field. By hand, add the FAQs embed in the editor of `sub_content` and pick the FAQ `sitemap`.
