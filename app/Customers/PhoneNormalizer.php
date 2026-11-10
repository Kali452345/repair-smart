<?php

namespace App\Customers;

use Illuminate\Validation\ValidationException;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

final class PhoneNormalizer
{
    public function normalize(?string $raw, string $defaultRegion = 'GH'): ?string
    {
        $raw = trim((string) $raw);

        if ($raw === '') {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse($raw, strtoupper($defaultRegion));
        } catch (NumberParseException) {
            throw ValidationException::withMessages([
                'phone' => 'Enter a valid phone number.',
            ]);
        }

        if (! $util->isValidNumber($number)) {
            throw ValidationException::withMessages([
                'phone' => 'Enter a valid phone number.',
            ]);
        }

        return $util->format($number, PhoneNumberFormat::E164);
    }
}
