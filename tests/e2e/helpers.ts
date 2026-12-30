import {
  test as base,
  expect,
  type Locator,
  type Page,
  type TestInfo,
} from '@playwright/test';

type Fixture = {
  formIds: Record<string, number>;
  paths: Record<string, string>;
};

export const {formIds, paths}: Fixture = JSON.parse(
  process.env.E2E_FIXTURE ?? '{"formIds": {}, "paths": {}}',
);

export const ADMIN_STATE = `${__dirname}/build/admin.json`;

const MAX_SNAPSHOT_LINES = 150;

/**
 * Runs a test with a page, and prints the content of the page and its browser errors if the test fails.
 * CI keeps no other record of a failure.
 */
async function useWithFailureLog(
  page: Page,
  use: (page: Page) => Promise<void>,
  testInfo: TestInfo,
): Promise<void> {
  const browserErrors: string[] = [];
  page.on('pageerror', ({message}) => browserErrors.push(message));
  page.on('console', (message) => {
    if (message.type() === 'error') {
      browserErrors.push(message.text());
    }
  });

  await use(page);

  if (testInfo.status === testInfo.expectedStatus) {
    return;
  }
  const snapshot = await page
    .getByRole('main')
    .ariaSnapshot({timeout: 5_000})
    .catch(() => 'The page has no main content.');
  console.log(
    [
      `Failed: ${testInfo.title}`,
      `URL: ${page.url()}`,
      `Browser errors: ${browserErrors.join('\n') || 'none'}`,
      ...snapshot.split('\n').slice(0, MAX_SNAPSHOT_LINES),
    ].join('\n'),
  );
}

/**
 * "page" is a visitor who is not logged in, and "adminPage" is an administrator.
 */
export const test = base.extend<{adminPage: Page}>({
  page: ({page}, use, testInfo) => useWithFailureLog(page, use, testInfo),
  adminPage: async ({browser}, use, testInfo) => {
    const context = await browser.newContext({storageState: ADMIN_STATE});
    await useWithFailureLog(await context.newPage(), use, testInfo);
    await context.close();
  },
});

/**
 * Finds a form on the page by its name in the fixture.
 */
export function findForm(page: Page, name: string): Locator {
  return page.locator(`form[data-formid="${formIds[name]}"]`);
}

/**
 * Opens a page of the fixture, and returns the form with the same name.
 */
export async function openForm(
  page: Page,
  name: string,
  query = '',
): Promise<Locator> {
  await page.goto(`${paths[name]}${query}`);

  return findForm(page, name);
}

export function giftAidGroup(container: Locator | Page): Locator {
  return container.getByRole('group', {name: 'Gift Aid'});
}

export function giftAidCheckbox(container: Locator | Page): Locator {
  return giftAidGroup(container).getByRole('checkbox');
}

/**
 * Checks the donation and the amount with Gift Aid that the donor sees.
 */
export async function expectAmounts(
  form: Locator,
  donation: string,
  withGiftAid: string,
): Promise<void> {
  const [first, second] = [donation, withGiftAid].map((amount) =>
    amount.replace('.', '\\.'),
  );
  await expect(giftAidGroup(form)).toHaveText(
    new RegExp(`${first}\\D.*${second}\\D`, 's'),
  );
}

export async function submit(page: Page, form: Locator): Promise<void> {
  await form.getByRole('button', {name: 'Submit'}).click();
  await expect(page.getByText('Thank you for your donation.')).toBeVisible();
}

/**
 * Opens the newest entry of a form in the admin.
 */
export async function openLatestEntry(page: Page, name: string): Promise<void> {
  await page.goto(`/wp-admin/admin.php?page=gf_entries&id=${formIds[name]}`);
  await page
    .getByRole('link', {name: /^View entry number/})
    .first()
    .click();
}

/**
 * Finds the value of a field on the entry screen, which is in the table row after the field label.
 */
export function entryValue(page: Page, label: string): Locator {
  return page
    .getByRole('row')
    .filter({has: page.getByRole('cell', {name: label, exact: true})})
    .locator('xpath=following-sibling::tr[1]');
}

/**
 * Opens a form in the form editor, and selects its Gift Aid field.
 */
export async function editGiftAidField(
  page: Page,
  name: string,
): Promise<void> {
  await openFormEditor(page, name);
  await selectGiftAidField(page);
}

/**
 * Opens a form in the form editor.
 */
export async function openFormEditor(page: Page, name: string): Promise<void> {
  await page.goto(`/wp-admin/admin.php?page=gf_edit_forms&id=${formIds[name]}`);
}

/**
 * Selects the Gift Aid field of the form that is open in the form editor.
 */
export async function selectGiftAidField(page: Page): Promise<void> {
  await page.getByText('With Gift Aid, your donation').click();
}
