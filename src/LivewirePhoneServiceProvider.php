<?php

namespace Lianmaymesi\LivewirePhone;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Lianmaymesi\LivewirePhone\Commands\InstallCommand;
use Lianmaymesi\LivewirePhone\Rules\PhoneNumber;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class LivewirePhoneServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('livewire-phone')
            ->hasConfigFile('livewire-phone')
            ->hasTranslations()
            ->hasAssets()
            ->hasViews('livewire-phone')
            ->hasCommand(InstallCommand::class);
    }

    public function bootingPackage(): void
    {
        Blade::anonymousComponentPath(__DIR__ . '/../resources/views/components', 'livewire-phone');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/livewire-phone'),
        ], 'livewire-phone-lang');

        $this->publishes([
            __DIR__ . '/../resources/stubs/vite' => resource_path('vendor/livewire-phone'),
        ], 'livewire-phone-vite');
    }

    public function packageBooted(): void
    {
        $this->registerBlazeFallbackDirectives();
        $this->registerValidationRule();
    }

    protected function registerBlazeFallbackDirectives(): void
    {
        if (class_exists(\Livewire\Blaze\Blaze::class)) {
            return;
        }

        Blade::directive('blaze', fn() => '');
        Blade::directive('endunblaze', fn() => '');
        Blade::directive('unblaze', function (?string $expression): string {
            $expression = trim((string) $expression);

            if ($expression === '') {
                return '<?php $scope = []; ?>';
            }

            $scopeExpression = preg_replace('/^\s*scope\s*:\s*/', '', $expression) ?: '[]';

            return "<?php \$scope = {$scopeExpression}; ?>";
        });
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
