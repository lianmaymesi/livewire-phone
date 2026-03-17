@props([
    'name' => null,
    'label' => null,
    'invalid' => null,
    'variant' => null,
    'placeholder' => null,
    'initialCountry' => config('livewire-phone.initial_country', 'us'),
    'countryOrder' => [],
    'onlyCountries' => [],
    'value' => config('livewire-phone.default_value', 'e164'),
    'locale' => config('livewire-phone.locale', app()->getLocale()),
    'options' => [],
    'autoPlaceholder' => config('livewire-phone.options.auto_placeholder', 'polite'),
    'countrySearch' => config('livewire-phone.options.country_search', true),
    'allowDropdown' => config('livewire-phone.options.allow_dropdown', true),
    'fixDropdownWidth' => config('livewire-phone.options.fix_dropdown_width', true),
    'formatAsYouType' => config('livewire-phone.options.format_as_you_type', true),
    'formatOnDisplay' => config('livewire-phone.options.format_on_display', true),
    'showFlags' => config('livewire-phone.options.show_flags', true),
    'strictMode' => config('livewire-phone.options.strict_mode', true),
    'useFullscreenPopup' => config('livewire-phone.options.use_fullscreen_popup', true),
    'nationalMode' => config('livewire-phone.options.national_mode', false),
    'separateDialCode' => config('livewire-phone.options.separate_dial_code', false),
    'allowPhonewords' => config('livewire-phone.options.allow_phonewords', false),
    'allowNumberExtensions' => config('livewire-phone.options.allow_number_extensions', false),
    'geoIpLookup' => config('livewire-phone.geoip.enabled', false),
])

@php
    $showName = isset($name);

    if (! isset($name)) {
        $name = $attributes->whereStartsWith('wire:model')->first();
    }

    $invalid ??= $name && $errors->has($name);
    $onlyCountries = is_string($onlyCountries) ? array_filter([trim($onlyCountries)]) : $onlyCountries;
    $countryOrder = is_string($countryOrder) ? array_filter(explode(',', $countryOrder)) : $countryOrder;
    $errorMessage = $name ? $errors->first($name) : null;
    $usesFlux = class_exists('Flux') && method_exists('Flux', 'classes');
    $inputId = $name ?: 'livewire-phone-' . uniqid();
    $pluginOptions = array_filter([
        'allowDropdown' => $allowDropdown,
        'countrySearch' => $countrySearch,
        'fixDropdownWidth' => $fixDropdownWidth,
        'formatAsYouType' => $formatAsYouType,
        'formatOnDisplay' => $formatOnDisplay,
        'showFlags' => $showFlags,
        'strictMode' => $strictMode,
        'useFullscreenPopup' => $useFullscreenPopup,
        'nationalMode' => $nationalMode,
        'separateDialCode' => $separateDialCode,
        'allowPhonewords' => $allowPhonewords,
        'allowNumberExtensions' => $allowNumberExtensions,
        'autoPlaceholder' => $autoPlaceholder,
        'geoIpLookup' => $geoIpLookup ? [
            'endpoint' => config('livewire-phone.geoip.endpoint'),
            'countryKey' => config('livewire-phone.geoip.country_key', 'country_code'),
            'headers' => config('livewire-phone.geoip.headers', []),
        ] : null,
        'locale' => $locale,
        'rtl' => config('livewire-phone.rtl', false),
        'hiddenInputs' => config('livewire-phone.hidden_inputs', []),
    ], static fn ($value) => $value !== null);

    if (is_array($options) && $options !== []) {
        $pluginOptions = array_replace($pluginOptions, $options);
    }

    $classes = $usesFlux
        ? Flux::classes()
            ->add('block w-full flux-phone-wrapper lw-phone-wrapper relative group/input')
            ->add(
                match ($variant) {
                    'borderless' => ['flux-phone-borderless'],
                    default => [
                        'shadow-xs [&[disabled]]:shadow-none border rounded-lg',
                        'bg-white dark:bg-white/10 dark:[&[disabled]]:bg-white/[7%]',
                        $invalid ? 'border-red-500' : 'border-zinc-200 border-b-zinc-300/80 dark:border-white/10',
                    ],
                },
            )
        : implode(' ', array_filter([
            'block w-full flux-phone-wrapper lw-phone-wrapper relative group/input',
            $variant === 'borderless' ? 'flux-phone-borderless' : 'shadow-xs border rounded-lg',
            $invalid ? 'border-red-500' : 'border-zinc-200',
        ]));

    $fieldWrapper = $usesFlux ? 'flux::with-field' : 'livewire-phone::field-wrapper';
@endphp

@once
    @if (config('livewire-phone.asset_driver', 'vite') === 'vite')
        @vite([
            config('livewire-phone.vite.css'),
            config('livewire-phone.vite.js'),
        ])
    @else
        <link rel="stylesheet" href="{{ asset('vendor/livewire-phone/livewire-phone.css') }}">
        <script src="{{ asset('vendor/livewire-phone/livewire-phone.js') }}"></script>
    @endif
@endonce

@if ($usesFlux)
    <x-dynamic-component :component="$fieldWrapper" :attributes="$attributes" :label="$label">
        <div
            {{ $attributes->class($classes)->except(['wire:model', 'wire:model.live', 'wire:model.blur', 'wire:model.lazy']) }}
            data-livewire-phone
            data-flux-phone
            data-flux-control
            data-initial-country="{{ $initialCountry }}"
            data-country-order="{{ implode(',', $countryOrder) }}"
            data-only-countries="{{ implode(',', $onlyCountries) }}"
            data-value="{{ $value }}"
            data-locale="{{ $locale }}"
            data-options='@json($pluginOptions)'
        >
            <input
                @if ($showName) name="{{ $name }}" @endif
                id="{{ $inputId }}"
                type="tel"
                class="lw-phone-input"
                @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                {{ $attributes->whereStartsWith(['wire:model', 'x-model']) }}
                {{ $attributes->only(['disabled', 'required', 'autofocus', 'autocomplete']) }}
                @if ($invalid) aria-invalid="true" @endif
                aria-describedby="{{ $errorMessage ? $inputId . '-error' : null }}"
                data-livewire-phone-input
                data-flux-phone-input
            />
        </div>
    </x-dynamic-component>
@else
    <x-dynamic-component :component="$fieldWrapper" :attributes="$attributes">
        <div class="lw-phone-field">
            @if ($label)
                <label class="lw-phone-label" @if ($name) for="{{ $name }}" @endif>{{ $label }}</label>
            @endif

            <div
                {{ $attributes->class($classes)->except(['wire:model', 'wire:model.live', 'wire:model.blur', 'wire:model.lazy']) }}
                data-livewire-phone
                data-flux-phone
                data-flux-control
                data-initial-country="{{ $initialCountry }}"
                data-country-order="{{ implode(',', $countryOrder) }}"
                data-only-countries="{{ implode(',', $onlyCountries) }}"
                data-value="{{ $value }}"
                data-locale="{{ $locale }}"
                data-options='@json($pluginOptions)'
            >
                <input
                    @if ($showName) name="{{ $name }}" @endif
                    id="{{ $inputId }}"
                    type="tel"
                    class="lw-phone-input"
                    @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                    {{ $attributes->whereStartsWith(['wire:model', 'x-model']) }}
                    {{ $attributes->only(['disabled', 'required', 'autofocus', 'autocomplete']) }}
                    @if ($invalid) aria-invalid="true" @endif
                    aria-describedby="{{ $errorMessage ? $inputId . '-error' : null }}"
                    data-livewire-phone-input
                    data-flux-phone-input
                />
            </div>

            @if ($errorMessage)
                <div id="{{ $inputId }}-error" class="lw-phone-error">{{ $errorMessage }}</div>
            @endif
        </div>
    </x-dynamic-component>
@endif
