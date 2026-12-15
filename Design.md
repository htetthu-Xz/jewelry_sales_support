# Jewelry Sales Supporting System: Project Design

**Status:** Project-wide design reference. XZ accepted the first admin preview on 2026-12-15 (Myanmar time) as the implementation baseline; later modules and final branding are not approved.

## Approved direction and first preview

**Approved by XZ on 2026-12-15 (Myanmar time).**

- Use a light workspace with warm-white surfaces, charcoal text, and a restrained bronze accent, primarily for sign-in and active navigation. The dark-sidebar option remains a reference, not the selected direction.
- Start with two admin screens: sign-in (normal and error states) and an empty protected dashboard layout. Review both in English and Myanmar. Do not add placeholder charts, sales metrics, or working business modules to the preview.
- XZ reviewed and accepted the [static preview](docs/design-preview/index.html) on 2026-12-15. Final branding and later module layouts remain open. Record design refinements here when feature work resumes with XZ approval.

## How to use this document

Keep research, design alternatives, approved visual decisions, flows, screen states, and preview links here as the project progresses. Label each item as Proposed, Approved, or Deferred, with the date and approval reference where applicable. Keep business scope in [requirements](docs/requirements.md) and policy decisions in [the decision record](docs/decisions.md); link instead of redefining those rules here.

## Project-wide design map

| Area | Design information to capture | Status |
| --- | --- | --- |
| Shared design system | Brand, palette, typography, spacing, forms, tables, buttons, interaction states, English/Myanmar text, and responsive behavior | Direction approved; tokens pending |
| App navigation and overview | Admin shell, module grouping, account controls, and meaningful dashboard entry points | First preview in scope |
| Authentication | Sign-in, validation and error states, protected navigation, and sign-out | First preview in scope |
| Inventory, purchasing, and stock origin | Search, per-piece records, stock entry, item detail, QR labels, and printing | Pending design research |
| Gold rates and purity | Buying/selling rate entry, current versus historical rates, and purity and weight display | Pending design research |
| Sales, settlement, and receipts | Counter workflow, item review, full settlement, receipt layout, and exception states | Pending business decisions |
| Buyback and exchange | Assessment entry, valuation presentation, trade-in comparison, and confirmation | Pending business decisions |
| Customers, reports, and controls | Customer records, reporting views, staff permissions, settings, and audit views | Pending design research |

## First design pass: Admin sign-in and dashboard

### Screens in the first preview

- **Sign-in:** A centered form with product name, visible email and password labels, Show/Hide Password, one primary Sign In button, and clear loading and error states. Support keyboard navigation, autofill, and paste. No public registration. Keep account-recovery policy out of this design until confirmed.
- **Protected dashboard:** A compact header, a left sidebar on desktop, and a navigation drawer on narrow screens. Keep the body simple: page title and an honest empty state. No placeholder sales charts, invented KPIs, or links that appear usable before their features exist.
- **Account controls:** Keep sign-out in the header account menu. An unauthenticated visit to the dashboard should lead to sign-in. The design preview is not proof that authentication works.
- **Implementation order:** The admin screens and sign-out precede inventory, QR labels, gold-rate management and role-policy detail. Later features remain deferred.

## Visual directions

| Direction | What it looks like | Trade-off |
| --- | --- | --- |
| **A. Light workspace (selected)** | Warm-white surfaces, charcoal text, and a restrained bronze accent on the sign-in button and active navigation. | Clear for long counter shifts and reusable for forms and inventory tables; still feels specific to jewelry without looking like a storefront. |
| **B. Dark sidebar, light content** | Charcoal navigation with a warm-white work area and subdued gold accents. | Stronger separation between navigation and work, but adds a second contrast palette to maintain. |

Use a simple sans-serif with tested Myanmar rendering. Do not use gold text for small labels; communicate active and error states with labels or icons as well as color. Preview the long Myanmar strings on a narrow screen before approving the layout.

## References and what to borrow

- [IBM Carbon: UI shell left panel](https://www.carbondesignsystem.com/building-blocks/core/components/ui-shell-left-panel/specifications): use the persistent navigation pattern, not the IBM visual style.
- [IBM Carbon: Data table](https://github.com/carbon-design-system/carbon-website/blob/main/src/pages/components/data-table/usage.mdx): later inventory screens can use structured tables with actions near the records. Do not build those screens in the first slice.
- [W3C WCAG 2.2](https://www.w3.org/TR/WCAG22/): check text contrast, visible keyboard focus, and accessible sign-in behavior. These are preview checks, not a compliance claim.
- Jewelry retailer sites are references for domain data only, not for layout or workflow.

## Decisions for the first preview

1. XZ accepted Direction A in the preview.
2. Confirm the display name, logo, and any client colors. Use the project name as a neutral preview placeholder until confirmed.
3. Validate the device assumption: design for a shop-counter desktop first, but make sign-in and navigation usable on a narrow screen. Confirm whether a tablet or phone is a regular operational device.
4. Preview review completed: XZ accepted sign-in (normal and error states) and the empty dashboard baseline. New module designs remain open.

## Admin implementation

The [review preview](docs/design-preview/VERIFICATION.md) simulates sign-in. The Laravel application uses session authentication. Its design retains the language switch across redirects, localized errors, a header account menu with sign-out, the empty dashboard and mobile navigation drawer.

Stage 5 observed the authenticated empty dashboard and sign-out in the Codex in-app browser in English and Myanmar at desktop and phone widths on the earlier layout. Stage 6 widened the dashboard while preserving the palette, brand, mobile drawer and centered sign-in. Stage 7 rechecked sign-in on the current baseline; the authenticated full-width dashboard and its controls were not live-verified. XZ accepted the current local foundation with that gap on 2026-12-15. XZ later authorized a dashboard-only edge-to-edge shell follow-up: the brand and navigation occupy a full-height desktop sidebar, while the language and account controls occupy the content header; mobile retains a drawer. Sign-in and the accepted static preview remain unchanged. XZ privately signed in, and the current shell was observed at desktop and phone widths in both languages; the empty content did not permit a real content-scroll test. No business-feature work is authorized. See [verification](docs/verification.md).

XZ then approved a narrow-screen refinement of that shell. The desktop sidebar is 256 CSS px; its full brand title sits beside a replaceable bronze diamond SVG placeholder. The same branding appears in the mobile drawer. The mobile header keeps one row with an icon-only Menu button and the English/Myanmar and account controls; the full title is reserved for the drawer. The sign-in and archived preview are unchanged. The live widths and controls are recorded in [verification](docs/verification.md).

