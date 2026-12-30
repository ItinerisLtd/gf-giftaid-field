<?php

declare(strict_types=1);

namespace Itineris\GfGiftaidField;

use GFAddOn;
use GFForms;

use function method_exists;

class GfGiftAidField
{
    public const VERSION = '1.0.5'; // x-release-please-version.

    public static function run(): void
    {
        if (!method_exists('GFForms', 'include_addon_framework')) {
            return;
        }

        GFForms::include_addon_framework();
        GFAddOn::register(AddOn::class);

        add_action('gform_field_standard_settings', [static::class, 'addSelectedPriceFieldSetting']);
        add_action('gform_editor_js', [static::class, 'addSelectedPriceFieldScript']);
    }

    /**
     * Custom field to enable the user to choose where they would like to pull the total value from.
     */
    public static function addSelectedPriceFieldSetting(int $position): void
    {
        if (25 !== $position) {
            return;
        }

        ?>
        <li class="selected_price_field_setting field_setting">
            <label for="selected_price_field_dropdown" class="section_label">
                <?php esc_html_e('Price Field', 'itineris-gf-giftaid-field'); ?>
            </label>

            <select
                id="selected_price_field_dropdown"
                onchange="SetFieldProperty('selectedPriceField', this.value);"
            >
                <option value=""><?php esc_html_e('Select a field', 'itineris-gf-giftaid-field'); ?></option>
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
        </script>
        <?php
    }
}
