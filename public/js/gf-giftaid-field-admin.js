const PRICE_FIELD_TYPES = ['product', 'total'];

function SetDefaultValues_gift_aid(field) {
  field.label = 'Gift Aid';
  field.checkboxLabel = 'Yes, please claim Gift Aid';
  field.descriptionPlaceholder = 'Enter additional description text here.';

  return field;
}

/**
 * Leaves only the description placement in the label placement setting of Gift Aid fields.
 * Their label is always hidden, so the visibility control and the warning about hidden labels do not apply.
 * Their description does not follow the form setting, so that option is hidden.
 * @param {Array} settings The selected field.
 * @returns {void}
 */
function adaptLabelPlacementSetting([field]) {
  const isGiftAid = 'gift_aid' === field.type;

  document
    .querySelectorAll(
      'label[for="field_label_placement"], #field_label_placement',
    )
    .forEach((element) => {
      element.style.display = isGiftAid ? 'none' : '';
    });
  document
    .querySelectorAll('#field_description_placement option[value=""]')
    .forEach((option) => {
      option.hidden = isGiftAid;
      option.disabled = isGiftAid;
    });

  if (isGiftAid) {
    window.ResetFieldAccessibilityWarning('label_placement_setting');
  }
}

/**
 * Refreshes the preview when the Required setting of a Gift Aid field changes.
 * Gravity Forms only updates the required text in the label, which is hidden here, and not beside the checkbox.
 * It also sets the property to its current value, such as before each change made with the keyboard, which is ignored.
 * @param {string} name The name of the property that was set.
 * @param {Object} field The field.
 * @param {boolean} value The new value.
 * @param {boolean|string|undefined} previousValue The value before it was set.
 * @returns {void}
 */
function refreshRequiredPreview(name, field, value, previousValue) {
  if ('isRequired' !== name || 'gift_aid' !== field.type) {
    return;
  }

  if (Boolean(value) !== Boolean(previousValue)) {
    window.RefreshSelectedFieldPreview();
  }
}

/**
 * Lists the price fields of the form in the editor in the Price Field setting, and selects the saved one.
 * A saved field that cannot be used is listed with the reason, so that the setting only changes when another is chosen.
 * @param {Array} settings The selected field, followed by the current form.
 * @returns {void}
 */
function fillPriceFieldSetting([field]) {
  const dropdown = document.getElementById('selected_price_field_dropdown');
  if ('gift_aid' !== field.type || !(dropdown instanceof HTMLSelectElement)) {
    return;
  }

  dropdown.replaceChildren(
    dropdown.options[0],
    ...window
      .GetFieldsByType(PRICE_FIELD_TYPES)
      .map(
        (priceField) =>
          new Option(
            window.GetLabel(priceField) || `Field ${priceField.id}`,
            priceField.id,
          ),
      ),
  );

  // Settings saved before 2.0.0 have the format 'field_<form_id>_<field_id>'.
  const savedValue = String(field.selectedPriceField || '');
  const priceFieldId = savedValue.split('_').pop();
  dropdown.value = priceFieldId;
  if (dropdown.selectedIndex >= 0) {
    return;
  }

  const savedField = window.GetFieldById(priceFieldId);
  const unavailableReason = savedField
    ? `Not a Product or Total field, select another (${window.GetLabel(savedField) || `ID ${priceFieldId}`})`
    : `Field deleted, select another (ID ${priceFieldId})`;
  dropdown.add(new Option(unavailableReason, savedValue, false, true));
}

window.gform.addAction(
  'gform_post_load_field_settings',
  adaptLabelPlacementSetting,
);
window.gform.addAction('gform_post_load_field_settings', fillPriceFieldSetting);
window.gform.addAction('gform_post_set_field_property', refreshRequiredPreview);
