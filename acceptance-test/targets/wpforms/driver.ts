import { waitForResult, type Variant } from '../../lib/driver';

export const variants: Variant[] = ['classic', 'modern'].map((name) => ({
  name,
  async upload(page, file) {
    await page.goto(`/?pagename=${name}`);
    if (name === 'modern') {
      await page.locator('input[type=file].dz-hidden-input').setInputFiles(file);
      // The form can be submitted once the ajax upload has finished.
      await page.locator('.wpforms-uploader .dz-preview.dz-complete').waitFor();
    } else {
      await page.locator('.wpforms-form input[type=file]').setInputFiles(file);
    }
    await page.locator('.wpforms-submit').click();
    // attachmentAV scans the file when the form is submitted.
    return waitForResult(
      page.locator('.wpforms-confirmation-container-full'),
      // The input itself gets the class wpforms-error as well, but the message is in the <em>.
      page.locator('.wpforms-field em.wpforms-error, .wpforms-error-container'),
    );
  },
}));
