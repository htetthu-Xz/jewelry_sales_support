# Initial Inventory Plan

Status: Proposed for XZ's review. No feature implementation or migration has been authorized.

## First slice: identify and register individual pieces

- Use the existing protected admin shell and English/Myanmar UI. One record represents one physical piece in the single shop.
- Start with an Inventory list, a register-piece form and an item detail view. Search by item code or item name. Define required fields before the schema: item name or type, unique item code, configurable purity, and weight entered in Kyat/Pae/Yway. Confirm whether stock origin and gross versus net gold weight are required at intake; do not infer net weight from gross weight.
- Recommend a short, system-generated, immutable item code, enforced as unique in the database. The QR label should identify that item only, without customer data, prices or weight. Define the physical label and printer checks separately; a digital QR preview or decode test is not printer verification.
- Normalize weight to Yway using exact arithmetic after XZ confirms decimal-Yway precision, minimum increment and whether the recorded value is gross weight, net gold weight or both. Keep purity separate from weight and price.

## Sequence and acceptance

1. Confirm the item-code format, initial purity options, weight/precision rules and minimum intake fields with XZ. Sketch the bilingual list, form and detail. Confirm QR output scope before implementation.
2. After approval, implement the minimum schema and protected screens using the existing Laravel/Vue structure. Review any additive migration before applying it to local shared MySQL. Never reset the shared schema.
3. Verify with synthetic data only: register a representative piece, reject duplicate code and invalid purity/weight, round-trip the displayed weight without changing its value, find the item by its code, and confirm the QR resolves to the same item. Check the English/Myanmar UI on desktop and phone, including a genuinely scrollable inventory view and whether the admin header/sidebar stay in place. Before displaying live shop data, revisit the accepted cached-dashboard history limitation.
4. Separately plan buying and selling gold-rate history after inventory identity is stable. Keep checkout, payment, discounts, buyback, exchange, valuation formulas, reports and physical printer integration outside this first slice unless separately approved.
