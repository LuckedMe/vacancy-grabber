# Компании

Страница `/companies`: справочный текст под списком компаний. Её видят только вошедшие пользователи.

## CMS fields

| Field | Value |
|---|---|
| slug | `companies` |
| type | page |
| isHomepage | `false` |
| title | Компании |
| metaTitle | Компании · Vacancy Grabber |
| metaDescription | Компании, стоящие за вашими вакансиями, и ваши заметки о них. |
| metaKeywords | компании, работодатели, заметки, Vacancy Grabber |
| ogTitle | Компании за вашими вакансиями |
| ogDescription | Каждая компания, которую нашёл граббер, с вашими заметками. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Каждая компания, которую нашёл граббер, с вашими заметками о ней.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Что можно сделать</v-card-title>
            <v-card-text>
                Название компании открывает её страницу на сайте с вакансиями. <strong>Вакансии</strong> показывает только её вакансии, а <strong>Все заметки</strong> — список её заметок на странице заметок. <strong>Добавить заметку о компании</strong> добавляет заметку, а <strong>Заметки</strong> открывает заметки компании прямо из списка, чтобы прочитать, изменить или удалить их.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Откуда берутся компании</v-card-title>
            <v-card-text>
                Граббер создаёт компании вместе с их вакансиями. <a href="/ru-ua/grab-logs">Журналы сбора</a> считают, сколько создал каждый запуск.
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

- Slug в CMS — `companies`. `/companies` — это адрес экрана, а не slug.
- Сам экран предоставляет приложение. Эта страница лишь добавляет справочный текст под ним, поэтому не делайте его длинным.
- Эту страницу видят только вошедшие пользователи, поэтому она не индексируется и не попадает в sitemap.
- FAQ этой страницы ([docs/cms-faq/ru_UA/companies.md](../../cms-faq/ru_UA/companies.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `companies` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `companies`.
