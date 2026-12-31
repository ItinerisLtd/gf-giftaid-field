import {expect, type Locator, type Page} from '@playwright/test';
import {
  editGiftAidField,
  formIds,
  openFormEditor,
  selectGiftAidField,
  test,
} from './helpers';

const DESCRIPTION = 'Gift Aid is reclaimed from your tax.';
const GIFT_AID_FIELD_ID = 9;

test('the Price Field setting saves several products', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorPriceField');
  await expect(priceFieldSetting(page)).toHaveAccessibleDescription(
    /If nothing is ticked, the first Product field/,
  );
  await expect(priceFieldChoices(page)).toHaveText([
    'Donation',
    'Raffle',
    'Total',
  ]);
  await expect(tickedPriceFields(page)).toHaveCount(0);

  await clickPriceField(page, 'Donation');
  await clickPriceField(page, 'Raffle');
  await saveForm(page);

  await editGiftAidField(page, 'editorPriceField');
  await expect(tickedPriceFields(page)).toHaveText(['Donation', 'Raffle']);

  await clickPriceField(page, 'Donation');
  await clickPriceField(page, 'Raffle');
  await saveForm(page);

  await editGiftAidField(page, 'editorPriceField');
  await expect(tickedPriceFields(page)).toHaveCount(0);
  expect(await savedPriceField(page)).toEqual([]);
});

test('a Total field cannot be combined with another Price Field', async ({
  adminPage: page,
}) => {
  const message = 'Field deleted, untick to remove (ID 99)';
  await editGiftAidField(page, 'editorTotals');
  await expect(tickedPriceFields(page)).toHaveText(['Donation', message]);

  await clickPriceField(page, 'Raffle');
  await expect(tickedPriceFields(page)).toHaveText([
    'Donation',
    'Raffle',
    message,
  ]);

  await clickPriceField(page, 'Total');
  await expect(tickedPriceFields(page)).toHaveText(['Total']);

  await clickPriceField(page, 'Second total');
  await expect(tickedPriceFields(page)).toHaveText(['Second total']);

  await clickPriceField(page, 'Donation');
  await expect(tickedPriceFields(page)).toHaveText(['Donation']);
  expect(await savedPriceField(page)).toEqual(['1']);
});

test('the Price Field setting works with the keyboard', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorKeyboard');
  const donation = priceFieldCheckbox(page, 'Donation');
  const raffle = priceFieldCheckbox(page, 'Raffle');
  const total = priceFieldCheckbox(page, 'Total');

  await donation.focus();
  await page.keyboard.press('Tab');
  await expect(raffle).toBeFocused();
  await page.keyboard.press('Space');
  await expect(raffle).toBeFocused();
  await expect(tickedPriceFields(page)).toHaveText(['Donation', 'Raffle']);

  await page.keyboard.press('Tab');
  await page.keyboard.press('Space');
  await expect(total).toBeFocused();
  await expect(tickedPriceFields(page)).toHaveText(['Total']);
});

test('a product added in the editor can be a Price Field before the form is saved', async ({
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
  await expect(tickedPriceFields(page)).toHaveText(['Donation']);

  await clickPriceField(page, 'Product Name');
  await saveForm(page);
  await editGiftAidField(page, 'editorAdded');
  await expect(tickedPriceFields(page)).toHaveText([
    'Donation',
    'Product Name',
  ]);
});

test('a duplicated Gift Aid field has its own Price Field setting', async ({
  adminPage: page,
}) => {
  const copyId = GIFT_AID_FIELD_ID + 1;
  await editGiftAidField(page, 'editorDuplicate');
  await page.locator(`#gfield_duplicate_${GIFT_AID_FIELD_ID}`).click();
  await fieldPreview(page, copyId).click();
  await expect(tickedPriceFields(page)).toHaveText(['Donation', 'Raffle']);

  await clickPriceField(page, 'Donation');
  await saveForm(page);
  await openFormEditor(page, 'editorDuplicate');
  await fieldPreview(page, GIFT_AID_FIELD_ID).click();
  await expect(tickedPriceFields(page)).toHaveText(['Donation', 'Raffle']);
  await fieldPreview(page, copyId).click();
  await expect(tickedPriceFields(page)).toHaveText(['Raffle']);
});

test('the Price Field setting follows labels changed in the editor', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorLabels');
  await relabelField(page, 1, 'Regular gift');
  await selectGiftAidField(page);
  await expect(tickedPriceFields(page)).toHaveText(['Regular gift']);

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

test('the Price Field setting tells products with the same label apart', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorSameLabel');
  await expect(priceFieldChoices(page)).toHaveText(['Donation', 'Donation']);

  await priceFieldChoices(page).nth(1).getByText('Donation').click();
  expect(await savedPriceField(page)).toEqual(['2']);
});

test('the Price Field setting reports a deleted field, and keeps it until it is unticked', async ({
  adminPage: page,
}) => {
  const message = 'Field deleted, untick to remove (ID 1)';
  await editGiftAidField(page, 'editorDeleted');
  await fieldPreview(page, 1).click();
  await page
    .getByRole('button', {name: 'Donation - Product, delete this field.'})
    .click();
  await page.getByRole('button', {name: 'OK', exact: true}).click();
  await expect(fieldPreview(page, 1)).toHaveCount(0);

  await selectGiftAidField(page);
  await expect(priceFieldChoices(page)).toHaveText(['Raffle', message]);
  await clickPriceField(page, 'Raffle');
  await saveForm(page);
  await editGiftAidField(page, 'editorDeleted');
  await expect(tickedPriceFields(page)).toHaveText(['Raffle', message]);

  await clickPriceField(page, message);
  await saveForm(page);
  await editGiftAidField(page, 'editorDeleted');
  await expect(priceFieldChoices(page)).toHaveText(['Raffle']);
  await expect(tickedPriceFields(page)).toHaveText(['Raffle']);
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

for (const {name, description, saved, ticked} of [
  {
    name: 'editorSingleId',
    description: 'a single ID',
    saved: '1',
    ticked: 'Donation',
  },
  {
    name: 'editorOldSetting',
    description: 'a setting saved before 2.0.0',
    saved: 'field_999999_1',
    ticked: 'Donation',
  },
  {
    name: 'editorOtherType',
    description: 'a field of another type',
    saved: 2,
    ticked: 'Not a Product or Total field, untick to remove (Name)',
  },
]) {
  test(`the Price Field setting shows ${description}, and does not change it`, async ({
    adminPage: page,
  }) => {
    await editGiftAidField(page, name);
    await expect(tickedPriceFields(page)).toHaveText([ticked]);

    await saveForm(page);
    await editGiftAidField(page, name);
    await expect(tickedPriceFields(page)).toHaveText([ticked]);
    expect(await savedPriceField(page)).toBe(saved);
  });
}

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

test('existing, duplicated and new fields survive saving, and can filter entries', async ({
  adminPage: page,
}) => {
  const fields = page.locator('#gform_fields .gfield--type-gift_aid');
  await editGiftAidField(page, 'editorSave');
  await expect(page.locator('.choices_setting')).toBeHidden();
  await page
    .getByRole('button', {name: /^Gift Aid - .*duplicate this field/})
    .click();
  await expect(fields).toHaveCount(2);
  await page.getByRole('tab', {name: 'Add Fields'}).click();
  await page.getByRole('button', {name: 'Gift aid field', exact: true}).click();
  await expect(fields).toHaveCount(3);
  await saveForm(page);

  await openFormEditor(page, 'editorSave');
  await expect(fields).toHaveCount(3);
  await fields.last().click();
  await expect(priceFieldSetting(page)).toBeVisible();
  await expect(page.locator('.choices_setting')).toBeHidden();

  await page.goto(
    `/wp-admin/admin.php?page=gf_entries&id=${formIds.editorSave}`,
  );
  const field = page.locator('#entry_filters .gform-filter-field');
  const options = field.getByRole('option', {name: 'Gift Aid'});
  await expect(options).toHaveCount(3);
  for (const fieldId of await options.evaluateAll((elements) =>
    elements.map((element) => (element as HTMLOptionElement).value),
  )) {
    await field.selectOption(fieldId);
    await expect(
      page.locator('#entry_filters .gform-filter-value option'),
    ).toHaveText(['Yes']);
  }
});

function priceFieldSetting(page: Page): Locator {
  return page.getByRole('group', {name: 'Price Field'});
}

function priceFieldChoices(page: Page): Locator {
  return priceFieldSetting(page).getByRole('listitem');
}

function priceFieldCheckbox(page: Page, label: string): Locator {
  return priceFieldSetting(page).getByRole('checkbox', {
    name: label,
    exact: true,
  });
}

function tickedPriceFields(page: Page): Locator {
  return priceFieldChoices(page).filter({
    has: page.getByRole('checkbox', {checked: true}),
  });
}

/**
 * Ticks or unticks a price field by its label, as Gravity Forms hides the checkbox itself behind a styled label.
 */
async function clickPriceField(page: Page, label: string): Promise<void> {
  await priceFieldSetting(page).getByText(label, {exact: true}).click();
}

/**
 * Reads the setting as the form editor holds it, which is what is saved with the form.
 */
function savedPriceField(page: Page): Promise<unknown> {
  return page.evaluate(
    (fieldId) =>
      (
        window as unknown as {
          GetFieldById: (id: number) => {selectedPriceField: unknown};
        }
      ).GetFieldById(fieldId).selectedPriceField,
    GIFT_AID_FIELD_ID,
  );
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
