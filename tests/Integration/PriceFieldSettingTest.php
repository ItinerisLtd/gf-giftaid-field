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

it('saves the chosen price field and outputs it on the front end', function (): void {
    $formId = createGiftAidForm();
    $donationFieldId = DONATION_FIELD_ID;
    $choice = "field_{$formId}_{$donationFieldId}";

    $form = GFAPI::get_form($formId);
    GFAPI::get_field($form, GIFT_AID_FIELD_ID)->selectedPriceField = $choice;
    GFFormDetail::save_form_info($formId, addslashes((string) wp_json_encode($form)));

    expect(GFAPI::get_field($formId, GIFT_AID_FIELD_ID)->selectedPriceField)->toBe($choice)
        ->and(selectedPriceField(renderForm($formId)))->toBe($choice);
});

it('outputs no price field when none is chosen', function (): void {
    expect(selectedPriceField(renderForm(createGiftAidForm())))->toBeNull();
});
