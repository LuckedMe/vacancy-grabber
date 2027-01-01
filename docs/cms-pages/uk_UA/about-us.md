# Про нас

Сторінка `/about-us`: навіщо існує Vacancy Grabber, що він робить і як ставиться до сайтів з вакансіями та даних користувачів.

## CMS fields

| Field | Value |
|---|---|
| slug | `about-us` |
| type | page |
| isHomepage | `false` |
| title | Про Vacancy Grabber |
| metaTitle | Про Vacancy Grabber |
| metaDescription | Навіщо існує Vacancy Grabber: одне місце, щоб збирати вакансії Djinni, DOU і Laravel Ukraine та вести облік кожного відгуку. |
| metaKeywords | про нас, Vacancy Grabber, інструмент пошуку роботи, трекер вакансій |
| ogTitle | Про Vacancy Grabber |
| ogDescription | Одне місце, щоб збирати вакансії та вести облік кожного відгуку. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<h2 class="text-h4 mb-4">Навіщо ми це створили</h2>
<p class="text-body-1 mb-4">
    Пошук роботи означає щодня перевіряти кілька сайтів з вакансіями, знову відкривати ті самі оголошення
    і вести таблицю, куди ви надіслали резюме. Рано чи пізно щось губиться:
    вакансія, яка сподобалась, зникає, дедлайн минає, або ви відгукуєтесь у ту саму компанію двічі.
</p>
<p class="text-body-1 mb-8">
    Vacancy Grabber бере на себе рутину. Ви один раз описуєте, що шукаєте,
    і він приносить вакансії та пам’ятає, що ви зробили з кожною з них.
</p>
<!-- TODO: add a sentence about the author or the team, if you want to -->

<h2 class="text-h4 mb-4">Що він робить</h2>
<v-list class="mb-8" lines="two">
    <v-list-item title="Збирає вакансії" subtitle="З ваших пошуків Djinni, DOU і Laravel Ukraine, за розкладом або на вимогу."></v-list-item>
    <v-list-item title="Веде облік відгуків" subtitle="Статус, позначка «переглянуто», дата надсилання резюме, дедлайн і нотатки для кожної вакансії."></v-list-item>
    <v-list-item title="Пам’ятає компанії" subtitle="Нотатки про компанію показуються в усіх її вакансіях."></v-list-item>
    <v-list-item title="Показує ваш прогрес" subtitle="Панель зі статусами вакансій і кількістю резюме за день та за місяць."></v-list-item>
    <v-list-item title="Тримає в курсі" subtitle="Звіти в Telegram після кожного збору та бот для миттєвих оновлень."></v-list-item>
</v-list>

<h2 class="text-h4 mb-4">Як ми працюємо</h2>
<v-row class="mb-8">
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Ввічливі до сайтів з вакансіями</v-card-title>
            <v-card-text>
                Ми читаємо лише відкриті сторінки пошуку, які ви додаєте, а збір обмежено за частотою,
                тож сайти з вакансіями не заливаються запитами.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Ваші дані — ваші</v-card-title>
            <v-card-text>
                Інші користувачі не бачать ваших джерел, статусів і нотаток.
                Адміністратори сервісу бачать — щоб його підтримувати та обслуговувати.
                <!-- TODO: add here what you promise about the data (publishing, sharing, deletion), as in your privacy policy -->
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>Схвалені акаунти</v-card-title>
            <v-card-text>
                Кожен новий акаунт схвалює адміністратор.
                Так сервіс лишається невеликим, швидким і без спаму.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>

<v-sheet class="text-center py-8" rounded="lg" variant="outlined">
    <h2 class="text-h5 mb-4">Переконайтеся самі</h2>
    <v-btn color="primary" class="ma-2" href="/uk-ua/auth/register">Зареєструватися</v-btn>
    <v-btn color="primary" class="ma-2" variant="outlined" href="/uk-ua/auth/login">Спробувати демо</v-btn>
    <v-btn class="ma-2" variant="outlined" href="/uk-ua/contact-us">Напишіть нам</v-btn>
    <p class="text-body-2 mt-4">Демо-акаунт: <strong>demo@example.com</strong> / <strong>demo</strong>.</p>
</v-sheet>
```

## Notes for editors

- Блок «Ваші дані — ваші» описує правила доступу: адміністратори (`ROLE_ADMIN`, `ROLE_SUPERVISOR`) бачать дані кожного акаунта. Додавайте обіцянки на кшталт «ми їх не продаємо» лише якщо так сказано в політиці конфіденційності.
- Чернетка навмисно не називає компанію, команду чи дати; додайте їх там, де стоїть коментар TODO.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/about-us.md](../../cms-faq/uk_UA/about-us.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `about-us` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `about-us`.
