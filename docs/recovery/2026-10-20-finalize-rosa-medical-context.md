# Recovered context: Finalize Rosa Medical website

Recovered on 2026-10-20 from the named Codex conversation, its retry threads, and read-only inspection of the original project. This is a project handoff summary, not a raw transcript. Historical completion and test reports are identified below; they were not rerun during recovery.

## Conversation and failure

- Original conversation: `01a0e273-1e76-7992-a8a3-09af1db033ac`, titled **Finalize Rosa Medical website**.
- Retry/fork conversations: `01a15b00-6d07-73f2-bf61-c5428c587e7e` and `01a15b00-6d07-73f2-bf61-c8b086a29246`.
- All three reported `systemError`. Repeated failed turns contain HTTP 400: `input_image image_url could not parse image: Invalid or truncated WebP container`.
- Text history is recoverable. The rejected image has not been conclusively identified; this recovery did not repair the old conversation or alter its stored history.
- Do not copy old image payloads into a new conversation. Inspect needed assets afresh when resuming work.

## Critical workspace difference

| Location | Observed state during recovery |
| --- | --- |
| Original project: `/home/mmm/Projects/RosaMedical` | Branch `feature/wordpress-dynamic-catalogue`, HEAD `684219b`; **95 modified tracked files and 749 untracked files** |
| Current worktree: `/home/mmm/.codex/worktrees/c1ba/RosaMedical` | Detached HEAD `684219b`; clean before adding this recovery note |

The latest website implementation is largely uncommitted in the original project. Matching Git commits do **not** mean these directories contain the same website. The current worktree lacks the newer News implementation, social-link registry, image-repair assets, and other changes present in the original directory. Counts include individual media and other untracked files, not just source files.

Preserve the original files. Before implementing or packaging anything from this worktree, reconcile the original working changes and account for the existing WordPress database. Copying Git-tracked code alone would not transfer database content or runtime media. No files were copied between projects during recovery.

## Latest unfinished request

The owner asked to improve how visitors read announcements. The client wants readers to select another announcement without returning to the main News page. After a design discussion, the owner's latest substantive request was: **create a standalone template first so the layout can be understood and reviewed**.

The old assistant announced a standalone bilingual preview, but only inspected skills, templates, and assets before repeated image errors interrupted it. Its intended output was `docs/previews/news-reader/index.html`. Neither that file nor its directory exists in the original project or current worktree at recovery time.

The immediate next deliverable is therefore the **standalone interactive preview**. Integration into the actual WordPress News templates remains a later step after review.

### Proposed reader design from the discussion

This was the assistant's recommendation, not a fully approved implementation specification:

- Preserve the accepted News overview, with the newest announcement featured first.
- On an individual story, use approximately 70% article width and 30% announcement navigation.
- English: article on the left, announcement list on the right. Arabic: mirror the layout. The client's sketch showed a different ordering; the assistant followed the owner's written preference.
- Show titles and dates newest first; keep the current selection visible with a restrained Rosa-red state.
- Selecting another story updates the article while retaining the list. Preserve shareable story URLs and browser Back/Forward behavior in the eventual production integration.
- A direct story link opens that story. The latest story is the default when no specific story is selected.
- Use a readable headline and body, an optional image with controlled proportions, and optional downloads after the body. Close gaps naturally when optional content is absent.
- Avoid the existing article's equal-width feature-card layout, which stretches its image alongside long text and crops it excessively.
- Mobile: an expandable “Browse announcements” control above the article, with accessible story selection and proper Arabic RTL behavior.
- Use Rosa's existing red-and-white styling and typography. Include sample stories, working selection, English/Arabic switching, and a usable mobile layout in the preview.
- Production announcements should continue to come from the existing bilingual WordPress News editor, including newly published items automatically.

Client sketch reference: `/home/mmm/Downloads/WhatsApp Image 2026-10-20 at 8.27.20 PM.jpeg`. The previous assistant inspected it; the recovery did not reload it.

### Existing News source in the original project

All of these files were confirmed present in the original project and absent from the current worktree:

- `wordpress/wp-content/themes/rosa-medical-child/template-parts/client-preview/news-page.php`
- `wordpress/wp-content/themes/rosa-medical-child/template-parts/client-preview/news-article.php`
- `wordpress/wp-content/themes/rosa-medical-child/page-templates/client-preview-news.php`
- `wordpress/wp-content/themes/rosa-medical-child/single-rosa_announcement.php`
- `wordpress/wp-content/themes/rosa-medical-child/assets/css/news-live-visual-recovery.css`
- `wordpress/wp-content/plugins/rosa-medical-core/src/News/AnnouncementPostType.php`

The old chat used `http://localhost:8088/`, with `/news/`, `/ar/`, `/shop/`, and `/quote-request/` among its review routes. Runtime availability was not checked during recovery.

## Owner preferences recovered from earlier requests

- Improve the current accepted WordPress website and preserve its design direction and engineering safeguards.
- Do not commit or update GitHub until explicitly requested. This later instruction superseded the initial brief's request for frequent commits.
- Prepare ZIP/SQL migration packages only when requested; do not regenerate them after each change.
- Keep English and Arabic, including mobile layouts and RTL behavior, working throughout.
- The business remains quotation-first: no invented public prices or checkout/payment flow.
- Use **روسا** as the Arabic brand spelling. Remove redundant brand-name text placed above banner headings while retaining appropriate logos.
- Product-card thumbnails must show the complete image, centered, with original proportions and a white frame that blends with the image background. Preserve the existing **1.05× hover zoom**. The owner explicitly corrected its earlier removal.
- This thumbnail request concerns cards on Home and the Products listing, not just the large image on a product detail page.
- Home Featured Products should show different families, not four Punches products.
- Lore remains disabled under the current user instructions. Do not invoke it for recovery or continuation.

## Recent completed work reported in the old chat

These are historical reports, not fresh runtime verification:

- **Social links:** a shared registry supplies Footer and Contact, including a LinkedIn vector icon and hover treatment. Source: `wordpress/wp-content/themes/rosa-medical-child/inc/social-links.php` in the original project.
- **Image containment:** uncropped WordPress image sizes and proportional fitting were applied; the old chat reported checking all 212 published products and retaining hover zoom.
- **Image repair audit:** the original project's `docs/review/catalogue-media/product-image-correction-2026-10-21.md` records 212 published products, 973 parent/configuration assignments, and 394 unique original attachments reviewed. It reports 32 replacement assets and 53 corrected image assignments across nine products.
- **Repaired image cases:** crossed Codman/Lambotte pictures; incomplete Buck Knife, Ballenger, and Ferris-Smith-Cushing configuration images; Oldberg artwork; and diagram-only Landolt/Yasargil images. Prior attachments were retained.
- **Representative pictures:** the owner authorized suitable web sourcing for three diagram-only entries. The report identifies official MEDIN reference images and requires visible EN/AR “Reference image” labels. Exact manufacturer/product equivalence is not established for every representative image.
- **Featured Products:** the last completed website change selected one item each from Knives, Scissors, Punches, and Chisels. It also kept reference codes on one line and translated the Arabic Chisels family label. The old chat reported EN desktop/AR mobile checks, PHP syntax, and whitespace checks passing, with no commit.

The image audit explicitly does **not** establish complete coverage of every product in all catalogue PDFs. The broader catalogue-completion work had a separate running ledger and unresolved page-review issues in earlier reports.

### Exact social links supplied by the owner

- LinkedIn: `https://www.linkedin.com/in/rosa-int-l-trading-co-370a74398/?isSelfProfile=true`
- X: `https://x.com/rosamedical_sa`
- Facebook: `https://www.facebook.com/profile.php?id=61581294504389`
- Instagram: `https://www.instagram.com/rosa_international/`

These supersede the placeholder handles included in an earlier migration package.

## Other established product direction

- Catalogue downloads were moved from a separate Catalogues page into a Products-page popup: download all as ZIP or each family's available PDF, with family image/name. New families should appear when a PDF is actually attached.
- Quote selection includes configuration-aware product identities, quantities, a review drawer, and a dedicated request page with item thumbnails. A successful submission should clear the basket; failure should not silently discard selections.
- The owner requested customer and Rosa copies of quotation emails, production mail configuration, a Contact-page Google Map using the corrected client location, bilingual News editing with optional images/downloads, and a refined footer with appropriate navigation/social icons.
- Preserve the existing importer ownership/idempotency protections, canonical catalogue references, filter URL/history behavior, mobile filter accessibility, autocomplete safety, and quotation validation when making future changes.
- Older completion plans are background, not current sign-off. Start with `docs/superpowers/plans/2026-09-27-final-rosa-production-closeout.md`; inspect the original project's newer catalogue ledger at `.superpowers/sdd/2026-10-09-rosa-full-catalogue-completion/progress.md` and `wordpress/data/catalogue-audit/` if resuming catalogue completion.

## Hostinger and email status

- An earlier report prepared a ZIP plus SQL under `/tmp/rosa-medical-hostinger-20261019.C81dZT/`. The ZIP, SQL, compressed SQL, and preflight report at the cited paths are **absent** at recovery time. That package also preceded later social and image corrections.
- Retained migration instructions are in `docs/runbooks/hostinger-wordpress-migration.md` and its companion checklist. The original project has uncommitted updates to these files and the migration scripts.
- The latest email guidance in the old chat specified Gmail SMTP (`smtp.gmail.com`, port 587, TLS), a sender configured through `ROSA_SMTP_USERNAME` and `ROSA_SMTP_PASSWORD`, Rosa recipient `info@rosamedical.org`, and a requester copy.
- The owner planned to enter the Google App Password in the deployed Hostinger `wp-config.php` after import. No credentials belong in this note or a distributable package.
- The old chat reported application-side mail tests passing. **Actual delivery was not confirmed** and requires deployed configuration plus receipt of real EN/AR test quotations. Do not describe the mail system as externally verified based on the old contract-test results.

## Recovery outcome

The project context and immediate next task are available in this note. The original conversation and original project were read without mutation. No website implementation, deployment, archive generation, or Git commit was performed during recovery.

## Continuation checkpoint

After the owner requested continuation, the standalone preview was implemented in this worktree at `docs/previews/news-reader/index.html`, with accompanying styles, interaction code, local assets, and a README. The static preview runs at `http://localhost:8091/`; `?lang=ar` opens Arabic. Five bilingual sample stories demonstrate long content, optional images/downloads, persistent story navigation, URL/history restoration, and the mobile announcement picker.

The preview passed 47 browser checks across English/Arabic at five widths, plus actual clipboard-copy and blocked-clipboard fallback checks. The independent screenshot/source finish review returned **ship** for the standalone prototype. This does not constitute production WordPress integration or completion of the broader catalogue audit. The original project and WordPress database remain unchanged; no commit or migration package was made.
