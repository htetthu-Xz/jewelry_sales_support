# Jewelry Project Decisions

## Approved by XZ

| Date (Myanmar time) | Decision | Consequence |
| --- | --- | --- |
| 2026-12-15 | Use Laravel + Vue, superseding the October no-Vue proposal. | Preserve the current Laravel/Vue/Vite/Tailwind setup. No separate SPA or new architecture is implied. |
| 2026-12-15 | Use the existing local MySQL database, jewelry_sales. Do not use SQLite or a separate test database. | Application and PHPUnit share the local database. Use read-only or rollback-only checks; never reset or truncate it without explicit approval. |
| 2026-12-15 | Begin locally in the registered Codex workspace on Htetthu-Xeno. | No GitHub publication is required for this stage; preserve current workspace structure. |

## Not yet approved

- Weight precision, fractional Yway handling, monetary rounding, rate effective-time rules, and how to correct a published rate without changing history.
- Role matrix and sensitive actions: rate changes, cost/profit visibility, discounts, overrides, stock adjustments, buyback, exchange, and reversals. The October permission matrix is a proposal, not permission to implement.
- Exact buyback deductions and exchange settlement cases, receipt fields, supported payment methods, QR payload and printer requirements.
- The October document also described the project as a thesis. No current academic requirement is assumed for the client delivery.

When XZ confirms a decision, record its date, source, and affected scope here; keep superseded entries for traceability.
