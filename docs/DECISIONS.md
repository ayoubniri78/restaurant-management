# DECISIONS

> Dated decision log. Source of truth for design assumptions.

## 2026-12-01 - M0 local setup

- **Docker deferred to M5**: M0 is local-only per updated plan; Docker will be built from scratch in M5.
- **Test DB config**: `when@test` Doctrine `dbname_suffix` set to empty string to use the configured test database name explicitly. `.env.test` defaults to SQLite for smoke tests; real MySQL test DB should be configured in uncommitted `.env.test.local`.
- **MySQL test DB creation**: local MySQL user verified for dev connection but lacked CREATE DATABASE privilege for `restaurant_management_test`; documented in README. Dev DB `restaurant_management` exists.
- **Fixtures bundle**: installed `doctrine/doctrine-fixtures-bundle` in dev/test; default `AppFixtures` kept as placeholder for M1.

## 2026-12-01 - M2 back-office and auth

- **Pagination**: all back-office list screens use 10 rows per page through a shared `PaginationTrait` + `_pagination.html.twig` partial. Out-of-range page numbers are clamped to the last page.
- **Users CRUD deferred**: the PRD/plan mark it optional; the three demo accounts are provided by fixtures. No user-management screen in M2.
- **Recipe line editing**: simple server-side "add line" forms on dish/preparation detail pages, no JavaScript collection. BR-02/BR-03 validation and BR-15 cycle detection run before the line is committed.
- **Access control**: route-level `access_control` covers the PRD §3 matrix for current and planned sections. Controller-level checks will refine action-level permissions in M4 (served/cancel/kitchen status).
- **M2 verification**: full suite with 24 tests / 76 assertions, container and Twig lint OK. This closes the pagination, dish/ingredient smoke, representative role-matrix and documentation gaps found during the M2 review.
