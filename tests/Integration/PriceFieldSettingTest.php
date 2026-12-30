<?php

declare(strict_types=1);

use Dom\HTMLDocument;

use function Itineris\GfGiftaidField\Tests\captureHtml;
use function Itineris\GfGiftaidField\Tests\createGiftAidForm;
use function Itineris\GfGiftaidField\Tests\findElement;
use function Itineris\GfGiftaidField\Tests\giftAidCheckbox;
use function Itineris\GfGiftaidField\Tests\renderForm;
use function Itineris\GfGiftaidField\Tests\textOf;

use const Itineris\GfGiftaidField\Tests\DONATION_FIELD_ID;
use const Itineris\GfGiftaidField\Tests\GIFT_AID_FIELD_ID;

/**
 * Reads the choices of the Price Field setting, in the format [label => value].
 *
 * @return array<string, string>
 */
function priceFieldChoices(int $formId): array
{
    $document = captureHtml(static fn () => do_action('gform_field_standard_settings', 25, $formId));
    $labels = array_filter(
        [...$document->querySelectorAll('label')],
        static fn ($label): bool => 'Price Field' === textOf($label),
    );
    $selectId = array_first($labels)?->getAttribute('for');
    $options = [...findElement($document, "select[id='{$selectId}']")->querySelectorAll('option')];

    return array_combine(
        array_map(textOf(...), $options),
        array_map(static fn ($option): string => (string) $option->getAttribute('value'), $options),
    );
}

function selectedPriceField(HTMLDocument $document): ?string
{
    return giftAidCheckbox($document)
        ->closest('[data-selected-price-field-id]')
        ?->getAttribute('data-selected-price-field-id');
}

it('saves the chosen price field and outputs it on the front end', function (): void {
    $formId = createGiftAidForm();
    $donationFieldId = DONATION_FIELD_ID;
    $choice = priceFieldChoices($formId)['Donation'];
    expect($choice)->toBe("field_{$formId}_{$donationFieldId}");

    $form = GFAPI::get_form($formId);
    GFAPI::get_field($form, GIFT_AID_FIELD_ID)->selectedPriceField = $choice;
    GFFormDetail::save_form_info($formId, addslashes((string) wp_json_encode($form)));

    expect(GFAPI::get_field($formId, GIFT_AID_FIELD_ID)->selectedPriceField)->toBe($choice)
        ->and(selectedPriceField(renderForm($formId)))->toBe($choice);
});

it('outputs no price field when none is chosen', function (): void {
    expect(selectedPriceField(renderForm(createGiftAidForm())))->toBeNull();
});
