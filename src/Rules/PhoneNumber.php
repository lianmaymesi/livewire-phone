<?php

namespace Lianmaymesi\LivewirePhone\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;

class PhoneNumber implements ValidationRule
{
    public function __construct(
        protected ?string $defaultRegion = null,
        protected array $allowedRegions = [],
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->passes($attribute, $value)) {
            $key = $this->allowedRegions === []
                ? 'livewire-phone::livewire-phone.validation.phone_number'
                : 'livewire-phone::livewire-phone.validation.phone_number_region';

            $fail(trans($key, [
                'attribute' => $attribute,
                'regions' => implode(', ', $this->allowedRegions),
            ]));
        }
    }

    public function passes(string $attribute, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (! is_string($value)) {
            return false;
        }

        $phoneUtil = PhoneNumberUtil::getInstance();

        try {
            $phoneNumber = $phoneUtil->parse($value, $this->defaultRegion);
        } catch (NumberParseException) {
            return false;
        }

        if (! $phoneUtil->isValidNumber($phoneNumber)) {
            return false;
        }

        if ($this->allowedRegions === []) {
            return true;
        }

        $region = $phoneUtil->getRegionCodeForNumber($phoneNumber);

        return in_array($region, $this->allowedRegions, true);
    }
}
