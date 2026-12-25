'use strict';

const fs = require('fs');

const FIXTURES_FILE = process.env.PSY_FIXTURES_FILE || '/tmp/psy-fixtures.json';
const fixtures = JSON.parse(fs.readFileSync(FIXTURES_FILE, 'utf8'));

function uniqueSuffix() {
  return Date.now().toString(36) + Math.floor(Math.random() * 9000 + 1000).toString(36);
}

function mailLogPath() {
  return process.env.PSY_MAIL_LOG || fixtures.mail_log || '/tmp/psy-mails.log';
}

function readMails() {
  try {
    return fs
      .readFileSync(mailLogPath(), 'utf8')
      .split('\n')
      .filter(Boolean)
      .map((line) => {
        try {
          return JSON.parse(line);
        } catch (e) {
          return null;
        }
      })
      .filter(Boolean);
  } catch (e) {
    return [];
  }
}

async function waitForMail(predicate, { fromIndex = 0, timeout = 12000 } = {}) {
  const start = Date.now();
  for (;;) {
    const mails = readMails();
    for (let i = fromIndex; i < mails.length; i += 1) {
      if (predicate(mails[i])) {
        return mails[i];
      }
    }
    if (Date.now() - start > timeout) {
      throw new Error(`Timed out waiting for an email in ${mailLogPath()}`);
    }
    await new Promise((resolve) => setTimeout(resolve, 250));
  }
}

async function submitAndWait(page, locator) {
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
    locator.click(),
  ]);
}

async function registerUser(page, registerUrl, { login, email, pass, name }) {
  await page.goto(registerUrl, { waitUntil: 'domcontentloaded' });
  await page.locator('#psy-reg-name').fill(name);
  await page.locator('#psy-reg-user').fill(login);
  await page.locator('#psy-reg-email').fill(email);
  await page.locator('#psy-reg-pass1').fill(pass);
  await page.locator('#psy-reg-pass2').fill(pass);
  await page.locator('input[name="terms"]').check();
  await submitAndWait(page, page.getByRole('button', { name: 'ساخت حساب کاربری' }));
}

async function loginUser(page, loginUrl, user, redirectTo = '') {
  const url = new URL(loginUrl);
  if (redirectTo) {
    url.searchParams.set('redirect_to', redirectTo);
  }
  await page.goto(url.toString(), { waitUntil: 'domcontentloaded' });
  await page.locator('#psy-login-user').fill(user.login);
  await page.locator('#psy-login-pass').fill(user.pass);
  await submitAndWait(page, page.getByRole('button', { name: 'ورود به حساب' }));
  await page.waitForFunction(() => !document.querySelector('#psy-login-user'), null, { timeout: 15000 });
}

async function answerSessionStep(page) {
  const options = page.locator('.psy-option');
  const count = await options.count();
  if (count > 0) {
    await options.nth(Math.min(2, count - 1)).click();
  } else {
    await page.locator('#psy-answer-text').fill('پاسخ آزمایشی برای این پرسش');
  }
  const next = page.locator('button[name="direction"][value="next"]');
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
    next.click(),
  ]);
}

async function completeAssessment(page) {
  for (let i = 0; i < 20; i += 1) {
    if (/[?&]psy_result=\d+/.test(page.url())) {
      return;
    }
    await answerSessionStep(page);
  }
  if (!/[?&]psy_result=\d+/.test(page.url())) {
    throw new Error(`Assessment did not reach a result page (current URL: ${page.url()})`);
  }
}

async function assertNoPhpErrors(page, label) {
  const text = await page.locator('body').innerText();
  const bad = /Fatal error|Parse error|Uncaught|There has been a critical error|Warning: |Notice: |Deprecated: /i;
  if (bad.test(text)) {
    throw new Error(`PHP error text rendered on ${label}`);
  }
}

module.exports = {
  fixtures,
  uniqueSuffix,
  readMails,
  waitForMail,
  submitAndWait,
  registerUser,
  loginUser,
  answerSessionStep,
  completeAssessment,
  assertNoPhpErrors,
};
