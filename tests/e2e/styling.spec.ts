import {expect, type Locator, type Page} from '@playwright/test';
import {findForm, giftAidGroup, paths, test} from './helpers';

const COLOR = 'rgb(0, 0, 128)';
// The selector that the README recommends.
const BOX_SELECTOR =
  '.gform_wrapper .gform_fields .gfield.gfield--type-gift_aid';

type Box = {x: number; y: number; width: number; height: number};

async function boxOf(element: Locator): Promise<Box> {
  const box = await element.boundingBox();
  if (!box) {
    throw new Error('The element is not on the page.');
  }

  return box;
}

/**
 * Adds CSS before the plugin's stylesheet, where the stylesheet of a WordPress theme usually is.
 */
async function addThemeCss(page: Page, css: string): Promise<void> {
  await page
    .locator('link[href*="/gf-giftaid-field.css"]')
    .evaluate((stylesheet, content) => {
      const style = document.createElement('style');
      style.textContent = content;
      stylesheet.before(style);
    }, css);
}

for (const [theme, description] of [
  ['orbital', 'Orbital'],
  ['gravity-theme', '2.5'],
]) {
  test(`the colour property applies to all of the text in the ${description} theme`, async ({
    page,
  }) => {
    await page.goto(paths[theme]);
    await addThemeCss(page, `.gform_wrapper { --gf-giftaid-color: ${COLOR}; }`);
    const field = giftAidGroup(findForm(page, 'styling'));

    for (const text of [
      'With Gift Aid, your donation',
      'Yes, please claim Gift Aid',
      'Gift Aid is reclaimed from your tax.',
    ]) {
      await expect.soft(field.getByText(text)).toHaveCSS('color', COLOR);
    }
  });

  test(`a site can restyle the box in the ${description} theme`, async ({
    page,
  }) => {
    await page.goto(paths[theme]);
    await addThemeCss(
      page,
      `${BOX_SELECTOR} { padding: 0; background: #fff; }`,
    );
    const field = giftAidGroup(findForm(page, 'styling'));

    await expect.soft(field).toHaveCSS('padding', '0px');
    await expect(field).toHaveCSS('background-color', 'rgb(255, 255, 255)');
  });

  test(`the box looks right without the Gravity Forms stylesheets in the ${description} theme`, async ({
    page,
  }) => {
    await page.goto(`${paths[theme]}?disable_css=1`);
    await expect(
      page.locator('link[href*="/plugins/gravityforms/"]'),
    ).toHaveCount(0);
    const field = giftAidGroup(findForm(page, 'longText'));
    const legend = await boxOf(field.locator('legend'));
    const checkbox = await boxOf(field.getByRole('checkbox'));
    const text = await boxOf(field.getByText('I am a UK taxpayer'));

    expect.soft(legend.width).toBeLessThanOrEqual(1);
    expect.soft(legend.height).toBeLessThanOrEqual(1);
    await expect.soft(field).toHaveCSS('border-width', '0px');
    await expect.soft(field).toHaveCSS('margin', '0px');
    expect.soft(text.height).toBeGreaterThan(checkbox.height * 2);
    expect(text.x).toBeGreaterThanOrEqual(checkbox.x + checkbox.width);
  });

  test(`the donation text is 20px in the ${description} theme, with and without the Gravity Forms stylesheets`, async ({
    page,
  }) => {
    for (const query of ['', '?disable_css=1']) {
      await page.goto(`${paths[theme]}${query}`);
      const field = giftAidGroup(findForm(page, 'styling'));
      await expect
        .soft(field.getByText('With Gift Aid, your donation'))
        .toHaveCSS('font-size', '20px');
    }
  });
}
