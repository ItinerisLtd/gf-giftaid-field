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
