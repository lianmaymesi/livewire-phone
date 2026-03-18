<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Database\Eloquent\Model;
use Lianmaymesi\LivewirePhone\Casts\AsPhoneObject;
use Lianmaymesi\LivewirePhone\Casts\AsPhoneString;
use Lianmaymesi\LivewirePhone\Support\PhoneNormalizer;

it('registers the package config', function () {
    expect(config('livewire-phone.initial_country'))->toBe('us');
});

it('registers the validation rule', function () {
    $validator = validator(
        ['phone' => '+14155552671'],
        ['phone' => ['required', 'phone_number:US,US']]
    );

    expect($validator->passes())->toBeTrue();
});

it('validates normalized object payloads through a single property', function () {
    $validator = validator(
        ['phone' => json_encode([
            'number' => '9944712499',
            'phone_number' => '99447 12499',
            'dial_code' => '+91',
            'country_code' => 'IN',
        ])],
        ['phone' => ['required', 'phone_number:IN,IN']]
    );

    expect($validator->passes())->toBeTrue();
});

it('normalizes mixed phone input into a single canonical object', function () {
    expect(PhoneNormalizer::forObject([
        'phone_number' => '99447 12499',
        'dial_code' => '+91',
        'country_code' => 'IN',
    ], 'significant'))
        ->toBe([
            'number' => '9944712499',
            'phone_number' => '9944712499',
            'dial_code' => '+91',
            'country_code' => 'IN',
        ]);
});

it('casts phone values as normalized string or object', function () {
    $model = new class extends Model
    {
        protected $guarded = [];
    };

    $stringCast = new AsPhoneString('significant', 'IN');
    $objectCast = new AsPhoneObject('e164', 'IN');

    expect($stringCast->set($model, 'phone', '+91 99447 12499', []))->toBe('9944712499');
    expect($objectCast->set($model, 'phone', [
        'phone_number' => '99447-12499',
        'dial_code' => '+91',
    ], []))->toBe('{"number":"+919944712499","phone_number":"9944712499","dial_code":"+91","country_code":"IN"}');
});

it('registers the package views', function () {
    /** @var view-string $viewName */
    $viewName = 'livewire-phone::components.field-wrapper';

    expect(fn () => view($viewName, [
        'slot' => 'content',
    ])->render())->not->toThrow(Throwable::class);
});

it('renders old input and invalid attributes when format is explicit', function () {
    $oldPhone = '{"number":"+919944712499","phone_number":"9944712499","dial_code":"+91","country_code":"IN"}';

    config()->set('livewire-phone.asset_driver', 'public');

    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag([
        'phone' => ['The phone field is required.'],
    ]));

    session()->flash('errors', $errors);

    $html = Blade::render(<<<'BLADE'
        <x-livewire-phone::phone
            name="phone"
            label="Phone"
            format="object"
            :value="$oldPhone"
            :only-countries="['in']"
        />
    BLADE, ['oldPhone' => $oldPhone]);

    expect($html)
        ->toContain('value="' . e($oldPhone) . '"')
        ->toContain('aria-invalid="true"')
        ->toContain('data-invalid')
        ->toContain('The phone field is required.');
});
