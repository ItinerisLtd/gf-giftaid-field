<?php

declare(strict_types=1);

use Dom\Element;
use Dom\HTMLDocument;

use function Itineris\GfGiftaidField\Tests\conditionalLogicInputs;
use function Itineris\GfGiftaidField\Tests\createEntry;
use function Itineris\GfGiftaidField\Tests\createGiftAidForm;
use function Itineris\GfGiftaidField\Tests\descriptionsOf;
use function Itineris\GfGiftaidField\Tests\findElement;
use function Itineris\GfGiftaidField\Tests\giftAidCheckbox;
use function Itineris\GfGiftaidField\Tests\giftAidOrder;
use function Itineris\GfGiftaidField\Tests\labelOf;
use function Itineris\GfGiftaidField\Tests\renderEntryEditor;
use function Itineris\GfGiftaidField\Tests\renderForm;
use function Itineris\GfGiftaidField\Tests\renderFormEditorField;
use function Itineris\GfGiftaidField\Tests\submitDonation;
use function Itineris\GfGiftaidField\Tests\textOf;

use const Itineris\GfGiftaidField\Tests\EXISTING_ACCEPTED_VALUE;
use const Itineris\GfGiftaidField\Tests\GIFT_AID_FIELD_ID;
use const Itineris\GfGiftaidField\Tests\LONG_DECLARATION;

it('labels the checkbox with the default text', function (): void {
    $document = renderForm(createGiftAidForm());

    expect(labelOf($document, giftAidCheckbox($document)))->toBe('Yes, please claim Gift Aid');
});

it('labels the checkbox with the custom text', function (): void {
    $document = renderForm(createGiftAidForm(['checkboxLabel' => 'Claim it for me']));

    expect(labelOf($document, giftAidCheckbox($document)))->toBe('Claim it for me');
});

it('marks a required checkbox as required', function (): void {
    $document = renderForm(createGiftAidForm(['checkboxLabel' => 'Claim it for me', 'isRequired' => true]));
    $checkbox = giftAidCheckbox($document);

    expect($checkbox->getAttribute('aria-required'))->toBe('true')
        ->and(labelOf($document, $checkbox))->toBe('Claim it for me (Required)');
});

it('does not mark an optional checkbox as required', function (): void {
    expect(giftAidCheckbox(renderForm(createGiftAidForm()))->hasAttribute('aria-required'))->toBeFalse();
});

it('places the description around the checkbox', function (array $settings, array $expectedOrder): void {
    $document = renderForm(createGiftAidForm([
        'description' => LONG_DECLARATION,
        'checkboxLabel' => LONG_DECLARATION,
        ...$settings,
    ]));

    expect(giftAidOrder($document))->toBe($expectedOrder)
        ->and(array_map(textOf(...), descriptionsOf($document, giftAidCheckbox($document))))->toBe([LONG_DECLARATION]);
})->with([
    'below by default' => [[], ['logo', 'donation', 'checkbox', 'description']],
    'below when set' => [['descriptionPlacement' => 'below'], ['logo', 'donation', 'checkbox', 'description']],
    'above when set' => [['descriptionPlacement' => 'above'], ['logo', 'donation', 'description', 'checkbox']],
]);

it('keeps the description below when only the form setting is above', function (): void {
    $formId = createGiftAidForm(['description' => LONG_DECLARATION]);
    $form = GFAPI::get_form($formId);
    $form['descriptionPlacement'] = 'above';
    // Saved directly, as GFAPI would store the default of the field.
    unset(GFAPI::get_field($form, GIFT_AID_FIELD_ID)->descriptionPlacement);
    GFFormsModel::update_form_meta($formId, $form);

    expect(giftAidOrder(renderForm($formId)))->toBe(['logo', 'donation', 'checkbox', 'description']);
});

it('describes an invalid checkbox with the validation message and the description', function (): void {
    $formId = createGiftAidForm([
        'description' => LONG_DECLARATION,
        'isRequired' => true,
        'errorMessage' => 'Please confirm Gift Aid.',
    ]);
    submitDonation($formId, isTicked: false);
    $document = renderForm($formId);
    $checkbox = giftAidCheckbox($document);

    expect($checkbox->getAttribute('aria-invalid'))->toBe('true')
        ->and(array_map(textOf(...), descriptionsOf($document, $checkbox)))
        ->toBe(['Please confirm Gift Aid.', LONG_DECLARATION]);
});

it('describes the checkbox on the screen where an administrator edits an entry', function (string $placement): void {
    $formId = createGiftAidForm(['description' => LONG_DECLARATION, 'descriptionPlacement' => $placement]);
    $document = renderEntryEditor($formId, createEntry($formId, EXISTING_ACCEPTED_VALUE));

    expect(array_map(textOf(...), descriptionsOf($document, giftAidCheckbox($document))))->toBe([LONG_DECLARATION]);
})->with(['above', 'below']);

it('outputs the description once in the form editor', function (string $placement): void {
    $formId = createGiftAidForm(['description' => LONG_DECLARATION, 'descriptionPlacement' => $placement]);
    $fieldId = GIFT_AID_FIELD_ID;
    $document = renderFormEditorField($formId);

    expect([...$document->querySelectorAll("[id='gfield_description_{$formId}_{$fieldId}']")])->toHaveCount(1);
})->with(['above', 'below']);

it('shows no validation message before the form is submitted', function (): void {
    $formId = createGiftAidForm(['isRequired' => true, 'errorMessage' => 'Please confirm Gift Aid.']);
    $document = renderForm($formId);

    expect(giftAidCheckbox($document)->getAttribute('aria-invalid'))->toBe('false')
        ->and(textOf($document->body))->not->toContain('Please confirm Gift Aid.');
});

it('gives the checkbox the ID that conditional logic looks for', function (): void {
    $formId = createGiftAidForm(['description' => 'I am a UK taxpayer.']);
    $fieldId = GIFT_AID_FIELD_ID;
    $document = renderForm($formId);
    $checkbox = giftAidCheckbox($document);

    expect($checkbox->getAttribute('id'))->toBe("input_{$formId}_{$fieldId}_1")
        ->and(conditionalLogicInputs($document, $formId))->toBe([$checkbox]);
});

it('leaves the form ID out of the checkbox ID in the admin', function (): void {
    $formId = createGiftAidForm();
    $fieldId = GIFT_AID_FIELD_ID;
    $entry = createEntry($formId, EXISTING_ACCEPTED_VALUE);

    expect(giftAidCheckbox(renderFormEditorField($formId))->getAttribute('id'))->toBe("input_{$fieldId}_1")
        ->and(giftAidCheckbox(renderEntryEditor($formId, $entry))->getAttribute('id'))->toBe("input_{$fieldId}_1");
});

it('disables the checkbox in the form editor only', function (): void {
    $formId = createGiftAidForm();
    $entry = createEntry($formId, EXISTING_ACCEPTED_VALUE);
    $entryCheckbox = giftAidCheckbox(renderEntryEditor($formId, $entry));

    expect(giftAidCheckbox(renderFormEditorField($formId))->getAttribute('disabled'))->toBe('disabled')
        ->and($entryCheckbox->hasAttribute('disabled'))->toBeFalse()
        ->and($entryCheckbox->hasAttribute('checked'))->toBeTrue();

    $_GET = [];
    expect(giftAidCheckbox(renderForm($formId))->hasAttribute('disabled'))->toBeFalse();
});

it('keeps IDs unique with two forms on a page', function (): void {
    $settings = ['description' => 'I am a UK taxpayer.'];
    $documents = [renderForm(createGiftAidForm($settings)), renderForm(createGiftAidForm($settings))];
    $ids = array_merge(...array_map(
        static fn (HTMLDocument $document): array => array_map(
            static fn (Element $element): string => (string) $element->getAttribute('id'),
            [...$document->querySelectorAll('.gfield--type-gift_aid, .gfield--type-gift_aid [id]')],
        ),
        $documents,
    ));

    expect($ids)->toBe(array_unique($ids))
        ->and(preg_grep('/^input_\d+_\d+_1$/', $ids))->toHaveCount(2);
});

it('has the default placements without being loaded from a saved form', function (): void {
    $field = GF_Fields::create(['type' => 'gift_aid']);

    expect($field->labelPlacement)->toBe('hidden_label')
        ->and($field->descriptionPlacement)->toBe('below');
});

it('names the group with a hidden legend, and not with the logo', function (): void {
    $document = renderForm(createGiftAidForm());
    $group = findElement($document, '.gfield--type-gift_aid');

    expect($group->localName)->toBe('fieldset')
        ->and($group->classList->contains('hidden_label'))->toBeTrue()
        ->and(array_map(textOf(...), [...$group->querySelectorAll('legend')]))->toBe(['Gift Aid'])
        ->and(findElement($document, '.gfield_gift_aid_logo img')->getAttribute('alt'))->toBe('');
});

it('names the group "Gift Aid" when the field has no label', function (string $description): void {
    $document = renderForm(createGiftAidForm(['label' => '', 'description' => $description]));

    expect(textOf(findElement($document, '.gfield--type-gift_aid legend')))->toBe('Gift Aid');
})->with(['without a description' => '', 'with a description' => LONG_DECLARATION]);
