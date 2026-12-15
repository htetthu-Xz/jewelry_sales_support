# Local Setup

Laravel 13 scaffold from laravel/laravel commit 9a374465724e2e6d2d6c93ed4a607748dedafc89. Vue 3.5.47, Vite 8.0.0 and Tailwind CSS are wired into the root page. The root redirects guests to admin sign-in.

## Verified

- Node 24.24.0 and PHP 8.3.16 were available on Htetthu-Xeno.
- npm run build passed and generated public/build/manifest.json.
- PHP lint passed for routes/web.php.
- Agent.md remains unchanged. AGENTS.md is the upstream Laravel scaffold file, not a record of approved Jewelry requirements.

## Backend verification

- Packagist returned HTTP 200 after the Xeno VPN was connected. Composer installed Laravel 13.46.0 and generated composer.lock.
- The earlier SQLite smoke test verified the home page, health endpoint, Vue bundle and CSS. SQLite is no longer configured for development or tests; the old file, if present, is not used.
- Laravel now connects to local MySQL at 127.0.0.1:3306, database jewelry_sales. Connection and all three initial migrations were verified. The two baseline tests passed after the switch.
- PHPUnit uses the same local MySQL jewelry_sales database. Do not create a separate test schema. Use read-only checks or rollback-only transactions and do not reset this shared database without explicit approval. The baseline tests do not exercise business data.

## Run locally

1. On a fresh checkout, run composer install and npm ci. Copy .env.example to .env if it does not exist, generate a local app key, and configure the local MySQL credentials in .env only. Do not commit credentials.
2. Confirm the host and database before running php artisan migrate. Never run a destructive migration against an existing database unless explicitly approved.
3. Run npm run build and php artisan test as relevant. Start php artisan serve --host=127.0.0.1 to check the app locally.

## Laragon browser verification

For implementation review use http://jewelry_sales_supporting_system.test on Htetthu-Xeno, as specified by XZ. Use the Codex in-app browser for the browser check; do not use Firefox because of the local proxy setup. Before testing, confirm the host opens the Jewelry application and its document root is the Laravel public directory. Use localhost only as a separate diagnostic if the Laragon host is unavailable; do not record a localhost pass as validation of the Laragon host.

## Admin access

Apply the additive users.is_admin migration after verifying the local MySQL target. The flag defaults to false. Operator provisioning is a separate action for XZ to authorize before the first real browser sign-in. No default account or password is supplied.

