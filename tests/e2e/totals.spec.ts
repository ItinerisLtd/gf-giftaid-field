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

test('several donation products are added together, without the ticket', async ({
  page,
}) => {
  const form = await openForm(page, 'severalProducts');
  await expectAmounts(form, '£0.00', '£0.00');

  await form.getByLabel('Regular donation').fill('10');
  await form.getByLabel('Extra donation').fill('20');
  await expectAmounts(form, '£30.00', '£37.50');
});

test('an amount link fills in several donation products', async ({page}) => {
  const form = await openForm(page, 'severalProducts', '?amount=50&extra=10');
  await expectAmounts(form, '£60.00', '£75.00');
});

test('quantities and options count for each donation product', async ({
  page,
}) => {
  const form = await openForm(page, 'severalOptions');
  await expectAmounts(form, '£20.00', '£25.00');

  await form.getByLabel('Quantity').fill('3');
  await form.getByRole('checkbox', {name: 'T-shirt'}).check();
  await expectAmounts(form, '£55.00', '£68.75');
});

test('a donation product hidden by conditional logic is left out', async ({
  page,
}) => {
  const form = await openForm(page, 'severalConditional');
  await form.getByLabel('Extra donation').fill('20');
  await expectAmounts(form, '£20.00', '£25.00');

  await form.getByRole('radio', {name: 'Today'}).check();
  await expectAmounts(form, '£60.00', '£75.00');

  await form.getByRole('radio', {name: 'Another day'}).check();
  await expectAmounts(form, '£20.00', '£25.00');
});

test('every row of a donation product in a repeater is counted', async ({
  page,
}) => {
  // Removing a row asks for confirmation.
  page.on('dialog', (dialog) => dialog.accept());
  const form = await openForm(page, 'severalRepeater');
  // The repeater also has a hidden row, which it copies to add a new one.
  const donations = form.getByLabel('Guest donation').filter({visible: true});
  const tickets = form.getByLabel('Guest ticket').filter({visible: true});
  await form.getByLabel('Donation', {exact: true}).fill('10');
  await donations.fill('20');
  await tickets.fill('5');
  await expectAmounts(form, '£30.00', '£37.50');

  await form.getByRole('button', {name: 'Add'}).click();
  await donations.nth(1).fill('40');
  await tickets.nth(1).fill('5');
  await expectAmounts(form, '£70.00', '£87.50');

  await form.getByRole('button', {name: 'Remove'}).last().click();
  await expectAmounts(form, '£30.00', '£37.50');
});

test('a deleted Price Field counts as zero', async ({page}) => {
  const form = await openForm(page, 'severalDeleted');
  await form.getByLabel('Raffle').fill('5');
  await form.getByLabel('Donation').fill('20');
  await expectAmounts(form, '£20.00', '£25.00');
});

test('a Total field saved with a product does not count the product twice', async ({
  page,
}) => {
  const form = await openForm(page, 'severalWithTotal');
  await form.getByLabel('Donation').fill('20');
  await expectAmounts(form, '£30.00', '£37.50');
});

test('no ticked Price Field uses the first typed amount', async ({page}) => {
  const form = await openForm(page, 'noneTicked');
  await form.getByLabel('Raffle').fill('5');
  await form.getByLabel('Donation').fill('20');
  await expectAmounts(form, '£5.00', '£6.25');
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
