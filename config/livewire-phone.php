<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Asset Driver
    |--------------------------------------------------------------------------
    |
    | Choose how the package frontend assets should be loaded. Use "vite"
    | when the host application publishes and builds the package assets with
    | Vite. Use "public" when serving the distributed files directly. If you 
    | use public please remove the phone.css & phone.js from your vite.config.js
    |
    | Supported: "vite", "public"
    |
    */
    'asset_driver' => 'vite',

    /*
    |--------------------------------------------------------------------------
    | Initial Country
    |--------------------------------------------------------------------------
    |
    | Set the default selected country using an ISO2 code such as "us", "in",
    | or "gb". You may also use "auto" when GeoIP lookup is enabled.
    |
    | Refer: https://en.wikipedia.org/wiki/ISO_3166-2
    |
    */
    'initial_country' => 'us',

    /*
    |--------------------------------------------------------------------------
    | Default Value Format
    |--------------------------------------------------------------------------
    |
    | This controls the default payload format returned by the phone field.
    | String modes return a single normalized string. Object modes return a
    | single JSON object string with number, phone_number, dial_code, and
    | country_code.
    |
    | String: "e164", "national", "significant"
    | Object: "object", "object:e164", "object:national", "object:significant"
    |
    */
    'default_value' => 'e164',

    /*
    |--------------------------------------------------------------------------
    | Locale
    |--------------------------------------------------------------------------
    |
    | The locale passed into intl-tel-input for translations and localized
    | country names.
    |
    | Example: "en", "hi", "fr"
    |
    */
    'locale' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Right-To-Left Support
    |--------------------------------------------------------------------------
    |
    | Enable this when your application layout uses RTL direction.
    |
    */
    'rtl' => false,

    'vite' => [
        /*
        |--------------------------------------------------------------------------
        | Published Vite CSS Entry
        |--------------------------------------------------------------------------
        |
        | The CSS entry file published into the host application.
        |
        */
        'css' => 'resources/vendor/livewire-phone/livewire-phone.css',

        /*
        |--------------------------------------------------------------------------
        | Published Vite JS Entry
        |--------------------------------------------------------------------------
        |
        | The JavaScript entry file published into the host application.
        |
        */
        'js' => 'resources/vendor/livewire-phone/livewire-phone.js',
    ],

    /*
    |--------------------------------------------------------------------------
    | Frontend Options
    |--------------------------------------------------------------------------
    |
    | These options are forwarded to the phone input runtime. They control the
    | dropdown, formatting, placeholder behavior, and typing restrictions.
    |
    */
    'options' => [
        // Show or hide the country dropdown trigger.
        'allow_dropdown' => true,

        // Enable search inside the country dropdown.
        'country_search' => true,

        // Keep the dropdown width aligned with the input width.
        'fix_dropdown_width' => true,

        // Format the visible input as the user types.
        'format_as_you_type' => true,

        // Format any existing value when the component is initialized.
        'format_on_display' => true,

        // Show country flags in the input and dropdown.
        'show_flags' => true,

        // Restrict typing to phone-like characters and valid lengths.
        'strict_mode' => true,

        // Use fullscreen country picker on supported smaller screens.
        'use_fullscreen_popup' => true,

        // Placeholder behavior: "off", "polite", or "aggressive".
        'auto_placeholder' => 'polite',

        // Example number type, such as "MOBILE" or "FIXED_LINE".
        'placeholder_number_type' => 'MOBILE',

        // Treat entered numbers as national by default.
        'national_mode' => false,

        // Display the dial code separately from the typed value.
        'separate_dial_code' => false,

        // Allow phonewords such as 1-800-FLOWERS.
        'allow_phonewords' => false,

        // Allow extension suffixes when supported by the runtime.
        'allow_number_extensions' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | GeoIP Lookup
    |--------------------------------------------------------------------------
    |
    | Use these options when "initial_country" is set to "auto". The endpoint
    | should return a country code that matches the configured JSON key.
    |
    */
    'geoip' => [
        // Enable or disable GeoIP country detection.
        'enabled' => false,

        // GeoIP endpoint returning a JSON response.
        'endpoint' => null,

        // JSON key containing the ISO2 country code.
        'country_key' => 'country_code',

        // Optional request headers for the GeoIP endpoint.
        'headers' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Validation Defaults
    |--------------------------------------------------------------------------
    |
    | These values are used by the provided phone validation rule when you do
    | not pass an explicit default region or allowed region list.
    |
    */
    'validation' => [
        // Fallback parse region, for example: "US", "IN", "GB".
        'default_region' => null,

        // Restrict valid numbers to these ISO region codes. Empty = allow all.
        'allowed_regions' => [],
    ],
];
