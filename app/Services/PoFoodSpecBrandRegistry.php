<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Master daftar Spesifikasi & Merk untuk PO Foods (autocomplete).
 * Nilai baru otomatis tersimpan saat PO disimpan; nilai yang sudah ada tinggal dipilih.
 */
class PoFoodSpecBrandRegistry
{
    public const SPEC_TABLE = 'po_food_specifications';
    public const BRAND_TABLE = 'po_food_brands';

    public static function remember(?string $specification, ?string $brand): void
    {
        try {
            self::touch(self::SPEC_TABLE, $specification, 255);
            self::touch(self::BRAND_TABLE, $brand, 100);
        } catch (\Throwable $e) {
            // Master autocomplete tidak boleh menggagalkan simpan PO.
            \Log::warning('PoFoodSpecBrandRegistry gagal menyimpan: ' . $e->getMessage());
        }
    }

    protected static function touch(string $table, ?string $value, int $max): void
    {
        $value = trim((string) $value);
        if ($value === '') {
            return;
        }
        $value = Str::limit($value, $max, '');

        if (!Schema::hasTable($table)) {
            return;
        }

        // Collation default MySQL case-insensitive => "Philips" dan "philips" dianggap sama.
        $existing = DB::table($table)->where('name', $value)->first();
        if ($existing) {
            DB::table($table)->where('id', $existing->id)->update([
                'usage_count' => DB::raw('usage_count + 1'),
                'updated_at' => now(),
            ]);
            return;
        }

        DB::table($table)->insertOrIgnore([
            'name' => $value,
            'usage_count' => 1,
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function suggest(string $type, string $q, int $limit = 15): array
    {
        $table = $type === 'brand' ? self::BRAND_TABLE : self::SPEC_TABLE;
        if (!Schema::hasTable($table)) {
            return [];
        }

        $q = trim($q);
        $query = DB::table($table)->select('name');

        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $query->where('name', 'like', $like)
                ->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', [addcslashes($q, '%_\\') . '%']);
        }

        return $query->orderByDesc('usage_count')
            ->orderBy('name')
            ->limit($limit)
            ->pluck('name')
            ->all();
    }
}
