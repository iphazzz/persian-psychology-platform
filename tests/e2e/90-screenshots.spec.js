'use strict';

const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');
const { fixtures, loginUser } = require('./helpers');

const shotsDir = path.join(__dirname, 'screenshots');
fs.mkdirSync(shotsDir, { recursive: true });

async function shot(page, name, fullPage = false) {
  await page.evaluate(() => window.scrollTo(0, 0));
  await page.screenshot({ path: path.join(shotsDir, `${name}.png`), fullPage });
}

function withQuery(url, key, value) {
  const target = new URL(url);
  target.searchParams.set(key, value);
  return target.toString();
}

test.describe.configure({ mode: 'serial' });

test('capture desktop and mobile screenshots of public pages', async ({ browser }) => {
  test.setTimeout(180000);
  const desktop = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR', viewport: { width: 1440, height: 900 } });
  const page = await desktop.newPage();

  const publicShots = [
    ['home-desktop', fixtures.urls.home, true],
    ['assessments-desktop', fixtures.urls.assessments, false],
    ['store-desktop', fixtures.urls.store, false],
    ['product-desktop', fixtures.products.self_awareness.url, false],
    ['about-desktop', fixtures.urls.about, false],
    ['faq-desktop', fixtures.urls.faq, false],
    ['contact-desktop', fixtures.urls.contact, false],
    ['login-desktop', fixtures.urls.login, false],
  ];

  for (const [name, url, fullPage] of publicShots) {
    await page.goto(url, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    await shot(page, name, fullPage);
  }
  await desktop.close();

  const mobile = await browser.newContext({
    baseURL: fixtures.baseUrl,
    locale: 'fa-IR',
    viewport: { width: 390, height: 844 },
    deviceScaleFactor: 2,
    isMobile: true,
    hasTouch: true,
  });
  const mobilePage = await mobile.newPage();
  const mobileShots = [
    ['home-mobile', fixtures.urls.home, true],
    ['assessments-mobile', fixtures.urls.assessments, false],
    ['product-mobile', fixtures.products.self_awareness.url, false],
    ['login-mobile', fixtures.urls.login, false],
  ];
  for (const [name, url, fullPage] of mobileShots) {
    await mobilePage.goto(url, { waitUntil: 'domcontentloaded' });
    await expect(mobilePage.locator('body')).toBeVisible();
    await shot(mobilePage, name, fullPage);
  }
  await mobile.close();
});

test('capture member dashboard, report and couples screenshots', async ({ browser }) => {
  test.setTimeout(120000);
  const context = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR', viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();
  await loginUser(page, fixtures.urls.login, fixtures.users.member);

  await page.goto(fixtures.urls.dashboard, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('.dashboard-shell')).toBeVisible();
  await shot(page, 'dashboard-member-desktop');

  await page.goto(`${fixtures.urls.dashboard}?psy_tab=packages`, { waitUntil: 'domcontentloaded' });
  await shot(page, 'dashboard-packages-desktop');

  await page.goto(fixtures.member_result_url, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('.psy-report')).toBeVisible();
  await shot(page, 'report-member-desktop');

  await page.goto(withQuery(fixtures.member_result_url, 'psy_report_print', '1'), { waitUntil: 'domcontentloaded' });
  await expect(page.locator('.psy-report--print')).toBeVisible();
  await shot(page, 'report-print-desktop');

  await page.goto(fixtures.urls.couples, { waitUntil: 'domcontentloaded' });
  await shot(page, 'couples-member-desktop');

  await context.close();
});
