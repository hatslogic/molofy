# Molofy — Local Setup (Without Docker)

This guide explains how to set up and run the project directly on your machine without Docker/Sail.

## Prerequisites

- **PHP** `8.4` (with `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`)
- **Composer**
- **Node.js** & **npm**
- **PostgreSQL** (running locally on port `5432`)

## 1. Install Dependencies

```bash
composer install
npm install
```

## 2. Configure Environment

Copy `.env.example` to `.env` and generate the application key:

```bash
cp .env.example .env
php artisan key:generate
```

Update `.env` for a direct local setup (instead of the Docker `pgsql` host):

```dotenv
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=molofy
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

Optionally set the initial platform admin credentials in `.env` before seeding:

```dotenv
MOLOFY_ADMIN_EMAIL=admin@example.com
MOLOFY_ADMIN_PASSWORD=secret
MOLOFY_ADMIN_NAME="Admin"
```

## 3. Create & Migrate the Database

Ensure PostgreSQL is running and create the `molofy` database (if it doesn't exist yet):

```bash
createdb molofy
```

Run migrations and seed the database:

```bash
php artisan migrate --seed
```

> When `APP_ENV=local`, `DatabaseSeeder` also seeds demo providers, boats, and bookings in addition to core roles, permissions, types, settings, and email templates.

## 4. Run the Application

Start the local development environment:

```bash
composer dev
```

Or run the servers individually in separate terminals:

```bash
php artisan serve
npm run dev
```

For a production asset build instead of the Vite dev server:

```bash
npm run build
```

Once running, open `http://localhost:8000` in your browser.

## Useful Commands

| Command | Description |
| --- | --- |
| `composer test` | Run Pint lint check, PHPStan, frontend checks, Wayfinder generation, and Unit/Feature tests |
| `composer lint` | Auto-format PHP code with Laravel Pint |
| `composer types:check` | Run PHPStan static analysis |
| `npm run check` | Run frontend checks |
| `npm run types:check` | Run `vue-tsc` type checking |
| `npm run playwright:install` | Install Chromium for browser tests |
| `composer test:browser` | Run Pest browser tests |
