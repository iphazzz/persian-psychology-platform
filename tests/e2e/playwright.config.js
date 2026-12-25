'use strict';

const path = require('path');
const { defineConfig, devices } = require('@playwright/test');

const baseURL = process.env.WP_BASE_URL || 'http://127.0.0.1:8080';
const htmlReporter = ['html', { outputFolder: path.join(__dirname, 'playwright-report'), open: 'never' }];
const reporters = process.env.CI
  ? [['./compact-reporter.js'], htmlReporter]
  : [['list'], htmlReporter];

module.exports = defineConfig({
  testDir: __dirname,
  testMatch: /.*\.spec\.js/,
  outputDir: path.join(__dirname, 'test-results'),
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 120000,
  expect: {
    timeout: 12000,
  },
  reporter: reporters,
  use: {
    baseURL,
    locale: 'fa-IR',
    viewport: { width: 1366, height: 900 },
    actionTimeout: 20000,
    navigationTimeout: 30000,
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
    video: 'off',
  },
  projects: [
    {
      name: 'chromium',
      use: {
        ...devices['Desktop Chrome'],
        viewport: { width: 1366, height: 900 },
      },
    },
  ],
});
