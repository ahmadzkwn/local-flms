<?php

namespace App\Support;

/**
 * Links for WhatsApp / Telegram / Instagram coordination buttons.
 */
class Contact
{
    /**
     * wa.me link. Malaysian numbers written as 01x-xxxx are turned into 601x...
     */
    public static function whatsapp(?string $number, ?string $text = null): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '6' . $digits;
        }

        return 'https://wa.me/' . $digits . ($text ? '?text=' . rawurlencode($text) : '');
    }

    public static function telegram(?string $handle): ?string
    {
        $handle = ltrim(trim((string) $handle), '@');

        return $handle === '' ? null : 'https://t.me/' . rawurlencode($handle);
    }

    public static function instagram(?string $handle): ?string
    {
        $handle = ltrim(trim((string) $handle), '@');

        return $handle === '' ? null : 'https://instagram.com/' . rawurlencode($handle);
    }
}
