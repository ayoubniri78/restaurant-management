# Restaurant Management (PFE EMC - Sujet 2)

Symfony 7.4 restaurant management app: menu and recipes, table orders, kitchen
display, stock movements, costs and gross margins.

## Status

| Milestone | Scope | Status |
|---|---|---|
| M0 | Local setup | Done |
| M1 | Domain model, migration, fixtures, unit conversion | Done |
| M2 | Back-office CRUD, authentication and roles | Done |
| M3 | Stock core, order workflow, purchases/inventory services | Done (services + tests) |
| M4 | Waiter, kitchen, dashboard product flows | Done |
| M5 | Docker delivery from scratch, `INSTALL.md` | Done |
| M6 | Open Food Facts allergens (level 4) | Not started |
| M7 | Final packaging (note, AI traces, email) | Not started |

Known partials are listed in [Known partials](#known-partials).

## Quick start (Docker)

Prerequisites: Docker Engine 24+ with Compose v2. No PHP, Composer or MySQL is
needed on the host.

```bash
git clone <repository-url> restaurant-management
cd restaurant-management
docker compose up -d --build
```

Wait for the first build and the startup log, then open
<http://localhost:8080>. The entrypoint waits for MySQL, runs migrations and
loads the fixtures only when the database is empty.

```bash
docker compose ps
docker compose logs -f app
```

Demo accounts:

| Role | Email | Password |
|---|---|---|
| Gérant (manager) | `gerant@restaurant.test` | `gerant123` |
| Serveur (waiter) | `serveur@restaurant.test` | `serveur123` |
| Cuisine (kitchen) | `cuisine@restaurant.test` | `cuisine123` |

Full installation, commands and troubleshooting: [INSTALL.md](INSTALL.md).

## Stack

- PHP 8.2+ (Docker image: PHP 8.3 FPM), Symfony 7.4
- Doctrine ORM + Doctrine Migrations, MySQL 8
- Twig + Bootstrap 5 (CDN), Symfony AssetMapper / Turbo, no Node build
- Symfony Security (form login, CSRF, role hierarchy)
- PHPUnit, DoctrineFixturesBundle
- Docker Compose: `app` (PHP-FPM), `web` (nginx), `db` (MySQL 8)

## Features

- Menu management: categories, dishes with recipes and instructions, menus with
  sections and allowed dish options.
- Ingredients, preparations (nested recipes), suppliers and supplier prices.
- Dining tables and role-based access control (manager > waiter / kitchen).
- Order taking by the waiter, menu/dish choices, confirmation with a hard
  availability check under lock (BR-17).
- Kitchen display: confirmed orders, table, quantities, instructions, per-item
  `PENDING > IN_PREPARATION > READY`, 10-second scoped refresh, kitchen losses.
- Serving an item consumes ingredient stock recursively through preparations,
  exactly once, in one transaction, and snapshots the cost (BR-05/06/18).
- Stock service: movements for every change, weighted average cost, losses,
  purchase reception, physical inventory adjustments, no negative stock.
- Manager dashboard: orders, sales, best sellers, margin per dish, stock levels,
  low-stock suggestions, losses by reason and inventory variances.

## Tests

```bash
# Docker
docker compose exec -u www-data app php bin/phpunit

# Local
php bin/phpunit
```

The suite covers the business rules (unit conversion, recipe expansion and
cycles, availability, order lifecycle, stock consumption without double
consumption, losses, purchase reception and average cost, inventory, role
access). Tests use a separate SQLite database and never touch the demo MySQL
data.

Lint and schema checks:

```bash
docker compose exec -u www-data app php bin/console lint:twig templates
docker compose exec -u www-data app php bin/console lint:container
docker compose exec -u www-data app php bin/console lint:yaml config
docker compose exec -u www-data app php bin/console doctrine:schema:validate
```

## Known partials

- **Open Food Facts (level 4, M6)** is not implemented yet: no barcode lookup,
  no `ExternalProduct` UI, no allergen aggregation on dishes.
- **Dedicated manager screens for purchases, inventory and losses** are not
  built yet; the services and integration tests exist (`PurchaseService`,
  `InventoryService`, `StockService`), and the kitchen loss form is available.
- **User management CRUD** is not built; the three demo accounts come from the
  fixtures. Authentication, roles and access control are complete.
- The demo stack runs with `APP_ENV=dev` (profiler enabled). Production asset
  compilation and a production deployment are out of scope.

## Project docs

- [docs/PRD.md](docs/PRD.md) - requirements and business rules
- [docs/MODELE.md](docs/MODELE.md) - data model
- [docs/PLAN.md](docs/PLAN.md) - milestone plan and status
- [docs/DECISIONS.md](docs/DECISIONS.md) - dated decision log
- [docs/AI_NOTES.md](docs/AI_NOTES.md) - AI mistakes and corrections log
- [INSTALL.md](INSTALL.md) - installation, commands, smoke checklist
