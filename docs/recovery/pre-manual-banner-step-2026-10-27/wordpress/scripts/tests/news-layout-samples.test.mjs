import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const browser = await chromium.launch({ headless: true });
try {
  for (const [path, direction] of [['/news/', 'ltr'], ['/ar/news/', 'rtl']]) {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 }, reducedMotion: 'reduce' });
    const target = process.env.ROSA_NEWS_QUERY_FIXTURES === '1'
      ? new URL('/?page_id=11&rosa_news_locale=' + (direction === 'rtl' ? 'ar' : 'en'), baseUrl)
      : new URL(path, baseUrl);
    const response = await page.goto(target.href, { waitUntil: 'commit', timeout: 60_000 });
    assert.ok(response?.ok(), path + ' returned HTTP ' + (response?.status() ?? 'no response'));
    await page.locator('[data-rosa-news-page]').waitFor({ state: 'attached' });
    assert.equal(await page.locator('.rosa-news-feature').count(), 1, path + ' must render one latest announcement');
    assert.equal(await page.locator('.rosa-news-card').count(), 5, path + ' must render five earlier announcements');
    if (process.env.ROSA_NEWS_QUERY_FIXTURES === '1') {
      const textOnlyCard = page.locator('.rosa-news-card:not(.has-media)');
      assert.equal(await textOnlyCard.count(), 1, path + ' must handle announcements without a featured image');
      const cardWidth = await textOnlyCard.evaluate((card) => ({
        outer: card.getBoundingClientRect().width,
        content: card.querySelector('.rosa-news-card__content')?.getBoundingClientRect().width ?? 0,
      }));
      assert.ok(Math.abs(cardWidth.outer - cardWidth.content) < 2, path + ' text-only announcements should use the full card width');
    }
    const feature = page.locator('.rosa-news-feature');
    assert.ok((await feature.locator('.rosa-news-item__excerpt').textContent())?.trim(), path + ' latest announcement should have a useful summary');
    assert.equal(await feature.locator('.rosa-news-item__body').count(), 0, path + ' archive lead must not dump the full announcement body');
    assert.ok(await feature.getByRole('link', { name: /read announcement|اقرأ الإعلان/i }).count(), path + ' latest announcement needs a clear next step');
    const desktop = await feature.evaluate((element) => {
      const media = element.querySelector('.rosa-news-feature__media')?.getBoundingClientRect();
      const content = element.querySelector('.rosa-news-feature__content')?.getBoundingClientRect();
      const image = element.querySelector('img');
      return {
        mediaLeft: media?.left ?? 0,
        contentRight: content?.right ?? 0,
        imageFit: image ? getComputedStyle(image).objectFit : '',
        direction: document.documentElement.dir,
        scrollWidth: document.documentElement.scrollWidth,
        clientWidth: document.documentElement.clientWidth,
      };
    });
    assert.equal(desktop.direction, direction, path + ' document direction');
    assert.ok(desktop.mediaLeft >= desktop.contentRight - 1, path + ' featured image should sit to the right of the announcement summary');
    assert.equal(desktop.imageFit, 'contain', path + ' announcement images must remain fully visible');
    assert.ok(desktop.scrollWidth <= desktop.clientWidth + 1, path + ' desktop layout overflows horizontally');
    await page.setViewportSize({ width: 390, height: 844 });
    const mobile = await feature.evaluate((element) => {
      const media = element.querySelector('.rosa-news-feature__media')?.getBoundingClientRect();
      const image = element.querySelector('.rosa-news-feature__media img')?.getBoundingClientRect();
      const content = element.querySelector('.rosa-news-feature__content')?.getBoundingClientRect();
      const card = document.querySelector('.rosa-news-card.has-media');
      const cardMedia = card?.querySelector('.rosa-news-card__media')?.getBoundingClientRect();
      const cardContent = card?.querySelector('.rosa-news-card__content')?.getBoundingClientRect();
      return {
        mediaTop: media?.top ?? 0,
        mediaBottom: media?.bottom ?? 0,
        imageBottom: image?.bottom ?? Infinity,
        contentTop: content?.top ?? 0,
        cardMediaWidth: cardMedia?.width ?? 0,
        cardMediaRight: cardMedia?.right ?? Infinity,
        cardContentWidth: cardContent?.width ?? 0,
        cardContentLeft: cardContent?.left ?? -Infinity,
        scrollWidth: document.documentElement.scrollWidth,
        clientWidth: document.documentElement.clientWidth,
      };
    });
    assert.ok(mobile.mediaBottom <= mobile.contentTop + 1, path + ' mobile view should place the complete featured image before its announcement details');
    assert.ok(mobile.imageBottom <= mobile.mediaBottom + 1, path + ' mobile featured image should fit inside its frame');
    assert.ok(mobile.cardContentWidth > mobile.cardMediaWidth, path + ' mobile archive should give its announcement summary more room than the thumbnail');
    assert.ok(mobile.cardMediaRight <= mobile.cardContentLeft + 1, path + ' mobile thumbnail should not overlap announcement text');
    assert.ok(mobile.scrollWidth <= mobile.clientWidth + 1, path + ' mobile layout overflows horizontally');
    await page.setViewportSize({ width: 320, height: 780 });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), path + ' narrow mobile layout overflows');
    await page.close();
  }
  process.stdout.write('PASS: bilingual announcement archive keeps summaries prominent, images whole, and layouts within mobile widths\n');
} finally {
  await browser.close();
}
