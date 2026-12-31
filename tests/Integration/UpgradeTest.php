<?php

declare(strict_types=1);

use Itineris\GfGiftaidField\AddOn;

use function Itineris\GfGiftaidField\Tests\createDonationForm;
use function Itineris\GfGiftaidField\Tests\createEntry;
use function Itineris\GfGiftaidField\Tests\createGiftAidForm;

use const Itineris\GfGiftaidField\Tests\ACCEPTED_VALUE;
use const Itineris\GfGiftaidField\Tests\EXISTING_ACCEPTED_VALUE;
use const Itineris\GfGiftaidField\Tests\GIFT_AID_FIELD_ID;

/**
 * Starts the add-on as the first page load after an update does.
 */
function upgradeFrom(string $version): void
{
    update_option('gravityformsaddon_gf-giftaid-field_version', $version);
    AddOn::get_instance()->setup();
}

it('changes the saved value of existing entries once', function (array $formProperties, string $entryStatus): void {
    $formId = createGiftAidForm();
    $accepted = createEntry($formId, EXISTING_ACCEPTED_VALUE);
    $declined = createEntry($formId, '');
    GFAPI::update_entry_property($accepted['id'], 'status', $entryStatus);
    foreach ($formProperties as $property => $value) {
        GFAPI::update_form_property($formId, $property, $value);
    }

    foreach (['first run', 'second run'] as $run) {
        upgradeFrom('1.0.4');

        expect(GFAPI::get_entry($accepted['id'])[GIFT_AID_FIELD_ID])->toBe(ACCEPTED_VALUE, $run)
            ->and(GFAPI::get_entry($declined['id'])[GIFT_AID_FIELD_ID])->toBe('', $run);
    }
})->with([
    'active form' => [[], 'active'],
    'inactive form' => [['is_active' => 0], 'active'],
    'form in the bin' => [['is_trash' => 1], 'active'],
    'entry in the bin' => [[], 'trash'],
]);

it('changes only Gift Aid fields, including those in a repeater', function (): void {
    $formId = createDonationForm([
        ['id' => 3, 'type' => 'text', 'label' => 'Newsletter'],
        ['id' => 4, 'type' => 'repeater', 'label' => 'Donors', 'fields' => [
            ['id' => 5, 'type' => 'gift_aid', 'label' => 'Gift Aid'],
            ['id' => 6, 'type' => 'text', 'label' => 'Member'],
        ]],
    ]);
    $entryId = GFAPI::add_entry([
        'form_id' => $formId,
        '3' => 'Yes',
        '4' => [['5' => EXISTING_ACCEPTED_VALUE, '6' => 'Yes'], ['5' => EXISTING_ACCEPTED_VALUE, '6' => 'Yes']],
    ]);

    upgradeFrom('1.0.4');

    $entry = GFAPI::get_entry($entryId);
    expect($entry['3'])->toBe('Yes')
        ->and(array_column($entry['4'], '5'))->toBe([ACCEPTED_VALUE, ACCEPTED_VALUE])
        ->and(array_column($entry['4'], '6'))->toBe(['Yes', 'Yes']);
});

it('logs the form and field when the database update fails', function (): void {
    $formId = createGiftAidForm();
    $fieldId = GIFT_AID_FIELD_ID;
    $messages = [];
    add_filter('query', static fn (string $query): string => str_starts_with($query, 'UPDATE')
        && str_contains($query, GFFormsModel::get_entry_meta_table_name()) ? '' : $query);
    add_action('gform_pre_log_message', static function (string $plugin, string $message) use (&$messages): void {
        $messages[$plugin][] = $message;
    }, 10, 2);

    upgradeFrom('1.0.4');

    expect($messages['gf-giftaid-field'])
        ->toBe(["Could not update the entries of form {$formId}, field {$fieldId}."]);
});

it('changes nothing when the previous version is 2.0.0 or later', function (string $version): void {
    $entry = createEntry(createGiftAidForm(), EXISTING_ACCEPTED_VALUE);

    upgradeFrom($version);

    expect(GFAPI::get_entry($entry['id'])[GIFT_AID_FIELD_ID])->toBe(EXISTING_ACCEPTED_VALUE);
})->with(['2.0.0', '2.1.0']);
