function SetDefaultValues_gift_aid(field) {
  field.label = 'Gift Aid';
  field.checkboxLabel = 'Yes, please claim Gift Aid';
  field.descriptionPlaceholder = 'Enter additional description text here.';

  return field;
}

/**
 * Hides the label visibility control for Gift Aid fields, as the logo replaces the label.
 * The description placement control in the same setting stays available.
 * Gravity Forms only offers it when labels are top aligned, so otherwise the whole setting is hidden.
 * @param {Event} _ The jQuery event.
 * @param {{type: string, labelPlacement: string}} field The selected field.
 * @param {{labelPlacement: string}} form The current form.
 * @returns {void}
 */
function toggleLabelVisibilityControl(_, field, form) {
  const isGiftAid = 'gift_aid' === field.type;
  const labelPlacement = field.labelPlacement || form.labelPlacement;

  window
    .jQuery('label[for="field_label_placement"], #field_label_placement')
    .toggle(!isGiftAid);

  if (isGiftAid && ['left_label', 'right_label'].includes(labelPlacement)) {
    window.jQuery('.label_placement_setting').hide();
  }
}

if (window.jQuery) {
  window
    .jQuery(document)
    .on('gform_load_field_settings', toggleLabelVisibilityControl);
}
