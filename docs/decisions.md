# Jewelry Project Decisions

## Approved by XZ

| Date (Myanmar time) | Decision | Consequence |
| --- | --- | --- |
| 2026-12-15 | Use Laravel + Vue, superseding the October no-Vue proposal. | Preserve the current Laravel/Vue/Vite/Tailwind setup. No separate SPA or new architecture is implied. |
| 2026-12-15 | Use the existing local MySQL database, jewelry_sales. Do not use SQLite or a separate test database. | Application and PHPUnit share the local database. Use read-only or rollback-only checks; never reset or truncate it without explicit approval. |
| 2026-12-15 | Begin locally in the registered Codex workspace on Htetthu-Xeno. | No GitHub publication is required for this stage; preserve current workspace structure. |
| 2026-12-15 | XZ accepted the warm light and bronze [admin preview](../Design.md) and approved sign-in, an admin-only empty dashboard and sign-out ahead of inventory. | Preserve English and Myanmar support. This decision covered the preview only; local foundation acceptance is recorded separately below. |
| 2026-12-15 | XZ approved the recovery plan and authorized execution of Stage 0 (local Git baseline and recovery check) and Stage 1 (documentation reconciliation) only. | Keep the repository local, with no remote or publication. Feature development remains suspended. |
| 2026-12-15 | XZ subsequently authorized bounded recovery Stages 2–6 in separate turns. Stage 2 was closed after the affected Firefox Secure cookies were cleared; Stage 5 included a separately authorized local admin and private owner sign-in. Stage 6 permits full-width dashboard styling, sign-in accessibility, formatting and verification follow-up. | Preserve the existing stack and local shared MySQL. At that point Stage 7, feature work, independent recheck and foundation acceptance were still pending. |
| 2026-12-15 | XZ accepted the Stage 5 browser-history limitation for the current empty shell. | Back can display the prior empty shell after logout; refresh and direct dashboard requests redirected to login. Revisit cache behavior before sensitive or live shop data is shown. |
| 2026-12-15 | XZ authorized Inventory V1 for a local single-shop academic simulation: finished stone-free individual pieces, four demo grades, exact gross weight in hundredths of a yway, and code-only QR identity. | Implement protected inventory identity and bilingual screens on shared local MySQL. QR labeling remains incomplete while the approved machine cannot reach the package registry; no rate or sales behavior is implied. |
| 2026-12-16 | XZ authorized Detail-only Inventory soft delete and localized action feedback. | Retain the row and unique code, hide deleted pieces from active views and routes, use an admin-protected CSRF DELETE form with an in-app confirmation dialog, and show one-request success notices. No force-delete or restore UI. |

## Further authorization required

Stage 7 was independently rechecked and XZ accepted the current local foundation with the evidence gaps listed in [verification](verification.md). XZ later authorized the Inventory V1 slice and its bounded follow-ups recorded in [inventory plan](inventory-plan.md). Further feature work requires separate XZ approval. See [development status](development-status.md).

## Not yet approved

- Monetary rounding, rate effective-time rules, and how to correct a published rate without changing history. Inventory gross-weight precision is settled for the approved slice; future net-weight rules remain open.
- Role matrix and sensitive actions: rate changes, cost/profit visibility, discounts, overrides, stock adjustments, buyback, exchange, and reversals. The October permission matrix is a proposal, not permission to implement.
- Exact buyback deductions and exchange settlement cases, receipt fields, supported payment methods, and physical printer requirements. The initial code-only QR payload was later expanded by separate approval to code, name, purity and exact weight.
- The October document also described the project as a thesis. No current academic requirement is assumed for the client delivery.

When XZ confirms a decision, record its date, source, and affected scope here; keep superseded entries for traceability.

## Foundation acceptance closure

On 2026-12-15 at 21:01 Myanmar time, XZ accepted the current local foundation at `5b04533` after the Stage 7 independent technical recommendation of Partial Pass. The owner accepted closure with the unverified browser checks recorded, not a claim that they passed. Recovery is closed; feature development is not authorized. See [verification](verification.md).
