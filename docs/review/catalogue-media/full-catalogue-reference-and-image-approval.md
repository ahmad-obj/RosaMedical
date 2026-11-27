# Full Catalogue Source Reconciliation Ledger

Status: in progress. This is a human-verified evidence ledger, not a runtime data source. It supersedes conflicting code-to-name attribution for the explicitly reviewed rows below; it does not rewrite historical batch approval records.

## Source authority and scope

- Source files are the five hash-verified PDFs recorded in `full-catalogue-baseline-2026-10-09.md`.
- Direct page visuals take precedence over flattened embedded-text reading order when columns/blocks are spatially interleaved.
- Current page-level coverage (2026-10-11): twenty-six complete product pages reconcile 499 exact references. Three Knives pages contain 89 held references (the printed-page-9/10 art-mapping uncertainty and 11 incompletely named references on printed page 13); 57 other product pages remain unreviewed. The Scissors printed-page-4 identity conflict and page-10 120°/125° detail conflict also remain unresolved. Thus 60 page-review issues remain, before image review of existing canonical products. See `wordpress/data/catalogue-audit/inventory.json` for exact row provenance and `wordpress/scripts/tests/catalogue-pdf-coverage.test.php` for the blocking coverage gate.
- No OCR uncertainty or guessed product labels are accepted as verified evidence.

## Punches — physical page 2 / printed page 1

The page has one Yeoman body drawing, four visibly distinct working-end groups, and three shaft lengths per group (28, 35, and 42 cm). No morphology name is printed for the four ends, so the public identity stays “Yeoman Punch” with the existing source code-group identifiers; no morphology labels were invented. The four transparent source assets pair the same catalogue body with the exact working-end group from this page. The artwork was visually compared to the page render and embedded source images during this pass; the earlier asset ledger records client approval.

| Source group | References | Catalogue length | Image |
|---|---|---|---|
| Yeoman code group 21-10xx | `21-1001`–`21-1003` | 28/35/42 cm | `punches-yeoman-21-10` |
| Yeoman code group 21-11xx | `21-1101`–`21-1103` | 28/35/42 cm | `punches-yeoman-21-11` |
| Yeoman code group 21-12xx | `21-1201`–`21-1203` | 28/35/42 cm | `punches-yeoman-21-12` |
| Yeoman code group 21-13xx | `21-1301`–`21-1303` | 28/35/42 cm | `punches-yeoman-21-13` |

## Punches — physical page 2 / printed page 1

The page has one Yeoman body drawing, four visibly distinct working-end groups, and three shaft lengths per group (28, 35, and 42 cm). No morphology name is printed for the four ends, so the public identity stays “Yeoman Punch” with the existing source code-group identifiers; no morphology labels were invented. The four transparent source assets pair the same catalogue body with the exact working-end group from this page. The artwork was visually compared to the page render and embedded source images during this pass; the earlier asset ledger records client approval.

| Source group | References | Catalogue length | Image |
|---|---|---|---|
| Yeoman code group 21-10xx | `21-1001`–`21-1003` | 28/35/42 cm | `punches-yeoman-21-10` |
| Yeoman code group 21-11xx | `21-1101`–`21-1103` | 28/35/42 cm | `punches-yeoman-21-11` |
| Yeoman code group 21-12xx | `21-1201`–`21-1203` | 28/35/42 cm | `punches-yeoman-21-12` |
| Yeoman code group 21-13xx | `21-1301`–`21-1303` | 28/35/42 cm | `punches-yeoman-21-13` |

## Punches — physical page 3 / printed page 2

The page shows one “360° turnable” body with two Yeoman and two TURREL working-end groups. Each group lists 28, 35, and 40 cm. The existing canonical naming is retained; the displayed source spells the latter heading “TURREL,” and no extra working-end terminology is inferred. The four approved group-specific images were opened and visually matched against the printed forms and embedded page art.

| Printed group | References | Catalogue length | Image |
|---|---|---|---|
| Yeoman code group 21-14xx | `21-1401`–`21-1403` | 28/35/40 cm | `punches-yeoman-21-14` |
| Yeoman code group 21-15xx | `21-1501`–`21-1503` | 28/35/40 cm | `punches-yeoman-21-15` |
| TURREL code group 21-16xx | `21-1601`–`21-1603` | 28/35/40 cm | `punches-turrel-21-16` |
| TURREL code group 21-17xx | `21-1701`–`21-1703` | 28/35/40 cm | `punches-turrel-21-17` |

## Punches — physical page 4 / printed page 3

The source page records four 16.5 cm Nicola-context tools: Fahlbusch Micro Scissors (horizontal cutting), Nicola Forceps (spoon-shaped), Nicola Forceps Scissors (straight), and Yasargil-Nicola Forceps. The lower groups are Citelly Laminectomy Punches (8.0 cm shaft; 1/2/3 mm openings) and a Beyer Laminectomy Punch (9.5 cm shaft; 1.5 mm opening). The old working label “Biopsy” for the Nicola Forceps Scissors is absent from the PDF; the public variant/media label now says only “Straight.” Its stable slug/identity remains unchanged to preserve the existing route. All six existing artwork assets were visually compared with the physical page; their page source and prior approval are now explicit in canonical metadata.

| Source group | Reference(s) | Printed configuration | Image |
|---|---|---|---|
| Fahlbusch Micro Scissors | `38-2401` | 16.5 cm; horizontal cutting | `punches-fahlbusch` |
| Nicola Forceps | `38-2410` | 16.5 cm; spoon-shaped | `punches-nicola-spoon-shaped` |
| Nicola Forceps Scissors | `38-2402` | 16.5 cm; straight | `punches-nicola-biopsy-straight` (legacy asset ID) |
| Yasargil-Nicola Forceps | `038-2420` | 16.5 cm | `punches-yasargil-nicola` |
| Citelly Laminectomy Punches | `38-2501`–`38-2503` | 8 cm shaft; 1/2/3 mm openings | `punches-citelly` |
| Beyer Laminectomy Punch | `38-2510` | 9.5 cm shaft; 1.5 mm opening | `punches-beyer` |

## Punches — physical page 5 / printed page 4

The source page lists a Kerrison Punch cutting upwards at 90° with a 9.0 cm dimension and 3.0/4.0/5.0/6.0 mm openings. It also lists Hajek-Kofler Punches cutting upwards and downwards at 90°, each with a 14.0 cm dimension and 3.5/4.0 mm openings. The three source-image crops were made from their exact PDF illustrations, visually checked against the page, and cleaned only to exclude nearby size callouts and neighboring artwork. Names and dimensions stay within the source wording; no additional clinical use is inferred.

| Source group | References | Printed configuration | Image |
|---|---|---|---|
| Kerrison Punch, upwards cutting 90° | `38-2601`–`38-2604` | 9.0 cm; 3/4/5/6 mm | `punches-kerrison-upward-90` |
| Hajek-Kofler Punch, upwards cutting 90° | `38-2701`–`38-2702` | 14.0 cm; 3.5/4.0 mm | `punches-hajek-kofler-upward-90` |
| Hajek-Kofler Punch, downwards cutting 90° | `38-2711`–`38-2712` | 14.0 cm; 3.5/4.0 mm | `punches-hajek-kofler-downward-90` |

## Punches — physical page 6 / printed page 5

The Ferris-Smith-Kerrison table is one product group with two upward-cutting angles, six jaw widths, and three shaft lengths. The 36 printed references map row-by-row to the exact angle, width, and length. The inset explicitly states that the optional ring handle is ordered by appending `+R`; that is kept as an ordering suffix, not represented as 36 extra SKUs. The square public image is cropped from the source's main instrument illustration, excluding the ring-handle inset and configuration callouts; it was visually compared with the full page render.

| Source configuration | References | Image |
|---|---|---|
| Upwards cutting 90° · 1–6 mm · 15.2/18.0/20.3 cm | `38-2801`–`38-2806`, `38-2811`–`38-2816`, `38-2821`–`38-2826` | `punches-ferris-smith-kerrison` |
| Upwards cutting 40° · 1–6 mm · 15.2/18.0/20.3 cm | `38-2901`–`38-2906`, `38-2911`–`38-2916`, `38-2921`–`38-2926` | `punches-ferris-smith-kerrison` |

The configuration selector exposes three independent source-backed axes—Direction, Size, and Shaft Length—so the 36 combinations remain individually selectable and quoted with their exact reference.

## Scissors — physical page 2 / printed page 1

The source page visually labels the upper row as Iris and the lower row as Stevens. This reverses the prior flattened-text association and the old code table in `scissors-batch-01-sources.md`; the historical asset-grade decisions remain intact, but those old code assignments are superseded by this row mapping.

| Source group | Codes | Size | Source-supported direction | Canonical asset family |
|---|---|---|---|---|
| Iris, Regular | `04-0800`, `04-0810`, `04-0802`, `04-0812` | 9.5 cm (`0800/0810`); 11.5 cm (`0802/0812`) | Straight (`0800/0802`); Curved (`0810/0812`) | `scissors-iris-regular-{straight,curved}` |
| Iris, Super Cut | `05-0800`, `05-0810`, `05-0802`, `05-0812` | 9.5 cm (`0800/0810`); 11.5 cm (`0802/0812`) | Straight (`0800/0802`); Curved (`0810/0812`) | `scissors-iris-super-cut-{straight,curved}` |
| Iris, Tungsten Carbide | `06-0800`, `06-0810`, `06-0802`, `06-0812` | 9.5 cm (`0800/0810`); 11.5 cm (`0802/0812`) | Straight (`0800/0802`); Curved (`0810/0812`) | `scissors-iris-tungsten-carbide-{straight,curved}` |
| Stevens, Regular | `04-0901`, `04-0911` | 10.5 cm | Straight (`0901`); Curved (`0911`) | `scissors-stevens-regular-{straight,curved}` |
| Stevens, Super Cut | `05-0901`, `05-0911` | 10.5 cm | Straight (`0901`); Curved (`0911`) | `scissors-stevens-super-cut-{straight,curved}` |
| Stevens, Tungsten Carbide | `06-0901`, `06-0911` | 10.5 cm | Straight (`0901`); Curved (`0911`) | `scissors-stevens-tungsten-carbide-{straight,curved}` |

The corresponding full-body asset files retain their existing documented `strong-match` or `acceptable-similar` grades and transparent backgrounds. The straight Iris Regular and straight Stevens Super Cut assets were directly opened and compared to the source page during this pass; five representative reference routes also loaded their mapped images in the browser. Curved forms retain their prior approved source limitations rather than being relabeled as exact.

## Scissors — physical page 3 / printed page 2

The full printed page was rendered and visually reviewed. It contains six distinct finish/photo groups. The OP Scissors tables list 12/14/17 cm, Straight/Curved, and three blade-edge combinations (`Sh/Sh`, `Sh/Bl`, `Bl/Bl`); each finish therefore has 18 selectable references. The three Mayo tables list 14.5/17/20/23 cm Straight/Curved, with eight references per finish and no separate blade field. The original 24 Woo parent rows represented only size and hid direction/edge identity in the parent grouping; the corrected public model is six canonical products with all 78 references.

| Source group | Source-listed configurations | Image asset |
|---|---|---|
| OP Scissors, Regular | 18 references; 12/14/17 cm × Straight/Curved × Sh/Sh, Sh/Bl, Bl/Bl | `scissors-op-regular` |
| OP Scissors, Super Cut | Same 18-reference matrix in the 05-series | `scissors-op-super-cut` |
| TC OP Scissors | Same 18-reference matrix in the 06-series | `scissors-op-tungsten-carbide` |
| Mayo Scissors, Regular | 8 references; 14.5/17/20/23 cm × Straight/Curved | `scissors-mayo-regular` |
| Mayo Scissors, Super Cut | Same 8-reference matrix in the 05-series | `scissors-mayo-super-cut` |
| TC Mayo Scissors | Same 8-reference matrix in the 06-series | `scissors-mayo-tungsten-carbide` |

The 78-row inventory records each exact SKU, size, direction, and OP blade combination, plus the old Woo parent identity for safe reconciliation. Six transparent source crops were visually compared together with the rendered PDF page and the live Product Detail; the image is a true source crop, not generated or substituted photography. Runtime tests verify all 78 Woo variations and the selectable labels/images; browser checks resolve representative references from all six groups in English and Arabic.

## Scissors — physical page 5 / printed page 4

This page was reviewed visually at full-page resolution. Its text layer corroborates the printed references, sizes, and straight/curved labels; the source image placements resolve each unambiguous product photo. Eight logical pattern/finish products and 22 configurations are now in canonical data, with product cutouts extracted from the exact page. The image-source files and reviewed page provenance are included in each canonical row.

| Source group | Codes | Size | Source image used |
|---|---|---|---|
| Sims, Regular | `04-0701`, `04-0711`, `04-0702`, `04-0712` | 20/23 cm | `image-0109.png` — silver Sims photo |
| Sims, Super Cut | `05-0701`, `05-0711`, `05-0702`, `05-0712` | 20/23 cm | `image-0111.png` — black-handle Sims photo |
| Sims, Tungsten Carbide | `06-0701`, `06-0711`, `06-0702`, `06-0712` | 20/23 cm | `image-0113.png` — gold-handle Sims photo |
| Jameson, Regular | `04-1501`, `04-1511` | 14.5 cm | `image-0115.png` — silver horizontal Jameson photo |
| Jameson, Super Cut | `05-1501`, `05-1511` | 14.5 cm | `image-0119.png` — black-handle horizontal Jameson photo |
| Jameson, Tungsten Carbide | `06-1501`, `06-1511` | 14.5 cm | `image-0117.png` — gold-handle horizontal Jameson photo |
| Goldman Fox, Regular | `04-1502`, `04-1512` | 13 cm | `image-0123.png` — silver Goldman Fox photo |
| Goldman Fox, Super Cut | `05-1502`, `05-1512` | 13 cm | `image-0121.png` — black-handle Goldman Fox photo |

**Unresolved source conflict — not published:** the last two rows `06-1502` and `06-1512` are printed beneath a “TC Jameson Scissors” heading, but are visually placed in the Goldman Fox block and follow its code series. The page supplies an additional gold vertical image in this area, but assigning the identity “TC Goldman Fox” would require inference. Both codes and that image remain outside canonical data pending owner/source confirmation; the inventory preserves the printed label and conflict explicitly.

The coverage check now validates the 22 clear configurations, the eight page-4 image IDs, the existence of AVIF/WebP files, and their PDF-page provenance. It also asserts that the two unresolved codes have not leaked into canonical product data.

## Scissors — physical page 6 / printed page 5

All 42 printed references on this page are visually clear. Image placements were checked against the page SVG and extracted color/alpha pairs; all nine product assets are exact crops from this page.

| Source group | Codes | Size / configuration | Source image used |
|---|---|---|---|
| Kilner, Regular | `04-1601`, `04-1611`, `04-1602`, `04-1612`, `04-1603`, `04-1613` | 12/13/15 cm; Straight/Curved | `image-0130.png` |
| Kilner, Super Cut | `05-1601`, `05-1611`, `05-1602`, `05-1612`, `05-1603`, `05-1613` | 12/13/15 cm; Straight/Curved | `image-0134.png` |
| Kilner, Tungsten Carbide | `06-1601`, `06-1611`, `06-1602`, `06-1612`, `06-1603`, `06-1613` | 12/13/15 cm; Straight/Curved | `image-0132.png` |
| Kelly, Regular | `04-2701`, `04-2711`, `04-2702`, `04-2712`, `04-2703`, `04-2713` | 16/14/18 cm; Straight/Curved | `image-0141.png` |
| Kelly, Super Cut | `05-2701`, `05-2711`, `05-2702`, `05-2712`, `05-2703`, `05-2713` | 16/14/18 cm; Straight/Curved | `image-0143.png` |
| Kelly, Tungsten Carbide | `06-2701`, `06-2711`, `06-2702`, `06-2712`, `06-2703`, `06-2713` | 16/14/18 cm; Straight/Curved | `image-0136.png` |
| Gorney, Regular | `04-3301`, `04-3311` | 19 cm; Straight/Curved | `image-0138.png` |
| Gorney, Super Cut | `05-3301`, `05-3311` | 19 cm; Straight/Curved | `image-0147.png` |
| Gorney, Tungsten Carbide | `06-3301`, `06-3311` | 19 cm; Straight/Curved | `image-0145.png` |

The active WooCommerce catalogue now contains the nine page-5 products and all 42 variations. The runtime test checks the source image, every SKU, size, direction, stable import identity, and idempotent second import.

## Scissors — physical page 7 / printed page 6

The page contains 15 clear references across seven public products. The source spells the first label “Stitich”; the obvious printed typo is normalized to “Stitch” in the public product title and recorded in the inventory notes.

| Source group | Codes | Size / configuration | Source image used |
|---|---|---|---|
| Stitch, Regular | `04-2901`, `04-2902`, `04-2903` | 9, 12.5, 14 cm | `image-0157.png` |
| Bandage, Regular | `04-3101`, `04-3102`, `04-3103` | 14, 18, 20 cm | `image-0154.png` |
| Universal Bandage | `04-3111`, `04-3112`, `04-3113` | 14, 18, 20 cm | `image-0152.png` |
| Braun Stadler | `04-2501`, `04-2502` | 14.0, 21.5 cm | `image-0165.png` |
| Ferguson | `04-2201`, `04-2202` | 18 cm; Right CVD / Front CVD | Full instrument `image-0160.png`, paired with the exact code-specific detail from `image-0167.png` / `image-0168.png` |
| Episiotomy, Regular | `04-2300` | 18 cm | `image-0163.png` |
| Episiotomy, Tungsten Carbide | `06-2300` | 18 cm, TC | `image-0169.png` |

The two Ferguson variation images are composed from the full product photo plus each printed code’s source-page detail crop, avoiding an enlarged low-resolution detail-only image while retaining the exact source distinction. The local runtime test verifies these variation-specific attachments and the two Episiotomy products as simple (single-reference) quoteable items.

## Scissors — physical page 8 / printed page 7

The page was inspected as a full-page render and its SVG image placement was compared with the extracted source cutouts. Fourteen references are present. Regular and TC finishes have distinct instrument cutouts and remain separate selectable products; the two Dean sizes remain size variations under their matching finish product. The Goldman side-curved and front-curved patterns remain separate products, with Regular/TC finishes split as in the established catalogue grouping.

| Product | References | Size / shape | Source image used |
|---|---|---|---|
| Wire Cut Scissors, Regular | `04-3000` | 12 cm | `image-0185.png` |
| TC Wire Cut Scissors | `06-3000` | 12 cm, TC | `image-0187.png` |
| Bee Bee Scissors, Regular | `04-3010` | 11 cm | `image-0182.png` |
| TC Bee Bee Scissors | `06-3010` | 11 cm, TC | `image-0189.png` |
| Dean Scissors, Regular | `04-3501`, `04-3502` | 15/17 cm | `image-0180.png` |
| TC Dean Scissors | `06-3501`, `06-3502` | 15/17 cm, TC | `image-0196.png` |
| Locklin Scissors, Regular | `04-3600` | 16.5 cm | `image-0177.png` |
| TC Locklin Scissors | `06-3600` | 16.5 cm, TC | `image-0178.png` |
| Goldman Scissors, Side Curved, Regular | `04-1800` | 11 cm, side curved | `image-0205.png` |
| TC Goldman Scissors, Side Curved | `06-1800` | 11 cm, side curved, TC | `image-0198.png` |
| Goldman Scissors, Front Curved, Regular | `04-1801` | 11 cm, front curved | `image-0203.png` |
| TC Goldman Scissors, Front Curved | `06-1801` | 11 cm, front curved, TC | `image-0200.png` |

Eight embedded landscape cutouts are rotated to match their source-page placement before normalization; all 12 public image pairs were reviewed together against the page render. Three additional small detail crops shown on the page are not used as standalone public product images. The importer runtime test verifies all 12 parent identities, all 14 SKUs, the four Dean size variations, ten simple single-reference products, and each exact source image.

## Scissors — physical page 9 / printed page 8

The page shows three Heyman finishes at 18 cm and three Fomon finishes at 14 cm and 16 cm. The six product cutouts were matched to the rendered page and SVG placements; the three Fomon source images are rotated in the PDF and were normalized to match their visible page orientation.

| Product | References | Size / finish | Source image used |
|---|---|---|---|
| Heyman Scissors | `04-3202` | 18 cm, Regular | `image-0212.png` |
| Heyman Scissors, Super Cut | `05-3202` | 18 cm, Super Cut | `image-0214.png` |
| TC Heyman Scissors | `06-3202` | 18 cm, Tungsten Carbide | `image-0216.png` |
| Fomon Scissors | `04-3203`, `04-3204` | 14/16 cm, Regular | `image-0210.png` |
| Fomon Scissors, Super Cut | `05-3203`, `05-3204` | 14/16 cm, Super Cut | `image-0220.png` |
| TC Fomon Scissors | `06-3203`, `06-3204` | 14/16 cm, Tungsten Carbide | `image-0218.png` |

The three Heyman products are single-reference simple products; each Fomon finish is one variable product with the two printed sizes. The isolated WordPress importer test verifies all six identities, nine SKUs, size configuration, and image assignments. The live browser journey resolves all nine references and confirms the Heyman quote line retains its product name and image.

## Scissors — physical page 10 / printed page 9

The page shows Regular and Super Cut versions of Iris and Steven Ribbon Scissors, each with 12 cm Straight/Curved references. It also shows Regular and Tungsten Carbide Micro Scissors across 10/12 cm and 15/18/20 cm blocks. Those repeated Micro Scissors labels represent one selectable product per finish; the compact and long blocks use visibly different source images, now assigned to the matching sizes. The final 15/18/20 cm TC block is captioned “Micro Scissors” in the source but carries T-suffixed codes and the same gold-finish instrument as the explicitly captioned TC block above; the canonical public title is “TC Micro Scissors” and this normalization is recorded as a source nuance.

| Product | References | Size / shape | Source image used |
|---|---|---|---|
| Iris Ribbon Scissors | `04-1050`, `04-1051` | 12 cm; Straight/Curved | `image-0225.png` |
| Iris Ribbon Scissors, Super Cut | `05-1050`, `05-1051` | 12 cm; Straight/Curved | `image-0232.png` |
| Steven Ribbon Scissors | `04-1060`, `04-1061` | 12 cm; Straight/Curved | `image-0227.png` |
| Steven Ribbon Scissors, Super Cut | `05-1060`, `05-1061` | 12 cm; Straight/Curved | `image-0234.png` |
| Micro Scissors, Regular | `08-0601`, `08-0611`, `08-0602`, `08-0612`, `08-1101`, `08-1111`, `08-1102`, `08-1112`, `08-1103`, `08-1113` | 10/12/15/18/20 cm; Straight/Curved | Compact `image-0230.png`; long `image-0241.png` |
| Micro Scissors, Tungsten Carbide | `08-0601T`, `08-0611T`, `08-0602T`, `08-0612T`, `08-1101T`, `08-1111T`, `08-1102T`, `08-1112T`, `08-1103T`, `08-1113T` | 10/12/15/18/20 cm; Straight/Curved | Compact `image-0236.png`; long `image-0238.png` |

The four ribbon source images are rotated clockwise 90 degrees to match the page’s upright layout; the low-level detached blade details are part of the supplier’s embedded cutout and remain preserved. The importer test checks all 28 real WooCommerce variations and their attributes, including the six long-size references whose image differs from the parent’s compact default. Live browser tests select each reference and confirm the displayed source image, product identity, and quotation behavior. Local WooCommerce now contains 159 published canonical parents and 395 variations; source reconciliation is idempotent with no pending action or blocker.

## Scissors — physical page 11 / printed page 10

This is the last Scissors product page. Regular and Tungsten Carbide Pottsmith Scissors each list six distinct tip configurations. The canonical selector follows the adjacent code table’s `120° Angled` wording for `04-3705` / `06-3705`; the embedded image-strip labels for those rows read `125°`. The discrepancy is explicitly recorded for owner confirmation; the conflicting degree text is not reproduced in the magnified tip image.

| Product | References | Configuration | Source image composition |
|---|---|---|---|
| Pottsmith Scissors | `04-3701`–`04-3705`, `04-3902` | 25° / 45° / 60° / 90° / 120° Angled / Flat Angled | Full Regular instrument `image-0249.png` plus exact tip from `image-0247.png` or Flat Angled `image-0252.png` |
| TC Pottsmith Scissors | `06-3701`–`06-3705`, `06-3902` | 25° / 45° / 60° / 90° / 120° Angled / Flat Angled | Full TC instrument `image-0257.png` plus exact tip from `image-0255.png` or Flat Angled `image-0260.png` |

Twelve composite image pairs preserve the whole instrument and show its selected, source-mapped tip detail. The isolated importer and 88-reference browser journey verify all references, direction values, variation images, quote behavior, Arabic RTL, and the mobile detail route. Local WooCommerce now contains 161 published canonical parents and 407 variations.

## Scissors — physical page 4 / printed page 3

The rendered page and embedded text show three Metzenbaum finish headings: Regular, Super Cut, and Tungsten Carbide. Each finish contains 11, 14, and 16 cm short instruments plus 18, 20, and 23 cm long instruments; every size is offered Straight and Curved, and the listed point style is Blunt. The public product grouping follows the finish panels, with size/direction/point style represented as selectable WooCommerce attributes.

| Product | References | Configuration | Exact source image assignment |
|---|---|---|---|
| Metzenbaum Scissors, Regular | `04-1901`, `04-1911`, `04-1902`, `04-1912`, `04-1909`, `04-1919`, `04-1903`, `04-1913`, `04-1904`, `04-1914`, `04-1905`, `04-1915` | 11/14/16/18/20/23 cm; Straight/Curved; Blunt | `scissors-metzenbaum-regular-short` for 11/14/16 cm; `scissors-metzenbaum-regular-long` for 18/20/23 cm |
| Metzenbaum Scissors, Super Cut | `05-1901`, `05-1911`, `05-1902`, `05-1912`, `05-1909`, `05-1919`, `05-1903`, `05-1913`, `05-1904`, `05-1914`, `05-1905`, `05-1915` | 11/14/16/18/20/23 cm; Straight/Curved; Blunt | `scissors-metzenbaum-super-cut-short` for 11/14/16 cm; `scissors-metzenbaum-super-cut-long` for 18/20/23 cm |
| TC Metzenbaum Scissors | `06-1901`, `06-1911`, `06-1902`, `06-1912`, `06-1909`, `06-1919`, `06-1903`, `06-1913`, `06-1904`, `06-1914`, `06-1905`, `06-1915` | 11/14/16/18/20/23 cm; Straight/Curved; Blunt | `scissors-metzenbaum-tungsten-carbide-short` for 11/14/16 cm; `scissors-metzenbaum-tungsten-carbide-long` for 18/20/23 cm |

All six transparent crops were extracted from this physical page, visually compared with the source layout, and kept at their source resolution (no upscaling). The live browser verifies exact-code search, all three finish identities, size/direction/point selectors, and the short-to-long image change in English and Arabic; the 390px detail route has no horizontal overflow. The six prior straight/curved Woo parents were safely grouped into three canonical parents while preserving all 36 variation IDs/SKUs; each curved legacy parent remains as a hidden variation-aware quote alias. The quote drawer recovers the canonical product name, `18 cm · Curved · Blunt` configuration, and quantity for a persisted pre-migration line.

## Knives — physical pages 2–4 / printed pages 1–3

The first three printed Knives pages were directly visually transcribed and checked against the existing media source ledger (`knives-batch-01-sources.md`). The source images on these pages distinguish body geometry/configuration, including the separate Round Straight/Curved handles and Keyes set; these remain distinct canonical products or variations as the source shows.

| Printed page | Product groups represented | References |
|---|---|---|
| 1 | Scalpel handles No. 3, No. 4, No. 7; Micro Surgery; No. 3 Long / Long Curved; No. 4 Long; Liston Knife | `18-0103`, `18-0103S`, `18-0104`, `18-0104S`, `18-0107`, `18-0202`, `18-0103L`, `18-0113L`, `18-0104L`, `18-0401`–`18-0404` |
| 2 | Scalpel Handle No. 9; Hexagonal; Round Straight; Round Curved; Adjustable Long; Adjustable Short | `18-0109`, `18-0646`, `18-0644`, `18-0645`, `18-0647`, `18-0648` |
| 3 | Saalfeld Comedo Extractor; Fox Lupus Curettes; Keyes Dermal Punches; Keyes Dermal Punch Set | `19-0400`, `19-0503`–`19-0506`, `19-0702`–`19-0708`, `19-0800` |

The image-family match grades/approval decisions for these page groups are retained from the earlier client-approved Knives ledger. The current pass confirms the visual page-to-code/name mapping and that the live browser renders the reviewed reference assets; a complete all-family/all-image review is still outstanding.

## Non-destructive live identity migration

The local migration preserved existing parent and variation identities, recorded old slugs for WordPress redirects, and retained historical duplicates as hidden draft aliases. The Scissors page-2 reconciliation collapsed 24 source parents to six canonical products without deleting any of the 78 original variation records; 18 redundant parent records remain hidden as aliases. Page 3 collapsed six source parents into three finish products while preserving all 36 variation records and retaining three curved aliases. Saved quote lines from both pages hydrate to the canonical parent/name/configuration/image and retain their quantity. The public server handoff independently validates the alias, target parent, variation ID, and exact SKU; submitted display metadata is never treated as commercial identity.

| Existing local record | Source-correct state |
|---|---|
| Ten crossed Iris/Stevens Scissors parent rows | Source-correct names, slugs, and source-matching product assets; IDs/SKUs retained |
| Product ID `11`, Stevens Regular | Linked to `product-scissors-stevens-regular`; existing variations `04-0901` and `04-0911` retained |
| Product ID `11` variations `04-0901` / `04-0911` | Repaired the two stale source-owned Iris image assignments to the source-mapped Stevens Regular straight/curved assets; unrelated or manually owned media is not replaced |
| Product ID `193`, historical duplicate `18-0644` No. 3 record | Draft/hidden, Woo SKU cleared, alias metadata retained to the one public Round Scalpel Handle — Straight target |
| Scissors page-2 legacy parents | 24 old OP/Mayo parents grouped into six source-faithful products; 18 old parent rows retained as hidden draft aliases; all 78 variation IDs/SKUs preserved |
| Scissors page-2 saved quote lines | 57 exact parent+variation aliases hydrate to the new canonical parent; server submission still validates the published variation and SKU |
| Scissors page-3 Metzenbaum parents | Six source parents grouped into three finish-level products; all 36 variation IDs/SKUs retained; three curved parents remain hidden aliases |
| Scissors page-3 saved quote lines | 18 exact variation aliases hydrate to the finish-specific product name and human-readable size/direction/point-style configuration |

The migration also repaired a WooCommerce attribute-key mismatch detected in the live browser: the hyphenated `Blade Configuration` parent axis expects the sanitized `blade-configuration` variation key, not the underscore spelling. The importer and migration now use the same key, and a reversible runtime regression injects the old form, proves the dry run identifies only that exact generated mismatch, and verifies the repair is idempotent.

The first active-browser verification found the stale variation assignments because the parent gallery initially masked the variation-level mismatch. The reconciler now reports the source-owned variation-media repair in dry-run output before applying it. The browser regression explicitly selects `04-0911`, checks the curved image on Product Detail, adds it to the quote, and confirms the same product name/reference/image on the quotation-request list. The product-detail selector and Shop quick-selection dialog also update their image from the selected variation rather than retaining the parent image.

## Remaining blockers

- 64 product pages across the five source PDFs still need explicit visual transcription and exact code-to-canonical comparison. Knives physical page 10 / printed page 9 has 16 legible headings and 32 codes, and physical page 11 / printed page 10 has 23 headings and 46 codes; both source pages use low-resolution raster artwork split around captions, so no exact per-group/S1-S2 image mapping has been proved and those 78 references remain held out of canonical/public data. The Scissors printed-page-4 identity conflict above and the page-10 120°/125° image/table discrepancy are separately unresolved even though their page references have been transcribed.
- The overall inventory must reconcile all printed product entries (not just these references) and explain valid repeated codes or exceptions.
- Every existing product image, including the prior `acceptable-similar` set, still needs a per-product visual comparison and source decision; this ledger does not certify the full Shop image set.
- The strict PDF gate must remain red until the unresolved page/reference rows are reviewed and reconciled.

## Knives — physical page 10 / printed page 9 (held for image mapping)

Direct visual review confirms sixteen readable product headings and 32 references. The exact printed names and code pairs are retained in the review inventory:

| Printed heading | References |
|---|---|
| Goldman-Fox N.7 | `374/7 S1`, `374/7 S2` |
| Goldman-Fox N.8 | `374/8 S1`, `374/8 S2` |
| Goldman-Fox N.9 | `374/9 S1`, `374/9 S2` |
| Goldman-Fox N.11 | `374/11 S1`, `374/11 S2` |
| Buck 3-4 | `375/4 S1`, `375/4 S2` |
| Buck 5-6 | `375/6 S1`, `375/6 S2` |
| Sanders 1/2 | `376/2 S1`, `376/2 S2` |
| Sanders 4/5 | `376/5 S1`, `376/5 S2` |
| USC Towner 19/20 | `388/20 S1`, `388/20 S2` |
| Crane-Caplan CK3 | `389/3 S1`, `389/3 S2` |
| Kirkland 16 Left | `341/1 S1`, `341/1 S2` |
| Kirkland 15 Right | `341/2 S1`, `341/2 S2` |
| Orban Left | `342/1 S1`, `342/1 S2` |
| Orban Right | `342/2 S1`, `342/2 S2` |
| Kirkland 15-16 | `343/3 S1`, `343/3 S2` |
| Orban 1/2 | `347/3 S1`, `347/3 S2` |

The PDF embeds all page artwork in one low-resolution raster panel. The two rows of tool artwork are interrupted by the printed captions, and trial crops include neighboring image fragments; the source does not presently prove which drawing belongs to each S1/S2 code. The inventory records the clear names/codes as unresolved rather than publishing a guessed product grouping or image. A higher-resolution source or a reliable source-level crop/mapping is required before these rows can enter the canonical catalogue.

## Knives — physical page 11 / printed page 10 (held for image mapping)

Visual review and local text extraction (which returns only printed page number 10) confirm 23 product headings and 46 S1/S2 references. Six numbered 490-series groups show two aligned diameter labels; these are recorded against their exact S1/S2 references rather than left as uncategorized numeric text.

| Printed heading | References | Printed diameters |
|---|---|---|
| Ward 1 | `440/1 S1`, `440/1 S2` | — |
| Ward 1S | `440/2 S1`, `440/2 S2` | — |
| Ward 2 | `440/3 S1`, `440/3 S2` | — |
| Hollenback 1/2 | `441/2 S1`, `441/2 S2` | — |
| Hollenback 3 | `441/3 S1`, `441/3 S2` | — |
| Hollenback 3S | `441/4 S1`, `441/4 S2` | — |
| USC 2 | `443/0 S1`, `443/0 S2` | — |
| 104 | `445/4 S1`, `445/4 S2` | — |
| 3-SHO | `445/1 S1`, `445/1 S2` | — |
| SHO-A | `445/3 S1`, `445/3 S2` | — |
| Wiland 8 | `445/8 S1`, `445/8 S2` | — |
| SPR18 | `447/0 S1`, `447/0 S2` | — |
| Frahm 0/1 | `442/1 S1`, `442/1 S2` | — |
| Frahm 2/3 | `442/0 S1`, `442/0 S2` | — |
| Interproximal 1 IPC1 | `444/1 S1`, `444/1 S2` | — |
| Interproximal Off-Angle | `444/2 S1`, `444/2 S2` | — |
| Mercury | `446/1 S1`, `446/1 S2` | — |
| 0 | `490/0 S1`, `490/0 S2` | `1,7 mm`, `1,7 mm` |
| 89/92 | `490/1 S1`, `490/1 S2` | `2 mm`, `2,4 mm` |
| 4/5 | `490/2 S1`, `490/2 S2` | `2,5 mm`, `2 mm` |
| WACD | `490/3 S1`, `490/3 S2` | `2,1 mm`, `2,6 mm` |
| 3/6 | `490/4 S1`, `490/4 S2` | `2,7 mm`, `3 mm` |
| 110 | `490/5 S1`, `490/5 S2` | `2 mm`, `2 mm` |

As on physical page 10, these references stay in the review inventory only. The raster panel separates product art around its headings, and no reliable source-level link between the individual S1/S2 codes and isolated drawings is currently available. Do not import the rows or attach a guessed image until that mapping is established.

## Knives — physical page 12 / printed page 11

The page was rendered and visually inspected. Its eight entries have individually embedded art that can be extracted and matched to the printed names; unlike physical pages 10–11, the source provides a defensible per-entry image mapping. The source spelling “Langebeck” is retained. Bier is noted as supplied with three blades in 4/6/8 mm; Goulian is noted as supplied with three blades. These are descriptive source notes, not additional selectable configurations or separate catalogue SKUs.

| Printed heading | Public product name | Reference | Size | Reviewed image asset |
|---|---|---|---|---|
| Satterlee | Satterlee, 29 cm | `45-6007` | 29 cm | `knives-satterlee` |
| Langebeck | Langebeck, 23.5 cm | `45-6008` | 23.5 cm | `knives-langebeck` |
| Bier | Bier, 42 cm | `45-6009` | 42 cm | `knives-bier` |
| Charriere | Charriere, 27 cm | `45-6010` | 27 cm | `knives-charriere` |
| Goulian | Goulian, 18 cm | `45-6011` | 18 cm | `knives-goulian` |
| Silver | Silver, 19 cm | `45-6012` | 19 cm | `knives-silver` |
| Braithwaite | Braithwaite, 31.5 cm | `45-6013` | 31.5 cm | `knives-braithwaite` |
| Humby | Humby, 36.5 cm | `45-6014` | 36.5 cm | `knives-humby` |

All eight transparent image pairs were extracted from the physical-page-12 PDF artwork, orientation-corrected where the PDF embedding was inverted, and visually compared to the rendered source page. The canonical product records and audit inventory identify the PDF/page provenance and asset ownership. The image art is source-limited in resolution; it has not been replaced with generated imagery or presented as a higher-resolution source than it is. Test-first grouping, live exact-reference search, detail-page rendering, and quote identity/quantity checks pass for the added page in English and Arabic at the tested mobile width. The eight products were added safely (8 created; prior 165 updated; 173 total) and are included in the later 186-product importer/idempotency verification.

## Knives — physical page 13 / printed page 12

The page was rendered at high resolution and visually transcribed. It lists 13 individually illustrated simple products with exact slash-form catalogue references and printed lengths. The source image is a single 723×999 raster; its narrow original instrument details are retained at native pixel scale, cropped by the printed columns, and padded onto square near-white canvases to fit the existing gallery without the gallery zooming/cropping the instrument. No product geometry was stretched, generated, or replaced. The source repeats names across distinct shapes/length entries; printed names are kept as-is, with the reference code distinguishing each product.

| Printed heading | Public product name | Reference | Printed length | Reviewed image asset |
|---|---|---|---|---|
| Le Cron | Le Cron, 165 mm | `700/101` | 165 mm | `knives-le-cron-700-101` |
| Le Cron | Le Cron, 160 mm | `700/102` | 160 mm | `knives-le-cron-700-102` |
| Le Cron | Le Cron, 160 mm | `700/103` | 160 mm | `knives-le-cron-700-103` |
| MSY | MSY, 145 mm | `700/104` | 145 mm | `knives-msy-700-104` |
| MSY | MSY, 155 mm | `700/105` | 155 mm | `knives-msy-700-105` |
| Le Cron | Le Cron, 160 mm | `700/106` | 160 mm | `knives-le-cron-700-106` |
| Hylin | Hylin, 135 mm | `700/107` | 135 mm | `knives-hylin-700-107` |
| Hylin | Hylin, 145 mm | `700/108` | 145 mm | `knives-hylin-700-108` |
| Hylin | Hylin, 135 mm | `700/109` | 135 mm | `knives-hylin-700-109` |
| Zahle | Zahle, 120 mm | `700/110` | 120 mm | `knives-zahle-700-110` |
| Zahle | Zahle, 130 mm | `700/111` | 130 mm | `knives-zahle-700-111` |
| Zahle | Zahle, 125 mm | `700/112` | 125 mm | `knives-zahle-700-112` |
| Gritman | Gritman, 180 mm | `700/113` | 180 mm | `knives-gritman-700-113` |

The Gritman source illustration includes the long spatula and its adjacent short blade; both are present in the public crop. The background was harmonized so the components read as one illustration, without altering either silhouette. The crop test and live exact-reference search/detail checks verify all 13 simple products, 600×600 gallery attachments, correct source paths, a quantity-2 quote line, and Arabic RTL at 390px.

## Knives — physical page 14 / printed page 13

The embedded 753×976 source raster was inspected directly. Four captions are complete enough to publish independently; eleven other references remain held in the inventory because the source provides no product name for them or leaves the numeric axes undefined. The withheld codes are not added to canonical data.

| Printed label | Public product name | Reference | Printed size | Reviewed image asset |
|---|---|---|---|---|
| Weston | Weston | `700/120` | — | `knives-weston-700-120` |
| Flexible | Flexible | `700/121` | — | `knives-flexible-700-121` |
| Thin | Thin | `700/122` | — | `knives-thin-700-122` |
| Spatula 8x | Spatula 8x, 230 mm | `700/131` | 230 mm | `knives-spatula-8x-700-131` |

All four assets are direct, native-scale crops of the matching source illustrations, padded to square gallery canvases without deformation. Eleven references remain held: `700/114`–`700/119`, `700/132`–`700/136`. The inventory preserves every visible number/caption and a concrete reason not to infer product names or the meaning of unlabeled measurements. Static grouping and live exact-code/detail/image checks pass for the four independently verifiable entries.

## Knives — physical page 15 / printed page 14

The embedded 952×540 source raster clearly associates the seven references below with four products. Fahnenstock, Lessmann, and the source caption “With bowl” each have two length configurations with distinguishable illustrations; Gritmann uses the catalogue's double-n spelling and remains a separate source identity from the earlier Gritman entry.

| Printed heading | Public product name | Reference | Printed length | Reviewed image asset |
|---|---|---|---|---|
| Fahnenstock | Fahnenstock | `700/601` | 125 mm | `knives-fahnenstock-700-601` |
| Fahnenstock | Fahnenstock | `700/602` | 175 mm | `knives-fahnenstock-700-602` |
| Lessmann | Lessmann | `700/605` | 125 mm | `knives-lessmann-700-605` |
| Lessmann | Lessmann | `700/606` | 175 mm | `knives-lessmann-700-606` |
| With bowl | With bowl | `700/603` | 125 mm | `knives-with-bowl-700-603` |
| With bowl | With bowl | `700/604` | 170 mm | `knives-with-bowl-700-604` |
| Gritmann | Gritmann, 170 mm | `700/614` | 170 mm | `knives-gritmann-700-614` |

Images are direct crops of the corresponding product and adjacent line-art views where present. The crop sheet and actual browser rendering were visually inspected. Exact variation search now retains the matched SKU in autocomplete and carries it to Product Detail so the corresponding size/image is preselected; the quote line preserves product name, chosen reference, quantity, and selected image. Local import added eight parents total across printed pages 13–14 (8 created / 186 updated / 194 total). The current database contains 194 published canonical parents and 484 published variations; all eleven added SKUs resolve with the expected parent, size, and mounted source image. EN desktop and Arabic 390px Product Detail browser checks pass.
