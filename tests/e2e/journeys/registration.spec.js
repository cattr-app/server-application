// Registration by an invitation link, from the link to the first login of the new user.
import { test, expect } from '../support/test.js';
import { waitForAppIdle } from '../support/app.js';
import { apiClient, loginViaUi } from '../support/auth.js';
import { ADMIN } from '../support/constants.js';

const USER_ROLE = 2;
const PASSWORD = 'invited-password';
const INVALID_KEY_MESSAGE = 'The specified key has expired or does not exist';
const FALLBACK_MESSAGE = 'Looks like we have temporal problems';

// The invitee has no session; the admin API client logs in on its own.
test.use({ storageState: { cookies: [], origins: [] } });

let admin;
let email;

test.beforeEach(async ({ browser, baseURL }, testInfo) => {
  const context = await browser.newContext({ baseURL });
  const adminPage = await context.newPage();
  await loginViaUi(adminPage, ADMIN);
  admin = { api: await apiClient(adminPage), context };
  email = `invited-${testInfo.workerIndex}-${Date.now()}@example.com`;
});

test.afterEach(async () => {
  const [invitations, users] = await Promise.all([
    admin.api.post('invitations/list'),
    admin.api.post('users/list', { where: { email } }),
  ]);
  for (const { id } of invitations.data.filter(invitation => invitation.email === email)) {
    await admin.api.post('invitations/remove', { id });
  }
  for (const { id } of users.data.filter(user => user.email === email)) {
    await admin.api.post('users/remove', { id });
  }
  await admin.context.close();
});

async function invite() {
  const { data } = await admin.api.post('invitations/create', { users: [{ email, role_id: USER_ROLE }] });
  return data[0];
}

async function fillForm(page) {
  await page.locator('input[name="full_name"]').fill('Invited Person');
  await page.locator('input[name="password"]').fill(PASSWORD);
  await page.locator('input[name="passwordConfirmation"]').fill(PASSWORD);
}

test('an invitee registers by the link and logs in', async ({ page }) => {
  const { key } = await invite();
  await page.goto(`/auth/register?token=${key}`);

  const emailInput = page.locator('input[name="login"]');
  await expect(emailInput).toHaveValue(email);
  await expect(emailInput).toBeDisabled();

  await fillForm(page);
  await page.getByRole('button', { name: 'Create account' }).click();
  await expect(page.getByText('Account was created successfully')).toBeVisible();

  await loginViaUi(page, { email, password: PASSWORD });
  // The cleanup removes the user: requests still pending by then would fail with 401.
  await waitForAppIdle(page);
});

test('a link with an unknown key opens the "not found" page', async ({ page, consoleGuard }) => {
  consoleGuard.expect(/status of 404/);
  await page.goto('/auth/register?token=00000000-0000-4000-8000-000000000000');

  await expect(page.locator('.error-page-system')).toBeVisible();
  await expect(page.getByText(INVALID_KEY_MESSAGE)).toBeVisible();
});

test('the form explains that the invitation is gone by the time it is submitted', async ({ page, consoleGuard }) => {
  consoleGuard.expect(/status of 404/);
  const { id, key } = await invite();
  await page.goto(`/auth/register?token=${key}`);
  await expect(page.locator('input[name="login"]')).toHaveValue(email);
  await fillForm(page);

  await admin.api.post('invitations/remove', { id });
  await page.getByRole('button', { name: 'Create account' }).click();

  await expect(page.locator('.at-alert')).toContainText(INVALID_KEY_MESSAGE);
});

// The HTTP interceptor shows no notification for these failures, so the page itself has to.
for (const { name, respond } of [
  { name: 'no response', respond: route => route.abort('connectionfailed') },
  { name: '401', respond: route => route.fulfill({ status: 401, json: {} }) },
  { name: '503', respond: route => route.fulfill({ status: 503, json: {} }) },
]) {
  test(`a failed check of the key shows an error: ${name}`, async ({ page, consoleGuard }) => {
    consoleGuard.expect(/Failed to load resource/);
    await page.route('**/api/auth/register/*', respond);
    await page.goto('/auth/register?token=00000000-0000-4000-8000-000000000000');

    await expect(page.locator('.at-alert')).toContainText(FALLBACK_MESSAGE);
  });
}

test('a submit without a response shows an error', async ({ page, consoleGuard }) => {
  consoleGuard.expect(/Failed to load resource/);
  const { key } = await invite();
  await page.goto(`/auth/register?token=${key}`);
  await expect(page.locator('input[name="login"]')).toHaveValue(email);
  await fillForm(page);

  await page.route('**/api/auth/register/*', route => route.abort('connectionfailed'));
  await page.getByRole('button', { name: 'Create account' }).click();

  await expect(page.locator('.at-alert')).toContainText(FALLBACK_MESSAGE);
});
