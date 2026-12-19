# Карта сайта

Страница `/sitemap`: все страницы сайта в виде дерева.

## CMS fields

| Field | Value |
|---|---|
| slug | `sitemap` |
| type | page |
| isHomepage | `false` |
| title | Карта сайта |
| metaTitle | Карта сайта |
| metaDescription | Все страницы Vacancy Grabber в одном списке. |
| metaKeywords | карта сайта, страницы, Vacancy Grabber |
| ogTitle | Карта сайта |
| ogDescription | Все страницы Vacancy Grabber в одном списке. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: monthly, priority: 0.3 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">Все страницы сайта в одном месте.</p>
<div class="cms-embed sitemap" contenteditable="false" data-cms-embed-id="sitemap">
    <div class="cms-embed-label">Sitemap</div>
    <div class="cms-embed-help">Sitemap Embed Content</div>
</div>
```

## Notes for editors

- Дерево — это карта сайта CMS. Страница появляется, когда она `indexed` и имеет заголовок; её место в дереве определяет CMS. Скрытая страница пропускается, её видимые дочерние страницы поднимаются выше.
- Страницы, которым нужен вход, показываются и гостям, пока они `indexed`.
- FAQ этой страницы ([docs/cms-faq/ru_UA/sitemap.md](../../cms-faq/ru_UA/sitemap.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `sitemap` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `sitemap`.
