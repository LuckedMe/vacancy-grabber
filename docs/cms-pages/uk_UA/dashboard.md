# Панель

Сторінка `/dashboard`: довідковий текст під графіками. Її бачать лише користувачі, які увійшли.

## CMS fields

| Field | Value |
|---|---|
| slug | `dashboard` |
| type | page |
| isHomepage | `false` |
| title | Панель |
| metaTitle | Панель · Vacancy Grabber |
| metaDescription | Ваші вакансії за статусом і надіслані резюме: за останні 30 днів, за місяцями та за весь час. |
| metaKeywords | панель, статистика, надіслані резюме, Vacancy Grabber |
| ogTitle | Ваш пошук роботи в цифрах |
| ogDescription | Вакансії за статусом і надіслані резюме в часі. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Ваш пошук роботи в цифрах: вакансії за статусом і резюме, які ви надіслали.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Що показують графіки</v-card-title>
            <v-card-text>
                <strong>Статус вакансій</strong> рахує ваші вакансії за статусом: «Очікує», «У процесі» і «Виконано». <strong>Надіслані резюме за останні 30 днів</strong>, <strong>Надіслані резюме за місяцями</strong> і <strong>Надіслані резюме за весь час, по днях</strong> показують, скільки резюме ви надіслали. Якщо резюме не надсилали, замість графіка з’являється коротка примітка.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Звідки беруться цифри</v-card-title>
            <v-card-text>
                Змініть статус вакансії або позначте її резюме як надіслане на сторінці <a href="/uk-ua/vacancies">«Вакансії»</a> — і графіки оновляться. Нові вакансії надходять із ваших <a href="/uk-ua/sources">джерел</a>.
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

- Slug у CMS — `dashboard`. `/dashboard` — це адреса екрана, а не slug.
- Сам екран надає застосунок. Ця сторінка лише додає довідковий текст під ним, тож не робіть його довгим.
- Цю сторінку бачать лише користувачі, які увійшли, тому вона не індексується й не потрапляє до sitemap.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/dashboard.md](../../cms-faq/uk_UA/dashboard.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `dashboard` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `dashboard`.
