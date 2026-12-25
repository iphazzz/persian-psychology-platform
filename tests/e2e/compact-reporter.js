'use strict';

const fs = require('fs');

/**
 * Minimal Playwright reporter for CI: prints one PASS/FAIL line per test and a
 * compact error block per failure so the Actions log stays readable. A short
 * failure summary is also written to /tmp/psy-e2e-failures.txt.
 */
class CompactReporter {
  onBegin(config, suite) {
    this.passed = 0;
    this.failed = 0;
    this.skipped = 0;
    this.failures = [];
    console.log(`Running ${suite.allTests().length} E2E tests`);
  }

  onTestEnd(test, result) {
    const title = test.titlePath().slice(1).join(' > ');
    if (result.status === 'passed') {
      this.passed += 1;
      console.log(`PASS ${title} (${(result.duration / 1000).toFixed(1)}s)`);
      return;
    }
    if (result.status === 'skipped') {
      this.skipped += 1;
      console.log(`SKIP ${title}`);
      return;
    }
    this.failed += 1;
    const message = result.error && result.error.message ? String(result.error.message) : 'Unknown error';
    const lines = message.split('\n').slice(0, 8);
    console.log(`FAIL ${title} [${result.status}] (${(result.duration / 1000).toFixed(1)}s)`);
    for (const line of lines) {
      console.log(`    ${line}`);
    }
    const stackLines = result.error && result.error.stack ? String(result.error.stack).split('\n') : [];
    const specLine = stackLines.find((line) => line.includes('.spec.js') || line.includes('helpers.js'));
    if (specLine) {
      console.log(`    at ${specLine.trim()}`);
    }
    this.failures.push({ title, status: result.status, message: lines.join('\n'), at: specLine ? specLine.trim() : '' });
  }

  onEnd(result) {
    console.log(`E2E SUMMARY: status=${result.status} passed=${this.passed} failed=${this.failed} skipped=${this.skipped}`);
    const out = [];
    out.push(`E2E SUMMARY: status=${result.status} passed=${this.passed} failed=${this.failed} skipped=${this.skipped}`);
    for (const failure of this.failures) {
      out.push(`FAIL ${failure.title}`);
      out.push(failure.message);
      out.push('');
    }
    if (this.failures.length) {
      console.log('E2E FAILURES RECAP:');
      for (const failure of this.failures) {
        const firstLines = failure.message.split('\n').slice(0, 4).join(' | ');
        console.log(`  - ${failure.title} :: ${firstLines}${failure.at ? ' @ ' + failure.at : ''}`);
      }
    }
    try {
      fs.writeFileSync(process.env.PSY_E2E_SUMMARY || '/tmp/psy-e2e-failures.txt', out.join('\n'));
    } catch (e) {
      console.log('Could not write E2E summary file: ' + e.message);
    }
  }
}

module.exports = CompactReporter;
