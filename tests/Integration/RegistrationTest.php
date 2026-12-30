<?php

declare(strict_types=1);

use Itineris\GfGiftaidField\AddOn;
use Itineris\GfGiftaidField\GiftAidField;

it('registers the add-on and the gift_aid field type', function (): void {
    expect(GFAddOn::get_registered_addons())->toContain(AddOn::class)
        ->and(GF_Fields::get('gift_aid'))->toBeInstanceOf(GiftAidField::class);
});

it('offers the field in the pricing fields group of the form editor', function (): void {
    $groups = array_column(GFFormDetail::get_field_groups(), 'fields', 'name');

    expect(array_column($groups['pricing_fields'], 'data-type'))->toContain('gift_aid');
});
