<?php

declare(strict_types=1);

use function Itineris\GfGiftaidField\Tests\createGiftAidForm;
use function Itineris\GfGiftaidField\Tests\giftAidCheckbox;
use function Itineris\GfGiftaidField\Tests\renderForm;
use function Itineris\GfGiftaidField\Tests\submitDonation;

use const Itineris\GfGiftaidField\Tests\ACCEPTED_VALUE;
use const Itineris\GfGiftaidField\Tests\EXISTING_ACCEPTED_VALUE;
use const Itineris\GfGiftaidField\Tests\GIFT_AID_FIELD_ID;

it('saves the acceptance when the checkbox is ticked', function (bool $isRequired): void {
    $result = submitDonation(createGiftAidForm(['isRequired' => $isRequired]), isTicked: true);

    expect($result['is_valid'])->toBeTrue()
        ->and(GFAPI::get_entry($result['entry_id'])[GIFT_AID_FIELD_ID])->toBe(ACCEPTED_VALUE);
})->with(['optional' => false, 'required' => true]);

dataset('submitted values', [
    'current value' => [ACCEPTED_VALUE, ACCEPTED_VALUE],
    'page cached before 2.0.0' => [EXISTING_ACCEPTED_VALUE, ACCEPTED_VALUE],
    'No' => ['No', ''],
    'true' => ['true', ''],
]);

it('saves only an acceptance from cached pages and integrations', function (string $value, string $saved): void {
    $result = submitDonation(createGiftAidForm(), isTicked: true, tickedValue: $value);

    expect(GFAPI::get_entry($result['entry_id'])[GIFT_AID_FIELD_ID])->toBe($saved);
})->with('submitted values');

it('accepts only an acceptance for a required field', function (string $value, string $saved): void {
    $result = submitDonation(createGiftAidForm(['isRequired' => true]), isTicked: true, tickedValue: $value);

    expect($result['is_valid'])->toBe(ACCEPTED_VALUE === $saved);
})->with('submitted values');

it('ticks the checkbox from a link only for an acceptance', function (string $value, bool $isTicked): void {
    $formId = createGiftAidForm(['allowsPrepopulate' => true, 'inputName' => 'gift_aid']);
    $_GET = ['gift_aid' => $value];

    expect(giftAidCheckbox(renderForm($formId))->hasAttribute('checked'))->toBe($isTicked);
})->with([[ACCEPTED_VALUE, true], [EXISTING_ACCEPTED_VALUE, true], ['No', false], ['0', false]]);

it('saves an empty value when the checkbox is not ticked', function (): void {
    $result = submitDonation(createGiftAidForm(), isTicked: false);

    expect($result['is_valid'])->toBeTrue()
        ->and(GFAPI::get_entry($result['entry_id'])[GIFT_AID_FIELD_ID])->toBe('');
});

it('rejects a required checkbox that is not ticked', function (): void {
    $formId = createGiftAidForm(['isRequired' => true, 'errorMessage' => 'Please confirm Gift Aid.']);
    $result = submitDonation($formId, isTicked: false);

    expect($result['is_valid'])->toBeFalse()
        ->and($result['validation_messages'])->toBe([GIFT_AID_FIELD_ID => 'Please confirm Gift Aid.'])
        ->and(GFAPI::count_entries($formId))->toBe(0);
});
