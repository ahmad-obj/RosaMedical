import assert from 'node:assert/strict';
import { readFileSync, existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../../..');
const read = (path) => readFileSync(resolve(root, path), 'utf8');
const requiredFiles = [
  'wordpress/wp-content/plugins/rosa-medical-core/src/News/AnnouncementPostType.php',
  'wordpress/wp-content/plugins/rosa-medical-core/src/Migration/NewsPage.php',
  'wordpress/wp-content/themes/rosa-medical-child/page-templates/client-preview-news.php',
  'wordpress/wp-content/themes/rosa-medical-child/single-rosa_announcement.php',
  'wordpress/wp-content/themes/rosa-medical-child/template-parts/client-preview/news-page.php',
  'wordpress/wp-content/themes/rosa-medical-child/template-parts/client-preview/news-article.php',
  'wordpress/wp-content/themes/rosa-medical-child/template-parts/client-preview/news-sidebar.php',
  'wordpress/wp-content/themes/rosa-medical-child/assets/css/news-live-visual-recovery.css',
];

for (const path of requiredFiles) assert.ok(existsSync(resolve(root, path)), `missing WordPress News integration file: ${path}`);

const bootstrap = read('wordpress/wp-content/plugins/rosa-medical-core/rosa-medical-core.php');
assert.match(bootstrap, /src\/News\/AnnouncementPostType\.php/);
assert.match(bootstrap, /AnnouncementPostType::register\(\)/);
assert.match(bootstrap, /NewsPage::register\(\)/);

const plugin = read('wordpress/wp-content/plugins/rosa-medical-core/src/Plugin.php');
assert.match(plugin, /rosa_content_news/);
const admin = read('wordpress/wp-content/plugins/rosa-medical-core/src/Admin/RosaAdmin.php');
assert.ok(admin.includes("self::addContentSubmenu('News Page', 'rosa-medical-news-page', 'news')"));
const contentPage = read('wordpress/wp-content/plugins/rosa-medical-core/src/Admin/ContentPage.php');
assert.ok(contentPage.includes("'news' => __('Edit the bilingual announcement page"));
assert.ok(contentPage.includes("'news' => ['View English' => '/news/'"));

const provisioning = read('wordpress/wp-content/plugins/rosa-medical-core/src/Migration/NewsPage.php');
assert.match(provisioning, /self::configurePage\(\$existing,\s*\$locale\)/);
assert.match(provisioning, /_wp_page_template/);
assert.match(provisioning, /client-preview-news\.php/);

const newsPage = read('wordpress/wp-content/themes/rosa-medical-child/template-parts/client-preview/news-page.php');
assert.match(newsPage, /'post_type'\s*=>\s*'rosa_announcement'/);
assert.match(newsPage, /'posts_per_page'\s*=>\s*7/);
assert.match(newsPage, /'featured'\s*=>\s*true/);

const article = read('wordpress/wp-content/themes/rosa-medical-child/template-parts/client-preview/news-article.php');
for (const method of ['title', 'excerpt', 'body', 'downloads', 'localizedUrl']) {
  assert.ok(article.includes(`AnnouncementPostType::${method}`), `article must use bilingual CMS helper ${method}`);
}
assert.match(article, /wp_get_attachment_image\(/);
assert.match(article, /wp_kses_post\(/);

const sidebar = read('wordpress/wp-content/themes/rosa-medical-child/template-parts/client-preview/news-sidebar.php');
assert.match(sidebar, /aria-current="page"/);
assert.match(sidebar, /<details[^>]*open/);
assert.match(sidebar, /AnnouncementPostType::localizedUrl/);

const theme = read('wordpress/wp-content/themes/rosa-medical-child/functions.php');
assert.match(theme, /page-templates\/client-preview-news\.php/);
assert.match(theme, /is_singular\('rosa_announcement'\)/);
assert.match(theme, /news-live-visual-recovery\.css/);

const locale = read('wordpress/wp-content/themes/rosa-medical-child/inc/client-preview.php');
assert.match(locale, /rosa_news_locale/);
assert.match(locale, /AnnouncementPostType::localizedUrl/);
const navigation = read('wordpress/wp-content/themes/rosa-medical-child/inc/client-preview-navigation.php');
assert.match(navigation, /nav_news/);
assert.match(navigation, /\/ar\/news\//);
const header = read('wordpress/wp-content/themes/rosa-medical-child/header.php');
assert.match(header, /is_singular\('rosa_announcement'\)/);
const footer = read('wordpress/wp-content/themes/rosa-medical-child/footer.php');
assert.match(footer, /nav_news/);

const styles = read('wordpress/wp-content/themes/rosa-medical-child/assets/css/news-live-visual-recovery.css');
assert.match(styles, /object-fit:\s*contain/);
assert.match(styles, /@media[^{}]*max-width/);
assert.match(styles, /rosa-news-single__inner[\s\S]*?grid-template-columns/);

process.stdout.write('PASS: WordPress announcement routes, bilingual templates, physical-left reader, and responsive image styles are wired\n');
