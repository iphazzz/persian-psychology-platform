'use strict';

const { test, expect } = require('@playwright/test');
const { fixtures, assertNoPhpErrors } = require('./helpers');

const pages = [
  ['home', fixtures.urls.home, /خودت را بهتر بشناس/],
  ['about', fixtures.urls.about, /درباره ما/],
  ['contact', fixtures.urls.contact, /پیام خود را بنویسید/],
  ['faq', fixtures.urls.faq, /سوالات متداول/],
  ['services', fixtures.urls.services, /خدمات/],
  ['assessments catalogue', fixtures.urls.assessments, /آزمون‌های روان‌شناسی/],
  ['results history (logged out)', fixtures.urls.history, /برای مشاهده سوابق وارد شوید/],
  ['couples (logged out)', fixtures.urls.couples, /شناخت تفاوت‌ها/],
  ['login', fixtures.urls.login, /ورود به حساب/],
  ['register', fixtures.urls.register, /ساخت حساب کاربری/],
  ['lost password', fixtures.urls.lost_password, /بازیابی رمز عبور/],
  ['reset password (no key)', fixtures.urls.reset_password, /پیوند بازیابی نامعتبر/],
  ['blog', fixtures.urls.blog, /مقالات|وبلاگ/],
  ['terms', fixtures.urls.terms, /قوانین و مقررات/],
  ['privacy', fixtures.urls.privacy, /حریم خصوصی/],
  ['store', fixtures.urls.store, new RegExp(fixtures.products.self_awareness.name.slice(0, 12))],
  ['cart', fixtures.urls.cart, /سبد خرید/],
  ['single product', fixtures.products.self_awareness.url, new RegExp(fixtures.products.self_awareness.name.slice(0, 14))],
  ['article', fixtures.urls.post, /./],
  ['article category', fixtures.urls.post_category, /./],
  ['product category', fixtures.urls.product_category, /./],
  ['search', `${fixtures.urls.home}?s=${encodeURIComponent('اضطراب')}`, /جست‌وجو|نتیجه/],
];

test.describe('Public pages, RTL shell and SEO endpoints', () => {
  test('home page renders the Persian RTL shell with real content', async ({ page }) => {
    const response = await page.goto(fixtures.urls.home, { waitUntil: 'domcontentloaded' });
    expect(response.status()).toBe(200);
    await expect(page.locator('html')).toHaveAttribute('lang', 'fa-IR');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.locator('h1')).toContainText('خودت را بهتر بشناس');
    await expect(page.locator('header.site-header')).toBeVisible();
    await expect(page.locator('footer')).toBeVisible();
    await expect(page.locator('.psy-assessment-card')).toHaveCount(3);
    await expect(page.locator('.psy-badge--warning').first()).toContainText('نمونه');
    await expect(page.locator('body')).toHaveCSS('direction', 'rtl');
    await assertNoPhpErrors(page, 'home');
  });

  for (const [name, url, marker] of pages) {
    test(`${name} renders`, async ({ page }) => {
      expect(url, `fixture URL missing for ${name}`).toBeTruthy();
      const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
      expect(response.status(), url).toBe(200);
      await expect(page.locator('html')).toHaveAttribute('lang', 'fa-IR');
      await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
      const text = await page.locator('body').innerText();
      expect(text, url).toMatch(marker);
      await assertNoPhpErrors(page, name);
    });
  }

  test('FAQ page exposes accessible disclosure items', async ({ page }) => {
    await page.goto(fixtures.urls.faq, { waitUntil: 'domcontentloaded' });
    const details = page.locator('details');
    expect(await details.count()).toBeGreaterThanOrEqual(3);
  });

  test('contact form has Persian fields, nonce and privacy consent', async ({ page }) => {
    await page.goto(fixtures.urls.contact, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#psy-contact-name')).toBeVisible();
    await expect(page.locator('#psy-contact-email')).toBeVisible();
    await expect(page.locator('#psy-contact-message')).toBeVisible();
    await expect(page.locator('form input[name="action"][value="psy_contact"]')).toHaveCount(1);
    await expect(page.locator('form input[name="_wpnonce"]').first()).toHaveAttribute('value', /[a-f0-9]{10}/);
    await expect(page.locator('input[name="privacy_consent"]')).toBeVisible();
  });

  test('checkout and account require login', async ({ page }) => {
    await page.goto(fixtures.urls.checkout, { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/\/login\//);
    await expect(page.locator('#psy-login-user')).toBeVisible();

    await page.goto(fixtures.urls.account, { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/\/login\//);
  });

  test('unknown URLs return the Persian 404 page', async ({ page }) => {
    const response = await page.goto(`${fixtures.baseUrl}/this-page-does-not-exist-${Date.now()}/`, { waitUntil: 'domcontentloaded' });
    expect(response.status()).toBe(404);
    await expect(page.locator('body')).toContainText('گم شده');
    await assertNoPhpErrors(page, '404');
  });

  test('sitemap and robots endpoints respond', async ({ request }) => {
    const sitemap = await request.get(`${fixtures.baseUrl}/wp-sitemap.xml`);
    expect(sitemap.status()).toBe(200);
    expect(await sitemap.text()).toContain('sitemapindex');

    const robots = await request.get(`${fixtures.baseUrl}/robots.txt`);
    expect(robots.status()).toBe(200);
  });

  test('REST autosave rejects unauthenticated requests with 401', async ({ request }) => {
    const response = await request.post(
      `${fixtures.baseUrl}/wp-json/psy/v1/sessions/00000000-0000-0000-0000-000000000000/answers`,
      { data: { question_id: 1, option_id: 1 } }
    );
    expect(response.status()).toBe(401);
  });
});
