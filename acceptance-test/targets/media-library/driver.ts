import type { Page } from '@playwright/test';
import { waitForResult, type Variant } from '../../lib/driver';
import { sitePath } from '../../lib/wp';

// Without filling the login form: its script moves the focus at the same time. The
// request is sent by the page because only the browser maps ports, see run.sh.
async function login(page: Page) {
  await page.goto(`${sitePath}/wp-login.php`); // sets the test cookie that WordPress requires
  await page.evaluate(async () => {
    await fetch(location.href, {
      method: 'POST',
      body: new URLSearchParams({ log: 'admin', pwd: 'admin', testcookie: '1' }),
    });
  });
}

export const variants: Variant[] = [
  {
    name: 'add media file',
    async upload(page, file) {
      await login(page);
      await page.goto(`${sitePath}/wp-admin/media-new.php`);
      await page.locator('.moxie-shim input[type=file]').setInputFiles(file);
      const item = page.locator('#media-items .media-item');
      return waitForResult(item.locator('.edit-attachment'), item.locator('.error-div, .media-upload-error'));
    },
  },
];
