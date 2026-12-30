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

window.gform.addAction(
  'gform_post_load_field_settings',
  adaptLabelPlacementSetting,
);
