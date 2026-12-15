# Jewelry Development Status

**Current status, 2026-12-15 (Myanmar time): Recovery closed; dashboard-only refinements verified locally.** XZ accepted the local foundation at `5b04533` after the independent Stage 7 recheck, with the remaining authenticated-browser checks explicitly unverified at that time. Later instructions authorized an edge-to-edge dashboard shell and a narrow-screen header refinement only. The installed build, locale parity and authenticated browser checks at 320, 324, 390 and 1440 CSS px passed in both languages. Actual content scrolling remains untested because the dashboard is empty. No inventory or other shop features have started. Resume feature work only on a separate instruction from XZ. See [verification](verification.md) for evidence and limitations.

## Local recovery baseline

- Stage 0 tagged commit `21257eb1ede0596b65ba77f2fa2f24fa4139a069` as `recovery/stage-0-2026-12-15`. The local baseline includes the reviewed source, lockfiles, documentation, design preview and ignore rules. Local credentials, database contents, runtime data, dependencies and generated assets are excluded.
- A Git archive extracted into a new temporary directory matched all 70 tagged paths and file contents. The SHA-256 of the sorted file manifest was `748793f1acdc69fafef63766718d347c7125604005d04c8fc830bdca0a1895c0`. Each UTF-8 line contains the lowercase SHA-256 of the Git blob contents, two spaces, the repository path using forward slashes and an LF terminator.
- Stage 1 reconciled documentation. The [decision record](decisions.md) captures the staged approvals, subsequent independent review and XZ's acceptance.

## Historical setup evidence

- Local workspace: D:/laragon/www/jewelry_sales_supporting_system on Htetthu-Xeno; registered in Codex as Jewelry Sales Supporting. No engineering chat or remote publication is required to use this workspace.
- Laravel 13.46.0 and Vue 3.5.47 are in place. Composer install, the Vite build, and PHP route lint passed. The baseline localhost check returned HTTP 200 for the home page, health endpoint, Vue bundle, and CSS.
- After switching to MySQL, the app connection to jewelry_sales and three initial Laravel migrations were verified. Two baseline tests passed at the MySQL setup stage. PHPUnit was then pointed to the same database by XZ's decision; the configuration was verified without writing database data. No business-feature tests or printer checks have run.
- See [LOCAL-SETUP.md](../LOCAL-SETUP.md) for setup commands. The dev server used for verification is not left running.

## Implemented: admin authentication

XZ accepted the bilingual [sign-in and empty dashboard design preview](../Design.md) on 2026-12-15. The application implements sign-in, an admin-only dashboard shell and POST sign-out. Public registration, role management and reports remain outside this work.

- The additive admin flag migration ran after Laravel confirmed the local MySQL target on Htetthu-Xeno. Application and PHPUnit share `jewelry_sales`. Database checks must be read-only or use synthetic transactions that always roll back.
- The first authentication run passed 3 tests and 39 assertions with synthetic accounts rolled back. The Vite build passed. The Codex in-app browser at http://jewelry_sales_supporting_system.test redirected guests to sign-in, rejected synthetic credentials and displayed the error in Myanmar.
- Successful browser sign-in, dashboard rendering and browser sign-out await separately approved operator provisioning and verification. The static preview checks cover layout and simulated interactions only.

### Sign-in regression follow-up

The subsequent Vite build passed and PHPUnit passed 3 tests with 41 assertions, including checks for retaining email and excluding passwords from old input. One test is a scaffold assertion. Array sessions and cache limit the evidence for real browser cookies, CSRF continuity and throttling.

Vue was restoring the server-provided email on each visibility toggle because the input used a one-way value binding. The sign-in form now initializes a reactive email value from the previous submission and updates it as the user types. Before the fix the browser showed the email become empty while the password remained populated. After the fix both fields stayed populated across Show and Hide at 1440 × 900 and 390 × 844. The browser tool redacted field contents, so exact value equality was unavailable.

Apache recorded the reported HTTP 419 responses. A fresh Laragon sign-in page returned a 302 to the friendly credential error before the email fix and again at both review widths after it. Laravel resolved the database session driver and host-only default cookie settings. Those checks established no causal link between the email fix and the historical 419 responses.

### Stage 2 closure and Stage 3 verification

- XZ closed Stage 2 after clearing the affected Firefox site's existing Secure session and XSRF cookies restored the normal invalid-credential response. No application or configuration change was needed.
- Stage 3 moved credential validation to a form request and dashboard rendering to a separate controller. One gate controls both admin sign-in eligibility and dashboard access. The dashboard route lists authentication before the gate. Sign-out remains available to an authenticated user after revocation.
- Before the suite, a read-only check confirmed PHPUnit's effective MySQL connection at 127.0.0.1:3306, the selected schema `jewelry_sales` on Htetthu-Xeno, and the InnoDB engine for the `users` table. Sessions and cache used array stores. Each synthetic account was inserted inside a transaction with rollback in `finally`. The successful tests verified that each fixture was absent after rollback.
- `php artisan test` passed 6 tests and 87 assertions, including 5 authentication feature tests and 1 existing scaffold test. The feature tests covered guest redirects, invalid input, non-admin rejection and dashboard denial, throttling, admin sign-in with session rotation, admin dashboard access, revocation across requests, and sign-out with session invalidation and CSRF token regeneration. PHP syntax and route checks passed.
- The local Laragon hostname resolved to loopback and the vhost pointed to Laravel's public directory. The Codex in-app browser transport closed before the smoke checks, so the Stage 3 guest redirect and invalid sign-in were verified through feature tests only. Those tests do not exercise real browser cookie or request-forgery behavior. At Stage 3, full authenticated browser verification and independent review were still pending.

### Stage 4 extraction

XZ authorized Stage 4 frontend recovery. The Vue root coordinates screen and locale, with separate sign-in and dashboard pages, an admin layout, and password, language and account components. The native form paths and CSRF contract are preserved. The incremental Vite build passed. Live verification follows after localization and styling. Stage 5 and independent review were still paused at that point.

### Stage 4 localization

English and Myanmar now use 26 matching keys, including the navigation accessible label. A source check confirmed all keys are used and all referenced keys exist in both dictionaries. The incremental Vite build passed. Only the language preference is persisted. Storage denial falls back to in-memory switching.

### Stage 4 styling and live evidence

CSS now has readable token, base, sign-in, admin-layout and responsive files. Removed preview selectors were confirmed absent from application templates. All retained declaration values matched the baseline. The final Vite build passed. Backend, Blade, entry point, dependency manifests and the accepted reference artifact matched Stage 3.

The Codex in-app browser displayed the actual Laragon sign-in in English and Myanmar at 1440 × 900 and 390 × 844. Screenshots retained the warm light, charcoal and bronze treatment. Phone width had no horizontal overflow. A native invalid submission returned the friendly error, which switched languages. Keyboard Tab produced visible focus, and the visibility button references its controlled input.

The phone screenshot visibly matched the exact synthetic email and visible password after Show and a language change. Both fields remained populated after Hide and further language changes. Programmatic equality checks returned redacted results, so exact hidden-password equality across every transition remains unverified. No synthetic input was added to source or storage. PasswordField retains one input element and switches only its type. No authenticated dashboard was available for this review, so the extracted live dashboard and account menu remain unverified. The static reference supplies design evidence only.

### Stage 5 and Stage 6 follow-up

Stage 5 passed the unprivileged PHP suite (7 tests, 98 assertions), Vite build and locale parity checks. XZ then signed in privately with the separately approved local admin. The Codex in-app browser showed the empty dashboard in both languages at desktop and phone widths, the mobile drawer and account menu, and POST sign-out. A signed-in refresh returned dashboard 200. After logout, Back displayed a cached empty shell, while refresh and direct dashboard requests returned 302 to login. The login POST and browser session rotation were not observed by the agent. See [verification](verification.md).

Stage 6 removes the dashboard's centered 1180px/740px cap and lets the admin shell occupy the available viewport width, retaining the sign-in composition and approved palette. It increases sign-in placeholder contrast, links generic credential errors to both fields with invalid states, and focuses the alert summary after a failed server submission. Four prior Pint flags were resolved by formatting only. Before tests, the effective test environment was verified as local loopback MySQL `jewelry_sales` with an InnoDB users table and array session/cache. The existing synthetic fixtures use `finally` rollback and post-rollback absence checks. The ordinary suite passed 7 tests and 98 assertions; Pint check, Vite build and 26-key English/Myanmar parity passed. The Stage 6 Codex in-app browser navigation timed out and its bridge then exited, so the new live layout and error-focus behavior were not verified. No alternate browser was used. No Stage 7 or acceptance is implied.

## Later: inventory identity and gold-rate history

Not started. Confirm task scope before implementation. Check applicable rules in [AGENTS.md](../AGENTS.md), [requirements.md](requirements.md), and [decisions.md](decisions.md).

1. Record one representative piece with a unique item code, configurable purity, and Myanmar weight. Draft the QR identity; do not assume printer behavior or a label format.
2. Store distinct buying and selling rates and retain their history. Confirm any precision or rate-timing rule needed by the schema before choosing it.
3. Verify validation, code uniqueness, and rate history with synthetic data and non-destructive tests. Update the affected docs with test evidence and any limitation.

Defer sale execution, discounts, price overrides, valuation, buyback, exchange, and financial reporting until their rules are confirmed.

## Dashboard baseline closure and next planning step

On 2026-12-15 (Myanmar time), XZ approved closing the dashboard work locally. The final compact shell includes the 256 px desktop sidebar, decorative temporary diamond mark, accessible mobile menu icon and a single-row mobile header. Live English/Myanmar checks passed at 320, 324, 390 and 1440 CSS px; they did not demonstrate scrolling with real overflowing content. The approved recovery closure and dashboard work are kept local, with no publication. See [verification](verification.md).

The [initial inventory plan](inventory-plan.md) is a proposal only. Inventory and other business-feature implementation remain on hold pending separate approval.
