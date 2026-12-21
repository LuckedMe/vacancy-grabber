# Связаться с нами

Страница `/contact-us` с формой связи. Сообщения приходят администраторам и наблюдателям в Telegram и сохраняются в приложении и в CMS.

## CMS fields

| Field | Value |
|---|---|
| slug | `contact-us` |
| type | page |
| isHomepage | `false` |
| title | Связаться с нами |
| metaTitle | Связаться с нами · Vacancy Grabber |
| metaDescription | Вопросы, запросы на доступ, сообщения об ошибках или сайт с вакансиями, который стоит поддержать: напишите команде Vacancy Grabber. |
| metaKeywords | контакты, поддержка, Vacancy Grabber, обратная связь |
| ogTitle | Напишите команде Vacancy Grabber |
| ogDescription | Вопросы, запросы на доступ, сообщения об ошибках или идеи: отправьте нам сообщение. |
| ogImage | empty |
| indexed | `true` |
| sitemap | change frequency: yearly, priority: 0.5 |
| sources | empty |

## content

```html
<p class="text-body-1 mb-4">
    Есть вопрос, ждёте одобрения аккаунта, нашли ошибку
    или хотите, чтобы Vacancy Grabber поддерживал ещё один сайт с вакансиями? Напишите нам.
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
            <v-card-title>Что будет дальше</v-card-title>
            <v-card-text>
                <p class="mb-2">Ваше сообщение сразу попадает команде в Telegram, поэтому мы обычно видим его быстро.</p>
                <p class="mb-2">Если вы вошли в аккаунт, имя, электронная почта и имя пользователя Telegram подставляются автоматически.</p>
                <p>Мы отвечаем по электронной почте или в Telegram — в зависимости от того, что вы оставите. Если вы пишете с email своей учётной записи и подключили Telegram, ответ придёт вам в бот Vacancy Grabber.</p>
            </v-card-text>
        </v-card>

        <v-card class="mt-4" variant="outlined">
            <v-card-title>Уже пользуетесь?</v-card-title>
            <v-card-text>
                Нажмите <strong>Подключить Telegram</strong> на <a href="/ru-ua/auth/profile">странице профиля</a> и включите
                уведомления, чтобы получать отчёты о сборе от
                <a href="https://telegram.me/VacancyGrabberLuckedMeBot" target="_blank" rel="noopener">бота Vacancy Grabber</a>.
                Отправьте ему <code>/grab</code>, чтобы сразу получить обновления.
            </v-card-text>
        </v-card>
    </v-col>
</v-row>
```

## Notes for editors

- `<contact-us-form></contact-us-form>` должен оставаться в контенте: это и есть форма. Она не принимает атрибутов; ключ CAPTCHA и данные пользователя берутся из самой страницы.
- Форма защищена CAPTCHA Cloudflare Turnstile, а для одного IP-адреса действует лимит: 15 отправленных сообщений и 30 попыток в час (`config/packages/rate_limiter.yaml`, `RATE_LIMIT_CONTACT_US_*`).
- Ссылка на бота открывает `VacancyGrabberLuckedMeBot` — того же бота, на которого ведёт меню приложения (`HeaderNavigationExtension`). Меняйте обе ссылки вместе.
- FAQ этой страницы ([docs/cms-faq/ru_UA/contact-us.md](../../cms-faq/ru_UA/contact-us.md)) не входит в контент: импорт CSV кладёт встроенный FAQ со slug `contact-us` в поле `sub_content`. Вручную добавьте встроенный блок FAQs в редакторе `sub_content` и выберите FAQ `contact-us`.
