-- Repair Smart local/CI PostgreSQL role setup.
--
-- Run as a PostgreSQL superuser connected to the target database.
-- Passwords and names are read from the environment:
--   DB_DATABASE, DB_MIGRATION_USERNAME, DB_MIGRATION_PASSWORD,
--   DB_USERNAME, DB_PASSWORD
--
-- This file is safe to rerun. It does not create the database itself.

\set ON_ERROR_STOP on
\getenv database_name DB_DATABASE
\getenv migrator_user DB_MIGRATION_USERNAME
\getenv migrator_password DB_MIGRATION_PASSWORD
\getenv runtime_user DB_USERNAME
\getenv runtime_password DB_PASSWORD

-- Create or update the migration role.
SELECT format(
    'CREATE ROLE %I LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS',
    :'migrator_user',
    :'migrator_password'
)
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'migrator_user')
\gexec

SELECT format(
    'ALTER ROLE %I WITH LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS',
    :'migrator_user',
    :'migrator_password'
)
WHERE EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'migrator_user')
\gexec

-- Create or update the runtime role.
SELECT format(
    'CREATE ROLE %I LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS',
    :'runtime_user',
    :'runtime_password'
)
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'runtime_user')
\gexec

SELECT format(
    'ALTER ROLE %I WITH LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS',
    :'runtime_user',
    :'runtime_password'
)
WHERE EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'runtime_user')
\gexec

-- The migrator owns the database and public schema.
ALTER DATABASE :"database_name" OWNER TO :"migrator_user";
ALTER SCHEMA public OWNER TO :"migrator_user";

-- Remove ambient access and grant only what each role needs.
REVOKE ALL ON DATABASE :"database_name" FROM PUBLIC;
GRANT CONNECT ON DATABASE :"database_name" TO :"migrator_user", :"runtime_user";
REVOKE TEMPORARY ON DATABASE :"database_name" FROM PUBLIC;
GRANT TEMPORARY ON DATABASE :"database_name" TO :"migrator_user";

REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE, CREATE ON SCHEMA public TO :"migrator_user";
GRANT USAGE ON SCHEMA public TO :"runtime_user";
REVOKE CREATE ON SCHEMA public FROM :"runtime_user";

-- Runtime table and sequence access for existing and future objects.
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO :"runtime_user";
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO :"runtime_user";

ALTER DEFAULT PRIVILEGES FOR ROLE :"migrator_user" IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO :"runtime_user";
ALTER DEFAULT PRIVILEGES FOR ROLE :"migrator_user" IN SCHEMA public
    GRANT USAGE, SELECT ON SEQUENCES TO :"runtime_user";
