<?php

return [
    'asset_driver' => 'vite',

    'initial_country' => 'us',
    'default_value' => 'e164',
    'locale' => 'en',
    'rtl' => false,

    'vite' => [
        'css' => 'resources/vendor/livewire-phone/livewire-phone.css',
        'js' => 'resources/vendor/livewire-phone/livewire-phone.js',
    ],

    'options' => [
        'allow_dropdown' => true,
        'country_search' => true,
        'fix_dropdown_width' => true,
        'format_as_you_type' => true,
        'format_on_display' => true,
        'show_flags' => true,
        'strict_mode' => true,
        'use_fullscreen_popup' => true,
        'auto_placeholder' => 'polite',
        'placeholder_number_type' => 'MOBILE',
        'national_mode' => false,
        'separate_dial_code' => false,
        'allow_phonewords' => false,
        'allow_number_extensions' => false,
    ],

    'geoip' => [
        'enabled' => false,
        'endpoint' => null,
        'country_key' => 'country_code',
        'headers' => [],
    ],

    'hidden_inputs' => [
        'country' => true,
        'error' => true,
        'valid' => true,
        'type' => false,
    ],

    'validation' => [
        'default_region' => null,
        'allowed_regions' => [],
    ],
];
