# Rosa WordPress Catalogues Page — Design Specification

## Goal

Add a bilingual public Catalogues destination to the existing Rosa Medical WordPress site. Buyers can browse the five technical family catalogues, download one PDF, or download the complete catalogue set as one ZIP, while retaining the existing Rosa shell, Shop discovery, and quotation-first behavior.

## Scope

- English route: `/catalogues/`
- Arabic route: `/ar/catalogues/`
- Desktop Shop submenu with an arrow and Catalogues child link.
- Mobile menu includes an accessible nested Catalogues item under Shop.
- Localized catalogue page copy, family labels, actions, accessible names, and RTL layout.
- Five catalogue records: knives, scissors, punches, chisels, and cutters.
- Individual PDF downloads reuse the existing WordPress media-library attachments, resolved by stable attached filename rather than hard-coded database IDs.
- A public server-side ZIP download streams those same five attachment files in a deterministic archive.
- Existing family cover artwork is reused for each catalogue card.

## Page composition

1. Existing breadcrumb-aware Rosa page shell.
2. Compact hero with technical-catalogue eyebrow, localized heading, explanatory copy, and a prominent “Download all catalogues” action.
3. Catalogue card/row collection. On desktop, the family image sits to the left of the document content; on narrow screens it stacks above the content. Each card exposes a localized family title, short useful description, PDF download action, and link to the matching Shop family.
4. Existing shared quotation CTA and footer.

The page does not invent product claims, prices, partnerships, or catalogue metadata beyond the existing family registry and supplied documents.

## Navigation behavior

The current Shop destination remains a normal link. Its adjacent arrow exposes a submenu containing Catalogues on hover, keyboard focus, and explicit interaction. The submenu closes on Escape and outside interaction, remains usable in RTL, and does not remove Shop from the primary navigation. The mobile menu renders the same relationship as a nested, touch-sized Catalogues link instead of depending on hover.

Catalogues receives a semantic `aria-current="page"` state on its own routes. Shop remains the active parent context while browsing catalogue documents only if that is needed by the existing route model; the child link itself is the visible current target.

## Data and download ownership

The plugin owns a small catalogue-download registry containing family slug, localized labels, cover slot, PDF filename, and Shop family URL. A resolver finds the matching published PDF attachment by `_wp_attached_file` basename and validates its MIME type and readable file path.

The individual PDF action uses the attachment URL with a localized accessible label and download filename. The ZIP action is handled by a public `admin-post.php` action with no user-supplied file path: it resolves the same five registry records, adds only readable PDF files to a temporary `ZipArchive`, streams `application/zip` with a stable filename, and cleans up the temporary archive. Missing files produce a truthful non-success response rather than a broken or fake download.

## Page provisioning

The theme adds a dedicated page template. A safe plugin migration creates the English and Arabic pages only when the corresponding locale/slugs do not already exist, preserves existing authored pages, sets the locale metadata and template, and records a migration version. Copy remains in the template’s localized defaults and can be moved into the existing content controls later without changing the data contract.

## Accessibility and responsive requirements

- PDF and ZIP controls are real links with descriptive localized accessible names.
- Shop submenu is keyboard reachable, visible on focus, Escape-dismissible, and does not rely on pointer hover alone.
- Touch targets remain approximately 44px or larger.
- No horizontal overflow at 1440, 1024, 768, 431, and 390px.
- Arabic uses RTL geometry and the existing site Arabic type treatment.
- Images use existing trusted family media with meaningful alternative labels.
- No checkout, payment, newsletter, or quote-state behavior is introduced.

## Verification

Focused tests will cover:

- registry completeness and attachment resolution;
- ZIP response content type, filename, and five PDF entries;
- EN/AR route provisioning and localized page topology;
- Shop submenu keyboard, pointer, mobile, and RTL behavior;
- individual PDF and ZIP download links;
- responsive overflow, broken media, console errors, and active navigation state.

Existing Shop, quote, Product Detail, importer, and media regressions remain in the broader suite.
