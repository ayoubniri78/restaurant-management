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
