const UPDATE_DELAY = 300;
const watchedForms = new Set();
const updateTimers = new Map();

if (window.jQuery) {
  window.jQuery(document).on('gform_post_render', initGiftAid);
  window
    .jQuery(document)
    .on('change', '.gfield--type-total input', handleTotalChange);
}

/**
 * Shows the total for the current donation, and keeps it updated when the products change.
 * Runs each time a form is rendered, including after a failed AJAX validation, but watches each form only once.
 * @param {Event} _ The render event.
 * @param {number|string} formId The form ID.
 * @returns {void}
 */
function initGiftAid(_, formId) {
  const id = String(formId);
  if (!watchedForms.has(id)) {
    watchedForms.add(id);
    window.gform.state.watch(id, ['products'], () => scheduleTotal(id));
  }
  showTotal(id);
}

/**
 * Updates the total when Gravity Forms writes a new amount to a Total field.
 * A filter, such as one that adds a fee, can change the total while the products stay the same.
 * @param {Event} event The change event.
 * @returns {void}
 */
function handleTotalChange({target}) {
  const form = target.closest('form');
  if (form instanceof HTMLFormElement) {
    scheduleTotal(form.dataset.formid);
  }
}

/**
 * Shows the total once the products stop changing.
 * The text is a live region, so updating it on each keystroke would make screen readers announce unfinished amounts.
 * @param {string} formId The form ID.
 * @returns {void}
 */
function scheduleTotal(formId) {
  clearTimeout(updateTimers.get(formId));
  updateTimers.set(
    formId,
    setTimeout(() => showTotal(formId), UPDATE_DELAY),
  );
}

/**
 * Shows the total for the donation currently in the form.
 * Gravity Forms loads its products script on demand, and updates the watched products once it is ready.
 * An invalid or negative total, such as from a non-numeric quantity or a filter, counts as no donation.
 * @param {string} formId The form ID.
 * @returns {void}
 */
function showTotal(formId) {
  const gravityForm = document.getElementById(`gform_wrapper_${formId}`);
  const giftAidComponent = gravityForm?.querySelector(
    '.ginput_container_gift_aid',
  );
  if (!(giftAidComponent instanceof HTMLElement) || !window.gform.products) {
    return;
  }
  const productsTotal = getDonation(
    gravityForm,
    formId,
    giftAidComponent.dataset.selectedPriceFieldId,
  );
  const donation = Math.max(0, Number(productsTotal) || 0);
  updateGiftAidDisplay(
    gravityForm,
    donation.toFixed(2),
    (donation * 1.25).toFixed(2),
  );
}

/**
 * Gets the donation from the price fields selected in the gift aid field settings.
 * A Total field gives the total of the whole form, which already includes any other selected field.
 * Settings saved before 2.0.0 have the format 'field_<form_id>_<field_id>', and only their field ID is used.
 * @param {HTMLElement} gravityForm The form element.
 * @param {string} formId The form ID.
 * @param {string|undefined} savedPriceFields The saved Price Field setting, separated by commas.
 * @returns {number} The donation, or 0 if there is none.
 */
function getDonation(gravityForm, formId, savedPriceFields) {
  if (!savedPriceFields) {
    return getFirstAmount(gravityForm, formId);
  }
  const fieldIds = savedPriceFields
    .split(',')
    .map((savedId) => savedId.split('_').pop());
  const hasTotal = fieldIds.some((fieldId) =>
    gravityForm.querySelector(`#field_${formId}_${fieldId} .ginput_total`),
  );
  return hasTotal
    ? window.gform.products.getTotal(formId)
    : getProductTotal(formId, fieldIds);
}

/**
 * Gets the total of the first amount field above zero.
 * Hidden products, and fields that are hidden or inside a hidden field, are skipped, as they are not the donation.
 * @param {HTMLElement} gravityForm The form element.
 * @param {string} formId The form ID.
 * @returns {number} The total, or 0 if there is none.
 */
function getFirstAmount(gravityForm, formId) {
  const amountFields = gravityForm.querySelectorAll(
    '.gfield:not(.gfield_visibility_hidden, .gfield_visibility_hidden *):has(.ginput_amount:not([type="hidden"]))',
  );
  const totals = Array.from(amountFields, (field) =>
    getProductTotal(formId, [field.id.split('_').pop()]),
  );
  return totals.find((total) => total > 0) ?? 0;
}

/**
 * Gets the total of one or more products, including their quantities and options.
 * A product inside a repeater field has one entry for each row, and the rows are added together.
 * @param {string} formId The form ID.
 * @param {string[]} fieldIds The field IDs of the products.
 * @returns {number} The total, in which a hidden product, or a field that is not a product, counts as 0.
 */
function getProductTotal(formId, fieldIds) {
  const productIds = fieldIds.map((fieldId) => parseInt(fieldId, 10));
  const products = window.gform.state.get(formId, 'products')?.products ?? [];
  return products
    .filter(({id}) => productIds.includes(parseInt(id, 10)))
    .reduce(
      (total, product) =>
        total +
        window.gform.products.getTotal(formId, product.id, '', {
          products: [product],
        }),
      0,
    );
}

/**
 * Updates the gift aid display.
 * The text is a live region, so it is left alone when the amounts are the same.
 * @param {HTMLElement} gravityForm The form element.
 * @param {string} donation The donation.
 * @param {string} giftAidAmount The donation including Gift Aid.
 * @returns {void}
 */
function updateGiftAidDisplay(gravityForm, donation, giftAidAmount) {
  const spanTotal = gravityForm.querySelector('.gform_donation_total');
  const spanTotalGift = gravityForm.querySelector('.gform_donation_gifttotal');
  if (
    !(spanTotal instanceof HTMLSpanElement) ||
    !(spanTotalGift instanceof HTMLSpanElement)
  ) {
    return;
  }
  const isUnchanged =
    spanTotal.textContent === donation &&
    spanTotalGift.textContent === giftAidAmount;
  if (isUnchanged) {
    return;
  }
  spanTotal.textContent = donation;
  spanTotalGift.textContent = giftAidAmount;
}
