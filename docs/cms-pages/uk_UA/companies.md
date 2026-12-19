# Компанії

Сторінка `/companies`: довідковий текст під списком компаній. Її бачать лише користувачі, які увійшли.

## CMS fields

| Field | Value |
|---|---|
| slug | `companies` |
| type | page |
| isHomepage | `false` |
| title | Компанії |
| metaTitle | Компанії · Vacancy Grabber |
| metaDescription | Компанії, що стоять за вашими вакансіями, і ваші нотатки про них. |
| metaKeywords | компанії, роботодавці, нотатки, Vacancy Grabber |
| ogTitle | Компанії за вашими вакансіями |
| ogDescription | Кожна компанія, яку знайшов граббер, з вашими нотатками. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Кожна компанія, яку знайшов граббер, з вашими нотатками про неї.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Що можна зробити</v-card-title>
            <v-card-text>
                Назва компанії відкриває її сторінку на сайті з вакансіями. <strong>Вакансії</strong> показує лише її вакансії, а <strong>Усі нотатки</strong> — список її нотаток на сторінці нотаток. <strong>Додати нотатку про компанію</strong> додає нотатку, а <strong>Нотатки</strong> відкриває нотатки компанії просто зі списку, щоб прочитати, змінити чи видалити їх.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Звідки беруться компанії</v-card-title>
            <v-card-text>
                Граббер створює компанії разом з їхніми вакансіями. <a href="/uk-ua/grab-logs">Журнали збору</a> рахують, скільки створив кожен запуск.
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

- Slug у CMS — `companies`. `/companies` — це адреса екрана, а не slug.
- Сам екран надає застосунок. Ця сторінка лише додає довідковий текст під ним, тож не робіть його довгим.
- Цю сторінку бачать лише користувачі, які увійшли, тому вона не індексується й не потрапляє до sitemap.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/companies.md](../../cms-faq/uk_UA/companies.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `companies` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `companies`.
