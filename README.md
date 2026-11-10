# Repair Smart

Repair Smart helps electronics repair shops register devices, update repair status, and let customers follow progress through a web link and SMS. The counter app is designed for intermittent connectivity and small data transfers.

The Laravel 13 application scaffold, repeatable local environment, two-role PostgreSQL connection, public Vite landing, and PostgreSQL test runner are in place. The CI workflow is committed but GitHub Actions is currently deferred because of the account billing issue. Follow [the handoff](logs/handoff.md) for the current task and blocker.

## Local setup

Prerequisites are pinned in [Toolchain baseline](docs/toolchain.md): PHP 8.4.27, Composer 2.11.2, Node 24.22.2, npm 11.19.1, and PostgreSQL 18.6. Full service and reset details are in [Local development](docs/local-development.md).

```shell
cp .env.example .env
chmod 600 .env

# Set DB_PASSWORD in .env from your local secret store.
# For this host: /home/ubuntu/.config/repair-smart/local-db.env

composer install
php artisan key:generate
npm ci
npm run build
```

Create or update the local database roles and schema. Use `migrate:fresh` only when the local database can be discarded:

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a

./scripts/setup-database-roles.sh
php artisan migrate:fresh --database=pgsql_migration --force
./scripts/grant-runtime-access.sh
./scripts/setup-test-database.sh
```

Run the application and checks:

```shell
php artisan serve
# Open http://localhost:8000/ and http://localhost:8000/up
composer test
composer lint
```

Create the first platform administrator when needed. The command refuses if one already exists and does not seed a password:

```shell
php artisan platform:create-admin admin@example.test --name="Platform Admin"
```

Platform administration is at `/platform`; the platform shop directory is `/platform/shops`; owner invitations are issued from `/platform/invite-owner`; owner shop administration is at `/shop/{shopSlug}`. Owners manage branches at `/shop/{shopSlug}/branches`, branding and logos at `/shop/{shopSlug}/settings`, workflow labels and SMS preferences at `/shop/{shopSlug}/workflow`, staff and branch grants at `/shop/{shopSlug}/shop-memberships`, and invite front desk from `/shop/{shopSlug}/invite-staff`. Both panels use the shared Fortify `/login` session. Filament assets are published by `composer install`; if they are missing, run `php artisan filament:assets`.

The runtime connection is the application default. Migrations use the separate migrator connection. Tests force the isolated `repair_smart_test` database. GitHub Actions is not a current gate while the billing issue is unresolved; the local commands above are the verification path.

## Project documentation

- [Project brief and launch scope](PROJECT_BRIEF.md)
- [Launch boundaries and pilot defaults](docs/launch-boundaries.md)
- [Staging fixtures and test identities](docs/fixtures.md)
- [External inputs and launch credentials](docs/external-inputs.md)
- [Verification and release ownership](docs/verification-and-release.md)
- [Verification reports](reports/README.md)
- [Pilot feedback log](logs/pilot-feedback.md)
- [Phased implementation plan](docs/phased-implementation-plan.md)
- [Technical design](docs/technical-design.md)
- [Toolchain baseline and installation methods](docs/toolchain.md)
- [Local development setup and PostgreSQL service](docs/local-development.md)
- [Architecture and offline sync overview](docs/architecture.md)
- [Technology and pilot decisions](docs/decisions.md)
- [Security boundaries](docs/security.md)
- [Launch acceptance checks](docs/testing.md)
- [Future optimization](docs/future-optimization.md)
- [Current handoff](logs/handoff.md)
