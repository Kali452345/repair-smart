-- Repair Smart runtime grants applied after migrations.
--
-- Run as a PostgreSQL superuser connected to the target database.
-- The runtime role is read from DB_USERNAME.

\set ON_ERROR_STOP on
\getenv runtime_user DB_USERNAME

GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO :"runtime_user";
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO :"runtime_user";

-- The runtime role may inspect migration history but must not mutate it.
REVOKE INSERT, UPDATE, DELETE ON TABLE public.migrations FROM :"runtime_user";
GRANT SELECT ON TABLE public.migrations TO :"runtime_user";
