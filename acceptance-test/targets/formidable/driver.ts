import { waitForResult, type Variant } from '../../lib/driver';

export const variants: Variant[] = [
  {
    name: 'file',
    async upload(page, file) {
      await page.goto('/?pagename=file');
      // The file is uploaded, and scanned, as soon as it is selected.
      await page.locator('input[type=file].dz-hidden-input').setInputFiles(file);
      const upload = await waitForResult(
        page.locator('.dz-preview.dz-success'),
        page.locator('.dz-preview.dz-error .dz-error-message, .frm_error'),
      );
      if (!upload.accepted) {
        return upload;
      }
      await page.locator('.frm_button_submit').click();
      return waitForResult(page.locator('.frm_message'), page.locator('.frm_error, .frm_error_style'));
    },
  },
];
