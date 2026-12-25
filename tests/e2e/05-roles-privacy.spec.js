'use strict';

const { test, expect } = require('@playwright/test');
const {
  fixtures,
  readMails,
  waitForMail,
  submitAndWait,
  loginUser,
} = require('./helpers');

test.describe.configure({ mode: 'serial' });

async function expectAdminDenied(page, url) {
  const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
  const body = await page.locator('body').innerText();
  const denied = response.status() === 403 || /Sorry|not allowed|اجازه|دسترسی/.test(body);
  expect(denied, `expected admin access to be denied for ${url} (status ${response.status()})`).toBeTruthy();
}

test('member privacy request sends a confirmation email', async ({ browser }) => {
  const context = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR' });
  const page = await context.newPage();
  await loginUser(page, fixtures.urls.login, fixtures.users.member);

  await page.goto(`${fixtures.urls.dashboard}?psy_tab=privacy`, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#dash-privacy-policy')).toBeVisible();
  const mailStart = readMails().length;
  await submitAndWait(page, page.getByRole('button', { name: 'ثبت درخواست دریافت داده‌ها' }));
  const flash = await page.locator('.psy-notice').first().innerText();

  if (flash.includes('درخواست ثبت شد')) {
    const mail = await waitForMail(
      (entry) => String(entry.to).includes(fixtures.users.member.email) && String(entry.message).includes('confirmaction'),
      { fromIndex: mailStart }
    );
    expect(String(mail.message)).toContain('confirmaction');
  } else {
    expect(flash).toContain('درخواست مشابهی');
  }

  await context.close();
});

test('standard administrator manages content but is denied raw-answer screens', async ({ browser }) => {
  const context = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR' });
  const page = await context.newPage();
  await loginUser(page, fixtures.urls.login, fixtures.admin, `${fixtures.baseUrl}/wp-admin/`);
  await expect(page).toHaveURL(/\/wp-admin\//);

  await page.goto(`${fixtures.baseUrl}/wp-admin/`, { waitUntil: 'domcontentloaded' });
  const menuText = await page.locator('#adminmenu').innerText();
  expect(menuText).toContain('آزمون‌های روان‌شناسی');
  expect(menuText).not.toContain('داده‌ها و حریم خصوصی');

  const assessments = await page.goto(`${fixtures.baseUrl}/wp-admin/admin.php?page=psy-assessments`, { waitUntil: 'domcontentloaded' });
  expect(assessments.status()).toBe(200);
  await expect(page.locator('body')).toContainText('آزمون‌های روان‌شناسی');

  await expectAdminDenied(page, `${fixtures.baseUrl}/wp-admin/admin.php?page=psy-privacy-data`);
  await expectAdminDenied(page, `${fixtures.baseUrl}/wp-admin/admin.php?page=psy-sessions`);

  await context.close();
});

test('privacy officer can view raw answers, audit log and retention settings', async ({ browser }) => {
  const context = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR' });
  const page = await context.newPage();
  const privacyUrl = `${fixtures.baseUrl}/wp-admin/admin.php?page=psy-privacy-data`;
  await loginUser(page, fixtures.urls.login, fixtures.users.privacy, privacyUrl);
  await expect(page).toHaveURL(/page=psy-privacy-data/);

  await expect(page.locator('body')).toContainText('نشست‌ها و پاسخ‌های آزمون');
  expect(await page.locator('table tbody tr').count()).toBeGreaterThanOrEqual(1);

  await page.goto(`${fixtures.baseUrl}/wp-admin/admin.php?page=psy-sessions&session=${fixtures.member_session_id}`, { waitUntil: 'domcontentloaded' });
  const detailText = await page.locator('body').innerText();
  expect(detailText).toContain('پاسخ‌های نشست');
  expect(detailText).toContain('این مشاهده در گزارش ممیزی ثبت شد');
  expect(detailText).toContain('می‌توانم نام دقیق احساسی');
  expect(detailText).toContain('خیلی زیاد');

  await page.goto(`${fixtures.baseUrl}/wp-admin/admin.php?page=psy-audit-log`, { waitUntil: 'domcontentloaded' });
  const auditText = await page.locator('body').innerText();
  expect(auditText).toContain('گزارش ممیزی');
  expect(auditText).toContain('مشاهده پاسخ‌های خام');
  expect(auditText).not.toContain('می‌توانم نام دقیق احساسی');

  await page.goto(`${fixtures.baseUrl}/wp-admin/admin.php?page=psy-data-retention`, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('body')).toContainText('نگهداری داده‌ها');
  await expect(page.locator('form input[name="action"][value="psy_save_retention_settings"]')).toHaveCount(1);

  await context.close();
});

test('clinician can preview reports but is denied raw answers', async ({ browser }) => {
  const context = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR' });
  const page = await context.newPage();
  const previewUrl = `${fixtures.baseUrl}/wp-admin/admin.php?page=psy-reports&result=${fixtures.member_result_id}`;
  await loginUser(page, fixtures.urls.login, fixtures.users.clinician, previewUrl);
  await expect(page).toHaveURL(/page=psy-reports/);

  const previewText = await page.locator('body').innerText();
  expect(previewText).toContain('نمای مدیریتی گزارش');
  expect(previewText).toContain('گزارش تحلیلی');
  expect(previewText).toContain('خودآگاهی و مدیریت استرس');

  await page.goto(`${fixtures.baseUrl}/wp-admin/admin.php?page=psy-reports`, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('body')).toContainText('گزارش‌های تحلیلی');

  const assessments = await page.goto(`${fixtures.baseUrl}/wp-admin/admin.php?page=psy-assessments`, { waitUntil: 'domcontentloaded' });
  expect(assessments.status()).toBe(200);

  await expectAdminDenied(page, `${fixtures.baseUrl}/wp-admin/admin.php?page=psy-privacy-data`);

  await context.close();
});
