# Головна сторінка

Перша сторінка, яку бачать відвідувачі за адресою `/`. За кілька секунд пояснює, що робить Vacancy Grabber, і веде до реєстрації або демо-акаунта.

## CMS fields

| Field | Value |
|---|---|
| slug | `homepage` |
| type | page |
| isHomepage | `true` |
| title | Vacancy Grabber |
| metaTitle | Vacancy Grabber: IT-вакансії в одному місці |
| metaDescription | Збирайте вакансії з Djinni, DOU і Laravel Ukraine, відстежуйте статуси, резюме та дедлайни й отримуйте звіти в Telegram про нові вакансії. |
| metaKeywords | трекер вакансій, пошук роботи, Djinni, DOU, Laravel Ukraine, IT-вакансії, облік резюме, сповіщення про вакансії в Telegram |
| ogTitle | Vacancy Grabber: ваш пошук роботи в одному місці |
| ogDescription | Додайте пошук Djinni, DOU або Laravel Ukraine один раз. Нові вакансії приходять до вас зі статусами, нотатками та звітами в Telegram. |
| ogImage | <!-- TODO: 1200×630 image, for example a dashboard screenshot --> empty for now |
| indexed | `true` |
| sitemap | change frequency: monthly, priority: 1.0 |
| sources | empty |

## content

```html
<v-sheet class="text-center py-10 px-4" rounded="lg" color="info" variant="flat">
    <h1 class="text-h3 font-weight-bold mb-4">Годі оновлювати сайти з вакансіями</h1>
    <p class="text-h6 mb-6 mx-auto" style="max-width: 720px;">
        Vacancy Grabber збирає нові вакансії з Djinni, DOU і Laravel Ukraine за вас,
        веде облік того, куди ви надіслали резюме, і повідомляє в Telegram, коли з’являється щось нове.
    </p>
    <v-btn color="primary" size="large" class="ma-2" style="border: 1px solid white;" href="/uk-ua/auth/register">Зареєструватися</v-btn>
    <v-btn color="white" size="large" class="ma-2" variant="outlined" href="/uk-ua/auth/login">Спробувати демо</v-btn>
    <p class="text-body-2 mt-4">
        Демо-акаунт: <strong>demo@example.com</strong> / <strong>demo</strong>.
        Він скидається щодня, тож сміливо натискайте на все.
    </p>
</v-sheet>

<h2 class="text-h4 text-center mt-12 mb-6">Як це працює</h2>
<v-row>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="outlined">
            <v-card-title>1. Додайте джерело</v-card-title>
            <v-card-text>
                Запустіть пошук на Djinni, DOU або Laravel Ukraine зі своїми фільтрами (технологія, рівень, віддалена робота)
                і вставте його URL у Vacancy Grabber. В одному акаунті може бути стільки джерел, скільки потрібно.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="outlined">
            <v-card-title>2. Вакансії приходять до вас</v-card-title>
            <v-card-text>
                Джерела збираються за розкладом або одразу одним кліком чи командою <code>/grab</code>
                Telegram-бота. Нові вакансії додаються, а змінені оновлюються.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="outlined">
            <v-card-title>3. Відстежуйте відгуки</v-card-title>
            <v-card-text>
                Позначайте вакансії переглянутими, ставте статус, фіксуйте, коли надіслали резюме і який дедлайн,
                та отримуйте звіт у Telegram після кожного збору.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>

<h2 class="text-h4 text-center mt-12 mb-6">Усе для вашого пошуку роботи</h2>
<v-row>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Джерела та збір</v-card-title>
            <v-card-text>Пошуки Djinni, DOU і Laravel Ukraine імпортуються автоматично, а кожен запуск потрапляє в журнал збору.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Облік вакансій</v-card-title>
            <v-card-text>Статуси, позначка «переглянуто», дата надсилання резюме та дедлайн для кожної вакансії, з фільтрами й сортуванням.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title class="text-wrap">Нотатки про вакансії та компанії</v-card-title>
            <v-card-text>Зберігайте нотатки до співбесід у вакансії та нотатки про компанію, які видно в усіх її вакансіях.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Панель</v-card-title>
            <v-card-text>Дивіться, скільки вакансій очікує, у процесі й виконано, і скільки резюме ви надсилали за день та за місяць.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Telegram-бот</v-card-title>
            <v-card-text>Звіти після кожного збору, команда <code>/grab</code>, щоб одразу отримати оновлення, і скидання пароля через Telegram.</v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" sm="6" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Компанії</v-card-title>
            <v-card-text>Кожна вакансія пов’язана зі своєю компанією, тож усі її відкриті позиції видно в одному списку.</v-card-text>
        </v-card>
    </v-col>
</v-row>

<v-alert class="mt-12" type="info" variant="tonal" title="Підтримувані сайти з вакансіями">
    Djinni, DOU і Laravel Ukraine. Потрібен ще якийсь? <a href="/uk-ua/contact-us">Напишіть нам</a>.
</v-alert>

<v-sheet class="text-center py-10 mt-12" rounded="lg" variant="outlined">
    <h2 class="text-h4 mb-4">Готові почати?</h2>
    <p class="mb-6">
        Зареєструйтеся безкоштовно. Нові акаунти схвалює адміністратор:
        щойно ваш стане активним, ви зможете увійти.
    </p>
    <v-btn color="primary" size="large" class="ma-2" href="/uk-ua/auth/register">Створити акаунт</v-btn>
    <v-btn size="large" class="ma-2" variant="outlined" href="/uk-ua/contact-us">Є запитання? Напишіть нам</v-btn>
</v-sheet>
```

## Notes for editors

- Кнопка «Спробувати демо» відкриває сторінку входу; дані демо-акаунта показано під кнопками.
- Тримайте список сайтів з вакансіями відповідним до грабберів (`Djinni`, `DOU`, `Laravel Ukraine`).
- Застосунок не надсилає повідомлення, коли акаунт схвалено, тому не обіцяйте його.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/homepage.md](../../cms-faq/uk_UA/homepage.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `homepage` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `homepage`.
