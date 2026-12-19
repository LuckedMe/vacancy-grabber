# Профиль

Страница `/auth/profile`: имя, электронная почта, язык и настройки Telegram пользователя. Форму предоставляет приложение, а размещает её контент страницы.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-profile` |
| type | page |
| isHomepage | `false` |
| title | Профиль |
| metaTitle | Профиль · Vacancy Grabber |
| metaDescription | Ваше имя, электронная почта, язык и настройки Telegram. |
| metaKeywords | профиль, аккаунт, Telegram, Vacancy Grabber |
| ogTitle | Ваш профиль Vacancy Grabber |
| ogDescription | Ваше имя, электронная почта, язык и настройки Telegram. |
| ogImage | empty |
| indexed | `false` |
| sitemap | not listed |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Поддерживайте свои данные в актуальном состоянии, выберите язык сайта и своих сообщений в Telegram и подключите Telegram, чтобы узнавать о новых вакансиях.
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
            <v-card-title>Отчёты в Telegram</v-card-title>
            <v-card-text>
                Нажмите <strong>Подключить Telegram</strong>, затем «Старт» в боте и включите
                <strong>Уведомления</strong>. Вы будете получать отчёт после каждого сбора и сможете сбросить забытый
                пароль.
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Смена электронной почты</v-card-title>
            <v-card-text>
                Электронная почта — это ваш логин. Чтобы изменить её, введите текущий пароль; после этого вы будете
                выведены из системы и войдёте с новой почтой.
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

- Slug в CMS — `auth-profile`, через дефис. `/auth/profile` — это адрес экрана, а не slug.
- `<auth-profile-form></auth-profile-form>` — это форма. Если её нет в контенте или страницы не существует, приложение само показывает форму.
- Эту страницу видят только вошедшие пользователи.
- FAQ этой страницы ([docs/cms-faq/ru_UA/auth-profile.md](../../cms-faq/ru_UA/auth-profile.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `auth-profile` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `auth-profile`.
