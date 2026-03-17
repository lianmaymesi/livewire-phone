<?php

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

it('registers the package views', function () {
    /** @var view-string $viewName */
    $viewName = 'livewire-phone::components.field-wrapper';

    expect(fn () => view($viewName, [
        'slot' => 'content',
    ])->render())->not->toThrow(Throwable::class);
});
