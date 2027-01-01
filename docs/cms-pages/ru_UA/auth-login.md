# Вход

Страница `/auth/login` с формой входа, демо-аккаунтом и способом зарегистрироваться. Форму предоставляет приложение, а размещает её контент страницы.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-login` |
| type | page |
| isHomepage | `false` |
| title | Вход |
| metaTitle | Вход · Vacancy Grabber |
| metaDescription | Войдите в Vacancy Grabber, чтобы видеть новые вакансии Djinni, DOU и Laravel Ukraine и отслеживать свои отклики. |
| metaKeywords | вход, войти, Vacancy Grabber, аккаунт |
| ogTitle | Вход в Vacancy Grabber |
| ogDescription | Ваши вакансии Djinni, DOU и Laravel Ukraine и каждый отклик в одном месте. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Войдите, чтобы видеть новые вакансии и вести учёт своих откликов.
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
            <a href="/ru-ua/auth/forgot-password">Забыли пароль?</a>
        </p>
        
        <p class="text-body-1 mb-4">
            Ещё нет аккаунта?
            <a href="/ru-ua/auth/register">Зарегистрируйтесь</a>. Каждый новый аккаунт одобряет администратор.
        </p>
        
    </v-col>
    <v-col cols="12" md="4">

        <v-card variant="outlined">
            <v-alert title="Только смотрите?" type="info" variant="tonal"><a href="/ru-ua/auth/login">Войдите</a> с демо-аккаунтом
                <strong>demo@example.com</strong> / <strong>demo</strong>. Он сбрасывается каждый день.
            </v-alert>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Есть вопросы?</v-card-title>
            <v-card-text>
                Слишком долго ждёте одобрения или что-то не работает?
                <a href="/ru-ua/contact-us">Напишите нам</a>.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- Slug в CMS — `auth-login`, через дефис. `/auth/login` — это адрес экрана, а не slug.
- `<auth-login-form></auth-login-form>` — это форма. Ссылка «Забыли пароль?» является частью контента, а не формы: оставьте её. Если в контенте нет тега или страницы не существует, приложение само показывает форму со ссылками, так что никто не окажется заблокированным.
- Посетитель, который уже вошёл, никогда не видит эту страницу: приложение перенаправляет его на главную.
- FAQ этой страницы ([docs/cms-faq/ru_UA/auth-login.md](../../cms-faq/ru_UA/auth-login.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `auth-login` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `auth-login`.
