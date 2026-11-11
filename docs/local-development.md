# Local Development

Status **local prerequisites, application environment, two-role database, and PostgreSQL test runner configured** (F01-05)

Last verified **2026-11-10**

Companion [Toolchain baseline](toolchain.md) and [Technical design](technical-design.md)

This document records the local development services installed for this repository, the application environment configured in F01-02, the two-role PostgreSQL connection configured in F01-03, and the isolated PostgreSQL test runner configured in F01-05. It does not describe production deployment or the final application configuration.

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

### Local database roles and credentials

F01-03 uses two roles for the disposable local database:

- `repair_smart_migrator`: owns the database and `public` schema, runs migrations, and can create or alter schema. It is not a superuser, cannot create databases or roles, and cannot bypass row security.
- `repair_smart_runtime`: the application's default login. It can connect, use `public`, read/write tables, and use sequences. It has no schema `CREATE` privilege and does not own the database, schema, or tables.

Database: `repair_smart_local`, host `127.0.0.1`, port `5432`.

Credentials live outside the repository, both mode `600`:

```dotenv
# /home/ubuntu/.config/repair-smart/local-db.env (runtime)
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=repair_smart_local
DB_USERNAME=repair_smart_runtime
DB_PASSWORD=<generated-locally>
DB_TEST_DATABASE=repair_smart_test
```

```dotenv
# /home/ubuntu/.config/repair-smart/migrator-db.env (migration shell only)
DB_MIGRATION_USERNAME=repair_smart_migrator
DB_MIGRATION_PASSWORD=<generated-locally>
```

The runtime `.env` contains only the runtime credentials. Migration credentials are exported only in the shell that runs migrations; do not add them to `.env`.

### Create or update the local roles

Run the role setup as a PostgreSQL superuser. The script uses `sudo -u postgres` locally; CI can set `PSQL_MODE=direct` and provide `PGHOST`/`PGUSER`/`PGPASSWORD`.

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a

./scripts/setup-database-roles.sh
```

The SQL is idempotent and is also used by CI:

- `database/setup/roles.sql` creates/updates both roles, transfers database/schema ownership to the migrator, and grants only runtime DML/sequence access.
- `database/setup/runtime-grants.sql` reapplies grants after migrations and revokes runtime writes on the `migrations` table.

### Run migrations as the migrator

Use the dedicated `pgsql_migration` connection. The application default remains the runtime connection.

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a

# Disposable local database only:
php artisan migrate:fresh --database=pgsql_migration --force

./scripts/grant-runtime-access.sh
```

For incremental migrations after the first setup, use `php artisan migrate --database=pgsql_migration` or the Composer script `composer migrate` with the migration environment exported. Do not run migrations through the runtime connection.

### PostgreSQL test database

PHPUnit uses a separate `repair_smart_test` database with the same migrator/runtime roles. Create or refresh it with:

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a

./scripts/setup-test-database.sh
composer test
composer lint
```

`tests/TestCase.php` forces the test database connection so an exported local `DB_DATABASE` cannot redirect tests. A missing PostgreSQL connection fails the suite; it does not fall back to SQLite.

### Connection check

Load the runtime environment and connect over TCP with password authentication:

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
 repair_smart_runtime | repair_smart_local | 18.6 (Ubuntu 18.6-0ubuntu0.26.04.1)
```

PHP PDO check:

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
set +a

php -r '$dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT"), getenv("DB_DATABASE")); $pdo = new PDO($dsn, getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]); echo $pdo->query("select current_setting('"'"'server_version'"'"')")->fetchColumn(), "\n";'
```

### Recreating the disposable database

Only do this when the local database can be discarded. It contains no customer data and no production credentials.

```shell
sudo pg_ctlcluster 18 main stop
sudo -u postgres dropdb --if-exists repair_smart_local
sudo -u postgres psql -d postgres -c "DROP OWNED BY repair_smart_runtime; DROP ROLE IF EXISTS repair_smart_runtime;"
sudo -u postgres psql -d postgres -c "DROP OWNED BY repair_smart_migrator; DROP ROLE IF EXISTS repair_smart_migrator;"
sudo pg_ctlcluster 18 main start
sudo -u postgres createdb repair_smart_local
```

Then rerun the role setup, migrations, and runtime-grant steps above.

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
```

Do not paste the database password into a command that is recorded in shell history or logs. The local secret file is the source for the runtime role.

Install from the committed lockfiles and verify the boot:

```shell
composer install
php artisan key:generate
npm ci
npm run build
php artisan config:clear
php artisan about
php artisan db:show --database=pgsql
php artisan serve
```

Then open `http://localhost:8000/` and `http://localhost:8000/up`.

Run migrations only through the `pgsql_migration` connection using the migration shell steps above. The application default connection is the runtime role and must not be used for schema changes.

The PHP baseline is pinned in `composer.json` at platform `8.4.27` and `php: ^8.4`. Node is pinned by `.nvmrc` at `24.22.2`; npm is pinned by `packageManager` at `11.19.1`. Local mail is written through the log driver, and private files use the `local` disk rooted at `storage/app/private`.

The Composer `setup` script installs dependencies, creates `.env` if missing, generates the key, and builds assets. It intentionally does not run migrations because those require the separate migrator role. Use the migration steps below.

## Staff authentication

Fortify supplies the session authentication routes:

- `GET /login` and `POST /login` for staff sign-in.
- `POST /logout` for sign-out.
- `GET /forgot-password` and `POST /forgot-password` for reset links.
- `GET /reset-password/{token}` and `POST /reset-password` for the reset form.
- `GET /account` is the temporary authenticated landing until F03 adds the platform and shop panels.

Open staff registration is disabled. Create the first platform administrator with the guarded command. It refuses when a platform administrator already exists and never seeds a password:

```shell
php artisan platform:create-admin admin@example.test --name="Platform Admin"
```

The command prompts for a password twice. To generate one instead, pass `--generate-password` and store the printed value securely; it is shown once. Password reset mail uses the configured mailer, which is the log driver locally.

## Filament panels

- `GET /platform` is the platform administration panel. Only users with `is_platform_admin` can open it.
- `GET /platform/shops` is the platform shop directory. Provisioning creates the shop, initial settings, first branch, and default statuses atomically. Suspend and reactivate actions keep all shop data.
- `GET /platform/invite-owner` issues a one-time owner invitation and shows the copy-once URL. The invited user opens `/invite/{token}`, previews the shop, and accepts; existing users sign in with the invited email, while new users set a password on the invitation page.
- `/shop/{shopSlug}/shop-memberships` lists the owner's staff and branch grants. `/shop/{shopSlug}/invite-staff` issues a front-desk invitation with selected active branches and shows the copy-once URL. Owners can deactivate memberships or branch grants; the last active owner cannot be deactivated.
- `/shop/{shopSlug}/branches` manages branch creation, renaming, deactivation, and reactivation. Inactive branches remain for history, and the last active branch cannot be deactivated while the shop is enabled.
- `/shop/{shopSlug}/settings` edits the shop name, brand color, and logo. Logos are re-encoded to a bounded WebP derivative under `storage/app/public/shop-logos` and served from `/s/{shopSlug}/logo/{digest}`; originals are temporary and private.
- `/shop/{shopSlug}/workflow` edits staff/public status labels and the collection-ready SMS toggle. Keys and order stay fixed; labels render as escaped text.
- `GET /shop/{shopSlug}` is the owner shop panel. Only an enabled owner membership can open a shop; front desk uses the counter instead.
- Both panels share the Fortify `/login` session. They do not expose separate Filament login or registration pages.
- `GET /shop/{shopSlug}/admin` redirects to the canonical `/shop/{shopSlug}` panel URL.
- Filament publishes its own CSS, JavaScript, and bundled fonts under `public/css/filament`, `public/js/filament`, and `public/fonts/filament`. These are ignored by Git and are not part of the public or counter Vite bundles.
- `composer install` runs `php artisan filament:upgrade` through the `post-autoload-dump` script, which republishes Filament assets. If assets are missing without a Composer run, use `php artisan filament:assets`.

## Counter shell and front-end checks

- `GET /counter` renders a public, data-free counter shell from `resources/views/counter/shell.blade.php`.
- The counter Vite entry is `resources/counter/main.ts` with `resources/counter/counter.css`; Filament assets stay separate.
- `npm run typecheck` runs strict TypeScript.
- `npm run test:unit` runs Vitest over `tests/js`.
- `npm run test:e2e` runs the committed Playwright suite through `scripts/run-e2e.sh`. It resets the isolated `repair_smart_test` database, seeds deterministic fixtures, builds the production bundle, serves on `http://localhost:8010` with a matching `APP_URL`, runs Chrome at 360x800, and resets the test database afterward. Export `DB_TEST_DATABASE`, `DB_MIGRATION_USERNAME`, `DB_MIGRATION_PASSWORD`, `DB_USERNAME`, and `DB_PASSWORD` first, as for `scripts/setup-test-database.sh`.
- `npm run check` runs typecheck, unit tests, and the production build.

## Counter install metadata

- Manifest: `GET /counter/manifest.webmanifest`; icons: `public/pwa/icons/`.
- Do not add a `public/counter/` directory; it shadows the `/counter` app route on the development server.
- Install guidance is shown when the counter is not running standalone. Headless Chrome may not emit `beforeinstallprompt`, so the fallback instructions are the normal local behavior.
- Production builds register `/counter/sw.js` with scope `/counter`; Vite dev builds skip registration. The worker caches the shell and release-descriptor assets only; private/admin/API/tracking traffic passes through. The shell status strip shows offline readiness/retry/storage warnings. The last session/scope is stored in IndexedDB for cold offline reopen and cleared on sign-out/401. F10-05/F10-06 add release discovery/updates.

## Counter release descriptor

- `npm run build` runs Vite and `scripts/generate-counter-release.mjs`.
- Output: `public/build/counter-release.json` with the release ID, shell URL, API version, asset URLs, encoded bytes, SHA-256 digests, and total bytes.
- The descriptor is generated, gitignored, and must match the compiled assets. Do not hand-edit it.
- It rejects missing files, non-counter imports, Filament/admin assets, and unsupported API/shell values.
- `/counter/release.json` serves the descriptor with ETag/Last-Modified and 304 support. The counter checks it at startup/foreground with a 30-minute cooldown and shows a dismissible update banner. Accepting an update saves drafts, pauses new claims, stages/verifies missing assets, switches `/counter/active-release.json`, and reloads; failures keep the old build. Other open tabs must acknowledge as idle before staging/activation; an unresponsive tab defers the update. IndexedDB is at version 2; migrations are additive and preserve queued commands, and stale tabs ask for a reload.
- Bandwidth evidence: `COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"` writes `test-results/bandwidth.json`. The default E2E run skips this harness. Staging/production must enable gzip or brotli and serve `/build/assets/*` with immutable caching; the local PHP server does neither.
- WebKit iPhone check: `npx playwright install webkit`, `sudo npx playwright install-deps webkit`, then `npm run test:e2e -- --config=playwright.webkit.config.ts`. The focused config runs on port 8011 and only the `mobile-webkit.spec.ts` flow. The default Chrome suite ignores that spec.
- Performance benchmark: `DB_DATABASE=repair_smart_test DB_MIGRATION_DATABASE=repair_smart_test php scripts/benchmark-counter.php 30 5 100`. It forks staff sessions against a synthetic branch, writes `storage/app/benchmark-counter.json`, and cleans up. The 2-vCPU host is not a production SLA; use a staging HTTP load test for sizing.
- Deployment automation: `scripts/build-release.sh`, `scripts/migrate-release.sh`, `scripts/publish-release.sh`, `scripts/deploy-release.sh`, `scripts/rollback-release.sh`, and `scripts/verify-release.sh` build an immutable artifact from `git archive`, migrate separately, publish assets before the counter descriptor, switch a `current` symlink, restart workers, and smoke test. See [Deployment runbook](deployment-runbook.md). No host is provisioned; F12-01 is blocked on owner vendor/cost approval.
- Cache eviction safety: deleting the counter caches while offline should show an incomplete-setup warning, never `Offline ready`; reconnecting repairs the cache automatically. Background Sync is not used.
- Fortify login throttling defaults to 5 requests/minute per email/IP (`LOGIN_RATE_LIMIT`). The isolated E2E Playwright servers set it to 1000 only for their process so repeated sign-ins across flows do not hit 429. Do not raise the production default without a recorded decision. Counter API limits live in `config/counter.php` and are raised for the E2E process only. The E2E accessibility test uses CSS zoom 2 as a 200% reflow proxy and samples three AA contrast targets.
- Storage-open errors show specific recovery guidance and a `Retry storage` action; pending work is retained until the explicit `Discard local work` confirmation.

## Public web entry

- `GET /` renders `resources/views/public/home.blade.php`.
- `GET /up` is Laravel's liveness endpoint.
- Public styles and scripts use `resources/css/public.css` and `resources/js/public.js`.
- The future counter entry belongs under `resources/counter` and is added in F07-01.
- Filament panel assets stay in Filament's own paths and must not be added to the public or counter entries.
- `npm run build` writes the content-hashed public bundle to `public/build/`, which is ignored by Git.

The public landing only includes the Vite bundle when a build manifest or dev-server hot file exists. This keeps PHP-level smoke tests and a fresh unbundled boot usable without hiding a missing production build.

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

## SMS provider configuration

- Local tests use `FakeSmsProvider` or the fail-closed `UnconfiguredSmsProvider`; no real SMS is sent.
- Bind Hubtel Business SMS by setting `HUBTEL_SMS_CLIENT_ID`, `HUBTEL_SMS_CLIENT_SECRET`, and `HUBTEL_SMS_SENDER_ID` in the server environment or secret store. Never commit real values.
- Optional tuning: `HUBTEL_SMS_BASE_URL` (default `https://sms.hubtel.com`), `HUBTEL_SMS_TIMEOUT` (10s), and `HUBTEL_SMS_CONNECT_TIMEOUT` (5s).
- Actual delivery needs a queue worker and the scheduled `sms:dispatch-due` command; local development does not run them by default.
- Do not use fixture phone numbers for real delivery.

## Local host notes

- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. The new kernel was not activated during F00-03. This is unrelated to the application runtime.
- `/tmp` is a 953 MB tmpfs with a quota that was already exhausted by existing session data. Use the home-cache paths above for downloads and temporary work. Do not delete files under `/tmp/opencode` that belong to the session harness.
- PostgreSQL is not configured to start automatically after a host reboot because this environment does not rely on `systemd`. Start cluster `18/main` with `pg_ctlcluster` before running local application checks.
