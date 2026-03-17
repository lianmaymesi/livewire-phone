<?php

namespace Lianmaymesi\LivewirePhone\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Lianmaymesi\LivewirePhone\Support\PhoneNormalizer;

class AsPhoneObject implements CastsAttributes
{
    public function __construct(
        protected string $format = 'e164',
        protected ?string $defaultRegion = null,
    ) {
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        return PhoneNormalizer::forObject($value, $this->format, $this->defaultRegion);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        $normalized = PhoneNormalizer::forObject($value, $this->format, $this->defaultRegion);

        return $normalized ? json_encode($normalized, JSON_UNESCAPED_UNICODE) : null;
    }
}
