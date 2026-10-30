# Rosa Medical Mobile UI and Quote Refinement Implementation Plan

> **For agentic workers:** Use `superpowers:executing-plans` to implement this plan task by task in the current worktree. Execution and any independent review must respect the session's agent authorization rules. Steps use checkboxes for tracking.

**Execution status:** Implemented and verified on 2026-10-28. See [completion report](../../review/2026-10-28-mobile-ui-completion.md) for measured results, screenshot evidence, design rulings and remaining device-validation limits.

**Goal:** Make the handheld catalogue and quotation journey compact, readable, and reliable while preserving the established desktop presentation.

**Architecture:** Keep the current WordPress child theme, core plugin, and `RosaQuoteBasket` identity model. Consolidate the mobile CSS for touched components; give Home and Products shared card dimensions and give both review surfaces shared item anatomy. Separate draft quantity editing from committed basket state and coordinate overlays through explicit state transitions.

**Tech stack:** WordPress, WooCommerce catalogue records, custom Elementor widgets, PHP templates, vanilla JavaScript, CSS, Chromium DevTools and existing focused test tooling.

**Spec:** [Detailed audit and design decisions](../../review/2026-10-28-mobile-ui-ux-audit.md). Read it before implementation; A01–A18 are acceptance requirements, including evidence limitations.

## Global constraints

- Work only in `/home/mmm/.codex/worktrees/03ab/RosaMedical`; serve the current theme/plugin on 18089 and retain LAN access.
- Desktop is almost final. Mobile adaptations must be scoped; global placeholder-logo removal is explicitly requested.
- The owner subsequently authorized final screenshots. Use screenshot inspection alongside DOM geometry, accessibility snapshots, interaction checks and network evidence; state the limits of emulation.
- Do not push to GitHub. Preserve unrelated existing edits and persistent catalogue/database data.
- Do not send real email, WhatsApp, or contact messages during verification.
- Restore quote button boundaries; center the text inside them.
- Keep canonical product/variation/SKU identities, both locales, and valid quantities intact.
- No universal font-size reduction, whole-card CSS zoom, clipped copy, invented claims, or inaccessible small hit areas.
- This audit-stage plan has been executed under the owner’s subsequent authorization. The completion report records the delivered result and evidence limits.

## Review focus

1. Navigation can fail after another overlay has owned focus or scroll lock; exercise transitions and inspect the receiving element.
2. Quantity can be temporarily empty while typing; invalid draft state must not mutate the stored basket or silently become one.
3. A successful request must clear the submitted basket, while a failure or interrupted handoff preserves it; additions made during an in-flight request must survive.
4. Localhost and LAN origins have different browser storage; verify same-origin navigation and same-origin tab synchronization separately.
5. Compact cards, long titles/configurations, Arabic, and enlarged text must retain complete actions and physical touch targets.

## Task 1 — Establish reproducible menu failure and asset freshness

**Owns:** A02, navigation portions of A16; review focus 1.

**Files:**

- `wordpress/wp-content/themes/rosa-medical-child/assets/js/client-preview.js`
- `wordpress/wp-content/themes/rosa-medical-child/assets/js/shop-filters-autocomplete.js`
- `wordpress/wp-content/themes/rosa-medical-child/assets/js/quote-selection.js`
- `wordpress/wp-content/themes/rosa-medical-child/header.php`
- `wordpress/wp-content/themes/rosa-medical-child/functions.php`
- Menu/filter rules in `assets/css/mobile-refinements.css` and `assets/css/shop-amazon-layout.css`.

**Interface:** Existing data attributes and `aria-expanded` remain the menu interface. Introduce a shared overlay-open notification only if competing active overlays are demonstrated; consumers must close their own layer and restore owned state exactly once.

- [x] Record baseline runtime mounts and response sources. Confirm the site's served JS matches this worktree; use modification-time query versions for scripts changed in this task.
- [x] Exercise direct Products load; Home → Products; detail → Products; Back; cached reload; filter close → menu; quick-add close → menu; basket close → menu; search open → menu; rotation and interrupted open/close. Cover 320/390/430/768 and EN/AR.
- [x] For each attempt collect click receipt, expanded state, drawer hidden state/rect, elementFromPoint result, inert ancestors, body/root overflow, and active competing panels. Do not substitute `HTMLElement.click()` for every interaction; include trusted browser clicks.
- [x] Add a focused regression for the observed failure sequence before changing its controller. If it remains unrepeatable, retain an explicit unresolved finding and gather physical-device/cache evidence; do not label it fixed.
- [x] Fix the demonstrated source: stale script, event wiring, stale overlay, geometry, or focus/scroll ownership. Use one activation path. Never combine a new touch listener with an existing click toggle without preventing duplicate activation.
- [x] Verify visible links are hit-testable, navigation works, closing restores focus, Escape works, and the closed layer releases inert/scroll state.

**Done when:** The reproduced sequence passes and normal navigation works across the matrix. An unreproduced user report stays open rather than becoming a false completion claim.

## Task 2 — Make quantity editing and basket lifecycle reliable

**Owns:** A09, A10, A17; review focus 2–4.

**Files:**

- `assets/js/quote-basket.js`
- `assets/js/quote-selection.js`
- `assets/js/quote-request.js`
- Inspect `inc/quote-request.php` for actual response/completion semantics; alter only if client and server success definitions disagree.
- Existing focused quote-selection, drawer-persistence, and submission tests under `wordpress/scripts/tests/`.

**Interface:** `RosaQuoteBasket.getState/add/setQuantity/remove/clear` retain identity compatibility. Temporary input drafts live in controls, not in persisted basket items. A completion handler consumes the submitted snapshot and confirmed channel result.

- [x] Add focused behavioral coverage for input sequence `1 → empty → 2`, select-all replacement, paste, zero, negative, decimal, excessive/unsafe number, and blur. Cover quick add, drawer, product detail, and quote page.
- [x] Remove the quick field's eager `input` reset. Read the raw string before numeric conversion; preserve `''` while editing. Validate a positive safe integer at commit, communicate invalid state, and disable the committing action while invalid.
- [x] Keep stored quantities unchanged until a valid commit. Provide the same behavior on all quantity controls, with explicit labels and integer keyboard hints.
- [x] Verify reset through intercepted local response cases: confirmed email success; failure; accepted-but-unconfirmed email with prepared WhatsApp; WhatsApp link activation; canceled/blocked handoff. Prevent network delivery during these checks.
- [x] Confirm normal completed submission yields zero in the persistent store, badge, drawer, and page. Failure leaves items available. Do not clear merely because the user visits the request page.
- [x] Reconcile same-origin storage events without write loops. Check two tabs adding/changing/removing items and a completion arriving while another tab has new additions.
- [x] Preserve unsent additions made after submission began by comparing the completed request snapshot with current state; never blindly delete unrelated new lines.
- [x] Confirm all generated internal links retain the current origin; document that the LAN and localhost development baskets are independent.

**Done when:** Ordinary editing feels native, a completed request resets to zero, failed requests retain items, and same-origin tabs converge without losing new selections.

## Task 3 — Restore quote buttons and unify compact catalogue cards

**Owns:** A01, A13, A14, card-related A16/A18; review focus 5.

**Files:**

- `assets/css/mobile-refinements.css`
- `assets/css/shop-amazon-layout.css`
- `template-parts/client-preview/product-card.php`
- `template-parts/client-preview/shop-page.php` only for toolbar semantics/markup if required.

**Interface:** Home and Shop use the same mobile card tokens and existing quick-add attributes. Cards continue to pass canonical identity, name, image and configuration information to Task 2's flow.

- [x] Capture physical card/button/title/media dimensions before edits at 320/360/390/430/768. Include long names and variable products.
- [x] Remove featured `width:max-content`, non-growing flex, and automatic margins that shrink quote button boundaries. Restore full inner-card action width and center its content using `align-items:center; justify-content:center; text-align:center`.
- [x] Replace featured `zoom:.66` with explicit shared mobile card tokens. Initial phone widths: 104–132 px, title about 13 px, metadata 11–12 px, compact image frame, 6–8 px padding, 8 px gaps. Measure the label before finalizing the lower width limit.
- [x] Let available width select the count: generally two at 320, three where the label and title fit at 360–430, with a graceful fallback rather than overflowing. Keep Home's horizontal continuation and Shop's wrapping grid. Confirm final count from usable width and real text.
- [x] Keep cards equal height within rows and action baselines aligned. Preserve image `contain` fitting so instrument silhouettes are complete. Avoid fixed title heights that clip Arabic; use a consistent reserved area that can expand.
- [x] Keep the button physically at least 44 px high after layout. If the decorative plus prevents the label fitting, hide that decorative icon on narrow cards rather than shrinking the action box.
- [x] Compact the sort toolbar's margins and width. Keep the native control's 44 px height and avoid iOS focus zoom; first correct its scale relative to the cards.
- [x] Delete superseded rules for the touched components and verify computed styles have one clear source at each breakpoint.

**Done when:** Home and Products have matching mobile card anatomy, legible real-sized type, full-width centered quote actions, equal rows, and no horizontal page overflow. Desktop dimensions remain at baseline.

## Task 4 — Make the basket entry and selected-item review consistent

**Owns:** A08, A11, A12; shared state from Task 2 and identity/image payloads from Task 3.

**Files:**

- `assets/js/quote-selection.js`
- `assets/js/quote-request.js`
- `assets/css/quote-selection.css`
- `assets/css/quote-request.css`
- `assets/css/mobile-refinements.css`
- `page-templates/quote-request.php` if a semantic container change is needed.

**Interface:** Both renderers consume basket items with optional `displayImage` and metadata. Share the existing URL-safety policy and a consistent empty/image-failure fallback. Preserve item-specific labels and identity data attributes.

- [x] Render a stable mobile basket entry with zero count on Home and every public page. Empty state contains a clear Products action. Ensure the launcher is suspended beneath active modal layers.
- [x] Add a 56 px image slot to drawer rows; use safe URLs and `object-fit:contain`, with a neutral failure fallback.
- [x] Apply common row anatomy: image column, copy column, quantity and Remove immediately beneath the copy. On the quote page keep its existing images and move the detached full-width action strip into that item composition.
- [x] Use 14–15 px item titles, 12 px metadata, compact 10–12 px padding, and 44 px controls. Let long configurations expand naturally.
- [x] Give the drawer a stable header, scrollable list, and reachable request action. Add safe-area and software-keyboard space so the final item can be edited and removed.
- [x] Verify empty/one/many/long-title/variable/missing-image states, quantity updates, Remove, close/reopen, navigation to the quote page and Back. The selected product and quantity must match on both surfaces.

**Done when:** Review rows look and behave as the same component, images identify items, quantity is visually attached to its item, and the basket remains discoverable at zero.

## Task 5 — Shorten handheld banners and repair typography

**Owns:** A03–A05 and relevant A18.

**Files:**

- `assets/css/mobile-refinements.css`
- `assets/css/home-visual-restoration.css`
- `template-parts/client-preview/latest-home-hero.php`
- `template-parts/client-preview/home-feature.php`
- `assets/js/home-visual-restoration.js` only if geometry/state depends on the current CSS model.

**Interface:** Existing slide indexes, active state, focal variables and carousel controls remain intact. Handheld-only paragraph hiding must not remove the desktop copy or accessible heading/CTA.

- [x] Use the audit's whole-hero baselines: 320→275 px, 360→267 px, 390→275 px, 430→286 px, 768→252 px as approximate 70% ordinary-text targets. Interpolate cleanly between widths; permit growth at enlarged text settings.
- [x] Hide the exact Home hero description on handhelds and reduce the CTA's visual padding. Keep a 44 px touch area and readable label.
- [x] Replace the accumulated image-height padding/full-frame overrides with one deliberate mobile composition. Keep images covering their frames with no blank bands.
- [x] Check all four slide sources/focal positions at narrow portrait, wider portrait and handheld landscape. Specifically inspect slide 2 scissor handle visibility. Keep slide 4's accepted framing.
- [x] Hide the procurement paragraph on handhelds. Adjust its heading to roughly 24–27 px with 1.2–1.25 leading and near -0.02em tracking; remove the fixed -2px mobile tracking.
- [x] Inspect text bounds, CTA/dot overlap and image box coverage in EN/AR, ordinary text and enlarged text. Check slide changes do not shift the surrounding page.

**Done when:** Ordinary handheld hero height is close to 70% of baseline, requested paragraphs are absent there, typography is open and readable, and every image fills its frame with the instrument focal content retained.

## Task 6 — Redesign compact mobile About rows and refine the footer

**Owns:** A06, A07, footer portions of A18.

**Files:**

- `template-parts/client-preview/about-cards.php`
- `footer.php`
- `assets/css/mobile-refinements.css`
- Relevant About/footer rules in `assets/css/live-visual-recovery.css` only to remove conflicts scoped to touched components.

**Interface:** Existing translated copy, actual logo asset, contact data, and link destinations remain authoritative. Only the three About cards receive a new handheld composition.

- [x] Convert the three About cards on handhelds to compact rows with a 56–64 px thumbnail, 16–17 px title and 13.5–14 px full body copy. Use separators or a restrained border instead of tall image cards.
- [x] Aim for a 350–500 px group at normal phone settings, without hard clipping or hiding copy. Recheck Arabic and 320 px separately.
- [x] Put the footer logo on its own brand row at about 145–160 px wide, with automatic aspect ratio. Check its source bounds and loading; do not stretch the image.
- [x] Hide the specified footer description on handhelds. Arrange navigation into two columns, then full-width contact information and social links. Give links 44 px hit areas with compact visible text.
- [x] Verify long email/address wrapping, RTL order, social labels, and enlarged text. Keep the desktop footer description and three-card design.

**Done when:** The About group takes substantially less vertical space, the logo is clearly visible, and the footer has a coherent scan order and operable touch targets.

## Task 7 — Remove abandoned logo placeholders globally

**Owns:** A15.

**Files:**

- `template-parts/client-preview/home-proof.php`
- Logo-band section in `template-parts/client-preview/about-proof.php`
- Relevant widget/render routing in `src/Elementor/Widgets/HomeWidgets.php` and `AboutWidgets.php` only if required.
- Dead placeholder-only rules in `assets/css/finalization-batch-one.css` and mobile CSS.

- [x] Trace both fallback-template and Elementor-widget output paths.
- [x] Remove the placeholder row/band at source; preserve adjacent actual About evidence content. Do not leave empty section padding or an empty landmark.
- [x] Clear only affected Elementor render caches when saved page output masks the template change.
- [x] Verify no `[data-rosa-logo-placeholder]`, “Logo 1–5”, translated equivalent, or empty parent band remains on Home/About and sampled public routes in either language or desktop/mobile viewports.

**Done when:** The abandoned placeholder section is absent everywhere it was rendered, including desktop.

## Task 8 — Complete the responsive journey verification

**Owns:** Acceptance of all audit requirements and related conditions.

- [x] Run focused behavioral checks for the menu, quantity drafts, persisted basket changes and intercepted completion responses. Reuse current test infrastructure rather than broad unrelated tests.
- [x] Inspect 320, 360, 390, 430, 768, 834 and touch landscape; compare 1280/1440 desktop baselines. Include EN/AR and enlarged text.
- [x] Complete Home quick add → edit quantity → review drawer → quote page → intercepted success → zero count; repeat with failed/unconfirmed response retaining the selection.
- [x] Check filter/search/catalogue/quote/menu transitions and same-origin tab updates. Keep the user-reported menu condition open if it cannot be demonstrated as corrected.
- [x] Confirm physical button size, label centering, card row equality, no page overflow, no blank image bands, no missing placeholders' residual gaps, keyboard reachability and focus restoration.
- [x] Inspect hidden product image loading before deciding on a separate performance change. Do not add unrelated pagination architecture to this UI pass without evidence.
- [x] Remove disposable audit selections and restore the browser state. Verify only the intended WordPress service owns 18089, 8088 is unused, and LAN assets retain the LAN host.
- [x] Write a completion report with measured results, known limits, changed files and unresolved issues. Make no physical-device or delivery claims from emulation alone.

## Self-review

All A01–A18 findings have an owning task. The menu failure is explicitly open rather than assumed resolved. Existing successful-reset code is preserved until controlled checks justify a change. Button boundaries, image presence, origin isolation, cross-tab state, empty input drafts, RTL and desktop protection each have explicit acceptance checks. No application implementation is included in this audit-stage change.
