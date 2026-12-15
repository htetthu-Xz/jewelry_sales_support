# Jewelry Development Status

**Current priority, 2026-12-15 (Myanmar time).** Preserve the local recovery point and reconcile the project guidance. XZ authorized only Stages 0 and 1. Feature development is suspended. Admin authentication is implemented with acceptance pending.

## Local recovery baseline

- Stage 0 tagged commit `21257eb1ede0596b65ba77f2fa2f24fa4139a069` as `recovery/stage-0-2026-12-15`. The local baseline includes the reviewed source, lockfiles, documentation, design preview and ignore rules. Local credentials, database contents, runtime data, dependencies and generated assets are excluded.
- A Git archive extracted into a new temporary directory matched all 70 tagged paths and file contents. The SHA-256 of the sorted file manifest was `748793f1acdc69fafef63766718d347c7125604005d04c8fc830bdca0a1895c0`. Each UTF-8 line contains the lowercase SHA-256 of the Git blob contents, two spaces, the repository path using forward slashes and an LF terminator.
- Stage 1 covers documentation only. HTTP 419 diagnostics, application refactoring, operator provisioning, further application checks and independent review await XZ authorization. A separate reviewer must assess the technical work before acceptance. See [decisions](decisions.md).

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

Apache recorded the reported HTTP 419 responses. A fresh Laragon sign-in page returned a 302 to the friendly credential error before the email fix and again at both review widths after it. Laravel resolved the database session driver and host-only default cookie settings. The cause of the 419 remains unresolved. The email fix established no causal link to the 419.

## Later: inventory identity and gold-rate history

Not started. Confirm task scope before implementation. Check applicable rules in [AGENTS.md](../AGENTS.md), [requirements.md](requirements.md), and [decisions.md](decisions.md).

1. Record one representative piece with a unique item code, configurable purity, and Myanmar weight. Draft the QR identity; do not assume printer behavior or a label format.
2. Store distinct buying and selling rates and retain their history. Confirm any precision or rate-timing rule needed by the schema before choosing it.
3. Verify validation, code uniqueness, and rate history with synthetic data and non-destructive tests. Update the affected docs with test evidence and any limitation.

Defer sale execution, discounts, price overrides, valuation, buyback, exchange, and financial reporting until their rules are confirmed.
