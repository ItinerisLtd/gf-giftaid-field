import {expect, type Locator} from '@playwright/test';
import {editGiftAidField, giftAidGroup, test} from './helpers';

const DESCRIPTION = 'Gift Aid is reclaimed from your tax.';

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
  await page.getByRole('button', {name: 'Save Form'}).click();
  await expect(page.getByText('Form Updated').first()).toBeVisible();

  await editGiftAidField(page, 'editorPriceField');
  await expect(selected).toHaveText('Total');
});

test('the description placement moves the description in the preview', async ({
  adminPage: page,
}) => {
  await editGiftAidField(page, 'editorDescription');
  await page.getByRole('tab', {name: 'Appearance'}).click();
  const placement = page.getByRole('combobox', {
    name: 'Description Placement',
  });
  const preview = giftAidGroup(page);

  await placement.selectOption('Above inputs');
  await expect.poll(() => descriptionPosition(preview)).toBe('above');

  await placement.selectOption('Below inputs');
  await expect.poll(() => descriptionPosition(preview)).toBe('below');
});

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
