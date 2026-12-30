<?php

declare(strict_types=1);

use function Itineris\GfGiftaidField\Tests\createDonationForm;
use function Itineris\GfGiftaidField\Tests\createGiftAidForm;

function assetPath(string $url): string
{
    return str_replace(plugins_url(), WP_PLUGIN_DIR, $url);
}

it('loads the stylesheet for a form with the field', function (): void {
    GFFormDisplay::enqueue_form_scripts(GFAPI::get_form(createGiftAidForm()));

    expect(wp_style_is('gf-giftaid-field'))->toBeTrue()
        ->and(assetPath(wp_styles()->registered['gf-giftaid-field']->src))->toBeFile();
});

it('does not load the stylesheet for a form without the field', function (): void {
    GFFormDisplay::enqueue_form_scripts(GFAPI::get_form(createDonationForm()));

    expect(wp_style_is('gf-giftaid-field', 'registered'))->toBeTrue()
        ->and(wp_style_is('gf-giftaid-field'))->toBeFalse();
});

it('loads the script for a form with the field', function (): void {
    GFFormDisplay::enqueue_form_scripts(GFAPI::get_form(createGiftAidForm()));

    expect(wp_script_is('gf-giftaid-field-frontend'))->toBeTrue()
        ->and(assetPath(wp_scripts()->registered['gf-giftaid-field-frontend']->src))->toBeFile();
});
