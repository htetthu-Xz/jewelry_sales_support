# Local Setup

Laravel 13 scaffold from laravel/laravel commit 9a374465724e2e6d2d6c93ed4a607748dedafc89. Vue 3.5.47, Vite 8.0.0 and Tailwind CSS are wired into the root page. The root redirects guests to admin sign-in.

## Current scope

XZ accepted the current local foundation (`5b04533`) on 2026-12-15 (Myanmar time), and recovery is closed. XZ subsequently authorized only the local Inventory V1 slice for an academic simulation; this is not production clearance or authorization for other business features. Use the existing shared MySQL safeguards below. See [inventory plan](docs/inventory-plan.md), [development status](docs/development-status.md) and [verification](docs/verification.md) for current scope, remaining checks and accepted history behavior.

The later approved soft-delete follow-up added only nullable `inventory_items.deleted_at` through targeted migration `2026_12_16_000003_add_deleted_at_to_inventory_items_table` (local batch 4). Its preflight confirmed loopback MySQL `jewelry_sales`, InnoDB and no other pending migration. Do not reset this shared database to repeat verification.

Dashboard reference gold rates use the optional local `SETLIVE_API_KEY` variable. Set it only in the local Laravel environment; do not put it in source, browser code, logs or documentation. When absent, the Dashboard shows rates and estimates as unavailable. The server requests only SetLive's gold endpoint and caches normalized quotes; sales panels remain demos. No scheduler or webhook is required.

Normal Dashboard loading reads a three-minute versioned gold cache and fetches only on a cache miss. The admin-only, CSRF-protected Refresh button can request an upstream check through a same-origin POST, subject to a shared 20-second cooldown and one-minute failure backoff. A failed check retains any usable cached quote and reports the failure; it does not claim a newer quote time.

## Historical setup evidence

- Node 24.24.0 and PHP 8.3.16 were available on Htetthu-Xeno.
- npm run build passed and generated public/build/manifest.json.
- PHP lint passed for routes/web.php.
- [AGENTS.md](AGENTS.md) contains the Jewelry workspace instructions. Consult [project decisions](docs/decisions.md) before changing scope.

## Backend verification

- Packagist returned HTTP 200 after the Xeno VPN was connected. Composer installed Laravel 13.46.0 and generated composer.lock.
- The earlier SQLite smoke test verified the home page, health endpoint, Vue bundle and CSS. SQLite is no longer configured for development or tests; the old file, if present, is not used.
- Laravel now connects to local MySQL at 127.0.0.1:3306, database jewelry_sales. Connection and all three initial migrations were verified. The two baseline tests passed after the switch.
- PHPUnit uses the same local MySQL jewelry_sales database. Do not create a separate test schema. Use read-only checks or rollback-only transactions and do not reset this shared database without explicit approval. The baseline tests do not exercise business data.

## Setup for a future authorized checkout

1. Review `composer.json` scripts first. The scaffold's `composer run setup` generates an application key and forces migrations. Its project creation hooks can create SQLite and run migrations. The Composer test shortcut clears configuration. Avoid these shortcuts. An isolated Git recovery check needs only source extraction and comparison.
2. Use the lockfiles with `composer install` and `npm ci` for approved setup. Create a local environment from the example only if absent. Keep credentials local and preserve existing application keys. Generate a key only for a new, unconfigured installation.
3. Confirm the effective MySQL connection to local `127.0.0.1:3306` and `jewelry_sales` before any database-backed test or approved migration. Verify pending migrations individually. Use read-only checks or roll back synthetic test transactions even on failure. Avoid `RefreshDatabase`, truncation and destructive resets.
4. For approved application changes run `npm run build` and `php artisan test` as applicable. PHPUnit uses array sessions and cache. Verify browser session continuity separately at the Laragon host.

## Laragon browser verification

For implementation review use http://jewelry_sales_supporting_system.test on Htetthu-Xeno, as specified by XZ. Use the Codex in-app browser for the browser check; do not use Firefox because of the local proxy setup. Before testing, confirm the host opens the Jewelry application and its document root is the Laravel public directory. Use localhost only as a separate diagnostic if the Laragon host is unavailable; do not record a localhost pass as validation of the Laragon host.

## Admin access

The additive `users.is_admin` migration was applied on the verified local database. The flag defaults to false. XZ separately authorized a local admin, provisioned outside this task. Stage 5 observed the authenticated dashboard, bilingual layouts and POST sign-out in the Codex in-app browser; server requests after logout redirected to login. Back briefly displayed the cached empty shell, an accepted known limitation to revisit before live shop data appears. XZ closed the historical Firefox 419 issue after clearing affected Secure cookies; no application change was needed. See [verification](docs/verification.md).

