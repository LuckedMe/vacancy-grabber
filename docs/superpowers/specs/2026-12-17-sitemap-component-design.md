# Sitemap CMS block

## Intent

`/sitemap` is a CMS page (slug `sitemap`) that lists the site's pages through an embedded `<sitemap></sitemap>` block.

## Approaches to the link text

The CMS sitemap entries, as the bundle reads them, have no title.

1. **Titles from the CMS page list, matched by slug (chosen):** editors keep control and translations work; costs extra cached requests.
2. Titles made from the slug: simplest, but English in every language.
3. A title read from the raw sitemap response: would bypass or change the bundle.

## Design

- `assets/js/component/cms-embed/sitemap/` (`Sitemap.vue`, `store.ts`), registered with `defineAsyncComponent` in `createApp.ts`, like the FAQ block.
- Public `GET /api/cms/sitemap` (route `api.cms.sitemap`), in the language of the request: Presentation -> query -> Application port -> CMS adapter using `SiteService::getSitemap(true)` and `PageService::getPages()` (all pages of the paginator).
- Only `indexed` entries, nested as the CMS tree. The indexed children of a hidden entry move up to its place. An entry without a title is left out, handled the same way.
- Links are web addresses of the visitor's language; `homepage` is `/`, `auth-*` pages use their own screens.
- A CMS that does not answer gives 502 from the API; the block then shows nothing.
- Page drafts `docs/cms-pages/{en_GB,uk_UA,ru_UA}/sitemap.md` and the tables in `docs/cms-pages/README.md`.

## Non-goals

No `sitemap.xml`, no display of priority or change frequency.
