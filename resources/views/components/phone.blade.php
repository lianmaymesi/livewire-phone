@blaze

@props([
    'name' => null,
    'label' => null,
    'invalid' => null,
    'variant' => null,
    'placeholder' => null,
    'initialCountry' => config('livewire-phone.initial_country', 'us'),
    'countryOrder' => [],
    'onlyCountries' => [],
    'format' => null,
    'value' => null,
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

    $viewErrors = $errors ?? session('errors', new \Illuminate\Support\ViewErrorBag);
    $hasExplicitFormat = $format !== null;
    $format ??= $value ?: config('livewire-phone.default_value', 'e164');
    $inputValue = $showName && $name
        ? old($name, $hasExplicitFormat ? $value : $attributes->get('value'))
        : ($hasExplicitFormat ? $value : $attributes->get('value'));
    $isInvalid = (bool) ($invalid || ($name && $viewErrors->has($name)));
    $onlyCountries = is_string($onlyCountries) ? array_filter([trim($onlyCountries)]) : $onlyCountries;
    $countryOrder = is_string($countryOrder) ? array_filter(explode(',', $countryOrder)) : $countryOrder;
    $errorMessage = $name ? $viewErrors->first($name) : null;
    $fluxClass = collect(['Flux', 'Flux\\Flux'])
        ->first(fn (string $candidate) => class_exists($candidate) && is_callable([$candidate, 'classes']));
    $usesFlux = $fluxClass !== null
        || view()->exists('flux::components.with-field')
        || view()->exists('flux::with-field');
    $inputId = $name ?: 'livewire-phone-' . uniqid();
    $wireAttr = $attributes->whereStartsWith(['wire:model'])->first();
    $modifier = $attributes->has('wire:model.live')
        ? 'wire:model.live'
        : ($attributes->has('wire:model.blur')
            ? 'wire:model.blur'
            : ($attributes->has('wire:model.lazy')
                ? 'wire:model.lazy'
                : 'wire:model'));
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
    ], static fn ($value) => $value !== null);

    if (is_array($options) && $options !== []) {
        $pluginOptions = array_replace($pluginOptions, $options);
    }

    $fluxClassList = [
        'block w-full flux-phone-wrapper relative group/input',
        ...match ($variant) {
            'borderless' => ['flux-phone-borderless'],
            default => [
                'shadow-xs [&[disabled]]:shadow-none border rounded-lg',
                'bg-white dark:bg-white/10 dark:[&[disabled]]:bg-white/[7%]',
                $isInvalid ? 'border-red-500' : 'border-zinc-200 border-b-zinc-300/80 dark:border-white/10',
            ],
        },
    ];

    $fallbackClassList = [
        'block w-full flux-phone-wrapper lw-phone-wrapper relative group/input',
        $variant === 'borderless' ? 'flux-phone-borderless' : 'shadow-xs border rounded-lg',
        $isInvalid ? 'border-red-500' : 'border-zinc-200',
    ];

    $classes = $usesFlux
        ? ($fluxClass
            ? $fluxClass::classes()->add($fluxClassList)
            : implode(' ', array_filter($fluxClassList)))
        : implode(' ', array_filter($fallbackClassList));
@endphp

@assets
    @if (config('livewire-phone.asset_driver', 'vite') === 'vite')
        @vite([
            config('livewire-phone.vite.css'),
            config('livewire-phone.vite.js'),
        ])
    @else
        <link rel="stylesheet" href="{{ asset('vendor/livewire-phone/livewire-phone.css') }}">
        <script src="{{ asset('vendor/livewire-phone/livewire-phone.js') }}"></script>
    @endif
@endassets

@if ($usesFlux)
    <flux:with-field :$attributes :label="$label">
        <div
            {{ $attributes->class($classes)->except(['wire:model', 'wire:model.live', 'wire:model.blur', 'wire:model.lazy']) }}
            @unblaze(scope: ['isInvalid' => $isInvalid])
            @if ($scope['isInvalid']) aria-invalid="true" data-invalid @endif
            @endunblaze
            data-livewire-phone
            data-flux-phone
            data-flux-control
            data-initial-country="{{ $initialCountry }}"
            data-country-order="{{ implode(',', $countryOrder) }}"
            data-only-countries="{{ implode(',', $onlyCountries) }}"
            data-format="{{ $format }}"
            data-value="{{ $value }}"
            data-locale="{{ $locale }}"
            data-options='@json($pluginOptions)'
            @if ($wireAttr) data-wire-model="{{ $wireAttr }}" data-wire-modifier="{{ $modifier }}" @endif
        >
            <input
                @if ($showName) name="{{ $name }}" @endif
                id="{{ $inputId }}"
                type="tel"
                class="lw-phone-input"
                @if ($inputValue !== null && $inputValue !== '') value="{{ $inputValue }}" @endif
                @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                {{ $attributes->whereStartsWith(['wire:model', 'x-model']) }}
                {{ $attributes->only(['disabled', 'required', 'autofocus', 'autocomplete']) }}
                @unblaze(scope: ['isInvalid' => $isInvalid])
                @if ($scope['isInvalid']) aria-invalid="true" data-invalid @endif
                @endunblaze
                aria-describedby="{{ $errorMessage ? $inputId . '-error' : null }}"
                data-livewire-phone-input
                data-flux-phone-input
            />
        </div>
        @unblaze(scope: ['name' => $name])
        <flux:error :name="$scope['name']" />
        @endunblaze
    </flux:with-field>
@else
    <x-dynamic-component :component="'livewire-phone::field-wrapper'" :attributes="$attributes">
        <div class="lw-phone-field">
            @if ($label)
                <label class="lw-phone-label" @if ($name) for="{{ $name }}" @endif>{{ $label }}</label>
            @endif

            <div
                {{ $attributes->class($classes)->except(['wire:model', 'wire:model.live', 'wire:model.blur', 'wire:model.lazy']) }}
                @unblaze(scope: ['isInvalid' => $isInvalid])
                @if ($scope['isInvalid']) aria-invalid="true" data-invalid @endif
                @endunblaze
                data-livewire-phone
                data-flux-phone
                data-flux-control
                data-initial-country="{{ $initialCountry }}"
                data-country-order="{{ implode(',', $countryOrder) }}"
                data-only-countries="{{ implode(',', $onlyCountries) }}"
                data-format="{{ $format }}"
                data-value="{{ $value }}"
                data-locale="{{ $locale }}"
                data-options='@json($pluginOptions)'
            >
                <input
                    @if ($showName) name="{{ $name }}" @endif
                    id="{{ $inputId }}"
                    type="tel"
                    class="lw-phone-input"
                    @if ($inputValue !== null && $inputValue !== '') value="{{ $inputValue }}" @endif
                    @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                    {{ $attributes->whereStartsWith(['wire:model', 'x-model']) }}
                    {{ $attributes->only(['disabled', 'required', 'autofocus', 'autocomplete']) }}
                    @unblaze(scope: ['isInvalid' => $isInvalid])
                    @if ($scope['isInvalid']) aria-invalid="true" data-invalid @endif
                    @endunblaze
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
