'use strict';

const { test, expect } = require('@playwright/test');
const {
  fixtures,
  uniqueSuffix,
  submitAndWait,
  registerUser,
  loginUser,
  completeAssessment,
  assertNoPhpErrors,
} = require('./helpers');

test.describe.configure({ mode: 'serial' });

test('couples invitation, partner assessment, shared report, access control and withdrawal', async ({ browser }) => {
  const contextA = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR', viewport: { width: 1366, height: 900 } });
  const contextB = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR', viewport: { width: 1366, height: 900 } });
  const pageA = await contextA.newPage();
  const pageB = await contextB.newPage();

  const suffix = uniqueSuffix();
  const userA = { login: `couplea_${suffix}`, email: `couplea_${suffix}@example.test`, pass: 'CoupleA!2026', name: 'طرف اول' };
  const userB = { login: `coupleb_${suffix}`, email: `coupleb_${suffix}@example.test`, pass: 'CoupleB!2026', name: 'طرف دوم' };

  let statusUrl = '';
  let inviteUrl = '';
  let reportUrl = '';
  let resultUrlA = '';

  await test.step('user A registers and completes the couples-enabled assessment', async () => {
    await registerUser(pageA, fixtures.urls.register, userA);
    await expect(pageA).toHaveURL(/\/dashboard\//);

    await pageA.goto(fixtures.assessments.relationship.url, { waitUntil: 'domcontentloaded' });
    await expect(pageA.getByText('قابل انجام به‌صورت مشترک با همسر').first()).toBeVisible();
    await submitAndWait(pageA, pageA.getByRole('button', { name: /شروع آزمون/ }));
    await expect(pageA).toHaveURL(/[?&]psy_session=/);
    await completeAssessment(pageA);
    await expect(pageA).toHaveURL(/[?&]psy_result=\d+/);
    resultUrlA = pageA.url();
    await expect(pageA.locator('.psy-report')).toBeVisible();
  });

  await test.step('user A creates a single-use invitation with explicit consent', async () => {
    await pageA.goto(fixtures.urls.couples, { waitUntil: 'domcontentloaded' });
    await expect(pageA.locator('.psy-couples-header h1')).toContainText('دعوت از همسر');
    const card = pageA.locator('.psy-couple-card').first();
    await expect(card).toContainText('سبک‌های ارتباطی در رابطه');
    await expect(card.locator('input[name="creator_consent"]')).toBeVisible();
    await card.locator('input[name="creator_consent"]').check();
    await submitAndWait(pageA, card.getByRole('button', { name: 'ساخت دعوت‌نامه برای همسر' }));
    await expect(pageA).toHaveURL(/[?&]psy_couple=/);
    statusUrl = pageA.url();

    const copyInput = pageA.locator('input.psy-copy-box__input').first();
    await expect(copyInput).toBeVisible();
    inviteUrl = await copyInput.inputValue();
    expect(inviteUrl).toMatch(/psy_invite=[a-f0-9]{48}/);
    await expect(pageA.locator('button[data-psy-copy]').first()).toBeVisible();
    await expect(pageA.locator('.psy-timeline')).toBeVisible();
    await expect(pageA.locator('.psy-timeline')).toContainText('دعوت‌نامه ساخته شد');
  });

  await test.step('user B opens the invite logged out, registers, accepts and completes the same assessment', async () => {
    await pageB.goto(inviteUrl, { waitUntil: 'domcontentloaded' });
    await expect(pageB.getByRole('heading', { name: 'دعوت به یک آزمون مشترک' })).toBeVisible();
    const registerHref = await pageB.locator('.psy-couples-auth-card a', { hasText: 'ثبت‌نام' }).getAttribute('href');
    expect(registerHref).toContain('redirect_to=');

    await registerUser(pageB, registerHref, userB);
    await expect(pageB).toHaveURL(/psy_invite=[a-f0-9]{48}/);
    await expect(pageB.locator('.psy-invite-layout')).toBeVisible();
    await expect(pageB.locator('.psy-consent-box')).toContainText('رضایت‌نامه اشتراک‌گذاری گزارش مشترک');

    await pageB.locator('input[name="consent"]').check();
    await submitAndWait(pageB, pageB.getByRole('button', { name: 'پذیرش دعوت و شروع آزمون' }));
    await expect(pageB).toHaveURL(/[?&]psy_session=/);
    await completeAssessment(pageB);
    await expect(pageB).toHaveURL(/[?&]psy_result=\d+/);
    await expect(pageB.locator('.psy-report')).toBeVisible();
  });

  await test.step('both participants can read the shared report and print it', async () => {
    for (const [label, page] of [['A', pageA], ['B', pageB]]) {
      await page.goto(statusUrl, { waitUntil: 'domcontentloaded' });
      await expect(page.locator('.psy-completed-card'), `${label} status`).toBeVisible();
      const reportLink = page.getByRole('link', { name: 'مشاهده گزارش مشترک' }).first();
      await Promise.all([
        page.waitForURL(/psy_view=report/),
        reportLink.click(),
      ]);
      reportUrl = page.url();
      await expect(page.locator('.psy-couple-report')).toBeVisible();
      await expect(page.locator('.psy-couple-report h1')).toContainText('گزارش مشترک سبک‌های ارتباطی');
      await expect(page.getByText('بدون نمره سازگاری یا پیش‌بینی رابطه').first()).toBeVisible();
      await expect(page.locator('#psy-couple-dimensions-title')).toBeVisible();
      expect(await page.locator('.psy-cd').count()).toBeGreaterThanOrEqual(4);
      await expect(page.locator('#psy-couple-exercises-title')).toBeVisible();
      await expect(page.locator('[data-psy-print]')).toBeVisible();
      await assertNoPhpErrors(page, `couples report (${label})`);
    }
  });

  await test.step('a third logged-in user cannot open the status or shared report', async () => {
    const contextC = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR' });
    const pageC = await contextC.newPage();
    await loginUser(pageC, fixtures.urls.login, fixtures.users.member);
    await pageC.goto(statusUrl, { waitUntil: 'domcontentloaded' });
    await expect(pageC.getByText('این صفحه در دسترس نیست').first()).toBeVisible();
    await pageC.goto(reportUrl, { waitUntil: 'domcontentloaded' });
    await expect(pageC.getByText('این صفحه در دسترس نیست').first()).toBeVisible();
    await contextC.close();
  });

  await test.step('withdrawing sharing deletes the shared report for both people but keeps individual reports', async () => {
    await pageB.goto(statusUrl, { waitUntil: 'domcontentloaded' });
    await expect(pageB.locator('.psy-withdraw-card')).toBeVisible();
    pageB.once('dialog', (dialog) => dialog.accept());
    await submitAndWait(pageB, pageB.locator('.psy-withdraw-card button'));
    await expect(pageB).toHaveURL(/\/couples\//);
    await expect(pageB.locator('.psy-notice--success')).toContainText('لغو');

    await pageA.goto(reportUrl, { waitUntil: 'domcontentloaded' });
    await expect(pageA.getByText('این گزارش مشترک لغو شده است').first()).toBeVisible();

    await pageA.goto(resultUrlA, { waitUntil: 'domcontentloaded' });
    await expect(pageA.locator('.psy-report')).toBeVisible();
    await expect(pageA.locator('.psy-report h1')).toContainText('سبک‌های ارتباطی در رابطه');
  });

  await contextA.close();
  await contextB.close();
});
