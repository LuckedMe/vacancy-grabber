# Вакансії

Сторінка `/vacancies`: довідковий текст під списком вакансій. Її бачать лише користувачі, які увійшли.

## CMS fields

| Field | Value |
|---|---|
| slug | `vacancies` |
| type | page |
| isHomepage | `false` |
| title | Вакансії |
| metaTitle | Вакансії · Vacancy Grabber |
| metaDescription | Знаходьте, фільтруйте й відстежуйте вакансії, зібрані граббером: статус, нотатки, резюме й дедлайн. |
| metaKeywords | вакансії, Djinni, DOU, Laravel Ukraine, відгуки, Vacancy Grabber |
| ogTitle | Ваші вакансії в одному місці |
| ogDescription | Фільтруйте вакансії, додавайте нотатки й відстежуйте кожен відгук. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Кожна вакансія, яку знайшов граббер, з вашим статусом, нотатками та обліком резюме.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Як знайти вакансію</v-card-title>
            <v-card-text>
                Відкрийте фільтри, щоб звузити список за групами <strong>Вакансія</strong> (статус, джерело, компанія, переглянуто), <strong>Створено</strong> (дати), <strong>Резюме</strong> (надіслано чи ні, і коли) та <strong>Дедлайн</strong>. Клік на назву компанії показує лише її вакансії. Нові вакансії надходять із ваших <a href="/uk-ua/sources">джерел</a>.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Робота з вакансією</v-card-title>
            <v-card-text>
                Перемикач позначає вакансію як переглянуту. Кнопки під нею додають деталі, нотатки про вакансію та про компанію, показують нотатки, змінюють <strong>Статус</strong> і дозволяють редагувати або видалити вакансію. Вакансію можна й створити самому кнопкою <strong>Створити</strong>.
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

- Slug у CMS — `vacancies`. `/vacancies` — це адреса екрана, а не slug.
- Сам екран надає застосунок. Ця сторінка лише додає довідковий текст під ним, тож не робіть його довгим.
- Цю сторінку бачать лише користувачі, які увійшли, тому вона не індексується й не потрапляє до sitemap.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/vacancies.md](../../cms-faq/uk_UA/vacancies.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `vacancies` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `vacancies`.
