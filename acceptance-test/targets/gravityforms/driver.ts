import { waitForResult, type Variant } from '../../lib/driver';

export const variants: Variant[] = ['single', 'multiple'].map((name) => ({
  name,
  async upload(page, file) {
    await page.goto(`/?pagename=${name}`);
    const form = page.locator('.gform_wrapper form');
    if (name === 'multiple') {
      await form.locator('.moxie-shim input[type=file]').setInputFiles(file);
      // The form can be submitted once the ajax upload has finished.
      await form.locator('.ginput_preview', { hasText: '100%' }).waitFor();
    } else {
      await form.locator('input[type=file]').setInputFiles(file);
    }
    await form.locator('.gform_button').click();
    return waitForResult(page.locator('.gform_confirmation_message'), page.locator('.gfield_validation_message'));
  },
}));
