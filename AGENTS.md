# AGENTS.md

## Project
Restaurant management web app (menu, recipes, orders, kitchen, stock, purchases, margins).
PFE Challenge EMC, subject 2. Deadline: Wed 2 Dec 2026, 22:00 (Morocco time).
Source of truth: `docs/PRD.md` (scope, business rules BR-xx, Out of Scope), `docs/MODELE.md` (data model), `docs/DECISIONS.md` (decision log).
Read the PRD before any non-trivial task. Never build anything listed in its "Out of Scope" section.

## Stack
Symfony 7.4, PHP >= 8.2, Doctrine ORM + Migrations, MySQL 8, Twig + Bootstrap 5 (no Node build), Symfony Security (form login, no OAuth), HttpClient for Open Food Facts, PHPUnit, DoctrineFixturesBundle, Docker Compose (app / web / db).

## Conventions
- Controllers stay thin. Business rules live in services (`src/Service/`): `UnitConverter`, `StockService`, `AvailabilityService`, `OrderWorkflow`, `CostCalculator`, `RecipeExpander`, `OpenFoodFactsClient`.
- PHP enums for statuses, movement types, roles and units (`src/Enum/`).
- DECIMAL for quantities and money, never float. Stock is stored in the ingredient's base unit.
- Every schema change goes through a Doctrine migration. Never edit the database by hand.
- Stock-changing operations: one DB transaction + pessimistic lock. Never bypass `StockService`.
- Roles: `ROLE_GERANT` > `ROLE_SERVEUR`, `ROLE_CUISINE`. Protect routes with `access_control` or `#[IsGranted]`.
- UI language: French. Code, comments and commits: English.
- Keep it simple: this is a 3-day project. No speculative abstractions.

## Commands (run inside Docker)
- Start: `docker compose up -d`
- Console: `docker compose exec app php bin/console <cmd>`
- Migrations: `docker compose exec app php bin/console doctrine:migrations:migrate -n`
- Fixtures: `docker compose exec app php bin/console doctrine:fixtures:load -n`
- Tests: `docker compose exec app php bin/phpunit`

## Git rules (the history is graded)
- Small, targeted commits with explicit messages (`feat:`, `fix:`, `test:`, `docs:`, `chore:`).
- Commit as you go, after each working step.
- Code written by AI: add the trailer `Co-authored-by: OpenCode <noreply@opencode.ai>`.
- NEVER squash, rebase, amend, `reset --hard` or force-push.
- Never commit secrets, `.env`, API keys or personal data.

## Workflow
1. Plan briefly, then implement one small step.
2. Write or update tests for every business rule touched.
3. Run the tests. Fix failures before moving on.
4. Update `docs/DECISIONS.md` when making a design choice or assumption (dated entry).
5. Commit.

## Definition of done (per task)
Code works, tests pass, no rule from the PRD is violated, docs updated, committed.