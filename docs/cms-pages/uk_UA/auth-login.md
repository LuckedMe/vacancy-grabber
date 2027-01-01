# Вхід

Сторінка `/auth/login` з формою входу, демо-акаунтом і способом зареєструватися. Форму надає застосунок, а розміщує її контент сторінки.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-login` |
| type | page |
| isHomepage | `false` |
| title | Вхід |
| metaTitle | Вхід · Vacancy Grabber |
| metaDescription | Увійдіть у Vacancy Grabber, щоб бачити нові вакансії Djinni, DOU і Laravel Ukraine та відстежувати свої відгуки. |
| metaKeywords | вхід, увійти, Vacancy Grabber, акаунт |
| ogTitle | Вхід у Vacancy Grabber |
| ogDescription | Ваші вакансії Djinni, DOU і Laravel Ukraine та кожен відгук в одному місці. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Увійдіть, щоб бачити нові вакансії та вести облік своїх відгуків.
</p>

<v-row>
    <v-col cols="12" md="8">

        <div class="cms-embed auth-login-form" contenteditable="false" data-cms-embed-id="auth-login-form">
            <div class="cms-embed-label">Auth Login Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Auth Login Form Embed Content</div>
        </div>

        <p class="text-body-1 mb-4">
            <a href="/uk-ua/auth/forgot-password">Забули пароль?</a>
        </p>
        
        <p class="text-body-1 mb-4">
            Ще немає акаунта?
            <a href="/uk-ua/auth/register">Зареєструйтеся</a>. Кожен новий акаунт схвалює адміністратор.
        </p>
        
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

    </v-col>
</v-row>
```

## Notes for editors

- Slug у CMS — `auth-login`, через дефіс. `/auth/login` — це адреса екрана, а не slug.
- `<auth-login-form></auth-login-form>` — це форма. Посилання «Забули пароль?» є частиною контенту, а не форми: залиште його. Якщо в контенті немає тега або сторінки не існує, застосунок сам показує форму з посиланнями, тож нікого не буде заблоковано.
- Відвідувач, який уже увійшов, ніколи не бачить цієї сторінки: застосунок перенаправляє його на головну.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/auth-login.md](../../cms-faq/uk_UA/auth-login.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `auth-login` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `auth-login`.
