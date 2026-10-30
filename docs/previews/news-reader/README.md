# Rosa Medical News reader — standalone preview

This is a standalone browser preview of the bilingual News reading experience. Its five English/Arabic announcements are demonstration copy, clearly labelled in the interface. The original Rosa Medical WordPress project now uses the same reader pattern with published announcements; this static preview has no CMS or database connection.

## Open

From the repository root:

```sh
python3 -m http.server 8091 --bind 0.0.0.0 --directory docs/previews/news-reader
```

Visit `http://localhost:8091/`. This directory is self-contained and can also be copied elsewhere and served with an ordinary static server. No package installation or build step is needed. Directly opening `index.html` supports basic reading, but browser clipboard and history behavior should be reviewed over HTTP.

## Review

- Select any announcement in the left-hand list; the full article changes while the list remains available.
- Switch to Arabic: the current story stays selected and text is translated; the list stays on the left.
- At mobile widths, expand **Browse announcements**, choose a story, and continue at its heading. Escape closes the list and restores focus.
- Use **All announcements** for a lightweight sample overview. This is a navigation demonstration, not a replacement for the existing WordPress overview.
- Use Back, Forward, refresh, or a copied link to restore a selection. `?lang=ar&story=catalogue-resources` opens a specific Arabic story.
- The procurement story exercises long content. The resources story has a download but no image. The service note has neither image nor attachment.
- Download the sample PDF to check the attachment interaction. It is a real, small demonstration PDF and is not a company catalogue.

## Inherited design and asset origins

This extends the current Rosa visual language. The read-only comparison sources are `tokens.css`, `client-preview.css`, and `client-preview-rtl.css` in `/home/mmm/Projects/RosaMedical/wordpress/wp-content/themes/rosa-medical-child/assets/css/`. The surface contract is [the News reader direction](../../../.impeccable/surfaces/docs-previews-news-reader-index-html.md); this README records the scoped implementation without changing project-wide design authority.

| Element | Finished preview and relationship to the reference |
| --- | --- |
| Brand colors | Red `#e00815`, strong red `#b90a14`, white, and focus blue `#0b66d4` match the theme tokens. Ink `#1f2937` and border `#e5e7eb` match `client-preview.css`. |
| Reading neutrals | Muted text `#626974` is local; the reference uses `#686c74`. The soft surface `#f7f7f8` matches the theme surface token rather than the client preview's `#f3f4f5`. |
| Typography | Open Sans and Tajawal retain the English/Arabic family choices, with local Arial/sans-serif fallbacks. Bundled weights are 400 and 700. English body is 16px; article text is 15px with generous leading. Arabic body and article text are 18px. |
| Layout and spacing | Local 1200px maximum container, 40px desktop side gutters, 314px sticky story list, and 64px column gap. At 1050px these become 24px gutters, a 280px list, and a 32px gap. At 800px and below, 20px gutters and a collapsible list above the article replace the columns. These are surface-specific values, not a replacement theme spacing scale. |
| Shape and depth | Selected rows and download links use 5px corners; article images use 6px corners, consistent with the reference's restrained small-radius treatments. Flat surfaces, borders, and pale selected-row fill provide separation without shadows. |

Logical spacing properties and document direction adapt article text and controls for RTL while the announcement list stays physically on the left. Reduced-motion preferences disable the 240ms article-entry animation; the list retains a 160ms background-color transition. Keyboard focus uses a visible blue outline, and story navigation moves focus to the new article heading.

The WordPress reader uses the existing `rosa_announcement` post type and localized content helpers in `/home/mmm/Projects/RosaMedical`. Each announcement page keeps the browse list on the physical left in both locales. The existing `/news/` overview remains the archive destination; this standalone page continues to use sample stories.

Pre-existing raster assets were copied from this repository. Embedded origin metadata was added to the copies; their visible content was not edited:

| Preview file | Existing source |
| --- | --- |
| `assets/rosa-logo.png` | `apps/web/public/media/brand/rosa-header-logo.png` |
| `assets/instruments.jpg` | `apps/web/public/media/editorial/home-hero-surgical-instruments.jpg` |
| `assets/procurement.jpg` | `apps/web/public/media/editorial/about-procurement.jpg` |

The four font files were fetched separately through Google Fonts CSS requests for `family=Open+Sans:wght@400`, `family=Open+Sans:wght@700`, `family=Tajawal:wght@400`, and `family=Tajawal:wght@700` (with `display=swap`), with binaries served by `fonts.gstatic.com`. They are full, locally bundled TrueType files, including Arabic/Latin Tajawal coverage; the Open Sans files are separate weight downloads, not an actual variable-font bundle. The accompanying `opensans-OFL.txt` and `tajawal-OFL.txt` are the upstream licenses from `github.com/google/fonts/tree/main/ofl/`. Existing images were not generated. The sample PDF was authored specifically for this preview.

## Integration boundary

The browser stores the sample story, language, and view in URL parameters. It does not fetch or publish real announcements. In WordPress, ordinary localized announcement links load real published content, and the existing News overview remains intact.

This prototype requires JavaScript to render its sample articles; its no-JavaScript message is not a production reading fallback. There is no CMS connection, publishing, analytics, authentication, production routing, or deployment. Keep this directory isolated until the content and integration are approved; removing it reverses the preview addition. See [verification and review scope](VERIFICATION.md).
