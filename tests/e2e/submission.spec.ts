import {expect} from '@playwright/test';
import {
  entryValue,
  expectAmounts,
  giftAidCheckbox,
  openForm,
  openLatestEntry,
  submit,
  test,
} from './helpers';

test('the amounts and the tick stay right after a failed AJAX validation', async ({
  page,
}) => {
  const form = await openForm(page, 'ajax');
  await form.getByLabel('Donation').fill('20');
  await expectAmounts(form, '£20.00', '£25.00');
  // A page cached before 2.0.0 sends this value.
  await giftAidCheckbox(form).evaluate((checkbox) =>
    checkbox.setAttribute('value', 'Yes'),
  );
  await giftAidCheckbox(form).check();

  await form.getByRole('button', {name: 'Submit'}).click();
  await expect(form.getByText('This field is required.')).toBeVisible();
  await expect(giftAidCheckbox(form)).toBeChecked();
  await expectAmounts(form, '£20.00', '£25.00');

  await form.getByLabel('Donation').fill('40');
  await expectAmounts(form, '£40.00', '£50.00');
});

test('the tick and the amounts survive moving between pages, and the tick is saved', async ({
  page,
  adminPage,
}) => {
  const form = await openForm(page, 'multiPage');
  await form.getByLabel('Donation').fill('20');
  await giftAidCheckbox(form).check();

  await form.getByRole('button', {name: 'Next'}).click();
  await expect(form.getByLabel('Name')).toBeVisible();
  await form.getByRole('button', {name: 'Previous'}).click();
  await expect(giftAidCheckbox(form)).toBeChecked();
  await expectAmounts(form, '£20.00', '£25.00');

  await form.getByRole('button', {name: 'Next'}).click();
  await expect(form.getByLabel('Name')).toBeVisible();
  await submit(page, form);

  await openLatestEntry(adminPage, 'multiPage');
  await expect(entryValue(adminPage, 'Gift Aid')).toHaveText('Yes');
});

test('the checkbox works with the keyboard and by clicking its label', async ({
  page,
}) => {
  const form = await openForm(page, 'amount');
  const checkbox = giftAidCheckbox(form);
  await expect(checkbox).not.toBeChecked();

  await form.getByLabel('Donation').focus();
  await page.keyboard.press('Tab');
  await expect(checkbox).toBeFocused();
  await page.keyboard.press('Space');
  await expect(checkbox).toBeChecked();
  await page.keyboard.press('Space');
  await expect(checkbox).not.toBeChecked();

  await form.getByText('Yes, please claim Gift Aid').click();
  await expect(checkbox).toBeChecked();
});

test('the entry screen shows whether the donor accepted', async ({
  page,
  adminPage,
}) => {
  const form = await openForm(page, 'entry');
  await form.getByLabel('Donation').fill('20');
  await giftAidCheckbox(form).check();
  await submit(page, form);
  await openLatestEntry(adminPage, 'entry');
  await expect(entryValue(adminPage, 'Gift Aid')).toHaveText('Yes');

  await openForm(page, 'entry');
  await form.getByLabel('Donation').fill('30');
  await submit(page, form);
  await openLatestEntry(adminPage, 'entry');
  await expect(
    adminPage.getByRole('cell', {name: /30\.00$/}).first(),
  ).toBeVisible();
  await expect(entryValue(adminPage, 'Gift Aid')).toHaveText('No');
});

test('an administrator can add and remove the acceptance when editing an entry', async ({
  page,
  adminPage,
}) => {
  const checkbox = adminPage.getByRole('checkbox', {
    name: 'Yes, please claim Gift Aid',
  });
  const form = await openForm(page, 'entryEdit');
  await form.getByLabel('Donation').fill('20');
  await submit(page, form);
  await openLatestEntry(adminPage, 'entryEdit');
  await expect(entryValue(adminPage, 'Gift Aid')).toHaveText('No');

  await adminPage.getByRole('button', {name: 'Edit', exact: true}).click();
  await checkbox.check();
  await adminPage.getByRole('button', {name: 'Update', exact: true}).click();
  await expect(entryValue(adminPage, 'Gift Aid')).toHaveText('Yes');

  await adminPage.getByRole('button', {name: 'Edit', exact: true}).click();
  await expect(checkbox).toBeChecked();
  await checkbox.uncheck();
  await adminPage.getByRole('button', {name: 'Update', exact: true}).click();
  await expect(
    adminPage.getByRole('button', {name: 'Edit', exact: true}),
  ).toBeVisible();
  await expect(entryValue(adminPage, 'Gift Aid')).toHaveText('No');
});
