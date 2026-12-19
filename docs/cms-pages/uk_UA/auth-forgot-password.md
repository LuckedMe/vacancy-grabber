# Забули пароль

Сторінка `/auth/forgot-password`: форма, що запитує посилання для скидання пароля, і що робити, якщо посилання не надійшло. Форму надає застосунок, а розміщує її контент сторінки.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-forgot-password` |
| type | page |
| isHomepage | `false` |
| title | Забули пароль |
| metaTitle | Забули пароль · Vacancy Grabber |
| metaDescription | Отримайте в Telegram посилання, щоб встановити новий пароль для акаунта Vacancy Grabber. |
| metaKeywords | забули пароль, скинути пароль, Vacancy Grabber, акаунт |
| ogTitle | Скиньте пароль Vacancy Grabber |
| ogDescription | Ми надсилаємо в Telegram посилання, щоб встановити новий пароль. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.3 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Ми надішлемо у ваш Telegram посилання, щоб встановити новий пароль.
</p>

<v-row>
    <v-col cols="12" md="8">

        <div class="cms-embed auth-forgot-password-form" contenteditable="false" data-cms-embed-id="auth-forgot-password-form">
            <div class="cms-embed-label">Auth Forgot Password Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Auth Forgot Password Form Embed Content</div>
        </div>

        <p class="text-body-1 mb-4">
            Згадали? <a href="/uk-ua/auth/login">Увійти</a>.
        </p>

    </v-col>
    <v-col cols="12" md="4">

        <v-card variant="tonal">
            <v-card-title>Як це працює</v-card-title>
            <v-card-text>
                Посилання діє один раз, 30 хвилин. Його надсилають, лише якщо ви раніше натиснули
                <strong>Підключити Telegram</strong> у своєму профілі.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Немає повідомлення?</v-card-title>
            <v-card-text>
                Ваш акаунт ще не активний або до нього не підключено Telegram, або ви запитували надто часто.
                <a href="/uk-ua/contact-us">Напишіть нам</a>, і адміністратор встановить новий пароль.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- Slug у CMS — `auth-forgot-password`, через дефіси. `/auth/forgot-password` — це адреса екрана, а не slug.
- `<auth-forgot-password-form></auth-forgot-password-form>` — це форма. Якщо її немає в контенті або сторінки не існує, застосунок сам показує форму.
- Форма відповідає однаково, чи існує акаунт, чи ні: не обіцяйте повідомлення для кожної адреси електронної пошти.
- Посилання надсилається лише на активний акаунт, підключений через **Підключити Telegram**. На один акаунт надсилають щонайбільше 3 посилання на годину, а з однієї IP-адреси приймають 5 запитів на годину.
- Відвідувач, який уже увійшов, ніколи не бачить цієї сторінки: застосунок перенаправляє його на головну.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/auth-forgot-password.md](../../cms-faq/uk_UA/auth-forgot-password.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `auth-forgot-password` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `auth-forgot-password`.
