# Latest Rosa Medical mobile refinement

Approved reference: the website the owner confirmed at localhost:8088, sourced from /home/mmm/Projects/RosaMedical. Both theme (120 files) and core plugin (45 files) were copied into this isolated worktree and verified byte-for-byte before changes. The original source remains read-only at 8088 while the candidate runs at 18089.

This supersedes the earlier audit/plan, whose baseline was stale.

## Requirements

- Preserve the accepted desktop, existing components, factual content, quotation identities, catalogue downloads, and bilingual navigation.
- Compact the entire phone/tablet experience, including components omitted from the old copy: social links, quick-add configuration dialog, catalogue download dialog, and current footer.
- Make Contact social icons visually smaller while retaining comfortable hit areas. Reduce banner height, field-size inconsistencies, map height, and excess card padding.
- Fit complete instruments into mobile banners; specifically retain the scissors instead of cutting them away.
- Eliminate excess space after Home statistics. Use compact Home featured cards, three across on normal phones and a readable narrow-screen fallback.
- Give News images white backgrounds, move the mobile featured image above its text, refine archive density, and prioritize article content on the reader.
- Make the footer substantially shorter through compact link spacing and a useful two-column arrangement; retain every link and profile.
- Check all other pages, touch states, translations, narrow/tablet/landscape layouts, long text, and images.

## Implementation

1. Capture the correct 8088 phone/tablet and pointer-desktop baseline.
2. Add a final media-scoped responsive stylesheet, leaving accepted desktop rules intact.
3. Make only necessary small behavior changes for gesture handling, responsive News disclosure, usable viewport-bounded dialogs/search, and quote-control obstruction.
4. Verify source identity automatically, actual quick-add and catalogue dialogs, all page types, all product routes, enlarged text, and pointer-desktop geometry.
5. Request an independent review, resolve significant findings, then make the verified candidate available at 8088.

No commits, external messages, production deployment, database reseed, or edits to the original project are authorized. Preserve the earlier work in its temporary snapshot rather than transferring old component-specific rules blindly.
