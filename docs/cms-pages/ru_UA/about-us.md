# О нас

Страница `/about-us`: зачем существует Vacancy Grabber, что он делает и как относится к сайтам с вакансиями и данным пользователей.

## CMS fields

| Field | Value |
|---|---|
| slug | `about-us` |
| type | page |
| isHomepage | `false` |
| title | О Vacancy Grabber |
| metaTitle | О Vacancy Grabber |
| metaDescription | Зачем существует Vacancy Grabber: одно место, чтобы собирать вакансии Djinni, DOU и Laravel Ukraine и вести учёт каждого отклика. |
| metaKeywords | о нас, Vacancy Grabber, инструмент поиска работы, трекер вакансий |
| ogTitle | О Vacancy Grabber |
| ogDescription | Одно место, чтобы собирать вакансии и вести учёт каждого отклика. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<h2 class="text-h4 mb-4">Зачем мы это создали</h2>
<p class="text-body-1 mb-4">
    Поиск работы означает каждый день проверять несколько сайтов с вакансиями, снова открывать те же объявления
    и вести таблицу, куда вы отправили резюме. Рано или поздно что-то теряется:
    понравившаяся вакансия исчезает, дедлайн проходит, или вы откликаетесь на одну и ту же компанию дважды.
</p>
<p class="text-body-1 mb-8">
    Vacancy Grabber берёт рутину на себя. Вы один раз описываете, что ищете,
    и он приносит вакансии и помнит, что вы сделали с каждой из них.
</p>
<!-- TODO: add a sentence about the author or the team, if you want to -->

<h2 class="text-h4 mb-4">Что он делает</h2>
<v-list class="mb-8" lines="two">
    <v-list-item title="Собирает вакансии" subtitle="Из ваших поисков Djinni, DOU и Laravel Ukraine, по расписанию или по требованию."></v-list-item>
    <v-list-item title="Ведёт учёт откликов" subtitle="Статус, отметка «просмотрено», дата отправки резюме, дедлайн и заметки для каждой вакансии."></v-list-item>
    <v-list-item title="Помнит компании" subtitle="Заметки о компании показываются во всех её вакансиях."></v-list-item>
    <v-list-item title="Показывает ваш прогресс" subtitle="Панель со статусами вакансий и количеством резюме за день и за месяц."></v-list-item>
    <v-list-item title="Держит в курсе" subtitle="Отчёты в Telegram после каждого сбора и бот для мгновенных обновлений."></v-list-item>
</v-list>

<h2 class="text-h4 mb-4">Как мы работаем</h2>
<v-row class="mb-8">
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Вежливы к сайтам с вакансиями</v-card-title>
            <v-card-text>
                Мы читаем только открытые страницы поиска, которые вы добавляете, а сбор ограничен по частоте,
                поэтому сайты с вакансиями не заваливаются запросами.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Ваши данные — ваши</v-card-title>
            <v-card-text>
                Другие пользователи не видят ваших источников, статусов и заметок.
                Администраторы сервиса видят — чтобы поддерживать и обслуживать его.
                <!-- TODO: add here what you promise about the data (publishing, sharing, deletion), as in your privacy policy -->
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Одобренные аккаунты</v-card-title>
            <v-card-text>
                Каждый новый аккаунт одобряет администратор.
                Так сервис остаётся небольшим, быстрым и без спама.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>

<v-sheet class="text-center py-8" rounded="lg" variant="outlined">
    <h2 class="text-h5 mb-4">Убедитесь сами</h2>
    <v-btn color="primary" class="ma-2" href="/ru-ua/auth/register">Зарегистрироваться</v-btn>
    <v-btn color="primary" class="ma-2" variant="outlined" href="/ru-ua/auth/login">Попробовать демо</v-btn>
    <v-btn class="ma-2" variant="outlined" href="/ru-ua/contact-us">Напишите нам</v-btn>
    <p class="text-body-2 mt-4">Демо-аккаунт: <strong>demo@example.com</strong> / <strong>demo</strong>.</p>
</v-sheet>
```

## Notes for editors

- Блок «Ваши данные — ваши» описывает правила доступа: администраторы (`ROLE_ADMIN`, `ROLE_SUPERVISOR`) видят данные каждого аккаунта. Добавляйте обещания вроде «мы их не продаём» только если так сказано в политике конфиденциальности.
- Черновик намеренно не называет компанию, команду или даты; добавьте их там, где стоит комментарий TODO.
- FAQ этой страницы ([docs/cms-faq/ru_UA/about-us.md](../../cms-faq/ru_UA/about-us.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `about-us` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `about-us`.
