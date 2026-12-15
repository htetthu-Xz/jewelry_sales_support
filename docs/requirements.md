# Jewelry Sales Supporting System: V1 Requirements

**Status:** Working baseline from project planning, not a signed-off business specification. XZ owns scope decisions. The October preliminary specification remains reference material; later decisions in [decisions.md](decisions.md) override conflicting draft notes.

## Scope recorded in planning

- One shop. Each physical piece has its own inventory record, unique item code, and QR label. Track purchased stock and simple in-house production entries without a full workshop system.
- Support English and Myanmar in the app. Use Myanmar weight units (Kyat, Pae, Yway); the planning model normalizes weights to Yway. Keep purity configurable and separate from weight. Keep buying and selling rates distinct and preserve historical rate versions.
- Support full-settlement sales, old-gold buyback, and exchange. No debt or installments. Recording an externally received payment does not imply payment gateway integration.
- Preserve the rate, weight, and other calculation inputs used on each financial transaction so subsequent edits cannot change historical totals or receipts. Keep gold weight, wastage, labour, and non-gold components distinct. Use exact arithmetic once precision and rounding are approved.

## Outside V1

No payroll, mobile app, payment gateway, AI, e-commerce, multi-branch synchronization, advanced CRM, full accounting or manufacturing, complex tax, or forecasting.

## Open rules

See [decisions.md](decisions.md). Pricing, rounding, permission boundaries, discounts, overrides, buyback and exchange rules, receipts, and reversals must not be inferred from draft examples.
