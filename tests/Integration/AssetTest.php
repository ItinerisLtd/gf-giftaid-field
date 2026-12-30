<?php

declare(strict_types=1);

use Itineris\GfGiftaidField\AddOn;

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

it('does not load the script for a form without the field', function (): void {
    GFFormDisplay::enqueue_form_scripts(GFAPI::get_form(createDonationForm()));

    expect(wp_script_is('gf-giftaid-field-frontend', 'registered'))->toBeTrue()
        ->and(wp_script_is('gf-giftaid-field-frontend'))->toBeFalse();
});

it('does not load the front-end script in the form editor', function (): void {
    $formId = createGiftAidForm();
    set_current_screen('toplevel_page_gf_edit_forms');
    $_GET = ['page' => 'gf_edit_forms', 'id' => (string) $formId];

    AddOn::get_instance()->enqueue_scripts();

    expect(wp_script_is('gf-giftaid-field-admin'))->toBeTrue()
        ->and(wp_script_is('gf-giftaid-field-frontend'))->toBeFalse();
});
