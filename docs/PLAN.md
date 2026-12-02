# PLAN - Restaurant Management (PFE EMC Sujet 2)

> Architect plan. Source of truth: `docs/PRD.md`, `docs/MODELE.md`. No application code in this plan.
> **Now**: Tue 1 Dec 2026, ~13:00 (Morocco). **Deadline**: Wed 2 Dec 2026, 22:00. **Code stop**: 19:30 Dec 2.
> **Budget**: ~20 productive hours (Dec 1: ~6.5h, Dec 2: ~13.5h). Buffer: ~1h before deadline for final packaging/email.

## Principles

- **Priority**: L1-L3 solid > L5 > L4. A working, tested L1-L3 beats a broken L4.
- **Each milestone** ends with: app runs, relevant tests pass, targeted commits pushed on its milestone branch; user reviews, merges with `git merge --no-ff` into `master`, and pushes.
- **BR-first**: business rules live in `src/Service/`; controllers thin. Stock changes only via `StockService`, in DB transaction + pessimistic lock.
- **PRD compliance**: no Out-of-Scope features (no payments, reservations, SPA, OAuth, WebSockets, file uploads, etc.).
- **MODELE alignment**: follow `docs/MODELE.md` (DECIMAL, signed movement journal, `currentStock` cache, XOR RecipeItem, menu parent/child OrderItems, `consumedAt`+lock+unique movement, CMUP). Add `Ingredient.displayUnit` is **dropped**; keep `baseUnit` only.
- **AI traceability**: keep a running list of AI mistakes and corrections in `docs/AI_NOTES.md` during development.

## Git workflow

- **Never commit on `master`/`main`**. The user creates one branch per milestone before work starts; the agent only commits on that branch.
- Before every commit: `git branch --show-current`. If `master` or `main`: STOP, commit nothing, ask user to create/switch branch.
- **Branches**: `feat/m0-setup`, `feat/m1-domain-model`, `feat/m2-backoffice-auth`, `feat/m3a-stock-core`, `feat/m3b-order-workflow`, `feat/m3c-purchase-inventory`, `feat/m4-product-flows`, `feat/m5-docker-delivery`, `feat/m6-open-food-facts`, `docs/final-packaging`.
- Small, targeted commits (`feat:`, `fix:`, `test:`, `docs:`, `chore:`); commit after each working step, never one big commit per milestone. AI commits include `Co-authored-by: OpenCode <noreply@opencode.ai>`.
- **End of milestone**: tests green, user reviews, user merges with `git merge --no-ff` into `master`, user pushes. Agent does **not** merge/push to `master`.
- If `master` moved and branch needs it, ask user to run `git merge master`. **Never** squash, rebase, amend, `reset --hard`, force-push, or delete branches.
- Never commit secrets, `.env.local`, API keys, or personal data.

## Milestone overview

| ID | Goal | Est. | Cumulative | Level |
|---|---|---:|---:|---|
| M0 | Local setup: MySQL, bundles, PHPUnit, README stub | 0.5h | 0.5h | L1 base |
| M1 | Domain model, migrations, fixtures, UnitConverter/RecipeExpander | 3.5h | 4.0h | L1/L2 base |
| M2 | Back-office CRUD + auth/roles | 3.0h | 7.0h | L1/L3 |
| M3a | Stock core: UnitConverter integration, cost, availability, StockService | 1.5h | 8.5h | L2 |
| M3b | Order workflow: confirm, serve, snapshots, menu child items | 2.0h | 10.5h | L2 |
| M3c | Purchase reception, inventory, loss | 1.5h | 12.0h | L2 |
| M4 | Product flows: waiter, kitchen, dashboard | 4.0h | 16.0h | L3 |
| M5 | Docker from scratch + INSTALL + clean-machine check | 2.5h | 18.5h | L5 |
| M6 | Open Food Facts allergens (stretch) | 1.5h | 20.0h | L4 |
| M7 | Final packaging: note, AI traces, email | 1.0h | 21.0h* | Deliverables |

\*M7 overlaps deadline buffer; code stops 19:30 Dec 2, packaging/email by 22:00. **Today's target**: M0-M2 done by ~20:00 Dec 1; **do not start M3 tonight**.

---

## M0 - Local setup (no Docker)

**Goal**: Local dev loop ready; Symfony boots; DB/tests runnable locally. Docker is deferred to M5.

**Deliverables**
- [ ] Verify local MySQL connection and create dev/test DBs (or confirm existing).
- [ ] Install/verify missing bundles: MakerBundle, DoctrineFixturesBundle, PHPUnit/Symfony test pack.
- [ ] `.env.example` updated for local DB; no secrets committed.
- [ ] PHPUnit configured (`phpunit.xml.dist`, test DB env) and runnable locally.
- [ ] `README.md` minimal stub (project, local setup placeholder, test command).

**BR-xx covered**: None directly (infrastructure).

**Tests to write**
- [ ] Smoke: PHPUnit boots (`KernelTestCase`), local test DB connection works.

**Estimated time**: 0.5h.

**Commit checkpoints** (`feat/m0-setup`)
- `chore: verify local setup and install dev bundles`
- `docs: add readme stub and env example`

---

## M1 - Domain model, migrations, fixtures, core converters (L1)

**Goal**: Complete schema, realistic demo data, and early unit/recipe services needed by M2.

**Deliverables**
- [ ] PHP enums: `Role`, `UnitOfMeasure`, `OrderStatus`, `OrderItemStatus`, `PurchaseStatus`, `InventoryStatus`, `StockMovementType`, `LossReason`, `AllergenStatus`.
- [ ] Entities per MODELE: User, DiningTable, Category, Dish, Menu, MenuSection, MenuSectionOption, Ingredient, ExternalProduct, Preparation, RecipeItem, Supplier, SupplierIngredient, Purchase, PurchaseItem, CustomerOrder, OrderItem, StockMovement, Inventory, InventoryItem.
- [ ] Doctrine mappings: DECIMAL for qty/money, FK `ON DELETE RESTRICT`, unique/indexes from MODELE §3, `customer_order` table name. `Ingredient` keeps `baseUnit` only (no `displayUnit`).
- [ ] Validation constraints: RecipeItem quantity > 0, XOR owner/component invariants at entity/service boundary.
- [ ] Migrations generated and applied cleanly on empty DB.
- [ ] Fixtures: 3 users (gerant/serveur/cuisine), ~12 tables, ~5 categories, ~20 dishes, ~50 ingredients, several preparations, 1-2 menus with sections/options, 3-5 suppliers, supplier-ingredient links, sample stock/costs.
- [ ] `UnitConverter`: kg<->g, L<->ml, PIECE identity; reject cross-dimension (BR-03).
- [ ] `RecipeExpander`: expand dish/preparation recursively through preparations/yields; detect cycles (BR-15).
- [ ] `docs/MODELE.md` reviewed against implementation; update only if mismatch (keep PRD/MODELE intent).

**BR-xx covered**: BR-02, BR-03, BR-09, BR-15 (detection service), BR-21/BR-22 foundations.

**Tests to write**
- [ ] Entity/validation: RecipeItem rejects non-positive quantity (BR-02).
- [ ] Unit: UnitConverter same-dimension/cross-dimension rejection (BR-03).
- [ ] Unit: RecipeExpander expansion and cycle detection (BR-15).
- [ ] Migration smoke: migrate fresh DB + load fixtures in test env.

**Estimated time**: 3.5h.

**Commit checkpoints** (`feat/m1-domain-model`)
- `feat: add domain enums and core entities`
- `feat: add order stock purchase inventory entities and migration`
- `feat: add unit converter and recipe expander with tests`
- `feat: add realistic doctrine fixtures`

**Risk note**: RecipeItem XOR and self-referential preparation graph are fiddly in Doctrine; keep mapping simple, enforce complex invariants in services.

---

## M2 - Back-office CRUD + Auth/Roles (L1/L3)

**Goal**: Manager can manage reference data; all users can log in; routes protected.

**Status**: completed on 2026-12-01. Users CRUD remains deferred (optional per plan).

**Deliverables**
- [x] Symfony Security: User implements UserInterface, password hasher, form login, logout, CSRF, role hierarchy `ROLE_GERANT > ROLE_SERVEUR, ROLE_CUISINE`.
- [x] `access_control` rules per PRD §3 matrix.
- [x] Maker CRUD adapted for: Categories, Dishes, Menus/MenuSections/MenuSectionOptions, Ingredients, Preparations, Suppliers/SupplierIngredients, Tables. Users CRUD deferred (optional).
- [x] Dish/Preparation recipe lines edited via a simple **"add line" form on the detail/edit page** (no dynamic JS collection). Use `RecipeExpander` for BR-15 cycle check on save.
- [x] Basic Twig layout with Bootstrap 5 CDN/AssetMapper, French labels, flash messages.
- [x] Pagination on list screens.

**BR-xx covered**: BR-01 (dish cannot be sold without recipe - UI/service guard, final check in M3), BR-02/BR-03 (form validation), BR-14 (menu section options managed), BR-15 (cycle check on save via RecipeExpander), access matrix from PRD §3.

**Tests to write**
- [x] Security/WebTestCase: login page works; each role can/cannot access representative routes (PRD §3).
- [x] Functional smoke: GERANT can create category/dish/ingredient; adding cyclic preparation line is rejected.

**Estimated time**: 3.0h.

**Commit checkpoints** (`feat/m2-backoffice-auth`)
- `feat: add form login security and role access control`
- `feat: add back-office crud for reference data`
- `feat: add recipe line forms and menu management`
- `chore: add optional users crud` (optional)

**Risk note**: CRUD customization can consume time; keep forms usable, not perfect. No dynamic collection JS; simple add-line POST is enough.

---

## M3 - Core business services & tests (L2, split)

**Goal**: All L2 business rules enforced by services; automated tests cover PRD §10. Split into M3a/M3b/M3c, one commit group each.

### M3a - Stock core (`feat/m3a-stock-core`, 1.5h)

**Deliverables**
- [x] `CostCalculator`: dish cost from CMUP, gross margin, margin % (7.3); no float.
- [x] `AvailabilityService`: current stock minus committed open-order quantities, recursive through preparations (BR-04, 7.3).
- [x] `StockService` (only stock mutator): create signed `StockMovement`, update `Ingredient.currentStock` cache, pessimistic lock, DB transaction; prevent negative stock (BR-08, BR-09).

**BR-xx covered**: BR-03/15 already in M1; BR-04, BR-08, BR-09.

**Tests**
- [x] Unit: dish cost, margin, availability.
- [x] Integration: StockService creates movement, updates cache, refuses negative stock.

**Commit checkpoints**
- `feat: add cost calculator and availability service`
- `feat: add stock service with transaction and locking`
- `test: cover stock core business rules`

### M3b - Order workflow (`feat/m3b-order-workflow`, 2.0h)

**Delivered**
- [x] `OrderWorkflow`: status transitions, derived order status (BR-22); cancel guards; active-status helper (BR-16).
- [x] Order creation + menu item add + confirm (BR-16/BR-02/BR-14, BR-17/BR-22/BR-12) incl. transaction + pessimistic locks.
- [x] Serve flow: consume stock (BR-05/BR-06/BR-18), cancelled items refused (BR-22), double serve refused (BR-06).

**Deliverables**
- [x] `OrderWorkflow`: status transitions, derived order status (BR-22); one active order per table (BR-16).
- [x] Confirm: re-check availability under lock; any unavailable item blocks confirmation (BR-17); freeze `price_snapshot` at confirmation (BR-12).
- [x] Menu ordering: parent menu OrderItem + child dish OrderItems; child items have `price_snapshot = 0`; menu choices validated against MenuSectionOptions (BR-14).
- [x] Serve flow: aggregate ingredient consumption per order item, lock OrderItem, set `consumedAt` once, create CONSUMPTION movements, unique (orderItem,ingredient) guard, `cost_snapshot` from consumed movement unit costs (BR-05, BR-06, BR-07, BR-18).
- [x] Cancelled items never consume stock (BR-07); order/item cancel only before SERVED (BR-22).

**BR-xx covered**: BR-01, BR-02, BR-04, BR-05, BR-06, BR-07, BR-12, BR-14, BR-16, BR-17, BR-18, BR-22.

**Tests**
- [x] Unit: order lifecycle transitions, derived status, cancel guards.
- [x] Integration: create/confirm/menu/serve orders; stock consumption; no double consumption; no negative stock; cancelled items consume nothing.
- [x] Edge: confirm refuses unavailable item (BR-17); serve refused/idempotent on consumedAt (BR-06); one active order per table (BR-16).
- [x] Menu: BR-14 invalid choice rejected; child items created with `price_snapshot = 0`; confirmation freezes menu/dish snapshots (BR-12).

**Commit checkpoints**
- `feat: add order workflow status transitions and derived status`
- `feat: add order creation and confirmation with availability check`
- `fix: run order confirmation in transaction with pessimistic ingredient locks`
- `feat: add serve flow with consumption snapshots and locks`
- `test: cover order lifecycle menu and consumption rules`

### M3c - Purchase, inventory, loss (`feat/m3c-purchase-inventory`, 1.5h)

**Delivered**
- [x] `PurchaseWorkflow` + `PurchaseService`: reception DRAFT>ORDERED>RECEIVED (+CANCELLED before reception); single transaction; PURCHASE movements; CMUP `newCost = (stock*cost + qty*price)/(stock+qty)`; immutable after RECEIVED (BR-11, BR-13, BR-21).
- [x] `InventoryWorkflow` + `InventoryService`: OPEN>VALIDATED, theoretical snapshot at open, signed ADJUSTMENT per non-zero variance in one transaction, immutable after VALIDATED (BR-10, BR-21); `StockService::adjust`, BR-08 on resulting stock.
- [x] `StockService::recordLoss`: LOSS movement, mandatory reason/user, optional comment, strictly positive qty, single transaction, BR-08; kitchen KITCHEN_ERROR-only role check deferred to M4 security (BR-19).

**Deliverables**
- [x] Purchase reception: DRAFT>ORDERED>RECEIVED (+CANCELLED before reception). Reception creates PURCHASE movements, updates CMUP `newCost = (stock*cost + qty*price)/(stock+qty)`, immutable after RECEIVED (BR-11, BR-13, BR-21).
- [x] Inventory validation: OPEN>VALIDATED, theoretical qty snapshot at open, ADJUSTMENT per non-zero variance, immutable after VALIDATED (BR-10, BR-21).
- [x] Loss recording: LOSS movement with mandatory reason/user/comment optional; kitchen restricted to KITCHEN_ERROR (BR-19).

**BR-xx covered**: BR-10, BR-11, BR-13, BR-19, BR-21.

**Tests**
- [x] Integration: purchase reception + CMUP; received purchase immutable.
- [x] Integration: inventory validation + adjustment; validated inventory immutable.
- [x] Integration: loss recording with reason/user; KITCHEN_ERROR role constraint covered in M4 security tests.

**Commit checkpoints**
- `feat: add purchase reception and cmup update`
- `feat: add inventory validation and loss recording`
- `test: cover purchase inventory and loss rules`

**M3 exit criteria**: all BR-01–19,21,22 covered by tests; full suite green before M4.

---

## M4 - Product flows: waiter, kitchen, dashboard (L3)

**Goal**: End-to-end usable product for the 3 roles.

**Delivered (feat/m4-product-flows)**
- [x] Waiter: create DRAFT + add dish + confirm hard check (BR-17) + mark SERVED + order history + **cancel order/item before SERVED** (BR-22,BR-07). _(table active-state display + availability display not yet in UI)_
- [x] Order cancellation `OrderService::cancelOrder/cancelItem` (BR-22, BR-07, CSRF).
- [x] Kitchen screen: confirmed/in-prep/ready, table, qty, instructions, per-item PENDING>IN_PREPARATION>READY, progress, scoped 10s polling (loss form + CSRF preserved), CSRF.
- [x] Manager dashboard `DashboardService` + Bootstrap tables: total orders, total sales, best-selling, margin per dish, stock levels, low-stock, suggested purchases, losses by reason, inventory discrepancies; aggregate DQL no N+1.
- [x] Kitchen loss KITCHEN_ERROR only, `StockService::recordLoss`, CSRF.
- [x] Status badges + French feedback.
- [x] **Transactional fixes**: flush before commit + `serveItem`/`receivePurchase`/`validateInventory` atomic (BR-09/10/13/21, BR-05/06); clear+reload regression tests.
- [x] Security baseline reused (form login+CSRF, hashed pwd, GERANT>SERVEUR/CUISINE, access_control, active, `IsGranted`, PUBLIC `/login`).
- [x] Browser audit fixes: dashboard loss reasons rendered as enum values (no 500), waiter confirmation redirects to `/orders` (not forbidden `/kitchen`), valid/invalid kitchen loss and full waiter→kitchen→serve flow verified.

**Not yet built**
- [ ] Menu-section ordering UI (service `addMenuToOrder` exists + BR-14, but **no per-section completeness check**); waiter availability display; table active-state display.
- [ ] `/users`, `/purchases`, `/inventory`, `/losses` manager screens (services exist); kitchen restriction not also enforced in service/security layer.
- [ ] Full per-role security matrix (PRD section 10); order `POST` + CSRF negative tests.

**Deliverables**
- [x] Waiter + kitchen + dashboard. **[menu ordering UI + `/users` `/purchases` `/inventory` `/losses` + full security matrix still open]**

**BR-xx covered**: Operational coverage of BR-04/05/06/07/12/14/16/17/18/19/22 through UI flows; BR-01 enforced before sale.

**Tests to write**
- [ ] WebTestCase/security: waiter cannot access dashboard/users/stock admin; kitchen cannot confirm/serve; manager can access all.
- [ ] Functional: waiter confirm flow shows unavailable item error; kitchen status update changes derived order status; served action creates consumption.

**Estimated time**: 4.0h.

**Commit checkpoints** (`feat/m4-product-flows`)
- `feat: add waiter order taking and serving flow`
- `feat: add kitchen display with polling refresh`
- `feat: add manager dashboard and role-based navigation`

---

## M5 - Docker delivery from scratch (L5)

**Goal**: Clean-machine startup and evaluator-friendly delivery. Docker work moved here from M0.

**Deliverables**
- [x] Docker Compose from scratch: `app` (php-fpm 8.3), `web` (nginx), `db` (MySQL 8), volumes, healthcheck.
- [x] Entrypoint/script: wait for DB, run migrations, load fixtures when the DB is empty (automatic).
- [x] `docker compose up -d --build` starts everything; app reachable on `http://localhost:8080`; demo accounts work.
- [x] `INSTALL.md`: prerequisites, install, env setup, commands, demo accounts, troubleshooting, clean-machine notes, smoke checklist.
- [x] `.env.example` complete; no secrets committed.
- [x] `README.md`: scope, stack, quick start, test command, known partials.
- [x] Verify PRD §12 deliverables present; git history clean/frequent (no squash/rebase/amend/force-push).

**BR-xx covered**: None new; validates delivery of all implemented rules.

**Delivered (feat/m5-docker-delivery)**: `Dockerfile` (PHP 8.3 FPM + bcmath/intl/pdo_mysql/pdo_sqlite/opcache), `docker-compose.yml` (`app` / `web` / `db` MySQL 8, healthchecks, `db_data` volume), idempotent entrypoint (wait → migrate → fixtures only when empty), `.dockerignore`, nginx and PHP-FPM configs, `phpunit` environment isolation, `INSTALL.md` and updated `README.md`. Verified from a deleted volume: build, migrations, fixtures, 3 role logins, waiter → kitchen → serve, stock decreased once, kitchen loss + BR-08, full suite in the container.

**Tests to write**
- [x] Full test suite passes in Docker: `docker compose exec -u www-data app php bin/phpunit` (93 tests, 359 assertions).
- [x] Manual smoke checklist in INSTALL: login 3 roles, create order, confirm, kitchen ready, serve, stock decreased (verified on a fresh Docker stack).

**Estimated time**: 2.5h.

**Commit checkpoints** (`feat/m5-docker-delivery`)
- [x] `chore: add docker compose stack and entrypoint`
- [x] `test: isolate phpunit environment inside docker`
- [x] `docs: add install guide and docker delivery notes`
- [x] `chore: use docker-compose.yml and run console as www-data`

---

## M6 - Open Food Facts allergens (L4, stretch)

**Goal**: Barcode lookup enriches ingredient allergens; dish displays allergen union/UNKNOWN.

**Deliverables**
- [x] `OpenFoodFactsClient` (Symfony HttpClient): barcode lookup, timeout, 404/incomplete-data handling.
- [x] Store `ExternalProduct`; link to Ingredient; manual allergen override preserved.
- [x] `AllergenService`: effective ingredient allergens = OFF union manual; dish allergens = union of components recursively; any UNKNOWN/incomplete => "allergènes incomplets" (BR-20).
- [x] Manager UI: barcode lookup on ingredient, display allergen status; dish detail shows allergens/UNKNOWN.

**BR-xx covered**: BR-20.

**Tests to write**
- [x] Unit: allergen aggregation, UNKNOWN propagation, manual override union.
- [x] Integration: OFF client mocked for timeout/404/incomplete payload; missing data becomes UNKNOWN.

**Status**: delivered on `feat/m6-open-food-facts` (client + aggregation + UI + tests, browser-verified on 2026-12-02); merged into `dev` (HEAD `044f4b8`).

**Estimated time**: 1.5h. **Only start if M0-M5 stable and merged. L5 before L4.**

**Commit checkpoints** (`feat/m6-open-food-facts`)
- `feat: add open food facts client and external product`
- `feat: display dish allergens with unknown handling`
- `test: cover allergen aggregation and off error cases`

---

## M7 - Final packaging (deadline-critical)

**Goal**: Submit all required artifacts before 22:00.

**Status**: pending - starts once M6 is merged into `dev` (done: `044f4b8`).

**Deliverables**
- [ ] `docs/AI_NOTES.md` maintained during development: running list of AI mistakes and corrections (start in M0, update each milestone).
- [ ] One-page conceptual note (PDF).
- [ ] AI traces ZIP + `LISEZMOI.md` if bonus attempted; no secrets/personal data.
- [ ] Final `README.md` states what is complete/partial.
- [ ] Verify last pushed commit before 22:00 Morocco time.
- [ ] Email to `pfe@educationmedia.ma` with repo link, subject, PDF, ZIP.

**BR-xx covered**: N/A.

**Tests to write**: None; run full suite once before final merge/push.

**Estimated time**: 1.0h.

**Commit checkpoints** (`docs/final-packaging`)
- `docs: add ai notes and final readme status`
- `docs: add conceptual note reference`

---

## Cut line (drop first if late)

| Priority to drop | What to drop | Keep instead | Impact |
|---:|---|---|---|
| 1 | M6 Open Food Facts (L4) | Document as partial in README | -7 pts L4; BR-20 unimplemented |
| 2 | Dashboard polish | Plain Bootstrap tables/KPIs only (already planned) | No extra loss |
| 3 | Menu ordering polish | Single form, one select per section, server-side BR-14 validation (already planned) | Keeps BR-14 correct |
| 4 | Inventory/loss back-office polish | Service-level + simple forms/tests proving BR-10/19/21 | Usable but rough admin screens |
| 5 | Kitchen polling prettiness | Meta refresh full page every 10-15s | Acceptable per PRD |
| 6 | Users CRUD | Seeded demo users only; manager can manage via fixtures/DB only if needed | Minor L1 gap, document |
| **Never drop** | M3 core rules/tests, auth/roles, confirm/serve stock flow, Docker startup, INSTALL, migrations/fixtures | - | Losing these breaks L1-L3/L5 and grading core |

**Rule**: if behind by >2h at end of Dec 1, skip M6 and simplify M4. If behind by >4h, reduce CRUD polish but keep business-rule services and tests. **L5 before L4**.

## Main risks

| Risk | Impact | Mitigation |
|---|---|---|
| Doctrine mapping complexity (RecipeItem XOR, self-ref preparation, OrderItem parent/child) | Schema/migration churn, wasted hours | Follow MODELE exactly; enforce XOR/cycle in services first, add DB CHECKs only if stable. |
| Stock concurrency/idempotency bugs (BR-06/08/17) | Core L2 failures | Centralize in `StockService`/`OrderWorkflow`; pessimistic locks; unique movement constraint; integration tests early in M3a/M3b. |
| CRUD/form time sink (nested menu/recipe forms) | Delays L3/L2 | Use Maker CRUD, simple add-line forms (no JS collection), single select per menu section. |
| Docker from scratch late (M5) | L5 loss | Keep stack minimal (3 services); allocate 2.5h; test on clean startup before M6. |
| Scope creep (Out of Scope features) | Time loss, PRD violations | Reject anything in PRD §14; log decision in `docs/DECISIONS.md` when tempted. |
| Late test debt | Broken demo at deadline | Write tests per milestone; never move past M3b with red core tests; do not start M3 tonight. |

## PRD/MODELE watchpoints

- **`Ingredient.displayUnit` dropped**. PRD mentions it; MODELE omits it. Decision: keep `baseUnit` only to reduce scope/risk. Log in `docs/DECISIONS.md`.
- **MODELE adds `Ingredient.manual_allergens`**. Compatible with BR-20; keep nullable.
- **MODELE allows `active` on User/Dish/Ingredient/DiningTable**. Compatible with PRD delete/deactivate rule.
- **"Served" action**: kitchen updates up to READY; **waiter marks SERVED and triggers StockService consumption** (BR-05, PRD §3/§7.1).

## Decisions applied (from your answers)

1. **Git**: one branch per milestone; user creates it; agent commits only on it; never on `master`. User merges `--no-ff` and pushes after review. No squash/rebase/amend/force-push/delete branches.
2. **Docker**: moved out of M0; M5 is Docker from scratch (2.5h). M0 local only (0.5h).
3. **M1 scope**: includes `UnitConverter` + `RecipeExpander` + cycle detection/tests (M1=3.5h) so M2 can use BR-15.
4. **M3 split**: M3a stock core, M3b order workflow/confirm/serve/snapshots, M3c purchase/inventory/loss; one commit group each. M3b includes BR-12 `price_snapshot` at confirmation and menu child items `price_snapshot = 0`.
5. **M2 forms**: recipe lines via simple "add line" form on dish/preparation page (no dynamic collection). Users CRUD last/optional.
6. **Menu ordering**: one single form, one select per menu section, server-side BR-14 validation.
7. **Dashboard**: plain Bootstrap tables/KPIs.
8. **Model**: drop `Ingredient.displayUnit`; keep `baseUnit` only.
9. **M7**: 1h; keep running `docs/AI_NOTES.md` with AI mistakes/corrections during development.
10. **Priority**: L5 before L4. **Today's target**: M0-M2 done by ~20:00; **do not start M3 tonight**.