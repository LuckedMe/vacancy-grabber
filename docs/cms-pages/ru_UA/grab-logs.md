# Журналы сбора

Страница `/grab-logs`: справочный текст под списком журналов. Её видят только вошедшие пользователи.

## CMS fields

| Field | Value |
|---|---|
| slug | `grab-logs` |
| type | page |
| isHomepage | `false` |
| title | Журналы сбора |
| metaTitle | Журналы сбора · Vacancy Grabber |
| metaDescription | Что сделал каждый сбор: созданные компании и вакансии, обновлённые вакансии. |
| metaKeywords | журналы сбора, история сбора, Vacancy Grabber |
| ogTitle | Что сделал каждый сбор |
| ogDescription | Компании и вакансии, созданные или обновлённые каждым сбором. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Одна запись на каждый сбор: когда он выполнялся и что изменил.
</p>

<v-row>
    <v-col cols="12" md="8">
        <v-card variant="tonal">
            <v-card-title>Как читать журнал</v-card-title>
            <v-card-text>
                Каждая запись показывает, когда выполнялся сбор, и три счётчика: <strong>Создано компаний</strong>, <strong>Создано вакансий</strong> и <strong>Обновлено вакансий</strong>. Список можно фильтровать по источнику и дате.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Просмотр результата</v-card-title>
            <v-card-text>
                <strong>Все непросмотренные вакансии</strong> открывает <a href="/ru-ua/vacancies">вакансии</a>, которые вы ещё не просматривали. <strong>Посмотреть собранные вакансии</strong> открывает непросмотренные вакансии, созданные в день этого журнала.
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

- Slug в CMS — `grab-logs`. `/grab-logs` — это адрес экрана, а не slug.
- Сам экран предоставляет приложение. Эта страница лишь добавляет справочный текст под ним, поэтому не делайте его длинным.
- Эту страницу видят только вошедшие пользователи, поэтому она не индексируется и не попадает в sitemap.
- FAQ этой страницы ([docs/cms-faq/ru_UA/grab-logs.md](../../cms-faq/ru_UA/grab-logs.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `grab-logs` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `grab-logs`.
