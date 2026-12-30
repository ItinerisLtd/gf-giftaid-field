if (window.jQuery) {
  window.jQuery(document).on('gform_post_render', initGiftAid);
}

let hasChangeCallback = false;

/**
 * Shows the total for the current amount, and keeps it updated when the amount changes.
 * Runs each time a form is rendered, including after a failed AJAX validation.
 * Gravity Forms applies conditional logic in a jQuery ready callback after the render event.
 * The timeout inside a ready callback makes the first calculation run after that.
 * @param {Event} _ The render event.
 * @param {number|string} formId The form ID.
 * @returns {void}
 */
function initGiftAid(_, formId) {
  const gravityForm = document.getElementById(`gform_wrapper_${formId}`);
  if (!(gravityForm instanceof HTMLElement)) {
    return;
  }
  addChangeCallback();
  window.jQuery(() => setTimeout(() => showCurrentTotal(gravityForm)));
}

/**
 * Shows the total for the amount already in the form.
 * @param {HTMLElement} gravityForm The form element.
 * @returns {void}
 */
function showCurrentTotal(gravityForm) {
  const amountInput = findAmountInput(
    gravityForm,
    totalFieldSelector(gravityForm, '.ginput_amount'),
  );
  if (!(amountInput instanceof HTMLInputElement)) {
    return;
  }
  updateTotalFromInput(gravityForm, amountInput);
}

/**
 * Registers one change callback, shared by every form on the page.
 * @returns {void}
 */
function addChangeCallback() {
  if (hasChangeCallback) {
    return;
  }
  hasChangeCallback = true;
  window.gform.addAction('gform_input_change', handleInputChange, 10);
}

/**
 * Updates the total when the changed input belongs to the total field of its form.
 * @param {Element} elem The changed element.
 * @param {number|string} formId The form ID.
 * @returns {void}
 */
function handleInputChange(elem, formId) {
  const gravityForm = document.getElementById(`gform_wrapper_${formId}`);
  if (
    !(elem instanceof HTMLInputElement) ||
    !(gravityForm instanceof HTMLElement) ||
    !gravityForm.contains(elem) ||
    !elem.closest(totalFieldSelector(gravityForm, '.ginput_amount'))
  ) {
    return;
  }
  updateTotalFromInput(gravityForm, elem);
}

/**
 * Finds the first input in the total field with an amount above zero.
 * Hidden products and hidden fields are skipped, as they are not the donation.
 * @param {HTMLElement} gravityForm The form element.
 * @param {string} totalSelector The selector of the total field.
 * @returns {HTMLInputElement|undefined} The amount input, if there is one.
 */
function findAmountInput(gravityForm, totalSelector) {
  const amountInputs = gravityForm.querySelectorAll(
    'input.ginput_amount:not([type="hidden"])',
  );
  return Array.from(amountInputs).find(
    (input) =>
      input.closest(totalSelector) &&
      !input.closest(
        '.gfield_visibility_hidden, [data-conditional-logic="hidden"]',
      ) &&
      parseAmount(input) > 0,
  );
}

/**
 * Reads the amount from an input, ignoring currency symbols and separators.
 * @param {HTMLInputElement} input The amount input.
 * @returns {number} The amount, or NaN if there is none.
 */
function parseAmount(input) {
  return parseFloat(input.value.replace(/[^0-9.]/g, ''));
}

/**
 * Calculates the total from an amount input and displays it.
 * @param {HTMLElement} gravityForm The form element.
 * @param {HTMLInputElement} input The amount input.
 * @returns {void}
 */
function updateTotalFromInput(gravityForm, input) {
  const parsedValue = parseAmount(input);
  const donationValue =
    Number.isFinite(parsedValue) && parsedValue > 0 ? parsedValue : 0;
  const giftAidValue = donationValue * 1.25;
  updateGiftAidDisplay(
    gravityForm,
    donationValue.toFixed(2),
    giftAidValue.toFixed(2),
  );
}

/**
 * Gets the selector of the total field, selected in the gift aid field settings.
 * Will be in the format 'field_<form_id>_<field_id>' and will be an id so the selector will be prefixed by #.
 * @param {HTMLElement} gravityForm The form element.
 * @param {string} fallback fallback selector if the field is not found.
 * @returns {string} The class of the total field.
 */
function totalFieldSelector(gravityForm, fallback) {
  const giftAidComponent = gravityForm.querySelector('.gift-box-wrapper');
  if (!(giftAidComponent instanceof HTMLElement)) {
    return fallback;
  }
  const selectedPriceFieldId = giftAidComponent.dataset.selectedPriceFieldId;
  if (!selectedPriceFieldId) {
    return fallback;
  }
  return `#${selectedPriceFieldId}`;
}

/**
 * Updates the gift aid display.
 * @param {HTMLElement} gravityForm The form element.
 * @param {object} The donation and gift aid total.
 * @returns {void}
 */
function updateGiftAidDisplay(gravityform, donation, giftAidAmount) {
  if (!donation || !giftAidAmount || !(gravityform instanceof HTMLElement)) {
    return;
  }
  const spanTotal = gravityform.querySelector('.gform_donation_total');
  if (!(spanTotal instanceof HTMLSpanElement)) {
    return;
  }
  const spanTotalGift = gravityform.querySelector('.gform_donation_gifttotal');
  if (!(spanTotalGift instanceof HTMLSpanElement)) {
    return;
  }
  const isUnchanged =
    Number(spanTotal.textContent) === Number(donation) &&
    Number(spanTotalGift.textContent) === Number(giftAidAmount);
  if (isUnchanged) {
    return;
  }
  spanTotal.innerHTML = donation;
  spanTotalGift.innerHTML = giftAidAmount;
}
