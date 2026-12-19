# Новий пароль

Сторінка `/auth/reset-password`, яку відкривають за посиланням із повідомлення в Telegram: форма встановлення нового пароля. Форму надає застосунок, а розміщує її контент сторінки.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-reset-password` |
| type | page |
| isHomepage | `false` |
| title | Новий пароль |
| metaTitle | Новий пароль · Vacancy Grabber |
| metaDescription | Встановіть новий пароль для акаунта Vacancy Grabber. |
| metaKeywords | новий пароль, скинути пароль, Vacancy Grabber, акаунт |
| ogTitle | Встановіть новий пароль Vacancy Grabber |
| ogDescription | Встановіть новий пароль за посиланням, яке ви отримали в Telegram. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Придумайте новий пароль щонайменше з 8 символів і введіть його двічі.
</p>

<v-row>
    <v-col cols="12" md="8">

        <div class="cms-embed auth-reset-password-form" contenteditable="false" data-cms-embed-id="auth-reset-password-form">
            <div class="cms-embed-label">Auth Reset Password Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Auth Reset Password Form Embed Content</div>
        </div>

        <p class="text-body-1 mb-4">
            <a href="/uk-ua/auth/login">Увійти</a> · <a href="/uk-ua/auth/forgot-password">Запросити нове посилання</a>
        </p>

    </v-col>
    <v-col cols="12" md="4">

        <v-card variant="tonal">
            <v-card-title>Про посилання</v-card-title>
            <v-card-text>
                Воно діє один раз, 30 хвилин. Якщо термін минув, запросіть нове.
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

- Slug у CMS — `auth-reset-password`, через дефіси. `/auth/reset-password` — це адреса екрана, а не slug.
- `<auth-reset-password-form></auth-reset-password-form>` — це форма. Якщо її немає в контенті або сторінки не існує, застосунок сам показує форму.
- Не змінюйте адресу екрана: на неї веде повідомлення в Telegram, з одноразовим токеном після `#`.
