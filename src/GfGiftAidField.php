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
     * Custom field to enable the user to choose which fields make up the donation.
     */
    public static function addSelectedPriceFieldSetting(int $position): void
    {
        if (25 !== $position) {
            return;
        }

        ?>
        <li class="selected_price_field_setting field_setting">
            <fieldset aria-describedby="selected_price_field_description">
                <legend class="section_label">
                    <?php esc_html_e('Price Field', 'itineris-gf-giftaid-field'); ?>
                </legend>
                <ul id="selected_price_field_list" onchange="setPriceFields(event.target);"></ul>
                <div id="selected_price_field_description">
                    <small>
                        <?php
                        esc_html_e(
                            // phpcs:ignore Generic.Files.LineLength.TooLong
                            'Tick every Product field that is part of the donation, or the Total field for the whole form. If nothing is ticked, the first Product field where the donor types an amount is used.',
                            'itineris-gf-giftaid-field',
                        );
                        ?>
                    </small>
                </div>
            </fieldset>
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
