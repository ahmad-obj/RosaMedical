# Rosa WordPress catalogue and email update

This release contains a file overlay for the existing Rosa WordPress site and a separate, additive WooCommerce import. Use a staging copy of the current site so it includes any product work done since the November 23 baseline.

## 1. Extract the release bundle on your computer

- `01-wordpress-file-overlay.zip` contains the email verification update, the Products page and Featured ordering files. Extract this inner ZIP at the WordPress installation root through the hosting file manager.
- `02-private-catalogue-import.zip` contains the approved new rows, the exact reviewed images, the importer, and the disposition for all 1,475 rows. Extract this inner ZIP into a private folder outside the web root. Keep its directory structure.

The file overlay changes website code. The catalogue import creates WooCommerce products when run explicitly. The database and catalogue already on the site remain the starting point.

## 2. Preview the catalogue import

From the WordPress installation directory over SSH, replace the example path with the absolute path to the private folder. The first command is read-only.

```sh
wp eval 'require "/absolute/private/catalogue-folder/apply.php";'
```

The report shows available additions, previously imported rows, collisions with an existing reference or slug, and any older references missing from their expected families. Review unexpected collisions and missing references before applying. On the older local fixture, all 553 additions were available. A staging copy with more products may yield a smaller addition count.

## 3. Apply and verify

Take a backup of the staging database and uploads, then run the following from the same WordPress installation directory.

```sh
ROSA_WORKBOOK_RELEASE_MODE=apply wp eval 'require "/absolute/private/catalogue-folder/apply.php";'
wp eval 'require "/absolute/private/catalogue-folder/apply.php";'
```

If Elementor prevents WP-CLI from booting in your environment, append `--skip-plugins=elementor` to those CLI commands. WooCommerce and Rosa Medical Core must stay enabled for the import.

The importer adds single-reference products with blank prices and retains the existing WooCommerce parent products and variations. It preserves matching identities or unexpected reference or slug collisions. All 553 eligible additions have distinct references. The disposition CSV tracks repeated workbook references separately, so an approved row does not release its flagged counterpart. The reviewed images are verified by checksum before import. Repeating the command leaves existing workbook records in place.

Clear the Products page cache and confirm the new cards, exact reference search, an imported product detail and its quote configuration. Check the first and last pages in Featured order. The order rotates Knives, Scissors, Punches, Chisels and Cutters and keeps each family represented on later pages where the catalogue has enough items.

## Catalogue coverage

| Workbook rows | Disposition |
| ---: | --- |
| 553 | Eligible for additive import, with 241 distinct reviewed image files |
| 840 | References already represented in the previous grouped catalogue |
| 75 | Held because the image audit found incomplete artwork |
| 7 | Held because workbook and PDF evidence still conflict |
| 1,475 | All rows accounted for in the private `row-disposition.csv` |

Follow the [inquiry verification runbook](wordpress-inquiry-verification.md) for Turnstile, SMTP, proxies, and cache settings. Email verification remains paused until configured. Review the staging results before the live upload and import.
