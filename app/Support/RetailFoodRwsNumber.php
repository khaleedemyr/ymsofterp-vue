<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor RWS pada Retail Food.
 * Dipakai saat simpan penerimaan outlet dan saat laporan RWS mencocokkan dokumen.
 */
class RetailFoodRwsNumber
{
    /**
     * Kolom baru belum ada sampai migration dijalankan.
     */
    public static function columnReady(): bool
    {
        return Schema::hasTable('retail_food') && Schema::hasColumn('retail_food', 'rws_number');
    }

    /**
     * Pecah input user menjadi nomor RWS unik, huruf besar, tanpa spasi.
     * Beberapa nomor boleh dipisah koma, titik koma, atau spasi.
     *
     * @return list<string>
     */
    public static function parse(?string $raw): array
    {
        $text = strtoupper(trim((string) $raw));
        if ($text === '') {
            return [];
        }

        $parts = preg_split('/[\s,;]+/', $text) ?: [];
        $numbers = [];
        foreach ($parts as $part) {
            $number = trim((string) $part);
            if ($number === '' || in_array($number, $numbers, true)) {
                continue;
            }
            $numbers[] = $number;
        }

        return $numbers;
    }

    /**
     * Bentuk simpan: nomor unik dipisah koma.
     */
    public static function normalizeForStorage(?string $raw): ?string
    {
        $numbers = self::parse($raw);

        return $numbers === [] ? null : implode(', ', $numbers);
    }

    /**
     * Validasi nomor RWS sebelum Retail Food disimpan.
     * Mengembalikan pesan error, atau null jika lolos.
     */
    public static function validationError(?string $raw, ?string $supplierName, int $outletId): ?string
    {
        if (! self::columnReady()) {
            return null;
        }

        $numbers = self::parse($raw);
        // Nomor RWS opsional. Kosong tetap boleh disimpan, termasuk dari aplikasi mobile lama.
        if ($numbers === []) {
            return null;
        }

        foreach ($numbers as $number) {
            $rws = self::findCompletedBranchSale($number);
            if ($rws === null) {
                return 'Nomor RWS '.$number.' tidak ditemukan atau belum selesai.';
            }
            if ((int) $rws->outlet_id !== $outletId) {
                $outletName = $rws->outlet_name ?: ('outlet #'.$rws->outlet_id);

                return 'Nomor RWS '.$number.' milik '.$outletName.', bukan outlet yang dipilih.';
            }

            $usedBy = self::usedByRetailNumber($number);
            if ($usedBy !== null) {
                return 'Nomor RWS '.$number.' sudah dipakai di Retail Food '.$usedBy.'.';
            }
        }

        return null;
    }

    /**
     * Cari RWS completed untuk customer cabang.
     */
    public static function findCompletedBranchSale(string $number): ?object
    {
        return DB::table('retail_warehouse_sales as rws')
            ->join('customers as c', 'rws.customer_id', '=', 'c.id')
            ->leftJoin('tbl_data_outlet as o', 'c.id_outlet', '=', 'o.id_outlet')
            ->where('rws.number', $number)
            ->where('rws.status', 'completed')
            ->where('c.type', 'branch')
            ->whereNotNull('c.id_outlet')
            ->select([
                'rws.id',
                'rws.number',
                'rws.sale_date',
                'rws.total_amount',
                'rws.status',
                'c.id_outlet as outlet_id',
                'c.name as customer_name',
                'o.nama_outlet as outlet_name',
            ])
            ->first();
    }

    /**
     * Nomor RWS yang sudah terikat ke Retail Food aktif.
     */
    public static function usedByRetailNumber(string $number, ?int $exceptRetailFoodId = null): ?string
    {
        if (! self::columnReady()) {
            return null;
        }

        $query = DB::table('retail_food')
            ->whereNull('deleted_at')
            ->where('status', '!=', 'rejected')
            ->whereNotNull('rws_number')
            ->where('rws_number', '!=', '')
            ->where('rws_number', 'like', '%'.$number.'%')
            ->select(['id', 'retail_number', 'rws_number']);

        if ($exceptRetailFoodId) {
            $query->where('id', '!=', $exceptRetailFoodId);
        }

        foreach ($query->get() as $row) {
            if (in_array($number, self::parse($row->rws_number), true)) {
                return (string) $row->retail_number;
            }
        }

        return null;
    }
}
