# Environment — Basic PHP Application

> Layer 3 reference (canonical for environment facts and commands). Stable
> across runs; update when the environment or commands change.

## 1. Environment audit (2026-12-22)

| Item                | Finding                                                             |
|---------------------|---------------------------------------------------------------------|
| OS                  | Ubuntu 26.04.1 LTS                                                  |
| PHP                 | 8.5.4 CLI (`/etc/php/8.5/cli/php.ini`)                              |
| Loaded extensions   | Core, PDO, pgsql, curl, openssl, session, fileinfo, etc.            |
| Missing for project | `pdo_pgsql` (must install `php8.5-pgsql`); resolved 2026-12-22      |
| PostgreSQL          | 18.7 active on localhost:5432; local socket auth `trust`            |
| PostgreSQL access   | `psql -U postgres` works from shell; role `prashant` does not exist |
| Composer            | Not installed globally; Composer phar used 2026-12-25 to install `phpmailer/phpmailer` v7.5.0 into `vendor/` |
| Web servers         | apache2/nginx binaries present, no php-fpm; use `php -S`            |
| sudo                | Password required; user must run apt installs                       |

### Setup status (resolved 2026-12-22)

`php8.5-pgsql` installed; `php -m` shows `pdo_pgsql` and `pgsql`. Role
`basic_php_app` owns DBs `basic_php_app` (dev) and `basic_php_app_test`
(tests); credentials are only in local `.env`. Both DBs are migrated.

2026-12-24: `php8.5-curl` installed by the user; `php -m` shows `curl` and
`curl_init` exists. Google Cloud OAuth Web client created for local dev;
real `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` values live only in local
`.env` with `GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback`
(keys documented in `.env.example` as placeholders). Live Google sign-in
verified 2026-12-24; restart `php -S` after changing PHP extensions.

2026-12-25: `phpmailer/phpmailer` v7.5.0 installed via Composer into local
`vendor/` (`composer.json`/`composer.lock` committed; `vendor/` is gitignored).
Fresh checkout requires `composer install` (Composer CLI not installed globally
on this machine). SMTP keys `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`,
`SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_TIMEOUT`, `MAIL_FROM_ADDRESS`,
`MAIL_FROM_NAME` are documented in `.env.example`; real SMTP credentials live
only in local `.env` and live delivery was verified 2026-12-25 (initial smoke
had used a local SMTP catcher via process-env overrides before credentials were
supplied). Dev DB was wiped 2026-12-25 (`users`, `remember_tokens`, `notes`,
`password_reset_otps` truncated; all 4 tables kept); live verification created
1 verified dev account, then a second user-requested wipe same day truncated
all 4 tables again (2 users removed, 0 rows, identities reset). Two pre-existing
orphaned files in `storage/uploads/` were left untouched.

## 2. Commands

| Purpose        | Command                                          |
|----------------|--------------------------------------------------|
| Install deps   | `composer install` (needs Composer; creates `vendor/`) |
| Serve app      | `php -S localhost:8000 -t public`                |
| Migrate schema | `php bin/migrate.php` (add `test` for test DB)   |
| Run tests      | `php tests/run.php`                              |
| Check syntax   | `php -l <file>`                                  |
| Manual smoke   | `curl -i http://localhost:8000/...`              |

## 3. Secrets

`.env` is local-only and holds credentials (`DB_USER`, `DB_PASSWORD`, ...).
`.env.example` documents the required keys. Never print, copy, or document
`.env` values in workspace files.
