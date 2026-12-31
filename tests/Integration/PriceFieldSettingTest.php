<?php

declare(strict_types=1);

use Dom\HTMLDocument;

use function Itineris\GfGiftaidField\Tests\createGiftAidForm;
use function Itineris\GfGiftaidField\Tests\giftAidCheckbox;
use function Itineris\GfGiftaidField\Tests\renderForm;

use const Itineris\GfGiftaidField\Tests\DONATION_FIELD_ID;
use const Itineris\GfGiftaidField\Tests\GIFT_AID_FIELD_ID;

function selectedPriceField(HTMLDocument $document): ?string
{
    return giftAidCheckbox($document)
        ->closest('[data-selected-price-field-id]')
        ?->getAttribute('data-selected-price-field-id');
}

it('saves the chosen price fields and outputs them on the front end', function (): void {
    $formId = createGiftAidForm();
    $choices = [(string) DONATION_FIELD_ID, '3'];

    $form = GFAPI::get_form($formId);
    GFAPI::get_field($form, GIFT_AID_FIELD_ID)->selectedPriceField = $choices;
    GFFormDetail::save_form_info($formId, addslashes((string) wp_json_encode($form)));

    expect(GFAPI::get_field($formId, GIFT_AID_FIELD_ID)->selectedPriceField)->toBe($choices)
        ->and(selectedPriceField(renderForm($formId)))->toBe('1,3');
});

it('outputs a saved setting', function (mixed $setting, ?string $expected): void {
    $formId = createGiftAidForm(['selectedPriceField' => $setting]);

    expect(selectedPriceField(renderForm($formId)))->toBe($expected);
})->with([
    'one ID in a list' => [['1'], '1'],
    'one ID as text' => ['1', '1'],
    'one ID as a number' => [1, '1'],
    'the format before 2.0.0' => ['field_999999_1', 'field_999999_1'],
    'an empty list' => [[], null],
    'empty text' => ['', null],
]);

it('outputs no price field when none is chosen', function (): void {
    expect(selectedPriceField(renderForm(createGiftAidForm())))->toBeNull();
});
