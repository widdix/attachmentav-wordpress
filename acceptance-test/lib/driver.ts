import type { Locator, Page } from '@playwright/test';
import type { Fixture } from './fixtures';

export interface Result {
  accepted: boolean;
  /** What the user sees. */
  message: string;
}

/** One way to upload a file. Each target exports its variants from driver.ts. */
export interface Variant {
  name: string;
  upload(page: Page, file: Fixture): Promise<Result>;
}

/** Waits until either the success or the error message shows up. */
export async function waitForResult(success: Locator, error: Locator): Promise<Result> {
  await success.or(error).first().waitFor({ timeout: 150_000 });
  const accepted = !(await error.first().isVisible());
  return { accepted, message: (await (accepted ? success : error).first().innerText()).trim() };
}
