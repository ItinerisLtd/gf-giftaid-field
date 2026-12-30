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
- [Credits](#credits)
- [Releasing](#releasing)
- [License](#license)

<!-- END doctoc generated TOC please keep comment here to allow auto update -->

## Minimum Requirements

- PHP v8.1
- WordPress v6.2
- Gravity Forms v2.7

## Installation

```bash
composer require itinerisltd/gf-giftaid-field
```

The field includes its own [stylesheet](public/css/gf-giftaid-field.css). To customise it, set CSS custom properties on the field or a parent element. For example, to style only form 12:

```css
#gform_wrapper_12 {
  --gf-giftaid-background: #f0f9ff;
  --gf-giftaid-padding: 1rem;
  --gf-giftaid-summary-color: #075985;
}
```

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
