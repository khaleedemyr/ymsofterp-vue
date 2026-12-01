<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PosOutletSettingsService
{
    /**
     * Default OFF (void langsung di POS) bila setting belum ada / tabel belum dibuat.
     */
    public static function isVoidHoApprovalEnabled(?string $kodeOutlet): bool
    {
        if ($kodeOutlet === null || trim($kodeOutlet) === '') {
            return false;
        }

        if (! Schema::hasTable('pos_outlet_settings')) {
            return false;
        }

        $row = DB::table('pos_outlet_settings')
            ->where('kode_outlet', $kodeOutlet)
            ->first();

        if (! $row) {
            return false;
        }

        return (int) $row->void_ho_approval_enabled === 1;
    }

    public static function getVoidHoApprovalEnabled(?string $kodeOutlet): bool
    {
        return self::isVoidHoApprovalEnabled($kodeOutlet);
    }

    /**
     * Upsert setting void HO per kode outlet (qr_code).
     */
    public static function setVoidHoApprovalEnabled(?string $kodeOutlet, bool $enabled): void
    {
        if ($kodeOutlet === null || trim($kodeOutlet) === '') {
            return;
        }

        if (! Schema::hasTable('pos_outlet_settings')) {
            return;
        }

        $now = now();
        $existing = DB::table('pos_outlet_settings')
            ->where('kode_outlet', $kodeOutlet)
            ->first();

        if ($existing) {
            DB::table('pos_outlet_settings')
                ->where('id', $existing->id)
                ->update([
                    'void_ho_approval_enabled' => $enabled ? 1 : 0,
                    'updated_at' => $now,
                ]);

            return;
        }

        DB::table('pos_outlet_settings')->insert([
            'kode_outlet' => $kodeOutlet,
            'void_ho_approval_enabled' => $enabled ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Map kode_outlet => enabled (bool). Missing keys mean default ON.
     *
     * @param  array<int, string|null>  $kodeOutlets
     * @return array<string, bool>
     */
    public static function mapVoidHoApprovalEnabled(array $kodeOutlets): array
    {
        $codes = array_values(array_unique(array_filter(array_map(static function ($v) {
            return is_string($v) ? trim($v) : '';
        }, $kodeOutlets))));

        $map = [];
        foreach ($codes as $code) {
            $map[$code] = false;
        }

        if ($codes === [] || ! Schema::hasTable('pos_outlet_settings')) {
            return $map;
        }

        $rows = DB::table('pos_outlet_settings')
            ->whereIn('kode_outlet', $codes)
            ->get(['kode_outlet', 'void_ho_approval_enabled']);

        foreach ($rows as $row) {
            $map[$row->kode_outlet] = (int) $row->void_ho_approval_enabled === 1;
        }

        return $map;
    }
}
