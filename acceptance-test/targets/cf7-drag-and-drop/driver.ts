import { waitForResult, type Variant } from '../../lib/driver';

export const variants: Variant[] = [
  {
    name: 'mfile',
    async upload(page, file) {
      await page.goto('/?pagename=mfile');
      // The file is uploaded, and scanned, as soon as it is selected.
      await page.locator('input[type=file].wpcf7-drag-n-drop-file').setInputFiles(file);
      const uploaded = page.locator('.dnd-upload-status.complete');
      const upload = await waitForResult(uploaded, page.locator('.dnd-upload-status .has-error, .dnd-upload-status .has-error-msg'));
      if (!upload.accepted) {
        return upload;
      }
      await page.locator('.wpcf7-submit').click();
      return waitForResult(
        page.locator('form.sent .wpcf7-response-output'),
        page.locator('.wpcf7-not-valid-tip, form.failed .wpcf7-response-output, form.spam .wpcf7-response-output'),
      );
    },
  },
];
