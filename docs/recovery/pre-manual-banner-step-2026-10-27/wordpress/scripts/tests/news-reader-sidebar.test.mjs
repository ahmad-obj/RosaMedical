import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const browser = await chromium.launch({ headless: true });
try {
  for (const [path, direction] of [
    ['/news/sample-catalogue-note-replace-before-launch/', 'ltr'],
    ['/ar/news/sample-catalogue-note-replace-before-launch/', 'rtl'],
  ]) {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 }, reducedMotion: 'reduce' });
    const target = process.env.ROSA_NEWS_QUERY_FIXTURES === '1'
      ? new URL('/?post_type=rosa_announcement&p=951&rosa_news_locale=' + (direction === 'rtl' ? 'ar' : 'en'), baseUrl)
      : new URL(path, baseUrl);
    const response = await page.goto(target.href, { waitUntil: 'commit', timeout: 60_000 });
    assert.ok(response?.ok(), path + ' returned HTTP ' + (response?.status() ?? 'no response'));
    const article = page.locator('[data-rosa-news-item]');
    await article.waitFor({ state: 'attached' });
    assert.equal(await article.locator('h1').count(), 1, path + ' announcement needs a single article heading');
    assert.ok((await article.locator('.rosa-news-item__excerpt').textContent())?.trim(), path + ' announcement needs a short introduction');
    assert.ok((await article.locator('.rosa-news-item__body').textContent())?.trim(), path + ' announcement body should remain available');
    assert.ok(await article.locator('.rosa-news-detail__media img').count(), path + ' article image should appear in the reading column');
    const desktop = await page.evaluate(() => {
      const sidebar = document.querySelector('.rosa-news-sidebar');
      const article = document.querySelector('[data-rosa-news-item]');
      const image = article?.querySelector('.rosa-news-detail__media img');
      return {
        direction: document.documentElement.dir,
        sidebarLeft: sidebar?.getBoundingClientRect().left ?? Infinity,
        articleLeft: article?.getBoundingClientRect().left ?? -Infinity,
        stories: sidebar?.querySelectorAll('li').length ?? 0,
        selected: sidebar?.querySelector('[aria-current="page"]') !== null,
        imageFit: image ? getComputedStyle(image).objectFit : '',
        scrollWidth: document.documentElement.scrollWidth,
        clientWidth: document.documentElement.clientWidth,
      };
    });
    assert.equal(desktop.direction, direction, path + ' document direction');
    assert.ok(desktop.stories > 1, path + ' should show multiple announcements');
    assert.ok(desktop.selected, path + ' should mark the open announcement');
    assert.ok(desktop.sidebarLeft < desktop.articleLeft, path + ' list should stay physically left');
    assert.equal(desktop.imageFit, 'contain', path + ' article image must remain fully visible');
    assert.ok(desktop.scrollWidth <= desktop.clientWidth + 1, path + ' desktop layout should not overflow');
    const picker = page.locator('.rosa-news-sidebar__disclosure');
    assert.equal(await picker.count(), 1, path + ' announcement list should use a compact, accessible picker');
    await page.setViewportSize({ width: 390, height: 844 });
    await page.waitForTimeout(100);
    assert.equal(await picker.evaluate((node) => node.open), false, path + ' mobile picker should prioritize the article with a compact announcement list');
    const mobile = await page.evaluate(() => ({
      sidebarTop: document.querySelector('.rosa-news-sidebar')?.getBoundingClientRect().top ?? Infinity,
      articleTop: document.querySelector('[data-rosa-news-item]')?.getBoundingClientRect().top ?? -Infinity,
      scrollWidth: document.documentElement.scrollWidth,
      clientWidth: document.documentElement.clientWidth,
    }));
    assert.ok(mobile.sidebarTop < mobile.articleTop, path + ' mobile picker should precede the article');
    assert.ok(mobile.scrollWidth <= mobile.clientWidth + 1, path + ' mobile layout should not overflow');
    const summary = picker.locator('summary');
    await summary.focus();
    await summary.press('Enter');
    assert.equal(await picker.evaluate((node) => node.open), true, path + ' mobile picker should open from the keyboard');
    await summary.press('Space');
    assert.equal(await picker.evaluate((node) => node.open), false, path + ' mobile picker should collapse from the keyboard');
    await page.close();
  }
  process.stdout.write('PASS: bilingual announcement reader keeps its list on the left and offers an accessible mobile picker\n');
} finally {
  await browser.close();
}
