[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# App

A small PHP 8.3 application foundation for shared hosting.

The application runs on Apache with PHP-FPM or mod_php and follows the
shared-hosting layout: application code lives outside the public directory,
while [public](public) contains only the front controller, `.htaccess` and
public assets.

It is built on `stougeiro/base`, `stougeiro/base-contract`, `stougeiro/router`,
`stougeiro/http`, `stougeiro/view`, `stougeiro/cache`, `stougeiro/session`,
`stougeiro/event` and `stougeiro/pdo-database`.

The goal is an explicit, inspectable application with no hidden module
discovery, no build step required at runtime, and predictable behavior on
ordinary shared servers.

## Reference

- [Architecture](docs/ARCHITECTURE.md): boundaries, dependency direction and
  where each kind of code belongs.
- [AGENTS](AGENTS.md): operational rules for agents and contributors.

## Features

- **Shared-hosting layout**: application in `application/`, web root in `public/`.
- **Explicit wiring**: providers and modules are registered in
  [application/config/app.php](application/config/app.php).
- **Module example**: HelloWorld controller, view and middlewares.
- **Error handling**: separate development and production error pages.
- **Log separation**: application errors, security events and PHP errors are
  written to different files.
- **Daily logs**: application logs use `YYYYMMDD` file suffixes.
- **Services**: cache, view, session, events, routing, database and logging are
  registered explicitly.
- **Security primitives**: optional CSRF, rate limit and security headers
  middleware under `application/core/Security`.
- **Docker development**: PHP 8.3 + Apache with the vendor directory kept
  inside the image.
- **Quality tooling**: PHPStan Level 9 and a Pest suite.

## Requirements

- PHP 8.3 or newer.
- `ext-json`.
- `ext-pdo_sqlite` for the default database configuration.
- Apache with `mod_rewrite` for the front controller.
- A writable [application/storage](application/storage) directory.

## Installation

```bash
git clone https://github.com/stougeiro/app.git
cd app

composer install
cp application/env-example.json application/env.json
```

For production dependencies, generate the vendor externally:

```bash
composer install --no-dev --optimize-autoloader
```

## Layout

```text
.
├── application/
│   ├── bootstrap/    runtime bootstrap
│   ├── config/       application configuration
│   ├── core/         app-level foundations
│   ├── database/     database-facing code
│   ├── module/       application modules
│   ├── provider/     service providers
│   └── storage/      cache, logs, sessions, uploads and temporary files
├── docs/             architecture reference
├── public/           front controller and public assets
├── tests/            Pest tests
└── vendor/           Composer dependencies
```

Nothing under `application/` should be exposed by the web server.

## Configuration

The environment file lives at `application/env.json` and is not versioned.
Use [application/env-example.json](application/env-example.json) as the starting
point.

Application configuration lives in `application/config/*.php`. Providers and
modules are listed explicitly in `application/config/app.php`.

## Development

Docker is a development environment, not a production requirement.

```bash
composer install
docker compose up -d --build
curl -i http://localhost/
curl -i http://localhost/missing
```

The development container uses PHP 8.3 + Apache, serves `public/` as the
document root and keeps `vendor/` inside the image.

## Production

Build dependencies outside the server:

```bash
composer install --no-dev --optimize-autoloader
```

Then upload:

```text
application/   → application directory outside the web root
public/        → web root
vendor/        → Composer dependencies outside the web root
```

The shared host does not need Composer at runtime. Keep
`application/env.json`, `application/storage/` and secrets outside version
control.

## Testing

From the repository root:

```bash
composer validate --strict
composer stan
composer test
composer test:cover
composer test:perf
```

Tests must verify observable behavior:

- HTTP status, headers and body;
- module rendering;
- error pages;
- log classification;
- security headers;
- CSRF and rate limiting;
- entrypoint and maintenance behavior;
- fallback behavior where applicable.

Do not test private implementation details or internal call order unless that
order is the behavior being protected.

## License

MIT.
