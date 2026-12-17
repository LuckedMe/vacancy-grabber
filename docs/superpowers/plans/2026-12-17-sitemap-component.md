# Sitemap CMS Block Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A `<sitemap></sitemap>` CMS block listing the site's pages on `/sitemap`.

**Architecture:** Same chain as the FAQ block: Vue store -> `GET /api/cms/sitemap` -> query handler -> `SitemapProvider` port -> CMS bundle adapter. The handler turns CMS entries into a titled tree of localized links.

**Tech Stack:** Symfony 8.2, Codeception 5, Vue 3 / Vuetify / Pinia.

**Spec:** `docs/superpowers/specs/2026-12-17-sitemap-component-design.md`

## Global Constraints

- Layers: Presentation -> Infrastructure -> Application -> Domain.
- Run everything with `docker compose exec -T php-fpm ...`; tests never reach the real CMS.
- Do not commit (the project commits only on request), so tasks have no commit step.
- Leave the existing uncommitted changes (`composer.lock`, `CmsSiteProviderTest.php`) as they are.

## Review Focus

- A CMS with more pages than one `/pages` answer holds: every entry still gets its title (Task 2).
- A CMS that ignores the `page` parameter: the loop ends (Task 2).
- A hidden or untitled parent: its visible children stay (Task 1).
- A homepage entry whose slug is not `homepage`: links to `/` (Task 1).
- A CMS failure: 502 without CMS details, and the block stays empty (Task 2).

---

### Task 1: Application: the sitemap tree

**Files:**
- Create in `src/Application/Cms/`: `SitemapProvider.php`, `DTO/SitemapEntryDTO.php`, `DTO/SitemapLinkDTO.php`, `DTO/SitemapDTO.php`, `Message/Query/GetSitemapQuery.php`, `MessageHandler/Query/GetSitemapHandler.php`
- Test: `tests/Suite/Unit/Application/Cms/GetSitemapHandlerTest.php`

**Interfaces (readonly classes):**
- `SitemapProvider::entries(): list<SitemapEntryDTO>`, `titles(): array<string, string>` (slug => title); both `@throws CommunicationException`
- `SitemapEntryDTO(?string $slug, bool $isHomepage, bool $indexed, list<SitemapEntryDTO> $children = [])`
- `SitemapLinkDTO(string $title, string $href, list<SitemapLinkDTO> $children = [])`
- `SitemapDTO(list<SitemapLinkDTO> $items)`
- `GetSitemapQuery(string $locale)`; `GetSitemapHandler(SitemapProvider, LocalePathPrefix)` returns `SitemapDTO`

- [ ] **Step 1: Write failing tests** with a stub provider and `LocalePathPrefix` for `en_GB` (default) and `uk_UA`:
  - `testLinksFollowTheAddressesOfTheApp`: `about-us` -> `/about-us`, `auth-login` -> `/auth/login`, `auth-forgot-password` -> `/auth/forgot-password`, homepage with slug `start` -> `/`
  - `testLinksCarryTheLanguage`: for `uk_UA`, `/uk-ua/about-us`, homepage `/uk-ua`
  - `testHiddenAndUntitledEntriesPassTheirChildrenUp`: `indexed: false` parent and a parent with no title are absent, their children are at the parent's level
- [ ] **Step 2:** `docker compose exec -T php-fpm ./vendor/bin/codecept run unit Application/Cms/GetSitemapHandlerTest` fails (classes missing).
- [ ] **Step 3: Implement.** Order of the CMS is kept. An entry without slug or title counts as untitled. Href: homepage (flag or slug `homepage`) -> `/`; `auth-<x>` -> `/auth/<x>`; else `/<slug>`; then the language prefix, the home of a language being the prefix alone.
- [ ] **Step 4:** Same command passes.

### Task 2: CMS adapter and API

**Files:**
- Create: `src/Infrastructure/Cms/CmsSitemapProvider.php`, `src/Presentation/Shared/Controller/Api/Cms/SitemapController.php`
- Modify: `tests/Support/Fake/FakeCmsHttpClient.php`
- Test: `tests/Suite/Api/Cms/SitemapCest.php`, `tests/Suite/Unit/Infrastructure/CmsSitemapProviderTest.php`

**Interfaces:**
- Consumes: Task 1.
- Produces: `GET /api/cms/sitemap`, route `api.cms.sitemap` (exposed), body `{"items":[{"title","href","children":[]}]}`.

- [ ] **Step 1: Extend the fake:** answers for paths ending `/sitemap` (`about-us` with child `contact-us`, plus one `indexed: false` entry) and `/pages` (their titles, each with `type: page`, run through `translate`).
- [ ] **Step 2: Write failing tests.**
  - `SitemapCest` (random `REMOTE_ADDR` as in `FaqCest`): `aGuestGetsTheTreeOfThePages` (200, `About us` -> `/about-us` with child `/contact-us`, hidden entry absent); `theSitemapComesInTheLanguageOfThePage` (`X-Locale: uk_UA`, title `About us-uk_UA`, href `/uk-ua/about-us`)
  - `CmsSitemapProviderTest` (own `MockHttpClient`, built like `CmsSiteProviderTest`): `testTitlesAreCollectedFromEveryPageOfTheList`; `testARepeatedPageOfTheListEndsTheReading`; `testAFailureOfTheCmsIsACommunicationException`
- [ ] **Step 3:** `codecept run api Cms/SitemapCest` and `codecept run unit Infrastructure/CmsSitemapProviderTest` fail.
- [ ] **Step 4: Implement.** Provider: `SiteService::getSitemap(isTree: true, throwException: true)`; `PageService::getPages(['page' => $n, 'per_page' => 100], throwException: true)` until `meta->paginator->total` slugs are read or a page adds no new slug; map bundle exceptions to `App\Application\Exception\CommunicationException` with `GENERAL.CMS_UNAVAILABLE`, as `CmsFaqProvider` does. Controller: copy the shape and `#[OA]` attributes of `FaqController` (200, 502), pass `$request->getLocale()`.
- [ ] **Step 5:** Both commands pass.

### Task 3: Vue block and page drafts

**Files:**
- Create: `assets/js/model/sitemap/Sitemap.ts`, `assets/js/component/cms-embed/sitemap/{Sitemap.vue,SitemapList.vue,store.ts}`, `docs/pages/{en_GB,uk_UA,ru_UA}/sitemap.md`
- Modify: `assets/js/helper/createApp.ts`, `docs/pages/README.md`

**Interfaces:**
- Consumes: route `api.cms.sitemap`.
- Produces: tag `<sitemap></sitemap>`, no attributes.

- [ ] **Step 1:** Model and store as in `faq/store.ts` (`load(): Promise<Sitemap>`).
- [ ] **Step 2:** `Sitemap.vue` with the loading and failure behaviour of `Faq.vue`; `SitemapList.vue` renders nested `<ul>` recursively with `<a :href>`.
- [ ] **Step 3:** Register `Sitemap: defineAsyncComponent(() => import('../component/cms-embed/sitemap/Sitemap.vue'))` in `createApp.ts`.
- [ ] **Step 4:** Drafts (slug `sitemap`, type page, indexed, content `<sitemap></sitemap>` with a heading; links and texts per language) and README rows for the page and the tag, following `about-us.md`.
- [ ] **Step 5:** `make lint`, `make yarn-lint`, `bash .claude/skills/ddd-structure/scripts/check.sh`, and the `unit` and `api` suites pass; the `nodejs` build has no errors.
