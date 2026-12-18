<?php

namespace App\Support;

class WhatsAppHelper
{
    /**
     * Normalisasi nomor HP Indonesia/internasional ke format wa.me (contoh: 62812...).
     */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (! $digits) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Bangun URL wa.me beserta pesan ter-encode.
     */
    public static function buildUrl(?string $phone, string $message): ?string
    {
        $normalized = self::normalizePhone($phone);
        if (! $normalized) {
            return null;
        }

        return 'https://wa.me/' . $normalized . '?text=' . rawurlencode($message);
    }
}
