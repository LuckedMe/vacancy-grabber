# Новый пароль

Страница `/auth/reset-password`, которую открывают по ссылке из сообщения в Telegram: форма установки нового пароля. Форму предоставляет приложение, а размещает её контент страницы.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-reset-password` |
| type | page |
| isHomepage | `false` |
| title | Новый пароль |
| metaTitle | Новый пароль · Vacancy Grabber |
| metaDescription | Установите новый пароль для аккаунта Vacancy Grabber. |
| metaKeywords | новый пароль, сбросить пароль, Vacancy Grabber, аккаунт |
| ogTitle | Установите новый пароль Vacancy Grabber |
| ogDescription | Установите новый пароль по ссылке, которую вы получили в Telegram. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Придумайте новый пароль не короче 8 символов и введите его дважды.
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
            <a href="/ru-ua/auth/login">Войти</a> · <a href="/ru-ua/auth/forgot-password">Запросить новую ссылку</a>
        </p>

    </v-col>
    <v-col cols="12" md="4">

        <v-card variant="tonal">
            <v-card-title>О ссылке</v-card-title>
            <v-card-text>
                Она действует один раз, 30 минут. Если срок истёк, запросите новую.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Есть вопросы?</v-card-title>
            <v-card-text>
                Что-то не работает? <a href="/ru-ua/contact-us">Напишите нам</a>.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- Slug в CMS — `auth-reset-password`, через дефисы. `/auth/reset-password` — это адрес экрана, а не slug.
- `<auth-reset-password-form></auth-reset-password-form>` — это форма. Если её нет в контенте или страницы не существует, приложение само показывает форму.
- Не меняйте адрес экрана: на него ведёт сообщение в Telegram, с одноразовым токеном после `#`.
