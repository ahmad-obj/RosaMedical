# Rosa Medical mobile UI and quotation journey audit

Date: 2026-10-28. Status: audit and design proposal; no interface changes made in this pass.

Implementation plan: [Mobile refinement plan](../superpowers/plans/2026-10-28-mobile-ui-quote-refinement.md).

## Baseline and method

The audited runtime is WordPress at `http://192.168.100.4:18089/`, with theme and core plugin bind mounts from `/home/mmm/.codex/worktrees/03ab/RosaMedical`. Docker publishes 18089 on all interfaces. The older Next.js service is not the subject of this report. Earlier audit documents explicitly marked as using another source baseline are not acceptance evidence for this pass.

Inspected live Chromium DOM, computed styles, accessibility snapshots, hit testing, interactions, and the source responsible for those interactions. No screenshots were taken. Main inspection width was 390 CSS px with mobile/touch emulation; Home was also measured at 320, 360, 430, and 768 px. Inspected Home, About, Products, populated quotation review, Contact, News, a simple product detail, and Arabic Products. This is a targeted mobile audit with additional route sampling, not a visual certification of every product or a physical-device test.

A temporary two-unit product selection exercised quick add, the floating basket, the drawer, and quotation-page rendering. That audit item was removed afterward; the audited LAN basket returned to its original empty state. No quote/contact request was submitted and no WhatsApp link was activated. Actual delivery and physical keyboard/Safari behavior remain untested.

The mechanical Impeccable source detector returned no findings for `mobile-refinements.css` and `quote-selection.js`. That narrow result does not cover the behavioral or layout defects below. The findings come from the live measurements and source tracing.

## Overall judgment

The brand, instrument imagery, catalogue data, and quotation concept provide a sound basis. The mobile implementation currently lacks a consistent sizing model. Local fixes accumulate in competing CSS blocks; featured cards are scaled with `zoom`, shop cards follow another system, and controls shrink along with their containers. The result can be geometrically aligned while still looking cramped and being difficult to operate.

The right approach is a scoped mobile refinement plus a compact redesign of the three About cards. Preserve the established desktop composition. Repair selection and navigation behavior first, then establish one mobile card and typography system, then refine the supporting sections.

### Assessment by dimension

These are scoped judgments, not conformance certifications.

| Dimension | Assessment | Main evidence |
| --- | --- | --- |
| Accessibility | Needs work | Featured quote button renders about 29 px high; footer links 28 px and social controls 36 px high. |
| Responsive layout | Needs work | Home and Products use different card widths; repeated hero overrides; large stacked About cards. Sampled pages had no page-level horizontal overflow at 390 px. |
| Typography | Inconsistent hierarchy | A roughly 27 px procurement heading retains `letter-spacing: -2px`; featured controls are physically scaled below their declared font sizes. |
| Quotation usability | Functional core with significant friction | Clearing quantity immediately restores 1; drawer omits images; empty basket entry is hidden; quote-page quantity occupies a detached full row. |
| Implementation integrity | Needs consolidation | Contradictory breakpoint blocks, full-card `zoom`, fixed JS asset versions, separate overlay controllers. |
| Performance | Not scored | Products renders 212 product wrappers and paginates the visible set. This merits inspection of hidden-image requests, but no performance trace or device benchmark was run. |

## Findings and decisions

Severity: P1 = major interaction/consistency issue; P2 = layout/usability issue; P3 = supporting polish. There is no confirmed total journey blocker in the exercised browser. The reported menu failure remains an open release condition.

### A01 — Restore quote button boundaries while centering its contents [P1, confirmed]

At 390 px, a Home card is about 110 px wide and its quote button is only 77 × 29 px. A Products card is 174 px wide with a 156 × 44 px quote button.

The final rules in `assets/css/mobile-refinements.css` explicitly set featured buttons to `flex: 0 1 auto`, `width: max-content`, `align-self: center`, and automatic inline margins. That shrinks the button boundary. The request was to center the text inside the existing button. The whole featured card also uses `zoom: .66`, shrinking its physical hit target.

Decision: restore the button to the card's full inner action width. Center the label and optional icon as a group with flex alignment. Maintain at least 44 px physical height. Change text alignment independently of width, padding, and boundary size. Remove whole-card zoom when introducing the common compact card style.

### A02 — Products hamburger failure remains unresolved [P1, user reported; not reproduced here]

At 390 px, the current Products menu opened at y=100 with a 221 px drawer and the five expected links. Hit testing inside the open drawer reached the Home link. A trusted DevTools click also opened it after opening and closing Filter & Sort. No console error appeared in that case; one `client-preview.js` script was present.

This evidence does not reproduce the user's failure and does not justify calling it fixed. The earlier server mismatch is insufficient as an explanation for this repeated report.

Investigate cold and cached loads, Home → Products navigation, product-detail → Products, filter/search/quote overlays, interrupted opening, orientation changes, and browser Back. Record click receipt, `aria-expanded`, `hidden`, geometry, hit target, inert ancestors, and scroll locks. Audit overlay stacking: the navigation drawer uses z-index 110 while shop overlays use values up to 99999. Separate controllers can leave a competing layer above the menu. This is a risk evidenced by the code, not a confirmed root cause.

`client-preview.js` is served with `ver=0.1.8`; a changed file can retain the same cache URL. Adopt file modification versions for touched scripts and verify the returned source. Do not introduce a second touch handler that could toggle the menu twice.

### A03 — Home banner should become 70% of its current mobile height [P2, confirmed baseline]

| Width | Current whole hero height | Requested 70% target, rounded |
| --- | ---: | ---: |
| 320 | 393 px | 275 px |
| 360 | 381 px | 267 px |
| 390 | 393 px | 275 px |
| 430 | 409 px | 286 px |
| 768 | 360 px | 252 px |

The current hero starts with image-height padding, retains the paragraph and CTA, and has later rules turning the slides into full-height absolute layers. Reducing only the early image clamp will not reliably reduce the complete banner.

Decision: treat the complete hero as the banner. Remove the specified description on handhelds, compose heading/CTA/dots within the shorter frame, and set a deliberate responsive height derived from these baselines. Allow expansion for enlarged text rather than clipping. Keep each image filling its frame and inspect all four slide focal points. Slide 2 must retain the scissor handle; slide 4's accepted focal treatment is the reference to preserve.

### A04 — Hide the Home hero description and compact the CTA on handhelds [P2, confirmed]

The sentence “Explore Rosa instrument families and contact our team for catalogue and quotation support.” is visible and takes several lines. The CTA uses relatively generous padding.

Decision: hide this paragraph only for handheld presentation. Use a compact intrinsic-width CTA with smaller horizontal padding and 13–14 px label; retain a 44 px hit area. Keep the heading readable. Do not make every website button small as a consequence.

### A05 — Procurement banner has compressed heading typography [P2, confirmed]

At 390 px, “From catalogue reference to a clear quotation request.” is about 26.96 px with 29.66 px line height and **-2 px letter spacing**. The description remains visible. Fixed negative tracking is excessive at this size and matches the reported stuffed appearance.

Decision: hide “Browse instruments by family and share the exact references your procurement team needs.” on handhelds. Keep the eyebrow and main heading. Set the heading around 24–27 px, line height 1.2–1.25, and tracking near -0.02em rather than -2px. Give the heading a measured text width with natural wrapping; avoid a shorter fixed height that clips Arabic or enlarged text.

### A06 — Mobile footer logo and information layout are poorly proportioned [P2, confirmed]

The logo renders at roughly 100 × 18 px. The mobile About column is a 100 px logo plus adjacent description grid. Navigation is split vertically on one side while contact content occupies the other. Links are 28 px high and social controls 36 px high.

Decision: give the actual logo a dedicated full-width brand row, about 145–160 px wide with automatic aspect ratio. Hide the specified “Medical and surgical instruments…” sentence on handhelds. Put navigation in two balanced columns and contact information below at full width. Use 44 px tap areas without large visual pills. Keep desktop description and composition. Confirm the asset itself has acceptable bounds before increasing its box or changing it.

### A07 — Three About cards occupy excessive vertical space [P2, confirmed; scoped redesign]

At 390 px each card is 358 × 300 px, including a 160 px image. Three cards consume about 900 px before gaps. Headings are 22 px, paragraphs about 14.72 px with 24.29 px leading. The imagery and repeated large card structure dominate a modest amount of information.

Decision: redesign this section on handhelds as three compact editorial rows. Each row uses a 56–64 px thumbnail beside a 16–17 px heading and 13.5–14 px body with comfortable 1.45–1.5 leading. Use fine separators and restrained padding; retain all substantive copy. No carousel, forced truncation, or accordion that hides all three messages. Aim for roughly 350–500 px for the group at ordinary phone text sizes, with natural expansion where needed. Desktop cards retain their existing treatment.

### A08 — Floating quote basket disappears when empty [P1, confirmed]

The Home trigger is present in the DOM but `display:none` at zero items because `body:not(.rosa-has-quote-items) ...` explicitly hides it. After adding the audit product, it appeared as a 56 × 56 px button. This is a discoverability problem rather than missing Home markup in the inspected runtime.

Decision: keep a consistent, labeled basket entry on every public page, including Home and the zero state. Show a zero count and a useful empty panel with a Products link. Avoid covering content or form actions; honor safe areas and keyboard visibility. Hide background launchers while another modal owns interaction.

### A09 — Basket reset exists but its completion boundary needs verification [P1, existing behavior]

`quote-request.js` already calls `basket.clear()` after `result.email.sent === true`, and after the prepared WhatsApp link is activated. Failed requests and unconfirmed email delivery retain the basket. Clearing on page navigation would discard an unfinished inquiry.

Decision: define completion as a successful supported submission/handoff, then ensure count, drawer, page list, memory, and persistent storage all reset to zero together. Preserve the basket on validation/network/delivery failure. Use intercepted local responses for success/failure checks; do not send real messages. The WhatsApp flow can confirm link activation, not external delivery. Check that the product/API success semantics are explicit before moving the reset earlier.

### A10 — Clearing quick-add quantity is impossible [P1, reproduced]

`quote-selection.js:636` listens to every `input`, converts an empty string to zero, and immediately writes `1`. In the live dialog, clearing the field and dispatching input returned the value to `1` while confirmation remained enabled.

Decision: preserve a temporary empty draft while editing. Validate on blur and confirmation; disable confirmation and show a nearby message while invalid. Support select-all replacement, paste, and numeric keyboard input. Require a finite positive integer accepted by the server. Apply the same draft/commit behavior to quick add, drawer, product detail, and quote-page quantity controls.

### A11 — Selected-items drawer omits product images [P2, confirmed]

The audit item had `displayImage` in basket state, but the generated drawer row contained zero image elements. `renderDrawer()` builds copy and actions only.

Decision: add a 56 px square media column, use `object-fit:contain`, and keep the product title/SKU alongside it. Place quantity and Remove under the same item copy rather than in a detached strip. Use a neutral fallback for missing/broken images. Reuse the URL validation already present in `quote-request.js` when adding images to the drawer.

### A12 — Quote-request items have a detached quantity row [P2, confirmed]

At 390 px, one item row is about 324 × 140 px. Its image already exists at 58 × 58 px. The quantity input is 68 × 44 px inside an actions container roughly 298 px wide, visually spanning most of the row separately from the item identity.

Decision: use a two-column item layout: image, then title/metadata and directly associated quantity/remove controls. Reduce unnecessary margins while keeping quantity at least 44 px high. Use the same item anatomy in drawer and quote page. Keep lengthy configurations readable and ensure Remove has an item-specific accessible name.

### A13 — Home and Products need the same mobile card system [P1, confirmed]

Home card widths measured about 89, 100, 110, and 123 px at 320, 360, 390, and 430 px. Products uses two 174 px cards at 390 px. Home's smaller physical type is partly produced by zoom rather than typography rules.

Decision: establish shared mobile tokens for card width, padding, image, title, metadata, spacing, and quote action. Use real layout dimensions rather than `zoom`. Initial phone card range: roughly 104–132 px; allow three where the available width supports that range, two on narrow screens. Home can retain its horizontal continuation; Products can wrap into an ordinary grid. Both must use the same card anatomy and equal-height rows. Do not force three cards into 320 px by shrinking controls below a usable size. Set the final count using the full button label and readable title as acceptance constraints.

### A14 — Sort control feels oversized relative to shrunken cards [P2, confirmed proportions]

At 390 px the native sort control is approximately 123 × 44 px with 16 px type. Its physical height is reasonable for touch; its scale feels excessive beside Home's 29 px quote buttons and scaled labels.

Decision: resolve the card scale first. Compact the toolbar and label spacing and size the select to its content. Retain a usable native control; shrinking text below 16 px on iOS may cause focus zoom. Do not solve a hierarchy problem by reducing every control's touch area.

### A15 — Placeholder logo rows remain on Home and About [P2, confirmed; global removal requested]

Both routes render five `[data-rosa-logo-placeholder]` elements. On About at 390 px each occupies roughly 167 × 74 px. The source is `home-proof.php` and the logo portion of `about-proof.php`. Other sampled routes did not render these elements.

Decision: remove the abandoned logo content from the rendering source for both locales and all viewports. Remove the empty parent band and its spacing. Preserve actual proof/evidence content adjacent to the About logo section. Check Elementor widgets and fallback templates so clearing one output path does not leave another.

### A16 — CSS cascade makes fixes unpredictable [P1, confirmed]

`mobile-refinements.css` successively defines a separate image-height Home slide, later forces it to full-frame absolute positioning with `!important`, redefines featured grid counts at several breakpoints, applies zoom, and finally changes button sizing globally within Featured. `shop-amazon-layout.css`, quote CSS, and recovery files add other competing rules.

Decision: consolidate the touched components into one authoritative mobile rule set, using existing brand tokens and a small shared card scale. Remove superseded declarations in those components instead of appending another override. Keep each rule scoped to its component and breakpoint. Avoid a site-wide stylesheet rewrite during this refinement.

### A17 — Development origins and multi-tab state can produce stale baskets [P1, confirmed architecture]

The same browser showed one audit product on the LAN origin and zero on localhost. Both use `rosa_quote_basket_v1`, but localStorage is origin-specific. This is normal browser isolation. Separately, `quote-basket.js` has no storage-event listener to refresh an already-open same-origin tab after another tab changes the basket.

Decision: keep the user on one origin throughout each journey and use one canonical public origin in deployment. Do not claim two development hostnames share a basket. Add guarded same-origin cross-tab state reconciliation. Define the badge as total units and optionally show distinct products in the review summary, so one product at quantity two is not ambiguous.

### A18 — Broad typography reductions need role-based decisions [P2, confirmed examples; broader review required]

Oversizing and undersizing coexist. The procurement heading has excessive negative tracking; About titles are 22 px in repeated cards; Home's declared 14.5 px button type is physically reduced by zoom. Sampled Contact/News headings were 30 px and the simple product heading 28 px without horizontal overflow. Those headings are not automatically defects.

Decision: audit by role, not a universal percentage reduction. Initial mobile hierarchy: page title 28–30 px, section title 22–26 px, repeated-row title 16–17 px, compact product title about 13 px, body 14–15 px, secondary metadata 11–12 px, native text-entry controls 16 px. Recheck actual rendered dimensions, Arabic leading, 200% text, and long labels. Keep hierarchy and sufficient contrast.

## Related conditions to include in implementation

- A sticky quote footer must not hide the final selected row or overlap the keyboard; use a scrolling middle region and safe-area padding.
- Only one overlay should own focus, inert state, and scroll locking at a time. Menus, filters, quick add, basket review, and catalogue downloads need an explicit handoff.
- Successful completion should clear the submitted selection without deleting new unsent additions made while a request is in flight.
- Empty, one-item, many-item, long-title, variable-product, missing-image, removed-product, and stale-basket states need explicit checks.
- Do not replace validated product identities with display labels when unifying cards or review rows.
- Inspect whether hidden paginated product images are fetched before recommending server pagination; the 212-wrapper count alone is not a performance failure.

## What this audit does not establish

The menu's physical-device failure is still open. Chromium click/touch emulation does not certify iOS Safari, Android keyboards, browser chrome, or interrupted touch gestures. Color contrast and screen-reader behavior were not exhaustively measured. Email/WhatsApp delivery was not exercised. Desktop was not given a fresh full visual review; preserving it is an implementation constraint and requires a regression comparison.

## Recommended order

1. Reproduce/instrument the menu and fix quantity editing; lock down completion/reset semantics.
2. Restore quote-button boundaries and implement shared compact mobile cards without zoom.
3. Unify the basket drawer and quote-page rows, including images and reliable empty state.
4. Reduce the Home banner, remove the requested handheld descriptions, and repair procurement typography.
5. Redesign only the three mobile About cards, refine the mobile footer, and remove placeholder logos globally.
6. Verify the complete selection → review → request journey and the responsive/RTL matrix before claiming completion.

The implementation plan supplies the tasks and acceptance gates for this order.
