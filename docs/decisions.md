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


## 2026-12-18: Daily selling rates

XZ approved the revised Dashboard notice, simplified daily Shop Rates screen, and staff-facing New Sale mockup in ChatGPT. The effective date follows Asia/Yangon. Prior dates are retained, never used automatically, and may be copied into blank inputs only; the copy is not active until saved. An admin may change today's table; past dates are not editable through this screen. Existing transactions are not changed by rate edits.

Only administrators configure rates. An explicitly mapped, fresh SetLive selling quote is used automatically for a purity without a saved shop rate. The mapping persists separately from daily rates and does not imply a purity conversion. Staff must not choose or override gold rates. Wastage and workmanship remain editable per draft without altering inventory defaults. If any piece has no eligible rate, staff can continue editing the draft but cannot review or check out. The staff role itself, pricing calculations, persisted sales, rate snapshots, and checkout remain separate scope.


## 2026-12-18: Review Sale arithmetic

XZ explicitly approved this calculation for the unsaved Sell review. Per piece, value the gross gold weight and the separate wastage weight at the resolved selling rate. Round each of those two values independently to the nearest whole MMK, with half a kyat rounded up, and then add whole-MMK workmanship. Add all piece totals and subtract the optional non-negative whole-MMK receipt discount once; the discount cannot exceed the subtotal. Explicit zero is allowed for charges, but an unset wastage allowance or workmanship must be filled in the draft before Review. Review leaves checkout, persisted vouchers and stock transitions out of scope.


## 2026-12-18: Cash-only checkout

XZ approved Cash only for V1, full settlement, Exact amount, change calculation, and the Cash Checkout mockup. Keep payment-method validation and settlement separate from price calculation and stock posting so other methods can be added without rewriting checkout. Confirm sale creates one immutable sale with sufficient cash and snapshots current prices; only a committed sale moves its inventory pieces to Sold. Show the receipt after confirmation. Printing, other payment methods, reversals, and a full sales history are separate scope.

## 2026-12-19: Manage Purities

XZ approved a dedicated Manage Purities page under Shop Rates and a separate small Add a custom purity dialog. The only built-in purities are 15 Pae and 16 Pae, whose names cannot be edited. Both can be activated or deactivated. Shop-added purities use manual rates only. XZ authorized removal of the two unused legacy seed rows, 14 Pae and 14 Pae 2 Pya, without changing linked records. All future visual changes require an approved mockup before implementation.


## 2026-12-19: Sales History and optional customer details

XZ approved a standalone Sales History menu below Sales and server-side pagination of ten receipts per page. Show today's Yangon sales by default; allow date and historical search by saved item name, customer name, phone, or receipt code. View receipt opens the existing immutable voucher. Customer name and phone are individually optional on Review Sale. Do not create a customer account or add online ordering in this slice. Keep customer phone out of the voucher and show only a masked number in the history list. No app-wide scaling changes were authorized.


## Sales History receipt preview and Back controls
On 2026-12-19, XZ approved the print-first Sales History receipt mockup and requested button-style Back controls throughout the app. History preview and checkout completion use the same immutable voucher snapshot but different entry points. The preview remains read-only and must not include buyer contact fields or replay the checkout animation.


## Completed sales on the Dashboard
On 2026-12-19, XZ approved attaching the existing Dashboard layout to completed sales. Use the immutable sale total after receipt discount, not gross cash tendered or current gold rates. Count pieces via the saved sale lines. Do not include drafts, buybacks or exchanges. No data is written by the Dashboard.

## 2026-12-20: Stone-set Inventory and item photos
XZ selected component pricing: daily shop rate on net gold and shop-entered gemstone group values fixed in Inventory. Unknown values are not zero. The same item can contain one or multiple stone types; Nawarat is not a stone type. The approved form also supports optional multiple photos and a single cover. Saving Inventory is not publication. Customer-facing catalog, configurable categories and stone types, and order intake need their own approved designs.
