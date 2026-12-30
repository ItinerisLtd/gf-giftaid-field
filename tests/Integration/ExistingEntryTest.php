<?php

declare(strict_types=1);

use function Itineris\GfGiftaidField\Tests\createEntry;
use function Itineris\GfGiftaidField\Tests\createGiftAidForm;
use function Itineris\GfGiftaidField\Tests\entryListValue;
use function Itineris\GfGiftaidField\Tests\entryViewCells;
use function Itineris\GfGiftaidField\Tests\exportRows;

use const Itineris\GfGiftaidField\Tests\EXISTING_ACCEPTED_VALUE;

it('shows an existing acceptance in the entry list', function (): void {
    $formId = createGiftAidForm();
    createEntry($formId, EXISTING_ACCEPTED_VALUE);

    expect(entryListValue($formId))->toBe('Yes');
});

it('shows an existing acceptance in the entry view', function (): void {
    $formId = createGiftAidForm();
    $entry = createEntry($formId, EXISTING_ACCEPTED_VALUE);

    expect(entryViewCells($formId, $entry))->toBe(['Gift Aid', 'Yes']);
});

it('exports an existing acceptance to CSV', function (): void {
    $formId = createGiftAidForm();
    $entry = createEntry($formId, EXISTING_ACCEPTED_VALUE);

    expect(exportRows($formId))->toBe([['Entry Id', 'Gift Aid'], [$entry['id'], 'Yes']]);
});

it('shows no acceptance for a donor who declined', function (): void {
    $formId = createGiftAidForm();
    $entry = createEntry($formId, '');

    expect(entryListValue($formId))->toBe('')
        ->and(entryViewCells($formId, $entry))->toBe([])
        ->and(exportRows($formId))->toBe([['Entry Id', 'Gift Aid'], [$entry['id'], '']]);
});
