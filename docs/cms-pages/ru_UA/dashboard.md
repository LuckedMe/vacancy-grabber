# Панель

Страница `/dashboard`: справочный текст под графиками. Её видят только вошедшие пользователи.

## CMS fields

| Field | Value |
|---|---|
| slug | `dashboard` |
| type | page |
| isHomepage | `false` |
| title | Панель |
| metaTitle | Панель · Vacancy Grabber |
| metaDescription | Ваши вакансии по статусам и отправленные резюме: за последние 30 дней, по месяцам и за всё время. |
| metaKeywords | панель, статистика, отправленные резюме, Vacancy Grabber |
| ogTitle | Ваш поиск работы в цифрах |
| ogDescription | Вакансии по статусам и отправленные резюме во времени. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Ваш поиск работы в цифрах: вакансии по статусам и резюме, которые вы отправили.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Что показывают графики</v-card-title>
            <v-card-text>
                <strong>Статус вакансий</strong> считает ваши вакансии по статусам: «Ожидает», «В процессе» и «Выполнено». <strong>Отправленные резюме за последние 30 дней</strong>, <strong>Отправленные резюме по месяцам</strong> и <strong>Отправленные резюме за всё время, по дням</strong> показывают, сколько резюме вы отправили. Если резюме не отправляли, вместо графика появляется короткая заметка.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Откуда берутся цифры</v-card-title>
            <v-card-text>
                Измените статус вакансии или отметьте её резюме как отправленное на странице <a href="/ru-ua/vacancies">«Вакансии»</a> — и графики обновятся. Новые вакансии приходят из ваших <a href="/ru-ua/sources">источников</a>.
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

- Slug в CMS — `dashboard`. `/dashboard` — это адрес экрана, а не slug.
- Сам экран предоставляет приложение. Эта страница лишь добавляет справочный текст под ним, поэтому не делайте его длинным.
- Эту страницу видят только вошедшие пользователи, поэтому она не индексируется и не попадает в sitemap.
- FAQ этой страницы ([docs/cms-faq/ru_UA/dashboard.md](../../cms-faq/ru_UA/dashboard.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `dashboard` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `dashboard`.
