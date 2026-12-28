# Molofy — Setup Guide

This guide explains how to set up and run the project directly without Docker/Sail, both locally and on a production server.

## Local Setup (Without Docker)

## Prerequisites

- **PHP** `8.4` (with `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`)
- **Composer** `2.x`
- **Node.js** `22+` (tested on `v24.22.2`) & **npm** `10+` (tested on `12.2.3`)
- **PostgreSQL** `16+` (Docker setup uses `18`, running locally on port `5432`)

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

Ensure PostgreSQL is running and create the application and testing databases (if they do not exist yet):

```bash
createdb molofy
createdb molofy_testing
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

| Command                      | Description                                                                                 |
| ---------------------------- | ------------------------------------------------------------------------------------------- |
| `composer test`              | Run Pint lint check, PHPStan, frontend checks, Wayfinder generation, and Unit/Feature tests |
| `composer lint`              | Auto-format PHP code with Laravel Pint                                                      |
| `composer types:check`       | Run PHPStan static analysis                                                                 |
| `npm run check`              | Run frontend checks                                                                         |
| `npm run types:check`        | Run `vue-tsc` type checking                                                                 |
| `npm run playwright:install` | Install Chromium for browser tests                                                          |
| `composer test:browser`      | Run Pest browser tests                                                                      |

## Server Setup (Production)

### 1. Server Requirements

- **PHP** `8.4` with **PHP-FPM** and extensions: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`
- **Web Server**: Nginx (or Apache) configured with the document root pointing to `public/`
- **Composer** `2.x`
- **Node.js** `22+` & **npm** `10+` (for building frontend assets)
- **PostgreSQL** `16+` (Docker setup uses `18`)
- **Supervisor** (or `systemd`) for queue workers

### 2. Install & Build

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

### 3. Configure `.env`

```bash
cp .env.example .env
php artisan key:generate
```

Update `.env` for production:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=molofy
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

MOLOFY_ADMIN_EMAIL=admin@your-domain.com
MOLOFY_ADMIN_PASSWORD=strong_password
MOLOFY_ADMIN_NAME="Admin"
```

### 4. Database, Storage & Permissions

Run migrations and initial seeders (in non-local environments `DatabaseSeeder` only seeds core data, not demo records):

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
```

Ensure the web server user (e.g. `www-data`) owns or can write to `storage/` and `bootstrap/cache/`:

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

### 5. Cache Optimization

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

### 6. Nginx Example

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/molofy/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 7. Queue Worker & Scheduler

Since `QUEUE_CONNECTION=database` is used by default, run a persistent queue worker (e.g. via Supervisor):

```ini
[program:molofy-worker]
command=php /var/www/molofy/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/molofy/storage/logs/worker.log
```

Add the Laravel scheduler cron entry (`crontab -e`):

```cron
* * * * * cd /var/www/molofy && php artisan schedule:run >> /dev/null 2>&1
```
