# Restaurant Management (PFE EMC - Sujet 2)

Symfony 7.4 restaurant management app (menu, recipes, orders, kitchen, stock, purchases, margins).

## Scope / Status

- **M0 (local setup)**: done.
- **M1 (domain model, migration, fixtures, converters)**: done.
- **M2 (back-office CRUD + auth/roles)**: done.
- **M3+**: planned per `docs/PLAN.md`.

## Stack

- PHP >= 8.2, Symfony 7.4, Doctrine ORM + Migrations
- MySQL 8
- Twig + Bootstrap 5 (no Node build)
- PHPUnit, DoctrineFixturesBundle

## Local setup (M0-M2, no Docker)

Docker is deferred to M5. Current setup is local.

### Prerequisites

- PHP 8.2+ with common Symfony extensions (ctype, iconv, pdo_mysql, intl, mbstring, xml)
- Composer 2+
- MySQL 8

### Install

```bash
composer install
cp .env.example .env.local
# Edit .env.local: set APP_SECRET and DATABASE_URL
```

Create databases (adjust user/privileges as needed):

```sql
CREATE DATABASE restaurant_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE restaurant_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Configure test DB in `.env.test.local` (uncommitted):

```dotenv
DATABASE_URL="mysql://USER:PASSWORD@127.0.0.1:3306/restaurant_management?serverVersion=8.0&charset=utf8mb4"
```

> Note: Doctrine test config may append a `_test` suffix depending on environment config. Ensure your test DB/user permissions match.

## Tests

```bash
php bin/phpunit
```

Demo accounts (after `php bin/console doctrine:fixtures:load -n`):

| Role | Email | Password |
|---|---|---|
| Gérant | `gerant@restaurant.test` | `gerant123` |
| Serveur | `serveur@restaurant.test` | `serveur123` |
| Cuisine | `cuisine@restaurant.test` | `cuisine123` |

## Project docs

- `docs/PRD.md` - product requirements / business rules
- `docs/MODELE.md` - data model
- `docs/PLAN.md` - milestone plan
- `docs/DECISIONS.md` - decision log
- `docs/AI_NOTES.md` - AI mistakes/corrections log
