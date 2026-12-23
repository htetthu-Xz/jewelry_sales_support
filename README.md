# Jewelry Sales Supporting System

Shwe Nadi Gold & Jewellery is an academic sales-supporting system. It includes the public jewelry catalog and nine-gem guide, customer accounts and quote requests, pickup/COD order fulfillment, inventory, shop rates, counter checkout, paid receipts, sales history and internal role management.

## Requirements

- PHP 8.3 or compatible newer PHP, with Composer and the extensions required by the lockfile (including PDO MySQL, OpenSSL and Fileinfo).
- MySQL 8 / compatible InnoDB database (the project's local database is `jewelry_sales`).
- Node.js 22.12+ or compatible Node 24, npm, Laravel 13, Vue 3 and Vite 8.4.5.
- A web server pointed at the Laravel `public/` directory. A trusted HTTPS local host is recommended, particularly for QR camera access and signed email links.

## First-time installation

Use a terminal in the project directory. Before any database operation, confirm the intended database and preserve existing records.

1. Install locked PHP and JavaScript dependencies.

   ```bash
   composer install
   npm ci
   ```

2. **Only on a new installation**, copy `.env.example` to `.env` (Windows PowerShell: `Copy-Item .env.example .env`; Linux/macOS: `cp .env.example .env`). Create the MySQL database if it does not already exist. Edit `.env` with the correct DB credentials and browser URL. For the local Laragon installation:

   ```dotenv
   APP_URL=https://jewelry_sales_supporting_system.test
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=jewelry_sales
   QUEUE_CONNECTION=database
   SESSION_DRIVER=database
   MAIL_MAILER=log
   ```

   Keep credentials in `.env`, not Git. Run `php artisan key:generate` **only if this is a new, unconfigured installation with no application key**. Never replace the existing key.

3. After confirming the database and pending migrations:

   ```bash
   php artisan migrate:status
   php artisan migrate
   php artisan admin:create
   npm run build
   ```

   `admin:create` prompts for name, email, password and confirmation. Existing email addresses are rejected; it does not overwrite accounts. No admin or demo inventory is automatically seeded. Do not run the scaffold's `db:seed`, `migrate:fresh`, `migrate:refresh`, `migrate:reset` or `composer setup` on an existing installation.

4. Start Laragon/web server serving `public/`. Open the configured `APP_URL`. For local development without Laragon, use `php artisan serve` only if you update `APP_URL` to the actual local URL; QR camera access requires a secure browser context.

## Required background processes

With Laragon serving the application, run these in **two separate terminals** from the project directory:

```bash
php artisan queue:work database --queue=customer-notifications,customer-verification,default --sleep=1 --timeout=45 --tries=3
```

```bash
php artisan schedule:work
```

The worker consumes account verification and customer notification/quote email jobs. The scheduler checks pickup and quote deadlines every minute. Browser refresh displays new in-site notifications. Restart the worker after code/config changes and start both after reboot. Do not run a second duplicate scheduler. `composer dev` is an alternative development runner that includes its own server, Vite, worker and scheduler; use it only when appropriate for the environment. For handover/demo, compiled assets with `npm run build` and the Laragon stack avoid exposing a Vite dev server.

## Demo setup

- Admin: `/admin/login`; Customer: `/login` and `/register`.
- Configure Shop Settings (shop details, WavePay/KBZPay if used); set today's rates under Shop Rates; register available inventory with cover photos.
- Shop rates can be set manually. SetLive API is optional and its credentials must remain server-side. Do not expose them in a frontend bundle.
- Local `MAIL_MAILER=log` writes verification/quote messages to the Laravel log instead of sending them externally. Use a dedicated demo customer and inspect its link only when needed. Actual email delivery requires a configured mail transport; never expose mail credentials.
- No real money is transferred by this system; wallet payment references and COD cash receipts are confirmed manually by authorized shop operators.

## Readiness and production deployment

```bash
composer check-platform-reqs --lock
php artisan migrate:status
php artisan schedule:list
php artisan queue:failed
npm audit --package-lock-only
```

The health endpoint is `/up`. For a deployed instance configure `APP_ENV=production`, `APP_DEBUG=false`, the actual HTTPS `APP_URL`, secure cookies, a least-privilege database user, correct mail settings, supervised queue worker and a once-per-minute `schedule:run` task. Serve compiled files only; do not expose Vite or private storage. Verify real delivery using an authorized test recipient, and protect database and private inventory photo backups. The source repository does not include live database contents, private uploaded inventory photos, .env or build/dependency directories.

See [LOCAL-SETUP.md](LOCAL-SETUP.md) for local development safeguards and historical implementation notes. Do not reset the existing shared local database for tests. Use the project's rollback-only MySQL tests for relevant changes.

## Academic demonstration / final handover (23 December 2026)

Suggested demonstration: Admin sets the day's shop rates and registers photographed inventory; a verified customer selects one or more pieces, requests a quote, and accepts it within three hours. Show pickup cash, wallet reference review, or free local COD using a dedicated demonstration piece. Pickup cash holds the quoted price for 24 hours without reserving stock; timely wallet proof temporarily holds stock while verified. COD reserves stock on acceptance and requires delivery within 24 hours. Complete the appropriate payment/handover to issue the matching customer and admin paid receipt. Show role permissions, notifications on refresh, and English/Myanmar switching. Expired quotes require a customer-initiated new request.

Local functional, security and readiness checks were completed; final targeted fixes were tested without replaying the entire QA suite. Real external SMTP, actual transfers, physical printing/QR scanning, a fresh independent installation and production deployment are not verified. Local demonstration does not require real payments. Preserve database data, private media and the application key separately before any transfer or deployment. This is an academic single-shop system.
