import type { Variant } from '../../lib/driver';

export const variants: Variant[] = [
  {
    name: 'shortcode',
    async upload(page, file) {
      await page.goto('/?pagename=shortcode');
      await page.locator('#upfile_1').setInputFiles(file);
      await page.locator('#upload_1').click();
      const result = page.locator('.file_messageblock_fileheader_label:visible');
      await result.waitFor({ timeout: 150_000 });
      const status = await result.innerText();
      // The reason for a rejection is in the collapsed details.
      const details = await page.locator('.file_messageblock_filesubheader_messagelabel').first().textContent();
      return { accepted: /uploaded successfully/.test(status), message: `${status}\n${details}` };
    },
  },
];
