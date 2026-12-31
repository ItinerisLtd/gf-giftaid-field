<?php

declare(strict_types=1);

use function Itineris\GfGiftaidField\Tests\createEntry;
use function Itineris\GfGiftaidField\Tests\createGiftAidForm;

use const Itineris\GfGiftaidField\Tests\ACCEPTED_VALUE;
use const Itineris\GfGiftaidField\Tests\GIFT_AID_FIELD_ID;

it('finds entries by their answer', function (string $operator, string $savedValue): void {
    $formId = createGiftAidForm();
    $entries = [ACCEPTED_VALUE => createEntry($formId, ACCEPTED_VALUE), '' => createEntry($formId, '')];
    $settings = array_column(GFCommon::get_field_filter_settings(GFAPI::get_form($formId)), null, 'key');
    $filter = $settings[GIFT_AID_FIELD_ID];

    expect($filter['operators'])->toBe(['is', 'isnot'])
        ->and(array_column($filter['values'], 'value', 'text'))->toBe(['Yes' => ACCEPTED_VALUE]);

    $entryIds = GFAPI::get_entry_ids($formId, ['field_filters' => [
        ['key' => $filter['key'], 'operator' => $operator, 'value' => $filter['values'][0]['value']],
    ]]);

    expect(array_map(intval(...), $entryIds))->toBe([(int) $entries[$savedValue]['id']]);
})->with(['is Yes' => ['is', ACCEPTED_VALUE], 'is not Yes' => ['isnot', '']]);
