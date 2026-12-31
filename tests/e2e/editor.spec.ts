import {expect, type Locator, type Page} from '@playwright/test';
import {
  editGiftAidField,
  openFormEditor,
  selectGiftAidField,
  test,
} from './helpers';

const DESCRIPTION = 'Gift Aid is reclaimed from your tax.';
const GIFT_AID_FIELD_ID = 9;

test('the Price Field setting lists the Product and Total fields, and keeps the choice', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorPriceField');
  const priceField = page.getByLabel('Price Field');
  const selected = priceField.locator('option:checked');
  await expect(priceField).toBeVisible();
  await expect(priceField.locator('option:not([value=""])')).toHaveText([
    'Donation',
    'Total',
  ]);

  await priceField.selectOption('Total');
  await saveForm(page);

  await editGiftAidField(page, 'editorPriceField');
  await expect(selected).toHaveText('Total');
});

test('a product added in the editor can be the Price Field before the form is saved', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorAdded');
  await page.getByRole('tab', {name: 'Add Fields'}).click();
  await page.getByRole('button', {name: 'Product', exact: true}).click();
  await expect(
    page.locator('#gform_fields').getByText('Product Name'),
  ).toBeVisible();

  await selectGiftAidField(page);
  await expect(priceFieldChoices(page)).toHaveText([
    'Donation',
    'Product Name',
  ]);
  await expect(selectedPriceField(page)).toHaveText('Donation');

  await page.getByLabel('Price Field').selectOption('Product Name');
  await saveForm(page);
  await editGiftAidField(page, 'editorAdded');
  await expect(selectedPriceField(page)).toHaveText('Product Name');
});

test('the Price Field setting follows labels changed in the editor', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorLabels');
  await relabelField(page, 1, 'Regular gift');
  await selectGiftAidField(page);
  await expect(priceFieldChoices(page)).toHaveText(['Regular gift']);
  await expect(selectedPriceField(page)).toHaveText('Regular gift');

  await relabelField(page, 1, '');
  await selectGiftAidField(page);
  await expect(priceFieldChoices(page)).toHaveText(['Field 1']);
});

test('the Price Field setting shows HTML in a label as text', async ({
  adminPage: page,
}) => {
  const label = '<b>Gift</b> &amp; <img src="x">';
  await editGiftAidField(page, 'editorLabels');
  await relabelField(page, 1, label);
  await selectGiftAidField(page);
  await expect(priceFieldChoices(page)).toHaveText([label]);
});

test('the Price Field setting reports a deleted field, and keeps it until another is chosen', async ({
  adminPage: page,
}) => {
  const message = 'Field deleted, select another (ID 1)';
  await editGiftAidField(page, 'editorDeleted');
  await fieldPreview(page, 1).click();
  await page
    .getByRole('button', {name: 'Donation - Product, delete this field.'})
    .click();
  await page.getByRole('button', {name: 'OK', exact: true}).click();
  await expect(fieldPreview(page, 1)).toHaveCount(0);

  await selectGiftAidField(page);
  await expect(priceFieldChoices(page)).toHaveText(['Raffle', message]);
  await expect(selectedPriceField(page)).toHaveText(message);

  await saveForm(page);
  await editGiftAidField(page, 'editorDeleted');
  await expect(selectedPriceField(page)).toHaveText(message);

  await page.getByLabel('Price Field').selectOption('Raffle');
  await saveForm(page);
  await editGiftAidField(page, 'editorDeleted');
  await expect(priceFieldChoices(page)).toHaveText(['Raffle']);
  await expect(selectedPriceField(page)).toHaveText('Raffle');
});

test('the Price Field setting lists fields inside repeaters in form order', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorRepeater');
  await relabelField(page, 3, 'Dinner ticket');
  await relabelField(page, 6, 'Printed programme');
  await selectGiftAidField(page);
  await expect(priceFieldChoices(page)).toHaveText([
    'Donation',
    'Dinner ticket',
    'Printed programme',
    'Total',
  ]);
});

test('the Price Field setting finds the field in a setting saved before 2.0.0', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorOldSetting');
  await expect(priceFieldChoices(page)).toHaveText(['Donation']);
  await expect(selectedPriceField(page)).toHaveText('Donation');
});

test('the Price Field setting reports a field of another type', async ({
  adminPage: page,
}) => {
  const message = 'Not a Product or Total field, select another (Name)';
  await editGiftAidField(page, 'editorOtherType');
  await expect(priceFieldChoices(page)).toHaveText(['Donation', message]);
  await expect(selectedPriceField(page)).toHaveText(message);

  await saveForm(page);
  await editGiftAidField(page, 'editorOtherType');
  await expect(selectedPriceField(page)).toHaveText(message);
});

test('the description placement moves the description in the preview', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorDescription');
  await page.getByRole('tab', {name: 'Appearance'}).click();
  const placement = page.getByRole('combobox', {
    name: 'Description Placement',
  });
  const preview = fieldPreview(page, GIFT_AID_FIELD_ID);

  await placement.selectOption('Above inputs');
  await expect.poll(() => descriptionPosition(preview)).toBe('above');

  await placement.selectOption('Below inputs');
  await expect.poll(() => descriptionPosition(preview)).toBe('below');
});

test('the checkbox cannot be ticked in the preview', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorDescription');
  await expect(
    fieldPreview(page, GIFT_AID_FIELD_ID).getByRole('checkbox'),
  ).toBeDisabled();
});

test('the Required setting updates the text beside the checkbox once per change, and is saved', async ({
  adminPage: page,
}) => {
  let refreshCount = 0;
  page.on('request', (request) => {
    if (request.postData()?.includes('action=rg_refresh_field_preview')) {
      refreshCount++;
    }
  });
  const required = page.getByRole('checkbox', {name: /^Required/});
  // Gravity Forms hides the checkbox itself behind a styled label.
  const requiredSwitch = page.locator('label[for="field_required"]');
  const checkbox = fieldPreview(page, GIFT_AID_FIELD_ID).getByRole('checkbox');
  await editGiftAidField(page, 'editorRequired');
  await expect(checkbox).toHaveAccessibleName('Yes, please claim Gift Aid');

  await requiredSwitch.click();
  await expect(checkbox).toHaveAccessibleName(
    'Yes, please claim Gift Aid (Required)',
  );
  await requiredSwitch.click();
  await expect(checkbox).toHaveAccessibleName('Yes, please claim Gift Aid');
  await required.press('Space');
  await expect(checkbox).toHaveAccessibleName(
    'Yes, please claim Gift Aid (Required)',
  );

  await saveForm(page);
  expect(refreshCount).toBe(3);
  await editGiftAidField(page, 'editorRequired');
  await expect(required).toBeChecked();
});

test('a new field hides its label before the form is saved', async ({
  adminPage: page,
}) => {
  await openFormEditor(page, 'editorNewField');
  await page.getByRole('tab', {name: 'Add Fields'}).click();
  await page.getByRole('button', {name: 'Gift aid field', exact: true}).click();

  const label = fieldPreview(page, 2).locator('legend');
  await expect(label).toContainText('Gift Aid');
  await expect
    .poll(async () => (await label.boundingBox())?.width)
    .toBeLessThanOrEqual(1);
});

test('the hidden label warning is for other field types only', async ({
  adminPage: page,
}) => {
  const warning = page.getByText('Hiding the label can make it difficult');
  await openFormEditor(page, 'editorHiddenLabel');
  await fieldPreview(page, 2).click();
  await page.getByRole('tab', {name: 'Appearance'}).click();
  await expect(warning).toBeVisible();

  await selectGiftAidField(page);
  await expect(
    page.getByRole('combobox', {name: 'Description Placement'}),
  ).toBeVisible();
  await expect(warning).toHaveCount(0);

  await fieldPreview(page, 2).click();
  await expect(warning).toBeVisible();
});

function priceFieldChoices(page: Page): Locator {
  return page.getByLabel('Price Field').locator('option:not([value=""])');
}

function selectedPriceField(page: Page): Locator {
  return page.getByLabel('Price Field').locator('option:checked');
}

function fieldPreview(page: Page, fieldId: number): Locator {
  return page.locator(`#field_${fieldId}`);
}

async function relabelField(
  page: Page,
  fieldId: number,
  label: string,
): Promise<void> {
  await fieldPreview(page, fieldId).click();
  await page.getByRole('textbox', {name: /^Field Label/}).fill(label);
}

async function saveForm(page: Page): Promise<void> {
  await page.getByRole('button', {name: 'Save Form'}).click();
  await expect(page.getByText('Form Updated').first()).toBeVisible();
}

/**
 * Compares positions on screen, so that the test does not depend on the markup.
 */
async function descriptionPosition(
  preview: Locator,
): Promise<'above' | 'below' | 'hidden'> {
  const description = await preview.getByText(DESCRIPTION).boundingBox();
  const checkbox = await preview.getByRole('checkbox').boundingBox();
  if (!description || !checkbox) {
    return 'hidden';
  }

  return description.y < checkbox.y ? 'above' : 'below';
}
