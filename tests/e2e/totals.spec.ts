import {expectAmounts, findForm, openForm, paths, test} from './helpers';

test('a typed amount updates the text, and clearing it returns to zero', async ({
  page,
}) => {
  const form = await openForm(page, 'amount');
  await expectAmounts(form, '£0.00', '£0.00');

  await form.getByLabel('Donation').fill('20');
  await expectAmounts(form, '£20.00', '£25.00');

  await form.getByLabel('Donation').fill('');
  await expectAmounts(form, '£0.00', '£0.00');
});

test('a radio button product updates the text', async ({page}) => {
  const form = await openForm(page, 'radio');

  await form.getByRole('radio', {name: 'Ten pounds'}).check();
  await expectAmounts(form, '£10.00', '£12.50');

  await form.getByRole('radio', {name: 'Fifty pounds'}).check();
  await expectAmounts(form, '£50.00', '£62.50');
});

test('a drop-down product updates the text', async ({page}) => {
  const form = await openForm(page, 'dropDown');
  await expectAmounts(form, '£10.00', '£12.50');

  await form.getByLabel('Donation').selectOption('Fifty pounds');
  await expectAmounts(form, '£50.00', '£62.50');
});

test('a quantity multiplies the price', async ({page}) => {
  const form = await openForm(page, 'quantity');

  await form.getByLabel('Quantity').fill('3');
  await expectAmounts(form, '£30.00', '£37.50');
});

test('a paid option is added to its product', async ({page}) => {
  const form = await openForm(page, 'option');
  await expectAmounts(form, '£20.00', '£25.00');

  await form.getByRole('checkbox', {name: 'T-shirt'}).check();
  await expectAmounts(form, '£25.00', '£31.25');
});

test('a Total field gives the total of the whole form', async ({page}) => {
  const form = await openForm(page, 'total');
  await expectAmounts(form, '£10.00', '£12.50');

  await form.getByLabel('Donation').fill('20');
  await expectAmounts(form, '£30.00', '£37.50');
});

for (const [name, description] of [
  ['amount', 'typed amount'],
  ['radio', 'radio button'],
  ['dropDown', 'drop-down'],
]) {
  test(`an amount link fills in a ${description} product`, async ({page}) => {
    const form = await openForm(page, name, '?amount=50');

    await expectAmounts(form, '£50.00', '£62.50');
  });
}

test('a product hidden by conditional logic counts as zero', async ({page}) => {
  const form = await openForm(page, 'conditional');
  await expectAmounts(form, '£0.00', '£0.00');

  await form.getByRole('radio', {name: 'Today'}).check();
  await expectAmounts(form, '£40.00', '£50.00');

  await form.getByRole('radio', {name: 'Another day'}).check();
  await expectAmounts(form, '£0.00', '£0.00');
});

test('two forms on one page keep their own amounts', async ({page}) => {
  await page.goto(paths.twoForms);
  const first = findForm(page, 'first');
  const second = findForm(page, 'second');

  await first.getByLabel('Donation').fill('20');
  await expectAmounts(first, '£20.00', '£25.00');
  await expectAmounts(second, '£0.00', '£0.00');

  await second.getByLabel('Donation').fill('40');
  await expectAmounts(second, '£40.00', '£50.00');
  await expectAmounts(first, '£20.00', '£25.00');
});

test('a Price Field setting saved before 2.0.0 still works', async ({page}) => {
  const form = await openForm(page, 'oldSetting');
  await form.getByLabel('Raffle').fill('5');
  await form.getByLabel('Donation').fill('20');
  await expectAmounts(form, '£20.00', '£25.00');
});
