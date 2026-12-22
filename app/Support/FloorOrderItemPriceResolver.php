<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Harga jual RO per satuan pesanan standar.
 * item_prices menyimpan harga per satuan large; mode auto = Food GR pusat +12%.
 *
 * Default order unit = medium. Item yang di-repack di HO memakai medium Repack,
 * karena outlet memesan hasil repack, bukan Pack utuh dari vendor.
 */
final class FloorOrderItemPriceResolver
{
    public static function resolveMediumUnitPrice(
        int $itemId,
        ?int $regionId = null,
        ?string $outletId = null,
        ?object $itemMaster = null,
    ): float {
        $item = $itemMaster ?? DB::table('items')->where('id', $itemId)->first();
        if (! $item) {
            return 0.0;
        }

        $priceRow = self::resolvePriceRow($itemId, $regionId, $outletId);
        $priceLarge = self::resolvePriceLarge($itemId, $priceRow);

        return self::roundUpToHundred(self::largeToMediumPrice($priceLarge, $item));
    }

    /**
     * Unit yang dipakai baris RO non-supplier + harga search FO.
     *
     * @param  array<int,string>|null  $unitNameById
     */
    public static function floorOrderUnitName(object $item, ?array $unitNameById = null): string
    {
        $smallId = $item->small_unit_id ?? null;
        $mediumId = $item->medium_unit_id ?? null;
        $largeId = $item->large_unit_id ?? null;

        if ($unitNameById === null) {
            $ids = array_values(array_filter([$smallId, $mediumId, $largeId]));
            $unitNameById = $ids === []
                ? []
                : DB::table('units')->whereIn('id', $ids)->pluck('name', 'id')->all();
        }

        $mediumName = trim((string) ($unitNameById[$mediumId] ?? ''));
        $largeName = trim((string) ($unitNameById[$largeId] ?? ''));

        // Medium adalah satuan pesan outlet, termasuk Repack hasil olahan HO.
        if ($mediumName !== '') {
            return $mediumName;
        }

        return $largeName !== '' ? $largeName : '';
    }

    /**
     * Ubah qty dari satuan lama ke satuan pesanan RO, supaya 1 Pack tidak terbaca sebagai 1 Repack.
     *
     * @param  array<int,string>|null  $unitNameById
     */
    public static function convertQtyToUnit(
        float $qty,
        ?string $fromUnit,
        ?string $toUnit,
        object $item,
        ?array $unitNameById = null,
    ): float {
        $from = trim((string) $fromUnit);
        $to = trim((string) $toUnit);
        if ($qty == 0.0 || $from === '' || $to === '' || strcasecmp($from, $to) === 0) {
            return $qty;
        }

        $fromSmall = self::qtyToSmall($qty, $from, $item, $unitNameById);
        $toTier = self::detectUnitTier($item, $to, $unitNameById);
        $smallConv = (float) ($item->small_conversion_qty ?? 1) ?: 1;
        $mediumConv = (float) ($item->medium_conversion_qty ?? 1) ?: 1;

        $converted = match ($toTier) {
            'small' => $fromSmall,
            'large' => $fromSmall / ($smallConv * $mediumConv),
            default => $fromSmall / $smallConv,
        };

        return round($converted, 4);
    }

    /** @param  array<int,string>|null  $unitNameById */
    private static function qtyToSmall(float $qty, string $unitName, object $item, ?array $unitNameById): float
    {
        $tier = self::detectUnitTier($item, $unitName, $unitNameById);
        $smallConv = (float) ($item->small_conversion_qty ?? 1) ?: 1;
        $mediumConv = (float) ($item->medium_conversion_qty ?? 1) ?: 1;

        return match ($tier) {
            'small' => $qty,
            'large' => $qty * $smallConv * $mediumConv,
            default => $qty * $smallConv,
        };
    }

    /**
     * Harga RO untuk unit hasil floorOrderUnitName (bukan selalu medium mentah).
     *
     * @param  array<int,string>|null  $unitNameById
     */
    public static function resolveFloorOrderUnitPrice(
        int $itemId,
        ?int $regionId = null,
        ?string $outletId = null,
        ?object $itemMaster = null,
        ?array $unitNameById = null,
    ): float {
        $item = $itemMaster ?? DB::table('items')->where('id', $itemId)->first();
        if (! $item) {
            return 0.0;
        }

        $unitName = self::floorOrderUnitName($item, $unitNameById);
        if ($unitName === '') {
            return self::resolveMediumUnitPrice($itemId, $regionId, $outletId, $item);
        }

        return self::resolveLineUnitPrice($itemId, $unitName, $regionId, $outletId, $item);
    }

    /**
     * Harga jual per satuan baris FO (small / medium / large) dari item_prices (large).
     */
    public static function resolveLineUnitPrice(
        int $itemId,
        ?string $unitName,
        ?int $regionId = null,
        ?string $outletId = null,
        ?object $itemMaster = null,
    ): float {
        $item = $itemMaster ?? DB::table('items')->where('id', $itemId)->first();
        if (! $item) {
            return 0.0;
        }

        $priceRow = self::resolvePriceRow($itemId, $regionId, $outletId);
        $priceLarge = self::resolvePriceLarge($itemId, $priceRow);
        if ($priceLarge <= 0) {
            return 0.0;
        }

        $tier = self::detectUnitTier($item, $unitName);

        return match ($tier) {
            'large' => self::roundUpToHundred($priceLarge),
            'small' => self::roundUpToHundred(self::largeToSmallPrice($priceLarge, $item)),
            default => self::roundUpToHundred(self::largeToMediumPrice($priceLarge, $item)),
        };
    }

    /** @return 'small'|'medium'|'large' */
    public static function detectUnitTier(object $item, ?string $unitName, ?array $unitNameById = null): string
    {
        $normalized = strtolower(trim((string) $unitName));
        if ($normalized === '') {
            return 'medium';
        }

        $smallId = $item->small_unit_id ?? null;
        $mediumId = $item->medium_unit_id ?? null;
        $largeId = $item->large_unit_id ?? null;

        // FO pesan per satuan medium; cek medium sebelum small. Jika small & medium sama
        // (master data duplikat), hindari tier small agar konversi tidak pakai small_conversion_qty.
        $unitIds = array_filter([
            'medium' => $mediumId,
            'small' => ($smallId && $smallId !== $mediumId) ? $smallId : null,
            'large' => $largeId,
        ]);

        if ($unitIds !== []) {
            if ($unitNameById === null) {
                $unitNameById = DB::table('units')->whereIn('id', array_values($unitIds))->pluck('name', 'id')->all();
            }
            foreach ($unitIds as $tier => $unitId) {
                $name = strtolower(trim((string) ($unitNameById[$unitId] ?? '')));
                if ($name !== '' && $name === $normalized) {
                    return $tier;
                }
            }
        }

        return 'medium';
    }

    public static function largeToSmallPrice(float $priceLarge, object $item): float
    {
        if ($priceLarge <= 0) {
            return 0.0;
        }

        $mediumConv = (float) ($item->medium_conversion_qty ?? 1) ?: 1;
        $smallConv = (float) ($item->small_conversion_qty ?? 1) ?: 1;
        $divisor = $mediumConv * $smallConv;
        if ($divisor <= 0) {
            return 0.0;
        }

        return round($priceLarge / $divisor, 2);
    }

    public static function resolvePriceRow(int $itemId, ?int $regionId, ?string $outletId): ?object
    {
        if ($outletId && ! $regionId) {
            $regionId = DB::table('tbl_data_outlet')->where('id_outlet', $outletId)->value('region_id');
            $regionId = $regionId ? (int) $regionId : null;
        }

        $rows = DB::table('item_prices')
            ->where('item_id', $itemId)
            ->where(function ($q) use ($regionId, $outletId) {
                $q->where('availability_price_type', 'all');
                if ($regionId) {
                    $q->orWhere(function ($q2) use ($regionId) {
                        $q2->where('availability_price_type', 'region')->where('region_id', $regionId);
                    });
                }
                if ($outletId) {
                    $q->orWhere(function ($q2) use ($outletId) {
                        $q2->where('availability_price_type', 'outlet')->where('outlet_id', $outletId);
                    });
                }
            })
            ->orderByDesc('id')
            ->get();

        $pick = static function (string $type, ?int $region = null, ?string $outlet = null, bool $pricedOnly = true) use ($rows): ?object {
            return $rows->first(function ($row) use ($type, $region, $outlet, $pricedOnly) {
                if (($row->availability_price_type ?? '') !== $type) {
                    return false;
                }
                if ($type === 'region' && (int) ($row->region_id ?? 0) !== (int) $region) {
                    return false;
                }
                if ($type === 'outlet' && (string) ($row->outlet_id ?? '') !== (string) $outlet) {
                    return false;
                }
                if ($pricedOnly && (float) ($row->price ?? 0) <= 0) {
                    return false;
                }

                return true;
            });
        };

        return $pick('outlet', null, $outletId)
            ?? $pick('region', $regionId, null)
            ?? $pick('all')
            ?? $pick('outlet', null, $outletId, false)
            ?? $pick('region', $regionId, null, false)
            ?? $pick('all', null, null, false);
    }

    public static function resolvePriceLarge(int $itemId, ?object $priceRow): float
    {
        $mode = 'manual';
        if ($priceRow && Schema::hasColumn('item_prices', 'pricing_mode')) {
            $mode = ($priceRow->pricing_mode === 'auto') ? 'auto' : 'manual';
        }

        if ($mode === 'auto') {
            $computed = FoodGrLastPurchaseForItem::suggestedSellingPrice($itemId);
            if ($computed !== null && $computed > 0) {
                return (float) $computed;
            }
        }

        if ($priceRow && (float) $priceRow->price > 0) {
            return (float) $priceRow->price;
        }

        $fallback = FoodGrLastPurchaseForItem::suggestedSellingPrice($itemId);

        return $fallback ? (float) $fallback : 0.0;
    }

    public static function largeToMediumPrice(float $priceLarge, object $item): float
    {
        if ($priceLarge <= 0) {
            return 0.0;
        }

        $mediumConv = (float) ($item->medium_conversion_qty ?? 1) ?: 1;

        return round($priceLarge / $mediumConv, 2);
    }

    public static function roundUpToHundred(float $price): float
    {
        if ($price <= 0) {
            return 0.0;
        }

        return (float) (ceil($price / 100) * 100);
    }

    /**
     * Harga aman untuk baris FO non-supplier: unit pesanan standar + guard UoM.
     * Tidak pernah memakai harga client mentah.
     *
     * @param  array<int,string>|null  $unitNameById
     */
    public static function sanitizeNonSupplierLinePrice(
        int $itemId,
        ?string $unitName,
        ?int $regionId = null,
        ?string $outletId = null,
        ?object $itemMaster = null,
        ?array $unitNameById = null,
        float $clientPrice = 0.0,
    ): float {
        $item = $itemMaster ?? DB::table('items')->where('id', $itemId)->first();
        if (! $item) {
            return 0.0;
        }

        $orderUnit = self::floorOrderUnitName($item, $unitNameById);
        // RO Utama/Tambahan/Khusus: kunci ke unit pesanan standar (medium, termasuk Repack).
        // Abaikan label unit client yang salah.
        $price = self::resolveFloorOrderUnitPrice($itemId, $regionId, $outletId, $item, $unitNameById);
        if ($price <= 0 && $clientPrice > 0) {
            $price = $clientPrice;
        }

        $unitForGuard = $orderUnit !== '' ? $orderUnit : $unitName;

        return self::guardAgainstLargePriceOnMediumUnit(
            $price,
            $itemId,
            $unitForGuard,
            $regionId,
            $outletId,
            $item,
            $unitNameById,
        );
    }

    /**
     * Guard: cegah harga large (Recipe) tertempel ke baris unit medium/small.
     * Kasus historis: FO unit=Pack/Pcs tapi price = item_prices large.
     */
    public static function guardAgainstLargePriceOnMediumUnit(
        float $resolvedPrice,
        int $itemId,
        ?string $unitName,
        ?int $regionId = null,
        ?string $outletId = null,
        ?object $itemMaster = null,
        ?array $unitNameById = null,
    ): float {
        $item = $itemMaster ?? DB::table('items')->where('id', $itemId)->first();
        if (! $item || $resolvedPrice <= 0) {
            return $resolvedPrice;
        }

        $tier = self::detectUnitTier($item, $unitName, $unitNameById);
        if ($tier === 'large') {
            return $resolvedPrice;
        }

        $mediumConv = (float) ($item->medium_conversion_qty ?? 1) ?: 1;
        if ($mediumConv <= 1.01) {
            return $resolvedPrice;
        }

        $priceRow = self::resolvePriceRow($itemId, $regionId, $outletId);
        $priceLarge = self::resolvePriceLarge($itemId, $priceRow);
        if ($priceLarge <= 0) {
            return $resolvedPrice;
        }

        $largeRounded = self::roundUpToHundred($priceLarge);
        $expectedMedium = self::roundUpToHundred(self::largeToMediumPrice($priceLarge, $item));
        $expectedSmall = self::roundUpToHundred(self::largeToSmallPrice($priceLarge, $item));
        $corrected = $tier === 'small' ? $expectedSmall : $expectedMedium;

        if ($corrected <= 0) {
            return $resolvedPrice;
        }

        $matchesLarge = abs($resolvedPrice - $largeRounded) <= max(150.0, $largeRounded * 0.02);
        // Harga ~N× medium (N ≈ medium_conversion_qty) → hampir pasti large tertempel di Pack/Pcs.
        $ratio = $resolvedPrice / $corrected;
        $looksLikeUnconvertedLarge = $ratio >= max(1.8, $mediumConv * 0.7)
            && $ratio <= $mediumConv * 1.35;

        if (! $matchesLarge && ! $looksLikeUnconvertedLarge) {
            return $resolvedPrice;
        }

        if (abs($resolvedPrice - $corrected) < 0.01) {
            return $resolvedPrice;
        }

        Log::warning('FloorOrderItemPriceResolver: corrected large-on-medium FO price', [
            'item_id' => $itemId,
            'unit' => $unitName,
            'tier' => $tier,
            'from' => $resolvedPrice,
            'to' => $corrected,
            'price_large' => $priceLarge,
            'medium_conv' => $mediumConv,
            'matches_large' => $matchesLarge,
            'ratio' => round($ratio, 3),
        ]);

        return $corrected;
    }

    public static function isAssetItem(int $itemId): bool
    {
        return (bool) DB::table('items as i')
            ->join('categories as c', 'c.id', '=', 'i.category_id')
            ->where('i.id', $itemId)
            ->where('c.is_asset', '1')
            ->exists();
    }
}
