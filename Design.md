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
- [IBM Carbon: Data table](https://github.com/carbon-design-system/carbon-website/blob/main/src/pages/components/data-table/usage.mdx): inventory screens use structured records with actions near them; retain the approved app-shell visual language.
- [W3C WCAG 2.2](https://www.w3.org/TR/WCAG22/): check text contrast, visible keyboard focus, and accessible sign-in behavior. These are preview checks, not a compliance claim.
- Jewelry retailer sites are references for domain data only, not for layout or workflow.

## Decisions for the first preview

1. XZ accepted Direction A in the preview.
2. Confirm the display name, logo, and any client colors. Use the project name as a neutral preview placeholder until confirmed.
3. Validate the device assumption: design for a shop-counter desktop first, but make sign-in and navigation usable on a narrow screen. Confirm whether a tablet or phone is a regular operational device.
4. Preview review completed: XZ accepted sign-in (normal and error states) and the empty dashboard baseline. New module designs remain open.

## Admin implementation

The [review preview](docs/design-preview/VERIFICATION.md) simulates sign-in. The Laravel application uses session authentication. Its design retains the language switch across redirects, localized errors, a header account menu with sign-out, the empty dashboard and mobile navigation drawer.

Stage 5 observed the authenticated empty dashboard and sign-out in the Codex in-app browser in English and Myanmar at desktop and phone widths on the earlier layout. Stage 6 widened the dashboard while preserving the palette, brand, mobile drawer and centered sign-in. Stage 7 rechecked sign-in on the current baseline; the authenticated full-width dashboard and its controls were not live-verified. XZ accepted the current local foundation with that gap on 2026-12-15. XZ later authorized a dashboard-only edge-to-edge shell follow-up: the brand and navigation occupy a full-height desktop sidebar, while the language and account controls occupy the content header; mobile retains a drawer. Sign-in and the accepted static preview remain unchanged. XZ privately signed in, and the current shell was observed at desktop and phone widths in both languages; the empty content did not permit a real content-scroll test. Business-feature work remained on hold at that checkpoint. See [verification](docs/verification.md).

XZ then approved a narrow-screen refinement of that shell. The desktop sidebar is 256 CSS px; its full brand title sits beside a replaceable bronze diamond SVG placeholder. The same branding appears in the mobile drawer. The mobile header keeps one row with an icon-only Menu button and the English/Myanmar and account controls; the full title is reserved for the drawer. The sign-in and archived preview are unchanged. The live widths and controls are recorded in [verification](docs/verification.md).

## Inventory V1 screens

The approved local inventory slice adds protected List, Register and Detail screens inside the existing app shell. They reuse the warm white, charcoal and bronze palette, bilingual controls, 256 px desktop sidebar, and mobile drawer. The list has code/name search and category/purity filters; the register form keeps the native POST and CSRF contract. Owner-approved corrections give Register visible weight rules and linked bilingual errors, distinguish first-use empty inventory from no filter matches, show mobile item cards without horizontal scrolling, and prioritize identity and print action on Detail. A code-only printable SVG QR label uses a pinned local dependency; its synthetic payload passed an independent offline decode. Physical printing, a successful live browser registration and owner UI acceptance remain open. See [verification](docs/verification.md) and [inventory plan](docs/inventory-plan.md).

## Approved desktop Inventory follow-up (2026-12-16, Yangon)

The four PNGs in the owner's local approved mockup folder define the new desktop reference: espresso Inventory sidebar, ivory work surface, strong serif headings, horizontal list rhythm, grouped Create/Edit forms, and a Detail label drawer. This is scoped to Inventory; the dashboard and sign-in retain their design. The local patch adds Edit and availability controls and changes the label payload to code, name, purity and exact weight. The sidebar and List were observed at 1440 CSS px in the Codex browser. Create, Edit, Detail and label drawer have not been visually compared to the PNGs on the final build because the browser transport closed and the final Vite build hit host memory limits. Treat visual fidelity and owner acceptance as pending. See [verification](docs/verification.md).

XZ later reopened the signed-in Codex tab. A final build and visual comparison covered the refreshed List, Create, Edit, Detail and label drawer at 1440 × 900. The Inventory-only shell, 256 px espresso sidebar, selected icon row, ivory workspace, count and availability chips, category silhouettes, Create note, Edit identity band and inline/drawer QR label follow the approved desktop references. Category and purity filters remain secondary to the standalone search. The actual product name stays in the sidebar; the reference's sample Stockroom wordmark is not treated as approved final branding. The existing item was used read-only for Edit and Detail renders. Owner acceptance and physical label printing remain pending; see [verification](docs/verification.md).

## Shared admin chrome and Detail placement follow-up

XZ approved sharing the espresso sidebar, ivory header/work surface, navigation icons and active-row style between Dashboard and Inventory. Dashboard content remains the existing empty workspace; sign-in is unchanged. On Inventory Detail, Edit, Change Availability and Label Preview now share the top action group. Piece Information and Record History occupy adjacent desktop columns and stack at narrow widths. The inline label remains visible, while Print appears only in the preview drawer and prints only the label. See [verification](docs/verification.md) for signed-in browser evidence and print limits.

XZ subsequently requested removal of the redundant visible inline label on Detail; the local patch removes it. The top Label Preview action opens the single label instance in the drawer, which contains the only Print action. Print styling is scoped to an open Detail drawer; ordinary page printing when it is closed and the protected standalone label route remain separate. Create now places the error summary and form together beside the On save note, stacking them at narrow widths. The browser verified the visible layout and focus behavior, while rendered print output remains unverified. See [verification](docs/verification.md).

## Inventory soft-delete and action feedback

The approved Detail-only Delete control is a secondary destructive action. Its bilingual app dialog identifies the piece and retained record, initially focuses Cancel, contains keyboard focus, and supports Cancel, Escape and backdrop dismissal with focus return. Confirmed Create, Edit, availability and Delete actions show a localized one-request status notice on the destination screen. The existing Detail layout, QR drawer, sign-in and dashboard remain unchanged. The signed-in browser verified the dialog and cancellation; successful mutations and notices were verified with rollback-only synthetic tests. See [verification](docs/verification.md).

## Approved Dashboard overview follow-up

The owner approved the Dashboard interior in the local `Jewelry-Dashboard-Full-Design-Mockup.png`: Shop Overview and Myanmar Gold Rates in the top row, Sales Trend and Quick Estimate below, then Recent Transactions. The existing shared espresso/ivory chrome, sign-in and Inventory screens remain as approved. The top row mixes real active Inventory counts with clearly marked illustrative sales and rate figures. The lower panels use a single removable frontend demo dataset; no sales, rate or transaction rows are created. The sample rate source and time are explicitly illustrative. Quick Estimate has Sell, Buyback and Exchange tabs for sample arithmetic only, without a quote, checkout or saved activity. See [verification](docs/verification.md) for the live visual comparison and limits.

The subsequent approved SetLive integration replaces the illustrative gold rows with server-fetched reference quotes for explicitly supported feed grades. A quote shows its source, Yangon timestamp and current/stale status; unavailable data show no sample fallback. Quick Estimate uses only current reference quotes and disables its arithmetic when rates are stale or unavailable. Sales totals, trend and recent transactions stay labelled demos. The visual composition and Inventory data remain unchanged. This integration does not establish shop pricing policy or a transaction workflow.

Dashboard polish keeps two independent desktop stacks: Shop Overview above Sales Trend on the left, Gold Rates above Quick Estimate on the right, with Recent Transactions below both. Each card follows its own content height. The narrow order remains Overview, Rates, Trend, Estimate. The normal Reference badge was removed from the Gold Rates header because its source line already states reference-only; stale and unavailable badges remain. Refresh stays right-aligned with a stable label and icon while checking.

## Inventory form and New Sale design previews

XZ approved the local `Jewelry-Inventory-Form-Mockup.png` and `Jewelry-New-Sale-Mockup.png` as desktop content references. Create and Edit share left Piece details and right Weight and sale defaults cards with a compact Edit identity band and Save/Cancel footer. Existing Inventory fields retain their native server forms and validation. Wastage and workmanship values are disabled, visibly marked design previews, and have no form names or saved representation. The protected `/sales/new` screen is a fixture-only two-pane preview reachable from Sales navigation; search, filters and sample selection work locally. Scan QR, charge editing and sale review are disabled. No live stock, approved pricing, checkout or sale record is involved. The existing admin chrome, locale controls and Dashboard remain unchanged.

The later approved Inventory-only persistence step replaces the disabled example defaults with optional saved wastage pae/yway and whole-MMK workmanship inputs on Create and Edit. Blank means unset, while typed `0` is an explicit zero. The same two-column design and form error summary remain. These are stored defaults only; the Sales screen remains a fixture preview and no checkout calculation consumes them.

Inventory icon rule: use restrained 18px outline SVGs with current text color and consistent stroke only when they help scan or distinguish an action. Pair icons with visible localized text for primary, destructive and non-obvious actions; treat paired icons as decorative (`aria-hidden`, unfocusable), and give any truly icon-only control a localized accessible name. Reserve space with a flex gap or input padding so icons cannot cover labels or search text. The list Register action and search field, plus Detail Edit and Label Preview, use icons. Routine row, filter, Cancel, Save and Delete controls stay text-led. Keep hit targets and keyboard focus intact.

## New Sale draft behavior

The approved two-pane layout now shows current Inventory and a temporary list of selected pieces. Search, filters, pagination and Scan QR populate the left pane; the right pane displays each piece with its saved units and a Remove action. Unset charges are shown explicitly rather than as zero. The review button remains disabled while pricing and checkout are not implemented.


## Daily Shop Rates and draft rate notices

Keep the existing dashboard grid and New Sale split panels. Put the shop-rate notice immediately below the Dashboard title; hide it when all active purities have today's shop rate. Shop Rates uses the existing workspace chrome. Keep the everyday table to purity, today's shop rate, and text status, with a separate collapsible SetLive mapping section. In New Sale show the resolved source on each item and a compact notice above the right-hand draft items for missing rates. Preserve Edit charges and do not put a gold-rate override in the staff-facing draft.


## Review Sale

Switch from the existing New Sale view without reloading the admin shell. In Review, keep the outlined Back to draft action beside the heading, per-piece breakdown cards in the left panel, and the receipt-wide discount and emphasized amount due in the right panel. Stack panels at narrower widths. Preserve the draft on return and do not show a payment or posting action in the review-only slice.

When Review sale is clicked, keep the fresh rate check and show the loading spinner inside the action immediately. Keep the label, button size and position stable, suppress the duplicate inline loading hint for this action, and preserve rate error feedback. Do not delay a successful response for animation.


## Cash Checkout and saved receipt

The approved Payment section sits directly under Amount due in Review Sale. V1 displays a Cash badge, a whole-MMK Cash received field, Exact amount, Change to give, and Confirm sale. Underpayment blocks confirmation. A pending submission shows the existing in-button spinner. A response of unknown outcome offers a retry of the same confirmation. A successful confirmation opens a saved on-screen receipt with a New sale link and does not auto-print.

## Success feedback

After a server-confirmed change, use the shared dismissible success toast in the app shell. Do not add inline success text or a page banner. The toast auto-dismisses after five seconds and does not change the page layout. Keep errors and validation next to the affected action.


## Sales History and optional checkout customer details

Use a standalone Sales History sidebar entry below Sales. Keep one row per voucher with date/time, piece summary, customer name or masked phone, total, and View receipt. Use Today by default and show ten results per page. Add the compact, optional Customer details card between Amount due and Payment in Review Sale. Leave cash checkout and printing unchanged; the phone number is internal only.


## Checkout loading feedback follow-up
Adding a piece may refresh rates in the background. Do not repeat the pending status below Review sale; retain its rate validation, actionable error feedback, and existing in-button spinner when Review sale is pressed. Keep Confirm sale disabled and spinning from successful confirmation through navigation to the saved receipt. Offer Retry confirmation only for an uncertain confirmation result, using the original request.


## Sales History receipt preview and Back controls
View receipt opens a dedicated preview of the existing customer voucher using its saved data and PAID watermark. Keep Sales History selected. The preview uses an outlined Back to Sales History action and a separate Print receipt button. Printing uses the browser and excludes shell chrome and preview controls; no automatic print or PDF file generation. The checkout confirmation receipt and animation stay separate. A legacy sale without a saved shop identity must not print under a later shop identity.
Use outlined button styling for page-level Back actions, not bare underlined text. Keep an anchor with its real destination for navigation and a button for same-page actions. Apply the shared style to Sales History, Inventory Details/Create/Edit and Manage Purities; preserve existing Back to draft behavior.


## Completed sales on the Dashboard
Keep the approved overview and panel positions. Replace sales demos with completed sale totals, voucher count and sold line count for today in Asia/Yangon. Show the last seven Yangon dates including today in Sales Trend, filling empty days with zero. Recent Transactions lists up to five completed sales, newest first; View all opens Sales History. When no sales are recorded, use zero and an explicit empty table message. Keep the Gold Rates and Quick Estimate reference-only behavior unchanged.


Dashboard copy for shop use: no introductory filler, data-source key, or Real/Demo badges on recorded sales and stock. Keep reference-rate units, source and timestamp, useful stale/unavailable status, and one clear note distinguishing estimates from shop prices used at checkout.

## Inventory gemstones and item photos
Keep the approved two-column Create/Edit form. All pieces can have an optional private photo gallery with a cover and remove controls. Only Stone-set shows net gold weight and gemstone groups; each group has type, quantity, optional total carats, a separate whole-MMK value, and optional details. Do not confuse family/category with stone type. Existing success feedback remains the shared Inventory toast.


Inventory Detail shows saved photos above Record history. The cover opens first; one photo needs no thumbnail strip. With multiple photos, use the thumbnail buttons to change the main image. Hide the gallery when there are no photos and retain the existing Detail layout. Photos remain private to signed-in Inventory users.


Approved stone-set Review Sale: reuse the existing two-column layout. Mark stone-set pieces, show net gold weight and gold value, then one gemstone value row with type and count. Preserve existing wastage, workmanship, discount, and summary layout. Missing net weight or gemstone value keeps the piece in draft; review-only settlement state remains until the receipt slice is approved.


Approved stone-set customer voucher: retain the PAID watermark and compact line layout, adding gross/net gold weight, gemstone names and quantities, and a separate gemstone value only when present in the saved snapshot. The checkout-arrival animation and timing are unchanged. Sales History opens the printable voucher without replay.
