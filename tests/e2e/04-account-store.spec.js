'use strict';

const { test, expect, request: playwrightRequest } = require('@playwright/test');
const {
  fixtures,
  readMails,
  waitForMail,
  submitAndWait,
  loginUser,
  assertNoPhpErrors,
} = require('./helpers');

test.describe.configure({ mode: 'serial' });

test('password recovery email link resets the password and allows login', async ({ browser }) => {
  const context = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR' });
  const page = await context.newPage();
  const resetUser = fixtures.users.resetuser;
  const newPassword = 'NewResetPass!2026';
  const mailStart = readMails().length;

  await page.goto(fixtures.urls.lost_password, { waitUntil: 'domcontentloaded' });
  await page.locator('#psy-lost-user').fill(resetUser.login);
  await submitAndWait(page, page.getByRole('button', { name: 'ارسال پیوند بازیابی' }));
  await expect(page.locator('body')).toContainText('اگر حسابی با این مشخصات وجود داشته باشد');

  const mail = await waitForMail(
    (entry) => String(entry.to).includes(resetUser.email) && String(entry.message).includes('reset-password'),
    { fromIndex: mailStart }
  );
  const linkMatch = String(mail.message).match(/https?:\/\/[^\s]+reset-password[^\s]*/);
  expect(linkMatch, `reset link missing in email: ${mail.message}`).not.toBeNull();
  const resetUrl = linkMatch[0].replace(/[.,;)]+$/, '');

  await page.goto(resetUrl, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#psy-reset-pass1')).toBeVisible();
  await page.locator('#psy-reset-pass1').fill(newPassword);
  await page.locator('#psy-reset-pass2').fill(newPassword);
  await submitAndWait(page, page.getByRole('button', { name: 'ثبت رمز عبور جدید' }));
  await expect(page).toHaveURL(/\/login\//);
  await expect(page.locator('body')).toContainText('رمز عبور با موفقیت تغییر کرد');

  await loginUser(page, fixtures.urls.login, { login: resetUser.login, pass: newPassword });
  await expect(page.locator('.dashboard-shell')).toBeVisible();
  await expect(page.locator('.dashboard-user')).toContainText(resetUser.name);

  await context.close();
});

test('member profile, contact form, store checkout, package viewer, secure files and order access control', async ({ browser }) => {
  const context = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR', viewport: { width: 1366, height: 900 } });
  const page = await context.newPage();
  const member = fixtures.users.member;

  await loginUser(page, fixtures.urls.login, member);

  await test.step('update profile from the dashboard', async () => {
    await page.goto(`${fixtures.urls.dashboard}?psy_tab=settings`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#psy-display-name')).toBeVisible();
    const newName = 'مریم عضو ویرایش‌شده';
    await page.locator('#psy-display-name').fill(newName);
    await submitAndWait(page, page.getByRole('button', { name: 'ذخیره پروفایل' }));
    await expect(page.locator('.psy-notice--success')).toContainText('پروفایل شما ذخیره شد');
    await expect(page.locator('.dashboard-user')).toContainText(newName);
  });

  await test.step('contact form sends a Persian email through wp_mail', async () => {
    const mailStart = readMails().length;
    await page.goto(fixtures.urls.contact, { waitUntil: 'domcontentloaded' });
    await page.locator('#psy-contact-name').fill('مریم عضو');
    await page.locator('#psy-contact-email').fill(member.email);
    await page.locator('#psy-contact-subject').fill('پرسش آزمایشی');
    await page.locator('#psy-contact-message').fill('متن پیام آزمایشی برای بررسی فرم تماس.');
    await page.locator('input[name="privacy_consent"]').check();
    await submitAndWait(page, page.getByRole('button', { name: 'ارسال پیام' }));
    await expect(page.locator('.psy-notice--success')).toContainText('پیام شما ارسال شد');
    const mail = await waitForMail(
      (entry) => String(entry.subject).includes('پیام تازه از فرم تماس') && String(entry.message).includes('متن پیام آزمایشی'),
      { fromIndex: mailStart }
    );
    expect(String(mail.to).length).toBeGreaterThan(3);
  });

  let orderId = 0;
  let materialUrl = '';

  await test.step('buy a package through cart and COD checkout', async () => {
    await page.goto(fixtures.products.self_awareness.url, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('پکیج هفت‌روزه خودشناسی');
    const addButton = page.locator('button.single_add_to_cart_button');
    await expect(addButton).toBeVisible();
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      addButton.click(),
    ]);

    await page.goto(fixtures.urls.cart, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('پکیج هفت‌روزه خودشناسی');
    const checkoutButton = page.locator('a.checkout-button');
    await expect(checkoutButton).toBeVisible();
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      checkoutButton.click(),
    ]);
    await expect(page).toHaveURL(/\/checkout\//);
    await expect(page.locator('#place_order')).toBeVisible();

    // Country/state defaults come from the store base (IR:THR); enforce them when needed.
    const country = page.locator('#billing_country');
    if ((await country.count()) > 0 && (await country.evaluate((el) => el.tagName)) === 'SELECT') {
      await country.selectOption('IR').catch(() => {});
    }
    await page.waitForTimeout(1000);
    const state = page.locator('#billing_state');
    if ((await state.count()) > 0 && (await state.evaluate((el) => el.tagName)) === 'SELECT') {
      await page
        .waitForFunction(() => document.querySelector('#billing_state option[value="THR"]') !== null, null, { timeout: 5000 })
        .catch(() => {});
      const currentState = await state.inputValue().catch(() => '');
      if (!currentState) {
        await state.selectOption('THR').catch(() => {});
      }
    }

    await page.locator('#billing_first_name').fill('مریم');
    await page.locator('#billing_last_name').fill('عضو');
    await page.locator('#billing_city').fill('تهران');
    await page.locator('#billing_address_1').fill('خیابان آزمایشی، پلاک ۱۲');
    await page.locator('#billing_postcode').fill('1234567890');
    await page.locator('#billing_phone').fill('09120000000');
    await page.locator('#billing_email').fill(member.email);

    const cod = page.locator('#payment_method_cod');
    await expect(cod).toHaveCount(1);
    await cod.check({ force: true });
    await page.waitForTimeout(1500);

    const placeOrder = page.locator('#place_order');
    await expect(placeOrder).toBeEnabled();
    await placeOrder.click();
    try {
      await page.waitForURL(/order-received\/\d+/, { timeout: 30000 });
    } catch (error) {
      const errors = await page.locator('.woocommerce-error, .wc-block-components-notice-banner, .psy-notice--error').allInnerTexts().catch(() => []);
      throw new Error(`Checkout did not reach order-received. URL=${page.url()} Errors=${JSON.stringify(errors)}`);
    }
    const match = page.url().match(/order-received\/(\d+)/);
    expect(match).not.toBeNull();
    orderId = Number(match[1]);
    await expect(page.locator('.woocommerce-order, .woocommerce-thankyou-order-received').first()).toBeVisible();
    await assertNoPhpErrors(page, 'order received');
  });

  await test.step('purchased package appears in the dashboard and private PDF streams securely', async () => {
    await page.goto(`${fixtures.urls.dashboard}?psy_tab=packages`, { waitUntil: 'domcontentloaded' });
    const packageCard = page.locator('.dash-package-card').filter({ hasText: 'پکیج هفت‌روزه خودشناسی' }).first();
    await expect(packageCard).toBeVisible();
    await Promise.all([
      page.waitForURL(/psy_package=/),
      packageCard.locator('a', { hasText: 'ورود به پکیج' }).click(),
    ]);
    await expect(page.locator('.psy-package-viewer h1')).toContainText('پکیج هفت‌روزه خودشناسی');
    await expect(page.locator('.psy-material').first()).toBeVisible();
    const pdfLink = page.locator('.psy-material a', { hasText: 'مشاهده فایل PDF' }).first();
    await expect(pdfLink).toBeVisible();
    materialUrl = await pdfLink.getAttribute('href');
    expect(materialUrl).toContain('action=psy_material');

    const pdfResponse = await page.request.get(materialUrl);
    expect(pdfResponse.status()).toBe(200);
    expect(pdfResponse.headers()['content-type']).toContain('application/pdf');
    expect((await pdfResponse.body()).subarray(0, 5).toString()).toBe('%PDF-');

    const rangeResponse = await page.request.get(materialUrl, { headers: { Range: 'bytes=0-9' } });
    expect(rangeResponse.status()).toBe(206);
    expect((await rangeResponse.body()).length).toBe(10);

    const direct = await page.request.get(fixtures.private_file_url);
    expect(direct.status()).toBe(403);

    const anon = await playwrightRequest.newContext({ baseURL: fixtures.baseUrl });
    const anonResponse = await anon.get(materialUrl);
    expect(anonResponse.status()).toBe(401);
    await anon.dispose();
  });

  await test.step('a logged-in non-buyer is denied access to the package material', async () => {
    const otherContext = await browser.newContext({ baseURL: fixtures.baseUrl, locale: 'fa-IR' });
    const otherPage = await otherContext.newPage();
    await loginUser(otherPage, fixtures.urls.login, fixtures.users.clinician);
    const response = await otherPage.request.get(materialUrl);
    expect(response.status()).toBe(403);
    await otherContext.close();
  });

  await test.step('order history shows own order and hides other users orders', async () => {
    await page.goto(`${fixtures.urls.dashboard}?psy_tab=orders`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('.dash-order-card').first()).toBeVisible();
    await page.goto(`${fixtures.urls.dashboard}?psy_tab=orders&psy_order=${orderId}`, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('.dashboard-heading h1')).toContainText('سفارش شماره');
    await expect(page.locator('.order-items')).toContainText('پکیج هفت‌روزه خودشناسی');
    await expect(page.locator('.order-items')).not.toContainText('دسترسی');

    await page.goto(`${fixtures.urls.dashboard}?psy_tab=orders&psy_order=${fixtures.reset_order_id}`, { waitUntil: 'domcontentloaded' });
    await expect(page.getByText('این سفارش برای حساب شما در دسترس نیست').first()).toBeVisible();
  });

  await context.close();
});
