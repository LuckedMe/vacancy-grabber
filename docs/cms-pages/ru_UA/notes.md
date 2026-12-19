# Заметки

Страница `/notes`: справочный текст под списком заметок. Её видят только вошедшие пользователи.

## CMS fields

| Field | Value |
|---|---|
| slug | `notes` |
| type | page |
| isHomepage | `false` |
| title | Заметки |
| metaTitle | Заметки · Vacancy Grabber |
| metaDescription | Ваши заметки о вакансиях и компаниях в одном списке, каждая с компанией. |
| metaKeywords | заметки, компании, вакансии, Vacancy Grabber |
| ogTitle | Ваши заметки в одном списке |
| ogDescription | Каждая заметка вместе с компанией, к которой она относится. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Ваши заметки в одном списке, каждая с компанией, к которой она относится.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Как найти заметку</v-card-title>
            <v-card-text>
                Отфильтруйте список по компании. Заметка показывает свою компанию; <strong>Вакансии</strong> открывает вакансии этой компании, а <strong>Заметки о компании</strong> — её заметки.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Как написать заметку</v-card-title>
            <v-card-text>
                Заметки добавляют на странице <a href="/ru-ua/vacancies">«Вакансии»</a> — о вакансии или её компании, и на странице <a href="/ru-ua/companies">«Компании»</a> — о компании.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card variant="outlined">
            <v-card-title>Есть вопросы?</v-card-title>
            <v-card-text>
                Что-то не работает? <a href="/ru-ua/contact-us">Напишите нам</a>.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>
```

## Notes for editors

- Slug в CMS — `notes`. `/notes` — это адрес экрана, а не slug.
- Сам экран предоставляет приложение. Эта страница лишь добавляет справочный текст под ним, поэтому не делайте его длинным.
- Эту страницу видят только вошедшие пользователи, поэтому она не индексируется и не попадает в sitemap.
- FAQ этой страницы ([docs/cms-faq/ru_UA/notes.md](../../cms-faq/ru_UA/notes.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `notes` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `notes`.
