<?php

declare(strict_types=1);

use Dom\Node;

use function Itineris\GfGiftaidField\Tests\createGiftAidForm;
use function Itineris\GfGiftaidField\Tests\descriptionsOf;
use function Itineris\GfGiftaidField\Tests\giftAidCheckbox;
use function Itineris\GfGiftaidField\Tests\labelOf;
use function Itineris\GfGiftaidField\Tests\renderForm;
use function Itineris\GfGiftaidField\Tests\submitDonation;
use function Itineris\GfGiftaidField\Tests\textOf;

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

it('places the description around the checkbox', function (array $settings, int $expectedPosition): void {
    $document = renderForm(createGiftAidForm(['description' => 'I am a UK taxpayer.', ...$settings]));
    $checkbox = giftAidCheckbox($document);
    $descriptions = descriptionsOf($document, $checkbox);

    expect(array_map(textOf(...), $descriptions))->toBe(['I am a UK taxpayer.'])
        ->and($checkbox->compareDocumentPosition($descriptions[0]))->toBe($expectedPosition);
})->with([
    'below by default' => [[], Node::DOCUMENT_POSITION_FOLLOWING],
    'below when set' => [['descriptionPlacement' => 'below'], Node::DOCUMENT_POSITION_FOLLOWING],
    'above when set' => [['descriptionPlacement' => 'above'], Node::DOCUMENT_POSITION_PRECEDING],
]);

it('describes an invalid checkbox with the validation message', function (): void {
    $formId = createGiftAidForm(['isRequired' => true, 'errorMessage' => 'Please confirm Gift Aid.']);
    submitDonation($formId, isTicked: false);
    $document = renderForm($formId);
    $checkbox = giftAidCheckbox($document);

    expect($checkbox->getAttribute('aria-invalid'))->toBe('true')
        ->and(array_map(textOf(...), descriptionsOf($document, $checkbox)))->toBe(['Please confirm Gift Aid.']);
});

it('shows no validation message before the form is submitted', function (): void {
    $formId = createGiftAidForm(['isRequired' => true, 'errorMessage' => 'Please confirm Gift Aid.']);
    $document = renderForm($formId);

    expect(giftAidCheckbox($document)->getAttribute('aria-invalid'))->toBe('false')
        ->and(textOf($document->body))->not->toContain('Please confirm Gift Aid.');
});
