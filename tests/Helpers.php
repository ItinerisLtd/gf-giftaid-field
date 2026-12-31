<?php

declare(strict_types=1);

namespace Itineris\GfGiftaidField\Tests;

use Dom\Element;
use Dom\HTMLDocument;
use GF_Entry_List_Table;
use GFAPI;
use GFCommon;
use GFEntryDetail;
use GFExport;
use GFFormDisplay;
use GFFormsModel;
use RuntimeException;
use WP_Error;

use function array_filter;
use function array_find_key;
use function array_map;
use function array_merge;
use function array_values;
use function explode;
use function implode;
use function ob_get_clean;
use function ob_start;
use function preg_replace;
use function str_getcsv;
use function trim;

use const LIBXML_NOERROR;

const DONATION_FIELD_ID = 1;
const GIFT_AID_FIELD_ID = 2;

/**
 * What a new entry stores when the donor ticks the checkbox.
 */
const ACCEPTED_VALUE = '1';

/**
 * What entries already on live sites store for a donor who accepted.
 * This must not change with ACCEPTED_VALUE, as these records have to stay readable.
 */
const EXISTING_ACCEPTED_VALUE = 'Yes';

const LONG_DECLARATION = 'I am a UK taxpayer and want the charity to treat this donation, and any I make from today, as '
    . 'Gift Aid donations. I understand that if I pay less Income Tax or Capital Gains Tax than the amount of Gift Aid '
    . 'claimed on all my donations in that tax year, it is my responsibility to pay any difference.';

/**
 * Creates a form with a donation field, and returns its ID.
 *
 * @param array<int, array<string, mixed>> $extraFields
 */
function createDonationForm(array $extraFields = []): int
{
    $formId = GFAPI::add_form([
        'title' => 'Donation form',
        'fields' => [
            ['id' => DONATION_FIELD_ID, 'type' => 'product', 'inputType' => 'price', 'label' => 'Donation'],
            ...$extraFields,
        ],
    ]);

    return $formId instanceof WP_Error ? throw new RuntimeException($formId->get_error_message()) : $formId;
}

/**
 * Creates a donation form with a Gift Aid field, and returns its ID.
 *
 * @param array<string, mixed> $settings Gift Aid field settings to override.
 */
function createGiftAidForm(array $settings = []): int
{
    return createDonationForm([
        array_merge(['id' => GIFT_AID_FIELD_ID, 'type' => 'gift_aid', 'label' => 'Gift Aid'], $settings),
    ]);
}

function parseHtml(string $html): HTMLDocument
{
    return HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR);
}

function captureHtml(callable $render): HTMLDocument
{
    ob_start();
    $render();

    return parseHtml((string) ob_get_clean());
}

function renderForm(int $formId): HTMLDocument
{
    return parseHtml((string) GFFormDisplay::get_form($formId));
}

/**
 * Renders the Gift Aid field as the form editor shows it.
 */
function renderFormEditorField(int $formId): HTMLDocument
{
    $_GET = ['page' => 'gf_edit_forms', 'id' => (string) $formId];
    $form = GFAPI::get_form($formId);

    return parseHtml((string) GFFormDisplay::get_field(GFAPI::get_field($form, GIFT_AID_FIELD_ID), '', true, $form));
}

/**
 * Renders the screen where an administrator edits an entry.
 *
 * @param array<string, mixed> $entry
 */
function renderEntryEditor(int $formId, array $entry): HTMLDocument
{
    $_GET = ['page' => 'gf_entries', 'view' => 'entry', 'screen_mode' => 'edit', 'id' => (string) $formId];

    return captureHtml(static fn () => GFEntryDetail::lead_detail_edit(GFAPI::get_form($formId), $entry));
}

/**
 * Finds the inputs that Gravity Forms' conditional logic script reads for the Gift Aid field.
 *
 * @return array<int, Element>
 */
function conditionalLogicInputs(HTMLDocument $document, int $formId): array
{
    $fieldId = GIFT_AID_FIELD_ID;
    $suffix = "{$formId}_{$fieldId}";

    return [...$document->querySelectorAll(
        "input[id='input_{$suffix}'], input[id^='input_{$suffix}_'], input[id^='choice_{$suffix}_']",
    )];
}

function findElement(HTMLDocument $document, string $selector): Element
{
    return $document->querySelector($selector) ?? throw new RuntimeException("No element matches {$selector}.");
}

function giftAidCheckbox(HTMLDocument $document): Element
{
    $fieldId = GIFT_AID_FIELD_ID;

    return findElement($document, "input[type='checkbox'][name='input_{$fieldId}']");
}

/**
 * Lists the parts of the Gift Aid field in the order that they appear in the page.
 *
 * @return array<int, string>
 */
function giftAidOrder(HTMLDocument $document): array
{
    $parts = [
        'logo' => '.gfield_gift_aid_logo',
        'donation' => '.gfield_gift_aid_summary',
        'description' => '.gfield_description',
        'checkbox' => 'input[type="checkbox"]',
    ];
    $selectors = implode(', ', $parts);

    return array_map(
        static fn (Element $element): string => (string) array_find_key(
            $parts,
            static fn (string $selector): bool => $element->matches($selector),
        ),
        [...findElement($document, '.gfield--type-gift_aid')->querySelectorAll($selectors)],
    );
}

function textOf(Element $element): string
{
    return trim((string) preg_replace('/\s+/u', ' ', (string) $element->textContent));
}

function labelOf(HTMLDocument $document, Element $input): string
{
    return textOf(findElement($document, "label[for='{$input->getAttribute('id')}']"));
}

/**
 * Finds the elements that describe an input to assistive technology, and fails if one of them is missing.
 *
 * @return array<int, Element>
 */
function descriptionsOf(HTMLDocument $document, Element $input): array
{
    $ids = array_values(array_filter(explode(' ', (string) $input->getAttribute('aria-describedby'))));

    return array_map(static fn (string $id): Element => findElement($document, "[id='{$id}']"), $ids);
}

/**
 * Submits the form as a browser would, with the name and value of the rendered checkbox when it is ticked.
 *
 * @param ?string $tickedValue The value to send instead, as a page cached before an upgrade would.
 *
 * @return array<string, mixed>
 */
function submitDonation(int $formId, bool $isTicked, ?string $tickedValue = null): array
{
    $donationFieldId = DONATION_FIELD_ID;
    $checkbox = giftAidCheckbox(renderForm($formId));
    $values = array_merge(
        ["input_{$donationFieldId}" => '20'],
        $isTicked
            ? [(string) $checkbox->getAttribute('name') => $tickedValue ?? (string) $checkbox->getAttribute('value')]
            : [],
    );
    $result = GFAPI::submit_form($formId, $values);

    return $result instanceof WP_Error ? throw new RuntimeException($result->get_error_message()) : $result;
}

/**
 * Stores an entry directly, and returns it as Gravity Forms reads it back.
 *
 * @return array<string, mixed>
 */
function createEntry(int $formId, string $giftAidValue): array
{
    $entryId = GFAPI::add_entry(['form_id' => $formId, (string) GIFT_AID_FIELD_ID => $giftAidValue]);
    if ($entryId instanceof WP_Error) {
        throw new RuntimeException($entryId->get_error_message());
    }

    return GFAPI::get_entry($entryId);
}

/**
 * Reads the Gift Aid cell of the only entry in the entry list.
 */
function entryListValue(int $formId): string
{
    GFFormsModel::update_grid_column_meta($formId, ['id', (string) GIFT_AID_FIELD_ID]);
    $table = new GF_Entry_List_Table(['form_id' => $formId, 'screen' => 'forms_page_gf_entries']);
    $table->prepare_items();
    $document = captureHtml($table->display(...));
    $fieldId = GIFT_AID_FIELD_ID;

    return textOf(findElement($document, "tbody td.column-field_id-{$fieldId}"));
}

/**
 * Reads the entry view as a list of cells, in which each field label is followed by its value.
 *
 * @param array<string, mixed>  $entry
 * @param array<string, string> $query The page to show the entry on.
 *
 * @return array<int, string>
 */
function entryViewCells(
    int $formId,
    array $entry,
    array $query = ['page' => 'gf_entries', 'view' => 'entry'],
): array {
    $_GET = $query;
    $document = captureHtml(static fn () => GFEntryDetail::lead_detail_grid(GFAPI::get_form($formId), $entry));

    return array_map(textOf(...), [...$document->querySelectorAll('tbody td')]);
}

/**
 * Replaces the merge tags in a text, as a notification in the given format does.
 *
 * @param array<string, mixed> $entry
 */
function replaceMergeTags(string $text, int $formId, array $entry, string $format = 'html'): string
{
    $isUrl = 'url' === $format;

    return GFCommon::replace_variables($text, GFAPI::get_form($formId), $entry, $isUrl, false, false, $format);
}

/**
 * Exports the Gift Aid field of every entry, and returns the rows of the CSV file, including its header.
 *
 * @return array<int, array<int, string>>
 */
function exportRows(int $formId): array
{
    $_POST = ['export_field' => ['id', (string) GIFT_AID_FIELD_ID]];
    $csv = '';
    add_filter('gform_include_bom_export_entries', '__return_false');
    add_filter('gform_export_lines', static function (string $lines) use (&$csv): string {
        $csv .= $lines;

        return $lines;
    });
    GFExport::start_export(GFAPI::get_form($formId), 0, wp_generate_password(12, false));

    return array_map(
        static fn (string $line): array => str_getcsv($line, escape: ''),
        explode("\n", trim($csv)),
    );
}
