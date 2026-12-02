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

## 2026-12-01 - M3a stock core

- **CostCalculator**: dish cost computed from CMUP via `RecipeExpander` (base-unit expansion, nested preparations included) using bcmath only (no float). Cost and gross margin are DECIMAL-scale-4 strings; margin % is scale-2. A dish without recipe is rejected (BR-01).
- **AvailabilityService**: `isDishAvailable(dish, committedQuantities)` subtracts committed open-order quantities (keyed by ingredient name, base unit) from current stock; insufficient remaining stock makes the dish unavailable (BR-04). Recursive preparation expansion is delegated to `RecipeExpander`.
- **M3a step 1**: CostCalculator + AvailabilityService delivered with unit tests; full suite green (32 tests / 86 assertions).

## 2026-12-01 - M3a stock core - StockService

- **StockService**: single stock mutator. `consume()` creates a signed `StockMovement` (CONSUMPTION), updates the `Ingredient.currentStock` cache, pessimistic lock (`Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE`) and runs in one transaction (`beginTransaction`/`commit`/`rollback`).
- **Negative stock (BR-08)**: consumption/loss amounts above current stock are refused with a `RuntimeException` before any mutation.
- **Service visibility**: `App\Service\StockService` registered `public: true` so the container can be used directly in integration tests.

## 2026-12-01 - M3b order workflow - OrderWorkflow

- **OrderWorkflow**: status transition tables for orders (`DRAFT > CONFIRMED > IN_PREPARATION > READY > SERVED`, + `CANCELLED`) and items (`PENDING > IN_PREPARATION > READY > SERVED`, + `CANCELLED`); transitions must not skip lifecycle steps; `SERVED` and `CANCELLED` are terminal.
- **Cancel guards (BR-22)**: an order/item can be cancelled only from a non-`SERVED` status; `SERVED`/`CANCELLED` are terminal.
- **Active order (BR-16)**: `DRAFT`, `CONFIRMED`, `IN_PREPARATION`, `READY` are active statuses for a table; `SERVED`/`CANCELLED` are not.
- **Derived status (BR-22)**: order status derived from item statuses — empty items → `DRAFT`; all cancelled → `CANCELLED`; all served → `SERVED`; any item in preparation → `IN_PREPARATION`; all remaining ready → `READY`; pending items → `CONFIRMED`; mixed active states → `READY`.
- **PHP array keys**: transition maps are string-keyed (`enum->value`) because enum cases are not valid PHP array keys; services stay pure (no DB access yet).

## 2026-12-01 - M3b order workflow - OrderWorkflow step 1

- **Delivered**: `OrderWorkflow` service (transitions, derived status, cancel guards, active-status helper) with unit tests; full suite green (49 tests / 140 assertions).

## 2026-12-01 - M3b order workflow - OrderService

- **OrderService**: orchestrates the order workflow. `createDraftOrder` enforces BR-16 (one active order per table). `addDishItemToOrder` validates positive quantity (BR-02). `addMenuToOrder` validates menu choices against MenuSectionOptions (BR-14), creates parent menu item (menu price) + child dish items (price `0.0000`).
- **OrderService::confirmOrder**: runs inside one DB transaction; pessimistically locks involved ingredients (`LockMode::PESSIMISTIC_WRITE`) then re-checks availability (BR-17) before freezing price snapshots and moving DRAFT → CONFIRMED (BR-22, BR-12).

## 2026-12-01 - M3b order workflow - OrderService serve step

- **OrderService::serveItem**: refuses cancelled items (BR-22) and already consumed items (BR-06); consumes stock via `StockService::consumeForOrder` (single transaction, pessimistic ingredient lock, BR-08) with requirements scaled by item quantity; snapshots cost from consumed movement unit costs (BR-18); sets `consumedAt`/`servedAt` and item status → SERVED.

## 2026-12-02 - M3c purchase - Purchase reception + CMUP (step 1)

- **PurchaseWorkflow**: purchase lifecycle DRAFT > ORDERED > RECEIVED (+CANCELLED before reception); RECEIVED is terminal/immutable, cannot cancel once received (BR-21). String-keyed transitions.
- **PurchaseService**: `createPurchase` (ORDERED + `orderedAt`); `receivePurchase` runs in ONE DB transaction; per item converts quantity to base unit (`UnitConverter`, BR-03-style compatible units only), creates PURCHASE movement via `StockService::receive` (BR-09, BR-13, movement linked to purchase item), increases stock, updates weighted-average cost `newCost = (stock*cost + qty*price)/(stock+qty)` (PRD 7.2); then marks RECEIVED + `receivedAt`. BR-11 holds: past cost snapshots on order items are unaffected; only current `Ingredient.avgUnitCost` changes.
- **StockService::receive**: PURCHASE movement; does NOT open its own transaction — caller (`PurchaseService::receivePurchase`) owns the single transaction so stock + status are atomic (still pessimistic-locks the ingredient). Added `purchaseItem` link on the movement. No stock-negative check for increases.
- **CMUP ambiguity (simplest reading)**: PRD formula `newCost = (stock*cost + qty*price)/(stock+qty)`. `qty` is converted to base unit; `price` (PurchaseItem.unitPrice) is taken per the PRD literal formula in that same base-unit quantity — no extra price-per-unit conversion. Holds exactly when purchase unit == base unit. Flag for review.
- **Tests**: `PurchaseWorkflowTest` (lifecycle/cancel); `PurchaseServiceTest` uses an isolated fresh ingredient (no shared-fixture pollution) verifying BR-13 timing, PURCHASE movement, stock + CMUP, BR-21 replay refusal. Full suite OK.

## 2026-12-02 - M3c inventory - Inventory validation (step 2)

- **InventoryWorkflow**: OPEN > VALIDATED only; validated inventory immutable (BR-21).
- **InventoryService**: `openInventory` creates OPEN inventory and snapshots `theoreticalQty = currentStock` for every active ingredient; `setCountedQty` only while OPEN; `validateInventory` in ONE transaction computes `variance = counted - theoretical`, creates signed ADJUSTMENT movement per non-zero variance (BR-09/BR-10, linked to inventoryItem), marks VALIDATED + `validatedAt`. Uncounted lines (countedQty NULL) and zero-variance lines produce no movement.
- **StockService::adjust**: signed ADJUSTMENT; `apply` extended with `inventoryItem`; BR-08 generalized (stock can never go negative, checked on resulting stock, not just CONSUMPTION/LOSS).
- **Ambiguity (simplest)**: only counted lines are adjusted; uncounted lines are skipped. Uncounted != counted-zero. Flag for review.

## 2026-12-02 - M3c loss - Loss recording (step 3)

- **StockService::recordLoss**: LOSS movement, strictly positive quantity (rejects 0/negative), mandatory `LossReason` (EXPIRED/DAMAGED/KITCHEN_ERROR/WASTE), mandatory responsible `User`, optional comment, optional orderItem link; single transaction; pessimistic lock; BR-08 (stock cannot go negative); BR-09 movement. Cost snapshot uses current avg unit cost. PRD BR-19 satisfied at service level.
- **Kitchen restriction**: kitchen may report only KITCHEN_ERROR (PRD section 3) — NOT enforced in StockService; enforced at security/controller in M4 (matches plan "KITCHEN_ERROR role constraint covered in M4 security tests"). Service itself allows any reason; role gating is a security concern.
- **Ambiguity (simplest)**: loss recorded at ingredient level; orderItem link optional. Kitchen preparation-loss UI/security deferred to M4.

## 2026-12-02 - M4 product flows - scope + kitchen/waiter screens

- **Scope decision**: user picked "M4 Product flows" (PRD Level 3) on pre-created `feat/m4-product-flows`. Security baseline (form login + CSRF, hashed passwords, `role_hierarchy` ROLE_GERANT > ROLE_SERVEUR + ROLE_CUISINE, `access_control`, `UserChecker` active, `IsGranted`, public only `/login`) already delivered in M2; not re-done. No new migration.
- **Kitchen status**: `OrderService::updateItemKitchenStatus` (PENDING > IN_PREPARATION > READY only; kitchen cannot SERVED/CANCELLED; invalid transitions BR-22; re-derives order status BR-22; flush). `serveItem` now recomputes order status (order reaches SERVED when all served) + flushes. 
- **Order status recompute**: `recomputeOrderStatus` derives from dish-bearing items only (menu parents aren't kitchen work); skips CANCELLED orders.
- **Kitchen screen** (`/kitchen`, ROLE_CUISINE incl. GERANT): confirmed/in-prep/ready orders, table number, quantity, dish instructions, per-item status, progress, 10s meta refresh (PRD), CSRF-protected POSTs; no public API.
- **Order taking** (`/orders`, view any role; create/confirm + serve = ROLE_SERVEUR incl. GERANT): minimal waiter flow reusing `OrderService`, CSRF; kitchen cannot create/serve. Menu-section ordering UI + cancel/edit deferred.
- **Kitchen loss restriction (from M3c)**: kitchen can report preparation loss with reason KITCHEN_ERROR ONLY (`StockService::recordLoss`, CSRF); manager-only other loss reasons + `/losses` + `/purchases` + `/inventory` UI deferred (services exist). 
- **Dashboard**: minimal page only; full PRD 7.4 metrics (total orders/sales, best-selling, margin, stock, low-stock, suggested purchases, losses, discrepancies) deferred to a later M4 step. Previously kitchen-only `OrderItemStatus::SERVED` could leave order not SERVED; fixed.

## 2026-12-02 - M4 audit + fixes

- **Audit verdict**: M4 was partial. **Critical fix**: `EntityManager::commit()` does NOT flush in this Doctrine ORM; `OrderService::confirmOrder`, `PurchaseService::receivePurchase`, `InventoryService::validateInventory` committed without `flush()`. Empirically order stayed DRAFT/0 items, purchase stayed ORDERED while stock+PURCHASE movement persisted (BR-13!), inventory stayed OPEN while ADJUSTMENTs persisted (BR-10/BR-21!), and retries could double-apply. Now `flush()` before `commit()`. M4 `/orders/new`→`/kitchen` was broken across requests; fixed.
- **serveItem atomic**: serving now runs in ONE transaction (order item pessimistic lock + `consumedAt` recheck BR-06 + stock + `consumedAt`/`servedAt`/`SERVED` + order recompute). `StockService::consumeForOrder` no longer opens its own transaction (caller owns it; only called by serveItem).
- **Cancellation**: `OrderService::cancelOrder` + `cancelItem` (BR-22 only before SERVED; BR-07 cancelled never consume stock; cancel order refuses if any item served; menu children cancelled with parent; recompute order; single transaction; flush). `OrderController` CSRF POSTs. Note: cancelling an order with no served item cancels unserved items; served items can't be cancelled and a partially-served order can't be fully cancelled (simplest safe reading; logged).
- **Dashboard**: `DashboardService` PRD 7.4 + original L3 (total orders, total sales, best-selling dishes, margin per dish via `CostCalculator`, stock levels, low-stock, suggested purchases=minStock−currentStock (no auto-reorder, suggestion only), losses by reason, inventory discrepancies); aggregate DQL no N+1; `/dashboard` ROLE_GERANT. Menu parents excluded from order recompute; cancelled items excluded. 
- **Transactional regression tests**: `TransactionalPersistenceTest` clear+reload; `OrderServiceCancelTest`. 
- **PLAN**: removed duplicate `### M4`; single `## M4`; marked delivered + open.
- **Source of truth**: `docs/PRD.md`. **Could NOT read `docs/sujet-2-restaurant.pdf` as model input**; extracted with `pdftotext` and cross-checked original French subject vs PRD (L3 dashboard + BR alignment + roles + stock + inventory). No Out-of-Scope built. **Not started M5**.

## 2026-12-02 - M4 browser audit fixes

- **Kitchen refresh**: replaced the full-page `<meta http-equiv="refresh" content="10">` with scoped polling that replaces only `#kitchen-orders` every 10s. PRD permits either Turbo frame polling or meta refresh; scoped polling keeps the kitchen-loss form, typed quantity and CSRF token intact (the full reload was resetting them). The static loss form stays outside the refreshed region; `error` flashes are displayed (BR-08 feedback).
- **Dashboard loss reasons**: DQL `getArrayResult()` returns `LossReason` enum instances for `StockMovement.reason`; casting the enum directly to string caused HTTP 500. `DashboardService::lossesByReason()` now maps enum instances to `->value` (fallback `N/A`) and is covered by `DashboardTest`.
- **Waiter confirmation redirect**: after confirming an order, redirect to `/orders` instead of `/kitchen`. `/kitchen` is `ROLE_CUISINE` (plus GERANT), so a waiter's successful confirmation previously ended on a 403 even though the order was created. The order list shows the confirmation flash and the order state; kitchen users keep polling `/kitchen`. Covered by `OrderAccessTest`.
- **Browser E2E verified**: manager dashboard + all back-office indexes 200; cuisine 10s refresh preserved typed loss form/CSRF; valid KITCHEN_ERROR loss moved stock once; oversized loss showed BR-08 without mutation; waiter create → kitchen Démarrer/Prêt → waiter Servir consumed stock once and set cost snapshot; order cancel and item cancel both persisted; role matrix matches PRD. `/health` is still absent (404) and is not part of the PRD/M4 scope; not added.

## 2026-12-02 - M5 Docker delivery

- **Stack**: `docker-compose.yml` now defines `app` (PHP 8.3 FPM, image built from the project Dockerfile), `web` (nginx 1.27) and `db` (MySQL 8.0). The Symfony skeleton `compose.override.yaml` (Postgres + Mailpit) was removed. HTTP is exposed on `8080` by default (`HTTP_PORT` override); MySQL is not published to the host to avoid clashing with a local MySQL.
- **Entrypoint**: waits for MySQL with a dependency-free PDO helper (`docker/db-check.php`), runs `doctrine:migrations:migrate -n --allow-no-migration`, then loads fixtures only when the `user` table is empty. This makes restarts idempotent and prevents an accidental purge of demo orders. `LOAD_FIXTURES=0` disables seeding.
- **Image**: dependencies are installed inside the image (dev dependencies included because fixtures and PHPUnit must run in the container). The code is baked in, not bind-mounted, so `docker compose up -d --build` is required after code or composer changes. `docker/php/zz-app.conf` sets `clear_env = no` so Symfony receives the Compose environment.
- **bcmath**: the first Docker test run failed with `Call to undefined function bccomp()`. `ext-bcmath` is now required in `composer.json` and installed in the Dockerfile alongside `intl`, `pdo_mysql`, `pdo_sqlite` and `opcache`.
- **Test isolation**: inside the container, `APP_ENV=dev` and the MySQL `DATABASE_URL` are exported, which would make PHPUnit boot the dev container and run `tests/bootstrap.php` against the demo MySQL database. `phpunit.dist.xml` now forces `APP_ENV=test` and the SQLite `DATABASE_URL` with `force="true"`, so `docker compose exec -u www-data app php bin/phpunit` never touches demo data. Covered: 93 tests / 359 assertions in Docker.
- **Environment scope**: the demo stack runs with `APP_ENV=dev`. Production asset compilation and a no-dev image are out of scope for the 3-day delivery; documented in `INSTALL.md`.
- **Verification**: fresh volume startup, migrations + fixtures, 3 role logins, waiter order → kitchen Démarrer/Prêt → waiter Servir, stock `20000 → 19500` once, cost snapshot `0.4000`, one `CONSUMPTION` movement, all lints and schema validation OK.

## 2026-12-02 - M6 Open Food Facts allergens

- **Scope**: Level 4 only (PRD), implemented on `feat/m6-open-food-facts` on top of the M5 delivery.
- **API choice**: `https://world.openfoodfacts.org/api/v2/product/{barcode}.json`, field set `code,product_name,product_name_fr,allergens,allergens_tags`, `User-Agent: RestaurantManagement/1.0 (PFE EMC)`, timeout 5s, no key.
- **Not found**: HTTP 404 or `status: 0` => lookup returns `null`; nothing is persisted.
- **Failure handling**: transport error, 5xx or invalid JSON => `OpenFoodFactsException`; manager keeps manual allergens, flashes a French error, no crash, no silent data loss.
- **Incomplete data**: product found with no usable allergen tags => `ExternalProduct.allergens = null` and status `UNKNOWN`; empty/`none` tags are never interpreted as "no allergen".
- **Manual override**: comma separated list parsed/trimmed/deduplicated. `manualAllergens = []` (non-null) is now an explicit manager declaration of "no known allergen"; `null` still means "no data entered". Combining a list and the explicit "no allergen" checkbox is rejected.
- **Effective allergens**: Open Food Facts tags union manual override; normalized/deduplicated; ingredient status `KNOWN` when a manual declaration or a KNOWN product exists, else `UNKNOWN`.
- **Dish allergens**: union of component allergens recursively through preparations (reusing `RecipeExpander`, cycle guard BR-15); dish marked incomplete when there is no recipe, an empty sub-preparation, a cycle, or any component with `UNKNOWN` status.
- **Assumptions logged**: automatic conflict detection (OFF English tags vs manual free text) deferred to a later step; public customer-facing allergen display is not built (Out of Scope).
