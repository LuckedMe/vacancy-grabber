# Нотатки

Сторінка `/notes`: довідковий текст під списком нотаток. Її бачать лише користувачі, які увійшли.

## CMS fields

| Field | Value |
|---|---|
| slug | `notes` |
| type | page |
| isHomepage | `false` |
| title | Нотатки |
| metaTitle | Нотатки · Vacancy Grabber |
| metaDescription | Ваші нотатки про вакансії та компанії в одному списку, кожна з компанією. |
| metaKeywords | нотатки, компанії, вакансії, Vacancy Grabber |
| ogTitle | Ваші нотатки в одному списку |
| ogDescription | Кожна нотатка разом із компанією, до якої вона належить. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Ваші нотатки в одному списку, кожна з компанією, до якої вона належить.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Як знайти нотатку</v-card-title>
            <v-card-text>
                Відфільтруйте список за компанією. Нотатка показує свою компанію; <strong>Вакансії</strong> відкриває вакансії цієї компанії, а <strong>Нотатки про компанію</strong> — її нотатки.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Як написати нотатку</v-card-title>
            <v-card-text>
                Нотатки додають на сторінці <a href="/uk-ua/vacancies">«Вакансії»</a> — про вакансію чи її компанію, і на сторінці <a href="/uk-ua/companies">«Компанії»</a> — про компанію.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card variant="outlined">
            <v-card-title>Є запитання?</v-card-title>
            <v-card-text>
                Щось не працює? <a href="/uk-ua/contact-us">Напишіть нам</a>.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>
```

## Notes for editors

- Slug у CMS — `notes`. `/notes` — це адреса екрана, а не slug.
- Сам екран надає застосунок. Ця сторінка лише додає довідковий текст під ним, тож не робіть його довгим.
- Цю сторінку бачать лише користувачі, які увійшли, тому вона не індексується й не потрапляє до sitemap.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/notes.md](../../cms-faq/uk_UA/notes.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `notes` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `notes`.
