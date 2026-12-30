import { test, expect, type Page } from '@playwright/test';
import { MAX_SCAN_SIZE, cleanText, cleanZip, infectedText, infectedZip, type Fixture } from '../lib/fixtures';
import type { Variant } from '../lib/driver';
import { countReceived, installAttachmentAV, removeAttachmentAV } from '../lib/wp';

const target = process.env.ACCEPTANCE_TEST_TARGET;
if (!target) {
  throw new Error('Run the tests with run.sh');
}
const { variants } = (await import(`../targets/${target}/driver.ts`)) as { variants: Variant[] };

async function expectAccepted(page: Page, variant: Variant, file: Fixture) {
  const before = countReceived(file);
  const result = await variant.upload(page, file);
  expect(result, result.message).toMatchObject({ accepted: true });
  expect(countReceived(file), 'the file must be stored on the server').toBeGreaterThan(before);
}

// The message is checked because other problems block uploads too, for example an
// invalid API key or a size limit of the form plugin.
async function expectBlocked(page: Page, variant: Variant, file: Fixture, message: RegExp) {
  const before = countReceived(file);
  const result = await variant.upload(page, file);
  expect(result, result.message).toMatchObject({ accepted: false });
  expect(result.message).toMatch(message);
  expect(countReceived(file), 'the file must not be stored on the server').toBe(before);
}

const INFECTED = /infected/i;
const TOO_BIG = /exceeds the maximum of 25 MB|error:too_big/;

for (const variant of variants) {
  test.describe(`${target}: ${variant.name}`, () => {
    test.describe('without attachmentAV', () => {
      test.beforeAll(() => removeAttachmentAV());

      test('accepts malware', ({ page }) => expectAccepted(page, variant, infectedText()));
      test('accepts malware of exactly 25 MB', ({ page }) =>
        expectAccepted(page, variant, infectedZip(MAX_SCAN_SIZE)));
      test('accepts malware of 25 MB + 1 byte', ({ page }) =>
        expectAccepted(page, variant, infectedZip(MAX_SCAN_SIZE + 1)));
    });

    test.describe('with attachmentAV', () => {
      test.beforeAll(() => installAttachmentAV({ blockUnscannable: false }));

      test('accepts a clean file', ({ page }) => expectAccepted(page, variant, cleanText()));
      test('blocks malware', ({ page }) => expectBlocked(page, variant, infectedText(), INFECTED));
      test('accepts a clean file of exactly 25 MB', ({ page }) =>
        expectAccepted(page, variant, cleanZip(MAX_SCAN_SIZE)));
      test('blocks malware of exactly 25 MB', ({ page }) =>
        expectBlocked(page, variant, infectedZip(MAX_SCAN_SIZE), INFECTED));
      // Too big to be scanned, and unscannable files are allowed by default.
      test('accepts malware of 25 MB + 1 byte', ({ page }) =>
        expectAccepted(page, variant, infectedZip(MAX_SCAN_SIZE + 1)));
    });

    test.describe('with attachmentAV blocking unscannable files', () => {
      test.beforeAll(() => installAttachmentAV({ blockUnscannable: true }));

      test('blocks a clean file of 25 MB + 1 byte', ({ page }) =>
        expectBlocked(page, variant, cleanZip(MAX_SCAN_SIZE + 1), TOO_BIG));
    });
  });
}
