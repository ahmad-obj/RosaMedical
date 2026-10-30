# Rosa Medical: phone and tablet audit and proposed direction

> **Superseded — wrong source baseline.** The owner identified that this audit used the older c1ba worktree. The latest application has substantial uncommitted changes under /home/mmm/Projects/RosaMedical. Counts, measurements, and screenshots below describe the older copy and must not be used as acceptance evidence for the latest site. Port 8088 has been restored to the original project's unmodified code with read-only mounts. A corrected baseline must be verified before mobile implementation resumes.

Date: 2026-10-26. Status: analysis and proposal only. Website source files have not been changed.

## Intent and boundaries

The owner is satisfied with the laptop presentation. The requested work is to make the existing website feel properly composed on phones and tablets: shorter banners, appropriate sizes, more useful information in view, better placement, and reliable touch behavior. Retain the components, content, brand, catalogue identities, quotation workflow, languages, and desktop presentation.

The audited application is the WordPress site served by this worktree's wordpress/dev/compose.yaml, rather than the older application in apps/web. Existing uncommitted News integration is the baseline. Measurements describe this local site's demonstration announcements and catalogue content.

## Evidence and coverage

- **176 rendered page/viewport cases:** 22 representative routes/states at eight widths: 320, 390, 430, 768, 820, 1024, 1280, and 1440 CSS px. Phone/tablet contexts enabled touch; the last two used pointer-oriented desktop contexts.
- **455 additional URL/viewport checks:** every published product in EN at 390px and AR at 320px (212 products, 424 checks); all six product-category URLs at 320/820px; all six announcement details in both languages at 320px; seven other published page URLs.
- Products include 103 simple and 109 variable products. The largest native configuration selector has 132 configurations.
- The matrix covered Home, About, Contact, Shop, News, quotation review, simple/variable/large-configuration product details, announcement readers, categories, populated/empty search, and an expected 404. All 17 published WordPress pages are represented by the primary and supplementary page checks.
- Direct touch tests exercised menu/filter/quote drawers in EN/AR at 320×780, 390×844, 820×1180, 1024×768, and 844×390. Further checks exercised carousel gestures, catalogue swipes, configuration selection, quantity changes, adding a product, and populated quotation review.
- Search autocomplete returned HTTP 200 and six live suggestions. At 390px its panel extended below the viewport before any software keyboard was present.
- No contact or quotation messages were sent. Quote interaction used disposable browser-local state.
- Phone/tablet screenshots were inspected, with desktop captures retained for reference. Bulk route sweeps are automated layout checks, rather than an individual visual review of every product.

Evidence:

- [Phone overview](mobile-responsive-2026-10-26/mobile-top-sheet.png)
- [Tablet overview](mobile-responsive-2026-10-26/tablet-top-sheet.png)
- [320px header](mobile-responsive-2026-10-26/header-320-before.png)
- [Measurements and route inventory](mobile-responsive-2026-10-26/evidence-summary.json)

This is Chromium touch emulation and synthesized touch input, not a physical iPhone/Android test. Software-keyboard occlusion, Safari rendering, safe areas, browser chrome, and device performance require the implementation verification below. Computed-font-size doubling exposed clipping risks; this is a stress test, not a completed browser-zoom conformance assessment.

## What is working

No page-level horizontal overflow occurred in the **631 matrix/sweep cases**. Every checked product route returned HTTP 200 with one visible product heading. Menu/filter opening and closing worked with touch. Drawers fit the tested viewport sizes, including landscape. The native family catalogue rail scrolled in the correct direction in EN and AR. Product and announcement images in inspected layouts used object-fit: contain.

Preserve these behaviors. Passing an overflow check alone does not establish useful proportions or adequately sized controls.

## Verified weaknesses

P1 indicates a significant mobile reading, navigation, or task-control problem. P2 indicates an important density/composition problem. These are project priorities, not a claim that every item violates a standard.

| ID | Priority | Evidence | Proposed correction |
| --- | --- | --- | --- |
| M01 | P1 | At 320px the logo renders about **10×2px EN / 13×2px AR**. Header actions squeeze the brand despite zero page overflow. At 390px it is 80×14px. | Give the brand a non-shrinking minimum. Adapt the existing quote action to its icon at the narrowest width, retaining its accessible name. Keep menu, language, and quote access. |
| M02 | P1 | Filter rows are about **22.4px high**; steppers roughly **43×34px**; Shop sort **33px high**. Some contact links have line-height-sized targets. | Use a 44px project target for clickable rows and standalone controls. Keep visual icons compact and reduce surrounding whitespace. |
| M03 | P1 | Contact input text is **11.84px**, product configuration/quantity text about **13.12px**, quotation input text **14px**. | Use 16px editable field text on touch layouts. Keep labels and metadata subordinate and readable. Verify focus and keyboard behavior on Safari. |
| M04 | P1 | Home slides do not change on synthesized horizontal touch drags in either language. Trace: pointerdown → pointercancel; touch-action is auto. Dot taps work; vertical swipes scroll. | Correct gesture ownership and cancellation/lost capture, retaining vertical panning and pinch zoom. Preserve the carousel and desktop behavior. |
| M05 | P1 | Product titles start around **y=579px at 390px** and **y=957px at 820px**. The tablet gallery takes most of a screen. Across EN products, Add to Quote starts at y=1081–1258px, median 1156px. | Shorten phone gallery frames, compact metadata/quote spacing, and use a tablet gallery/summary split where both panes fit. Keep instruments fully visible. |
| M06 | P2 | Home hero: **544px phone**, **623px at 820px**, after a 110px shell. Shop phone banner: **364px**; first cards start around **y=673px**. | Shorter content-led heroes; integrate existing Shop search more tightly and reduce stacked toolbar gaps. |
| M07 | P2 | At 390px, Home cards are about **148×467px**, initial Shop cards **169×450px**. Home cards become only **113px wide** at 320px because of nested insets. Shop is about **47,892px** tall with 212 products. At exactly 768px it drops to two columns, versus three at 820px. | Remove redundant inner padding, shorten image frames, compact metadata, and retain controls. Use two phone columns where controls fit, three tablet columns where space permits. Backend pagination is outside scope. |
| M08 | P2 | At 390px, Home is about **5516px** long and About **5194px**. Home introduction: 754px; featured block: 1649px. About's stacked cards take about 1269px. | Replace narrow fixed heights with natural content height, consistent spacing, and better image/text and tablet grid arrangements. |
| M09 | P2 | News' large stacked feature delays earlier updates. The initially open reader picker places the article heading around **y=478px** at 390px. | Smaller contained feature image and padding; initially close the existing native story disclosure on phones. Keep the physical-left desktop list and shareable URLs. |
| M10 | P2 | The empty floating quote button overlays reading content. CTA and footer together take about **970px** at 390px (278px + 692px). | Show the touch floating review control when items exist; header access remains at zero. Reserve bottom/safe-area space. Compact existing CTA/footer groups, retaining links and content. |
| M11 | P2 | At 390×844, autocomplete starts around y=405px and is 483px high, ending around y=888px. The internal list has a fixed 380px maximum height. | Bound it by available viewport space, retain internal scrolling, and verify selection with a keyboard visible. Keep the endpoint and existing component. |
| M12 | P1 | On the phone 404, the heading starts around **y=1447px** after expanded navigation: the primary shell's styles are missing. Seven non-primary published URLs include foundation pages, Sample Page, Cart, Checkout, and My account. | Make the fallback mobile shell compact and functional. Do not silently delete/redirect legacy URLs; publication/routing is a separate decision. |

Text-size stress also exposed clipped card titles/buttons and long headings despite zero root overflow. Verification must inspect clipping and overlap inside components.

## Source map

Paths are relative to wordpress/wp-content/themes/rosa-medical-child/.

| Surface | Relevant files |
| --- | --- |
| Shell, fixed narrow section sizes | header.php, footer.php, assets/css/client-preview.css, assets/css/client-preview-rtl.css |
| Cascade, conditional styles, fallback gap | functions.php |
| Home hero and rail | assets/css/home-visual-restoration.css; assets/js/home-visual-restoration.js |
| Home/About late rules | assets/css/finalization-batch-one.css; assets/css/about-live-visual-recovery.css; assets/css/live-visual-recovery.css |
| Shop/cards/filter/search | assets/css/shop-amazon-layout.css; assets/css/shop-live-visual-recovery.css; assets/js/shop-filters-autocomplete.js |
| Product detail | assets/css/product-detail-live-visual-recovery.css; assets/css/quote-selection.css; assets/js/product-detail.js |
| News | assets/css/news-live-visual-recovery.css; template-parts/client-preview/news-sidebar.php, news-page.php, news-article.php |
| Contact/Quote forms | assets/css/contact-live-visual-recovery.css; assets/css/live-visual-recovery.css; assets/css/quote-request.css |
| Floating quote control/drawer | assets/css/quote-selection.css; assets/js/quote-selection.js |
| Shared CTA | assets/css/newsletter-banner.css |

Runtime cards differ from historical file comments: use the actual DOM/cascade as the baseline. The Impeccable detector returned one generic warning about the existing Inter declaration. Changing the accepted font is outside scope.

## Recommended approach

Use shared responsive sizing plus targeted changes in existing surface stylesheets. Add one small final shared stylesheet for shell tokens, fallback/mobile shell rules, and common spacing. Keep page-specific rules in their existing files; account for the later finalization and RTL layers. Limit JavaScript changes to the confirmed touch bug, mobile News disclosure default, and responsive quote-control visibility.

This is a proposal, not implementation approval. Separate mobile templates would duplicate content and behavior. General scaling would worsen already small text/controls. Rewriting historical desktop styles would increase regression risk.

### Proposed design targets

Targets apply to the current content at normal text size. Long copy, translation, and enlarged text must expand naturally; never clip to enforce a height target.

| Element | Phone proposal | Tablet proposal |
| --- | --- | --- |
| Gutter | 12px at 320px, 16px from 360px | 24–32px |
| Normal vertical section padding | 24–36px | 32–48px |
| Main / section headings | About 28–32px / 22–26px | About 30–36px / 24–30px |
| Body / editable input text | About 15–16px / 16px | 16px / 16px |
| Standalone interaction targets | 44×44px project target, including clickable labels | Same |
| Home hero | Approximately 360–420px; compact content-led short landscape | Approximately 360–460px, adapting to height |
| About/Contact banners | Approximately 128–176px | Approximately 144–200px |
| Shop hero including search | Approximately 200–240px | Approximately 200–260px |
| Product cards | Generally 300–360px for fixtures; content/control fit outranks height | Three columns at 768/820 where controls fit |
| Product media | Approximately 192–224px, contain; title by about y=450px at 390px | Side-by-side gallery/summary where usable |
| News archive | Compact summary and smaller contained image | Balanced text/media |
| News reader | Native picker closed initially; title within first 300–340px | Side list only with comfortable article width |
| Quote review | Compact rows, single-column form | Split panels if both fit; otherwise stacked panels with paired form fields |
| CTA/footer | Natural height; aim to remove 15–25% of the current 970px | Use available columns |

### Desktop protection

Freeze pointer-desktop renders at 1024, 1280, 1366, and 1440px. Phone rules apply below 768px; tablet rules below 1024px. Changes at 1024px or wider must be limited to a verified touch condition. Short landscape needs a touch-and-height condition. Do not infer input capability from width alone.

Keep the physical-left desktop News list, catalogue ordering/filtering, product identity, quote state, factual content, and language switching. No new visual theme, replacement components, data migration, dependency installation, commit, production deployment, or publication changes.

## Verification requirements

1. Repeat the route inventory/sweep after implementation, including every product in both languages. Visually inspect simple, variable, long-name, and 132-configuration examples.
2. Test phones at 320/360/390/430; tablets at 768/820/1024; 844×390 landscape; a wide touch tablet; and breakpoint edges. Resize with drawers open.
3. Exercise touch swipes, vertical scrolling over hero/rail, interrupted gestures, drawer closing, selectors, steppers, suggestions, News disclosure, and quote state. Retain keyboard operation.
4. Test real browser text enlargement to 200%, reflow at 320 CSS px, long EN/AR labels, and internal clipping. Screenshot-only emulation does not verify gestures.
5. Compare frozen desktop screenshots and landmark geometry. Material pointer-desktop differences are regressions.
6. Check Contact/Quote focus, keyboard overlap, safe areas, and drawer scrolling on physical iOS Safari and Android Chrome. Automated confirmation/error states must use intercepted responses, without sending messages.
7. Stop this task's Compose stack after review unless asked to leave the preview running.

Standards references: WCAG [Target Size Minimum](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html) specifies 24px with exceptions; the proposal uses a more generous 44px project target. [Reflow](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html) covers retaining content/function at 320 CSS px. [Resize Text](https://www.w3.org/WAI/WCAG22/Understanding/resize-text.html) covers enlargement to 200%. Small measured controls are not automatically classified as conformance failures without considering exceptions.

## Handoff

Read the [proposed implementation plan](../superpowers/plans/2026-10-26-mobile-responsive-refinement.md). The audit server is stopped. Only planning documents and evidence have been added.
