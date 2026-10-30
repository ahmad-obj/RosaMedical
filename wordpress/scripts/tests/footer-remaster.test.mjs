import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');

const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') {
  launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
}
const expectedSocialLinks = [
  ['instagram', 'https://www.instagram.com/rosa_international/'],
  ['facebook', 'https://www.facebook.com/profile.php?id=61581294504389'],
  ['x', 'https://x.com/rosamedical_sa'],
  ['linkedin', 'https://www.linkedin.com/in/rosa-int-l-trading-co-370a74398/?isSelfProfile=true'],
];
const browser = await chromium.launch(launchOptions);
try {
  for (const [path, direction, labels] of [
    ['/ar/news/', 'rtl', ['الرئيسية', 'من نحن', 'المنتجات', 'الأخبار', 'اتصل بنا', 'اطلب عرض سعر']],
    ['/ar/', 'rtl', ['الرئيسية', 'من نحن', 'المنتجات', 'الأخبار', 'اتصل بنا', 'اطلب عرض سعر']],
    ['/', 'ltr', ['Home', 'About us', 'Products', 'News', 'Contact us', 'Request a Quote']],
  ]) {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
    const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
    assert.equal(await page.locator('html').getAttribute('dir'), direction, `${path} direction changed`);
    const footer = page.locator('[data-rosa-preview-footer]');
    assert.equal(await footer.count(), 1, `${path} must render one shared footer`);
    const footerText = await footer.innerText();
    for (const label of labels) assert.match(footerText, new RegExp(label.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')), `${path} footer is missing ${label}`);
    if (direction === 'rtl') {
      assert.match(footerText, /روسا الطبية/, `${path} footer must spell the Arabic brand روسا`);
      assert.doesNotMatch(footerText, /روزا|\bROSA\b/i, `${path} footer must not expose the old brand spelling`);
      assert.doesNotMatch(footerText, /\b(?:Explore|Home|About us|Products|News|Contact us|Help|Follow Rosa Medical|Riyadh, Saudi Arabia)\b/i, `${path} footer must remain Arabic`);
      assert.equal(await footer.locator('img.rosa-preview-footer__brand-logo').getAttribute('alt'), 'شعار روسا الطبية', `${path} footer logo alt must use the corrected Arabic spelling`);
      assert.equal(await footer.locator('.rosa-preview-footer__nav').first().getAttribute('aria-label'), 'روابط روسا الطبية', `${path} footer navigation label must use the corrected Arabic spelling`);
    }
    assert.equal(await footer.locator('img.rosa-preview-footer__brand-logo').count(), 1, `${path} footer must use the Rosa logo`);
    assert.equal(await footer.locator('text=/Knives|Scissors|Punches|Chisels|Cutters/i').count(), 0, `${path} footer must not repeat product-family links`);
    assert.equal(await footer.locator('.rosa-preview-footer__social-links a').count(), 4, `${path} footer must expose four social links`);
    const footerSocialLinks = await footer.locator('.rosa-preview-footer__social-links a').evaluateAll((nodes) => nodes.map((node) => [node.dataset.socialNetwork, node.href]));
    assert.deepEqual(footerSocialLinks, expectedSocialLinks, `${path} footer links must point to the requested Instagram, Facebook, and X placeholder handles`);
    const socialGeometry = await footer.locator('.rosa-preview-footer__social-links a').evaluateAll((nodes) => nodes.map((node) => {
      const link = getComputedStyle(node);
      const icon = getComputedStyle(node.querySelector('svg'));
      return { width: parseFloat(link.width), height: parseFloat(link.height), iconWidth: parseFloat(icon.width), color: link.color, network: node.dataset.socialNetwork };
    }));
    assert.ok(socialGeometry.every((item) => item.width >= 44 && item.height >= 44 && item.iconWidth >= 24), `${path} footer social icons should be clear, larger than before and touch-sized`);
    assert.ok(socialGeometry.every((item) => item.width === 44 && item.height === 44 && item.iconWidth === 24), `${path} footer social icons should be just slightly quieter while retaining a 44px target`);
    assert.deepEqual(socialGeometry.map((item) => item.network), ['instagram', 'facebook', 'x', 'linkedin'], `${path} footer social links must identify their brand treatments`);
    assert.deepEqual(socialGeometry.map((item) => item.color), ['rgb(193, 53, 132)', 'rgb(24, 119, 242)', 'rgb(17, 17, 17)', 'rgb(10, 102, 194)'], `${path} footer social marks should use recognizable, restrained brand colors`);
    const linkedIn = footer.locator('.rosa-preview-footer__social-links [data-social-network="linkedin"]');
    await linkedIn.hover();
    const linkedInHover = await linkedIn.locator('svg').evaluate((svg) => ({
      background: getComputedStyle(svg.closest('a')).backgroundColor,
      tile: getComputedStyle(svg.querySelector('rect')).fill,
      mark: getComputedStyle(svg.querySelector('path')).stroke,
    }));
    assert.equal(linkedInHover.tile, linkedInHover.background, `${path} LinkedIn mark must remain visible against its hover/focus background`);
    assert.equal(linkedInHover.mark, 'rgb(255, 255, 255)', `${path} LinkedIn letters must retain contrast while hovered`);
    assert.equal(await footer.locator('.rosa-preview-footer__about a[href^="mailto:"]').count(), 0, `${path} footer email must not remain in the brand column`);
    assert.equal(await footer.locator('.rosa-preview-footer__contact a[href^="mailto:"]').count(), 1, `${path} footer email must sit under contact details`);
    const geometry = await page.evaluate(() => {
      const footer = document.querySelector('[data-rosa-preview-footer]');
      const bottom = document.querySelector('.rosa-preview-footer__bottom');
      return {
        footerHeight: footer ? Math.round(footer.getBoundingClientRect().height) : 0,
        bottomHeight: bottom ? Math.round(bottom.getBoundingClientRect().height) : 0,
        scrollWidth: document.documentElement.scrollWidth,
        clientWidth: document.documentElement.clientWidth,
      };
    });
    assert.ok(geometry.footerHeight > 160 && geometry.footerHeight < 520, `${path} footer height is not balanced: ${geometry.footerHeight}px`);
    assert.ok(geometry.scrollWidth <= geometry.clientWidth + 1, `${path} overflows horizontally`);
    await page.close();
  }
  for (const path of ['/contact/', '/ar/contact/']) {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
    const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
    assert.equal(await page.locator('.rosa-preview-contact__social-link').count(), 4, `${path} must render four social links`);
    assert.equal(await page.locator('.rosa-preview-contact__social-link svg').count(), 4, `${path} social links must use inline vector icons`);
    const contactSocialLinks = await page.locator('.rosa-preview-contact__social-link').evaluateAll((nodes) => nodes.map((node) => [node.dataset.socialNetwork, node.href]));
    assert.deepEqual(contactSocialLinks, expectedSocialLinks, `${path} Contact links must point to the requested Instagram, Facebook, and X placeholder handles`);
    const socials = page.locator('.rosa-preview-contact__social-link');
    const geometry = await socials.evaluateAll((nodes) => nodes.map((node) => ({
      width: parseFloat(getComputedStyle(node).width),
      height: parseFloat(getComputedStyle(node).height),
      iconWidth: parseFloat(getComputedStyle(node.querySelector('svg')).width),
      color: getComputedStyle(node).color,
    })));
    assert.ok(geometry.every((item) => item.width >= 44 && item.height >= 44 && item.iconWidth >= 24), `${path} contact social marks should be prominent and touch-sized`);
    assert.ok(geometry.every((item) => item.width === 48 && item.height === 48 && item.iconWidth >= 25), `${path} contact-page social marks should retain their existing prominence`);
    assert.deepEqual(geometry.map((item) => item.color), ['rgb(193, 53, 132)', 'rgb(24, 119, 242)', 'rgb(17, 17, 17)', 'rgb(10, 102, 194)'], `${path} contact social marks should retain recognizable brand colors`);
    const linkedIn = page.locator('.rosa-preview-contact__social-link[data-social-network="linkedin"]');
    await linkedIn.hover();
    const linkedInHover = await linkedIn.locator('svg').evaluate((svg) => ({
      background: getComputedStyle(svg.closest('a')).backgroundColor,
      tile: getComputedStyle(svg.querySelector('rect')).fill,
      mark: getComputedStyle(svg.querySelector('path')).stroke,
    }));
    assert.equal(linkedInHover.tile, linkedInHover.background, `${path} Contact LinkedIn mark must remain visible while hovered`);
    assert.equal(linkedInHover.mark, 'rgb(255, 255, 255)', `${path} Contact LinkedIn letters must retain contrast while hovered`);
    await page.close();
  }

  for (const path of ['/ar/', '/ar/about/', '/ar/contact/', '/ar/shop/', '/ar/catalogues/', '/ar/news/', '/ar/quote-request/', '/ar/product/stevens-scissors-regular/?rosa_sku=04-0901']) {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
    const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
    const visibleCopy = await page.locator('body').innerText();
    assert.doesNotMatch(visibleCopy, /روزا/, `${path} must use روسا, not روزا, in Arabic copy`);
    assert.doesNotMatch(visibleCopy, /\bROSA\b/i, `${path} must not show the Latin brand spelling in Arabic copy`);
    const accessibleBrandCopy = await page.locator('[aria-label], img[alt]').evaluateAll((nodes) => nodes.map((node) => node.getAttribute('aria-label') || node.getAttribute('alt') || '').join('\n'));
    assert.doesNotMatch(accessibleBrandCopy, /روزا|\bROSA\b/i, `${path} accessible labels must use the corrected Arabic brand spelling`);
    await page.close();
  }

  for (const path of ['/', '/ar/']) {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
    const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${path} mobile returned HTTP ${response?.status() ?? 'no response'}`);
    const geometry = await page.evaluate(() => ({
      footerHeight: Math.round(document.querySelector('[data-rosa-preview-footer]')?.getBoundingClientRect().height || 0),
      scrollWidth: document.documentElement.scrollWidth,
      clientWidth: document.documentElement.clientWidth,
    }));
    assert.ok(geometry.footerHeight > 300 && geometry.footerHeight < 960, `${path} mobile footer height is not balanced: ${geometry.footerHeight}px`);
    assert.ok(geometry.scrollWidth <= geometry.clientWidth + 1, `${path} mobile overflows horizontally`);
    await page.close();
  }
  process.stdout.write('PASS: bilingual footer navigation, logo treatment, family-link removal, responsive geometry and overflow are verified\n');
} finally {
  await browser.close();
}
