# Jewelry Project Decisions

## Approved by XZ

| Date (Myanmar time) | Decision | Consequence |
| --- | --- | --- |
| 2026-12-15 | Use Laravel + Vue, superseding the October no-Vue proposal. | Preserve the current Laravel/Vue/Vite/Tailwind setup. No separate SPA or new architecture is implied. |
| 2026-12-15 | Use the existing local MySQL database, jewelry_sales. Do not use SQLite or a separate test database. | Application and PHPUnit share the local database. Use read-only or rollback-only checks; never reset or truncate it without explicit approval. |
| 2026-12-15 | Begin locally in the registered Codex workspace on Htetthu-Xeno. | No GitHub publication is required for this stage; preserve current workspace structure. |
| 2026-12-15 | XZ accepted the warm light and bronze [admin preview](../Design.md) and approved sign-in, an admin-only empty dashboard and sign-out ahead of inventory. | Preserve English and Myanmar support. Visual acceptance covers the preview. Application acceptance is pending. |
| 2026-12-15 | XZ approved the recovery plan and authorized execution of Stage 0 (local Git baseline and recovery check) and Stage 1 (documentation reconciliation) only. | Keep the repository local, with no remote or publication. Feature development remains suspended. |
| 2026-12-15 | XZ subsequently authorized bounded recovery Stages 2–6 in separate turns. Stage 2 was closed after the affected Firefox Secure cookies were cleared; Stage 5 included a separately authorized local admin and private owner sign-in. Stage 6 permits full-width dashboard styling, sign-in accessibility, formatting and verification follow-up. | Preserve the existing stack and local shared MySQL. Keep Stage 7, feature work, independent review and foundation acceptance pending. |
| 2026-12-15 | XZ accepted the Stage 5 browser-history limitation for the current empty shell. | Back can display the prior empty shell after logout; refresh and direct dashboard requests redirected to login. Revisit cache behavior before sensitive or live shop data is shown. |

## Further authorization required

Stage 7, further feature work, independent execution or review, and foundation acceptance require XZ approval. Before acceptance, a reviewer other than the implementer must independently assess the technical changes and critical authentication evidence. See [development status](development-status.md).

## Not yet approved

- Weight precision, fractional Yway handling, monetary rounding, rate effective-time rules, and how to correct a published rate without changing history.
- Role matrix and sensitive actions: rate changes, cost/profit visibility, discounts, overrides, stock adjustments, buyback, exchange, and reversals. The October permission matrix is a proposal, not permission to implement.
- Exact buyback deductions and exchange settlement cases, receipt fields, supported payment methods, QR payload and printer requirements.
- The October document also described the project as a thesis. No current academic requirement is assumed for the client delivery.

When XZ confirms a decision, record its date, source, and affected scope here; keep superseded entries for traceability.
