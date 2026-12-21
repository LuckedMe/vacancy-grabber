# Зв’язатися з нами

Сторінка `/contact-us` із формою зв’язку. Повідомлення надходять адміністраторам і наглядачам у Telegram та зберігаються в застосунку та в CMS.

## CMS fields

| Field | Value |
|---|---|
| slug | `contact-us` |
| type | page |
| isHomepage | `false` |
| title | Зв’язатися з нами |
| metaTitle | Зв’язатися з нами · Vacancy Grabber |
| metaDescription | Запитання, запити на доступ, повідомлення про помилки або сайт з вакансіями, який варто підтримати: напишіть команді Vacancy Grabber. |
| metaKeywords | контакти, підтримка, Vacancy Grabber, зворотний зв’язок |
| ogTitle | Напишіть команді Vacancy Grabber |
| ogDescription | Запитання, запити на доступ, повідомлення про помилки чи ідеї: надішліть нам повідомлення. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Маєте запитання, чекаєте на схвалення акаунта, знайшли помилку
    або хочете, щоб Vacancy Grabber підтримував ще один сайт з вакансіями? Напишіть нам.
</p>

<v-row>
    <v-col cols="12" md="8">

        <div class="cms-embed contact-us-form" contenteditable="false" data-cms-embed-id="contact-us-form">
            <div class="cms-embed-label">Contact Us Form</div>
            <div class="cms-embed-visibility">
                <div class="cms-embed-visibility-user">&nbsp;</div>
            </div>
            <div class="cms-embed-help">Contact Us Form Embed Content</div>
        </div>
        
    </v-col>
    <v-col cols="12" md="4">
        <v-card variant="tonal">
            <v-card-title>Що буде далі</v-card-title>
            <v-card-text>
                <p class="mb-2">Ваше повідомлення одразу потрапляє команді в Telegram, тож ми зазвичай бачимо його швидко.</p>
                <p class="mb-2">Якщо ви увійшли в акаунт, ім’я, електронну пошту та ім’я користувача Telegram буде підставлено автоматично.</p>
                <p>Ми відповідаємо електронною поштою або в Telegram — залежно від того, що ви залишите. Якщо ви пишете з email свого облікового запису й підключили Telegram, відповідь прийде вам у бот Vacancy Grabber.</p>
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Вже користуєтеся?</v-card-title>
            <v-card-text>
                Натисніть <strong>Підключити Telegram</strong> на <a href="/uk-ua/auth/profile">сторінці профілю</a> та ввімкніть
                сповіщення, щоб отримувати звіти про збір від
                <a href="https://telegram.me/VacancyGrabberLuckedMeBot" target="_blank" rel="noopener">бота Vacancy Grabber</a>.
                Надішліть йому <code>/grab</code>, щоб одразу отримати оновлення.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>
```

## Notes for editors

- `<contact-us-form></contact-us-form>` має лишатися в контенті: це і є форма. Вона не приймає атрибутів; ключ CAPTCHA і дані користувача беруться з самої сторінки.
- Форму захищено CAPTCHA Cloudflare Turnstile, а для однієї IP-адреси діє ліміт: 15 надісланих повідомлень і 30 спроб на годину (`config/packages/rate_limiter.yaml`, `RATE_LIMIT_CONTACT_US_*`).
- Посилання на бота відкриває `VacancyGrabberLuckedMeBot` — того самого бота, на якого веде меню застосунку (`HeaderNavigationExtension`). Змінюйте обидва посилання разом.
- FAQ цієї сторінки ([docs/cms-faq/uk_UA/contact-us.md](../../cms-faq/uk_UA/contact-us.md)) не входить до контенту: імпорт CSV кладе вбудований FAQ зі slug `contact-us` у поле `sub_content`. Вручну додайте вбудований блок FAQs у редакторі `sub_content` і виберіть FAQ `contact-us`.
