# Exhaustive Catalogue-to-PDF Verification Prompt

## Mission

Run a complete, evidence-backed verification of every product prepared from Rosa Medical’s supplied workbook. Compare every source row, product record, code, full title and description, alternate configuration, and assigned image against the corresponding printed catalogue PDF.

This is a full item-by-item audit. Do not sample products, review only representative examples, or treat a previous QA report as proof. Check every product record individually. The goal is to make the published catalogue faithfully reflect the source catalogue and to catch errors that a mechanical field comparison or OCR pass can miss.

The user has already noticed a product title reduced to “Alexander” although the PDF gives a longer name. Investigate that record, then inspect every other product title for the same kind of truncation, missing words, cut-off patterns, or incomplete descriptions. Do not stop after fixing this one example.

## Files and sources to inspect

Start by checking which files exist in the current RosaMedical worktree. Use the current worktree and its active files; do not assume a prior session’s temporary paths or local server are still available.

Expected sources and outputs include:

- Original workbook: /home/mmm/Downloads/All Products List Rosa Website.xlsx
- Prepared product data: wordpress/data/workbook-catalogue.json
- Existing row audit: wordpress/data/catalogue-audit/workbook-catalogue-review.json
- Existing image manifest: wordpress/data/catalogue-audit/workbook-catalogue-image-manifest.json
- Existing QA summary: wordpress/data/catalogue-audit/workbook-catalogue-qa.json
- Existing review workbook: wordpress/data/catalogue-audit/workbook-catalogue-review.xlsx
- Scissors PDF: apps/web/public/media/catalogues/pdf/rosa-scissors-catalogue.pdf
- Cutters PDF: apps/web/public/media/catalogues/pdf/rosa-cutters-catalogue.pdf
- Chisels PDF: apps/web/public/media/catalogues/pdf/rosa-chisels-catalogue.pdf
- Punches PDF: apps/web/public/media/catalogues/pdf/rosa-punches-catalogue.pdf
- Knives PDF: apps/web/public/media/catalogues/pdf/rosa-knives-catalogue.pdf
- Workbook-derived image files: apps/web/public/media/catalogue-workbook/
- Previously approved catalogue artwork, where appropriate: apps/web/public/media/catalogue-preview/

If an expected file is missing, search the worktree and the stated Downloads location before concluding that it is unavailable. Record the actual path used. Do not silently substitute another workbook, PDF, product dataset, or worktree.

## Safety and change boundaries

- Read the current repository instructions, including the full root README.md and any applicable AGENTS.md, before changing project files.
- Confirm the active worktree and inspect its status before editing.
- Do not contact Hostinger, production WordPress, live databases, DNS, or any external account.
- Do not upload, publish, deploy, or import this data into a live site.
- Do not overwrite the original workbook or the active canonical catalogue.
- Keep the verification and any corrected import as clearly named, reviewable local derivatives.
- Prices must remain blank. Do not add, infer, or estimate prices.
- Do not invent product attributes, configurations, product names, or image assignments.
- Continue the audit even when errors are found. Record each error and its evidence rather than stopping at the first problem.

## Source-of-truth and conflict rules

Use the workbook as the inventory of rows the client asked to add. It determines whether every requested row is present and provides the structured source fields, including family, code, description, model, size, shape, and tip.

Use the catalogue PDF as the visual source for confirming printed product names, codes, grouping, alternate configurations, and which illustration belongs to which product group. Inspect the rendered page itself. OCR and extracted PDF text may help locate a page or label, but they are not sufficient evidence for a correction.

The client’s description convention is to join the source description and model, then include the supplied size, shape, and tip when present. For example:

- Family: Scissors
- Cat Code: 04-0800
- Full Description: Iris Scissors Regular, 9.5cm, Straight, Sh/Sh

The source workbook has no separate Finish column. Preserve Finish as blank unless the PDF or another explicitly approved source establishes a finish value. Do not reinterpret Model as Finish just to populate a field or filter.

When the workbook and PDF appear to disagree:

1. Re-open the exact PDF page at a readable resolution and inspect the printed heading, code labels, and associated illustration.
2. Compare the workbook row and prepared product record with that visual evidence.
3. Record both values, the page and region inspected, and why the evidence supports a correction or remains ambiguous.
4. Correct the derived import only when the printed source clearly supports the correction.
5. Preserve the original workbook value in the audit record. Never silently erase a conflict or present OCR output as conclusive.

If the PDF is genuinely ambiguous, low resolution, or inconsistent with itself, mark the row unresolved and explain precisely what is unclear. Do not guess.

## Required full-row review

Reconcile the workbook, prepared product data, row audit, image manifest, and PDF for every row. Recalculate the number of source rows and output records from the files you inspect; do not assume earlier totals remain current.

For each product row, verify all of the following:

### Identity and title

- The product has exactly one traceable record for its workbook row.
- The family/category is correct.
- The displayed product title is complete and reads like the full catalogue name.
- Every printed word, model, pattern, anatomical descriptor, instrument type, and meaningful suffix is present.
- No title is cut off, reduced to a surname or single fragment, merged with a neighbouring heading, or copied from an adjacent product.
- Names such as Alexander must be checked against the full printed catalogue heading; do not accept a short label when the PDF supplies a longer name.
- Similar product names in different families or sections remain distinct.

### Description and attributes

- The full description follows the client’s convention and preserves the source wording and order as closely as the data model allows.
- Model, size, shape/profile, direction, tip, finish, and other source-backed attributes are correctly attached to the product or configuration.
- Units, decimal points, slash notation, capitalization, abbreviations, and punctuation are checked against the sources.
- Numeric zero values are preserved as zero, not converted to blank, null, or an absent value.
- No description field is empty, unintentionally clipped, duplicated, or assembled from another row.
- The product page and product card do not hide or replace important supplied details.

### Product code

- Every code exactly matches the printed catalogue and workbook: retain leading zeros, punctuation, slashes, hyphens, spaces, suffix letters, and decimal notation.
- The code belongs to the correct instrument and correct configuration.
- Check that OCR has not confused similar characters such as 0/O, 1/I, 5/S, or 8/B.
- Duplicate public codes are not automatically errors. Preserve distinct workbook rows that legitimately reuse a code, and confirm each item’s identity separately.
- Never merge products merely because their code or name is repeated.

### Alternate configurations

- Check every alternate size, shape/profile, model, tip, finish, direction, and code shown for the product.
- Verify each code-to-configuration relationship individually. A correct set of codes with the wrong attributes is still a failure.
- Confirm that all listed alternatives are present and that no unlisted combinations have been generated.
- Do not create a Cartesian product from attribute values. Only use combinations explicitly supported by the workbook and catalogue.
- Preserve whether alternatives are separate products, variants of a product, or separate codes under a shared product image, according to the evidence.
- Verify the configuration selector or product detail page shows the correct code and attributes after each option is selected.

## Required visual image review for every row

File existence and matching a filename are not proof that an image is correct. Inspect the actual assigned image for every row or for each genuinely shared image group, and link each row to the group-level visual evidence.

For every assigned image, verify:

- It depicts the correct instrument and product pattern, not a nearby item that looks similar.
- The PDF’s heading and code group actually apply to that image.
- Shared images are used only when the PDF clearly shows that one illustration covers the relevant product rows or codes.
- The crop contains the whole useful instrument, including working tip, jaws, blade, handle, and other distinguishing features.
- No part is unintentionally cut off, obscured, too small, blurred, pixelated, or lost against the background.
- The image is visually useful at actual website product-card and product-detail sizes, including mobile width.
- The crop does not include neighbouring instruments, code labels, page furniture, or unrelated text in a way that makes the product unclear.
- Contrast, framing, rotation, proportions, and whitespace are suitable for the Rosa product catalogue.
- The file opens and decodes, has a non-zero size, and the website path resolves to that exact file.
- The site actually renders the assigned image on the product card and detail page.

Inspect extracted art at both source-page scale and practical website scale. A technically correct PDF crop may still be unsuitable if it is too small, unclear, badly framed, or visually misleading. If an image is not useful, search the same PDF page or the approved canonical artwork for a stronger source-backed image. Do not use a neighbouring tool or generate a replacement image without evidence.

A shared image can be visually inspected once as a group only if the audit record names every covered product row and proves they are all in that group. Each row must still receive its own image-assignment check. Do not use “same family” as sufficient evidence for sharing an image.

## Recommended verification workflow

1. Inventory the current workbook, catalogue PDFs, prepared data, images, and prior audit outputs. Record current counts and file hashes where useful.
2. Extract PDF text and OCR as a locator aid. Build a page map for each family and render every relevant page at a resolution that makes the printed names, codes, and images readable.
3. Build a row-to-PDF map for all workbook rows. Record family, PDF filename, page number, visible heading, visible code group, and image region/crop.
4. Compare each workbook row with its prepared product record. Then inspect the corresponding PDF evidence visually. Do not let a successful JSON comparison substitute for PDF review.
5. Review images at full page, crop, and website display sizes. Create contact sheets to navigate large groups, then inspect each image or image group at a size where its distinguishing details are visible.
6. Verify alternate configurations code by code and test representative product routes and selectors in the local WordPress site if it is available. Confirm the site is using the intended worktree and product dataset before trusting its output.
7. Make evidence-backed corrections only in the derived import and its matching review artifacts. Record before/after values and the evidence for each change.
8. Re-run data integrity checks after corrections: row coverage, exact source fields, description assembly, duplicate handling, blank prices, image existence/readability, image mapping, and code/configuration relations.
9. Re-open the corrected local website pages and verify that each changed title, code, configuration, and image appears as intended.
10. Produce a final review workbook and machine-readable row audit. Do not mark an item complete without its evidence and status.

## Audit record required for every item

The row-level audit must include, at minimum:

- Workbook row number and source serial number
- Product ID and product slug
- Family/category and public code
- Workbook title/description fields and prepared full title/description
- PDF filename and page number
- Exact printed title/code or a concise transcription of the visible heading
- Configuration values checked, including code-to-attribute mapping
- Assigned image path and image-group identifier, if shared
- Image source page and crop coordinates or a reproducible visual reference
- Image file existence, readability, dimensions, and hash
- Separate decisions for identity match, description match, code match, configuration match, image correspondence, and image visual quality
- Status, notes, and evidence for any correction or conflict

Use explicit statuses such as PASS, CORRECTED_WITH_EVIDENCE, SOURCE_CONFLICT, IMAGE_QUALITY_FAIL, or UNRESOLVED. Do not use one broad PASS to hide an unresolved field.

## Completion standard

The audit is complete only when every current workbook row has a completed row-level review and every assigned image has an evidenced correspondence and quality decision. Report coverage as a count, such as “1,475 of 1,475 rows reviewed,” and separately report:

- Rows that passed without change
- Rows corrected with evidence
- Duplicate-code groups checked and preserved
- Alternate configurations checked
- Images visually reviewed individually or by verified shared group
- Image-quality failures and replacements
- Workbook/PDF conflicts
- Unresolved items, with exact page, row, code, and reason
- Any local website pages or selectors checked

Do not claim “100% correct” or “flawless” merely because scripts passed. State exactly what was inspected and what remains uncertain. If any row, image, or configuration is unresolved, the final report must say so plainly.

Before finishing, ensure the final dataset contains no partial product names like the observed “Alexander” case, no unsupported codes or configurations, no mismatched or unusable product images, no accidental prices, and no omitted workbook rows. The resulting catalogue should be a faithful, usable reflection of the source catalogue and the client’s supplied product list.

## Final response format

Return a concise but evidence-based completion report with:

1. Exact source and output row counts.
2. Number of rows and images reviewed, and how shared images were audited.
3. Counts of passes, corrections, image issues, source conflicts, and unresolved items.
4. The most important corrections, each tied to workbook row and PDF page.
5. Links to the final import file, row-level audit, image manifest, QA report, and review workbook.
6. Clear confirmation that the original workbook and active canonical catalogue were not overwritten and that nothing was deployed or uploaded.

