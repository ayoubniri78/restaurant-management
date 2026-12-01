# DECISIONS

> Dated decision log. Source of truth for design assumptions.

## 2026-12-01 - M0 local setup

- **Docker deferred to M5**: M0 is local-only per updated plan; Docker will be built from scratch in M5.
- **Test DB config**: `when@test` Doctrine `dbname_suffix` set to empty string to use the configured test database name explicitly. `.env.test` defaults to SQLite for smoke tests; real MySQL test DB should be configured in uncommitted `.env.test.local`.
- **MySQL test DB creation**: local MySQL user verified for dev connection but lacked CREATE DATABASE privilege for `restaurant_management_test`; documented in README. Dev DB `restaurant_management` exists.
- **Fixtures bundle**: installed `doctrine/doctrine-fixtures-bundle` in dev/test; default `AppFixtures` kept as placeholder for M1.
