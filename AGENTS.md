# Project Overview

`gigerit/laravel-mysql-optimizer` is Laravel library package. It adds
`db:optimize` Artisan command plus queueable job for MySQL/MariaDB
`OPTIMIZE TABLE` on all or selected tables. No full Laravel app here.

## Build & Development Commands

Install deps:

```bash
composer install
```

Run Unit + Feature:

```bash
composer test
```

Run a single test file:

```bash
vendor/bin/pest tests/Feature/CommandTest.php
```

Run Redis queue integration (requires disposable Redis and opt-in env):

```bash
REDIS_INTEGRATION=1 REDIS_HOST=127.0.0.1 REDIS_PORT=6379 \
composer test:redis-integration
```

Run all tests:

```bash
composer test:all
```

Run PHPStan:

```bash
composer test:types
```

Run Pint:

```bash
composer lint
```

Run Integration (requires disposable MySQL):

```bash
MYSQL_HOST=127.0.0.1 MYSQL_PORT=3306 MYSQL_DATABASE=testing \
MYSQL_USERNAME=root MYSQL_PASSWORD=password composer test:integration
```

## Code Style & Conventions

- PSR-4: `MySQLOptimizer\` -> `src`; `Tests\` -> `tests`.
- PSR-12 via Laravel Pint: `composer lint`.
- Pest tests. Feature extends `Tests\TestCase`; Integration extends
  `Tests\Integration\IntegrationTestCase`.
- Laravel-native package code. Prefer provider, container, console, queue,
  config, facade, Testbench patterns.
- Keep Laravel 8-13 support from `composer.json` unless user asks change.
- Keep sync and queued paths working together.
- Avoid new deps unless needed. Prefer simple, small dep surface.
- LF endings. `.gitattributes` sets PHP/JSON/YAML/Markdown text, PHP LF.
- `composer.lock` ignored and generated; do not add unless policy changes.
- `vendor/` ignored; never edit it.
- Commit type decides releases: Release Please runs on push to `main`, and
  `feat`, `fix`, `perf`, `revert` and `chore` commits open a release PR. Use
  `docs`, `ci`, `test`, `refactor`, `style` or `build` when none is wanted;
  breaking changes always release.

## Architecture Notes

```mermaid
flowchart TD
    A[Consuming Laravel app] --> B[ServiceProvider]
    B --> C[mysql-optimizer config]
    B --> D[db:optimize command]
    D -->|sync| E[OptimizeTablesAction]
    D -->|--queued| F[OptimizeTablesJob]
    F -->|default monolithic| E
    F -->|per_table opt-in| L[OptimizeTableJob per table]
    L --> M[OptimizeTableAction]
    E --> G[INFORMATION_SCHEMA]
    E --> H[OPTIMIZE TABLE]
    H --> I[Result collection]
    F --> J[Laravel logs]
    D --> K[Console output and progress bar]
```

`ServiceProvider` registers `db:optimize`, publishes
`config/mysql-optimizer.php` in Laravel console context, merges package config.
Config has `database`, default `env('DB_DATABASE')`, plus queue routing,
runtime, uniqueness, and opt-in per-table settings.

`src/Console/Commands/Command.php` is CLI edge. Reads `--database`, repeatable
`--table`, `--queued`, `--no-log`. Sync path counts tables, shows progress,
runs `OptimizeTablesAction`, prints success count. Queued path dispatches
`OptimizeTablesJob`.

`src/Actions/OptimizeTablesAction.php` preserves synchronous and default
monolithic queued flow. Target resolution canonicalizes database/table names
through `INFORMATION_SCHEMA` and throws when one is missing, also for the
configured database; single-table execution qualifies and quotes both schema and
table. Results contain `table`, `success`, `message` (server's failure message or
`null`), `timestamp`.

`src/Jobs/OptimizeTablesJob.php` implements `ShouldQueue` and
`ShouldBeUnique`. Queue defaults are `tries = 1`, `timeout = 3600`,
`uniqueFor = 0`, `backoff = 3600`; published config can override runtime and
routing. Default mode remains one sequential monolithic job. Opt-in
`queue.per_table` fans out unique `OptimizeTableJob` children and requires an
explicit dedicated connection and queue intended for one worker. When the server
reports a failed table without an exception, the monolithic job finishes the
other tables and then fails without a retry; a per-table job throws and uses its
configured attempts. On a real queue job the monolithic job calls `fail()` and
returns, because job middleware can release a failed job that also throws. It
throws only without a job or on a `SyncJob`; the per-table orchestrator does the
same after a sync connection ran its children inline.

Queued execution validates inspectable queue reservation settings before
command dispatch and again against the actual reserved connection before DDL.
`backoff` does not extend Redis `retry_after`; require job timeout plus the
package safety margin to fit below `retry_after`. Horizon also needs its
supervisor timeout between job timeout and `retry_after`.

Package narrow: no migrations, schemas, models, controllers, routes, views, or
HTTP API.

## Testing Strategy

- Unit: job metadata, exceptions.
- Feature: config, provider, command, action, queue dispatch via Testbench and
  Mockery.
- Integration: real MySQL plus temp `test_users` and `test_posts`, exercising
  `INFORMATION_SCHEMA` and `OPTIMIZE TABLE`.
- `phpunit.xml`: `APP_ENV=testing`, SQLite `:memory:`, sync queue by default.
  Integration overrides DB to MySQL.
- CI: Unit + Feature on PHP 8.2, 8.3, 8.4, 8.5.
- CI: Integration on PHP 8.4 with MySQL 8.0.
- CI: Redis integration on PHP 8.4 with Redis 7 and three real concurrent
  Laravel workers. The suite must fail, not skip, when `REDIS_INTEGRATION=1`
  and Redis/PhpRedis/PCNTL is unavailable.
- SQL/command/provider/queue changes need targeted suite; run
  `composer test:all` when practical.
- Never use DB refresh traits or destructive helpers on real DB without
  explicit user approval.

## Security & Compliance

- Target DB comes from `mysql-optimizer.database`, default `DB_DATABASE`.
  Never commit real `.env` or creds.
- Integration env: `MYSQL_HOST`, `MYSQL_PORT`, `MYSQL_DATABASE`,
  `MYSQL_USERNAME`, `MYSQL_PASSWORD`.
- Release Please uses `secrets.RELEASE_PLEASE_TOKEN` so release PRs trigger checks automatically.
- Dependabot checks Composer and GitHub Actions weekly.
- Run dependency audit when deps change:

```bash
composer audit
```

- `OPTIMIZE TABLE` can lock tables and needs DB privileges. Keep low-traffic
  window guidance.
- Validate DB/table names through structured DB queries before optimize.
- License declared MIT in `composer.json` and `README.md`.

## Agent Guardrails

- gigerIT dependency rule: if task blocked by bug/gap in dependency owned by
  `gigerit` (`gigerit/*`, `@gigerit/*`, or provider/creator/author starts
  with `gigerit`), do not workaround in consuming project. Stop task. Report
  package, version, blocker, expected/actual, repro/code path, suggested fix.
  Continue only after dependency fixed or user explicitly asks workaround.
- Do not edit `vendor/`, generated dependency code, or ignored IDE state.
- Do not add `composer.lock` unless user changes package policy.
- Do not truncate tables, refresh migrations, wipe DBs, or run destructive DB
  commands without explicit user approval.
- Do not test against production/shared DB. Integration needs disposable test
  tables and cleanup.
- Treat `OPTIMIZE TABLE` as operationally sensitive; it may lock tables.
- Do not treat `$backoff`, `$tries`, or `ShouldBeUnique` as protection against
  Redis reservation expiry. Validate `retry_after`, and keep per-table mode on
  an explicit dedicated one-worker queue.
- Keep Laravel/PHP support in sync with CI and `composer.json`.
- SQL/table/DB validation changes need injection review and input tests.
- Preserve sync + queued public API unless user asks breaking change.
- Do not create nested `AGENTS.md` unless asked. For narrow workflow guidance,
  prefer scoped skill under `./.agents/skills`.
