# Jewelry Development Status

**Baseline verified:** 2026-12-15 (Myanmar time). Admin authentication is implemented.

- Local workspace: D:/laragon/www/jewelry_sales_supporting_system on Htetthu-Xeno; registered in Codex as Jewelry Sales Supporting. No engineering chat or remote publication is required to use this workspace.
- Laravel 13.46.0 and Vue 3.5.47 are in place. Composer install, the Vite build, and PHP route lint passed. The baseline localhost check returned HTTP 200 for the home page, health endpoint, Vue bundle, and CSS.
- After switching to MySQL, the app connection to jewelry_sales and three initial Laravel migrations were verified. Two baseline tests passed at the MySQL setup stage. PHPUnit was then pointed to the same database by XZ's decision; the configuration was verified without writing database data. No business-feature tests or printer checks have run.
- See [LOCAL-SETUP.md](../LOCAL-SETUP.md) for setup commands. The dev server used for verification is not left running.

## Implemented: admin authentication

XZ accepted the sign-in and empty dashboard design preview on 2026-12-15. Implement sign-in, a protected dashboard shell, and sign-out before inventory. Keep public registration, role-management screens, and reports out of the first implementation. Refine necessary UI details as features are implemented and document them in Design.md. The additive migration ran after Laravel confirmed local MySQL jewelry_sales on Htetthu-Xeno. PHPUnit passed 3 tests and 39 assertions with synthetic accounts rolled back. The Vite build passed. In the Codex in-app browser, the Laragon root redirected to sign-in, rejected synthetic credentials, and switched the error to Myanmar. Successful browser sign-in, dashboard rendering, and browser sign-out await operator provisioning.

## Later: inventory identity and gold-rate history

Not started. Confirm task scope before implementation. Check applicable rules in [AGENTS.md](../AGENTS.md), [requirements.md](requirements.md), and [decisions.md](decisions.md).

1. Record one representative piece with a unique item code, configurable purity, and Myanmar weight. Draft the QR identity; do not assume printer behavior or a label format.
2. Store distinct buying and selling rates and retain their history. Confirm any precision or rate-timing rule needed by the schema before choosing it.
3. Verify validation, code uniqueness, and rate history with synthetic data and non-destructive tests. Update the affected docs with test evidence and any limitation.

Defer sale execution, discounts, price overrides, valuation, buyback, exchange, and financial reporting until their rules are confirmed.


### Sign-in regression follow-up

Vue was restoring the server-provided email on each visibility toggle because the input used a one-way value binding. The sign-in form now initializes a reactive email value from the previous submission and updates it as the user types. Before the fix the browser showed the email become empty while the password remained populated. After the fix both fields stayed populated across Show and Hide at 1440 × 900 and 390 × 844. The browser tool redacted field contents, so exact value equality was unavailable.

Apache recorded the reported 419 responses earlier. A fresh Laragon sign-in page returned a 302 to the friendly credential error before the fix and again at both review widths after it. Laravel resolved the database session driver and host-only default cookie settings. The original cause of the 419 was not established, so CSRF and session configuration were kept intact.
