# Livewire Phone

`lianmaymesi/livewire-phone` is a Laravel and Livewire-oriented phone input package built on top of `intl-tel-input`.

## Goals

This package is meant to be a Flux-friendly, Livewire-first Laravel wrapper around the full `intl-tel-input` feature set, while also exposing Laravel validation and package publishing ergonomics.

## Install flow

```bash
composer require lianmaymesi/livewire-phone
php artisan livewire-phone:install
```

The install command:

- publishes package config and translations
- publishes Vite source assets into `resources/vendor/livewire-phone`
- runs `npm install intl-tel-input`
- adds the package Vite entries to `vite.config.js`

The generated Vite entry files are:

- `resources/vendor/livewire-phone/livewire-phone.js`
- `resources/vendor/livewire-phone/livewire-phone.css`

Your custom overrides load after the package base files:

- `resources/vendor/livewire-phone/phone.custom.js`
- `resources/vendor/livewire-phone/phone.custom.css`

## Feature coverage

| Feature                                                   | Status              | Notes                                                                                          |
| --------------------------------------------------------- | ------------------- | ---------------------------------------------------------------------------------------------- |
| Auto-select user's current country via IP lookup          | Supported           | Enable `geoip.enabled` and provide `geoip.endpoint` in config.                                 |
| Example placeholder for selected country                  | Supported           | Driven by upstream `autoPlaceholder`.                                                          |
| Type-ahead and keyboard dropdown navigation               | Supported           | Provided by `intl-tel-input` with `countrySearch`.                                             |
| Format as user types                                      | Supported           | Enabled by default and configurable.                                                           |
| Numeric-only input and max valid length cap               | Supported           | Enforced by package JS and upstream `strictMode`.                                              |
| National input converted to international standard number | Supported           | Package syncs formatted output and metadata.                                                   |
| Validation with specific error types                      | Supported           | Laravel rule plus hidden metadata inputs/events for client-side error codes.                   |
| High-resolution flag images                               | Supported           | Bundled through the npm package and Vite asset pipeline.                                       |
| Accessibility via ARIA                                    | Supported           | Upstream behavior preserved; package adds error `aria-describedby`.                            |
| TypeScript type definitions                               | Planned             | Best shipped through a companion npm package, not the PHP package alone.                       |
| CSS variable overrides and dark mode styling              | Supported           | Flux-compatible CSS and override-friendly selectors included.                                  |
| React, Vue, Angular, and Svelte components                | Planned             | These belong in companion JS packages/adapters.                                                |
| 40+ translations, RTL, alternative numerals               | Partially supported | Upstream supports this; Laravel translations are included now, deeper JS i18n is a next phase. |
| Rich init options, methods, events                        | Supported           | Component passes init options and emits `livewire-phone:change`.                               |

## Current package foundation

- Blade component for Livewire forms: `<x-livewire-phone::phone />`
- Package-managed frontend assets
- Laravel validation rule: `new \Lianmaymesi\LivewirePhone\Rules\PhoneNumber()`
- Validator extension: `phone_number`
- Publishable config, language files, and public assets
- Multi-language-ready translation structure
- Flux-compatible field rendering and styles
- Optional geo-IP country lookup
- Hidden country/error/valid/type metadata inputs
- Client event: `livewire-phone:change`

## Example usage

```blade
<x-livewire-phone::phone
    wire:model.live="phone"
    name="phone"
    label="{{ __('Phone') }}"
    initial-country="in"
    only-countries="in"
    value="e164"
    :geo-ip-lookup="true"
/>
```

```php
use Lianmaymesi\LivewirePhone\Rules\PhoneNumber;

Validator::make($data, [
    'phone' => ['required', new PhoneNumber('IN', ['IN'])],
]);
```

## Single vs multiple countries

The `only-countries` and `country-order` props accept either:

- a single ISO2 country code string
- a comma-separated string of ISO2 country codes
- a PHP array of ISO2 country codes

Use a single value when the field should stay locked to one country:

```blade
<x-livewire-phone::phone
    wire:model.live="phone"
    name="phone"
    initial-country="in"
    only-countries="in"
/>
```

You can also pass the single country as an array:

```blade
<x-livewire-phone::phone
    wire:model.live="phone"
    name="phone"
    :only-countries="['in']"
    :country-order="['in']"
/>
```

For multiple allowed countries, pass an array:

```blade
<x-livewire-phone::phone
    wire:model.live="phone"
    name="phone"
    initial-country="us"
    :only-countries="['us', 'ca', 'mx']"
    :country-order="['us', 'ca', 'mx']"
/>
```

If your Livewire or controller data starts as objects, map them to ISO2 strings before passing them in:

```php
$onlyCountries = collect($countries)
    ->pluck('iso2')
    ->map(fn ($country) => strtolower($country))
    ->values()
    ->all();
```

```blade
<x-livewire-phone::phone
    wire:model.live="phone"
    name="phone"
    :only-countries="$onlyCountries"
/>
```

The component expects country codes like `us`, `in`, `gb`, not full country objects.

## Validator extension

```php
'phone' => ['required', 'phone_number:IN,IN']
```

The first parameter is the default parse region. The remaining parameters restrict allowed regions.

## Config highlights

```php
return [
    'initial_country' => 'auto',
    'default_value' => 'e164',
    'options' => [
        'format_as_you_type' => true,
        'strict_mode' => true,
        'country_search' => true,
        'auto_placeholder' => 'polite',
    ],
    'geoip' => [
        'enabled' => true,
        'endpoint' => 'https://ipapi.co/json',
        'country_key' => 'country_code',
    ],
];
```

## Runtime metadata

When the field has a `name`, the package can also submit:

- `phone_country`
- `phone_error`
- `phone_valid`
- `phone_type`

It also dispatches a browser event:

```js
window.addEventListener("livewire-phone:change", (event) => {
    console.log(event.detail);
});
```
