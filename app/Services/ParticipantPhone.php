<?php

namespace App\Services;

class ParticipantPhone
{
    public static function normalize(?string $phone): ?string
    {
        $phone = trim($phone ?? '');
        if (!preg_match('/\A\+?[0-9 ()\x2E-]+\z/', $phone)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);
        $brazilianMobile = '[1-9][0-9]9[0-9]{8}';
        if (!str_starts_with($phone, '+') && preg_match('/\A'.$brazilianMobile.'\z/', $digits)) {
            return '55'.$digits;
        }
        if (str_starts_with($digits, '55') && preg_match('/\A55'.$brazilianMobile.'\z/', $digits)) {
            return $digits;
        }

        return str_starts_with($phone, '+') && !str_starts_with($digits, '55') && preg_match('/\A[1-9][0-9]{7,14}\z/', $digits)
            ? $digits
            : null;
    }

    public static function hash(string $phone): string
    {
        return hash_hmac('sha256', 'participant-phone:'.$phone, config('app.key'));
    }

    public static function lookupHash(?string $value): ?string
    {
        $phone = self::normalize($value);

        return $phone === null ? null : self::hash($phone);
    }
}
