# Docker (Laravel Sail)

This project runs locally with [Laravel Sail](https://laravel.com/docs/sail): PHP 8.4, PostgreSQL 18, and Adminer.

## Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (or Docker Engine + Compose)
- Composer (for the initial `composer install` on the host)

## First-time setup

```bash
composer install
cp .env.example .env
php artisan key:generate

./vendor/bin/sail up -d --build
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

Optional alias (add to your shell profile):

```bash
alias sail='./vendor/bin/sail'
```

## Start / stop

```bash
./vendor/bin/sail up -d      # start in background
./vendor/bin/sail down       # stop containers
./vendor/bin/sail ps         # container status
```

## Services and ports

| Service    | URL / address         | Notes                                                         |
| ---------- | --------------------- | ------------------------------------------------------------- |
| App        | http://localhost:8000 | `APP_PORT` (maps to container port 80)                        |
| Vite       | http://localhost:5173 | `VITE_PORT` when running `sail npm run dev`                   |
| Adminer    | http://localhost:8080 | Database web UI                                               |
| PostgreSQL | `127.0.0.1:5433`      | Host forward (`FORWARD_DB_PORT`); containers use `pgsql:5432` |

If a host port is already in use, change the matching variable in `.env` and restart:

```bash
./vendor/bin/sail down
./vendor/bin/sail up -d
```

## Database access

Credentials (from `.env`):

| Field    | Value      |
| -------- | ---------- |
| Database | `molofy`   |
| Username | `sail`     |
| Password | `password` |

### Adminer

1. Open http://localhost:8080
2. System: **PostgreSQL**
3. Server: **pgsql**
4. Username / password / database: as above

### External clients (TablePlus, DBeaver, `psql`)

- Host: `127.0.0.1`
- Port: `5433` (or whatever `FORWARD_DB_PORT` is set to)
- Username / password / database: as above

```bash
psql -h 127.0.0.1 -p 5433 -U sail -d molofy
```

## Common Sail commands

```bash
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan migrate:fresh --seed
./vendor/bin/sail artisan test
./vendor/bin/sail artisan tinker

./vendor/bin/sail npm run dev
./vendor/bin/sail npm run build

./vendor/bin/sail composer install
./vendor/bin/sail shell          # bash inside the app container
./vendor/bin/sail logs -f        # follow container logs
```

## Environment notes

Inside Docker, Laravel must talk to the Postgres service by hostname:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=pgsql
DB_PORT=5432
DB_DATABASE=molofy
DB_USERNAME=sail
DB_PASSWORD=password
```

Do not set `DB_HOST=127.0.0.1` while using Sail for the app container. Use `127.0.0.1` only from tools on your Mac connecting through `FORWARD_DB_PORT`.

Tests use the `molofy_testing` PostgreSQL database. See `phpunit.xml`. Create that database before running the suite if it does not already exist.

## Troubleshooting

**Port already in use**

```bash
lsof -iTCP:8000 -sTCP:LISTEN
lsof -iTCP:5433 -sTCP:LISTEN
lsof -iTCP:8080 -sTCP:LISTEN
```

Change `APP_PORT`, `FORWARD_DB_PORT`, or `FORWARD_ADMINER_PORT` in `.env`, then `sail down && sail up -d`.

**Rebuild the app image**

```bash
./vendor/bin/sail build --no-cache
./vendor/bin/sail up -d
```

**Reset the database volume** (destroys local data)

```bash
./vendor/bin/sail down -v
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
```
