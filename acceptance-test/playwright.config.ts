import { defineConfig, devices } from '@playwright/test';

// Traces contain the plugin files served to the browser. In CI, they end up in an
// artifact that everyone can download, so do not record them for paid plugins.
const paidPlugins = ['wpforms', 'gravityforms', 'formidable'];
const recordTrace = !process.env.CI || !paidPlugins.includes(process.env.ACCEPTANCE_TEST_TARGET ?? '');

export default defineConfig({
  testDir: './tests',
  outputDir: `./test-results/${process.env.ACCEPTANCE_TEST_TARGET}/playwright`,
  timeout: 3 * 60 * 1000, // a scan can take up to 60 seconds
  workers: 1, // the tests share one WordPress and switch attachmentAV on and off
  retries: process.env.CI ? 1 : 0,
  forbidOnly: !!process.env.CI,
  reporter: 'list',
  use: {
    ...devices['Desktop Chrome'],
    baseURL: process.env.ACCEPTANCE_TEST_URL,
    // The site URL of a WordPress network has no port, see run.sh.
    launchOptions: { args: [`--host-resolver-rules=MAP localhost:80 127.0.0.1:${process.env.ACCEPTANCE_TEST_PORT}`] },
    trace: recordTrace ? 'retain-on-failure' : 'off',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure', // shows only what is on the screen, so it is fine for paid plugins
  },
});
