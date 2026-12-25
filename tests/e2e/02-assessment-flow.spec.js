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

test('registration, assessment autosave/resume, report, print view and ownership', async ({ browser }) => {
  const context = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR', viewport: { width: 1366, height: 900 } });
  const page = await context.newPage();
  const suffix = uniqueSuffix();
  const user = {
    login: `e2e_${suffix}`,
    email: `e2e_${suffix}@example.test`,
    pass: 'Assessment!2026',
    name: 'کاربر ارزیابی',
  };

  await test.step('register a new account through the Persian form', async () => {
    await registerUser(page, fixtures.urls.register, user);
    await expect(page).toHaveURL(/\/dashboard\//);
    await expect(page.locator('.dashboard-shell')).toBeVisible();
    await expect(page.locator('.dashboard-user')).toContainText('کاربر ارزیابی');
  });

  let resultUrl = '';

  await test.step('catalogue and category filter list sample assessments', async () => {
    await page.goto(fixtures.urls.assessments, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('.psy-assessment-card')).toHaveCount(3);
    const pills = page.locator('.psy-filter-pill');
    expect(await pills.count()).toBeGreaterThanOrEqual(2);
    await Promise.all([
      page.waitForURL(/psy_cat=/),
      pills.nth(1).click(),
    ]);
    await page.goto(fixtures.assessments.self_awareness.url, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('.psy-badge--warning').first()).toContainText('محتوای نمونه — غیربالینی');
    await expect(page.locator('form input[name="action"][value="psy_start_assessment"]')).toHaveCount(1);
    await assertNoPhpErrors(page, 'assessment intro');
  });

  await test.step('start assessment, verify autosave, reload and resume', async () => {
    await submitAndWait(page, page.getByRole('button', { name: /شروع آزمون/ }));
    await expect(page).toHaveURL(/[?&]psy_session=/);
    await expect(page.locator('.psy-progress')).toHaveAttribute('role', 'progressbar');
    await expect(page.locator('.psy-question-prompt').first()).toBeVisible();

    await page.locator('.psy-option').nth(2).click();
    await expect(page.locator('[data-psy-save-status]')).toContainText('ذخیره شد');
    await page.reload({ waitUntil: 'domcontentloaded' });
    await expect(page.locator('input[name="option_id"]:checked')).toHaveCount(1);

    await submitAndWait(page, page.locator('button[name="direction"][value="save_exit"]'));
    await expect(page).toHaveURL(/psy_tab=assessments/);
    await expect(page.locator('.psy-row-card a', { hasText: 'ادامه آزمون' }).first()).toBeVisible();

    await submitAndWait(page, page.locator('.psy-row-card a', { hasText: 'ادامه آزمون' }).first());
    await expect(page).toHaveURL(/[?&]psy_session=/);
    await expect(page.locator('input[name="option_id"]:checked')).toHaveCount(1);
  });

  await test.step('finish the assessment and verify the rule-based report', async () => {
    await completeAssessment(page);
    await expect(page).toHaveURL(/[?&]psy_result=\d+/);
    resultUrl = page.url();
    await expect(page.locator('.psy-report')).toBeVisible();
    await expect(page.locator('.psy-report h1')).toContainText('خودآگاهی و مدیریت استرس');
    await expect(page.getByText('محتوای نمونه — غیربالینی').first()).toBeVisible();
    await expect(page.locator('#psy-report-dimensions-title')).toBeVisible();
    await expect(page.locator('#psy-report-interpretation-title')).toBeVisible();
    await expect(page.locator('#psy-report-exercises-title')).toBeVisible();
    await expect(page.locator('#psy-report-recommendations-title')).toBeVisible();
    await expect(page.locator('.psy-dim').first()).toBeVisible();
    await expect(page.locator('.psy-report__toolbar a', { hasText: 'دریافت نسخه PDF' })).toBeVisible();
    await assertNoPhpErrors(page, 'individual report');
  });

  await test.step('print/PDF view renders without site chrome styles', async () => {
    const href = await page.locator('.psy-report__toolbar a', { hasText: 'دریافت نسخه PDF' }).getAttribute('href');
    expect(href).toContain('psy_report_print=1');
    const printPage = await context.newPage();
    const response = await printPage.goto(href, { waitUntil: 'domcontentloaded' });
    expect(response.status()).toBe(200);
    await expect(printPage.locator('body')).toHaveClass(/psy-report-print/);
    await expect(printPage.locator('.psy-report--print')).toBeVisible();
    await expect(printPage.locator('[data-psy-print]')).toBeVisible();
    await expect(printPage.locator('.psy-report h1')).toContainText('خودآگاهی و مدیریت استرس');
    await printPage.close();
  });

  await test.step('dashboard and history list the completed report', async () => {
    await page.goto(`${fixtures.urls.dashboard}?psy_tab=reports`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#dash-individual-reports')).toBeVisible();
    await expect(page.locator('.psy-row-card').first()).toContainText('خودآگاهی و مدیریت استرس');

    await page.goto(fixtures.urls.history, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#psy-results-title')).toBeVisible();
    await expect(page.locator('.psy-row-card a', { hasText: 'مشاهده گزارش' }).first()).toBeVisible();
  });

  await test.step('another user cannot open the report by URL', async () => {
    const otherContext = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR' });
    const otherPage = await otherContext.newPage();
    await loginUser(otherPage, fixtures.urls.login, fixtures.users.member);
    await otherPage.goto(resultUrl, { waitUntil: 'domcontentloaded' });
    await expect(otherPage.getByText('این گزارش برای حساب کاربری شما در دسترس نیست').first()).toBeVisible();
    await otherContext.close();
  });

  await test.step('logout from the dashboard', async () => {
    await page.goto(fixtures.urls.dashboard, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('.dashboard-logout')).toBeVisible();
    await submitAndWait(page, page.locator('.dashboard-logout'));
    await expect(page.locator('.header-account__label')).toHaveText('ورود / ثبت‌نام');
  });

  await context.close();
});
