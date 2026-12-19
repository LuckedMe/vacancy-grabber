# Профіль

Сторінка `/auth/profile`: ім’я, електронна пошта, мова та налаштування Telegram користувача. Форму надає застосунок, а розміщує її контент сторінки.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-profile` |
| type | page |
| isHomepage | `false` |
| title | Профіль |
| metaTitle | Профіль · Vacancy Grabber |
| metaDescription | Ваше ім’я, електронна пошта, мова та налаштування Telegram. |
| metaKeywords | профіль, акаунт, Telegram, Vacancy Grabber |
| ogTitle | Ваш профіль Vacancy Grabber |
| ogDescription | Ваше ім’я, електронна пошта, мова та налаштування Telegram. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Підтримуйте свої дані актуальними, оберіть мову сайту та своїх повідомлень у Telegram і підключіть Telegram, щоб дізнаватися про нові вакансії.
</p>

<v-row>
    <v-col cols="12" md="8">

        <div class="cms-embed auth-profile-form" contenteditable="false" data-cms-embed-id="auth-profile-form">
            <div class="cms-embed-label">Auth Profile Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Auth Profile Form Embed Content</div>
        </div>

    </v-col>
    <v-col cols="12" md="4">

        <v-card variant="tonal">
            <v-card-title>Звіти в Telegram</v-card-title>
            <v-card-text>
                Натисніть <strong>Підключити Telegram</strong>, потім «Старт» у боті й увімкніть
                <strong>Сповіщення</strong>. Ви отримуватимете звіт після кожного збору й зможете скинути забутий
                пароль.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Зміна електронної пошти</v-card-title>
            <v-card-text>
                Електронна пошта — це ваш логін. Щоб змінити її, введіть поточний пароль; після цього вас буде виведено
                із системи, і ви увійдете з новою поштою.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Є запитання?</v-card-title>
            <v-card-text>
                Щось не працює? <a href="/uk-ua/contact-us">Напишіть нам</a>.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- Slug у CMS — `auth-profile`, через дефіс. `/auth/profile` — це адреса екрана, а не slug.
- `<auth-profile-form></auth-profile-form>` — це форма. Якщо її немає в контенті або сторінки не існує, застосунок сам показує форму.
- Цю сторінку бачать лише користувачі, які увійшли.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/auth-profile.md](../../cms-faq/uk_UA/auth-profile.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `auth-profile` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `auth-profile`.
