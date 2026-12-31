# Gift Aid Field

[![Packagist Version](https://img.shields.io/packagist/v/itinerisltd/gf-giftaid-field.svg?label=release&style=flat-square)](https://packagist.org/packages/itinerisltd/gf-giftaid-field)
[![PHP from Packagist](https://img.shields.io/packagist/php-v/itinerisltd/gf-giftaid-field.svg?style=flat-square)](https://packagist.org/packages/itinerisltd/gf-giftaid-field)
[![Packagist Downloads](https://img.shields.io/packagist/dt/itinerisltd/gf-giftaid-field.svg?label=packagist%20downloads&style=flat-square)](https://packagist.org/packages/itinerisltd/gf-giftaid-field/stats)
[![GitHub License](https://img.shields.io/github/license/itinerisltd/gf-giftaid-field.svg?style=flat-square)](https://github.com/ItinerisLtd/gf-giftaid-field/blob/master/LICENSE)
[![Hire Itineris](https://img.shields.io/badge/Hire-Itineris-ff69b4.svg?style=flat-square)](https://www.itineris.co.uk/contact/)
[![Twitter Follow @itineris_ltd](https://img.shields.io/twitter/follow/itineris_ltd?style=flat-square&color=1da1f2)](https://twitter.com/itineris_ltd)

<!-- START doctoc generated TOC please keep comment here to allow auto update -->
<!-- DON'T EDIT THIS SECTION, INSTEAD RE-RUN doctoc TO UPDATE -->

- [Minimum Requirements](#minimum-requirements)
- [Installation](#installation)
- [Upgrading to 2.0.0](#upgrading-to-200)
- [Testing](#testing)
- [Credits](#credits)
- [Releasing](#releasing)
- [License](#license)

<!-- END doctoc generated TOC please keep comment here to allow auto update -->

## Minimum Requirements

- PHP v8.4
- WordPress v7.2
- Gravity Forms v3.3

## Installation

```bash
composer require itinerisltd/gf-giftaid-field
```

### Choosing the Price Field

The Gift Aid field has a **Price Field** setting, which tells it where to find the donation amount. Tick the Gravity Forms fields that make up the donation:

- [Product](https://docs.gravityforms.com/product/): a field where the donor chooses or enters their donation. You can tick more than one, and their totals are added together.
- [Total](https://docs.gravityforms.com/total/): use this when the donation is the total of the whole form. It already includes every product, so ticking it unticks the other fields.

For example, a form sells event tickets and also takes a donation:

- Adult ticket
- £10 donation
- £20 donation
- Other donation amount
- Total

Tick the three donation fields. The Gift Aid text then adds up the donations and leaves out the ticket.

The setting only lists Product and Total fields. A ticked field that is deleted, or is of another type, stays in the list with the reason until you untick it, and counts as £0.00.

If your form uses an [Option](https://docs.gravityforms.com/option/) field to add paid extras to a Product field, tick the Product field. The Gift Aid text includes the extras. For example, a £20 donation with a £5 T-shirt shows £25.00.

If nothing is ticked, the Gift Aid text uses the first Product field where the donor has typed an amount.

### Styling

The field includes its own [stylesheet](public/css/gf-giftaid-field.css), which also works on sites that turn off the Gravity Forms stylesheets. To customise it, set CSS custom properties on the field or a parent element. For example, to style only form 12:

```css
#gform_wrapper_12 {
  --gf-giftaid-background: #f0f9ff;
  --gf-giftaid-padding: 1rem;
  --gf-giftaid-summary-color: #075985;
}
```

The properties work wherever your stylesheet loads. For any other style, use a selector that wins even when your stylesheet loads before the field's. These work in both Gravity Forms themes:

```css
/* The box */
.gform_wrapper .gform_fields .gfield.gfield--type-gift_aid {
  border: 1px solid #075985;
}

/* The description */
.gform_wrapper
  .gform_fields
  .gfield.gfield--type-gift_aid
  .gfield_description:not(.validation_message) {
  font-size: 1rem;
}
```

## Upgrading to 2.0.0

The HTML of the field follows the Gravity Forms markup style. If your theme or scripts use the old names, replace them. The old names no longer exist.

| Before 2.0.0                                | From 2.0.0                                                                                                                                                         |
| ------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `.gift-box-wrapper` and `.gf-giftaid-field` | `.gfield--type-gift_aid` for the box styles and the custom properties, or `.ginput_container_gift_aid` for the element around the logo, donation text and checkbox |
| `.giftaid-logo`                             | `.gfield_gift_aid_logo`                                                                                                                                            |
| `.description`                              | `.gfield_gift_aid_summary`                                                                                                                                         |
| `.gift-box-form-wrapper`                    | `.gfield_gift_aid_choice`                                                                                                                                          |
| `.details-description`                      | `.gfield_description`                                                                                                                                              |
| `#gift-check-<form>-<field>`                | `#input_<form>_<field>_1`, or `#input_<field>_1` in the form editor and entry screen                                                                               |
| `#giftaid_logo_<form>_<field>`              | None, use `.gfield_gift_aid_logo`                                                                                                                                  |

- The checkbox and its label are in a `.gchoice` element, inside `.gfield_gift_aid_choice`. The `.ginput_container_checkbox` and `.gchoice_<field>` classes are removed, and so is the `input_<form>_<field>` ID of the element around the checkbox.
- The field container, `.gfield--type-gift_aid`, is a `fieldset`, not a `div`. It has the background, padding, corner radius and text colour.
- The field label is a visually hidden `legend`, which names the field for screen readers. The logo has empty alt text.
- A description below the checkbox is outside `.ginput_container_gift_aid`, as in other Gravity Forms fields.
- The `selectedPriceField` setting is saved as a list of field IDs when someone changes it, and `data-selected-price-field-id` can hold several IDs, such as `2,3`. Update custom code that expects a single ID.
- To override the box or the description, see [Styling](#styling).
- Forms with legacy markup turned on are not supported.
- The input name and the `--gf-giftaid-*` custom properties are the same.

The saved value of a ticked checkbox is `1`, not `Yes`. An unticked one is still saved as blank. The update changes existing entries the first time that the site loads, so back up the database first.

- The entry list, entry view, printed entries and CSV export show `No` for an unticked checkbox, including in entries from before the form had the field. Emails, merge tags and add-on feeds stay blank.
- Saved filters, conditional logic rules, custom code and webhooks that look for a saved `Yes` need `1`. The `:value` merge tag modifier, including `{all_fields:value}`, also gives `1`. So does a Webhooks feed that sends all fields.
- Integrations that submit the form must send `1`. An old `Yes` is also accepted, and anything else is saved as blank.
- With the Gravity Forms Encrypted Fields plugin, Stripe feeds get `1` instead of `Yes`. So do all add-on feeds if its option to pass decrypted values to add-ons is on.
- Encrypted entries, and entries imported after the update, can still hold `Yes`. They show correctly, but the entry filter does not count them as `Yes`.
- If you go back to 1.x, do not edit entries. It does not tick the checkbox for a saved `1`, so saving the entry removes the declaration.

## Testing

```bash
composer style:check # coding standards
composer test        # integration tests on real WordPress, Gravity Forms and MySQL
```

The integration tests need Gravity Forms and a throwaway MySQL database. The first run downloads WordPress to `WP_CORE_DIR`.

1. Install Gravity Forms with `composer install --working-dir=tests/gravityforms`. Composer asks for a username (a Gravity Forms licence key) and a password (the URL of your site). To use an existing copy of the plugin instead, set `GRAVITYFORMS_PATH` to its directory.
2. Start a database, wait a few seconds until it is ready, and run the tests. The tests empty the database, so never use one that you need.

```bash
docker run --rm -d --name gf-giftaid-field-mysql -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=wordpress_unit_tests -p 127.0.0.1:3308:3306 mysql:8

WP_CORE_DIR=/tmp/gf-giftaid-field-tests WP_DB_HOST=127.0.0.1:3308 WP_DB_USER=root WP_DB_PASSWORD=root WP_SKIP_DB_CREATE=true composer test

docker stop gf-giftaid-field-mysql
```

### Browser tests

The Playwright tests run in Chromium on a [wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) site. They need Docker, Node.js 24 and Gravity Forms, installed as in step 1 above or set with `GRAVITYFORMS_PATH`.

```bash
npm ci --prefix tests/e2e
(cd tests/e2e && npx playwright install --only-shell chromium)

tests/e2e/run.sh
```

- Arguments are passed to Playwright, for example `tests/e2e/run.sh totals`.
- The site uses port 8917. Set `E2E_PORT` to change it, for example to run the tests in several worktrees at once.
- The site is removed afterwards. Set `E2E_KEEP_ENV=1` to keep it, which makes the next run faster.

Pull requests from forks skip the integration and browser tests, as they cannot read the licence key.

## Credits

[Gift Aid Field](https://github.com/ItinerisLtd/gf-giftaid-field) is a [Itineris Limited](https://www.itineris.co.uk/) project created by Igor Tkachenko.

Full list of contributors can be found [here](https://github.com/ItinerisLtd/gf-giftaid-field/graphs/contributors).

## Releasing

Releases are managed by [release-please](https://github.com/googleapis/release-please), so never push tags by hand.

- Pull requests are squash merged, and each title becomes one changelog line. Titles must follow `type(scope): description`, for example `fix(paging): save the declaration between pages`.
- `fix` releases a patch version and `feat` a minor version. Mark a breaking change with `!`, for example `feat(markup)!: rename the wrapper class`.
- `test`, `ci`, `chore`, `style` and `build` changes are left out of the changelog and do not start a release.
- Merging the `chore(release): x.y.z` pull request updates the changelog and version strings, creates the tag and publishes the GitHub release. Packagist picks up the tag.

## License

[Gift Aid Field](https://github.com/ItinerisLtd/gf-giftaid-field) is released under the [MIT License](https://opensource.org/licenses/MIT).
