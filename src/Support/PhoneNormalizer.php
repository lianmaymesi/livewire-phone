<?php

namespace Lianmaymesi\LivewirePhone\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

class PhoneNormalizer
{
    public static function normalize(mixed $value, ?string $defaultRegion = null): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $payload = self::extractPayload($value);
        if ($payload === null) {
            return null;
        }

        $phoneUtil = PhoneNumberUtil::getInstance();
        $region = self::extractRegion($payload, $defaultRegion);
        $candidate = self::buildCandidateNumber($payload);

        if ($candidate === null || $candidate === '') {
            return null;
        }

        try {
            $phoneNumber = $phoneUtil->parse($candidate, $region);
        } catch (NumberParseException) {
            return null;
        }

        if (! $phoneUtil->isValidNumber($phoneNumber)) {
            return null;
        }

        $resolvedRegion = strtoupper((string) $phoneUtil->getRegionCodeForNumber($phoneNumber));
        $e164 = $phoneUtil->format($phoneNumber, PhoneNumberFormat::E164);
        $national = preg_replace(
            '/\D+/',
            '',
            $phoneUtil->format($phoneNumber, PhoneNumberFormat::NATIONAL),
        ) ?: '';
        $phoneNumberDigits = $phoneUtil->getNationalSignificantNumber($phoneNumber);
        $countryCode = '+' . $phoneNumber->getCountryCode();

        return [
            'number' => $e164,
            'phone_number' => $phoneNumberDigits,
            'national_number' => $national,
            'dial_code' => $countryCode,
            'country_code' => $resolvedRegion,
        ];
    }

    public static function forString(
        mixed $value,
        string $format = 'e164',
        ?string $defaultRegion = null,
    ): ?string {
        $normalized = self::normalize($value, $defaultRegion);

        if ($normalized === null) {
            return null;
        }

        return match ($format) {
            'significant' => $normalized['phone_number'],
            'national' => $normalized['national_number'],
            default => $normalized['number'],
        };
    }

    public static function forObject(
        mixed $value,
        string $format = 'e164',
        ?string $defaultRegion = null,
    ): ?array {
        $normalized = self::normalize($value, $defaultRegion);

        if ($normalized === null) {
            return null;
        }

        return [
            'number' => self::forString($value, $format, $defaultRegion),
            'phone_number' => $normalized['phone_number'],
            'dial_code' => $normalized['dial_code'],
            'country_code' => $normalized['country_code'],
        ];
    }

    protected static function extractPayload(mixed $value): ?array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $decoded = json_decode($trimmed, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        return ['number' => $trimmed];
    }

    protected static function extractRegion(array $payload, ?string $defaultRegion): ?string
    {
        $country = $payload['country_code'] ?? $payload['country'] ?? null;

        if (is_string($country) && strlen(trim($country)) === 2) {
            return strtoupper(trim($country));
        }

        return $defaultRegion ? strtoupper($defaultRegion) : null;
    }

    protected static function buildCandidateNumber(array $payload): ?string
    {
        $number = $payload['number'] ?? null;
        if (is_string($number) && trim($number) !== '') {
            return trim($number);
        }

        $phoneNumber = preg_replace('/\D+/', '', (string) ($payload['phone_number'] ?? ''));
        $dialCode = preg_replace('/(?!^\+)\D+/', '', (string) ($payload['dial_code'] ?? ''));

        if ($phoneNumber === '') {
            return null;
        }

        if ($dialCode !== '') {
            $dialCode = str_starts_with($dialCode, '+') ? $dialCode : '+' . $dialCode;

            return $dialCode . $phoneNumber;
        }

        return $phoneNumber;
    }
}
