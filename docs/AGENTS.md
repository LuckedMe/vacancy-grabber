# AGENTS.md

Vacancy Grabber: a Symfony 8.2 / PHP 8.4 application that grabs job vacancies (Djinni, DOU, Laravel Ukraine), tracks applications and reports in Telegram. It has a REST API with JWT for a Vue 3 web app, Twig pages, a Sonata admin and CMS pages from `lucked-me/cms-client-bundle`. Read [README.md](../README.md) first: it has the setup, commands, configuration and troubleshooting. This file holds the rules for changing the code.

The stack is decided: Doctrine ORM on MySQL, Twig pages plus a Vue / Vuetify / Pinia app, JWT for the API, Sonata for the admin, Messenger for async work, Codeception for tests. Do not ask which persistence or interface to use, and do not add a second one.

## Run everything in Docker

There is no Symfony CLI and no local PHP. The dev stack must be up (`make docker-up`).

| Task | Command |
|---|---|
| Console | `docker compose exec -T php-fpm php bin/console ...` (or a shell: `make php-console`) |
| Composer | `docker compose exec -T php-fpm composer ...` (`make install`) |
| Frontend | the `nodejs` container rebuilds on every change; `docker compose exec -T nodejs yarn dev` for one build |
| Migrations | `make migrate` (dev **and** test database) |
| Logs | `var/log/dev/dev.log`, `var/log/test/`; read them and the profiler (`/_profiler`) before changing code |

`make help` lists all targets. Use `-T` with `docker compose exec` in a non-interactive shell.

## Architecture: DDD layers

`src/` has four layers, and dependencies point inward only:

```
Presentation  ->  Infrastructure  ->  Application  ->  Domain
```

| Layer | Path | Rule |
|---|---|---|
| Domain | `src/Domain/<Module>` | framework-free: entities, value objects, repository **ports** and criteria. The only Symfony class allowed is `Symfony\Component\Uid\Uuid`. No attributes for Doctrine. |
| Application | `src/Application/<Module>` | use cases: commands, queries, handlers, DTOs; depends on Domain and on ports only (`MessageBus`, `TelegramSender`, `CaptchaVerifier`, ...) |
| Infrastructure | `src/Infrastructure` | adapters: Doctrine repositories and **XML mappings** (`Infrastructure/Doctrine/Mapping/*.orm.xml`), Messenger, Telegram, Turnstile, source grabbers |
| Presentation | `src/Presentation/<Module>` | controllers, controller requests, console commands, Sonata admin, Telegram bot controllers, Twig templates |

Code shared by modules lives in the `Shared` module of each layer. Check the rules after structural changes:

```bash
bash .claude/skills/ddd-structure/scripts/check.sh   # exit code 1 on violations
```

### Messages and handlers

- Commands, queries and events go through the `App\Application\Shared\Bus\MessageBus` port: `handleCommand()`, `handleQuery()`, `handleEvent()`. Do not inject Symfony's `MessageBusInterface` outside Infrastructure.
- Handlers implement `CommandHandlerInterface`, `QueryHandlerInterface` or `EventHandlerInterface`; they are registered by autoconfiguration.
- A message that must run in the worker implements `HighPriorityAsyncMessageInterface`, `StandardPriorityAsyncMessageInterface` or `LowPriorityAsyncMessageInterface`. To dispatch it only after the current handler succeeded, use `dispatchAfterCurrentBus: true`.
- Business validation errors are thrown as `App\Application\Exception\Validation\ValidationFailedException`; the API turns them into 422 with field paths.

### Source grabbers

A job board is a class in `Infrastructure/SourceGrabber` that extends `AbstractSourceGrabber`; it is tagged automatically. To add one, also add its case to `Domain/Source/Entity/SourceGrabber`, its option to `assets/js/page/source-page/types/itemsGrabberOptions.ts` (the Vue dropdown does not read the enum) and, when the case name is not a readable label, a `choice_label` in `SourceAdmin`. Unit tests use `MockHttpClient` and a page sample in `tests/_data`. The grabber and the URL of a source are nullable.

## Presentation conventions

- **Routes** are `#[Route]` attributes on controllers that extend `AbstractController`. A new API or web controller is a single action (`__invoke`); only the API auth and password-reset controllers group several actions, and Sonata admin controllers extend `AbstractAdminCrudController`. Name routes `api.<module>.<action>` / `web.<module>.<action>`, and add `options: ['expose' => true]` when the Vue app needs the route (FOS JS Routing). Controllers stay thin: build a command or query and pass it to the `MessageBus`.
- **Web addresses carry the language** (`/vacancies`, `/uk-ua/vacancies`): `config/routes_web.php` adds the prefix to every route under `Presentation/*/Controller/Web/` (logout is imported on its own in `routes.yaml`, the CMS catch-all stays last in the PHP file); the languages are the env `LOCALES` only, nothing is written out per language, and `bin/console app:routes:check-locales` finds routes that were compiled for other languages; routes outside it, `Api`, `Admin`, the Telegram webhook, have none. Generate links by the plain route name, the language of the request is used; read the plain name from the request attribute `_route` and never match on `web.x.uk_UA`. The optional prefix `(/[a-z]{2}-[a-z]{2})?` is in the `access_control` rules of `security.yaml` (any language, no list to keep); see README "Languages".
- **Request data** is bound through the project's own request objects, not `#[MapRequestPayload]`: a class implementing `ControllerRequestInterface` in `Presentation/<Module>/ControllerRequest`, resolved by `ControllerRequestResolver`. Validate with `#[Assert\...]` and normalize with the modifiers in `Presentation/Shared/ControllerRequestModifier` (`#[TrimModifier]`, `#[StripTagsModifier]`, ...).
- **Sonata lists are inside one batch-actions `<form>`**: a `<form>` in a list cell is dropped by the browser and its button submits the batch form ("No items were selected"). A button that must POST elsewhere uses `formaction`, `formmethod` and its own `name` / `value`. A batch delete bypasses the admin's `preRemove`: put the logic in the controller's `batchActionDelete` too (see `UserMessageAdminCrudController`). An admin that lists routes with `clearExcept()` must keep `batch` when it keeps the batch actions.
- **Access** rules live in `config/packages/security.yaml` (`access_control`: an address that no rule matches is public, so list only what is restricted, with its public exceptions before it; an app screen asks for the signed-in user in its controller with `#[CurrentUser]`) and in voters under `Application/Security/Voter`.
- **Rate limits** are named limiters in `config/packages/rate_limiter.yaml`, with values from `RATE_LIMIT_*` env vars where operators may change them, and matching values in `.env.test`. Answer 429 with `TooManyRequestsHttpException` and the text from `TooManyRequestsMessage`.
- **API docs**: add `#[OA\...]` attributes (NelmioApiDocBundle) for every response code an endpoint can return.
- **Event subscribers** implement `EventSubscriberInterface` (the project's style) and live in `Presentation/<Module>/EventSubscriber`.
- **CMS pages** (`/<slug>`, `CmsController`) render `src/Presentation/Resources/templates/web/cms/...` (Twig namespace `@general_templates`); Vue components embedded in CMS content are registered as async components in `assets/js/helper/createApp.ts` and read their settings from `data-*` attributes, not props.

## General Symfony rules that apply

- Rely on autowiring and autoconfiguration. Use `#[Autowire]` (parameters, env vars, a named service such as `limiter.<name>`) or `#[Target]` before a YAML service definition. YAML definitions are for test replacements (`when@test` in `config/services.yaml`) and the few services that need them.
- Constructor property promotion; `readonly` classes for DTOs, commands, queries and value objects.
- Use a Symfony component before hand-writing infrastructure or adding a library: `symfony/lock` for mutual exclusion, `RateLimiter`, `HttpClient`, `Messenger`, `Cache`.
- Add packages with `docker compose exec -T php-fpm composer require <package>` and let the Flex recipe write the config; do not hand-edit `config/bundles.php`.

## Database migrations

Never use `doctrine:schema:update` or hand-written SQL against a database.

1. Change the entity and its XML mapping.
2. `docker compose exec -T php-fpm php bin/console doctrine:migrations:diff`
3. Format the new file with the `/fix-migrations` skill ([docs/migrations-style.md](migrations-style.md)).
4. `make migrate`.

## Testing

[Codeception](https://codeception.com/) 5, not PHPUnit test cases; suites live in `tests/Suite/`:

| Suite | Base | Use it for |
|---|---|---|
| `unit` | `*Test` classes extending `Codeception\Test\Unit` | Domain and Application classes, no framework, no database |
| `api` | `*Cest` with `ApiTester` | REST API on the test database, JSON-schema checks in `tests/_data/schemas` |
| `web` | `*Cest` | server-rendered pages and redirects |
| `acceptance` | `*Cest` in the `selenium` container | browser flows (`make test-acceptance`) |

```bash
docker compose exec -T php-fpm ./vendor/bin/codecept run unit
docker compose exec -T php-fpm ./vendor/bin/codecept run api
docker compose exec -T php-fpm ./vendor/bin/codecept run api User/ContactUsCest              # one class
docker compose exec -T php-fpm ./vendor/bin/codecept run api User/ContactUsCest:pageIsPublic # one method
```

- A feature is done when a test exercises it the way a caller would: an HTTP request for a controller, a handler call for a handler.
- Tests never reach Cloudflare, Telegram or the CMS: the container uses the fakes in `tests/Support/Fake/` (`FakeCaptchaVerifier`, `FakeTelegramSender`, `FakeCmsHttpClient`). Extend a fake instead of calling the real service.
- The test environment is in `.env.test`: `MESSENGER_TRANSPORT_DSN=sync://`, Turnstile test keys, rate limits, `LUCKED_ME_CMS_CLIENT_CACHING=false`. Per-IP limits are shared between tests, so give API tests a random `REMOTE_ADDR` (see `ContactUsCest::_before`).
- After changing config or `.env.test`, clear the test cache: `docker compose exec -T php-fpm php bin/console cache:clear --env=test`.
- `CreateDemoUserCest` runs the real demo-user command, which grabs from the internet.

## Code style

```bash
make lint        # PHP-CS-Fixer check (composer run lint, config .php-cs-fixer.php on top of @Symfony), then yarn type-check
make lint-fix    # fix
make yarn-lint   # ESLint for assets/
make yarn-type-check   # vue-tsc; the webpack build only transpiles TypeScript and never reports type errors
```

For one file: `docker compose exec -T php-fpm sh -c 'PHP_CS_FIXER_IGNORE_ENV=1 php ./vendor/friendsofphp/php-cs-fixer/php-cs-fixer fix --path-mode=intersection <file>'`.

## Secrets and environment

- `.env` is committed and holds defaults only. Real secrets go into `.env.local` (dev), `.env.test.local` (tests) and `.env.prod.local` on the server; all are git-ignored.
- `.env.prod.dist` is the production template: placeholders only (`!ChangeMe!` for secrets).
- A new env var gets a default in `.env`, a test value in `.env.test` if tests need one, and a row in the README configuration table.

## Discover, don't guess

Framework APIs change between versions. Look things up in the project:

- `bin/console about`, `debug:router`, `debug:container`, `debug:autowiring <name>`, `debug:config <bundle>`, `config:dump-reference <bundle>`
- `bin/console lint:container`, `lint:twig templates/`, `lint:yaml config/`
- the installed source and docblocks under `vendor/`
- <https://symfony.com/doc/8.2/>

## Project skills and docs

| Skill / file | Use |
|---|---|
| `/ddd-structure` | check the layer rules, result in `docs/ddd-structure-result.md` |
| `/fix-migrations` | format Doctrine migrations |
| `/fix-cms-pages` | list, check, create, update and translate the CMS page drafts in `docs/cms-pages/` and the FAQ drafts in `docs/cms-faq/` (all or one), build the CSV import files in `docs/cms-import/` |
| `/fix-translations` | translate `translations/` and `docs/cms-pages/` into the languages of `LOCALES`, check the use of translations |
| `/fix-frontend-view` | check and fix the Vue screens at phone, tablet and desktop width |
| `/fix-dockerfile` | check the production `Dockerfile` and prod compose |
| `/fix-deploy` | maintain `bin/deploy.sh` and `docs/deploy.md` |
| `/grab-laravel-ukraine-database` | grab Laravel Ukraine on a local copy of live, and upload it back only after the user confirms |
| `docs/superpowers/specs/`, `docs/superpowers/plans/` | design notes and implementation plans of features |

Commit only when asked.
