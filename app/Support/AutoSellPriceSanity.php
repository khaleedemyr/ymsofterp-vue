<?php

namespace App\Support;

/**
 * Lindungi harga jual auto dari MAC/serial yang tercemar.
 * Jika kandidat jauh di atas harga jangkar (FO / FGR+markup), pakai jangkar.
 */
final class AutoSellPriceSanity
{
    /** Kandidat dianggap meledak jika > jangkar × rasio ini. */
    public const MAX_RATIO = 2.0;

    public static function isInflated(float $candidate, ?float $anchor): bool
    {
        if ($candidate <= 0) {
            return false;
        }
        if ($anchor === null || $anchor <= 0) {
            return false;
        }

        return $candidate > ($anchor * self::MAX_RATIO);
    }

    /**
     * Kembalikan harga aman (sudah dibulatkan ke ratusan jika jatuh ke jangkar).
     */
    public static function sanitize(float $candidate, ?float $anchor): float
    {
        if ($candidate <= 0) {
            return 0.0;
        }
        if (! self::isInflated($candidate, $anchor)) {
            return $candidate;
        }

        return FloorOrderItemPriceResolver::roundUpToHundred((float) $anchor);
    }
}
