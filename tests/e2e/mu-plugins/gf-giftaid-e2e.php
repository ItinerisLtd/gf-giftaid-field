<?php

declare(strict_types=1);

namespace Itineris\GfGiftaidField\E2E;

use GFAPI;
use WP_CLI;
use WP_Error;

use function array_combine;
use function array_fill_keys;
use function array_keys;
use function array_map;
use function defined;
use function filter_has_var;
use function implode;
use function in_array;
use function str_repeat;

const PRICE_FIELD_ID = 1;
// Different from the first form, so that a script reading the settings of the wrong form shows the wrong amount.
const SECOND_FORM_PRICE_FIELD_ID = 2;
const GIFT_AID_FIELD_ID = 9;
// The Gravity Forms themes, which are also the names of the pages that use them.
const THEMES = ['orbital', 'gravity-theme'];

/**
 * @param array<string, mixed> $settings
 *
 * @return array<string, mixed>
 */
function product(int $id, string $label, string $inputType, array $settings = []): array
{
    return ['id' => $id, 'type' => 'product', 'inputType' => $inputType, 'label' => $label, ...$settings];
}

/**
 * A product with a fixed price, which the donor cannot type.
 *
 * @return array<string, mixed>
 */
function fixedPriceProduct(int $id, string $label, string $price, bool $hasQuantity = false): array
{
    return product($id, $label, 'singleproduct', [
        'basePrice' => $price,
        'disableQuantity' => ! $hasQuantity,
        'inputs' => [
            ['id' => "{$id}.1", 'label' => 'Name'],
            ['id' => "{$id}.2", 'label' => 'Price'],
            ['id' => "{$id}.3", 'label' => 'Quantity'],
        ],
    ]);
}

/**
 * @param array<int, array<string, mixed>> $fields
 *
 * @return array<string, mixed>
 */
function repeater(int $id, string $label, array $fields): array
{
    return ['id' => $id, 'type' => 'repeater', 'label' => $label, 'fields' => $fields];
}

/**
 * Lets an "?amount=" link fill in the price field.
 *
 * @return array<string, mixed>
 */
function amountLink(): array
{
    return ['allowsPrepopulate' => true, 'inputName' => 'amount'];
}

/**
 * @return array<string, mixed>
 */
function amountChoices(): array
{
    return [
        'enableChoiceValue' => true,
        'enablePrice' => true,
        'choices' => [
            ['text' => 'Ten pounds', 'value' => '10', 'price' => '£10.00'],
            ['text' => 'Fifty pounds', 'value' => '50', 'price' => '£50.00'],
        ],
    ];
}

/**
 * @param array<string, mixed> $settings
 *
 * @return array<string, mixed>
 */
function giftAid(array $settings = []): array
{
    return [
        'id' => GIFT_AID_FIELD_ID,
        'type' => 'gift_aid',
        'label' => 'Gift Aid',
        'selectedPriceField' => (string) PRICE_FIELD_ID,
        ...$settings,
    ];
}

/**
 * The fields of each form. The keys are the names that the tests use.
 *
 * @return array<string, array<int, array<string, mixed>>>
 */
function formFields(): array
{
    $donation = product(PRICE_FIELD_ID, 'Donation', 'price', amountLink());
    $raffle = product(2, 'Raffle', 'price');
    $donationWithOption = [
        fixedPriceProduct(PRICE_FIELD_ID, 'Donation', '£20.00'),
        [
            'id' => 2,
            'type' => 'option',
            'inputType' => 'checkbox',
            'label' => 'Extras',
            'productField' => PRICE_FIELD_ID,
            'enablePrice' => true,
            'choices' => [['text' => 'T-shirt', 'value' => 'T-shirt', 'price' => '£5.00']],
            'inputs' => [['id' => '2.1', 'label' => 'T-shirt']],
        ],
    ];
    $conditionalDonation = [
        [
            'id' => 2,
            'type' => 'radio',
            'label' => 'When will you donate?',
            'choices' => [
                ['text' => 'Today', 'value' => 'Today'],
                ['text' => 'Another day', 'value' => 'Another day'],
            ],
        ],
        [
            ...fixedPriceProduct(PRICE_FIELD_ID, 'Donation', '£40.00'),
            'conditionalLogic' => [
                'actionType' => 'show',
                'logicType' => 'all',
                'rules' => [['fieldId' => 2, 'operator' => 'is', 'value' => 'Today']],
            ],
        ],
    ];

    return [
        'amount' => [$donation, giftAid()],
        'radio' => [product(PRICE_FIELD_ID, 'Donation', 'radio', [...amountChoices(), ...amountLink()]), giftAid()],
        'dropDown' => [product(PRICE_FIELD_ID, 'Donation', 'select', [...amountChoices(), ...amountLink()]), giftAid()],
        'quantity' => [fixedPriceProduct(PRICE_FIELD_ID, 'Ticket', '£10.00', true), giftAid()],
        'option' => [...$donationWithOption, giftAid()],
        'total' => [
            ['id' => PRICE_FIELD_ID, 'type' => 'total', 'label' => 'Total'],
            product(2, 'Donation', 'price'),
            fixedPriceProduct(3, 'Entry fee', '£10.00'),
            giftAid(),
        ],
        'ajax' => [$donation, ['id' => 2, 'type' => 'text', 'label' => 'Name', 'isRequired' => true], giftAid()],
        'multiPage' => [
            [...$donation, 'pageNumber' => 1],
            giftAid(['pageNumber' => 1]),
            ['id' => 3, 'type' => 'page', 'pageNumber' => 2],
            ['id' => 4, 'type' => 'text', 'label' => 'Name', 'pageNumber' => 2],
        ],
        'conditional' => [...$conditionalDonation, giftAid()],
        'severalProducts' => [
            fixedPriceProduct(PRICE_FIELD_ID, 'Adult ticket', '£15.00'),
            product(2, 'Regular donation', 'price', amountLink()),
            product(3, 'Extra donation', 'price', ['allowsPrepopulate' => true, 'inputName' => 'extra']),
            ['id' => 4, 'type' => 'total', 'label' => 'Total'],
            giftAid(['selectedPriceField' => ['2', '3']]),
        ],
        'severalOptions' => [
            ...$donationWithOption,
            fixedPriceProduct(3, 'Sponsored meal', '£10.00', true),
            giftAid(['selectedPriceField' => ['1', '3']]),
        ],
        'severalConditional' => [
            ...$conditionalDonation,
            product(3, 'Extra donation', 'price'),
            giftAid(['selectedPriceField' => ['1', '3']]),
        ],
        'severalDeleted' => [$donation, $raffle, giftAid(['selectedPriceField' => ['1', '99']])],
        'severalWithTotal' => [
            $donation,
            fixedPriceProduct(2, 'Entry fee', '£10.00'),
            ['id' => 3, 'type' => 'total', 'label' => 'Total'],
            giftAid(['selectedPriceField' => ['1', '3']]),
        ],
        'severalRepeater' => [
            $donation,
            repeater(2, 'Guests', [product(3, 'Guest donation', 'price'), product(4, 'Guest ticket', 'price')]),
            giftAid(['selectedPriceField' => ['1', '3']]),
        ],
        'noneTicked' => [$raffle, $donation, giftAid(['selectedPriceField' => []])],
        'first' => [$donation, giftAid()],
        'second' => [
            [...$donation, 'id' => SECOND_FORM_PRICE_FIELD_ID],
            giftAid(['selectedPriceField' => (string) SECOND_FORM_PRICE_FIELD_ID]),
        ],
        'oldSetting' => [$raffle, $donation, giftAid(['selectedPriceField' => 'field_999999_1'])],
        'entry' => [$donation, giftAid()],
        'entryEdit' => [$donation, giftAid()],
        'styling' => [$donation, giftAid(['description' => 'Gift Aid is reclaimed from your tax.'])],
        'longText' => [
            $donation,
            giftAid([
                'checkboxLabel' => str_repeat('I am a UK taxpayer and would like the charity to reclaim tax. ', 5),
                'isRequired' => true,
            ]),
        ],
        'editorPriceField' => [
            $donation,
            $raffle,
            ['id' => 3, 'type' => 'text', 'label' => 'Name'],
            ['id' => 4, 'type' => 'total', 'label' => 'Total'],
            giftAid(['selectedPriceField' => '']),
        ],
        'editorAdded' => [$donation, giftAid()],
        'editorDeleted' => [$donation, $raffle, giftAid()],
        'editorDuplicate' => [$donation, $raffle, giftAid(['selectedPriceField' => ['1', '2']])],
        'editorKeyboard' => [$donation, $raffle, ['id' => 3, 'type' => 'total', 'label' => 'Total'], giftAid()],
        'editorNoProducts' => [giftAid(['selectedPriceField' => ''])],
        'editorSameLabel' => [$donation, product(2, 'Donation', 'price'), giftAid(['selectedPriceField' => ''])],
        'editorSingleId' => [$donation, giftAid()],
        'editorTotals' => [
            $donation,
            $raffle,
            ['id' => 3, 'type' => 'total', 'label' => 'Total'],
            ['id' => 4, 'type' => 'total', 'label' => 'Second total'],
            giftAid(['selectedPriceField' => ['1', '99']]),
        ],
        'editorLabels' => [$donation, giftAid()],
        'editorRepeater' => [
            $donation,
            repeater(2, 'Guests', [
                product(3, 'Ticket', 'price'),
                ['id' => 4, 'type' => 'text', 'label' => 'Name'],
                repeater(5, 'Extras', [product(6, 'Programme', 'price')]),
            ]),
            ['id' => 7, 'type' => 'total', 'label' => 'Total'],
            giftAid(),
        ],
        'editorOldSetting' => [$donation, giftAid(['selectedPriceField' => 'field_999999_1'])],
        'editorOtherType' => [
            $donation,
            ['id' => 2, 'type' => 'text', 'label' => 'Name'],
            giftAid(['selectedPriceField' => 2]),
        ],
        'editorNewField' => [$donation],
        'editorSave' => [$donation, giftAid()],
        'editorRequired' => [$donation, giftAid()],
        'editorHiddenLabel' => [
            $donation,
            ['id' => 2, 'type' => 'text', 'label' => 'Name', 'labelPlacement' => 'hidden_label'],
            giftAid(),
        ],
        'editorDescription' => [$donation, giftAid(['description' => 'Gift Aid is reclaimed from your tax.'])],
    ];
}

/**
 * The forms on each page. A page with several names shows all of those forms.
 *
 * @return array<string, array<int, string>>
 */
function pageForms(): array
{
    return [
        'amount' => ['amount'],
        'radio' => ['radio'],
        'dropDown' => ['dropDown'],
        'quantity' => ['quantity'],
        'option' => ['option'],
        'total' => ['total'],
        'ajax' => ['ajax'],
        'multiPage' => ['multiPage'],
        'conditional' => ['conditional'],
        'severalProducts' => ['severalProducts'],
        'severalOptions' => ['severalOptions'],
        'severalConditional' => ['severalConditional'],
        'severalRepeater' => ['severalRepeater'],
        'severalDeleted' => ['severalDeleted'],
        'severalWithTotal' => ['severalWithTotal'],
        'noneTicked' => ['noneTicked'],
        'twoForms' => ['first', 'second'],
        'oldSetting' => ['oldSetting'],
        'entry' => ['entry'],
        'entryEdit' => ['entryEdit'],
        ...array_fill_keys(THEMES, ['styling', 'longText']),
    ];
}

/**
 * Stops the command when WordPress or Gravity Forms reports an error.
 */
function idOrFail(int|WP_Error $id): int
{
    if ($id instanceof WP_Error) {
        WP_CLI::error($id->get_error_message());
    }

    return $id;
}

/**
 * Creates a form with the given fields, and returns its ID.
 *
 * @param array<int, array<string, mixed>> $fields
 */
function createForm(string $name, array $fields): int
{
    return idOrFail(GFAPI::add_form([
        'title' => "E2E {$name}",
        'fields' => $fields,
        'button' => ['type' => 'text', 'text' => 'Submit'],
        'confirmations' => [
            'default' => [
                'id' => 'default',
                'name' => 'Default Confirmation',
                'isDefault' => true,
                'type' => 'message',
                'message' => 'Thank you for your donation.',
            ],
        ],
    ]));
}

/**
 * Creates a page that shows the given forms, and returns its path.
 *
 * @param array<int, int> $formIds
 */
function createPage(string $name, array $formIds): string
{
    $ajax = 'ajax' === $name ? 'true' : 'false';
    $theme = in_array($name, THEMES, true) ? " theme=\"{$name}\"" : '';
    $shortcodes = array_map(
        static fn (int $formId): string => "[gravityform id=\"{$formId}\" title=\"false\" ajax=\"{$ajax}\"{$theme}]",
        $formIds,
    );
    $pageId = idOrFail(wp_insert_post([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => "E2E {$name}",
        'post_content' => implode("\n\n", $shortcodes),
    ], true));

    return wp_make_link_relative((string) get_permalink($pageId));
}

/**
 * Creates the forms and pages for one test run, and prints their IDs and paths as JSON.
 */
function createFixture(): void
{
    gf_upgrade()->maybe_upgrade();
    // Without a licence key, Gravity Forms replaces its admin screens with a setup wizard.
    delete_option('gform_pending_installation');
    update_option('rg_gforms_currency', 'GBP');

    $fields = formFields();
    $formIds = array_combine(array_keys($fields), array_map(createForm(...), array_keys($fields), $fields));
    $pages = pageForms();
    $paths = array_map(
        static fn (string $name, array $formNames): string => createPage(
            $name,
            array_map(static fn (string $formName): int => $formIds[$formName], $formNames),
        ),
        array_keys($pages),
        $pages,
    );

    WP_CLI::line((string) wp_json_encode([
        'formIds' => $formIds,
        'paths' => array_combine(array_keys($pages), $paths),
    ]));
}

// Many sites turn off the Gravity Forms stylesheets. Adding "?disable_css" to a page does the same.
add_filter(
    'gform_disable_css',
    static fn (mixed $isDisabled): bool => $isDisabled || filter_has_var(INPUT_GET, 'disable_css'),
);

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('gf-giftaid-e2e create-fixture', createFixture(...));
}
