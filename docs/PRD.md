# PRD: Restaurant Management System (Menu, Kitchen & Stock)

> PFE Challenge EMC, Subject 2/4. Individual work, AI allowed.
> Deadline: **Wed 2 Dec 2026, 22:00 (Morocco time)**. The last commit pushed before then is evaluated.
> Version 2.0: merged with the business-rules PRD (BR-01 to BR-15 kept, BR-16+ added).
> Audience: AI coding agents + the developer. Single source of truth.

## 1. Goal

A single web tool for a ~60-seat restaurant, from menu to purchasing: manage dishes, menus and recipes,
take orders at tables and send them to the kitchen, track stock and supplier purchases,
and know the real gross margin of every dish.

## 2. Stack (imposed, kept minimal for a 3-day project)

- Symfony 7.4, PHP >= 8.2, Doctrine ORM + Doctrine Migrations, MySQL 8
- **Auth: Symfony Security only** (`make:user`, form login, `access_control` + `role_hierarchy`, CSRF). No OAuth, no SSO, no external auth bundle.
- **Back-office: MakerBundle `make:crud`** as the starting point, then adapt. No EasyAdmin/Sonata.
- **Front: Twig + Bootstrap 5 (CDN or AssetMapper)**. No Node build, no SPA. The kitchen screen refreshes with a simple Turbo frame polling or a meta refresh.
- **External API: Symfony HttpClient** for Open Food Facts (timeout + error handling).
- **Tests: PHPUnit** with Symfony `KernelTestCase` / `WebTestCase` on a dedicated test database.
- **Fixtures: DoctrineFixturesBundle**.
- **Docker Compose with 3 services**: `app` (php-fpm), `web` (nginx), `db` (MySQL 8). A single entrypoint runs migrations and fixtures.
- Controllers stay thin; business rules live in services; PHP enums for statuses, movement types and units.

## 3. Roles and permissions

Roles: `ROLE_GERANT` (manager), `ROLE_SERVEUR` (waiter), `ROLE_CUISINE` (kitchen). GERANT inherits all.
Auth: form login, hashed passwords, CSRF, access control per route.

| Feature | GERANT | SERVEUR | CUISINE |
|---|---|---|---|
| Manage users | Yes | No | No |
| Manage menu, dishes, categories, tables | Yes | No | No |
| Manage ingredients, preparations, recipes | Yes | No | No |
| Create / edit / confirm / cancel orders | Yes | Yes | No |
| View orders | Yes | Yes | Yes |
| Update kitchen status (PENDING > IN_PREPARATION > READY) | Yes | No | Yes |
| Mark item as SERVED | Yes | Yes | No |
| Report a preparation loss (reason KITCHEN_ERROR only) | Yes | No | Yes |
| Manage stock, purchases, suppliers, inventory, other losses | Yes | No | No |
| View dashboard | Yes | No | No |

## 4. Scope by level (cumulative)

### Level 1: Model (15 pts)
- Data model, MySQL schema, Doctrine migrations (no manual SQL).
- Realistic fixtures: ~20 dishes, ~50 ingredients, 3-5 suppliers, ~12 tables, several base preparations, 1-2 menus, 3 demo users (one per role).
- Back-office CRUD (manager): users, categories, dishes (+recipe, instructions), menus, ingredients, preparations, suppliers, tables.

### Level 2: Business rules (15 pts)
- Serving an item decrements ingredient stock (recursively through preparations), once only, in one DB transaction.
- Dish unavailable when ingredients are insufficient; order confirmation refused in that case.
- Unit handling and conversion within a dimension only.
- Stock movements for every change; losses; purchase reception; physical inventory with discrepancies.
- Order, item, purchase and inventory lifecycles validated.
- Automated tests for all of the above.

### Level 3: Product (10 pts)
- Login, roles, access control.
- Waiter: table selection, order taking (dishes + menu selections), availability, confirm, mark served, order history.
- Kitchen: confirmed orders with table number, quantities, instructions, per-item status, progress.
- Manager dashboard (see 7.4).

### Level 4: External API (7 pts)
- Open Food Facts (free, no key): barcode lookup, store as `ExternalProduct`, link to an ingredient, retrieve allergens, display allergens on dishes.
- Handle timeouts, 404, incomplete data. Missing allergen data means UNKNOWN, never "none".

### Level 5: Delivery (8 pts)
- `docker compose up` starts everything; migrations + fixtures automatic or one documented command.
- `INSTALL.md`: prerequisites, install, demo accounts, troubleshooting. Tested on a clean machine.

## 5. Domain model

| Entity | Key fields / notes |
|---|---|
| `User` | email, password, role |
| `DiningTable` | number (unique), seats, active |
| `Category` | name, position |
| `Dish` | name, description, category, price, preparationTime, instructions, active |
| `Menu` | name, price, active |
| `MenuSection` | menu, name (starter/main/dessert), position |
| `MenuSectionOption` | menuSection, dish (allowed choices) |
| `Ingredient` | name, description, baseUnit (G/ML/PIECE), displayUnit, currentStock, minStock, avgUnitCost, externalProduct (nullable) |
| `Preparation` | name, yieldQuantity, yieldUnit, instructions |
| `RecipeItem` | owner (dish XOR preparation), component (ingredient XOR preparation), quantity > 0, unit |
| `Supplier` | name, contactName, email, phone, address |
| `SupplierIngredient` | supplier, ingredient, lastPrice, purchaseUnit |
| `Purchase` / `PurchaseItem` | supplier, status, items (ingredient, quantity, unit, unitPrice), orderedAt, receivedAt |
| `CustomerOrder` | table, waiter, status, createdAt, confirmedAt |
| `OrderItem` | order, dish or menu, parentItem (for menu choices), quantity, status, priceSnapshot, costSnapshot, servedAt, consumedAt |
| `StockMovement` | ingredient, type, quantity (signed, base unit), unit, reason, unitCost, user, links to purchase / orderItem / inventoryItem, createdAt |
| `Inventory` / `InventoryItem` | status, countedAt, user; ingredient, theoreticalQty, countedQty, variance |
| `ExternalProduct` | barcode, name, allergens (raw), allergenStatus (KNOWN/UNKNOWN), fetchedAt |

Rules:
- Quantities and costs are `DECIMAL`, never float. Stock is stored in the ingredient's base unit; conversion only at input/display.
- `currentStock` is a cache of the movement journal and is only changed by `StockService`.
- Units: kg, g, L, ml, piece. kg<>g and L<>ml convert; any other pair is rejected.
- A menu order item has child items (the chosen dishes), preserving the historical composition.

## 6. Business rules

| ID | Rule |
|---|---|
| BR-01 | A dish must have a recipe before it can be sold. |
| BR-02 | Recipe quantities are strictly positive. |
| BR-03 | Ingredient units must be compatible with recipe units. |
| BR-04 | A dish is unavailable when its ingredients are insufficient. |
| BR-05 | Stock is consumed when an order item is served. |
| BR-06 | An order item never consumes stock more than once (`consumedAt` + row lock + unique movement per item/ingredient). |
| BR-07 | Cancelled items never consume stock. |
| BR-08 | Stock never goes negative through normal operations. |
| BR-09 | Every stock change generates a `StockMovement`. |
| BR-10 | Inventory discrepancies are traceable. |
| BR-11 | Purchase price changes never alter historical dish costs. |
| BR-12 | Selling price is frozen when the order is confirmed. |
| BR-13 | A purchase increases stock only when received. |
| BR-14 | Menu choices must respect the menu's allowed options. |
| BR-15 | A preparation cannot depend on itself, directly or indirectly. |
| BR-16 | A table has at most one active order (DRAFT, CONFIRMED, IN_PREPARATION, READY). |
| BR-17 | Confirming an order re-checks availability under lock; any unavailable item blocks confirmation. |
| BR-18 | Cost snapshot is recorded at serving time from the consumed movements' unit costs. |
| BR-19 | A loss requires a reason (EXPIRED, DAMAGED, KITCHEN_ERROR, WASTE) and the responsible user. |
| BR-20 | Missing allergen data = UNKNOWN. Dish allergens = union of its components'; any UNKNOWN makes the dish "allergens incomplete". |
| BR-21 | Only valid status transitions are allowed; a received purchase and a validated inventory are immutable. |
| BR-22 | Order status is derived from its items. An order or item can be cancelled only if not yet SERVED. |

## 7. Lifecycles and calculations

### 7.1 Order
`DRAFT > CONFIRMED > IN_PREPARATION > READY > SERVED`, plus `CANCELLED`.
- Item status: `PENDING > IN_PREPARATION > READY > SERVED` (+ `CANCELLED`).
- Order = CONFIRMED when sent; IN_PREPARATION when the first item starts; READY when all items are ready; SERVED when all are served.

### 7.2 Purchase / Inventory
- Purchase: `DRAFT > ORDERED > RECEIVED` (+ `CANCELLED` before reception). Reception creates PURCHASE movements and updates the weighted average cost:
  `newCost = (stock * cost + qty * price) / (stock + qty)`.
- Inventory: `OPEN > VALIDATED`. Validation creates an ADJUSTMENT movement for each non-zero variance.

### 7.3 Availability, cost, margin
- Availability = current stock minus quantities committed by open (confirmed, not served) items, recursively through preparations. Soft check when adding items; hard check at confirmation (BR-17).
- Dish cost = sum of ingredient quantities x average cost. Gross margin = price - cost. Margin % = (margin / price) x 100.

### 7.4 Dashboard
Total orders, total sales, best-selling dishes, margin per dish, stock levels, low-stock ingredients, suggested purchases (stock below `minStock`), losses by reason, inventory discrepancies.

## 8. Decisions on "Questions to resolve" (copy to `docs/DECISIONS.md`, dated)

1. **Does the cost of a served dish change when a purchase price changes?** No. The price is frozen at confirmation (BR-12), the cost at serving (BR-18). New orders use the current average cost.
2. **How are losses recorded?** As `LOSS` movements with reason enum, quantity, date, user and optional comment (BR-19). Kitchen can report KITCHEN_ERROR losses.
3. **Is a "starter + main + dessert" menu a dish?** No. It is a `Menu` with sections and options. The chosen dishes are stored as child order items, and stock is consumed by those dishes.
4. **Can stock go negative?** No (BR-08). Real-world gaps are fixed by inventory adjustment or loss.
5. **Missing or inconsistent allergen data?** Shown as UNKNOWN, never as "none"; the union rule applies (BR-20); conflicts are flagged for manager review; manual override is allowed.

Other assumptions: single restaurant, MAD, no VAT handling; "served" is a waiter action distinct from kitchen status; a dish can be deleted only if never ordered, otherwise deactivated; no reservation of stock beyond confirmed open items.

## 9. Non-functional requirements

- Security: hashed passwords, CSRF, route-level role checks, no secrets in Git (`.env.example` only).
- Integrity: DB constraints, transactions and pessimistic locks on stock operations.
- Usability: validated forms, clear feedback, readable kitchen screen.
- Performance: pagination on long lists, no N+1 on dashboard, external API with timeout and error handling.

## 10. Testing (10 pts)

Unit: unit conversion, recipe expansion with preparations, cycle detection, dish cost, margin, availability.
Integration: create/confirm/serve order, stock consumption, no double consumption, no negative stock, cancelled items, loss recording, purchase reception and average cost, inventory validation, one active order per table, menu choice validation, allergen aggregation (incl. UNKNOWN).
Security: each role can and cannot access the routes in section 3.

## 11. Screens

Login, Dashboard, Dishes/Categories, Menus, Ingredients, Preparations/Recipes, Suppliers, Purchases, Inventory, Losses, Tables, Users, Order taking, Kitchen display, Order history.

## 12. Deliverables

- [ ] Public GitHub repo from day 1, frequent targeted commits, **no squash, no rebase, no force-push**
- [ ] `README.md`, `PRD.md`, `INSTALL.md`, `.env.example`, `Dockerfile`, `docker-compose.yml`
- [ ] `docs/MODELE.md` (Mermaid ER + choices), `docs/DECISIONS.md` (dated log incl. section 8)
- [ ] `tests/`
- [ ] One-page conceptual note (PDF)
- [ ] Bonus +15: ZIP of AI traces + `LISEZMOI.md` (tools, contents, 3 lessons), with no keys, passwords or personal data
- [ ] Email to `pfe@educationmedia.ma`: repo link, subject, PDF, ZIP

## 13. Build order

1. Skeleton, Docker, MySQL, first commit
2. Entities, migrations, fixtures, `MODELE.md`
3. Back-office CRUD
4. Services (units, recipes, stock, availability, lifecycles) + tests
5. Auth, waiter, kitchen, dashboard
6. Docker polish + `INSTALL.md`
7. Open Food Facts
8. Note, PDF, AI traces, email

## 14. Out of Scope (NOT to be built)

**Product / business**
- Online or in-app reservations, waiting list, floor-plan/table-layout editor (basic table CRUD IS in scope)
- Payments, payment gateways, invoices, receipts, cash register, tips, split bills
- VAT/tax compliance, accounting software integration or exports, multi-currency
- Customer accounts, loyalty programs, promotions, discounts, coupons
- Online/takeaway/delivery ordering, QR self-ordering, customer-facing app
- Staff scheduling, payroll, time tracking (user accounts CRUD IS in scope)
- Multi-restaurant / multi-tenant
- Supplier portal, automatic sending of purchases, EDI; automatic reordering (suggestions only)
- Lot/batch tracking, FIFO/FEFO, expiry management, HACCP traceability
- Stock forecasting, ML demand prediction
- Recipe versioning, automated seasonal menu scheduling
- Operating expenses other than ingredient costs (labor, rent, energy) in margin
- Nutritional values and dietary labels beyond allergens
- Stock reservations beyond confirmed open orders

**Technical**
- OAuth, SSO, 2FA, email verification, password reset, remember-me (demo accounts only)
- SPA/React/Vue, native/mobile apps, PWA/offline mode
- WebSockets/Mercure (polling is enough)
- Public REST/GraphQL API, API Platform, OpenAPI docs
- Kubernetes, Helm, CI/CD pipelines, cloud deployment, monitoring, backups, HTTPS/reverse-proxy setup
- Redis/Memcached, caching layers, Messenger queues, async workers, cron jobs
- Performance tuning beyond avoiding N+1 queries and paginating lists
- Internationalisation (one UI language only)
- EasyAdmin/Sonata or any custom admin framework
- File uploads / image management
- Printing (kitchen tickets), barcode scanner hardware (manual entry only)
- Open Food Facts: no bulk import, no image sync, no scheduled refresh; single lookup by barcode
- Static analysis, code-style tooling and coverage thresholds (optional if time remains)
- Accessibility audit, pixel-perfect design

## 15. Definition of Done

- App starts with one command on a clean machine; demo data and demo accounts work.
- Levels 1-3 functional and tested; levels 4-5 delivered or documented as partial in `README.md`.
- All section 12 deliverables present; Git history tells the story day by day.