import { waitForResult, type Variant } from '../../lib/driver';

export const variants: Variant[] = [
  {
    name: 'file',
    async upload(page, file) {
      await page.goto('/?pagename=file');
      await page.locator('input[type=file]').setInputFiles(file);
      await page.locator('.wpcf7-submit').click();
      return waitForResult(
        page.locator('form.sent .wpcf7-response-output'),
        page.locator('.wpcf7-not-valid-tip, form.failed .wpcf7-response-output, form.spam .wpcf7-response-output'),
      );
    },
  },
];
