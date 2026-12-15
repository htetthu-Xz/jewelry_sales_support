# Jewelry Sales Supporting System

## Before making changes
- Confirm the task's scope and acceptance criteria. Read `LOCAL-SETUP.md`, applicable instructions in subdirectories, and the relevant project documentation. Use the Notion project record for approved scope and decisions; treat the October preliminary specification as a draft. If sources conflict or a required decision is missing, flag it before implementing the affected behavior.
- The approved stack is Laravel 13, Vue 3, Vite, and Tailwind CSS. Use the existing Laravel application and Vue entry point; do not introduce a second app or framework without approval. MySQL is the local development database. Use the existing local MySQL jewelry_sales database for development and testing. Do not create a separate test database or use SQLite.
- Work locally in the assigned Jewelry workspace. Preserve existing and uncommitted changes. Do not initialize or publish a repository, push, deploy, or make unrelated environment changes without authorization.

## Product constraints
- V1 is a single-shop system. Keep one inventory record per physical piece and a unique item code/QR identity per piece. Support English and Myanmar in the UI; keep repository documentation and task reports in professional English.
- The first planned slice is inventory identity, purity and weight, and versioned buying and selling gold rates. Sales require full settlement, with no debt or installment flow. Do not expand into excluded features such as online payment gateways, full accounting, or multi-branch operation.
- Do not invent or silently change pricing, rounding, weight precision, discount, override, buyback, exchange, or reversal rules. Keep monetary calculations exact, enforce authorization on the server, and preserve rate and calculation snapshots for historical transactions. Add sales and financial behavior only when its rules are approved.

## Validation and handoff
- Use synthetic data and an isolated local database; verify the target before any migration. Never use production or client data for tests, expose secrets, or print `.env` contents. Financial, sensitive, destructive, and production-changing actions require XZ's explicit approval.
- Run the relevant checks: `php artisan test` for backend changes and `npm run build` for frontend changes. For user-facing changes, verify the actual local route and behavior. Report what passed, what was not tested, and any remaining blocker. The test suite shares the development database. Prefer read-only tests or rollback-only transactions with synthetic data. Do not use RefreshDatabase, database truncation, migrate:fresh, or other destructive resets on the shared database without explicit XZ approval. A passing scaffold test does not verify database-backed business behavior.
- Update affected documentation after implementation and validation. Report the outcome, changed files, evidence, and unresolved decisions. Keep planning decisions separate from implementation; do not claim completion without meeting the acceptance criteria.


## Project documentation

- `docs/requirements.md`: recorded V1 scope and exclusions.
- `docs/decisions.md`: confirmed decisions and unresolved rules.
- `docs/development-status.md`: verified baseline and proposed first work.
- `LOCAL-SETUP.md`: setup, database safety, and verification commands.
