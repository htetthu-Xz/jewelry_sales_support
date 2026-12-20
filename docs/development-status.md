# Jewelry Development Status

**2026-12-17: Compact New Sale controls and draft cards.** Removed the visible draft badge, explanatory paragraph and duplicate Search label. Scan QR and Search share one row on desktop; the accessible Search name and screen-reader add announcement remain. In draft, errors and discard warnings still show. A light gold tint distinguishes card headers without moving their top-right actions.

**2026-12-17: New Sale short-window follow-up.** The two-list desktop workspace no longer falls back to whole-page scrolling at 720 CSS pixels of height. The desktop workspace remains active down to 460 CSS pixels, with tighter spacing in shorter windows. Narrow and extremely short windows keep ordinary page scrolling. Edit charges and Remove share an explicit top-right action row above each piece name and item code; long titles no longer alter button placement. Pricing, checkout, and draft charge behavior are unchanged.

**2026-12-17: New Sale workspace and charge edits.** On desktop, the Inventory results and selected draft pieces scroll separately. Scan QR, Search, filters and Review sale stay visible; narrow or short views retain page scrolling. Each draft piece has Edit charges for wastage (pae/yway) and workmanship (whole MMK). Inventory defaults initialize the draft; a saved edit applies to that draft piece only, is lost when the piece or draft is discarded, and does not write Inventory. Blank fields preserve an unset charge; explicit zero is a valid value. Pricing and checkout remain unchanged.

**2026-12-17: One-click Scan QR.** Scan QR now starts the camera directly and becomes Stop camera while it is active. The intermediate Use camera button and separate QR text field were removed. The existing Search is the fallback for item names and codes. The camera still stops after a successful add.

**2026-12-17: New Sale camera QR (earlier flow, superseded above).** Scan QR now has an optional Use camera action on trusted HTTPS. The on-device decoder reads the permanent JSS code and uses the same eligible Inventory lookup as the keyboard reader, pasted label and manual code. Camera frames are not uploaded or stored. Success, Stop camera, closing the scanner or leaving the page release the camera. Missing or blocked camera access leaves the manual methods available. No pricing, checkout, receipt or stock-write changes. See [verification](verification.md) for browser evidence and the physical-label gap.

**2026-12-17: New Sale draft usability.** Inventory list failures offer in-page Retry with the current search, filters, page and selected pieces intact. A non-empty draft shows a themed discard dialog for in-app navigation and sign-out; browser reload and tab close retain the browser warning. Cancel keeps the draft. The item-list heading is Action. At that point the draft had no pricing, checkout, camera scanner or stock-writing path.

**Current status, 2026-12-16 (Myanmar time): Recovery closed; approved Inventory follow-ups are local and under review.** XZ accepted the local foundation at `5b04533` after the independent Stage 7 recheck and later approved the dashboard refinements and Inventory V1. Protected Inventory now includes Edit, availability changes, Detail-only soft delete, one-request action notices and the expanded code/name/purity/weight QR payload. The targeted soft-delete migration ran on verified local MySQL; guarded tests, build, independent synthetic QR decode and signed-in read-only UI checks passed. Real-item deletion and successful browser Save/status/notice flows, physical printing and owner UI acceptance remain open. Gold rates, sales and other business features remain on hold. See [verification](verification.md) for evidence and limitations.

## Local recovery baseline

- Stage 0 tagged commit `21257eb1ede0596b65ba77f2fa2f24fa4139a069` as `recovery/stage-0-2026-12-15`. The local baseline includes the reviewed source, lockfiles, documentation, design preview and ignore rules. Local credentials, database contents, runtime data, dependencies and generated assets are excluded.
- A Git archive extracted into a new temporary directory matched all 70 tagged paths and file contents. The SHA-256 of the sorted file manifest was `748793f1acdc69fafef63766718d347c7125604005d04c8fc830bdca0a1895c0`. Each UTF-8 line contains the lowercase SHA-256 of the Git blob contents, two spaces, the repository path using forward slashes and an LF terminator.
- Stage 1 reconciled documentation. The [decision record](decisions.md) captures the staged approvals, subsequent independent review and XZ's acceptance.

## Historical setup evidence

- Local workspace: D:/laragon/www/jewelry_sales_supporting_system on Htetthu-Xeno; registered in Codex as Jewelry Sales Supporting. No engineering chat or remote publication is required to use this workspace.
- Laravel 13.46.0 and Vue 3.5.47 are in place. Composer install, the Vite build, and PHP route lint passed. The baseline localhost check returned HTTP 200 for the home page, health endpoint, Vue bundle, and CSS.
- After switching to MySQL, the app connection to jewelry_sales and three initial Laravel migrations were verified. Two baseline tests passed at the MySQL setup stage. PHPUnit was then pointed to the same database by XZ's decision; the configuration was verified without writing database data. No business-feature tests or printer checks have run.
- See [LOCAL-SETUP.md](../LOCAL-SETUP.md) for setup commands. The dev server used for verification is not left running.

## Implemented: admin authentication

XZ accepted the bilingual [sign-in and empty dashboard design preview](../Design.md) on 2026-12-15. The application implements sign-in, an admin-only dashboard shell and POST sign-out. Public registration, role management and reports remain outside this work.

- The additive admin flag migration ran after Laravel confirmed the local MySQL target on Htetthu-Xeno. Application and PHPUnit share `jewelry_sales`. Database checks must be read-only or use synthetic transactions that always roll back.
- The first authentication run passed 3 tests and 39 assertions with synthetic accounts rolled back. The Vite build passed. The Codex in-app browser at http://jewelry_sales_supporting_system.test redirected guests to sign-in, rejected synthetic credentials and displayed the error in Myanmar.
- Successful browser sign-in, dashboard rendering and browser sign-out await separately approved operator provisioning and verification. The static preview checks cover layout and simulated interactions only.

### Sign-in regression follow-up

The subsequent Vite build passed and PHPUnit passed 3 tests with 41 assertions, including checks for retaining email and excluding passwords from old input. One test is a scaffold assertion. Array sessions and cache limit the evidence for real browser cookies, CSRF continuity and throttling.

Vue was restoring the server-provided email on each visibility toggle because the input used a one-way value binding. The sign-in form now initializes a reactive email value from the previous submission and updates it as the user types. Before the fix the browser showed the email become empty while the password remained populated. After the fix both fields stayed populated across Show and Hide at 1440 × 900 and 390 × 844. The browser tool redacted field contents, so exact value equality was unavailable.

Apache recorded the reported HTTP 419 responses. A fresh Laragon sign-in page returned a 302 to the friendly credential error before the email fix and again at both review widths after it. Laravel resolved the database session driver and host-only default cookie settings. Those checks established no causal link between the email fix and the historical 419 responses.

### Stage 2 closure and Stage 3 verification

- XZ closed Stage 2 after clearing the affected Firefox site's existing Secure session and XSRF cookies restored the normal invalid-credential response. No application or configuration change was needed.
- Stage 3 moved credential validation to a form request and dashboard rendering to a separate controller. One gate controls both admin sign-in eligibility and dashboard access. The dashboard route lists authentication before the gate. Sign-out remains available to an authenticated user after revocation.
- Before the suite, a read-only check confirmed PHPUnit's effective MySQL connection at 127.0.0.1:3306, the selected schema `jewelry_sales` on Htetthu-Xeno, and the InnoDB engine for the `users` table. Sessions and cache used array stores. Each synthetic account was inserted inside a transaction with rollback in `finally`. The successful tests verified that each fixture was absent after rollback.
- `php artisan test` passed 6 tests and 87 assertions, including 5 authentication feature tests and 1 existing scaffold test. The feature tests covered guest redirects, invalid input, non-admin rejection and dashboard denial, throttling, admin sign-in with session rotation, admin dashboard access, revocation across requests, and sign-out with session invalidation and CSRF token regeneration. PHP syntax and route checks passed.
- The local Laragon hostname resolved to loopback and the vhost pointed to Laravel's public directory. The Codex in-app browser transport closed before the smoke checks, so the Stage 3 guest redirect and invalid sign-in were verified through feature tests only. Those tests do not exercise real browser cookie or request-forgery behavior. At Stage 3, full authenticated browser verification and independent review were still pending.

### Stage 4 extraction

XZ authorized Stage 4 frontend recovery. The Vue root coordinates screen and locale, with separate sign-in and dashboard pages, an admin layout, and password, language and account components. The native form paths and CSRF contract are preserved. The incremental Vite build passed. Live verification follows after localization and styling. Stage 5 and independent review were still paused at that point.

### Stage 4 localization

English and Myanmar now use 26 matching keys, including the navigation accessible label. A source check confirmed all keys are used and all referenced keys exist in both dictionaries. The incremental Vite build passed. Only the language preference is persisted. Storage denial falls back to in-memory switching.

### Stage 4 styling and live evidence

CSS now has readable token, base, sign-in, admin-layout and responsive files. Removed preview selectors were confirmed absent from application templates. All retained declaration values matched the baseline. The final Vite build passed. Backend, Blade, entry point, dependency manifests and the accepted reference artifact matched Stage 3.

The Codex in-app browser displayed the actual Laragon sign-in in English and Myanmar at 1440 × 900 and 390 × 844. Screenshots retained the warm light, charcoal and bronze treatment. Phone width had no horizontal overflow. A native invalid submission returned the friendly error, which switched languages. Keyboard Tab produced visible focus, and the visibility button references its controlled input.

The phone screenshot visibly matched the exact synthetic email and visible password after Show and a language change. Both fields remained populated after Hide and further language changes. Programmatic equality checks returned redacted results, so exact hidden-password equality across every transition remains unverified. No synthetic input was added to source or storage. PasswordField retains one input element and switches only its type. No authenticated dashboard was available for this review, so the extracted live dashboard and account menu remain unverified. The static reference supplies design evidence only.

### Stage 5 and Stage 6 follow-up

Stage 5 passed the unprivileged PHP suite (7 tests, 98 assertions), Vite build and locale parity checks. XZ then signed in privately with the separately approved local admin. The Codex in-app browser showed the empty dashboard in both languages at desktop and phone widths, the mobile drawer and account menu, and POST sign-out. A signed-in refresh returned dashboard 200. After logout, Back displayed a cached empty shell, while refresh and direct dashboard requests returned 302 to login. The login POST and browser session rotation were not observed by the agent. See [verification](verification.md).

Stage 6 removes the dashboard's centered 1180px/740px cap and lets the admin shell occupy the available viewport width, retaining the sign-in composition and approved palette. It increases sign-in placeholder contrast, links generic credential errors to both fields with invalid states, and focuses the alert summary after a failed server submission. Four prior Pint flags were resolved by formatting only. Before tests, the effective test environment was verified as local loopback MySQL `jewelry_sales` with an InnoDB users table and array session/cache. The existing synthetic fixtures use `finally` rollback and post-rollback absence checks. The ordinary suite passed 7 tests and 98 assertions; Pint check, Vite build and 26-key English/Myanmar parity passed. The Stage 6 Codex in-app browser navigation timed out and its bridge then exited, so the new live layout and error-focus behavior were not verified. No alternate browser was used. No Stage 7 or acceptance is implied.

## Historical inventory and gold-rate proposal

At this earlier checkpoint, neither slice had started. The later inventory authorization and implementation are recorded below. Applicable rules are in [AGENTS.md](../AGENTS.md), [requirements.md](requirements.md), and [decisions.md](decisions.md).

1. Record one representative piece with a unique item code, configurable purity, and Myanmar weight. Draft the QR identity; do not assume printer behavior or a label format.
2. Store distinct buying and selling rates and retain their history. Confirm any precision or rate-timing rule needed by the schema before choosing it.
3. Verify validation, code uniqueness, and rate history with synthetic data and non-destructive tests. Update the affected docs with test evidence and any limitation.

Defer sale execution, discounts, price overrides, valuation, buyback, exchange, and financial reporting until their rules are confirmed.

## Dashboard baseline closure and next planning step

On 2026-12-15 (Myanmar time), XZ approved closing the dashboard work locally. The final compact shell includes the 256 px desktop sidebar, decorative temporary diamond mark, accessible mobile menu icon and a single-row mobile header. Live English/Myanmar checks passed at 320, 324, 390 and 1440 CSS px; they did not demonstrate scrolling with real overflowing content. The approved recovery closure and dashboard work are kept local, with no publication. See [verification](verification.md).

The [initial inventory plan](inventory-plan.md) is a proposal only. Inventory and other business-feature implementation remain on hold pending separate approval.

XZ subsequently authorized the bounded Inventory V1 slice for a single-shop academic simulation. The earlier proposal status above is historical; the current implementation record is in [inventory plan](inventory-plan.md). Only inventory identity and protected List/Register/Detail screens are in scope. Gold rates, sales and other business features remain on hold.

## Inventory V1 local implementation (2026-12-15, Myanmar time)

XZ separately authorized finished stone-free inventory identity for the academic simulation. The new additive migration was reviewed before application. The effective application connection was confirmed as MySQL at local `127.0.0.1`, selected database `jewelry_sales`; `users` was InnoDB, both new tables were absent, and migration status showed only the inventory migration pending. The migration was applied by exact path and completed. It created `purity_grades` and `inventory_items`, their unique code indexes and grade/creator foreign keys, and inserted only the four approved demo grades. No reset or unrelated migration ran.

Protected bilingual List/Register/Detail screens, search/filters, configurable categories, exact gross-weight parsing and unique generated codes are implemented. The existing admin gate and native form/CSRF contract remain. The full Laravel suite passed 19 tests / 178 assertions with local MySQL, InnoDB and transaction rollback fixture guards. Pint check and Vite build passed; English/Myanmar dictionaries have 58 matching keys and all direct referenced keys exist. The Codex in-app browser showed the empty List and Register screens in both languages at desktop and 390 px phone width with no measured document overflow. The phone form had independent main scrolling while the header stayed at top. No persistent item was inserted through the browser, so populated-list scrolling and a live detail page were not observed there; automated transaction tests cover registration, detail, search, filters, uniqueness and foreign key integrity.

**Open blocker:** QR generation and a printable scannable label are not implemented. The pinned `bacon/bacon-qr-code:3.1.1` installation was reverted automatically after Packagist remained unreachable, including one retry after Outline VPN connection. `composer.json` and lockfile were not intentionally changed. An independent QR decode and physical print check therefore cannot pass. Inventory V1 must not be marked fully accepted until this component and its checks are completed. No other feature work, commit or publication is implied.


## Inventory V1 QR follow-up and usability review (2026-12-16, Myanmar time)

XZ requested one fresh QR dependency attempt and a review without redesign. The restricted Composer attempt again failed at `repo.packagist.org:443` with curl error 7; it also warned that its user cache directory was not writable. XZ separately supplied a read-only HTTP 200 check from the same checkout outside the restricted context. One explicitly approved escalated Composer install then locked and extracted pinned `bacon/bacon-qr-code` 3.1.1 plus `dasprid/enum` 1.0.7, with zero updates/removals and scripts/plugins disabled. Autoload generation stalled; a local scripts-disabled `composer dump-autoload` subsequently completed and registered 7023 classes. Both packages declare BSD-2-Clause licenses and the installed PHP has `iconv` and `xmlwriter`. No TLS or proxy setting changed.

The protected `/inventory/{code}/label` route now generates a 256 px SVG QR from the saved item code alone, embeds it as a data URI and renders a print-friendly label without storing an image or using an external service. The Detail screen links to the label. The full suite passed 19 tests / 184 assertions after autoload completion; Pint check, Vite build and 59-key English/Myanmar parity passed. A local preflight confirmed MySQL `127.0.0.1`/`jewelry_sales`, InnoDB for `users`, `purity_grades`, `inventory_items`, and array test stores. A post-suite read-only query confirmed inventory remained empty. No migration, account change, fixture persistence, stage, commit or push occurred.

The QR route response was tested with rollback-only synthetic items. The encoder call receives only `item_code`, but an independent scan/decode was not possible: the Codex in-app browser exposed no `BarcodeDetector` or bitmap API, and the installed local runtimes had no QR decoder. The physical print result and the real authenticated Detail/label browser journey remain unverified because a persistent inventory record was not authorized. These are acceptance gaps, not demonstrated failures. See [verification](verification.md) for the observed usability findings and recommendations. Inventory UI was not redesigned in this pass.

## Inventory V1 UX verification follow-up (2026-12-16, Yangon)

Owner-approved Inventory-only refinements are implemented locally. Registration feedback, first-use/no-results states, the mobile record layout and Detail hierarchy were revised. Verification: 19 Laravel tests / 191 assertions, Pint, Vite and 107-key EN/MM parity passed. Live read-only populated List, Detail and QR label checks and independent synthetic QR decode passed. The first-use empty-state check used a removed frontend fixture. Successful live browser save and physical printing were not performed. No database migration, dashboard/auth change, commit or push. Inventory remains in review pending owner UI acceptance. See [verification](verification.md).

## Approved desktop Inventory design and editing follow-up (2026-12-16, Yangon)

The local patch implements Inventory-only espresso sidebar and ivory workspace styling based on the four approved PNGs, Create/Edit forms, Available/Unavailable state change and filter, Detail label preview, and a UTF-8 QR payload of code, name, purity and exact weight. The permanent item code and database schema are unchanged. The rollback-only suite passed 20 tests / 222 assertions and Pint passed. One Vite build passed after the principal frontend edits, but the final build after a filter reorder and error association refinement was blocked by a Node out-of-memory failure followed by a Windows paging-file error loading Rolldown. The Codex in-app browser showed the signed-in Inventory List with the new desktop shell at 1440 CSS px; its transport closed before Detail/Create/Edit review or screenshots. No browser Save or status change was submitted against existing stock. Final build, full visual comparison, independent decode of the expanded QR payload, paper print and owner acceptance remain open. No commit or push. See [verification](verification.md).

### Visual closeout follow-up

XZ reopened the signed-in Codex in-app tab. The final Inventory-only patch uses a compact List count/chip/action row, separate search, category silhouettes, desktop Create form with an On save note, Edit identity band and segmented availability, and Detail inline label plus drawer. The final process-scoped Vite build passed; guarded Laravel 20/222, Pint and 120-key EN/MM parity passed. At 1440 × 900 the refreshed List, Create, Edit, Detail and label drawer were inspected against the four PNGs. A 390 × 844 Edit check in both languages measured no document overflow. Read-only Unavailable filtering produced the correct no-results state. The owner tab was restored to English `/inventory` at 1440 × 900. No browser Save, status mutation or physical print occurred. The browser tool displayed screenshots but did not provide a supported file-save path, so no screenshot files are claimed. See [verification](verification.md). No commit or push.

### Shared admin chrome and Detail placement follow-up

The owner approved only these UI placements. Dashboard and Inventory now use the same espresso/ivory navigation chrome and Inventory icon. Detail has Label Preview alongside Edit and Change Availability; its inline card has no Print button. Record History is beside Piece Information on desktop. The print-only CSS keeps the inline label as the print surface when Print is invoked from the drawer. At 1440 px in the signed-in Codex browser, Dashboard → Inventory navigation showed the same chrome with the correct active row; Detail showed adjacent information/history panels and the moved preview trigger. Escape closed the drawer and returned focus to that trigger. At 390 px, Detail stacked without document overflow in English and Myanmar. No stored item was changed or physical print made. Final Vite build passed (22 modules), guarded Laravel suite passed 20/222 and Pint passed. Git diff inspection remained blocked by repository ownership protection; no trust setting, stage, commit or push was changed. See [verification](verification.md).

### Detail label and Create validation layout correction

XZ subsequently removed the redundant visible inline label from Detail. The drawer has the sole label markup and Print action; print CSS activates only while that drawer is open. Create uses a shared two-column layout for its error summary/form and On save note instead of absolute note positioning, stacking below 980 px. Edit keeps its two-column form. No QR payload, validation rule, stored item, or other Inventory design changed.

The final process-scoped Vite build passed (22 modules), the guarded Laravel suite passed 20/222, and Pint passed. Signed-in Laragon browser checks found focused, non-overlapping Create feedback at 1440 px, retained synthetic input, working error-link focus, no 390 px document overflow, no inline Detail label, and exactly one drawer label with Escape focus return. Print preview was not exposed by the in-app browser, so rendered page count and paper output remain unverified. The tab was restored to English `/inventory` at 1440 × 900. No valid Save, record edit, physical print, commit or push occurred. Git remains blocked by checkout ownership protection. See [verification](verification.md).

### Soft-delete and action-notice follow-up

XZ approved only Detail Delete and server-confirmed Create/Edit/availability/Delete notices. The targeted `2026_12_16_000003_add_deleted_at_to_inventory_items_table` migration ran in local batch 4 after a read-only preflight verified MySQL `127.0.0.1:3306/jewelry_sales`, InnoDB, absent `deleted_at`, and no unrelated pending migration. It adds nullable `deleted_at` without changing existing rows; the pre-existing unique item-code index remains. Eloquent's soft-delete scope removes deleted pieces from active list/search/counts and direct routes while retaining each row and permanent unique code. The admin-gated DELETE request uses CSRF; no force-delete or restore UI was added.

The guarded suite passed 21 tests / 265 assertions, Pint, process-scoped Vite build and 127-key EN/MM parity passed. A shared-database test assertion was narrowed to its synthetic name after existing unrelated stock made a category-wide zero-result assumption false. Signed-in browser checks at 1440 and 390 px verified EN/MM dialog content, safe initial focus, Tab containment, Cancel/Escape/backdrop dismissal and focus return, no Delete on List/Create/Edit, and an unaffected QR drawer. No real-item deletion or live success notice was exercised; rollback-only synthetic tests cover those actions. A post-test read-only check found the same two existing rows with zero soft-deleted. The tab was restored to English `/inventory` at 1440 × 900. No commit or push; Git inspection remains blocked by checkout ownership protection. See [verification](verification.md).

## Dashboard overview with real stock and illustrative panels

The owner superseded the earlier empty/deferred Dashboard display for this slice and approved a complete, clearly labelled preview of the Dashboard mockup. Available, Unavailable and newly registered today are queried from active Inventory rows; the day is bounded in Asia/Yangon and converted to UTC for stored timestamps. Soft-deleted rows are excluded. Sales totals, receipts, pieces sold, gold rates, seven-day trend, recent transactions and Quick Estimate defaults all come from `resources/js/demo/dashboardSample.js`, not MySQL or an external source. Rate time/source are labelled illustrative. The calculator performs sample-only arithmetic and stores nothing; it is not a pricing or settlement policy. No sales or gold-rate feature was added.

The guarded full Laravel suite passed 22 tests / 276 assertions, including a new transaction-rolled-back count/date-boundary test. Pint check, 169-key EN/MM parity and a process-scoped Vite build passed. The signed-in Laragon Dashboard was observed at 1440 × 900 and 390 × 844 in both languages, without document overflow; the mockup panel order and two-column desktop rhythm were present. Sell, Buyback and Exchange switched illustrative estimates; Dashboard to Inventory and back worked. The browser returned to Dashboard in English with the temporary viewport override reset. A post-test read-only query showed four pre-existing Inventory rows and zero soft-deleted, with no synthetic fixture left. Owner visual acceptance, actual sales/rate integration and pricing rules remain open. No migration, stored-item mutation, stage, commit or push occurred. Git status/diff remains blocked by checkout ownership protection; no trust setting was changed. See [verification](verification.md).

### SetLive reference gold integration — pending owner verification

The owner authorized server-only SetLive gold quotes using local `SETLIVE_API_KEY`. The implementation accepts only documented `16peye` and `15peye` series with Myanmar gold/MMK/kyattha metadata and complete whole-MMK quotes, and sends normalized fields to the Dashboard. Other feed series remain excluded until explicitly mapped. A three-minute read-through cache, one-minute failure backoff and 24-hour last-good cache prevent per-page upstream calls. Provider stale flags, quotes older than 24 hours and last-good results after an outage display as stale. The estimate is disabled unless the reference is current. Sales and transaction samples remain isolated; no quote or transaction is written to MySQL.

The owner requested personal verification after implementation began. No live SetLive request, browser check or automated test was run for this integration. The new fake-HTTP regression tests are present but unexecuted. Vite asset build is recorded in [verification](verification.md). Prior Dashboard browser and test evidence above applies to the earlier sample-rate version only.

### Four-grade display and manual refresh follow-up — pending owner verification

The allowlist now displays feed series in this order when present: `16peye`, `15peye`, `new-16peye`, `new-15peye`. The two New series accept only their exact public-page code or slug forms, with distinct EN/MM labels. Missing provider rows are omitted; Inventory purity grades are not mapped to feed grades. Versioned `v2` cache keys avoid reusing an old two-grade fresh response. The older last-good cache is only a stale fallback after a failed/missing fresh response. The admin-only POST Refresh uses the existing CSRF/session gate and bypasses the three-minute fresh cache when the shared 20-second cooldown and one-minute failure backoff permit. The JSON response updates the table and estimate together without resetting weight inputs. Feedback distinguishes completed check, cooldown, backoff and failure without implying a new provider timestamp.

XZ will verify personally. No live provider request, browser check or automated test was run for this follow-up; fake-HTTP coverage was updated but remains unexecuted. Only the local Vite build result is recorded in [verification](verification.md).

## Inventory form and New Sale UI preview

The two owner-approved desktop mockups were inspected before implementation. Create/Edit now present the existing saved Inventory fields in shared two-column cards and keep the native POST/PUT, CSRF, error summary and availability controls. Disabled wastage/workmanship example inputs are labelled preview-only, have no `name` attribute and are not submitted. The Sales navigation opens protected GET `/sales/new`, which renders isolated fixture data only. Its search, category/purity filters and selection change local display; QR scanning, charge edit and review/checkout are unavailable. No business backend, pricing rule, database schema or row changed. XZ requested to do the browser verification personally; only asset build and optional syntax check are in this turn's validation scope.

### Optional Inventory sale-default persistence

XZ approved persistence for optional wastage pae/yway and whole-MMK workmanship in Inventory Create/Edit only. The preview controls became real EN/MM inputs; the approved layout remains. The targeted nullable-column migration ran as batch 5 after verifying loopback MySQL `jewelry_sales`, InnoDB, absent columns and no other pending migration. Validation preserves blank versus explicit zero; omitted update fields keep previous values, while explicit blanks clear them. No existing row was backfilled or edited. The QR, Sales fixture, rates and checkout are unchanged. Focused synthetic rollback-only test and Vite evidence are in [verification](verification.md). XZ will perform the browser check.

Display follow-up: Create/Edit now show MMK beside Workmanship, and Detail shows saved wastage and workmanship with units, distinguishing unset from zero. XZ reported that field-error messages can disrupt the form layout; that visual polish is deferred and was not changed here.

XZ accepted the MMK and Detail display follow-up. The subsequent Inventory-only icon pass adds outline icons to list Register/search and Detail Edit/Label Preview. Existing text, actions and form layout remain; browser review is with XZ.

## New Sale inventory draft

The protected New Sale screen now uses current Inventory, not demo rows. Its read-only endpoints list available, non-deleted items with name/code search and category/purity filters, and recheck the exact item code before adding it to the draft. Multiple distinct pieces can be added or removed; the draft is kept only in the open page and does not reserve, update, or sell stock. Weight, wastage allowance, and workmanship come from the current server record. Unset defaults remain distinct from zero.

The Scan QR control accepts input from a keyboard-style QR reader, pasted decoded label text, or a typed permanent JSS code. Only the first line (the code) identifies the item; the printed name, purity and weight are not trusted for draft data. Browser camera capture is not implemented in this slice. Price calculation, charge overrides, checkout and receipt generation remain out of scope.


## 2026-12-18: Daily Shop Rates

Added an admin-only Shop Rates page within the existing admin shell. The daily form shows purity, today's shop rate, and a saved rate status; a separate collapsible form manages persistent SetLive fallback mappings. Copy yesterday fills blank fields only and requires Save. The Dashboard links to settings when any active grade lacks a direct shop rate. No background job is required.

New Sale shows read-only resolved rates and their source on draft items. A saved Yangon-day shop rate takes priority. SetLive applies only when explicitly mapped, the provider cache is fresh, the selected quote is not stale, and it is within the existing 24-hour quote age limit. Missing rates prompt the staff-facing admin instruction. Edit charges and QR/search behavior are unchanged. The existing application shell is still admin-only pending distinct staff accounts. Review remains disabled even when eligible rates exist until the next pricing and review slice. No transaction or stock change is created.


## 2026-12-18: Review Sale

Review is now available for eligible, non-empty drafts after a fresh lookup of server-resolved selling rates and confirmation that both charges are set on every piece. The in-page screen shows a per-piece breakdown and a sale summary with receipt discount and amount due. Back to draft preserves the selected pieces, draft-only charge edits, filters and entered discount without a browser reload. A changed or unavailable pricing rate while reviewing returns the user to the intact draft. Preview-only financial arithmetic uses integer hundredths of a yway and exact whole-MMK values. No checkout, persisted receipt, new endpoint, migration or Inventory write was added.


## 2026-12-18: Cash Checkout

The protected checkout endpoint revalidates rates, weights, purity, stock, whole-MMK totals and cash before posting. It writes the sale, payment and piece snapshots and moves all pieces to Sold in one transaction. Repeating the same submission returns the original receipt; a conflicting edit, stale rate or unavailable piece blocks the transaction. The saved receipt reads the stored amounts and source even after rates change. Sold pieces are read-only in Inventory and excluded from draft selection. Existing Dashboard demonstration summaries, printer layout, reversals and non-cash payments were not changed.

## 2026-12-18: Sale Receipt motion and printing

- Successful checkout opens the saved receipt directly. The 2.5-second printer and brass PAID stamp play once after checkout. Reopening, refresh and reduced-motion preferences bypass the animation.
- The paper grows with each item and scrolls in the main pane. The seal follows the totals regardless of item count. Print is manual and omits the surrounding app interface.
- Detailed item pricing remains available on screen. No checkout API, calculation, inventory or database changes.


## 2026-12-18: Customer Receipt and Shop Settings

- Admins must set a shop name in Shop Settings before confirming new sales. Phone and address are optional. A missing profile blocks posting without changing stock, and Review opens settings in a new tab so the draft can stay in place.
- Every newly posted sale stores the shop name, phone and address with existing saved price and item details. Editing the profile affects future sales only. Older sales without a saved shop identity stay viewable, but customer printing is unavailable rather than filling them with current details.
- The approved customer layout is print-only and uses the browser print dialog; the app does not create or store PDF files. The on-screen animation is unchanged. The print layout includes the per-piece weight, purity, rate and charges, totals, payment and a light PAID watermark. A5 is verified as a usable size, not forced.

## 2026-12-19: Shop Settings saved profile and sidebar branding

The approved Shop Settings design shows a read-only saved profile and a receipt-header preview. Edit opens the form; Cancel restores the saved view. First-time setup opens the form directly. Validation keeps attempted input separate from the persisted profile, so the sidebar and preview do not reflect unsaved values. The saved shop name brands the authenticated sidebar, with the localized application name as the empty-state fallback. Receipt snapshots, checkout rules, gold rates and database schema are unchanged.

- First-time and edited Shop Settings saves show the same dismissible five-second success toast as Inventory. The message is based on a successful server save, not validation errors, and does not repeat on refresh.

## 2026-12-19: Local rate selection and purity management

The Shop Rates screen separates the effective selling price, current Local rate, and manual action. Only the fixed 15P and 16P grades can follow the matching regular Local Sell quote. The bilingual confirmation discloses live intraday changes, the Yangon day boundary, and the ability to replace the selection with a manual price. Missing or stale quotes block pricing for that grade. Dashboard warnings are based on effective rates; Sales keeps a draft when any selected piece cannot be priced. Manual rates and Local rate selections are date-scoped without a scheduled job. The old fallback records are retained but no longer apply automatically. The additive local migration preserves existing manual rates, items and historical receipt snapshots.

Admins can add named purities in English and Myanmar and change whether a purity is active. The existing grade identities cannot be renamed or deleted by these endpoints. Added purities are manual-only; previous sales retain their captured grade and rate.

## 2026-12-19: Manage Purities

Shop Rates links to the admin-only `/shop-rates/purities` page. Default and shop-added grades are separated, status can be toggled in place, and the bilingual add form opens in a compact dialog. Legacy seed cleanup targets only the two obsolete codes and is blocked if referenced. Existing rate resolution, Inventory, and checkout behavior are unchanged.


## 2026-12-19: Sales History and optional Checkout customer details

Implemented the approved admin-only Sales History page with date filters, server-side search, ten completed sales per page, and links to original receipts. Search runs across matching sales rather than the current page and queries saved piece names, not mutable Inventory names. The optional customer fields are saved with checkout; past receipts do not need backfills. The full phone is not sent to the history list, included in URLs, or exposed by receipt responses. No customer account, ordering flows, or global layout changes are included.


## 2026-12-19: Checkout loading feedback follow-up
The duplicate draft-footer loading text was removed, and Confirm sale remains busy after a successful response while the receipt opens. No server contract, price, or stock behavior changed. The intermittent return from confirmation to the existing draft was not captured in the owner's recording and is tracked separately. The Sales History print-layout preview is a design mockup, not implemented.


## Sales History receipt preview and Back controls
History links now open the admin-only GET /sales/history/receipts/{code} in the existing shell. The route shares the saved receipt payload with checkout. The customer receipt component and print typography are reused for on-screen preview and paper output. A narrow-screen sidebar specificity issue found while testing Back was corrected without changing the desktop navigation. No migration or stock update was needed.


## Completed sales on the Dashboard
DashboardSales reads saved sale summaries, line counts and recent vouchers using date/index-bounded queries and returns exact whole-MMK strings. The seven chart dates use Asia/Yangon midnight boundaries converted to UTC. Inventory counts, rate notices and the reference estimator still use their existing sources. No migration was needed.


Dashboard copy was cleaned up in English and Myanmar: no introductory filler, Real/Demo labels, or duplicated reference text. Gold-rate source, timestamp and actionable status remain. No data or calculation changes.

## 2026-12-20: Approved Inventory photos and gemstone fields
Create/Edit use the existing form and protected routes. Composition, exact nullable net-gold weight, optional group values and private photo metadata are stored by an additive local migration. Photo bytes stay on the private disk and are served only through the authenticated item-scoped route. Removed originals are unlinked but retained privately. Stone-set pieces are excluded from the existing plain-gold selector and protected by a checkout guard until separate pricing and receipt snapshots are ready. No storefront or order implementation in this slice.


Stone-set pieces now enter New Sale and can be reviewed with separate gold and gemstone values when composition, charges, and rate are complete. Confirm sale stays disabled for any draft containing a stone-set piece, and the existing PostSale guard remains in force. Receipt design, immutable gemstone sale snapshots, and settlement are the next slice.


Stone-set cash settlement is now enabled locally. The server revalidates the reviewed net weight and each gemstone group against locked Inventory rows and recomputes every amount before settlement. Separate gemstone values and net weight are captured in existing sale snapshots. Checkout and reprint do not need a migration, and old vouchers retain their original layout and totals.
