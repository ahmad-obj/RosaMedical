# Product Image Correction Implementation Plan

> **For agentic workers:** Use superpowers:executing-plans for native execution; owner has requested planning and implementation together.

**Goal:** Visually inspect every live product image, replace incorrect or damaged artwork with verified catalogue imagery, and verify the current website.

**Architecture:** WooCommerce remains runtime truth. Audit actual parent/variation attachments against the five supplied PDFs. Record source-backed corrections in both canonical datasets and apply narrow, reversible image updates without changing product identities or client-owned unrelated content.

**Tech Stack:** WordPress/WooCommerce, existing importer, canonical JSON, PyMuPDF/Pillow extraction, existing PHP and browser checks.

**Spec:** Owner request dated 2026-10-21: inspect each product image, identify wrong/cropped/diagram-only images, replace with correct images, prioritise Home Featured Products.

## Global Constraints

- Keep card containment, white frames, and hover zoom; preserve Product Detail and quotation behaviour.
- Do not invent instrument geometry or substitute a different product. Record source limitations honestly.
- Preserve existing uncommitted work. No commit, deployment, or ZIP/SQL export requested.
- Keep product/variation IDs, references, quantities and client-owned media intact.

## Review Focus

- Diameter circles and isolated tips falsely presented as full products.
- Partial handles, clipped blades/jaws, neighbouring products, page text or empty regions.
- Wrong model/direction/grade assignments and misleading repeated artwork.
- Attachment sources already cropped before browser CSS fits them.
- Parent versus variation disagreement, stale imported files, EN/AR and mobile rendering.

## Task 1 — Audit all live images

- [x] Export parent/variation image identities, original files and canonical ownership; produce labelled contact sheets.
- [x] Inspect every sheet and compare questionable entries with source PDF pages; record pass/repair/source-limited decisions.

## Task 2 — Repair verified defects

- [x] Extract complete, correctly identified source artwork with sufficient padding; retain source provenance.
- [x] Update canonical parent/variation media mappings and safely update only the identified live attachments.
- [x] Check repaired sources against their PDF pages and retain previous attachments for rollback.

## Task 3 — Verify live output

- [x] Run all-product source/aspect checks and focused importer/media regressions.
- [x] Inspect repaired Home Featured Products and Products cards, including tall/wide images, EN/AR and mobile; preserve hover zoom.
- [x] Record repaired counts, any source limitations, and review URLs.

## Completion and sourcing ruling

Inspected 394 unique originals across 212 live products and 973 parent/configuration assignments. Applied 32 replacement assets to 53 assignments across nine products; retained every previous attachment. Three source-only diameter circles were replaced with full manufacturer reference pictures after the owner explicitly authorised suitable web sourcing. Those pictures are labelled as reference images in EN/AR. The pre-existing owner-approved approximate Bard Parker photo is now disclosed as a reference image too. See `docs/review/catalogue-media/product-image-correction-2026-10-21.md` and the per-image audit JSON for evidence and limitations.
