<?php

declare(strict_types=1);

use Itineris\GfGiftaidField\AddOn;

use function Itineris\GfGiftaidField\Tests\createDonationForm;
use function Itineris\GfGiftaidField\Tests\createEntry;
use function Itineris\GfGiftaidField\Tests\createGiftAidForm;
use function Itineris\GfGiftaidField\Tests\entryListValue;
use function Itineris\GfGiftaidField\Tests\entryViewCells;
use function Itineris\GfGiftaidField\Tests\exportRows;
use function Itineris\GfGiftaidField\Tests\giftAidCheckbox;
use function Itineris\GfGiftaidField\Tests\renderEntryEditor;
use function Itineris\GfGiftaidField\Tests\replaceMergeTags;

use const Itineris\GfGiftaidField\Tests\ACCEPTED_VALUE;
use const Itineris\GfGiftaidField\Tests\EXISTING_ACCEPTED_VALUE;
use const Itineris\GfGiftaidField\Tests\GIFT_AID_FIELD_ID;
use const Itineris\GfGiftaidField\Tests\LONG_DECLARATION;

dataset('saved values', [
    'accepted' => [ACCEPTED_VALUE, 'Yes'],
    'accepted before 2.0.0' => [EXISTING_ACCEPTED_VALUE, 'Yes'],
    'declined' => ['', 'No'],
]);

it('shows Yes or No on the entry screens and in the CSV export', function (string $value, string $answer): void {
    $formId = createGiftAidForm(['checkboxLabel' => LONG_DECLARATION]);
    $entry = createEntry($formId, $value);

    expect(entryListValue($formId))->toBe($answer)
        ->and(entryViewCells($formId, $entry))->toBe(['Gift Aid', $answer])
        ->and(entryViewCells($formId, $entry, ['gf_page' => 'print-entry']))->toBe(['Gift Aid', $answer])
        ->and(exportRows($formId))->toBe([['Entry Id', 'Gift Aid'], [$entry['id'], $answer]]);
})->with('saved values');

it('gives Yes or a blank to merge tags, add-ons and the personal data export', function (
    string $value,
    string $answer,
    string $label,
): void {
    $formId = createGiftAidForm(['checkboxLabel' => LONG_DECLARATION]);
    $entry = createEntry($formId, $value);
    $form = GFAPI::get_form($formId);
    $fieldId = GIFT_AID_FIELD_ID;

    expect(replaceMergeTags("{Gift Aid:{$fieldId}}", $formId, $entry))->toBe($answer)
        ->and(replaceMergeTags("{Gift Aid:{$fieldId}:value}", $formId, $entry))->toBe($value)
        ->and(replaceMergeTags("{Gift Aid:{$fieldId}:label}", $formId, $entry))->toBe($label)
        ->and(AddOn::get_instance()->get_field_value($form, $entry, (string) $fieldId))->toBe($answer)
        // The call that the personal data exporter makes.
        ->and(GFAPI::get_field($form, $fieldId)->get_value_entry_detail($value, $entry, true, 'text'))->toBe($answer);
})->with([
    'accepted' => [ACCEPTED_VALUE, 'Yes', 'Gift Aid'],
    'accepted before 2.0.0' => [EXISTING_ACCEPTED_VALUE, 'Yes', 'Gift Aid'],
    'declined' => ['', '', ''],
]);

it('lists the field and its section in {all_fields} only for a donor who accepted', function (
    string $mergeTag,
    string $value,
    string $expected,
): void {
    $formId = createDonationForm([
        ['id' => 3, 'type' => 'section', 'label' => 'Tax'],
        ['id' => GIFT_AID_FIELD_ID, 'type' => 'gift_aid', 'label' => 'Gift Aid', 'checkboxLabel' => LONG_DECLARATION],
    ]);
    $text = replaceMergeTags($mergeTag, $formId, createEntry($formId, $value), 'text');

    expect(trim($text, "- \n"))->toBe($expected);
})->with([
    'accepted' => ['{all_fields}', ACCEPTED_VALUE, "Tax\n\nGift Aid: Yes"],
    'accepted, saved value' => ['{all_fields:value}', ACCEPTED_VALUE, "Tax\n\nGift Aid: 1"],
    'declined' => ['{all_fields}', '', ''],
    'declined, saved value' => ['{all_fields:value}', '', ''],
]);

it('escapes the answer for each format', function (string $format, string $expected): void {
    $translate = static fn (string $translation, string $text): string => 'Yes' === $text ? 'Yes "sure"' : $translation;
    add_filter('gettext_itineris-gf-giftaid-field', $translate, 10, 2);
    $formId = createGiftAidForm();
    $entry = createEntry($formId, ACCEPTED_VALUE);
    $fieldId = GIFT_AID_FIELD_ID;

    expect(replaceMergeTags("{Gift Aid:{$fieldId}}", $formId, $entry, $format))->toBe($expected);
})->with([
    'html' => ['html', 'Yes &quot;sure&quot;'],
    'text' => ['text', 'Yes "sure"'],
    'url' => ['url', 'Yes+%22sure%22'],
]);

it('keeps an existing acceptance when an administrator updates the entry', function (): void {
    $formId = createGiftAidForm();
    $entry = createEntry($formId, EXISTING_ACCEPTED_VALUE);
    $checkbox = giftAidCheckbox(renderEntryEditor($formId, $entry));
    expect($checkbox->hasAttribute('checked'))->toBeTrue();

    $this->acting_as('administrator');
    $fieldId = GIFT_AID_FIELD_ID;
    $_POST = ["is_submit_{$formId}" => '1', "input_{$fieldId}" => $checkbox->getAttribute('value')];
    GFFormsModel::save_entry(GFAPI::get_form($formId), $entry);

    expect(GFAPI::get_entry($entry['id'])[$fieldId])->toBe(ACCEPTED_VALUE);
});
