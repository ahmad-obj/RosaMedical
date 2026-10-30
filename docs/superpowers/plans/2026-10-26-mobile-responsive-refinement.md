# Rosa Medical Mobile Responsive Refinement Implementation Plan

> **Superseded pending source correction.** The owner confirmed the preceding audit targeted an older worktree. The mobile objective remains authorized, but implementation details must be checked against the latest source at /home/mmm/Projects/RosaMedical. Do not continue applying this plan's component-specific changes to the older copy or transfer them blindly.

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox syntax for tracking.

**Goal:** Fit existing Rosa Medical components/workflows to phones and touch tablets while preserving the accepted pointer-desktop presentation.

**Architecture:** Add a scoped shared responsive stylesheet for shell sizing, tokens, and fallback coverage. Change page-specific responsive rules in their existing stylesheets, accounting for late finalization/RTL overrides. Retain existing WordPress/Elementor widgets; limit behavior changes to those in the audit.

**Tech Stack:** WordPress/PHP, existing Elementor/WooCommerce presentation, CSS Grid/Flexbox/media queries, vanilla JavaScript, Playwright.

**Spec:** [Audit and proposed design](../../review/2026-10-26-mobile-responsive-audit.md).

**Status:** Proposed for review. This request authorizes analysis/planning; implementation has not begun.

## Global Constraints

- Preserve components, factual content, SKU/configuration identity, URLs, basket state, language switching, catalogue behavior, and desktop physical-left News navigation.
- Freeze pointer-desktop at 1024/1280/1366/1440px. Changes at 1024px or wider require a verified touch condition.
- Phone rules below 768px; tablet rules below 1024px; explicitly handle short landscape touch screens.
- Project touch target: 44×44px for standalone controls/clickable rows. Editable field text: 16px.
- Instruments and announcement images remain contained and whole. Retain intentional hero focal positioning.
- Content must grow for text enlargement and translation. No whole-page scaling, disabled zoom, or clipping/hidden overflow that conceals a layout failure.
- Keep all features. Phone News disclosure may start closed. Touch floating quote review may be hidden at zero because header access remains.
- No migrations, backend pagination, replacement components, external messages, dependencies, commits, deployments, or legacy-page deletion/redirection.
- Preserve pre-existing uncommitted work. Do not reseed/reset the foundation database.

## Review Focus

1. Long EN/AR labels, SKU strings, and 132-option selectors remain accessible without squeezing controls.
2. Real text enlargement to 200% preserves operation; root-overflow checks do not conceal internal clipping.
3. Wide/landscape touch devices remain usable while pointer laptops retain their baseline.
4. Open drawers survive resizing/keyboard changes/interrupted gestures with reachable close controls and restored scrolling.
5. Empty/populated quotation state and optional announcement media/downloads avoid holes, obstruction, and lost state.

These cases are assigned to tasks below. Report physical keyboard/safe-area evidence separately from Chromium emulation.

## Files and cascade

Theme paths are relative to wordpress/wp-content/themes/rosa-medical-child/.

- Create assets/css/responsive-shell.css: common responsive variables, header, CTA/footer, fallback shell, safe-area spacing. All visual rules are under phone/tablet/touch conditions.
- Modify functions.php: enqueue the shared stylesheet after existing theme/RTL/finalization styles, including fallbacks. Version new/changed assets from their files so stale caches do not hide changes.
- Keep surface rules in existing owners: home-visual-restoration.css; finalization-batch-one.css; about-live-visual-recovery.css; shop-amazon-layout.css; shop-live-visual-recovery.css; product-detail-live-visual-recovery.css; news-live-visual-recovery.css; contact-live-visual-recovery.css; quote-request.css; quote-selection.css.
- Small behavior changes: home-visual-restoration.js for touch; quote-selection.js for responsive count visibility; new assets/js/news-responsive.js for disclosure state only.
- Create wordpress/scripts/tests/mobile-responsive-layout.test.mjs and mobile-responsive-interactions.test.mjs. Follow existing browser discovery/launch conventions; extend these tests task by task.
- Update wordpress/scripts/tests/news-reader-sidebar.test.mjs when its initially-open phone expectation changes.
- Update audit/evidence with before/after measurements at completion.

Check the computed cascade before adding a rule. Do not place a fix where a later finalization/RTL selector immediately cancels it.

## Task 1: Shared shell and desktop baseline

**Files:** create responsive-shell.css and mobile-responsive-layout.test.mjs; modify functions.php, quote-selection.css, quote-selection.js.

**Consumes:** current runtime, route inventory, existing quote state/header/drawers.

**Produces:** CSS variables --rosa-mobile-gutter, --rosa-mobile-section-space, --rosa-mobile-card-gap; final responsive-shell style handle; stable phone/fallback shell; count-aware touch review visibility.

- [ ] Capture pointer-desktop baselines at 1024/1280/1366/1440 for Home/About/Contact/Shop/product/News/reader/Quote. Make slide index and basket state deterministic.
- [ ] Add failing 320px EN/AR assertions: brand width at least 80px, 44px header hit areas, no squeezed/overlapping actions. Add a 390px fallback assertion: 404 heading within the first viewport.
- [ ] Add touch quote-state assertions: floating review absent at zero, visible with items, header quotation access in both states. Record/preserve existing pointer-desktop behavior.
- [ ] Enqueue scoped shell CSS last. Implement brand minimum, narrowest quote-label adaptation, gutters, compact CTA/footer, safe-area offsets, and mobile fallback shell. Retain all footer links/groups.
- [ ] Derive floating visibility from the existing basket state and responsive condition; resynchronize on resize. Reserve bottom room while visible; preserve drawer close/focus/scroll restoration.
- [ ] Run new cases and compare frozen pointer-desktop geometry/screenshots before proceeding.

## Task 2: Reusable cards, Shop, category/search states

**Files:** shop-amazon-layout.css, shop-live-visual-recovery.css, quote-selection.css; extend the two mobile tests.

**Consumes:** shared variables; current cards/filter/sort/search controls and endpoint.

**Produces:** compact reusable cards, shorter Shop banner, usable touch controls, viewport-bounded suggestions.

- [ ] Add failing fixture cases for first product around y≤500px at 390px, typical natural card height around 300–360px, 768px tablet column use, 44px steppers/sort/filter labels, and 16px search/quantity text.
- [ ] Cover simple/variable/long-title cards; assert reference text remains accessible and labels do not overlap. At 320px remove nested insets first. Allow one column if enlarged text makes two columns unusable.
- [ ] Compact existing hero/search, toolbar, media frames, card padding/metadata. Preserve contained instruments and existing controls. Use three tablet columns at 768/820 where controls fit.
- [ ] Increase the clickable filter-label and stepper areas, retaining modal semantics, counts, selection, sorting, and history.
- [ ] Add live and intercepted long autocomplete results. Size the list to available viewport space, keep internal scrolling and touch/keyboard selection, and cover 844×390 landscape.
- [ ] Run populated/empty/category/filter-history/card cases, recheck Home's shared cards, and compare desktop.

## Task 3: Home/About composition and touch hero

**Files:** home-visual-restoration.css, finalization-batch-one.css, about-live-visual-recovery.css, home-visual-restoration.js; extend mobile tests.

**Consumes:** shared variables/cards; existing hero slides/family rail.

**Produces:** naturally sized marketing sections and reliable touch carousel.

- [ ] Add normal-content hero assertions around 360–420px on phones and 360–460px on tablets. Enlarged/long text may expand. Require headline, CTA, and dots not to overlap.
- [ ] Replace narrow fixed heights and redundant 56–72px section padding in introductions, featured/benefits, About cards/evidence/features with the 24–36px phone / 32–48px tablet rhythm. Retain all current sections, imagery, statistics, and CTAs.
- [ ] Rebalance tablet image/text pairs and grids while preserving logical reading order and focal positions.
- [ ] Add synthesized EN/AR horizontal drags requiring a slide-index change. Require vertical swipes to scroll, and an interrupted drag followed by another gesture/dot tap to work.
- [ ] Correct touch-action/capture/cancel/lost-capture ownership while retaining vertical panning and pinch zoom. Preserve pointer-desktop carousel behavior and native EN/AR family-rail scrolling.
- [ ] Inspect all slides, text enlargement, and breakpoint edges; compare desktop before proceeding.

## Task 4: Product details

**Files:** product-detail-live-visual-recovery.css; quote-selection.css responsive controls; extend mobile tests.

**Consumes:** existing gallery/summary widgets, native configuration selector, Add to Quote identity/state.

**Produces:** earlier product heading and quotation access, smaller phone media, useful tablet split.

- [ ] Add normal-fixture targets: heading begins around y≤450px and Add to Quote around y≤900px at 390px. These are review targets, not clipping constraints.
- [ ] Cover simple, nine-option, 132-option, long-name, optional-copy, EN, and AR products. Require full image containment and accessible title/reference/selector/quantity/action.
- [ ] Reduce phone gallery to approximately 192–224px; compact summary gaps/metadata. Use a gallery/summary split at suitable 768/820px widths, falling back to stacking when either pane cannot fit.
- [ ] Keep select/input text 16px and controls at least 44px. Preserve every native option and SKU/variation identity.
- [ ] Touch-select a non-default configuration/quantity, add it, and verify the same identity/quantity on review. Cover long option text and 200% enlargement.
- [ ] Repeat all 212 product URLs in both languages and compare desktop product captures.

## Task 5: News overview and reader

**Files:** news-live-visual-recovery.css; new assets/js/news-responsive.js; functions.php; updated news-reader-sidebar.test.mjs; extend mobile tests.

**Consumes:** current archive/article/sidebar/disclosure, images/downloads, bilingual story URLs.

**Produces:** compact announcement presentation with article content earlier on phones.

- [ ] Add normal-phone cases for a compact latest feature and reader heading by approximately y=340px with the picker closed. Retain all stories and whole images.
- [ ] Reduce feature padding/headline/media frame/archive gaps. Keep summary-before-image order, date/read link, and earlier cards.
- [ ] Initialize native disclosure closed on phones and open/visible in desktop list mode. Respect manual choices within a mode; resynchronize when modes change. Preserve a usable no-JavaScript disclosure.
- [ ] Replace the old initially-open phone expectation with tap/keyboard expansion, current-story state, selection/navigation, Back, and same-story language switching checks.
- [ ] Cover no-image, text-only, long-copy, and download states using intercepted or reversible cleaned-up fixtures. Check tablet article width, enlarged text, and the physical-left desktop list.
- [ ] Run existing News archive/reader checks with the changed mobile expectation and compare desktop captures.

## Task 6: Contact and quotation forms/review

**Files:** contact-live-visual-recovery.css, quote-request.css, responsive-shell.css CTA rules; extend mobile tests.

**Consumes:** existing Contact channels/form and quotation review/form state.

**Produces:** compact readable form pages using tablet space and remaining usable with a keyboard.

- [ ] Add 16px editable-text and 44px standalone contact-link assertions. Exclude honeypots from visible-control measurements.
- [ ] Reduce the phone Contact banner to approximately 128–176px and compact channel rows/card padding so the message form starts earlier. Retain address/contact methods.
- [ ] Compact quote rows/page gaps. Keep phone fields in one column; pair fields on tablets where readable. Split review/form only if each pane has at least 320px usable width.
- [ ] Cover empty/one/multiple-item, long-configuration, unavailable-item feedback, quantity/remove, both languages, and orientation changes with the quote drawer open.
- [ ] Use intercepted responses for validation/failure/confirmation layouts. Send no messages and modify no catalogue data.
- [ ] Verify focused fields and drawer/submit controls with real iOS/Android keyboards and safe areas. Record unavailable physical-device coverage explicitly.

## Task 7: Whole-site verification and handoff

**Files:** new mobile tests, relevant existing expectations, audit/evidence.

**Consumes:** all completed tasks, unchanged fixture content, desktop baseline.

**Produces:** measured responsive improvement with desktop preservation evidence.

- [ ] Run the two new mobile tests against localhost:8088 using the available browser/dependency setup. Follow the same executable override convention across tests; do not install duplicate dependencies.

    node wordpress/scripts/tests/mobile-responsive-layout.test.mjs http://localhost:8088/
    node wordpress/scripts/tests/mobile-responsive-interactions.test.mjs http://localhost:8088/

- [ ] Run existing news-layout-samples, updated news-reader-sidebar, and relevant shop-filter/search/quotation tests.
- [ ] Lint changed PHP and check changed JavaScript syntax. Run the Impeccable detector once over changed UI files and verify findings in context.
- [ ] Repeat the 631-case audit/sweep, adding 360px, wide touch-tablet, short landscape, and breakpoint edges. Inspect local clipping, touch targets, media, and scrolling as well as root overflow.
- [ ] Compare frozen pointer-desktop screenshots/geometry and inspect full phone/tablet pages. Resolve material desktop differences.
- [ ] Record physical-device results separately from emulation, including any checks that remain outstanding.
- [ ] Update before/after measurements and verification report. Stop the local Compose stack unless asked to leave the preview running.

## Proposed execution and handoff

Implement shared shell and catalogue first, then the remaining page groups, then whole-site verification. Native in-session execution is recommended because the CSS layers share selectors and need consistent cascade decisions.

The plan is ready for owner review. It does not itself authorize implementation.
