const PRICE_FIELD_TYPES = ['product', 'total'];

function SetDefaultValues_gift_aid(field) {
  field.label = 'Gift Aid';
  field.checkboxLabel = 'Yes, please claim Gift Aid';
  field.descriptionPlaceholder = 'Enter additional description text here.';

  return field;
}

/**
 * Adapts the label placement setting for Gift Aid fields.
 * The logo replaces the label, so the label visibility control is hidden.
 * The description is below the checkbox unless the field says otherwise, so the form setting option is hidden.
 * Gravity Forms only offers description placement when labels are top aligned, so otherwise the whole setting is hidden.
 * @param {Array} settings The selected field, followed by the current form.
 * @returns {void}
 */
function adaptLabelPlacementSetting([field, form]) {
  const setting = document.querySelector('.label_placement_setting');
  const descriptionPlacement = document.getElementById(
    'field_description_placement',
  );
  if (
    !(setting instanceof HTMLElement) ||
    !(descriptionPlacement instanceof HTMLSelectElement)
  ) {
    return;
  }

  const isGiftAid = 'gift_aid' === field.type;

  setting
    .querySelectorAll(
      'label[for="field_label_placement"], #field_label_placement',
    )
    .forEach((element) => {
      element.style.display = isGiftAid ? 'none' : '';
    });
  descriptionPlacement
    .querySelectorAll('option[value=""]')
    .forEach((option) => {
      option.hidden = isGiftAid;
      option.disabled = isGiftAid;
    });

  if (!isGiftAid) {
    return;
  }

  descriptionPlacement.value = field.descriptionPlacement || 'below';

  const labelPlacement = field.labelPlacement || form.labelPlacement;
  if (['left_label', 'right_label'].includes(labelPlacement)) {
    setting.style.display = 'none';
  }
}

/**
 * Collects the fields that can be the Price Field, including those inside repeaters at any depth, in form order.
 * Gravity Forms sets the nested fields of a field that is not a repeater to an empty string.
 * @param {Array} fields The fields of a form or repeater.
 * @returns {Array} The Product and Total fields.
 */
function getPriceFields(fields) {
  return fields.flatMap((field) => [
    ...(PRICE_FIELD_TYPES.includes(field.type) ? [field] : []),
    ...(Array.isArray(field.fields) ? getPriceFields(field.fields) : []),
  ]);
}

/**
 * Lists the price fields of the form in the editor in the Price Field setting, and selects the saved one.
 * A saved field that cannot be used is listed with the reason, so that the setting only changes when another is chosen.
 * @param {Array} settings The selected field, followed by the current form.
 * @returns {void}
 */
function fillPriceFieldSetting([field, form]) {
  const dropdown = document.getElementById('selected_price_field_dropdown');
  if ('gift_aid' !== field.type || !(dropdown instanceof HTMLSelectElement)) {
    return;
  }

  dropdown.replaceChildren(
    ...dropdown.querySelectorAll('option[value=""]'),
    ...getPriceFields(form.fields).map(
      ({id, label}) =>
        new Option(label || `Field ${id}`, `field_${form.id}_${id}`),
    ),
  );
  dropdown.value = '';

  const savedValue = field.selectedPriceField;
  if (!savedValue) {
    return;
  }

  // A duplicated form keeps the form ID of the original in the saved value, so only the field ID is used.
  const priceFieldId = savedValue.split('_').pop();
  dropdown.value = `field_${form.id}_${priceFieldId}`;
  if (dropdown.selectedIndex >= 0) {
    return;
  }

  const savedField = window.GetFieldById(priceFieldId);
  const unavailableReason = savedField
    ? `Not a Product or Total field, select another (${savedField.label || `ID ${priceFieldId}`})`
    : `Field deleted, select another (ID ${priceFieldId})`;
  dropdown.add(new Option(unavailableReason, savedValue, false, true));
}

window.gform.addAction(
  'gform_post_load_field_settings',
  adaptLabelPlacementSetting,
);
window.gform.addAction('gform_post_load_field_settings', fillPriceFieldSetting);
