<?php

declare(strict_types=1);

namespace Itineris\GfGiftaidField;

use GF_Field;
use GFAddOn;
use GFAPI;
use GFForms;

use function array_reduce;
use function method_exists;

class GfGiftAidField
{
    public const VERSION = '1.0.5'; // x-release-please-version.

    private const array PRICE_FIELD_TYPES = ['product', 'total'];

    public static function run(): void
    {
        if (!method_exists('GFForms', 'include_addon_framework')) {
            return;
        }

        GFForms::include_addon_framework();
        GFAddOn::register(AddOn::class);

        add_action('gform_field_standard_settings', [static::class, 'addSelectedPriceFieldSetting'], 10, 2);
        add_action('gform_editor_js', [static::class, 'addSelectedPriceFieldScript']);
    }

    /**
     * Custom field to enable the user to choose where they would like to pull the total value from.
     */
    public static function addSelectedPriceFieldSetting(int $position, int $form_id): void
    {
        if (25 !== $position || empty($form_id)) {
            return;
        }
        $exists = GFAPI::form_id_exists($form_id);
        if (empty($exists)) {
            return;
        }
        $field_options = static::getFormFields($form_id);

        ?>
        <li class="selected_price_field_setting field_setting">
            <label for="selected_price_field_dropdown" class="section_label">
                <?php esc_html_e('Price Field', 'itineris-gf-giftaid-field'); ?>
            </label>

            <select
                name="donation_total"
                id="selected_price_field_dropdown"
                onchange="SetFieldProperty('selectedPriceField', this.value);"
            >
                <option value="">--Please select a field--</option>

                <?php foreach ($field_options as $field_id => $field_label) : ?>
                    <?php
                    if (empty($field_id) || empty($field_label)) {
                        continue;
                    }
                    ?>

                    <option value="<?php echo esc_attr($field_id); ?>"><?php echo esc_html($field_label); ?></option>
                <?php endforeach; ?>
            </select>
        </li>
        <?php
    }

    public static function addSelectedPriceFieldScript(): void
    {
        ?>
        <script type='text/javascript'>
            //adding setting to fields of type "text"
            fieldSettings.text += ', .selected_price_field_setting';
            // Update the field settings when the field is loaded in the form editor
            jQuery(document).on('gform_load_field_settings', function(event, field, form) {
                if (!field || !field.type || 'gift_aid' !== field.type) {
                    return;
                }
                var selectedPriceDropdown = document.querySelector('#selected_price_field_dropdown');
                if (!(selectedPriceDropdown instanceof HTMLSelectElement)) {
                    return;
                }
                selectedPriceDropdown.querySelector('[data-unavailable]')?.remove();
                selectedPriceDropdown.value = '';
                var savedValue = rgar(field, 'selectedPriceField');
                if (!savedValue) {
                    return;
                }
                // A duplicated form keeps the form ID of the original in the saved value, so only the field ID is used.
                var priceFieldId = savedValue.split('_').pop();
                selectedPriceDropdown.value = `field_${form.id}_${priceFieldId}`;
                if (selectedPriceDropdown.selectedIndex >= 0) {
                    return;
                }
                var savedField = GetFieldById(priceFieldId);
                var unavailableReason = savedField
                    ? `Not a Product or Total field, select another (${savedField.label || `ID ${priceFieldId}`})`
                    : `Field deleted, select another (ID ${priceFieldId})`;
                var unavailableOption = new Option(unavailableReason, savedValue, false, true);
                unavailableOption.dataset.unavailable = '';
                selectedPriceDropdown.add(unavailableOption);
            });
        </script>
        <?php
    }

    /**
     * Get the fields in a gravity form that can be the Price Field, including those inside repeaters, in the format:
     * ['field class' => 'field_label', ...]
     */
    public static function getFormFields(int $form_id): array
    {
        $fields = GFAPI::get_fields_by_type(GFAPI::get_form($form_id), self::PRICE_FIELD_TYPES);

        return array_reduce($fields, function (array $carry, GF_Field $field) use ($form_id): array {
            $class = "field_{$form_id}_{$field->id}";
            $carry[$class] = $field->label ?: "Field {$field->id}";
            return $carry;
        }, []);
    }
}
