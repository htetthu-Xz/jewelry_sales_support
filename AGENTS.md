# Jewelry Sales Supporting System

## Current authorization
- On 2026-12-15 (Myanmar time), XZ accepted the local foundation and separately authorized Inventory V1 for the single-shop academic simulation. Recovery Stages 0-7 are closed. Inventory's protected screens, additive schema and earlier UX corrections are local. Later approved desktop design, edit/status, soft-delete and action-notice follow-ups are implemented locally. The soft-delete migration was applied only to the verified local `jewelry_sales` database; real-item deletion was not browser tested. Owner visual acceptance and physical print remain open. An independent decoder verified the expanded synthetic QR payload. The permanent item code remains stable; the QR encodes code, name, purity and exact weight. Other business features remain on hold. See [inventory plan](docs/inventory-plan.md), [development status](docs/development-status.md) and [verification](docs/verification.md).
- Stage 2 was closed by XZ after clearing the affected Firefox site's old Secure cookies restored normal sign-in feedback. Do not reopen it as an application defect without new evidence. See [decisions](docs/decisions.md), [development status](docs/development-status.md) and [verification](docs/verification.md).

- The separately approved New Sale inventory-draft slice uses live, eligible Inventory and existing sale defaults. It is read-only against stock, does not persist a draft, and does not authorize pricing, checkout or sales records. See [development status](docs/development-status.md) and [verification](docs/verification.md).

## Before making changes
- Confirm the task's scope and acceptance criteria. Read `LOCAL-SETUP.md`, applicable instructions in subdirectories, and the relevant project documentation. Use the Notion project record for approved scope and decisions; treat the October preliminary specification as a draft. If sources conflict or a required decision is missing, flag it before implementing the affected behavior.
- The approved stack is Laravel 13, Vue 3, Vite, and Tailwind CSS. Use the existing Laravel application and Vue entry point; do not introduce a second app or framework without approval. MySQL is the local development database. Use the existing local MySQL jewelry_sales database for development and testing. Do not create a separate test database or use SQLite.
- Work locally in the assigned Jewelry workspace. Preserve existing and uncommitted changes. Do not initialize or publish a repository, push, deploy, or make unrelated environment changes without authorization.

## Product constraints
- Use the existing shared success toast after a server-confirmed change, not inline success text or a banner. Read the relevant design rules before altering any screen; keep errors in context. See [Design.md](Design.md).
- V1 is a single-shop system. Keep one inventory record per physical piece and a unique item code/QR identity per piece. Support English and Myanmar in the UI; keep repository documentation and task reports in professional English.
- XZ accepted the local admin sign-in, protected dashboard shell and sign-out foundation with documented verification gaps. Inventory identity, purity and gross weight are the current bounded slice; versioned buying and selling gold rates remain deferred. Sales require full settlement, with no debt or installment flow. Do not expand into excluded features such as online payment gateways, full accounting, or multi-branch operation.
- Do not invent or silently change pricing, rounding, weight precision, discount, override, buyback, exchange, or reversal rules. Keep monetary calculations exact, enforce authorization on the server, and preserve rate and calculation snapshots for historical transactions. Add sales and financial behavior only when its rules are approved.

## Validation and handoff
- For authorized database work, verify the effective local MySQL host, driver and database before migrations or database-backed tests. Use the shared `jewelry_sales` database for read-only checks or synthetic test data inside transactions that always roll back. Never use production or client data for tests, expose secrets, or print `.env` contents. Financial, sensitive, destructive and production-changing actions require XZ's explicit approval.
- Avoid `RefreshDatabase`, truncation, `migrate:fresh` and other resets on the shared database. Read the scaffold hook cautions in [LOCAL-SETUP.md](LOCAL-SETUP.md) before setup.
- During authorized implementation, run `php artisan test` for backend changes and `npm run build` for frontend changes. Verify user-facing behavior in the Codex in-app browser at http://jewelry_sales_supporting_system.test after confirming local resolution and the Laravel `public` document root. Report the actual results, gaps and blockers. PHPUnit array sessions cannot verify browser cookies or CSRF continuity.
- Update affected documentation after implementation and validation. Report the outcome, changed files, evidence, and unresolved decisions. Keep planning decisions separate from implementation; do not claim completion without meeting the acceptance criteria.


## Project documentation

- `docs/requirements.md`: recorded V1 scope and exclusions.
- `docs/decisions.md`: confirmed decisions and unresolved rules.
- `docs/development-status.md`: recovery evidence, verification gaps and deferred work.
- `Design.md`: approved visual direction and implementation review scope.
- `LOCAL-SETUP.md`: setup, database safety, and verification commands.
