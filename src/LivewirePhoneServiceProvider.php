<?php

namespace Lianmaymesi\LivewirePhone;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Lianmaymesi\LivewirePhone\Commands\InstallCommand;
use Lianmaymesi\LivewirePhone\Rules\PhoneNumber;

class LivewirePhoneServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/livewire-phone.php', 'livewire-phone');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'livewire-phone');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'livewire-phone');

        Blade::anonymousComponentPath(__DIR__ . '/../resources/views/components', 'livewire-phone');

        $this->publishes([
            __DIR__ . '/../config/livewire-phone.php' => config_path('livewire-phone.php'),
        ], 'livewire-phone-config');

        $this->publishes([
            __DIR__ . '/../lang' => $this->app->langPath('vendor/livewire-phone'),
        ], 'livewire-phone-lang');

        $this->publishes([
            __DIR__ . '/../resources/stubs/vite' => resource_path('vendor/livewire-phone'),
        ], 'livewire-phone-vite');

        $this->publishes([
            __DIR__ . '/../resources/public' => public_path('vendor/livewire-phone'),
        ], 'livewire-phone-assets');

        $this->registerValidationRule();
        $this->commands([
            InstallCommand::class,
        ]);
    }

    protected function registerValidationRule(): void
    {
        Validator::extend('phone_number', function ($attribute, $value, $parameters, $validator) {
            $defaultRegion = $parameters[0] ?? config('livewire-phone.validation.default_region');
            $allowedRegions = array_values(array_filter(array_slice($parameters, 1)));

            return (new PhoneNumber($defaultRegion, $allowedRegions))->passes($attribute, $value);
        });

        Validator::replacer('phone_number', function ($message, $attribute, $rule, $parameters) {
            $regions = array_values(array_filter(array_slice($parameters, 1)));

            if ($regions === []) {
                return trans('livewire-phone::livewire-phone.validation.phone_number', [
                    'attribute' => $attribute,
                ]);
            }

            return trans('livewire-phone::livewire-phone.validation.phone_number_region', [
                'attribute' => $attribute,
                'regions' => implode(', ', $regions),
            ]);
        });
    }
}
