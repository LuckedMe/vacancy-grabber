# Реєстрація

Сторінка `/auth/register`: що заповнити, що акаунт схвалює адміністратор, що робити далі, і форма реєстрації. Форму надає застосунок, а розміщує її контент сторінки.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-register` |
| type | page |
| isHomepage | `false` |
| title | Реєстрація |
| metaTitle | Реєстрація · Vacancy Grabber |
| metaDescription | Створіть акаунт Vacancy Grabber, щоб збирати вакансії Djinni, DOU і Laravel Ukraine та відстежувати свої відгуки. |
| metaKeywords | реєстрація, зареєструватися, Vacancy Grabber, акаунт |
| ogTitle | Створіть свій акаунт Vacancy Grabber |
| ogDescription | Збирайте вакансії Djinni, DOU і Laravel Ukraine та ведіть облік кожного відгуку. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<v-row class="mt-2">
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>1. Заповніть форму</v-card-title>
            <v-card-text> Ваша електронна пошта та пароль щонайменше з 8 символів, уведений двічі. Ім’я та прізвище
                необов’язкові. Потім пройдіть перевірку, що ви людина.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>2. Зачекайте на схвалення</v-card-title>
            <v-card-text> Кожен новий акаунт схвалює адміністратор. Повідомлення про це не надсилається, тому спробуйте
                <a href="/uk-ua/auth/login">увійти</a> трохи згодом.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>3. Підключіть Telegram</v-card-title>
            <v-card-text> Після першого входу відкрийте свій <a href="/uk-ua/auth/profile">профіль</a> і натисніть <strong>Підключити
                Telegram</strong>. Так ви зможете отримувати звіти про збір і скинути забутий пароль.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>

<v-row>
    <v-col cols="12" md="8">
        
        <div class="cms-embed auth-register-form" contenteditable="false" data-cms-embed-id="auth-register-form">
            <div class="cms-embed-label">Auth Register Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Auth Register Form Embed Content</div>
        </div>

    </v-col>
    
    <v-col cols="12" md="4">

        <v-card variant="outlined">
            <v-alert title="Лише дивитесь?" type="info" variant="tonal"><a href="/uk-ua/auth/login">Увійдіть</a> з демо-акаунтом
                <strong>demo@example.com</strong> / <strong>demo</strong>. Він скидається щодня.
            </v-alert>
        </v-card>
        
        <v-card class="mt-4" variant="outlined">
            <v-card-title>Є запитання?</v-card-title>
            <v-card-text>
                Надто довго чекаєте на схвалення або щось не працює?
                <a href="/uk-ua/contact-us">Напишіть нам</a>.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Вже маєте акаунт?</v-card-title>
            <v-card-text>
                <a href="/uk-ua/auth/login">Увійти</a>.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- Slug у CMS — `auth-register`, через дефіс. `/auth/register` — це адреса екрана, а не slug.
- `<auth-register-form></auth-register-form>` — це форма з її полями та перевіркою Turnstile: не будуйте власну форму в контенті. Якщо в контенті немає тега або сторінки не існує, застосунок сам показує форму.
- Відвідувач, який уже увійшов, ніколи не бачить цієї сторінки: застосунок перенаправляє його до профілю.
- Реєстрацій, що пройшли перевірку, дозволено не більше 5 на годину з однієї IP-адреси.
- Застосунок не надсилає новому користувачеві повідомлення про схвалення. Змініть крок 2, якщо це зміниться.
- Для звітів про збір у профілі також має бути ввімкнено сповіщення.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/auth-register.md](../../cms-faq/uk_UA/auth-register.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `auth-register` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `auth-register`.
