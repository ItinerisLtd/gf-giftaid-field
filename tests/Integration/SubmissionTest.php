<?php

declare(strict_types=1);

use function Itineris\GfGiftaidField\Tests\createGiftAidForm;
use function Itineris\GfGiftaidField\Tests\submitDonation;

use const Itineris\GfGiftaidField\Tests\ACCEPTED_VALUE;
use const Itineris\GfGiftaidField\Tests\GIFT_AID_FIELD_ID;

it('saves the acceptance when the checkbox is ticked', function (bool $isRequired): void {
    $result = submitDonation(createGiftAidForm(['isRequired' => $isRequired]), isTicked: true);

    expect($result['is_valid'])->toBeTrue()
        ->and(GFAPI::get_entry($result['entry_id'])[GIFT_AID_FIELD_ID])->toBe(ACCEPTED_VALUE);
})->with(['optional' => false, 'required' => true]);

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
