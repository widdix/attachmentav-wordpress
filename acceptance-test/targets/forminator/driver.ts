import { waitForResult, type Variant } from '../../lib/driver';

export const variants: Variant[] = ['single', 'multiple'].map((name) => ({
  name,
  async upload(page, file) {
    await page.goto(`/?pagename=${name}`);
    const form = page.locator('form.forminator-custom-form');
    await form.locator('input[type=file]').setInputFiles(file);
    if (name === 'multiple') {
      // The form can be submitted once the ajax upload has finished.
      await form.locator('.forminator-uploaded-file:not(.forminator-is_loading)').waitFor();
    }
    await form.locator('.forminator-button-submit').click();
    return waitForResult(
      form.locator('.forminator-response-message.forminator-success'),
      form.locator('.forminator-error-message, .forminator-response-message.forminator-error'),
    );
  },
}));
