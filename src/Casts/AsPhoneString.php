<?php

namespace Lianmaymesi\LivewirePhone\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Lianmaymesi\LivewirePhone\Support\PhoneNormalizer;

class AsPhoneString implements CastsAttributes
{
    public function __construct(
        protected string $format = 'e164',
        protected ?string $defaultRegion = null,
    ) {
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return PhoneNormalizer::forString($value, $this->format, $this->defaultRegion);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return PhoneNormalizer::forString($value, $this->format, $this->defaultRegion);
    }
}
