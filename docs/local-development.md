# Local Development

Status **local prerequisites and application environment configured** (F01-02)

Last verified **2026-11-10**

Companion [Toolchain baseline](toolchain.md) and [Technical design](technical-design.md)

This document records the local development services installed for this repository and the application environment configured in F01-02. It does not describe production deployment or the final application configuration. F01-03 replaces the temporary single database role with separate migration and runtime roles.

## Installed toolchain

| Tool | Installed version | Location / notes |
|---|---|---|
| PHP CLI | 8.4.27 (NTS) | `/usr/bin/php` points to `/usr/bin/php8.4` |
| PHP extensions | All required extensions present | Includes `pdo_pgsql`, `pgsql`, `intl`, `gd`, `mbstring`, `xml`, `zip` |
| Composer | 2.11.2 | `/usr/local/bin/composer`; `composer diagnose` passes |
| Node.js | 24.22.2 | `/usr/local/bin/node` |
| npm | 11.19.1 | Bundled with Node 24.22.2 |
| PostgreSQL client | 18.6 | `/usr/bin/psql` |
| PostgreSQL server | 18.6 | Cluster `18/main`, port `5432`, data directory `/var/lib/postgresql/18/main` |
| `unzip` | 6.00 | Required by Composer for some package operations |

The exact version rationale and support windows are in [Toolchain baseline](toolchain.md).

## PostgreSQL local service

The host PostgreSQL cluster is the disposable local development database. It is not a production service.

### Start, stop and status

Use the Debian cluster wrapper because this host does not rely on `systemd` for the database:

```shell
sudo pg_ctlcluster 18 main start
sudo pg_ctlcluster 18 main stop
sudo pg_ctlcluster 18 main restart
pg_lsclusters
pg_isready -h 127.0.0.1 -p 5432
```

Expected status:

```text
Ver Cluster Port Status Owner    Data directory              Log file
18  main    5432 online postgres /var/lib/postgresql/18/main /var/log/postgresql/postgresql-18-main.log
```

Server log: `/var/log/postgresql/postgresql-18-main.log`.

### Local database and credentials

F00-03 created one disposable database and owner role for connection testing:

- Database: `repair_smart_local`
- Owner role: `repair_smart_local`
- Host: `127.0.0.1`
- Port: `5432`
- Credentials: `/home/ubuntu/.config/repair-smart/local-db.env`, mode `600`, outside the repository

The environment file has this shape:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=repair_smart_local
DB_USERNAME=repair_smart_local
DB_PASSWORD=<generated-locally>
```

Do not commit this file, print its password, or reuse these values outside the local disposable database. The role has `LOGIN` but no `SUPERUSER` or `CREATEDB` privilege. It is a temporary local owner; F01-03 creates the separate migration and runtime roles and grants only the required schema and sequence access.

### Connection check

Load the local environment and connect over TCP with password authentication:

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
set +a

PGPASSWORD="$DB_PASSWORD" psql \
  -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$DB_DATABASE" \
  -c "select current_user, current_database(), current_setting('server_version');"
```

Expected result on 2026-11-10:

```text
 repair_smart_local | repair_smart_local | 18.6 (Ubuntu 18.6-0ubuntu0.26.04.1)
```

PHP PDO check:

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
set +a

php -r '$dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT"), getenv("DB_DATABASE")); $pdo = new PDO($dsn, getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]); echo $pdo->query("select current_setting('"'"'server_version'"'"')")->fetchColumn(), "\n";'
```

### Creating or refreshing the disposable database

The F00-03 database and temporary owner role can be created idempotently from the local environment file:

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
set +a

sudo -u postgres psql -v ON_ERROR_STOP=1 <<SQL
DO \$\$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = '${DB_USERNAME}') THEN
    CREATE ROLE ${DB_USERNAME} LOGIN PASSWORD '${DB_PASSWORD}';
  ELSE
    ALTER ROLE ${DB_USERNAME} WITH LOGIN PASSWORD '${DB_PASSWORD}';
  END IF;
END
\$\$;
SELECT 'CREATE DATABASE ${DB_DATABASE} OWNER ${DB_USERNAME}'
WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = '${DB_DATABASE}')\gexec
SQL
```

The role name and database name are fixed local identifiers. The password comes from the mode-`600` file and is never written to the repository.

### Recreating the disposable database

Only do this when the local database can be discarded. It contains no customer data and no production credentials.

```shell
sudo pg_ctlcluster 18 main stop
sudo -u postgres dropdb --if-exists repair_smart_local
sudo -u postgres dropuser --if-exists repair_smart_local
sudo pg_ctlcluster 18 main start
```

Then run the creation snippet above again.

## Application environment (F01-02)

The committed `.env.example` is safe to copy. It uses:

- PostgreSQL at `127.0.0.1:5432`, database and role `repair_smart_local`.
- Database-backed sessions, cache, and queue.
- `MAIL_MAILER=log` for local mail.
- The private `local` filesystem disk at `storage/app/private`.
- `APP_URL=http://localhost:8000`.

The local `.env` is not committed and should be mode `600`. Generate it once, fill the local database password from the secret file, and generate the application key:

```shell
cp .env.example .env
chmod 600 .env

# Edit .env and set DB_PASSWORD to the value in
# /home/ubuntu/.config/repair-smart/local-db.env.

php artisan key:generate
```

Do not paste the database password into a command that is recorded in shell history or logs. The local secret file is the source for the temporary F00-03 owner role.

Install from the committed lockfiles and verify the boot:

```shell
composer install
npm ci
php artisan config:clear
php artisan about
php artisan db:show --database=pgsql
```

Do not run `php artisan migrate` until F01-03 configures the separate migration and runtime roles and the production-shaped local connection. The current single owner role is sufficient for connection checks, not the final local role split.

The PHP baseline is pinned in `composer.json` at platform `8.4.27` and `php: ^8.4`. Node is pinned by `.nvmrc` at `24.22.2`; npm is pinned by `packageManager` at `11.19.1`. Local mail is written through the log driver, and private files use the `local` disk rooted at `storage/app/private`.

## PHP configuration

`php -v` reports PHP 8.4.27 and `PDO::getAvailableDrivers()` reports `pgsql`.

This host's `/tmp` tmpfs has a tight quota, so PHP's temp directories are redirected to a writable location by:

```text
/etc/php/8.4/cli/conf.d/99-repair-smart-temp.ini
```

Contents:

```ini
sys_temp_dir = /home/ubuntu/.cache/php-tmp
upload_tmp_dir = /home/ubuntu/.cache/php-tmp
```

Create the directory with mode `700` if it is missing. This is a host workaround, not an application requirement.

## Composer

Composer 2.11.2 is installed at `/usr/local/bin/composer`. Its public signing keys are installed in `/home/ubuntu/.config/composer/keys.tags.pub` and `/home/ubuntu/.config/composer/keys.dev.pub`.

Useful checks:

```shell
composer --version
composer diagnose
```

On this host, `composer diagnose` passes. The Composer cache lives under `/home/ubuntu/.cache/composer` when the commands below are used with `COMPOSER_CACHE_DIR`.

## Node.js and npm

Node.js 24.22.2 is installed from the official tarball under `/usr/local/lib/nodejs/node-v24.22.2-linux-x64`. `npm --version` reports 11.19.1.

The host `/tmp` quota also affects npm temporary files. Use a writable temp directory and npm cache for commands that resolve or install packages:

```shell
TMPDIR=/home/ubuntu/.cache/opencode/tmp \
npm_config_cache=/home/ubuntu/.cache/npm \
npm install --package-lock-only --ignore-scripts --no-audit --no-fund
```

This workaround is specific to the current host. A normal developer machine can omit `TMPDIR` and `npm_config_cache`.

## Verification commands

Run these after any toolchain change:

```shell
php -v
php -m
php -r 'foreach (["ctype","curl","dom","fileinfo","filter","gd","hash","intl","mbstring","openssl","pdo_pgsql","pgsql","session","tokenizer","xml","xmlwriter","zip"] as $extension) { if (!extension_loaded($extension)) { fwrite(STDERR, "missing extension: {$extension}\n"); exit(1); } } echo "required PHP extensions present\n";'
composer --version
composer diagnose
node --version
npm --version
psql --version
pg_isready -h 127.0.0.1 -p 5432
```

## Dependency resolution checks

F00-03 verified the pinned framework/package set with the installed tools, without creating the project lockfiles:

- Composer resolved `laravel/framework` v13.40.0 with `filament/filament` v5.11.2 on PHP 8.4.27 (`composer update --dry-run` exited 0 in a temporary directory).
- npm resolved `vite` 8.3.7, `laravel-vite-plugin` 3.2.1, `tailwindcss` 4.3.5, and `@tailwindcss/vite` 4.3.5 with Node 24.22.2 and npm 11.19.1 (`npm install --package-lock-only` exited 0 in a temporary directory).
- These were toolchain checks, not the application lockfiles. F01-02 creates and commits the real `composer.lock` and `package-lock.json`.

## Application scaffold

The official Laravel 13 skeleton was merged in F01-01. `php artisan --version` reports Laravel Framework 13.42.0 and Composer dependencies are installed from the scaffold lockfile.

The skeleton's `.env.example` still uses SQLite and the default Laravel welcome page is still present. F01-02 replaces the environment configuration with PostgreSQL and local service values; F01-04 replaces the default landing page and removes the skeleton's third-party font directive.

Do not commit `.env`, `vendor/`, `node_modules/`, generated build output, SQLite files, or application keys.

## Fixture identities

Use the synthetic Alpha/Beta shops, branches, users, customers, devices, and repairs in [Staging fixtures](fixtures.md). Fixture passwords are generated locally or supplied by the test process; they are never committed. Local SMS uses the fake provider, so synthetic phone numbers are never delivery targets. Real launch inputs are tracked separately in [External inputs](external-inputs.md).

## Local host notes

- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. The new kernel was not activated during F00-03. This is unrelated to the application runtime.
- `/tmp` is a 953 MB tmpfs with a quota that was already exhausted by existing session data. Use the home-cache paths above for downloads and temporary work. Do not delete files under `/tmp/opencode` that belong to the session harness.
- PostgreSQL is not configured to start automatically after a host reboot because this environment does not rely on `systemd`. Start cluster `18/main` with `pg_ctlcluster` before running local application checks.
