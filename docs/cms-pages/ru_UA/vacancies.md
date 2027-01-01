# Вакансии

Страница `/vacancies`: справочный текст под списком вакансий. Её видят только вошедшие пользователи.

## CMS fields

| Field | Value |
|---|---|
| slug | `vacancies` |
| type | page |
| isHomepage | `false` |
| title | Вакансии |
| metaTitle | Вакансии · Vacancy Grabber |
| metaDescription | Находите, фильтруйте и отслеживайте вакансии, собранные граббером: статус, заметки, резюме и дедлайн. |
| metaKeywords | вакансии, Djinni, DOU, Laravel Ukraine, отклики, Vacancy Grabber |
| ogTitle | Ваши вакансии в одном месте |
| ogDescription | Фильтруйте вакансии, добавляйте заметки и отслеживайте каждый отклик. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Каждая вакансия, которую нашёл граббер, с вашим статусом, заметками и учётом резюме.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Как найти вакансию</v-card-title>
            <v-card-text>
                Откройте фильтры, чтобы сузить список по группам <strong>Вакансия</strong> (статус, источник, компания, просмотрено), <strong>Создано</strong> (даты), <strong>Резюме</strong> (отправлено или нет, и когда) и <strong>Дедлайн</strong>. Клик по названию компании показывает только её вакансии. Новые вакансии приходят из ваших <a href="/ru-ua/sources">источников</a>.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Работа с вакансией</v-card-title>
            <v-card-text>
                Переключатель отмечает вакансию как просмотренную. Кнопки под ней добавляют детали, заметки о вакансии и о компании, показывают заметки, меняют <strong>Статус</strong> и позволяют редактировать или удалить вакансию. Вакансию можно и создать самому кнопкой <strong>Создать</strong>.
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

- Slug в CMS — `vacancies`. `/vacancies` — это адрес экрана, а не slug.
- Сам экран предоставляет приложение. Эта страница лишь добавляет справочный текст под ним, поэтому не делайте его длинным.
- Эту страницу видят только вошедшие пользователи, поэтому она не индексируется и не попадает в sitemap.
- FAQ этой страницы ([docs/cms-faq/ru_UA/vacancies.md](../../cms-faq/ru_UA/vacancies.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `vacancies` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `vacancies`.
