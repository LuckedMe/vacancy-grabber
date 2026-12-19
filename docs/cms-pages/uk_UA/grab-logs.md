# Журнали збору

Сторінка `/grab-logs`: довідковий текст під списком журналів. Її бачать лише користувачі, які увійшли.

## CMS fields

| Field | Value |
|---|---|
| slug | `grab-logs` |
| type | page |
| isHomepage | `false` |
| title | Журнали збору |
| metaTitle | Журнали збору · Vacancy Grabber |
| metaDescription | Що зробив кожен збір: створені компанії та вакансії, оновлені вакансії. |
| metaKeywords | журнали збору, історія збору, Vacancy Grabber |
| ogTitle | Що зробив кожен збір |
| ogDescription | Компанії та вакансії, створені чи оновлені кожним збором. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Один запис на кожен збір: коли він виконувався і що змінив.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Як читати журнал</v-card-title>
            <v-card-text>
                Кожен запис показує, коли виконувався збір, і три лічильники: <strong>Створено компаній</strong>, <strong>Створено вакансій</strong> і <strong>Оновлено вакансій</strong>. Список можна фільтрувати за джерелом і датою.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Перегляд результату</v-card-title>
            <v-card-text>
                <strong>Усі непереглянуті вакансії</strong> відкриває <a href="/uk-ua/vacancies">вакансії</a>, які ви ще не переглядали. <strong>Переглянути зібрані вакансії</strong> відкриває непереглянуті вакансії, створені в день цього журналу.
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

- Slug у CMS — `grab-logs`. `/grab-logs` — це адреса екрана, а не slug.
- Сам екран надає застосунок. Ця сторінка лише додає довідковий текст під ним, тож не робіть його довгим.
- Цю сторінку бачать лише користувачі, які увійшли, тому вона не індексується й не потрапляє до sitemap.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/grab-logs.md](../../cms-faq/uk_UA/grab-logs.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `grab-logs` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `grab-logs`.
