import assert from 'node:assert/strict';
import { randomUUID } from 'node:crypto';
import { createRequire } from 'node:module';

const web = new URL(process.argv[2] || 'http://localhost:18088/');
const sink = new URL(process.argv[3] || 'http://localhost:18089/');
for (const url of [web, sink]) {
  assert.ok(['localhost', '127.0.0.1'].includes(url.hostname), 'Use an isolated, loopback WordPress and Mailpit.');
}
const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const browser = await chromium.launch({
  executablePath: process.env.ROSA_CHROMIUM || undefined,
  args: process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1' ? ['--no-sandbox'] : [],
});
const staff = 'staff@example.test';
const testId = randomUUID().slice(0, 8);

async function mailbox() {
  const response = await fetch(new URL('/api/v1/messages?limit=100', sink));
  assert.equal(response.status, 200);
  return (await response.json()).messages;
}

const to = (row, email) => row.To?.some((entry) => entry.Address === email);
const mailCount = async (email) => (await mailbox()).filter((row) => to(row, email)).length;

async function read(row) {
  const response = await fetch(new URL('/api/v1/message/' + row.ID, sink));
  assert.equal(response.status, 200);
  return response.json();
}

async function visit(page, url) {
  const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
  assert.ok(response?.ok(), url + ' must render.');
}

async function configureContext(viewport) {
  const context = await browser.newContext({ viewport });
  await context.route('https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=rosaInquiryTurnstileLoaded', (route) => route.fulfill({
    contentType: 'application/javascript',
    body: 'window.turnstile={render(el,opts){el.dataset.localTestReady="1";opts.callback(opts.action);return 0},reset(){}};window.rosaInquiryTurnstileLoaded();',
  }));
  await context.route((url) => url.origin !== web.origin && url.hostname !== 'challenges.cloudflare.com', (route) => route.abort());
  return context;
}

async function seedQuote(page) {
  await page.waitForFunction(() => window.RosaQuoteBasket && document.querySelector('[data-rosa-quote-request-catalog]'));
  return page.evaluate(() => {
    const catalogue = JSON.parse(document.querySelector('[data-rosa-quote-request-catalog]').textContent);
    const item = catalogue.find((entry) => Number(entry.variationId) > 0 && entry.sku);
    if (!item) throw new Error('An existing WooCommerce variation is required.');
    window.RosaQuoteBasket.clear();
    window.RosaQuoteBasket.add({ ...item, quantity: 2 });
    return item;
  });
}

async function run(channel, locale, mobile) {
  const quote = channel === 'quote';
  const prefix = locale === 'ar' ? '/ar' : '';
  const formPath = prefix + (quote ? '/quote-request/' : '/contact/');
  const viewport = mobile ? { width: 390, height: 844 } : { width: 1440, height: 900 };
  const context = await configureContext(viewport);
  const page = await context.newPage();
  const email = channel + '-' + locale + '-' + testId + '@example.test';
  const before = await mailCount(staff);
  const message = 'Local request ' + email;

  try {
    await visit(page, new URL(formPath, web).href);
    const item = quote ? await seedQuote(page) : null;
    const form = page.locator(quote ? '[data-rosa-quote-request-form]' : '[data-rosa-contact-form]');
    assert.equal(await form.count(), 1);
    await form.locator('[data-local-test-ready]').waitFor({ state: 'attached' });
    await form.locator('[name=name]').fill('Local Buyer');
    await form.locator('[name=email]').fill(email);
    if (quote) {
      await form.locator('[name=notes]').fill(message);
    } else {
      await form.locator('[name=subject]').fill('Local test subject');
      await form.locator('[name=message]').fill(message);
    }
    const submit = form.locator(quote ? '[data-rosa-quote-request-submit]' : 'button[type=submit]');
    const action = await form.getAttribute('action');
    const responsePromise = page.waitForResponse((response) => response.url() === action && response.request().method() === 'POST');
    await submit.click();
    const response = await responsePromise;
    const result = await response.json();
    assert.equal(response.status(), 202, JSON.stringify(result));
    assert.equal(result.state, 'pending_verification');
    const dialog = page.locator('[data-rosa-inquiry-pending][open]');
    await dialog.waitFor();
    assert.equal(await dialog.locator('bdi').textContent(), email);
    assert.equal(await dialog.locator('[data-inquiry-close]').evaluate((button) => document.activeElement === button), true);
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
    await dialog.locator('[data-inquiry-edit-email]').click();
    assert.equal(await form.locator('[name=email]').evaluate((input) => document.activeElement === input), true);
    if (quote) assert.equal(await page.evaluate(() => window.RosaQuoteBasket.getState().items.length), 1);
    if (quote && locale === 'en' && process.env.ROSA_INQUIRY_SCREENSHOT) {
      await submit.click();
      await dialog.waitFor();
      await page.screenshot({ path: process.env.ROSA_INQUIRY_SCREENSHOT + '-pending.png' });
    }

    assert.equal(await mailCount(staff), before, 'Pending must send no staff email.');
    const mailRows = (await mailbox()).filter((entry) => to(entry, email));
    assert.equal(mailRows.length, 1, 'Exactly one verification email.');
    const initialMail = await read(mailRows[0]);
    assert.doesNotMatch(initialMail.Text, /Local request/);
    const link = initialMail.Text.match(/https?:\/\/\S+\/verify-inquiry\/[a-f0-9]{32}\/\?token=[a-f0-9]{64}/)?.[0];
    assert.ok(link, 'Mail must have a recognizable verification link.');
    assert.equal(new URL(link).origin, web.origin);
    const initialHead = await context.request.head(link);
    assert.equal(initialHead.status(), 204);
    assert.equal(initialHead.headers()['set-cookie'], undefined);
    const scan = await context.request.get(link, { maxRedirects: 0 });
    assert.equal(scan.status(), 303);
    assert.ok(!scan.headers().location.includes('token='));
    assert.match(scan.headers()['cache-control'], /no-store/);
    assert.match(scan.headers()['referrer-policy'], /no-referrer/);
    assert.equal(await mailCount(staff), before, 'Link scanners must send nothing.');

    const onOtherDevice = locale === 'ar';
    const noJavaScript = onOtherDevice && !quote;
    const confirmer = onOtherDevice ? await browser.newContext({ javaScriptEnabled: !noJavaScript, viewport }) : context;
    try {
      const confirmation = await confirmer.newPage();
      await visit(confirmation, link);
      assert.equal(new URL(confirmation.url()).search, '');
      const proof = await confirmation.locator('input[name=proof]').getAttribute('value');
      assert.ok(proof);
      assert.equal(await confirmation.getByRole('button', { name: locale === 'ar' ? 'تأكيد وإرسال' : 'Confirm and send' }).count(), 1);

      if (channel === 'contact' && locale === 'en') {
        const confirmUrl = confirmation.url();
        const results = await Promise.all([
          confirmer.request.post(confirmUrl, { form: { proof }, maxRedirects: 0 }),
          confirmer.request.post(confirmUrl, { form: { proof }, maxRedirects: 0 }),
        ]);
        assert.equal(results.filter((reply) => reply.status() === 303).length, 1);
        const redirect = results.find((reply) => reply.status() === 303).headers().location;
        await visit(confirmation, redirect);
      } else {
        await Promise.all([
          confirmation.waitForURL((url) => url.pathname === prefix + '/contact/'),
          confirmation.locator('button[type=submit]').click(),
        ]);
      }

      const receipt = confirmation.locator('[data-rosa-inquiry-receipt]');
      await receipt.waitFor({ state: 'attached' });
      assert.equal(await receipt.getAttribute('data-channel'), channel);
      assert.equal(await receipt.getAttribute('data-rosa-inquiry-receipt'), result.reference);
      if (noJavaScript) {
        assert.ok(await receipt.getByRole('status').isVisible());
      } else {
        await receipt.locator('dialog[open]').waitFor();
        if (quote) {
          if (process.env.ROSA_INQUIRY_SCREENSHOT) {
            await confirmation.screenshot({ path: process.env.ROSA_INQUIRY_SCREENSHOT + (onOtherDevice ? '-sent-ar-mobile.png' : '-sent.png') });
          }
          const clear = receipt.locator('[data-inquiry-clear-basket]');
          if (onOtherDevice) {
            assert.equal(await clear.isVisible(), false);
            assert.equal(await page.evaluate(() => window.RosaQuoteBasket.getState().items.length), 1);
          } else {
            await clear.click();
            assert.equal(await confirmation.evaluate(() => window.RosaQuoteBasket.getState().items.length), 0);
          }
        }
      }

      await visit(confirmation, new URL(prefix + '/contact/?rosa_inquiry_return=' + result.reference, web).href);
      assert.equal(await confirmation.locator('[data-rosa-inquiry-receipt]').count(), 0);
      await confirmer.request.get(link);
      assert.equal(await mailCount(staff), before + 1, 'Confirm and replay must produce only one staff email.');
      const staffRows = (await mailbox()).filter((row) => to(row, staff));
      const staffMail = await read(staffRows[0]);
      assert.ok(staffMail.Text.includes(message), 'Staff receives the saved request text.');
      assert.equal(staffMail.ReplyTo?.[0]?.Address, email);
      assert.equal(staffMail.Cc?.length || 0, 0);
      if (quote) {
        assert.ok(staffMail.Text.includes(item.sku));
        assert.match(staffMail.Text, /(?:Quantity|الكمية)\s*:\s*2/u);
      }

      if (channel === 'contact' && locale === 'en') {
        const data = response.request().postDataJSON();
        const otherForm = await context.newPage();
        await visit(otherForm, new URL('/quote-request/', web).href);
        const quoteItem = await seedQuote(otherForm);
        const nonce = await otherForm.locator('[name=rosa_quote_nonce]').getAttribute('value');
        const otherAction = await otherForm.locator('[data-rosa-quote-request-form]').getAttribute('action');
        const quoteData = {
          locale: 'en', nonce, website: '', attempt: randomUUID().replaceAll('-', ''),
          challenge: 'rosa_quote',
          customer: { name: 'Local Buyer', email },
          items: [{ productId: quoteItem.productId, variationId: quoteItem.variationId, sku: quoteItem.sku, quantity: 1 }],
        };
        const limited = await context.request.post(otherAction, { data: quoteData });
        assert.equal(limited.status(), 429, await limited.text());
        assert.ok(Number(limited.headers()['retry-after']) > 0, 'Rate limit must announce a delay.');
        assert.equal(await mailCount(email), 1, 'Email limits are shared across Contact and Quote.');
        const prepare = await context.request.post(otherAction, { data: { ...quoteData, operation: 'whatsapp', challenge: undefined } });
        assert.equal(prepare.status(), 200);
        const whatsapp = new URL((await prepare.json()).whatsapp.url);
        assert.equal(whatsapp.hostname, 'wa.me');
        assert.ok(whatsapp.searchParams.get('text').includes(quoteItem.sku));
        assert.equal(await mailCount(staff), before + 1);
        const legacy = await context.request.post(action, { data: { ...data, email: 'legacy@example.test', attempt: undefined, challenge: undefined } });
        assert.equal(legacy.status(), 422);
        assert.equal(await mailCount(staff), before + 1);
      }
    } finally {
      if (onOtherDevice) await confirmer.close();
    }

    process.stdout.write('PASS ' + channel + ' ' + locale + ' at ' + viewport.width + 'px\n');
  } finally {
    await context.close();
  }
}

async function parallelReceipts() {
  const context = await configureContext({ width: 1440, height: 900 });
  try {
    const before = await mailCount(staff);
    const drafts = await Promise.all(['contact', 'quote'].map(async (channel) => {
      const page = await context.newPage();
      await visit(page, new URL(channel === 'contact' ? '/contact/' : '/quote-request/', web).href);
      const form = page.locator(channel === 'contact' ? '[data-rosa-contact-form]' : '[data-rosa-quote-request-form]');
      const nonce = await form.locator(channel === 'contact' ? '[name=nonce]' : '[name=rosa_quote_nonce]').getAttribute('value');
      const name = 'Parallel verifier';
      const email = channel + '-parallel-' + testId + '@example.test';
      let content = { name, email, message: 'Contact payload' };
      if (channel === 'quote') {
        const item = await seedQuote(page);
        content = {
          customer: { name, email, notes: 'Quote payload' },
          items: [{ productId: item.productId, variationId: item.variationId, sku: item.sku, quantity: 2 }],
        };
      }
      const response = await context.request.post(await form.getAttribute('action'), {
        data: { ...content, nonce, locale: 'en', website: '', challenge: 'rosa_' + channel, attempt: randomUUID().replaceAll('-', '') },
      });
      const result = await response.json();
      assert.equal(response.status(), 202, JSON.stringify(result));
      const row = (await mailbox()).find((entry) => to(entry, email));
      const link = (await read(row)).Text.match(/https?:\/\/\S+\/verify-inquiry\/[a-f0-9]{32}\/\?token=[a-f0-9]{64}/)[0];
      await visit(page, link);
      const proof = await page.locator('input[name=proof]').getAttribute('value');
      return { channel, page, proof, reference: result.reference };
    }));
    assert.equal(await mailCount(staff), before);
    const redirects = await Promise.all(drafts.map(async ({ page, proof, reference }) => {
      const response = await context.request.post(page.url(), { form: { proof }, maxRedirects: 0 });
      assert.equal(response.status(), 303);
      const destination = response.headers().location;
      assert.equal(new URL(destination).searchParams.get('rosa_inquiry_return'), reference);
      return destination;
    }));
    await Promise.all(drafts.map(async ({ channel, page, reference }, i) => {
      await visit(page, redirects[i]);
      const receipt = page.locator('[data-rosa-inquiry-receipt]');
      await receipt.locator('dialog[open]').waitFor();
      assert.equal(await receipt.getAttribute('data-channel'), channel);
      assert.equal(await receipt.getAttribute('data-rosa-inquiry-receipt'), reference);
    }));
    assert.equal(await mailCount(staff), before + 2);
    console.log('PASS two independent requests confirmed in parallel tabs preserve both receipts');
  } finally {
    await context.close();
  }
}

try {
  if (process.env.ROSA_INQUIRY_RECEIPTS_ONLY === '1') {
    await parallelReceipts();
  } else {
    await run('contact', 'en', false);
    await run('quote', 'en', false);
    await run('contact', 'ar', true);
    await run('quote', 'ar', true);
  }
} finally {
  await browser.close();
}
