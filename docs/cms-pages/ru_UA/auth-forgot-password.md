# Забыли пароль

Страница `/auth/forgot-password`: форма, запрашивающая ссылку для сброса пароля, и что делать, если ссылка не пришла. Форму предоставляет приложение, а размещает её контент страницы.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-forgot-password` |
| type | page |
| isHomepage | `false` |
| title | Забыли пароль |
| metaTitle | Забыли пароль · Vacancy Grabber |
| metaDescription | Получите в Telegram ссылку, чтобы установить новый пароль для аккаунта Vacancy Grabber. |
| metaKeywords | забыли пароль, сбросить пароль, Vacancy Grabber, аккаунт |
| ogTitle | Сбросьте пароль Vacancy Grabber |
| ogDescription | Мы отправляем в Telegram ссылку, чтобы установить новый пароль. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.3 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Мы отправим в ваш Telegram ссылку, чтобы установить новый пароль.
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
            Вспомнили? <a href="/ru-ua/auth/login">Войти</a>.
        </p>

    </v-col>
    <v-col cols="12" md="4">

        <v-card variant="tonal">
            <v-card-title>Как это работает</v-card-title>
            <v-card-text>
                Ссылка действует один раз, 30 минут. Её отправляют, только если вы раньше нажали
                <strong>Подключить Telegram</strong> в своём профиле.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Нет сообщения?</v-card-title>
            <v-card-text>
                Ваш аккаунт ещё не активен или к нему не подключён Telegram, либо вы запрашивали слишком часто.
                <a href="/ru-ua/contact-us">Напишите нам</a>, и администратор установит новый пароль.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- Slug в CMS — `auth-forgot-password`, через дефисы. `/auth/forgot-password` — это адрес экрана, а не slug.
- `<auth-forgot-password-form></auth-forgot-password-form>` — это форма. Если её нет в контенте или страницы не существует, приложение само показывает форму.
- Форма отвечает одинаково, существует аккаунт или нет: не обещайте сообщение для каждого адреса электронной почты.
- Ссылка отправляется только на активный аккаунт, подключённый через **Подключить Telegram**. На один аккаунт отправляют не более 3 ссылок в час, а с одного IP-адреса принимают 5 запросов в час.
- Посетитель, который уже вошёл, никогда не видит эту страницу: приложение перенаправляет его на главную.
- FAQ этой страницы ([docs/cms-faq/ru_UA/auth-forgot-password.md](../../cms-faq/ru_UA/auth-forgot-password.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `auth-forgot-password` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `auth-forgot-password`.
