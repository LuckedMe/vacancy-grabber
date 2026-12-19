# Карта сайту

Сторінка `/sitemap`: усі сторінки сайту у вигляді дерева.

## CMS fields

| Field | Value |
|---|---|
| slug | `sitemap` |
| type | page |
| isHomepage | `false` |
| title | Карта сайту |
| metaTitle | Карта сайту |
| metaDescription | Усі сторінки Vacancy Grabber в одному списку. |
| metaKeywords | карта сайту, сторінки, Vacancy Grabber |
| ogTitle | Карта сайту |
| ogDescription | Усі сторінки Vacancy Grabber в одному списку. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: monthly, priority: 0.3 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">Усі сторінки сайту в одному місці.</p>
<div class="cms-embed sitemap" contenteditable="false" data-cms-embed-id="sitemap">
    <div class="cms-embed-label">Sitemap</div>
    <div class="cms-embed-help">Sitemap Embed Content</div>
</div>
```

## Notes for editors

- Дерево — це мапа сайту CMS. Сторінка з’являється, коли вона `indexed` і має заголовок; її місце в дереві визначає CMS. Прихована сторінка пропускається, її видимі дочірні сторінки піднімаються вище.
- Сторінки, які потребують входу, показуються і гостям, поки вони `indexed`.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/sitemap.md](../../cms-faq/uk_UA/sitemap.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `sitemap` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `sitemap`.
