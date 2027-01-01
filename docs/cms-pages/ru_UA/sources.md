# Источники

Страница `/sources`: справочный текст под списком источников. Её видят только вошедшие пользователи.

## CMS fields

| Field | Value |
|---|---|
| slug | `sources` |
| type | page |
| isHomepage | `false` |
| title | Источники |
| metaTitle | Источники · Vacancy Grabber |
| metaDescription | Добавляйте поиски Djinni и DOU, собирайте их сразу и включайте или выключайте. |
| metaKeywords | источники, Djinni, DOU, сбор, Vacancy Grabber |
| ogTitle | Ваши поиски Djinni и DOU |
| ogDescription | Добавьте поиск, соберите его сейчас или оставьте на расписание. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Источник — это один поиск на поддерживаемом сайте с вакансиями. Граббер читает его и сохраняет найденные вакансии.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Добавьте источник</v-card-title>
            <v-card-text>
                Нажмите <strong>Создать</strong>, введите <strong>Название источника</strong>, выберите <strong>Обработчик</strong> для сайта с вакансиями (Djinni или DOU) и введите <strong>URL</strong> результатов вашего поиска. Laravel Ukraine сейчас недоступен: сайт отклоняет наши запросы.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Соберите вакансии</v-card-title>
            <v-card-text>
                <strong>Собрать</strong> сразу читает источник после вашего подтверждения и сообщает, сколько вакансий создано и обновлено. Активные источники также собираются по расписанию; выключенный переключатель <strong>Активен</strong> исключает источник из него. В списке видно, когда источник собирали в последний раз. Каждый запуск попадает в <a href="/ru-ua/grab-logs">журналы сбора</a>.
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

- Slug в CMS — `sources`. `/sources` — это адрес экрана, а не slug.
- Сам экран предоставляет приложение. Эта страница лишь добавляет справочный текст под ним, поэтому не делайте его длинным.
- Эту страницу видят только вошедшие пользователи, поэтому она не индексируется и не попадает в sitemap.
- FAQ этой страницы ([docs/cms-faq/ru_UA/sources.md](../../cms-faq/ru_UA/sources.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `sources` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `sources`.
