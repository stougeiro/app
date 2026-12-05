# AGENTS

This file is the operational guide for agents working on this application.
Read [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) before changing code.

## Core rules

- This is a PHP 8.3 application for shared hosting, using Apache/FPM or mod_php.
- Keep reusable contracts in `stougeiro/base-contract`.
- Keep the FPM runtime in `stougeiro/base`.
- Keep app foundations and cross-cutting behavior in `application/core`.
- Keep application-local modules in `application/module`.
- Keep service wiring in `application/provider`.
- Keep global policy in `application/config`.
- Keep only the entrypoint and public assets in `public`.
- Keep reference documentation in `docs/`; only `README.md`, `README.pt.md` and
  `AGENTS.md` live at the repository root.
- Treat `application/*`, `public/*` and `tests/*` as the normal application
  change scope.

## Where to put code

| Need | Location |
|---|---|
| Contract reusable across runtimes/apps | `stougeiro/base-contract` |
| Runtime/foundation for FPM | `stougeiro/base` |
| App-wide foundation or behavior | `application/core` |
| Security service or middleware | `application/core/Security` |
| DI wiring | `application/provider` |
| Local feature/module | `application/module/<Module>` |
| Global middleware | `application/config/middlewares.php` |
| Module middleware | `application/module/<Module>/Config/middlewares.php` |
| Routes | `application/module/<Module>/Config/routes.php` |
| Controller | `application/module/<Module>/Controller` |
| View | `application/module/<Module>/View` |
| Public CSS/assets | `public/assets` |
| Configuration | `application/config` |
| Tests | `tests` |

## Module rules

### Local module

- Lives in `application/module/<Module>`.
- Extends `App\Core\Module\ModuleProviderAbstract`.
- Controllers extend `App\Core\Http\ControllerAbstract`.
- Registers routes, middlewares and views through its provider.
- Is listed explicitly in `application/config/app.php`.
- May use `App\Core`.

### Installed module

- Is a separate Composer package.
- Depends only on `stougeiro/base-contract`.
- Must not depend on `App\Core`, `stougeiro/base`, or this application.
- The app only installs it via Composer and registers its provider in
  `application/config/app.php`.
- Do not document or generate installable module packages inside this app.

## HTTP and middleware

- Controllers are request-scoped. Do not share controller instances.
- `$allowed` contains `HttpMethodInterface` values, for example
  `[HttpMethod::Get]`.
- `OPTIONS` is handled by the controller base. Do not implement it manually.
- Global middleware runs for every request and belongs in
  `application/config/middlewares.php`.
- Module/controller middleware belongs to the module config.
- `App\Core\Security\Middleware\SecurityHeadersMiddleware` is opt-in. Do not
  enable it unless the task explicitly asks.
- `CsrfMiddleware` and `RateLimitMiddleware` are opt-in per module/controller.
  Defaults live in `application/config/security.php`.
- CSP uses `style-src 'self'`. Do not add inline `<style>` or inline styles.
  Put public CSS under `public/assets`.
- Auth is not part of the current core. Do not add auth middleware or auth
  services unless the task explicitly asks for the Auth module.

## Errors and logs

- 5xx logs go to `error-YYYYMMDD.log`.
- 4xx logs go to `security-YYYYMMDD.log`.
- PHP-level failures use `php-error-YYYYMMDD.log` when possible.
- Do not add a second log channel for the same concern.
- Do not implement log retention in the application.
- `Fallback` is independent and intentionally outside application middleware.
- Error views belong in `application/module/Error/View`; error rendering policy
  belongs in `application/core/Error`.

## Providers

- Providers extend `STDW\Contract\Container\ServiceProviderAbstract`.
- Providers only wire services and lifecycle.
- Do not put routes, controllers, views or business rules in providers.
- Register providers explicitly in `application/config/app.php`.
- Keep provider order intentional when one provider depends on another.

## Dependencies

- Add runtime dependencies to `composer.json`.
- Add development dependencies to `require-dev`.
- Commit `composer.lock`.
- Do not commit `vendor`.
- Production vendor is generated externally with:

```bash
composer install --no-dev --optimize-autoloader
```

## Verification

From the repository root:

```bash
composer validate --strict
composer stan
composer test
composer test:cover
composer test:perf
```

Run the test suite as a non-root user. Filesystem and permission-sensitive
behavior must be tested, not skipped.

For Docker changes:

```bash
docker compose up -d --build
curl -i http://localhost/
curl -i http://localhost/missing
```

For shared-hosting-sensitive changes, verify the behavior without relying on
Docker-only paths or Apache vhost edits.

## Do not

- Add hidden module discovery.
- Put business logic in providers.
- Make `core` depend on `app`.
- Make installable modules depend on `App\Core`.
- Expose `application/` through the web server.
- Add inline CSS or scripts under the current CSP.
- Treat Docker as a production requirement.
- Commit environment values or SSH keys.
- Suppress filesystem/runtime warnings with `@`; use explicit error handling.
- Add abstractions without a real second use case.
- Suppress errors or logs without an explicit operational reason.
- Edit the `base` or `base-contract` repositories from this app unless the task
  explicitly requires it.

## When uncertain

- Prefer the smallest change that fits the existing layers.
- Follow the nearest existing pattern.
- If the change affects boundaries, middleware order, logging, security or
  deployment, read [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) and ask before
  implementing.
