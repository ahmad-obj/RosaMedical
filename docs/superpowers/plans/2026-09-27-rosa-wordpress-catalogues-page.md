# Rosa WordPress Catalogues Page Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a polished bilingual Catalogues destination to the existing Rosa Medical WordPress site, with safe navigation, trusted family artwork, individual PDF downloads, and a server-generated all-catalogues ZIP.

**Architecture:** Keep the public page in the child theme, while keeping catalogue/download data ownership and ZIP generation in the Rosa Medical Core plugin. A versioned, non-destructive migration provisions missing EN/AR pages and assigns the dedicated template; existing authored pages are never replaced. The Shop nav remains a normal destination and gains an accessible submenu rendered by the existing header shell.

**Tech Stack:** WordPress/PHP, WooCommerce product-family URLs, child-theme PHP templates/CSS, `admin-post.php`, `ZipArchive`, wp-cli contract tests, Playwright/MJS browser checks.

**Spec:** `docs/superpowers/specs/2026-09-27-rosa-wordpress-catalogues-page-design.md`

## Global Constraints

- Preserve existing dirty work and do not switch branches, reset, or remove unrelated catalogue/quote/QA changes.
- Do not commit during this implementation; leave the changes in the working tree until the owner explicitly asks for a Git update.
- Use the five existing WordPress PDF attachments as the download source of truth, resolved by attached filename basename rather than hard-coded attachment IDs.
- Do not invent prices, partner logos, product claims, checkout/payment behavior, newsletter behavior, or catalogue files.
- Keep the current Rosa shell, quotation-first flow, family registry, trusted media fallbacks, EN/AR locale handling, and RTL behavior.
- All public links/buttons must remain keyboard accessible, have visible focus, and use localized accessible names.
- Verify no horizontal overflow at 1440, 1024, 768, 431, and 390px in both locales.

## Review Focus

- A missing or replaced PDF attachment must fail truthfully and never allow arbitrary filesystem paths — covered by the resolver/ZIP contract test.
- An existing client-authored `/catalogues/` or `/ar/catalogues/` page must not be overwritten by migration — covered by the provisioning test.
- Shop submenu access must work without hover, including keyboard focus, Escape, outside click, mobile touch, and RTL direction — covered by the navigation browser test.
- A ZIP must contain exactly the five current PDF documents in deterministic order and stream the correct filename/content type — covered by the download integration test.
- Family artwork or PDF URLs must not silently become broken/placeholder links when a family record is incomplete — covered by the rendered-page/browser media audit.

---

### Task 1: Add failing catalogue registry, attachment resolver, and download contracts

**Files:**
- Create: `wordpress/wp-content/plugins/rosa-medical-core/src/Catalogue/CatalogueDownloads.php`
- Create: `wordpress/scripts/tests/catalogue-downloads.test.php`
- Modify: `wordpress/wp-content/plugins/rosa-medical-core/rosa-medical-core.php`

**Interfaces:**
- Produces `RosaMedical\\Core\\Catalogue\\CatalogueDownloads::records(string $locale = 'en'): array` returning the five ordered records with `slug`, localized `label`, `description`, `cover_slot`, `pdf_filename`, and `shop_url`.
- Produces `RosaMedical\\Core\\Catalogue\\CatalogueDownloads::resolveAttachment(string $filename): ?array` returning `id`, `url`, `path`, and `filename`, or `null` for a missing/non-PDF/unreadable attachment.
- Produces `RosaMedical\\Core\\Catalogue\\CatalogueDownloads::zipDownload(): void`, registered for both privileged and non-privileged `admin_post_rosa_download_catalogues_zip` hooks.

- [ ] **Step 1: Write the failing PHP contract test**

  Assert that the registry contains exactly `knives`, `scissors`, `punches`, `chisels`, and `cutters`; every record has a stable PDF basename and both localized labels; attachment resolution returns a readable `application/pdf` attachment for the five current media records; and the ZIP action contract exposes the expected action/filename/content type without accepting a request-supplied path.

- [ ] **Step 2: Run the focused test and verify it fails for the missing implementation**

  Run: `docker compose -f wordpress/dev/compose.yaml run --rm --no-deps wpcli php /var/www/html/scripts/tests/catalogue-downloads.test.php` (or the repository’s established wp-cli PHP test runner).

  Expected: FAIL because the download class, registry, and hooks do not yet exist.

- [ ] **Step 3: Implement the registry and resolver**

  Define the fixed five-record registry with the existing attachment basenames (`rosa-knives-catalogue.pdf`, `rosa-scissors-catalogue.pdf`, `rosa-punches-catalogue.pdf`, `rosa-chisels-catalogue.pdf`, `rosa-cutters-catalogue.pdf`). Query published/inherit PDF attachments by `_wp_attached_file` basename, validate `post_mime_type`, `wp_get_attachment_url()`, and `get_attached_file()`, and derive localized Shop URLs from the existing family route convention.

- [ ] **Step 4: Implement the ZIP handler and hooks**

  Resolve only registry records, add readable files to a temporary `ZipArchive` in registry order, stream `rosa-medical-catalogues.zip` as `application/zip`, and remove the temporary file. Return a non-success response when `ZipArchive` or any required attachment is unavailable; never use user input as a path.

- [ ] **Step 5: Run the focused test and verify it passes**

  Run the same wp-cli test command. Expected: PASS, including five PDF entries and the missing-file safety assertions.

---

### Task 2: Provision safe EN/AR Catalogues pages and render the page shell

**Files:**
- Create: `wordpress/wp-content/plugins/rosa-medical-core/src/Migration/CataloguesPage.php`
- Create: `wordpress/wp-content/themes/rosa-medical-child/page-templates/client-preview-catalogues.php`
- Create: `wordpress/wp-content/themes/rosa-medical-child/template-parts/client-preview/catalogues-page.php`
- Create: `wordpress/scripts/tests/catalogues-page-provisioning.test.php`
- Modify: `wordpress/wp-content/plugins/rosa-medical-core/rosa-medical-core.php`

**Interfaces:**
- `CataloguesPage::register()` hooks a versioned `init` migration.
- `CataloguesPage::migrate()` creates only missing pages with the existing route convention (`catalogues` at the site root and `catalogues` under the existing Arabic route parent, resolving to `/ar/catalogues/`), locale metadata, and template `page-templates/client-preview-catalogues.php`.
- The template part accepts `['locale' => 'en'|'ar']` and consumes `CatalogueDownloads::records($locale)`.

- [ ] **Step 1: Write the failing provisioning/render contract**

  Assert that migration creates one EN and one AR page when absent, assigns the correct slug/template/locale metadata, does not replace an existing authored page, and the rendered template contains a localized hero, all-catalogues action, five catalogue cards, individual PDF actions, and Shop-family links.

- [ ] **Step 2: Run the test and verify it fails**

  Run: `docker compose -f wordpress/dev/compose.yaml run --rm --no-deps wpcli php /var/www/html/scripts/tests/catalogues-page-provisioning.test.php`.

  Expected: FAIL because no template/migration exists.

- [ ] **Step 3: Implement the safe page migration**

  Add a new version option and create pages only when locale-aware paths are absent. Reuse the existing Arabic route parent rather than encoding a slash into `post_name`; set title, post name, parent, `ROSA_PREVIEW_LOCALE_META`, and `_wp_page_template`; preserve existing IDs/content if found. Register the migration after the core classes are loaded.

- [ ] **Step 4: Implement the bilingual template and native page composition**

  Build the existing Rosa shell around a compact eyebrow/heading/body hero, a prominent ZIP link to `admin-post.php?action=rosa_download_catalogues_zip`, and five catalogue rows. Each row uses the existing family cover slot/media fallback on the left (right in RTL), localized family title/description, a real PDF download link, and a matching Shop-family link. Keep the shared quote CTA/footer and no checkout/newsletter copy.

- [ ] **Step 5: Run the provisioning/render test and verify it passes**

  Run the same wp-cli command. Expected: PASS for both locales and authored-page preservation.

---

### Task 3: Add the Shop submenu and Catalogues active-route semantics

**Files:**
- Modify: `wordpress/wp-content/themes/rosa-medical-child/inc/client-preview-navigation.php`
- Modify: `wordpress/wp-content/themes/rosa-medical-child/header.php`
- Modify: `wordpress/wp-content/themes/rosa-medical-child/assets/js/client-preview.js`
- Modify: `wordpress/wp-content/themes/rosa-medical-child/assets/css/client-preview.css`
- Create: `wordpress/scripts/tests/catalogues-navigation-contract.test.mjs`

**Interfaces:**
- `rosa_preview_nav_items()` returns the existing top-level entries plus a `children` array on the Shop item containing a localized `catalogues` child.
- `rosa_preview_active_nav_key()` returns `catalogues` for `/catalogues/` and `/ar/catalogues/` while retaining `shop` for Shop/product routes.
- Header markup exposes a real Shop link, a separately operable submenu trigger/arrow, child `aria-current="page"`, and mobile nested child link.

- [ ] **Step 1: Write the failing browser/contract checks**

  Assert EN and AR desktop headers expose the Shop arrow and Catalogues link; keyboard focus opens the submenu, Escape closes it, pointer hover works, the child receives `aria-current` on Catalogues routes, mobile menu exposes a touch-sized nested link, and no overflow occurs in RTL.

- [ ] **Step 2: Run the checks and verify the current implementation fails**

  Run: `node wordpress/scripts/tests/catalogues-navigation-contract.test.mjs` with the local site available. Expected: FAIL because Shop has no submenu/child route.

- [ ] **Step 3: Implement locale-aware nav data and active matching**

  Extend the existing nav item shape without changing current top-level URLs. Add localized Catalogues URL/label and recognize the route before the generic Contact fallback.

- [ ] **Step 4: Implement accessible desktop/mobile submenu markup and behavior**

  Render Shop as the normal link plus a small button/arrow control, with a `ul`/submenu that is visible on hover and focus-within, explicitly toggled by keyboard/pointer, closes on Escape/outside click, and is mirrored in the mobile drawer as a nested link. Preserve existing menu trigger/focus behavior and quote/language controls.

- [ ] **Step 5: Add responsive/RTL styling and run the checks**

  Use existing tokens and touch targets, avoid layout shift, place the submenu correctly in RTL, and verify the test passes at desktop/mobile widths.

---

### Task 4: Style the catalogue page for desktop, mobile, and RTL

**Files:**
- Create: `wordpress/wp-content/themes/rosa-medical-child/assets/css/catalogues-live-visual-recovery.css`
- Modify: `wordpress/wp-content/themes/rosa-medical-child/functions.php`

**Interfaces:**
- The new stylesheet is enqueued only for `page-templates/client-preview-catalogues.php`, after the shared live-visual-recovery layer and before the RTL stylesheet.

- [ ] **Step 1: Write the failing visual contract assertions**

  Assert the page-specific stylesheet is enqueued on EN/AR Catalogues pages, catalogue rows have image/content/action regions, ZIP/PDF links meet minimum touch height, and no obsolete placeholder/fake-logo selectors are used.

- [ ] **Step 2: Run the contract and verify it fails**

  Run: `node wordpress/scripts/tests/catalogues-page-visual-contract.test.mjs` (create alongside this task if the existing suite’s naming convention requires it). Expected: FAIL because the stylesheet/enqueue hook is absent.

- [ ] **Step 3: Implement page styling**

  Create a restrained Rosa catalogue surface: compact hero, clear red ZIP action, white card rows with subtle borders/shadows, image column aligned to content, consistent PDF/Shop actions, sensible max-width, stacked narrow layout, focus-visible states, and balanced vertical rhythm. Use logical properties so RTL reverses image/action geometry without duplicated rules.

- [ ] **Step 4: Enqueue the stylesheet and run the contract**

  Detect the dedicated page template in the existing enqueue callback, enqueue the new stylesheet with the established version/dependency pattern, and run the focused contract to PASS.

---

### Task 5: Run live browser/download verification and fix integration defects

**Files:**
- Modify only the implementation files above when verification exposes a defect.
- Create: `wordpress/scripts/tests/catalogues-live-qa.test.mjs`

**Interfaces:**
- The live QA test treats `/catalogues/` and `/ar/catalogues/` as public routes and exercises the same links a procurement user sees.

- [ ] **Step 1: Add the live QA matrix**

  Cover EN/AR page status and localized copy, five image loads, five PDF links with `application/pdf`, ZIP link with `application/zip` and five archive entries, Shop submenu keyboard/pointer/mobile interactions, active state, console/network errors, and horizontal overflow at 1440/1024/768/431/390px.

- [ ] **Step 2: Run the live QA against the current site and capture failures**

  Run the local WordPress stack, then `node wordpress/scripts/tests/catalogues-live-qa.test.mjs`. Expected: initial failures until provisioning/assets/styles are complete; retain only targeted screenshots needed to inspect a real visual defect.

- [ ] **Step 3: Fix integration defects at their ownership point**

  Correct migration/template/nav/enqueue/download ownership rather than masking failures with arbitrary CSS or test-only exceptions. Recheck both locales after each meaningful fix.

- [ ] **Step 4: Run focused and adjacent regression tests**

  Run the new PHP/MJS tests plus the existing client-preview shell/RTL, Shop, quote, media, and importer contracts relevant to the changed files. Expected: all pass with no checkout/newsletter regressions.

- [ ] **Step 5: Leave the worktree ready for owner review**

  Do not commit. Report the exact changed files, routes, download checks, viewport/locales verified, and any remaining owner decision.
