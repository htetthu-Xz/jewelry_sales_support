# Local Setup

> **Current run guide (23 Dec 2026):** [README.md](README.md) is the authoritative installation/startup checklist. The remaining sections retain historical development notes; older stage-specific statements are not current limitations. Latest implemented flow includes pickup cash/verified wallet references, same-city free COD, admin/manager/staff roles, customer receipts, quote and pickup expiry scheduling, and password-session revocation. Current Vite is 8.4.5. For local Laragon use the actual trusted HTTPS host, the combined queue worker and a separate scheduler. Do not seed or reset the existing database.

Laravel 13 scaffold from laravel/laravel commit 9a374465724e2e6d2d6c93ed4a607748dedafc89. Vue 3.5.47, Vite 8.4.5 and Tailwind CSS serve the public storefront at the root. Admin sign-in is at /admin/login; customer sign-in is at /login and registration is at /register. See [storefront homepage](docs/storefront-homepage.md).

## Current scope

XZ accepted the current local foundation (`5b04533`) on 2026-12-15 (Myanmar time), and recovery is closed. XZ subsequently authorized only the local Inventory V1 slice for an academic simulation; this is not production clearance or authorization for other business features. Use the existing shared MySQL safeguards below. See [inventory plan](docs/inventory-plan.md), [development status](docs/development-status.md) and [verification](docs/verification.md) for current scope, remaining checks and accepted history behavior.

The later approved soft-delete follow-up added only nullable `inventory_items.deleted_at` through targeted migration `2026_12_16_000003_add_deleted_at_to_inventory_items_table` (local batch 4). Its preflight confirmed loopback MySQL `jewelry_sales`, InnoDB and no other pending migration. Do not reset this shared database to repeat verification.

The optional Inventory sale-default fields were added by targeted migration `2026_12_16_000004_add_sale_defaults_to_inventory_items_table` (local batch 5). It adds two nullable columns only, with no backfill. Do not reset the shared database to verify them.

Dashboard reference gold rates use the optional local `SETLIVE_API_KEY` variable. Set it only in the local Laravel environment; do not put it in source, browser code, logs or documentation. When absent, the Dashboard shows rates and estimates as unavailable. The server requests only SetLive's gold endpoint and caches normalized quotes; sales panels use the local Checkout records independently of the gold feed. No scheduler or webhook is required.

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

## Customer verification email queue

Registration and resend enqueue verification email on the `customer-verification` queue. Regular customer sign-in redirects to Home with a one-time sign-in confirmation. A valid verification link resumes verification after sign-in, then redirects to Home with a one-time confirmation. My Account opens the customer profile with password change and Sign out; it does not provide email editing. Local development uses the existing MySQL `jobs` table with `QUEUE_CONNECTION=database`. Start one worker from the project directory while testing:

```powershell
php artisan queue:work database --queue=customer-notifications,customer-verification,default --sleep=1 --timeout=45 --tries=3
```

`composer dev` / `php artisan dev` now listens to the notification, verification and default queues automatically and runs the existing pickup expiry scheduler. If Laragon serves the application without the dev command, run the separate worker above. Do not run only the default queue or only verification; in-site notifications and quote emails would remain pending. Run the worker again after stopping it or rebooting Windows. Restart it after changing application code or mail configuration. Local `MAIL_MAILER=log` writes email to the Laravel log rather than delivering it to an inbox. The worker uses `APP_URL` for links; set it to the browser's intended storefront URL, using HTTPS in production. Verification links expire starting when the worker generates them. Jobs skip deleted, verified, or changed-email accounts and retry delivery failures; inspect failed jobs with `php artisan queue:failed`. Keep a supervised worker for this queue when deploying.

## Customer quote requests

On a verified local MySQL checkout, apply only `database/migrations/2026_12_22_000001_create_customer_order_requests_table.php` if pending. It adds a request table without changing stock. Signed-in customers add pieces from a published product page and review at `/order/review`; a verified email is required to submit. An unverified customer can still select pieces; pressing Request quote keeps the selection on Review order, shows a verification-required toast, and writes no request. Profile shows Resend verification link only while the email is unverified. `STOREFRONT_DELIVERY_CITY` defaults to Hinthada. COD delivery addresses must be reviewed by the shop before quoting; pickup does not save an address. Requests are saved without price, payment, or reservation. My Orders is available from My account. The Admin quote workflow is separate work.

## Testing New Sale selection

Open `/sales/new` as a local admin on trusted HTTPS (`https://jewelry_sales_supporting_system.test`). **Scan QR** opens the camera directly; allow camera access if the browser asks. An eligible scanned piece is added to the draft and the camera closes. Use **Stop camera** to close without adding, or use the existing **Search** by name or item code if camera scanning is unavailable. The bundled decoder runs locally; frames are not uploaded or recorded. The draft remains unsaved.


## Daily shop selling rates

Migration `2026_12_18_000001_create_shop_rate_tables` is additive: it creates `shop_daily_gold_rates` and `shop_gold_rate_fallbacks` without mutating inventory or backfilling prices. On another local checkout, verify the effective loopback MySQL jewelry_sales database and run this migration by its explicit path. Open /shop-rates as the existing admin. Keep SetLive credentials server-side. No scheduler, new account provisioning or remote deployment is required.


## Testing Review Sale

Use today's shop rates or the applicable fresh, explicitly mapped SetLive fallback in the local app. Add a piece, set both draft charges (explicit zeros are valid), and open Review sale. Change the receipt discount and confirm the summary and validation; Back to draft must preserve the selection and draft charges. The pure arithmetic suite runs with `node --test tests/Frontend/review-pricing.test.js` and does not require MySQL. Review creates no record and does not affect stock.


## Cash Checkout

On a fresh local checkout with Shop Rates already migrated, verify loopback MySQL and apply only `database/migrations/2026_12_18_000002_create_sales_tables.php` when pending. The additive migration creates `sales`, `sale_pieces`, and `sale_payments`; it does not backfill or change Inventory. Confirming a real draft now persists a sale and marks its items Sold. For non-persistent smoke tests, use the rollback-only `SaleCheckoutTest` instead of confirming against existing pieces.


## Sales History

On a verified local MySQL checkout with Sales already migrated, apply only `database/migrations/2026_12_19_000003_add_customer_details_to_sales.php` if pending. This adds two nullable columns and the date-order index; do not reset or backfill existing sales. Open `/sales/history` as an admin. Use rollback-only fixture tests for any checkout that would otherwise change Inventory stock.

## Customer My Orders and notification bell

Apply the additive `database/migrations/2026_12_22_000002_create_customer_notifications_table.php` migration on verified local MySQL. Signed-in customers enter My Orders from My account. The order read screen is owner-scoped and uses saved request snapshots. It does not issue a quote, reserve inventory, or collect payment.

The bell shows unread customer notifications on each page load. It supports account and order notifications; current producers are email verification completion and receipt of a quote request. Opening an entry marks only that customer's notification as read and follows an application-owned destination. There is no live polling or WebSocket. The existing verification email worker remains independent. Run both queues in one worker, or run a separate notification worker:

```powershell
php artisan queue:work database --queue=customer-verification,customer-notifications --sleep=1 --timeout=45
```

Do not run the combined worker solely to replace an already running verification worker; you can use `--queue=customer-notifications` for the second worker. The Admin quote-ready event and quote email are pending the Admin quote workflow. Existing verified accounts and orders are not backfilled with new notifications.

## Admin quote issuance (local)

Admin Orders is available at `/admin/orders`; search by the complete short order reference or customer name. On a verified local MySQL checkout, apply only the additive `2026_12_22_000003_create_customer_order_quotes_table.php` migration if pending. Quote pricing uses the shop selling rate for each purity, gross weight for plain gold or net gold for stone-set pieces, recorded gemstone values, explicit wastage and workmanship, and the order discount. Missing rates, unpriceable or unavailable pieces, and unconfirmed COD eligibility block sending. The review price is recalculated at submission. Active quotes cannot be sent twice. After expiry, only the verified customer can reopen the same order with Request a new quote. That moves it to Awaiting quote; Admin can then issue an immutable new version with a fresh three-hour window. Renewal creates no duplicate order, hold, or payment. Quotes last three hours and do not reserve stock or create sales or payments.

Both the in-site notification and quote email are queued on `customer-notifications`; the scheduler also queues one in-site expiry notice per latest expired quote after its three-hour window. It does not renew or issue a quote. A customer must still request a new quote. The additive migration `2026_12_23_000001_add_quote_expiry_notification_marker.php` records the queued notice atomically; `php artisan orders:notify-expired-quotes` is the one-off check. Restart the local worker after code changes. Local mail uses the log transport; testing uses only the in-memory array transport. Customer quote emails link to the owner-scoped order after sign-in. Dealing with partially unavailable requests and accepting a quote to reserve stock are separate steps.

## Customer quote acceptance and unpaid voucher (local)

After verifying local MySQL and UTC, apply only `database/migrations/2026_12_22_000004_create_order_acceptance_tables.php`. It adds immutable acceptance records and an active hold table with one unique row per physical inventory item. The signed-in, email-verified owner accepts the exact current quote from My Orders. Acceptance and counter checkout lock inventory rows in item-code order. An expired/replaced quote, sold/held item, or changed composition makes acceptance fail without a partial hold. A successful retry reopens the existing voucher, without resetting the deadline. A hold does not change the inventory lifecycle status; collection, quote and counter stock lookups exclude held items, and Inventory marks them Reserved and blocks stock edits. The original quote is not repriced.

The on-screen Unpaid voucher retains the accepted quote total and shows a 24-hour payment deadline for pickup, or a 24-hour delivery deadline for COD. It does not print, take payment, or record a sale. Past-due vouchers show a shop-review message; holds do not release automatically in this slice. Payment confirmation, manual release/reconciliation, and fulfillment are separate steps. Edge covered competing test customer sessions sequentially, and the Laravel regression covers counter checkout winning before acceptance and being blocked after it; these are not simultaneous-process stress tests.

## Administrator provisioning

After running the project's migrations, use `php artisan admin:create` in an interactive terminal to create an active administrator. Enter the full name, email, password and password confirmation; password input is hidden. The command rejects existing email addresses rather than changing existing accounts, records CLI provisioning in the internal account audit, and allows the new administrator to sign in at `/admin/login`. Passwords are hashed and never passed as command-line options. No accounts are automatically seeded.


## Pickup payment window (23 December 2026)
Order screens and payment submission/settlement enforce the original 24-hour server deadline. For automatic background cleanup and notification delivery without a page visit, run Laravel's scheduler in a separate terminal:
```powershell
php artisan schedule:work
```
For a one-off maintenance pass: `php artisan orders:expire-pickups`. On a deployed server use the usual once-per-minute `schedule:run` cron alongside the existing queue worker. The command never expires paid pickups or references awaiting review. It does not issue a refund.
