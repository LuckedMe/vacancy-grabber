# Регистрация

Страница `/auth/register`: что заполнить, что аккаунт одобряет администратор, что делать дальше, и форма регистрации. Форму предоставляет приложение, а размещает её контент страницы.

## CMS fields

| Field | Value |
|---|---|
| slug | `auth-register` |
| type | page |
| isHomepage | `false` |
| title | Регистрация |
| metaTitle | Регистрация · Vacancy Grabber |
| metaDescription | Создайте аккаунт Vacancy Grabber, чтобы собирать вакансии Djinni, DOU и Laravel Ukraine и отслеживать свои отклики. |
| metaKeywords | регистрация, зарегистрироваться, Vacancy Grabber, аккаунт |
| ogTitle | Создайте свой аккаунт Vacancy Grabber |
| ogDescription | Собирайте вакансии Djinni, DOU и Laravel Ukraine и ведите учёт каждого отклика. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<v-row class="mt-2">
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>1. Заполните форму</v-card-title>
            <v-card-text> Ваша электронная почта и пароль не короче 8 символов, введённый дважды. Имя и фамилия
                необязательны. Затем пройдите проверку, что вы человек.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>2. Дождитесь одобрения</v-card-title>
            <v-card-text> Каждый новый аккаунт одобряет администратор. Сообщение об этом не отправляется, поэтому попробуйте
                <a href="/ru-ua/auth/login">войти</a> немного позже.
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="12" md="4">
        <v-card class="h-100" variant="tonal">
            <v-card-title>3. Подключите Telegram</v-card-title>
            <v-card-text> После первого входа откройте свой <a href="/ru-ua/auth/profile">профиль</a> и нажмите <strong>Подключить
                Telegram</strong>. Так вы сможете получать отчёты о сборе и сбросить забытый пароль.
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

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Уже есть аккаунт?</v-card-title>
            <v-card-text>
                <a href="/ru-ua/auth/login">Войти</a>.
            </v-card-text>
        </v-card>

    </v-col>
</v-row>
```

## Notes for editors

- Slug в CMS — `auth-register`, через дефис. `/auth/register` — это адрес экрана, а не slug.
- `<auth-register-form></auth-register-form>` — это форма с её полями и проверкой Turnstile: не создавайте собственную форму в контенте. Если в контенте нет тега или страницы не существует, приложение само показывает форму.
- Посетитель, который уже вошёл, никогда не видит эту страницу: приложение перенаправляет его в профиль.
- Регистраций, прошедших проверку, допускается не более 5 в час с одного IP-адреса.
- Приложение не отправляет новому пользователю сообщение об одобрении. Измените шаг 2, если это изменится.
- Для отчётов о сборе в профиле также должны быть включены уведомления.
- FAQ этой страницы ([docs/cms-faq/ru_UA/auth-register.md](../../cms-faq/ru_UA/auth-register.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `auth-register` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `auth-register`.
