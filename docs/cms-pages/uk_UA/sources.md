# Джерела

Сторінка `/sources`: довідковий текст під списком джерел. Її бачать лише користувачі, які увійшли.

## CMS fields

| Field | Value |
|---|---|
| slug | `sources` |
| type | page |
| isHomepage | `false` |
| title | Джерела |
| metaTitle | Джерела · Vacancy Grabber |
| metaDescription | Додавайте пошуки Djinni і DOU, збирайте їх одразу та вмикайте чи вимикайте. |
| metaKeywords | джерела, Djinni, DOU, збір, Vacancy Grabber |
| ogTitle | Ваші пошуки Djinni і DOU |
| ogDescription | Додайте пошук, зберіть його зараз або залиште на розклад. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Джерело — це один пошук на підтримуваному сайті з вакансіями. Граббер читає його й зберігає знайдені вакансії.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Додайте джерело</v-card-title>
            <v-card-text>
                Натисніть <strong>Створити</strong>, введіть <strong>Назва джерела</strong>, оберіть <strong>Обробник</strong> для сайту з вакансіями (Djinni або DOU) і введіть <strong>URL</strong> результатів вашого пошуку. Laravel Ukraine зараз недоступний: сайт відхиляє наші запити.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Зберіть вакансії</v-card-title>
            <v-card-text>
                <strong>Зібрати</strong> одразу читає джерело після вашого підтвердження й повідомляє, скільки вакансій створено й оновлено. Активні джерела також збираються за розкладом; вимкнений перемикач <strong>Активне</strong> виключає джерело з нього. У списку видно, коли джерело збирали востаннє. Кожен запуск потрапляє до <a href="/uk-ua/grab-logs">журналів збору</a>.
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

- Slug у CMS — `sources`. `/sources` — це адреса екрана, а не slug.
- Сам екран надає застосунок. Ця сторінка лише додає довідковий текст під ним, тож не робіть його довгим.
- Цю сторінку бачать лише користувачі, які увійшли, тому вона не індексується й не потрапляє до sitemap.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/sources.md](../../cms-faq/uk_UA/sources.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `sources` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `sources`.
