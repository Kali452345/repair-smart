# Toolchain Baseline

Status **pinned in F00-02, local prerequisites installed in F00-03**

Last verified **2026-11-10**

Companion [Technical design](technical-design.md), [Phased implementation plan](phased-implementation-plan.md), [Local development](local-development.md), and [Verification and release ownership](verification-and-release.md)

This document records the exact supported versions, sources, and installation methods selected in F00-02, plus the local runtime verification completed in F00-03. The Windows and CI paths remain documented but unverified. F01-02 and later tasks generate and verify the application lockfiles.

## Decision summary

| Layer | Baseline pin | Verification status |
|---|---|---|
| Canonical local host | Ubuntu 26.04.1 LTS, x86_64 | Current agent environment |
| CI host | Ubuntu 24.04, x86_64 | Planned GitHub Actions runner |
| Windows host | Windows 11 x86_64 | Documented only; no Windows host available |
| PHP | 8.4.27 | Installed and verified 2026-11-10 |
| PHP extensions | `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd`, `hash`, `intl`, `mbstring`, `openssl`, `pdo_pgsql`, `pgsql`, `session`, `tokenizer`, `xml`, `xmlwriter`, `zip` | Verified 2026-11-10 |
| Composer | 2.11.2 | Installed and verified 2026-11-10; platform pinned to PHP 8.4.27 |
| Laravel framework | 13.42.0 | Scaffolded and locked 2026-11-10; F01-02 verifies environment |
| Laravel skeleton | 13.11.0 | Applied at F01-01 |
| Laravel Fortify | 1.42.0 | Installed 2026-11-10; supports Illuminate 13; registration/two-factor/passkeys features disabled |
| libphonenumber-for-php-lite | 9.0.43 | Installed 2026-11-10; Ghana/default region `GH`; E.164 normalization |
| Filament | 5.11.2 | Installed and locked 2026-11-10; platform and shop panels added in F03-01 |
| Node.js | 24.22.2 | Installed and verified; pinned by `.nvmrc` |
| npm | 11.19.1 | Installed with Node 24.22.2; pinned by `packageManager`; app lockfile generated |
| PostgreSQL | 18.6 | Installed and verified; cluster `18/main` online |
| Vite | 8.3.7 | Locked in `package-lock.json`; production build verified |
| TypeScript | 7.0.2 | Added 2026-11-10 for the strict counter entry |
| Vitest | 5.1.0 | Added 2026-11-10 for counter view unit tests |
| Playwright | 1.65.0 | Added 2026-11-10; uses the host Chrome channel at 360x800 |
| laravel-vite-plugin | 3.2.1 | Locked in `package-lock.json`; peer `vite ^8.0.0` |
| Tailwind CSS | 4.3.5 | Locked in `package-lock.json`; Filament requires 4.1+ |
| `@tailwindcss/vite` | 4.3.5 | Locked in `package-lock.json`; peer supports Vite 8 |

Application pins:

- `composer.json` requires `php: ^8.4` and pins `config.platform.php` to `8.4.27`.
- `.nvmrc` pins Node `24.22.2`.
- `package.json` pins `packageManager` to `npm@11.19.1` and guards the major with `engines`.
- `composer.lock` and `package-lock.json` carry the exact dependency set.

The `composer.json` and `package.json` ranges stay compatible with their ecosystems; the lockfiles carry the exact baseline. Do not let a lockfile float without a recorded update and verification.

TypeScript, Vitest, and Playwright were added in F07-01 with the counter entry. Their exact versions are recorded in the table above and `package-lock.json`.

### Patch update log

- **2026-11-10:** F01-01 generated the official `laravel/laravel` 13.11.0 skeleton. Its `laravel/framework: ^13.17` constraint resolved to **v13.42.0**, replacing the F00-02 pin of v13.40.0. This is a same-minor patch update; the skeleton lockfile and Composer install completed successfully.
- **2026-11-10:** F07-01 added TypeScript 7.0.2, Vitest 5.1.0, Playwright 1.65.0, and `@types/node` 24.x for the counter entry and its type/unit/e2e/build checks.
- **2026-11-10:** F01-02 set the Composer platform to PHP 8.4.27, generated `package-lock.json`, pinned Node 24.22.2 in `.nvmrc`, and pinned npm 11.19.1 in `packageManager`. The resolved versions match the baseline: Vite 8.3.7, `laravel-vite-plugin` 3.2.1, Tailwind CSS 4.3.5, and `@tailwindcss/vite` 4.3.5.
- **2026-11-10:** F02-05 installed `laravel/fortify` v1.42.0 for session authentication and password reset. Fortify's registration, profile, two-factor, and passkey features and their generated migrations were removed; only password reset remains enabled.
- **2026-11-10:** F03-01 installed `filament/filament` v5.11.2 with its panel dependencies, Livewire, and Filament assets. The platform and shop panels share the Fortify session guard; Filament's own login and password-reset pages are not enabled.
- **2026-11-10:** F04-01 installed `giggsey/libphonenumber-for-php-lite` v9.0.43 for Ghana-default phone validation and E.164 normalization.

## Compatibility evidence

- Laravel 13 supports PHP 8.3 through 8.5 and was released on 2026-03-17. PHP 8.4.27 is in the supported range. Laravel 13.42.0 requires `php ^8.3` and `composer-runtime-api ^2.2`; Composer 2.11.2 satisfies the runtime API constraint.
- Filament 5.11.2 requires `php ^8.2`, `ext-intl`, and Illuminate `^11.28|^12.0|^13.0`. Laravel 13.42.0 satisfies the Illuminate constraint, and `intl` is in the required extension set.
- Filament 5 documentation requires Tailwind CSS 4.1 or newer. Tailwind CSS 4.3.5 satisfies that requirement.
- Vite 8.3.7 declares Node engines `^20.19.0 || >=22.12.0`. Node 24.22.2 satisfies that range. `laravel-vite-plugin` 3.2.1 declares the same Node range and peer-depends on `vite ^8.0.0`. `@tailwindcss/vite` 4.3.5 peer-supports Vite 5.2 through 8.
- Laravel supports PostgreSQL 10.0 and newer. PostgreSQL 18.6 is supported by PostgreSQL until 2030-11-14.
- Laravel Fortify 1.42.0 requires PHP 8.2 or newer and supports Illuminate 11/12/13. The project uses it for session sign-in and password reset only; registration, profile updates, two-factor authentication, and passkeys remain disabled.
- `giggsey/libphonenumber-for-php-lite` 9.0.43 supports PHP 8.1 through 8.5 and contains the core libphonenumber parsing, validation, and formatting metadata. The project uses it for Ghana-default E.164 normalization; geocoding and carrier mapping are not installed.
- Node 24.22.2 is the current Node 24 LTS patch. Node 24 became Maintenance LTS on 2026-10-20 and reaches end of life on 2028-04-30. Node 26.13.0 is the current Active LTS, but the project baseline names Node 24; changing that needs a recorded decision.
- PHP 8.4 remains in active support until 2026-12-31 and receives security fixes until 2028-12-31. PHP 8.4.27 is the current patch, released 2026-10-21. PHP 8.5 is supported by Laravel 13 but is outside the documented baseline; changing it needs a recorded decision.

## Runtime check status

### Local verification (2026-11-10)

| Check | Result |
|---|---|
| `php -v` | `PHP 8.4.27 (cli) ... (NTS)` |
| `php -m` | All required extensions present |
| `PDO::getAvailableDrivers()` | `pgsql` |
| `composer --version` | `Composer version 2.11.2 2026-11-10 10:09:37` |
| `composer diagnose` | Exit 0; pubkeys, platform, HTTP/HTTPS, GitHub and disk checks OK |
| `node --version` / `npm --version` | `v24.22.2` / `11.19.1` |
| `psql --version` | `psql (PostgreSQL) 18.6 (Ubuntu 18.6-0ubuntu0.26.04.1)` |
| `pg_isready -h 127.0.0.1 -p 5432` | `accepting connections` |
| Local database connection | `repair_smart_local` / `repair_smart_local` / `18.6 (Ubuntu 18.6-0ubuntu0.26.04.1)` |
| PHP PDO connection | Succeeded against the local PostgreSQL 18.6 database |
| `composer validate --strict` | `./composer.json is valid` |
| Composer install from app lockfile | Exit 0; installed `laravel/framework` v13.42.0; platform checks passed |
| `npm install` / `npm ci` | Exit 0 from `package-lock.json`; 96 packages installed |
| npm locked versions | Vite 8.3.7, `laravel-vite-plugin` 3.2.1, Tailwind CSS 4.3.5, `@tailwindcss/vite` 4.3.5 |
| `npm run build` | Exit 0; public CSS 16.68 kB, JS 0.00 kB, manifest generated |
| `php artisan db:show --database=pgsql` | Connected to PostgreSQL 18.6, database `repair_smart_local` |
| `GET /` and `GET /up` | Both returned HTTP 200 from the compiled build |
| `php artisan test` | 4 tests passed; PostgreSQL test database `repair_smart_test` |
| `vendor/bin/pint --test` | Passed |
| Database-down test | Failed with `SQLSTATE[08006]` connection refused; no SQLite fallback |

The extension assertion used:

```shell
php -r 'foreach (["ctype","curl","dom","fileinfo","filter","gd","hash","intl","mbstring","openssl","pdo_pgsql","pgsql","session","tokenizer","xml","xmlwriter","zip"] as $extension) { if (!extension_loaded($extension)) { fwrite(STDERR, "missing extension: {$extension}\n"); exit(1); } } echo "required PHP extensions present\n";'
```

### Remaining checks

| Check | Gate | Next action |
|---|---|---|
| `composer check-platform-reqs` passes | F01-02 | Run after the application lockfile exists |
| Final application `composer.lock` and `package-lock.json` | F01-02 | Generate, inspect, and commit |
| Separate migrator and runtime PostgreSQL roles | F01-03 | Replace the temporary single owner role and grant only required access |
| Vite 8.3.7 production build with Node 24.22.2 | F01-04 / F07-01 | Run the build after the app entry exists |
| CI installs the exact PHP, Node, and PostgreSQL pins | F01-06 | Run the workflow and record each job |
| Windows host reports the same pins | Owner | Run the same checks on Windows |

Local installation details, service commands, and the host temp-directory workaround are in [Local development](local-development.md).

## Installation method: Ubuntu 26.04 local

This is the canonical verification path for the current agent environment. The default Ubuntu 26.04 repositories provide PHP 8.5 and Node 22, not the pinned PHP 8.4 and Node 24. Use the exact sources below rather than the distribution defaults.

### PHP 8.4.27

Ubuntu 26.04 does not ship PHP 8.4 in its configured repositories. Use the signed Sury PHP repository, which currently provides `php8.4-cli` version `8.4.27-1+0~20261021.57+ubuntu26.04~1.gbp7636b9` for the `resolute` release:

```shell
sudo apt-get update
sudo apt-get install -y lsb-release ca-certificates curl
curl -sSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb
sudo dpkg -i /tmp/debsuryorg-archive-keyring.deb
echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" | sudo tee /etc/apt/sources.list.d/php.list
sudo apt-get update
sudo apt-get install -y php8.4-cli php8.4-curl php8.4-gd php8.4-intl php8.4-mbstring php8.4-pgsql php8.4-xml php8.4-zip
sudo update-alternatives --set php /usr/bin/php8.4
php -v
php -m
```

Sury is a third-party package source, not a PHP or Ubuntu first-party repository. It is selected because PHP 8.4 is not available from the Ubuntu 26.04 defaults and because the Sury repository provides co-installable, signed PHP packages for `resolute`. Verify the installed patch with `php -v`; if the repository no longer provides 8.4.27, stop and record the discrepancy before installing the application.

### Composer 2.11.2

Install the pinned phar and verify its published SHA-256 checksum:

```shell
curl -fsSL https://getcomposer.org/download/2.11.2/composer.phar -o /tmp/composer.phar
echo "dd158c0afd41d15fac89e1b4e47b5d42911fe316c3687cd5edac98319b25d028  /tmp/composer.phar" | sha256sum -c -
sudo install -m 0755 /tmp/composer.phar /usr/local/bin/composer
composer --version
```

### Node.js 24.22.2 and npm 11.19.1

Use the official Node.js Linux tarball and verify it against the published `SHASUMS256.txt`:

```shell
cd /tmp
curl -fsSLO https://nodejs.org/dist/v24.22.2/node-v24.22.2-linux-x64.tar.xz
curl -fsSLO https://nodejs.org/dist/v24.22.2/SHASUMS256.txt
grep -F 'node-v24.22.2-linux-x64.tar.xz' SHASUMS256.txt | sha256sum -c -
sudo mkdir -p /usr/local/lib/nodejs
sudo tar -xJf node-v24.22.2-linux-x64.tar.xz -C /usr/local/lib/nodejs
sudo ln -sfn /usr/local/lib/nodejs/node-v24.22.2-linux-x64/bin/node /usr/local/bin/node
sudo ln -sfn /usr/local/lib/nodejs/node-v24.22.2-linux-x64/bin/npm /usr/local/bin/npm
sudo ln -sfn /usr/local/lib/nodejs/node-v24.22.2-linux-x64/bin/npx /usr/local/bin/npx
node --version
npm --version
```

### PostgreSQL 18.6

Ubuntu 26.04 provides PostgreSQL 18.6 as `postgresql-18` and `postgresql-client-18`:

```shell
sudo apt-get install -y postgresql-18 postgresql-client-18
sudo pg_ctlcluster 18 main start
pg_isready
psql --version
```

F00-03 owns database and role creation. Do not reuse a production database or production credentials.

## Installation method: Windows 11

No Windows host is available in this environment, so this path is documented but not verified. The owner should run the same checks and record the actual version output before treating Windows as a supported local environment.

### Exact-patch path

1. Install the Microsoft Visual C++ 2015-2022 x64 redistributable.
2. Download the PHP 8.4.27 non-thread-safe x64 zip from `https://downloads.php.net/~windows/releases/archives/php-8.4.27-1-nts-Win32-vs17-x64.zip`, extract it to a stable directory such as `C:\tools\php-8.4.27`, and add that directory to `PATH`.
3. Copy `php.ini-production` to `php.ini`, set `extension_dir = "ext"`, and enable the required extensions: `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_pgsql`, `pgsql`, `xml`, and `zip`. Confirm the complete list with `php -m`.
4. Install Composer 2.11.2 from `https://getcomposer.org/download/2.11.2/composer.phar`, verify the SHA-256 checksum above, place it in a stable directory, and add a `composer.bat` wrapper that invokes `php "%~dp0composer.phar" %*`.
5. Install Node 24.22.2 from the official MSI at `https://nodejs.org/dist/v24.22.2/node-v24.22.2-x64.msi`.
6. Install PostgreSQL 18.6 with the EDB installer at `https://get.enterprisedb.com/postgresql/postgresql-18.6-1-windows-x64.exe`.
7. Verify `php -v`, `php -m`, `composer --version`, `node --version`, `npm --version`, `psql --version`, and a local PostgreSQL connection.

### Laravel Herd convenience path

Laravel Herd for Windows bundles PHP, Composer, Node/nvm, and can manage PostgreSQL 18 through Herd Pro. It is a reasonable convenience path for the owner, but its bundled patch versions may lag the exact pins above and it has no Linux version. If Herd does not report PHP 8.4.27 and Node 24.22.2, install the exact official binaries above or record the actual versions as a documented deviation. Do not treat a Herd-only check as evidence for the pinned Linux/CI baseline.

## Installation method: CI Linux

The implemented workflow is [.github/workflows/ci.yml](../.github/workflows/ci.yml). It runs on `ubuntu-24.04` with reviewed action commit pins:

- `actions/checkout` v7.0.1
- `shivammathur/setup-php` 2.40.0
- `actions/setup-node` v7.1.0
- `actions/cache` v6.1.0
- `actions/upload-artifact` v7.0.2

The `php` job:

- Starts the `postgres:18.6` service with synthetic CI-only credentials.
- Installs PHP 8.4.27 with the required extensions and Composer 2.11.2.
- Caches Composer downloads with `composer.lock` in the key.
- Runs `composer validate --strict`, `composer install`, and `composer check-platform-reqs`.
- Creates the isolated `repair_smart_test` database with the same migrator/runtime roles via `scripts/setup-test-database.sh`.
- Runs `composer test` and `composer lint`.

The `frontend` job:

- Installs Node 24.22.2 and npm 11.19.1.
- Caches npm using `package-lock.json`.
- Runs `npm ci` and `npm run build`.
- Uploads `public/build` as a short-retention artifact.

Current blocker (2026-11-10): GitHub Actions creates runs but every workflow, including a bare probe, ends in `startup_failure` with zero jobs before a runner is assigned. Actions are enabled for the repository, the GitHub Actions status page is operational, and `actionlint` accepts the workflow. The repository owner reports a GitHub billing issue. No CI job evidence is available until billing/Actions is restored. Local equivalents of both jobs pass. See [logs/errors.md](../logs/errors.md).

## Patch update watch

These scheduled releases may supersede a patch between the F00-02 decision date and F00-03 installation. Recheck before installing and record any adopted patch.

- Node.js has a security release scheduled for 2026-11-11 covering the 24.x line. The current pin is 24.22.2; adopt the replacement 24.x patch if it is available and record it.
- PostgreSQL has a minor release scheduled for 2026-11-12. The current pin is 18.6; if F00-03 runs after that date, install the current 18.x minor and record it. PostgreSQL minor upgrades are compatible.
- Recheck the current PHP 8.4 patch on php.net before installing. The current pin is 8.4.27.
- Recheck the Laravel 13, Filament 5, Composer, Vite, and Tailwind patch releases if F00-03 or F01-02 runs materially later than 2026-11-10.

## Change control

- Patch-level security updates within the same minor may be adopted after F00-03 with an updated lockfile, a rerun of the relevant checks, and a progress note.
- A minor or major change to PHP, Laravel, Filament, Node, or PostgreSQL needs an ADR update before implementation.
- Do not silently replace PHP 8.4 with PHP 8.5 or Node 24 with Node 26 because a default repository offers the newer version. Those are deliberate baseline changes.
- Record the actual installed versions in `logs/progress.md` and this document's unresolved-check table when F00-03 completes.

## Sources

All sources were accessed on **2026-11-10**.

| Source | Used for |
|---|---|
| [Laravel 13 release notes and support policy](https://laravel.com/framework/docs/releases) | Laravel 13 PHP range, support dates, release date |
| [Laravel 13 installation](https://laravel.com/framework/docs/installation) | Local install guidance, Herd Windows and PHP/Composer/Node roles |
| [Laravel 13 database support](https://laravel.com/framework/docs/database#introduction) | PostgreSQL 10.0+ support statement |
| [laravel/framework v13.42.0](https://github.com/laravel/framework/releases/tag/v13.42.0) | Framework patch and release date |
| [laravel/laravel v13.11.0](https://github.com/laravel/laravel/releases/tag/v13.11.0) | Skeleton patch, release date |
| [laravel/laravel 13.x composer.json](https://github.com/laravel/laravel/blob/13.x/composer.json) | PHP and framework constraints, default Vite/Tailwind ranges |
| [Filament 5 installation](https://filamentphp.com/docs/5.x/introduction/installation) | PHP, Laravel, and Tailwind minimums |
| [Filament v5.11.2](https://github.com/filamentphp/filament/releases/tag/v5.11.2) | Filament patch and release date |
| [Filament support package metadata](https://repo.packagist.org/p2/filament/support.json) | `ext-intl`, Illuminate `^13.0`, Livewire constraint |
| [PHP 8.4 release metadata](https://www.php.net/releases/index.php?json&version=8.4) | PHP 8.4.27 and release date |
| [PHP supported versions](https://www.php.net/supported-versions.php) | PHP 8.4 support window |
| [Composer download and checksums](https://getcomposer.org/download/) | Composer 2.11.2 and SHA-256 |
| [Node.js releases](https://nodejs.org/en/about/previous-releases) | Node 24.22.2, LTS status |
| [Node.js release schedule](https://github.com/nodejs/Release) | Node 24 maintenance and end-of-life dates |
| [Node.js November 2026 security release](https://nodejs.org/en/blog/vulnerability/november-2026-security-releases) | Scheduled 24.x security patch on 2026-11-11 |
| [Node 24.22.2 checksums](https://nodejs.org/dist/v24.22.2/SHASUMS256.txt) | Linux tarball and Windows MSI checksums |
| [PostgreSQL versioning policy](https://www.postgresql.org/support/versioning/) | PostgreSQL 18.6 current minor and support dates |
| [PostgreSQL minor release roadmap](https://www.postgresql.org/developer/roadmap/) | Scheduled 2026-11-12 minor release |
| [PostgreSQL 18.6 release](https://www.postgresql.org/about/news/postgresql-186-1711-1615-1519-1424-and-19-beta-3-released-3365/) | PostgreSQL 18.6 release date |
| [Vite releases](https://vite.dev/releases) | Vite 8.3.7 current stable and supported line |
| [Vite 8 announcement](https://vite.dev/blog/announcing-vite8) | Vite 8 Node.js requirement |
| [Vite npm metadata](https://registry.npmjs.org/vite/8.3.7) | Exact Vite engines and package integrity |
| [laravel-vite-plugin npm metadata](https://registry.npmjs.org/laravel-vite-plugin/3.2.1) | Plugin version, peer dependency, Node engines |
| [Tailwind CSS npm metadata](https://registry.npmjs.org/tailwindcss/4.3.5) | Tailwind 4.3.5 current release |
| [`@tailwindcss/vite` npm metadata](https://registry.npmjs.org/@tailwindcss%2fvite/4.3.5) | Tailwind Vite plugin 4.3.5 and Vite 8 peer support |
| [Sury PHP repository](https://packages.sury.org/php/) and [README](https://packages.sury.org/php/README.txt) | PHP 8.4.27 packages for Ubuntu `resolute` |
| [`shivammathur/setup-php` 2.40.0](https://github.com/shivammathur/setup-php) | CI PHP setup and Ubuntu runner support |
| [`actions/setup-node` v7.1.0](https://github.com/actions/setup-node) | CI Node setup |
| [Laravel Herd for Windows](https://herd.laravel.com/windows) | Convenience Windows PHP/Composer/Node path |
| [PHP Windows downloads](https://windows.php.net/download/) and [PHP 8.4.27 NTS archive](https://downloads.php.net/~windows/releases/archives/php-8.4.27-1-nts-Win32-vs17-x64.zip) | PHP 8.4.27 NTS Windows zip |
| [PostgreSQL Windows installers](https://www.postgresql.org/download/windows/) and [EDB 18.6 installer](https://get.enterprisedb.com/postgresql/postgresql-18.6-1-windows-x64.exe) | PostgreSQL 18.6 Windows installer |
| [PostgreSQL Docker image](https://hub.docker.com/_/postgres) | CI PostgreSQL 18.6 service image |
