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
 * Lists the price fields of the form in the editor in the Price Field setting, and ticks the saved ones.
 * A saved field that cannot be used is listed with the reason, so that the setting only changes when the user changes it.
 * @param {Array} settings The selected field, followed by the current form.
 * @returns {void}
 */
function fillPriceFieldSetting([field]) {
  const list = document.getElementById('selected_price_field_list');
  if ('gift_aid' !== field.type || !(list instanceof HTMLUListElement)) {
    return;
  }

  // A setting with a single field can be an ID, or 'field_<form_id>_<field_id>' if it was saved before 2.0.0.
  const savedIds = [field.selectedPriceField || []]
    .flat()
    .map((savedId) => String(savedId).split('_').pop());
  const priceFields = window.GetFieldsByType(PRICE_FIELD_TYPES);
  const unavailableIds = savedIds.filter(
    (savedId) => !priceFields.some(({id}) => String(id) === savedId),
  );

  list.replaceChildren(
    ...priceFields.map((priceField) =>
      createPriceFieldChoice(
        String(priceField.id),
        window.GetLabel(priceField) || `Field ${priceField.id}`,
        savedIds.includes(String(priceField.id)),
      ),
    ),
    ...unavailableIds.map((id) =>
      createPriceFieldChoice(id, getUnavailableReason(id), true),
    ),
  );
}

/**
 * Creates a checkbox for the Price Field setting, with the markup of the other checkbox lists in the form editor.
 * @param {string} fieldId The ID of the price field.
 * @param {string} text The text beside the checkbox.
 * @param {boolean} isTicked Whether the field is part of the donation.
 * @returns {HTMLLIElement} The list item.
 */
function createPriceFieldChoice(fieldId, text, isTicked) {
  const checkbox = document.createElement('input');
  checkbox.type = 'checkbox';
  checkbox.id = `selected_price_field_choice_${fieldId}`;
  checkbox.value = fieldId;
  checkbox.checked = isTicked;

  const label = document.createElement('label');
  label.htmlFor = checkbox.id;
  label.className = 'inline';
  label.textContent = text;

  const item = document.createElement('li');
  item.append(checkbox, label);

  return item;
}

/**
 * Explains why a saved price field cannot be used.
 * @param {string} fieldId The ID of the saved field.
 * @returns {string} The reason.
 */
function getUnavailableReason(fieldId) {
  const field = window.GetFieldById(fieldId);

  return field
    ? `Not a Product or Total field, untick to remove (${window.GetLabel(field) || `ID ${fieldId}`})`
    : `Field deleted, untick to remove (ID ${fieldId})`;
}

/**
 * Saves the ticked price fields.
 * A Total field already includes every product, so it cannot be combined with another field.
 * @param {HTMLInputElement} changedCheckbox The checkbox that was ticked or unticked.
 * @returns {void}
 */
function setPriceFields(changedCheckbox) {
  const isTotal = ({value}) => 'total' === window.GetFieldById(value)?.type;
  const checkboxes = Array.from(
    changedCheckbox.closest('ul').querySelectorAll('input'),
  );

  if (changedCheckbox.checked) {
    checkboxes
      .filter((checkbox) => checkbox !== changedCheckbox)
      .filter((checkbox) => isTotal(changedCheckbox) || isTotal(checkbox))
      .forEach((checkbox) => {
        checkbox.checked = false;
      });
  }

  window.SetFieldProperty(
    'selectedPriceField',
    checkboxes.filter(({checked}) => checked).map(({value}) => value),
  );
}

window.gform.addAction(
  'gform_post_load_field_settings',
  adaptLabelPlacementSetting,
);
window.gform.addAction('gform_post_load_field_settings', fillPriceFieldSetting);
window.gform.addAction('gform_post_set_field_property', refreshRequiredPreview);
