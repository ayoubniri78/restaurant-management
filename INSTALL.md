# Installation and demo guide

Restaurant management app (PFE EMC, subject 2). This guide starts the whole
stack (PHP-FPM, nginx, MySQL 8) with Docker Compose and explains how to run the
project without Docker as well.

## 1. Prerequisites

**Docker (recommended, no PHP/MySQL/Composer needed on the host):**

- Docker Engine 24+ with the Compose v2 plugin (`docker compose version`)
- About 2 GB of free RAM
- Internet access for the first image build (Composer packages are downloaded)
- Port `8080` free. Override it with `HTTP_PORT=8081` if needed.

**Local installation (optional):**

- PHP 8.2+ with `bcmath`, `ctype`, `iconv`, `intl`, `pdo_mysql` (and
  `pdo_sqlite` for the automated tests)
- Composer 2+
- MySQL 8

## 2. Quick start with Docker

```bash
git clone <repository-url> restaurant-management
cd restaurant-management
docker compose up -d --build
```

The first build takes a few minutes. On startup the `app` container:

1. waits until MySQL accepts connections;
2. runs all Doctrine migrations;
3. loads the demo fixtures **only when the `user` table is empty**;
4. starts PHP-FPM.

nginx exposes the application on <http://localhost:8080>.

Check the stack and the startup log:

```bash
docker compose ps
docker compose logs -f app
```

`db`, `app` and `web` should become `healthy`. Then open
<http://localhost:8080>.

### Demo accounts

| Role | Email | Password |
|---|---|---|
| Gérant (manager) | `gerant@restaurant.test` | `gerant123` |
| Serveur (waiter) | `serveur@restaurant.test` | `serveur123` |
| Cuisine (kitchen) | `cuisine@restaurant.test` | `cuisine123` |

The manager also inherits the waiter and kitchen roles.

### Default Docker settings

| Variable | Default | Used by |
|---|---|---|
| `HTTP_PORT` | `8080` | nginx host port |
| `APP_ENV` | `dev` | app container |
| `APP_DEBUG` | `1` | app container |
| `MYSQL_DATABASE` | `restaurant_management` | app + db |
| `MYSQL_USER` | `app` | app + db |
| `MYSQL_PASSWORD` | `app` | app + db |
| `MYSQL_ROOT_PASSWORD` | `root` | db |
| `LOAD_FIXTURES` | `1` | app entrypoint |
| `OFF_API_URL` | `https://world.openfoodfacts.org` | app (Open Food Facts lookup) |
| `OFF_TIMEOUT` | `5` | app (Open Food Facts lookup, seconds) |

These are demo defaults, not production credentials. Change them before any
non-local use, for example:

```bash
HTTP_PORT=8081 MYSQL_PASSWORD='a-strong-password' docker compose up -d
```

## 3. Common Docker commands

```bash
# Start / stop
docker compose up -d
docker compose down          # keeps the database volume
docker compose down -v       # deletes the database volume (fresh demo data next start)

# Rebuild after changing code or composer.json
docker compose up -d --build

# Logs
docker compose logs -f app web db

# Symfony console
docker compose exec -u www-data app php bin/console about
docker compose exec -u www-data app php bin/console doctrine:migrations:status

# Automated tests (SQLite test database, does not touch the demo data)
docker compose exec -u www-data app php bin/phpunit

# MySQL shell
docker compose exec db mysql -uapp -papp restaurant_management
```

PHP commands run as `www-data` (the same user as PHP-FPM) so the cache and log
files created by console commands stay writable by the application. The
`chown` command in the troubleshooting section is the exception: it needs root.

To reset the demo data:

```bash
docker compose down -v
docker compose up -d --build
```

or, without deleting the volume:

```bash
docker compose exec -u www-data app php bin/console doctrine:fixtures:load -n
```

`doctrine:fixtures:load` purges the database before loading; do not run it on
data you want to keep.

## 4. Local installation without Docker

Docker is the recommended path. For a local PHP/MySQL setup:

```bash
composer install
cp .env.example .env.local
```

Edit `.env.local`:

```dotenv
APP_SECRET=<random 32 hex characters>
DATABASE_URL="mysql://USER:PASSWORD@127.0.0.1:3306/restaurant_management?serverVersion=8.0&charset=utf8mb4"
```

Generate a secret with `php -r 'echo bin2hex(random_bytes(16));'`.

Create the database and load the schema/data:

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
```

Start the development server:

```bash
symfony server:start -d --no-tls --port=8000
# or: php -S 127.0.0.1:8000 -t public
```

Open <http://127.0.0.1:8000>.

Run the tests (they use the SQLite database configured in `.env.test` and do not
touch the MySQL data):

```bash
php bin/phpunit
```

## 5. Manual smoke checklist

Use this after a fresh start to confirm the delivered product:

1. **Authentication / roles**
   - Log in as manager: `/dashboard` is accessible.
   - Log in as waiter: `/orders` and `/orders/new` work, `/dashboard` and
     `/kitchen` return 403.
   - Log in as kitchen: `/kitchen` and `/orders` work, `/orders/new` and
     `/dashboard` return 403.
2. **Waiter order**
   - `/orders/new`: Table 1, `Eau minérale 50cl`, quantity 1, confirm.
   - The order list opens with the flash “Commande confirmée.” and a
     `CONFIRMED` / `PENDING` order.
3. **Kitchen**
   - `/kitchen`: the order for Table 1 is visible.
   - Click **Démarrer**: item becomes `IN_PREPARATION`.
   - Click **Prêt**: item becomes `READY`, order becomes `READY`.
   - The screen refreshes every 10 seconds without losing the loss form.
4. **Serving and stock**
   - As waiter, click **Servir** on the ready item.
   - Flash “Plat servi.”, item and order become `SERVED`.
   - `Eau minérale` stock goes from `20000.0000` to `19500.0000` (500 ml),
     with exactly one `CONSUMPTION` stock movement and cost snapshot `0.4000`.
5. **Losses**
   - As kitchen, report a 1 g loss on `Farine`: green flash “Perte enregistrée.”
     and stock decreases by 1 g.
   - Report a quantity larger than the stock: red flash
     “Stock cannot go negative (BR-08).”, no stock change.
6. **Dashboard**
   - As manager, `/dashboard` shows orders, sales, margins, stock, low-stock
     suggestions, losses by reason (`KITCHEN_ERROR`) and inventory variances.

## 6. Troubleshooting

**`Bind for 0.0.0.0:8080 failed: port is already allocated`**
Another process uses port 8080. Run `HTTP_PORT=8081 docker compose up -d` and
open <http://localhost:8081>.

**`database unreachable after 60 attempts`**
Inspect `docker compose logs db`. The most common causes are a corrupted or
incompatible MySQL volume; `docker compose down -v` recreates it. On a slow
machine, start again with `docker compose up -d`.

**HTTP 500 after startup**
Check `docker compose logs -f app` and `var/log/dev.log` inside the container:

```bash
docker compose exec app tail -f var/log/dev.log
```

If the cache was written by another user, fix permissions:

```bash
docker compose exec app chown -R www-data:www-data var
```

**Fixtures were not loaded**
This is intentional when the database already contains users. Reset with
`docker compose down -v` or run `doctrine:fixtures:load` manually (it purges).

**Code changes are not visible**
The application code is baked into the image (no bind mount). Rebuild with
`docker compose up -d --build`. This also applies after `composer.json` changes.

**`APP_ENV=prod` does not work out of the box**
The demo stack runs in `dev`. Fixtures and PHPUnit are dev dependencies, and
production assets would need `asset-map:compile`. Keep `APP_ENV=dev` for the
evaluation.

**Tests fail with `Call to undefined function bccomp()`**
The PHP image must have the `bcmath` extension. The provided `Dockerfile`
installs it; rebuild with `docker compose build app`.

**Clean machine check**
Only Docker is required. The first `docker compose up -d --build` needs
internet access; afterwards the stack starts without composer or PHP on the
host.
