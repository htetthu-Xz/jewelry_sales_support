# Inventory V1 implementation record

XZ authorized this first inventory slice for the local, single-shop academic simulation on 2026-12-15. The scope is finished stone-free pieces, with one row for each physical piece even when designs match. Inventory rates, sales, buyback, exchange, edit/delete, public lookup, scanner and printer integration remain outside this slice.

Later owner approvals added Edit, availability changes and, on 2026-12-16, Detail-only soft delete with action feedback. The exclusions above describe the initial V1 decision; there is no force-delete or restore UI in the current follow-up.

## Identity and fields

- `purity_grades` has a stable unique code, English and Myanmar labels, and an active flag. The additive migration inserts only the four approved demo grades: 16 Pae, 15 Pae, 14 Pae 2 Pya, and 14 Pae.
- `inventory_items` stores an immutable `JSS-` plus twelve hexadecimal-character code with a database unique index; name; one category from `config/inventory.php`; purity foreign key; intake date; purchased/in-house source; exact gross weight in hundredths of a yway; initial `available` status; creator foreign key to `users`; and timestamps. Both foreign keys restrict deletion. An administrator can list, search by code/name, filter by category/grade, register and view details through the existing admin gate.
- Whole kyattha are nonnegative and capped at ten decimal digits, whole pae are 0–15, and yway is 0–7.99 with up to two decimal places. Total weight must be positive. Parsing uses decimal strings and integer arithmetic; `1 / 2 / 3.25` is stored as `14725` hundredths. The cap keeps arithmetic below PHP integer and MySQL unsigned-bigint limits. No gram conversion is inferred.
- A later stone-set slice can add an explicit stone-set flag and nullable measured net-gold weight. It must keep the existing gross value meaningful and must not infer net from gross. No gemstone abstraction is needed for this V1.

## Completion boundary

The protected List/Register/Detail screens and schema are implemented locally. A protected print-label route now generates an SVG QR from exactly the permanent item code, with no URL or other data, and embeds it as a data URI without storing an image. It uses pinned `bacon/bacon-qr-code` 3.1.1 and its sole added dependency `dasprid/enum` 1.0.7; both declare BSD-2-Clause licenses. The approved one-time Composer operation outside the restricted execution context installed two packages with zero updates/removals and scripts/plugins disabled. An independent offline decode of a synthetic code passed during the later UX follow-up. Physical label printing, successful live browser registration and owner UI acceptance remain open; see [verification](verification.md). Do not claim V1 fully accepted before these checks.

The existing cached-dashboard Back behavior after logout remains a known limitation. Refresh and direct access previously redirected to sign-in; revisit history presentation before adding live shop data to a production use case.

## Inventory UX follow-up (2026-12-16, Yangon)

This supersedes the UI and QR verification gaps above where noted. Registration now groups intake fields, shows weight limits before submission, and uses bilingual field-linked errors with a focusable error summary. The List distinguishes first-use empty inventory from no filter matches, suppresses single-page pagination, retains the desktop table and uses mobile item records. Detail prioritizes the item identity and print action with human-readable localized dates. The dashboard, auth, business rules, database schema and code-only QR payload are unchanged. An existing populated item was browsed read-only through List, Detail and label. Separately, the QR generator output for a synthetic code was rasterized and independently decoded to that exact synthetic code. See [verification](verification.md) for evidence and remaining limits. Successful browser registration, physical print and owner UI acceptance remain open.

## Desktop design and editing follow-up (2026-12-16, Yangon)

XZ approved the four local Inventory mockups as the desktop visual reference and authorized Edit and Available/Unavailable changes. The local patch adds protected Edit and availability forms, a status filter, an Inventory-only espresso/ivory shell, and a Detail label preview. A code remains immutable and system assigned; a new piece starts Available. The QR payload now contains four UTF-8 newline-separated fields in order: item code, name, English/Myanmar purity labels, and exact formatted gross weight with units. The paper label shows the same fields. Reprint when name, purity or weight changes; the code does not change. The fixed-size label needs review with long Myanmar names and actual printer margins. The earlier code-only QR decode is historical evidence and does not validate this new payload. Final build, full visual review, new payload decode, physical printing and owner acceptance are open; see [verification](verification.md).

The subsequent independent synthetic Myanmar-name decode, final build and signed-in visual review passed; those outcomes supersede the corresponding pending checks above. The Detail page now has an inline label card and a drawer; Print calls the browser print dialog directly from either location, while the protected label route remains available internally. A paper print, live successful Save/status change and owner UI acceptance remain open. See [verification](verification.md).

## Soft-delete and action-feedback follow-up (2026-12-16, Yangon)

XZ later approved a Detail-only Delete action. A nullable `deleted_at` column and Laravel soft-delete scope retain the row and immutable unique code while excluding it from active list/search/counts and Detail/Edit/availability/label lookups. The admin-only DELETE route uses the existing CSRF form contract; there is no force-delete or restore UI. A localized EN/MM dialog names the piece, explains retention and defaults focus to Cancel. Create, Edit, availability and confirmed Delete redirect with one-request, localized success notices. Invalid or cancelled actions do not signal success. Browser checks cover cancellation only; successful mutations and notices are covered by rollback-only tests. See [verification](verification.md).
