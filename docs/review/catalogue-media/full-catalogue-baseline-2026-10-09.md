# Full Catalogue Completion — Baseline

Date: 2026-10-09  
Branch: `feature/wordpress-dynamic-catalogue`  
Local HEAD: `684219bad30313ef2725b0f44a3105c9cc0ddf14`  
Fetched origin tip: `c1c815577960a761bf779299c70668e953b2d4c4`  
Relation: local branch is four commits ahead; it is not behind the fetched feature tip.  
Working-tree note: numerous unrelated/user-owned modifications and untracked files already existed at the start of this work. They are preserved; no reset, stash, checkout, or commit was performed.

## Source PDFs

The repository PDFs and the active WordPress family-PDF attachments were confirmed to have matching SHA-256 hashes. Physical page counts include covers and other non-product pages.

| Family | PDF | Pages | SHA-256 |
|---|---|---:|---|
| Knives | `rosa-knives-catalogue.pdf` | 15 | `babb328d97f5dda7cf3903bc716828ddb2589c9cf64de522294973b099b49175` |
| Scissors | `rosa-scissors-catalogue.pdf` | 11 | `d55e98a41ddab4c87b328b8b4750a5a06f904f86f123d7618497a5f4de067901` |
| Punches | `rosa-punches-catalogue.pdf` | 31 | `124db1af5b108bb1439b76750b23f7dd4aaa050cfe9f5d225bf49426ff0ff09f` |
| Chisels | `rosa-chisels-catalogue.pdf` | 21 | `52ed46c5e88008566e0ee5c65e87dc853bf6a928e05625f5d382724071c5b3a0` |
| Cutters | `rosa-cutters-catalogue.pdf` | 13 | `79c0051f5298dea217ea8d99c2feec3a683667e44143dabb920a1d21ba68a6df` |

The two canonical JSON copies are byte-identical, SHA-256 `fd6a84ac7b234d5cd3c89444e3c6c935593e7b4508ad6bcaaf5f587c16360578`.

## Current catalogue state

| Family | Canonical products | Active WooCommerce published parents |
|---|---:|---:|
| Knives | 22 | 22 |
| Scissors | 40 | 41 |
| Punches | 15 | 15 |
| Chisels | 20 | 20 |
| Cutters | 14 | 14 |
| **Total** | **111** | **112** |

The active local WordPress database also has 280 published variations. One extra published Scissors parent is the known misidentified, image-less Stevens/Iris record. Current Products pagination is 16 cards per page (112 live parent cards, 7 pages). Browser inspection at `/shop/` and `/ar/shop/` confirmed a four-column desktop grid and two-column mobile grid; targeted baseline screenshots are `/tmp/rosa-products-baseline-desktop.png` (1440 px) and `/tmp/rosa-products-baseline-ar-mobile.png` (390 px). The home/local site is `http://localhost:8088/`.

The importer test database is intentionally isolated from the active WordPress database. Its seeded baseline was 111 Rosa parents, 278 variations, and 122 attachments. Elementor is excluded from WP-CLI test boot because its installed version has a CLI-only REST-hook fatal; browser requests still render the active site.

## Confirmed baseline defects / audit limits

- Visual review of Scissors physical page 2 (printed page 1) corrected the initial text-order diagnosis: the top block is Iris (`04/05/06-0800/0810/0802/0812`, 9.5/11.5 cm); the lower block is Stevens (`04/05/06-0901/0911`, 10.5 cm). The flattened PDF text stream interleaves the two blocks and is not safe for name-to-code mapping. Existing Woo product ID 11, “Stevens Scissors — Regular,” has no featured image/canonical identity but its `04-0901` and `04-0911` codes and title do match the lower Stevens Regular block. Several canonical Iris/Stevens records remain crossed or absent and require a non-destructive correction.
- The canonical JSON includes a second Knife parent “Scalpel Handle No. 3” with `18-0644`. The PDF identifies `18-0644` as Round Scalpel Handle — Straight; No. 3 is represented elsewhere by `18-0103` / `18-0103S`. The historical Woo record is retained pending non-destructive mapping.
- Current canonical media metadata contains at least 31 `acceptable-similar` assignments. Presence or successful loading is not proof of exact product-image fidelity.
- Partial text/code-pattern scans count omissions inconsistently (roughly 342–344+ across the scanned subset); image-only pages, complex blade labels, and alternate code formats remain unresolved. This is not a final catalogue coverage count.
- Source-specific reviewed examples remain: Punches `38-2601`–`38-2604`, `38-2701`, `38-2702`, `38-2711`, `38-2712`; Chisels `36-7241`, `36-7242`, `36-7301`–`36-7303`, `36-7311`–`36-7313`; Cutters `SC-02T`, `SC-03T`, `SC-06T`, `SC-11T`, `SC-13T`, `SC-205T`, `SC-212T`; and Knives `45-6007`–`45-6014`. These are starting checks, not the complete missing-item list.

## Focused test baseline

Tests were run before catalogue implementation changes. PHP runtime suites were run through WP-CLI against the isolated test database, not by invoking them against the active database.

| Check | Result | Notes |
|---|---|---|
| `catalogue-import-runtime-safety.test.php` | PASS | Isolated disposable WP runtime |
| `catalogue-import-idempotency-runtime.test.php` | PASS | Isolated disposable WP runtime |
| `catalogue-reference-runtime.test.php` | PASS (stale expectation) | Existing test currently treats the duplicate `18-0644` as intentional; visual source confirms one Round Scalpel Handle — Straight entry, so replace this expectation after adding an explicit safe legacy-record reconciliation. |
| `catalogue-legacy-identity-repair.test.php` | PASS with fixture | The clean seed does not naturally contain its legacy misassignment precondition. Test passed after reassigning the four Liston variation references to the old parent in the disposable DB only. |
| `live-shop-fidelity.test.mjs` | PASS | Re-run alone against the active site; EN/AR catalogue and responsive checks passed. |
| `search-autocomplete-quality.test.mjs` | FAIL (pre-existing defect) | Search API family/variation checks pass; visible autocomplete fails `>= 4` rows for “scissors” and renders fewer than the useful matches expected. |
| `product-detail-family-journey.test.mjs` | PASS | One representative each family; EN/AR, quote configuration, mobile geometry |
| `quote-drawer-persistence.test.mjs` | PASS | Browser local storage only; no quote submission |

The baseline search failure is in scope for the discovery phase and must be corrected without weakening the expectation. No quote form was submitted and no outbound email was sent.

## Visual-source correction recorded during Task 2

The initial flattened scissors text extraction associated the first code block (`04/05/06-0901/0911`) with Iris and the second (`04/05/06-0800/0810/0802/0812`) with Stevens. Direct inspection of the matching source PDF page shows the opposite. The page-level source mapping in this report and the full source ledger are authoritative; earlier reports derived only from flattened reading order are withdrawn. The row-level canonical and local Woo corrections are recorded below.

## Post-migration verification — 2026-10-09

After a source-reconciliation dry run reported 12 actions and zero blockers, the local WordPress database received the narrow, reversible correction: ten existing Scissors parent records were renamed/re-slugged and mapped to their source-matching image assets; existing product ID 11 was linked to the canonical Stevens Regular identity without replacing its parent or variation IDs; and duplicate Knife product ID 193 was changed to draft/hidden with a retained alias to the real Round Scalpel Handle target. No product, variation, or attachment was deleted.

| State | Published parents | Published variations | Archived historical parent |
|---|---:|---:|---:|
| Before the source correction | 112 | 280 | 0 |
| After the source correction | 111 | 280 | 1 |

The 111 public WooCommerce parents now match the 111 canonical logical products. This is **not** evidence that all five PDF catalogues are complete: the review-only inventory has source-transcribed 50 references across four product pages (Knives printed pages 1–3 and Scissors printed page 1). Another 82 product pages remain explicitly unreviewed, and the strict PDF-coverage gate remains blocked.

Browser checks on the current local database confirmed corrected reference/name/image relationships for `04-0800`, `05-0901`, `04-0901`, `18-0644`, and `18-0103` on EN and AR detail routes; quote basket rehydration translated an archived `18-0644` identity to Round Scalpel Handle while retaining quantity; Shop EN/AR, the five-family detail journey, and broad autocomplete passed. See `full-catalogue-reference-and-image-approval.md` for the source correction ledger.

Follow-up visual verification found that product ID `11` still had old Iris images on its two Stevens Regular variations despite the corrected parent mapping. The dry-run-first source reconciler reported and repaired only those source-owned assignments: `04-0901` now uses the Stevens Regular straight asset and `04-0911` the Stevens Regular curved asset. A real browser flow then confirmed the selected `04-0911` image on Product Detail and on the quotation-request list after adding it. The product-detail dropdown and Shop quick-selection popup now keep the selected variation image in sync. Focused checks passed: source-correction browser journey (including quote request), quick-selection popup, five-family Product Detail EN/AR/mobile journey, and quote-drawer persistence. The reconciler’s apply summary now reports the variation-image repair count explicitly.

## Text-extraction triage — 2026-10-09

A read-only MuPDF text scan found embedded reference text on 30 physical product pages and 572 distinct per-page family/reference rows. Of those rows, 334 do not currently resolve to a canonical family/reference. This is a **triage candidate count only**, not the final missing-product count: some PDF text may be spatially reordered or repeated, and these rows have not yet received the required visual name/configuration mapping and image review. Image-only pages are not represented in this scan. The 82-page visual-review blocker therefore remains unchanged.
