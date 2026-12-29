<?php

namespace App\Support;

final class PhoneNumberNormalizer
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $value = trim($phone);
        if ($value === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);
        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '234' . substr($digits, 1);
        } elseif (! (str_starts_with($digits, '234') && strlen($digits) === 13)) {
            return null;
        }

        if (! preg_match('/^234[789][01]\d{8}$/', $digits)) {
            return null;
        }

        return '+' . $digits;
    }
}
