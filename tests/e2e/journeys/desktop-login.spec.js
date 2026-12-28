// Sign-in of the desktop client from the browser: the page passes a one-time key in a cattr:// link.
import { test, expect } from '../support/test.js';

test('the desktop client is opened with the issued key', async ({ page, baseURL }) => {
  // The custom protocol has no handler here: record the link instead of opening it.
  await page.addInitScript(() => {
    window.open = url => {
      window.openedUrl = url;
      return {};
    };
  });
  const keyResponse = page.waitForResponse('**/api/auth/desktop-key');
  await page.goto('/desktop-login');
  const key = (await (await keyResponse).json()).data.access_token;
  expect(key).toBeTruthy();

  await page.locator('.desktop-key .at-btn--primary').click();

  const opened = new URL(await page.evaluate(() => window.openedUrl));
  expect(opened.protocol).toBe('cattr:');
  expect(opened.searchParams.get('token')).toBe(key);
  expect(opened.searchParams.get('url')).toBe(`${baseURL}/api`);
});
