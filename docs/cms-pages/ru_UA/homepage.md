# Главная страница

Первая страница, которую видят посетители по адресу `/`. За несколько секунд объясняет, что делает Vacancy Grabber, и ведёт к регистрации или демо-аккаунту.

## CMS fields

| Field | Value |
|---|---|
| slug | `homepage` |
| type | page |
| isHomepage | `true` |
| title | Vacancy Grabber |
| metaTitle | Vacancy Grabber: IT-вакансии в одном месте |
| metaDescription | Собирайте вакансии с Djinni, DOU и Laravel Ukraine, отслеживайте статусы, резюме и дедлайны и получайте отчёты в Telegram о новых вакансиях. |
| metaKeywords | трекер вакансий, поиск работы, Djinni, DOU, Laravel Ukraine, IT-вакансии, учёт резюме, уведомления о вакансиях в Telegram |
| ogTitle | Vacancy Grabber: ваш поиск работы в одном месте |
| ogDescription | Добавьте поиск Djinni, DOU или Laravel Ukraine один раз. Новые вакансии приходят к вам со статусами, заметками и отчётами в Telegram. |
| ogImage | <!-- TODO: 1200×630 image, for example a dashboard screenshot --> empty for now |
| indexed | `true` |
| sitemap | change frequency: monthly, priority: 1.0 |
| sources | empty |

## content

```html
<v-sheet class="text-center py-10 px-4" rounded="lg" color="info" variant="flat">
    <h1 class="text-h3 font-weight-bold mb-4">Хватит обновлять сайты с вакансиями</h1>
    <p class="text-h6 mb-6 mx-auto" style="max-width: 720px;">
        Vacancy Grabber собирает новые вакансии с Djinni, DOU и Laravel Ukraine за вас,
        ведёт учёт того, куда вы отправили резюме, и сообщает в Telegram, когда появляется что-то новое.
    </p>
    <v-btn color="primary" size="large" class="ma-2" style="border: 1px solid white;" href="/ru-ua/auth/register">Зарегистрироваться</v-btn>
    <v-btn color="white" size="large" class="ma-2" variant="outlined" href="/ru-ua/auth/login">Попробовать демо</v-btn>
    <p class="text-body-2 mt-4">
        Демо-аккаунт: <strong>demo@example.com</strong> / <strong>demo</strong>.
        Он сбрасывается каждый день, так что смело нажимайте на всё.
    </p>
</v-sheet>

<h2 class="text-h4 text-center mt-12 mb-6">Как это работает</h2>
<v-row>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="outlined">
            <v-card-title>1. Добавьте источник</v-card-title>
            <v-card-text>
                Запустите поиск на Djinni, DOU или Laravel Ukraine со своими фильтрами (технология, уровень, удалённая работа)
                и вставьте его URL в Vacancy Grabber. В одном аккаунте может быть сколько угодно источников.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="outlined">
            <v-card-title>2. Вакансии приходят к вам</v-card-title>
            <v-card-text>
                Источники собираются по расписанию или сразу одним кликом либо командой <code>/grab</code>
                Telegram-бота. Новые вакансии добавляются, а изменённые обновляются.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="outlined">
            <v-card-title>3. Отслеживайте отклики</v-card-title>
            <v-card-text>
                Отмечайте вакансии просмотренными, ставьте статус, фиксируйте, когда отправили резюме и какой дедлайн,
                и получайте отчёт в Telegram после каждого сбора.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>

<h2 class="text-h4 text-center mt-12 mb-6">Всё для вашего поиска работы</h2>
<v-row>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Источники и сбор</v-card-title>
            <v-card-text>Поиски Djinni, DOU и Laravel Ukraine импортируются автоматически, а каждый запуск попадает в журнал сбора.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Учёт вакансий</v-card-title>
            <v-card-text>Статусы, отметка «просмотрено», дата отправки резюме и дедлайн для каждой вакансии, с фильтрами и сортировкой.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title class="text-wrap">Заметки о вакансиях и компаниях</v-card-title>
            <v-card-text>Храните заметки к собеседованиям в вакансии и заметки о компании, которые видны во всех её вакансиях.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Панель</v-card-title>
            <v-card-text>Смотрите, сколько вакансий ожидает, в процессе и выполнено, и сколько резюме вы отправляли за день и за месяц.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Telegram-бот</v-card-title>
            <v-card-text>Отчёты после каждого сбора, команда <code>/grab</code>, чтобы сразу получить обновления, и сброс пароля через Telegram.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Компании</v-card-title>
            <v-card-text>Каждая вакансия связана со своей компанией, поэтому все её открытые позиции видны в одном списке.</v-card-text>
        </v-card>
    </v-col>
</v-row>

<v-alert class="mt-12" type="info" variant="tonal" title="Поддерживаемые сайты с вакансиями">
    Djinni, DOU и Laravel Ukraine. Нужен ещё какой-то? <a href="/ru-ua/contact-us">Напишите нам</a>.
</v-alert>

<v-sheet class="text-center py-10 mt-12" rounded="lg" variant="outlined">
    <h2 class="text-h4 mb-4">Готовы начать?</h2>
    <p class="mb-6">
        Зарегистрируйтесь бесплатно. Новые аккаунты одобряет администратор:
        как только ваш станет активным, вы сможете войти.
    </p>
    <v-btn color="primary" size="large" class="ma-2" href="/ru-ua/auth/register">Создать аккаунт</v-btn>
    <v-btn size="large" class="ma-2" variant="outlined" href="/ru-ua/contact-us">Есть вопросы? Напишите нам</v-btn>
</v-sheet>
```

## Notes for editors

- Кнопка «Попробовать демо» открывает страницу входа; данные демо-аккаунта показаны под кнопками.
- Держите список сайтов с вакансиями в соответствии с грабберами (`Djinni`, `DOU`, `Laravel Ukraine`).
- Приложение не отправляет сообщение, когда аккаунт одобрен, поэтому не обещайте его.
- FAQ этой страницы ([docs/cms-faq/ru_UA/homepage.md](../../cms-faq/ru_UA/homepage.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `homepage` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `homepage`.
