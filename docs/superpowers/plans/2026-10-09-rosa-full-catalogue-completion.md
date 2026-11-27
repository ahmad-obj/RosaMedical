# Rosa Medical Full Catalogue and Product-Image Completion Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:executing-plans` or `superpowers:subagent-driven-development` to implement this plan task-by-task. Use checkbox (`- [ ]`) syntax to track work. Do not begin implementation until the owner approves this plan and selects an execution approach.

**Goal:** Make the public Products catalogue a faithful, complete, correctly named and accurately illustrated representation of every sellable instrument/configuration in Rosa Medical’s five supplied family PDFs, without regressing the existing WooCommerce catalogue, quotation flow, search, filters, or bilingual responsive UI.

**Architecture:** The five checked family PDFs are the source evidence; `wordpress/data/canonical-catalogue.json` is the version-controlled migration/reference dataset; WooCommerce remains the live product, variation, SKU, and product-media source of truth. Add a test/review-only page-level audit manifest so every PDF reference has an explicit disposition and provenance, but do not create a second runtime catalogue. Import additions and corrections through the existing safe, idempotent importer. Preserve existing product identities, quotation-only behavior, and customer data; reconcile duplicates through an explicit mapping and non-destructive migration.

**Tech Stack:** WordPress, WooCommerce, PHP, existing Rosa Medical Core importer, canonical JSON, local PDF text/raster/OCR tooling, existing PHP/MJS/Playwright-style test scripts, and the live local WordPress environment.

**Design references:** [Canonical catalogue source-of-truth design](../specs/2026-08-07-canonical-catalogue-source-of-truth-design.md), [WordPress dynamic catalogue design](../specs/2026-09-26-rosa-wordpress-dynamic-catalogue-design.md), [Amazon-style Shop specification](../specs/2026-09-27-amazon-style-shop-filters-catalogue-design.md), and [Complete image QA design](../specs/2026-09-15-complete-image-qa-and-correction-design.md). The current WordPress/WooCommerce implementation and the owner’s latest direction take precedence over older Supabase or stale UI details in those documents.

## Initial audit baseline (provisional; superseded by the dated continuation below)

- The five PDFs in `apps/web/public/media/catalogues/pdf/` match the PDFs attached to the current local WordPress site by SHA-256. Current physical page counts are Knives 15, Scissors 11, Punches 31, Chisels 21, Cutters 13; these include cover/non-product pages and do not imply that every page has been text-extracted or manually reviewed.
- The canonical dataset and Rosa Medical Core plugin copy are byte-identical and currently define 111 logical products: Knives 22, Scissors 40, Punches 15, Chisels 20, Cutters 14.
- The local WooCommerce site currently has 112 published parent products and 280 variations. Every currently configured canonical reference is represented in WooCommerce, but this does **not** establish full PDF coverage.
- Initial partial PDF scans indicate roughly 342–344 or more reference/configuration omissions, depending on which supported code patterns are counted. This is not a validated lower bound: the scans do not cover all image-only pages, complex blade labels, repeated printed codes, or every code format. Task 2 must establish the count from a page-reviewed inventory; do not use this estimate as an acceptance number.
- Known examples for reconciliation include absent references `45-6007`–`45-6014` (Knives), `38-2601`/`2602`/`2603`/`2604`, `38-2701`/`2702`/`2711`/`2712` (Punches), `36-7241`/`7242` and `36-7301`–`7303`/`36-7311`–`7313` (Chisels), and several Cutters references including `SC-02T`, `SC-03T`, `SC-06T`, `SC-11T`, `SC-13T`, `SC-205T`, and `SC-212T`. The complete audit must discover and reconcile all remaining codes, not just these examples.
- Known record defects include a crossed Scissors page-1 block: the printed Iris entries are `04/05/06-0800`, `0810`, `0802`, `0812` (9.5/11.5 cm), while the printed Stevens entries are `04/05/06-0901` and `0911` (10.5 cm). The flattened text extraction interleaves the blocks; direct visual PDF inspection is authoritative. Existing Woo product ID 11 (“Stevens Scissors — Regular”) has no canonical identity/image but its title and `04-0901`/`04-0911` references match the source. A duplicate Knife record maps `18-0644` to “Scalpel Handle No. 3” even though the source identifies one Round Scalpel Handle — Straight; the true No. 3 already has `18-0103`/`18-0103S`. At least 31 existing canonical image assignments are graded `acceptable-similar`, including curved/directional shapes; all existing images require review, not just missing image slots.

Current continuation snapshot (2026-10-11): the page-reviewed slice now covers 26 complete product pages and 499 exact references. There are 57 product pages still unreviewed and three Knives pages with 89 references held pending reliable identity/image evidence, for 60 outstanding page-review issues total. The canonical dataset contains 198 logical products and 616 references/configurations; the current live WooCommerce database has 198 published canonical parents and 528 published variations. This is still partial catalogue coverage, not an all-PDF completion claim. See Task 2, Task 5, and the image-approval ledger for the current evidence and blockers.

## Global constraints

- Work only in the current Rosa Medical repository and current active branch/state. Do not jump to `main`, reset, clean, overwrite, or discard the already-dirty worktree. Inspect `git status`, branch, and recent commits before implementation.
- The owner has asked not to commit changes or produce an upload ZIP/SQL package unless explicitly requested. This plan creates no package, performs no deploy, and authorizes no commits.
- Keep WooCommerce and its current importer as runtime truth. The audit manifest is evidence/test input only; it must not become a parallel runtime catalogue.
- No invented products, product names, dimensions, instrument geometry, Arabic translations, business claims, partner affiliations, or public prices. A label not verifiable from the PDF or another owner-approved source remains flagged for owner review; do not guess.
- A PDF reference may be a variation/configuration of one instrument or a distinct product. Decide from the printed name, geometry, and stated attributes; do not group solely because codes share a prefix. Keep exact variation SKUs searchable and selectable.
- Use only accurate product imagery: client-supplied catalogue imagery/crops or separately owner-approved source media. Do not generate or substitute fake instrument photos. Do not publish an unrelated or merely similar image as an exact representation. If a faithful image cannot be sourced, keep the item out of public release pending an owner-approved resolution rather than silently showing a wrong image.
- Never delete product posts, attachments, variations, or quotation-relevant identity automatically to tidy counts. Produce a dry-run reconciliation and explicitly preserve old IDs, SKU aliases, URLs where relevant, and persisted quote-line readability before any archive/merge.
- Preserve quotation-only behavior (`Price on request`); never add checkout/payment behavior or public prices.
- Keep English/Arabic copy and RTL behavior correct. Use a verified Arabic product label only when sourced/reviewed; otherwise follow the approved fallback behavior and flag it, not machine-invented Arabic.
- Use test-first changes for executable defects: reproduce with a focused failing regression, implement the smallest root-cause fix, rerun focused and adjacent tests, then inspect the live browser.

## Acceptance gates

The work is complete only when all of these are true:

1. Every PDF page has a recorded disposition (product entries, cover, contents, blank, or other explained page), and every legible catalogue reference on product pages maps to a canonical product/configuration or to a reviewed, documented exception. OCR uncertainty is not counted as “covered.”
2. The final PDF-reference set and the canonical product/configuration reference set reconcile exactly, accounting only for explicit reviewed exceptions. Every discrepancy is explained; no “we probably got them all” acceptance.
3. Every published product has a correct name, family, primary reference, configuration list, and appropriate image. Every product image is visually compared with its source page and logged as exact/approved; no missing, generic fallback, unrelated, or unreviewed `acceptable-similar` image remains on a public product card.
4. WooCommerce import is repeatable and non-destructive. A second import creates no duplicate products, variations, or media attachments; the current local database renders the corrected complete catalogue.
5. Search by parent name, family terms, parent reference, and exact variation reference surfaces the correct parent/configuration. Product cards and detail selectors expose the right reference/image, and quote lines retain correct product name, selected configuration, and quantity.
6. Focused PHP/MJS tests and existing importer, search, Shop, product-family, and quotation regressions pass. Browser QA confirms English and Arabic/RTL behavior, responsive layout, no broken images, no horizontal overflow, and working pagination/filter/search/quote interactions.

---

## Task 1 — Establish and preserve the actual implementation baseline

- [x] Record `git status --short`, current branch, local and remote refs, and the last 20 commits before touching implementation. Preserve all existing dirty files; do not reset, stash, clean, or checkout over them.
- [x] Confirm the active local WordPress URL and inspect current `/shop/` (Products), `/ar/shop/`, representative family/product detail routes, and current local WooCommerce product/variation/media counts. Capture targeted baseline states for desktop and mobile only.
- [x] Reconfirm the five PDF source paths and SHA-256 against the active WordPress family-PDF attachments. If either source differs from the audited hash, stop and establish which owner-provided PDF is authoritative before extraction.
- [x] Save a dated baseline report under `docs/review/catalogue-media/` containing commit/branch, PDF hashes and page counts, Woo product/variation counts, canonical dataset hash, current public pagination count, test baseline, and the known anomalies above. Do not put credentials or private SMTP data in the report.
- [x] Run the existing relevant baseline tests before changing data:

```bash
php wordpress/scripts/tests/catalogue-import-runtime-safety.test.php
php wordpress/scripts/tests/catalogue-import-idempotency-runtime.test.php
php wordpress/scripts/tests/catalogue-reference-runtime.test.php
php wordpress/scripts/tests/catalogue-legacy-identity-repair.test.php
node wordpress/scripts/tests/live-shop-fidelity.test.mjs
node wordpress/scripts/tests/search-autocomplete-quality.test.mjs
node wordpress/scripts/tests/product-detail-family-journey.test.mjs
node wordpress/scripts/tests/quote-drawer-persistence.test.mjs
```

- [x] Record existing failures separately. Do not “fix” unrelated dirty-worktree behavior as part of this catalogue correction unless it blocks an acceptance gate.

## Task 2 — Build a complete, page-by-page PDF reference inventory

Progress (partial, 2026-10-11): twenty-six complete product pages—Knives printed pages 1–8, 11–12, and 14; Scissors printed pages 1–10; and Punches printed pages 1–5—now map 499 source references to canonical products/configurations with reviewed image provenance. Punches printed page 5 adds one Ferris-Smith-Kerrison parent with 36 exact references across upward-cutting 90°/40° angles, 1–6 mm jaw widths, and 15.2/18.0/20.3 cm shaft lengths; the source's optional ring handle is recorded as a `+R` ordering suffix, not invented SKUs. Its main product image is a crop from the exact supplied PDF page. The safe local import created one parent and 36 variations; runtime checks confirm the three selectable WooCommerce axes, exact parent/image identity, and idempotency, while browser checks resolve all 36 references, preselect representative configurations, and retain the angle/width/shaft length in the quote drawer. Punches printed page 4 adds three source-backed products and eight exact opening-size references with clean source-PDF crops. Punches pages 1–2’s eight Yeoman/Turrel groups (24 references) were already present in canonical/WooCommerce; this pass added missing page evidence and corrected stale “candidate” provenance. Punches printed page 3’s six source groups and eight references were also already present; the pass corrected one unsupported “Biopsy” product label to the source wording “Straight,” preserved its existing route, and synced the update through the safe importer. Knives physical page 14 / printed page 13 adds four fully named products (`700/120`–`700/122`, `700/131`) with exact catalogue crops; eleven other visible references remain held because the PDF omits their product names or leaves numeric dimension meaning undefined. Knives physical page 15 / printed page 14 adds four products and seven size references (`700/601`–`700/606`, `700/614`), with per-configuration source images. The previous printed page 12 / physical page 13 slice adds 13 simple products (`700/101`–`700/113`). The coverage checker reports 60 outstanding page-review issues (57 unreviewed pages plus three held Knives pages); the full gate remains red. The canonical metadata is synchronized at 198 products / 616 references/configurations. The two pre-existing held Knives pages (printed pages 9 and 10) still contain 78 references with unresolved per-item image ownership; the newly held printed page 13 contributes 11 more. Scissors printed page 4 references `06-1502` / `06-1512` remain unresolved because printed labeling conflicts with block placement/code sequence; printed page 10 `04/06-3705` has a 120° table label but 125° image label and awaits owner confirmation. The earlier Scissors batch-01 ledger has a superseded code attribution; the correction is documented in `docs/review/catalogue-media/full-catalogue-reference-and-image-approval.md` without rewriting the historical approval record.

**Test first:** Add `wordpress/scripts/tests/catalogue-pdf-coverage.test.php` and a small parser/validator fixture. Initially it must fail against current canonical data because real PDF references are not covered; failure output must list family, printed page, and missing reference rather than only a total.

- [ ] Create `wordpress/data/catalogue-audit/` with a review-only `inventory.json` (or equivalent deterministic machine-readable format). Each PDF page must have family, PDF filename/hash, physical page, printed page when visible, page disposition, extraction method, and review status.
- [ ] Inventory every product entry with the exact printed name, exact reference code(s), printed dimensions/attributes, and source page. Keep codes as strings to preserve punctuation, leading zeros, suffixes, and letter case.
- [ ] Use local/offline PDF text extraction first. Render pages containing image-only or low-confidence text locally, run local OCR where available, and visually inspect every page OCR/text does not confidently resolve. Do not upload client PDFs to an external OCR service. Store OCR output only as a review aid; human-verified transcription is the accepted evidence.
- [ ] Compare extracted references to both canonical JSON copies and the current live WooCommerce parent/variation SKU inventory. Classify every row as `present-correct`, `missing`, `incorrect-name`, `incorrect-attributes`, `duplicate/alias`, `non-product-page`, or `unresolved`; unresolved pages/references block completion.
- [ ] Reconcile each PDF’s visible product entries, not only unique codes. If the PDF legitimately repeats a reference, record why; do not impose global SKU uniqueness where source truth demonstrates a valid reuse.
- [ ] Add assertions that both canonical copies stay byte-identical; every audit row has a valid source page/disposition; and all product-page references have exactly one reviewed product/configuration mapping or a documented exception.
- [ ] Run the new test and inspect the first RED report. Confirm that the failure reflects the known omissions and does not confuse cover-page numbers, dimensions, or unrelated numeric text for reference codes.

## Task 3 — Resolve product grouping, names, attributes, and historical anomalies

- [ ] Use the verified inventory to produce a proposed family-by-family grouping sheet: one row per logical instrument/product, with its exact family, public title, parent reference, all exact configuration/variation codes, and source pages. Preserve distinct shapes/directions as separate selectable configurations only where the PDF supports that grouping.
- [ ] Compare names and attributes against the original PDF page, not current Woo titles or heuristic parsing. Correct misspellings and code-only titles only where a full printed name/type is verifiable. Record any source naming ambiguity for owner review rather than creating a commercial name.
- [x] Reconcile the complete printed scissors page-1 grouping from the visual page: Iris is the `0800/0810/0802/0812` series and Stevens is the `0901/0911` series for all three finishes. Preserve image geometry and existing product/variation IDs where safely possible; explicitly map Woo product ID 11 into the canonical Stevens Regular entry without duplicating its variations, and preserve existing quote-line identity and public URLs.
- [x] Reconcile the duplicate Knife `18-0644`: confirm that it belongs to Round Scalpel Handle — Straight, not Scalpel Handle No. 3. Map the true No. 3 product to its PDF references (`18-0103` / `18-0103S`) and preserve historical identity before hiding/merging the duplicate record. Do not delete its post or media in the import pass.
- [x] Add explicit tests for both mappings to `catalogue-legacy-identity-repair.test.php` (or a narrowly scoped new test). Assert public route, family, canonical parent identity, SKU, detail presentation, and quote-line hydration are preserved.
- [ ] Add all discovered omitted products/configurations to `wordpress/data/canonical-catalogue.json`, then synchronize `wordpress/wp-content/plugins/rosa-medical-core/data/canonical-catalogue.json`. Keep names, dimensions, and configuration values source-backed. Do not modify WooCommerce directly by hand as a substitute for canonical data.

## Task 4 — Source, verify, and map accurate images for every product

- [ ] Build an image coverage row for every proposed logical product, tied to the exact source PDF, physical/printed page, crop or supplied image, product/configuration identity, asset paths, dimensions, and review decision. Extend the new full-catalogue review ledger rather than rewriting historical batch-01 approval records.
- [ ] Review every current canonical product image, including all 31 assets previously marked `acceptable-similar`. Confirm whether it exactly depicts the correct pattern, angle/curve, jaw/blade, handle, size context, and family. Replace inaccurate or merely similar assets with a faithful source-page crop or owner-approved image.
- [ ] For missing product imagery, extract the correct instrument from the matching PDF page. Keep the original instrument geometry intact: no generative additions, reshaping, fake tips, invented curve, mirrored orientation, or non-uniform resizing. Background removal and proportional placement are allowed only if the source remains recognizably faithful.
- [ ] Generate private/local contact sheets organized by family and printed page. Compare each asset against its source page at useful scale; include all five families and all additions/corrections. A loaded fallback is not evidence of a correct image.
- [ ] Require image-specific metadata/provenance through the current media manifest or a compatible extension of `apps/web/src/features/catalogue-media/types.ts`: distinguish `exact` from `strong-match`/similar, retain source page and rights mode, and make unresolved assets fail the public-release test. Prefer a precise primary product image; variation-specific images are added only when the PDF shows a materially different instrument configuration.
- [ ] Save the review ledger as `docs/review/catalogue-media/full-catalogue-reference-and-image-approval.md`; include owner-approval state for ambiguous or unavailable images. Do not mark a visual as approved merely because an image exists or loads.
- [ ] Add automated checks for asset existence, readable image format/dimensions, manifest path validity, unique image ownership where expected, and no public product mapped to generic `media-slot`/family fallback when an approved product image is required.

## Task 5 — Safely migrate the corrected canonical catalogue into the current WordPress database

Progress (partial, 2026-10-11): the opt-in `CatalogueSourceReconciler` remains source-state guarded and non-mutating in preview. The live additive import added eight products from Knives printed pages 13–14 (8 created / 186 updated / 194 total), preserving all prior records. The isolated 194-product importer/idempotency runtime verifies all reviewed page additions, seven size references across three variable products, and their exact variation images. WooCommerce now has 194 published canonical parents and 484 published variations. A visual QA catch showed existing imported products did not refresh their featured image when an approved canonical crop changed. `CatalogueImporter` now refreshes only a thumbnail it can identify as the same Rosa-owned canonical asset, records that managed attachment identity, and preserves client-selected/unowned images; the runtime safety probe confirms the override survives import. Browser checks now cover exact-reference lookup, configuration-specific images and quote identity/quantity for the newly added items, plus Arabic 390px layout. The unreviewed PDF pages, eleven held names/dimensions, and existing-image audit still prevent catalogue completion.

**Test first:** Extend `catalogue-import-runtime-safety.test.php` and `catalogue-import-idempotency-runtime.test.php` with fixtures for added products/variations, corrected grouping and product media, existing client-created unrelated products, and the two legacy anomalies. Verify dry-run/no-write behavior before implementation changes.

- [ ] Inspect `wordpress/wp-content/plugins/rosa-medical-core/src/Catalogue/CatalogueImporter.php` and its current ownership/update rules. Preserve safe ownership checks, family delete/reassign guards, canonical parent identity, public references, and non-Rosa product records.
- [ ] Extend import reconciliation only where necessary to add or accurately update Rosa-owned canonical products, exact variation SKUs/attributes, and approved media. Do not make the importer delete every Woo product or obsolete variation merely because it is absent from a newly expanded manifest.
- [ ] Add an explicit dry-run diff/report covering create/update/archive/manual-review operations, old ID → canonical ID mapping, affected variation SKUs, media replacements, and any quote/bookmark identity impact. Ambiguous duplicate merges and public archival remain manual owner-reviewed operations.
- [ ] Run the importer against a disposable test database first; run twice and prove stable product, variation, category, SKU, and attachment counts on the second run. Verify unrelated non-Rosa WooCommerce products and historical quote data remain untouched.
- [ ] On the existing local WordPress database, run the approved migration only after the dry-run matches the reviewed manifest. Confirm the currently running installation—not a fresh theoretical seed—renders the complete corrected product set. Record before/after counts and changed IDs locally in the QA report.
- [ ] Keep the canonical JSON files identical and make tests fail if they drift.

## Task 6 — Verify Products listing, images, search, filters, and configuration selection

Progress (partial, 2026-10-11): a live exact-variation search reproduced a nearby defect: the endpoint found variation 700/602 and returned its correct parent, but dropped which variation matched and exposed the parent’s primary code 700/601. The search response now carries the exact matchedSku; autocomplete displays that reference, its same-origin detail URL carries rosa_sku, and Product Detail selects only a matching published configuration. The live browser regression verifies the displayed reference, selection, source image, and quote data; the XSS/race test also covers the newly rendered match field.

Progress (2026-10-11 follow-up): live Shop inspection found unsupported defaults (“Straight”, “Standard Surgical Steel”) and loss of multi-length data. Facets now use explicit WooCommerce attributes and exact product-name terms; unknown values remain unclassified, a verified product can match multiple length/profile/finish options, and the material claim was removed. Browser checks cover Ferris-Smith-Kerrison's true 15.2/18.0/20.3 cm axes, valid URL/history behavior, mobile filter accessibility in EN/AR, autocomplete quality/safety, and Shop fidelity. An unrelated visible integration issue remains for this task's final QA: the floating quote-review control overlaps the far-right card CTA at 1440px. The default agent shell cannot access Docker/localhost due managed-sandbox isolation, but approved read-only Docker/browser access confirms the local WordPress container is running on 8088.

- [ ] Inspect `wordpress/wp-content/themes/rosa-medical-child/template-parts/client-preview/shop-page.php`, `product-card.php`, `product-grid.php`, `assets/js/shop-filters-autocomplete.js`, and `wordpress/wp-content/plugins/rosa-medical-core/includes/SearchAutocompleteController.php`. Preserve existing 16-products-per-page seamless pagination, URL filter history, mobile filter accessibility, XSS/race hardening, and current quotation-only quick-selection behavior.
- [ ] Make the public Products card/list data reflect every published canonical WooCommerce parent exactly once. Variations remain configurations, not duplicate cards. A separate product card is used only for a genuinely distinct instrument/product identity supported by the PDF.
- [ ] Confirm each card’s displayed name, family, primary reference, and image match the verified inventory. Use the exact product image and descriptive accessible alt text; remove accidental generic fallback for a legitimate product with an image requirement.
- [ ] Verify filters describe actual verified attributes. Remove/disable any profile/grade/size option that cannot be supported by explicit Woo product/variation data; do not expand fragile title/description parsing heuristics to accommodate new items.
- [ ] Verify exact variation-reference searches resolve the correct parent and configuration without creating duplicate public cards. Test family/name stems that should return many results, plus every newly added family’s representative codes. Keep 4–6 useful autocomplete matches when available and “View all results” below them.
- [ ] Keep autocomplete safe and accessible: multiple rows, image/title/family/reference, arrow-key/Enter/Escape, mouse/touch, outside-close, URL navigation, no stale response overwrite, safe DOM rendering, and RTL.
- [ ] Confirm cards and pagination remain legible and stable at 1440, 1024, 768, 431, and 390 widths in EN/AR. Preserve the existing 16-item page count unless the owner separately changes it.

## Task 7 — End-to-end product and quotation regression

- [ ] Extend tests for newly imported representatives from each family: one simple product, one variable product, one exact variation SKU, and one product with multiple size/direction configurations.
- [ ] In a live browser, add a simple item and variable item from Products, choose an exact variation, set a quantity, navigate to another page, refresh, and open the quote drawer. Confirm real product names, reference codes, human-readable configuration where distinct, quantity, and correct product images; no line may become only a SKU.
- [ ] Submit a quote request in English and Arabic. Verify server-side product/variation/SKU canonicalization, expected email/WhatsApp rendering, and no checkout/payment/order route. Tampered SKU, invalid variation, excessive quantity, and invalid nonce cases must remain rejected.
- [ ] Confirm pagination and URL filter state survive browser Back/Forward; filters and search operate together; no product disappears merely because a variation code is searched; every public product image URL returns successfully.
- [ ] Re-run the existing focused regression suite:

```bash
php wordpress/scripts/tests/catalogue-import-runtime-safety.test.php
php wordpress/scripts/tests/catalogue-import-idempotency-runtime.test.php
php wordpress/scripts/tests/catalogue-legacy-identity-repair.test.php
php wordpress/scripts/tests/catalogue-reference-runtime.test.php
php wordpress/scripts/tests/catalogue-families-model.test.php
php wordpress/scripts/tests/catalogue-card-navigation-only.test.php
php wordpress/scripts/tests/catalogue-card-quoting-contract.test.php
node wordpress/scripts/tests/live-shop-fidelity.test.mjs
node wordpress/scripts/tests/search-autocomplete-quality.test.mjs
node wordpress/scripts/tests/search-autocomplete-safety.test.mjs
node wordpress/scripts/tests/shop-filter-history.test.mjs
node wordpress/scripts/tests/shop-mobile-filter-accessibility.test.mjs
node wordpress/scripts/tests/product-detail-family-journey.test.mjs
node wordpress/scripts/tests/quote-drawer-persistence.test.mjs
```

- [ ] Run the project’s applicable full local runtime verification after focused tests pass: `bash wordpress/scripts/client-preview-runtime-verify.sh`. Report any environment-only failures distinctly; do not suppress or weaken legitimate assertions.

## Task 8 — Final audit and owner handoff

- [ ] Perform the final page-by-page comparison of the verified inventory to canonical data and live WooCommerce. Show per-family totals for PDF entries, distinct logical products, distinct configuration codes, and explicit exclusions; reconcile all totals exactly.
- [ ] Inspect contact sheets for every family, then browser-check representative newly added and corrected products in `/shop/` and `/ar/shop/`; check the all-products count/pages, images, filters, autocomplete, product detail selector, and quote drawer.
- [ ] Complete responsive checks at 1440, 1024, 768, 431, and 390; verify Arabic RTL, no horizontal overflow, no broken images, no console errors, and no fallback image masking.
- [ ] Deliver the owner a concise reconciliation report: exact final counts and exceptions; fixed identity/name/image defects; any unresolved image or Arabic-label approvals; tests/browser flows completed; and URLs plus exact queries/products to inspect.
- [ ] Stop for owner review. Do not commit, upload, deploy, generate ZIP/SQL, or change Hostinger until the owner explicitly asks. Keep the working tree and all user changes intact.

## Risk and rollback controls

- All data edits are driven from canonical JSON and importer dry-run output; direct admin edits made during the pass must be detected and preserved rather than overwritten blindly.
- Existing product IDs/routes and old quote-line readability are migration inputs. Archive/reassign behavior is explicit and reviewable; no bulk deletion is in scope.
- New product media is additive until an exact replacement is visually approved. Keep prior media assets recoverable and record attachment IDs/path changes.
- If PDF versions differ, image ownership is uncertain, a code maps to more than one plausible identity, or the current DB has unreviewed client edits, pause that row for owner decision; continue independent verified families without guessing.
- If the test database, PDF tooling, browser environment, or live WordPress environment is unavailable, report the blocked proof and do not claim the affected gate is complete.
