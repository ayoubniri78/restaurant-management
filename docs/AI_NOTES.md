# AI Notes - Mistakes and Corrections

> Running log maintained during development. Record AI mistakes, wrong assumptions, and corrections.
> Keep entries factual and short. No secrets, no personal data.

## Format

- **Date/Time**:
- **Context** (milestone/task):
- **Mistake**:
- **Impact**:
- **Correction**:
- **Lesson**:

---

## Entries

### 2026-12-01 - Planning
- **Context**: M0/PLAN setup
- **Mistake**: Initial plan assumed Docker in M0 and direct commits on `master`; also proposed `Ingredient.displayUnit` and heavier form UX.
- **Impact**: Would conflict with clarified workflow/constraints and waste time.
- **Correction**: Updated `docs/PLAN.md`: M0 local-only, Docker moved to M5 from scratch; one branch per milestone with user `--no-ff` merge/push; M1 includes UnitConverter/RecipeExpander; M3 split into M3a/M3b/M3c; simple add-line recipe forms; single-select menu form; plain Bootstrap dashboard; dropped `Ingredient.displayUnit`; M7=1h with AI notes.
- **Lesson**: Confirm workflow constraints (git, environment, UX depth) before planning implementation details.

### 2026-12-01 - M0 setup
- **Context**: M0 local setup on existing Symfony skeleton
- **Mistake**: Assumed local MySQL user could create the `_test` database and that Doctrine test suffix behavior matched `.env.test.local` as written.
- **Impact**: `doctrine:database:create --env=test` failed with access denied; initial test DB connection check pointed at suffixed DB name.
- **Correction**: Set `when@test.doctrine.dbal.dbname_suffix` to empty, used SQLite in `.env.test` for smoke tests, documented MySQL test DB/permissions in README, and left `.env.test.local` uncommitted.
- **Lesson**: Verify DB privileges and Doctrine test naming behavior before assuming test DB creation works.

### 2026-12-02 - M5 Docker delivery
- **Context**: M5 Docker stack and in-container test run.
- **Mistake 1**: The first Dockerfile did not install `bcmath`, although the code uses `bccomp()`/`bcadd()` for DECIMAL arithmetic. The in-container suite failed with 66 errors.
- **Impact 1**: Tests were red inside Docker even though they were green locally (local PHP has bcmath).
- **Correction 1**: Added `ext-bcmath` to `composer.json` (so missing extensions fail at install time) and installed it in the image.
- **Mistake 2**: Compose exports `APP_ENV=dev` and a MySQL `DATABASE_URL` into the app container. PHPUnit's `<server>` entry only sets `$_SERVER`, so the test kernel booted in dev and `test.service_container` was missing; the forced test database setup was not applied.
- **Impact 2**: `docker compose exec app php bin/phpunit` failed with 56 errors and could have run the schema-drop bootstrap against the demo MySQL data.
- **Correction 2**: `phpunit.dist.xml` now sets `APP_ENV=test` and the SQLite `DATABASE_URL` with PHPUnit `<env force="true">`. The suite is green in Docker and isolated from the demo database.
- **Mistake 3**: The first `.dockerignore` excluded `docker/`, which would have removed the entrypoint and php-fpm config from the build context.
- **Impact 3**: Caught before building; no failed image shipped.
- **Correction 3**: Kept `docker/` in the context.
- **Lesson**: Test the container image, not only the host. Exported container variables override `.env` files and PHPUnit `<server>` entries; force test settings explicitly.

### 2026-12-02 - M5 smoke test
- **Context**: Fresh Docker stack end-to-end check.
- **Mistake**: Tried to verify the login POST with `curl` without executing JavaScript.
- **Impact**: The Symfony stateless CSRF token stayed at the placeholder `csrf-token`, so the request was rejected and redirected back to `/login`; this looked like a broken login.
- **Correction**: Used the real browser for login and the smoke flow. The CSRF Stimulus controller sets the real token on submit.
- **Lesson**: Exercise JS-dependent security flows in a browser, not with raw HTTP clients.

### 2026-12-02 - M6 Open Food Facts allergens
- **Context**: M6 barcode lookup via Open Food Facts, ingredient allergen aggregation, manager UI, dish allergen display, browser E2E.
- **Mistake**: Manual-override semantics were initially treated as nullable-vs-empty indistinguishable; `manualAllergens = []` (non-null) is the explicit manager declaration of "no known allergen".
- **Impact**: Without the explicit-empty distinction, dishes with a declared no-allergen ingredient would have been flagged incomplete (BR-20).
- **Correction**: `IngredientAllergenManager` distinguishes explicit empty list from null; union OFF + manual computed in `AllergenService`.
- **Lesson**: Nullable vs empty-list semantics must be explicit for boolean-like business declarations; document in DECISIONS.md.
