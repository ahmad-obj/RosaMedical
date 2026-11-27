# Product image correction — visual review and verified repairs

Scope: **212 published products, 973 parent/configuration assignments, 394 unique original attachments**. Every labelled original-image sheet was inspected; all five supplied PDF catalogues were reviewed as source sheets, with enlarged source pages for questionable crops and assignments. This review concerns current published images, not a new claim of complete coverage of every PDF product.

## Applied corrections

**32 replacement assets, 53 corrected image assignments across nine products.** Product/variation IDs and references were preserved. Previous attachments remain available; each changed item records its prior attachment in `_rosa_image_audit_previous_attachment_20261021`.

| Product | Correction | Assignments |
|---|---|---:|
| Codman | Correct straight black-handled instrument from Chisels physical page 6; previous image showed the Lambotte artwork | 1 |
| Lambotte | Correct complete all-metal straight instrument from the lower-left block of that page; previous image showed Codman | 1 |
| Buck Knife, 16 cm | Restore the full Buck instrument from Knives physical page 8; configuration pictures show that complete body beside the unchanged selected working-end detail | 29 |
| Ballenger, 20 cm | Restore the complete instrument/handle beside the selected configuration detail | 6 |
| Ferris-Smith-Cushing | Replace detached-tip-only configuration pictures with the full source instrument and separate exact profile/opening inset | 12 |
| Oldberg | Clean complete source picture without the oversized diameter circle; verify against the explicitly labelled lower instrument, embedded object 165, rather than CASPAR object 167 | 1 |
| Landolt 38-5101, Yasargil 38-5100, Landolt 38-5102 | Replace diameter-circle-only pictures with full manufacturer reference pictures, with visible EN/AR reference-image labels | 3 |

The existing owner-approved approximate Bard Parker handle picture was retained and also labelled as a reference image. Its exact legacy reference is not established by the cited supplied-PDF page, so it is not claimed as a newly verified exact manufacturer photo.

## External source and limitations

The owner explicitly authorised suitable web sourcing when the supplied PDF proved to contain only diameter diagrams for three entries. The replacement source is [MEDIN's official Neurosurgery catalogue, physical page 37 / printed page 35](https://www.medin.cz/data/filecache/news/file/katalog-neurochirurgie.pdf#page=37):

- `116 91 0600`: Landolt pituitary instrument, 2.2 mm, 19 cm.
- `116 91 0601`: pituitary instrument, 3.5 mm, 19 cm. MEDIN does **not** name this item Yasargil; this is a dimension-matched representative, not an independently proven identical Rosa/Yasargil product photograph.
- `116 91 0602`: Landolt pituitary/grasping instrument, 9 mm, 20 cm.

The source uses one full body image for the 2.2/3.5 mm forms and a separate full image for the 9 mm form. These are genuine catalogue images, not generated instruments. No Rosa manufacturing/brand affiliation is inferred. Public cards and detail pages show “Reference image” / “صورة توضيحية”. Source PDF SHA-256: `5707b31ecde50914bba2e88c0c531cb00d7864dbae8c6e743b173532d7cdee15`.

## Cropping and rendering safeguards

Product cards and quick selection use uncropped responsive sizes. Autocomplete, quote payloads, and detail-gallery thumbnails now also use uncropped sizes, preventing WordPress square thumbnails from removing parts before CSS renders them. White frames, proportional containment, and the 1.05 hover zoom remain. A versioned Elementor cache refresh and theme asset version 0.1.7 deliver the current rendering without changing client-authored content.

## Verification

- Image migration regression reproduced the obsolete assignments before application; **53/53 passed after repair**.
- Repeat migration dry run: **zero changes**, no duplicate attachments.
- Runtime dimensions: **212 card images and 864 quotation image sources preserve original proportions**.
- Home EN/AR at 1440/390 px: images load, white background, no cropping, working hover zoom, no horizontal overflow.
- Products EN/AR at 1440/1024/390 px: responsive catalogue and image checks passed.
- All 34 Buck/Ballenger references: selected configuration images, quote display metadata, and Arabic mobile detail passed.
- Four Punches page-14 products: references, dimensions, images, quantity/quote identity, and Arabic 390 px passed.
- Quick-selection dialog and quote-drawer persistence passed.
- Page-7 Knives, page-10/page-14 Punches grouping, importer dataset, Elementor cache invalidation, PHP syntax and diff whitespace checks passed.
- Targeted live captures inspected: corrected Home grid, Arabic mobile Home grid, Codman card; EN/AR reference-image detail captions and containment checked in the browser.

## Evidence and reproduction

- `wordpress/data/catalogue-audit/image-visual-review-2026-10-21.json`: individually reviewed original attachments and replacement IDs.
- `wordpress/data/catalogue-audit/image-repairs-2026-10-21.json`: source-backed asset mapping.
- `apps/web/scripts/audit_product_images.py`: labelled audit sheets and decision export.
- `apps/web/scripts/repair_product_images_20261021.py`: source-hash-guarded extraction/composition and canonical mapping update. Supply the documented external PDF through `--external-catalogue`.
- `wordpress/scripts/apply-product-image-repairs.php`: dry-run-first local migration, ownership checks, retained previous originals; apply only with `ROSA_IMAGE_REPAIR_APPLY=1`.

Review at `http://localhost:8088/`, `/ar/`, and `/shop/` (Codman/Lambotte under Chisels, Buck/Ballenger under Knives). No commit, deployment or ZIP/SQL export was requested or performed.
