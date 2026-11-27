<?php

namespace App\Support;

use App\User;

/**
 * TrueBulk SMS OTP templates are India-only (international sends are blacklisted).
 */
class OtpSms
{
    /**
     * Whether SMS OTP may be sent for this mobile / user.
     */
    public static function canSend(?string $mobile, $user = null): bool
    {
        if ($user !== null) {
            $country = strtolower(trim((string) ($user->country ?? '')));
            if ($country !== '' && ! in_array($country, ['india', 'in', 'ind'], true)) {
                return false;
            }
        }

        return self::isIndianMobile($mobile);
    }

    /**
     * Indian mobile: 10 digits starting 6–9, optionally with leading 0 / 91 / +91.
     */
    public static function isIndianMobile(?string $mobile): bool
    {
        $digits = preg_replace('/\D+/', '', (string) $mobile);
        if ($digits === null || $digits === '') {
            return false;
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return (bool) preg_match('/^[6-9]\d{9}$/', $digits);
    }

    /**
     * Send OTP SMS only for Indian numbers. Returns true if the HTTP call was made.
     */
    public static function send(string $url, ?string $mobile = null, $user = null): bool
    {
        if (! self::canSend($mobile, $user instanceof User ? $user : null)) {
            return false;
        }

        try {
            @file_get_contents($url);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        return true;
    }
}
