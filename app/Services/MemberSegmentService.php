<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Mengelompokkan member berdasarkan transaksi paid terakhir dan total spending.
 * Active mensyaratkan ada transaksi dalam 30 hari. Jika belum pernah transaksi,
 * jarak hari dihitung dari tanggal daftar supaya member lama tanpa transaksi masuk Lost.
 * High Value adalah 20% member dengan spending tertinggi dan boleh tumpang tindih dengan segmen recency.
 */
class MemberSegmentService
{
    public const ACTIVE = 'active';
    public const AT_RISK = 'at_risk';
    public const DORMANT = 'dormant';
    public const LOST = 'lost';
    public const HIGH_VALUE = 'high_value';
    public const NEW_NO_TXN = 'new_no_txn';

    public const FILTERS = [
        self::ACTIVE,
        self::AT_RISK,
        self::DORMANT,
        self::LOST,
        self::HIGH_VALUE,
        self::NEW_NO_TXN,
    ];

    /**
     * Snapshot disegarkan tiap 10 menit karena hitungan membaca seluruh order paid dan seluruh member.
     */
    public function snapshot(): array
    {
        return Cache::remember('member_segment_snapshot_v2', 600, function () {
            return $this->buildSnapshot();
        });
    }

    /**
     * Menyaring query member sesuai segmen yang dipilih di halaman Data Member.
     */
    public function applyFilter(Builder $query, ?string $segment): void
    {
        if (!$segment || !in_array($segment, self::FILTERS, true)) {
            return;
        }

        $snapshot = $this->snapshot();

        // Lost jumlahnya paling besar, jadi lebih ringan mengecualikan member yang bukan Lost.
        if ($segment === self::LOST) {
            $keepOut = $snapshot['not_lost_ids'];
            if (!empty($keepOut)) {
                $query->whereNotIn('member_id', $keepOut);
            }
            return;
        }

        $ids = $snapshot['ids'][$segment] ?? [];
        if (empty($ids)) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->whereIn('member_id', $ids);
    }

    /**
     * Label segmen untuk satu baris member. High Value dikembalikan terpisah karena bisa dobel.
     */
    public function describe(?string $memberId, $createdAt): array
    {
        $snapshot = $this->snapshot();
        $order = $memberId ? ($snapshot['orders'][$memberId] ?? null) : null;
        $today = Carbon::today();

        if ($order) {
            $days = Carbon::parse($order['last_at'])->startOfDay()->diffInDays($today);
            $segment = $this->recencySegment((int) $days, true);
            $basis = 'transaksi';
            $lastAt = $order['last_at'];
            $spending = (int) $order['spending'];
        } else {
            $days = $createdAt ? Carbon::parse($createdAt)->startOfDay()->diffInDays($today) : 9999;
            $segment = $this->recencySegment((int) $days, false);
            $basis = 'daftar';
            $lastAt = null;
            $spending = 0;
        }

        $isHighValue = $spending > 0 && $spending >= (int) $snapshot['high_value_threshold'];

        return [
            'segment' => $segment,
            'segment_label' => $this->label($segment),
            'segment_criteria' => $this->criteria($segment),
            'days_without_transaction' => (int) $days,
            'segment_basis' => $basis,
            'last_transaction_at' => $lastAt,
            'is_high_value' => $isHighValue,
            'total_spending_for_segment' => $spending,
        ];
    }

    public function stats(): array
    {
        $snapshot = $this->snapshot();

        return [
            'segment_active' => $snapshot['counts'][self::ACTIVE],
            'segment_at_risk' => $snapshot['counts'][self::AT_RISK],
            'segment_dormant' => $snapshot['counts'][self::DORMANT],
            'segment_lost' => $snapshot['counts'][self::LOST],
            'segment_high_value' => $snapshot['counts'][self::HIGH_VALUE],
            'segment_new_no_txn' => $snapshot['counts'][self::NEW_NO_TXN],
            'high_value_threshold' => $snapshot['high_value_threshold'],
            'high_value_threshold_formatted' => 'Rp ' . number_format($snapshot['high_value_threshold'], 0, ',', '.'),
        ];
    }

    /**
     * Active hanya untuk member yang punya transaksi paid. Member baru tanpa transaksi tidak dipaksa masuk Active.
     */
    private function recencySegment(int $days, bool $hasTransaction): string
    {
        if ($hasTransaction && $days <= 30) {
            return self::ACTIVE;
        }
        if (!$hasTransaction && $days <= 30) {
            return self::NEW_NO_TXN;
        }
        if ($days <= 60) {
            return self::AT_RISK;
        }
        if ($days <= 90) {
            return self::DORMANT;
        }

        return self::LOST;
    }

    private function label(string $segment): string
    {
        return match ($segment) {
            self::ACTIVE => 'Active',
            self::AT_RISK => 'At Risk',
            self::DORMANT => 'Dormant',
            self::LOST => 'Lost',
            self::NEW_NO_TXN => 'Baru',
            default => $segment,
        };
    }

    private function criteria(string $segment): string
    {
        return match ($segment) {
            self::ACTIVE => 'Transaksi dalam 30 hari',
            self::AT_RISK => 'Tidak transaksi 31–60 hari',
            self::DORMANT => 'Tidak transaksi 61–90 hari',
            self::LOST => 'Tidak transaksi lebih dari 90 hari',
            self::NEW_NO_TXN => 'Daftar dalam 30 hari dan belum transaksi',
            default => '',
        };
    }

    private function buildSnapshot(): array
    {
        $today = Carbon::today();
        $orders = DB::table('orders')
            ->where('status', 'paid')
            ->whereNotNull('member_id')
            ->where('member_id', '!=', '')
            ->selectRaw('member_id, MAX(created_at) as last_at, SUM(grand_total) as spending')
            ->groupBy('member_id')
            ->get();

        $orderMap = [];
        foreach ($orders as $order) {
            $orderMap[$order->member_id] = [
                'last_at' => $order->last_at,
                'spending' => (int) $order->spending,
            ];
        }

        // Ambang High Value dihitung hanya dari member yang memang ada di data member.
        $spendings = [];
        foreach (DB::table('member_apps_members')->pluck('member_id') as $memberId) {
            $spending = (int) ($orderMap[$memberId]['spending'] ?? 0);
            if ($spending > 0) {
                $spendings[] = $spending;
            }
        }
        $threshold = 0;
        if (!empty($spendings)) {
            sort($spendings);
            $index = (int) ceil(count($spendings) * 0.8) - 1;
            $threshold = $spendings[max(0, $index)];
        }

        $counts = [
            self::ACTIVE => 0,
            self::AT_RISK => 0,
            self::DORMANT => 0,
            self::LOST => 0,
            self::HIGH_VALUE => 0,
            self::NEW_NO_TXN => 0,
        ];
        $ids = [
            self::ACTIVE => [],
            self::AT_RISK => [],
            self::DORMANT => [],
            self::HIGH_VALUE => [],
            self::NEW_NO_TXN => [],
        ];
        $notLostIds = [];

        DB::table('member_apps_members')
            ->select('member_id', 'created_at')
            ->orderBy('id')
            ->chunk(2000, function ($members) use (&$counts, &$ids, &$notLostIds, $orderMap, $threshold, $today) {
                foreach ($members as $member) {
                    $order = $orderMap[$member->member_id] ?? null;
                    if ($order) {
                        $days = (int) Carbon::parse($order['last_at'])->startOfDay()->diffInDays($today);
                        $segment = $this->recencySegment($days, true);
                        $spending = (int) $order['spending'];
                    } else {
                        $days = $member->created_at
                            ? (int) Carbon::parse($member->created_at)->startOfDay()->diffInDays($today)
                            : 9999;
                        $segment = $this->recencySegment($days, false);
                        $spending = 0;
                    }

                    $counts[$segment]++;
                    if ($segment !== self::LOST) {
                        $notLostIds[] = $member->member_id;
                    }
                    if (isset($ids[$segment])) {
                        $ids[$segment][] = $member->member_id;
                    }
                    if ($spending > 0 && $spending >= $threshold) {
                        $counts[self::HIGH_VALUE]++;
                        $ids[self::HIGH_VALUE][] = $member->member_id;
                    }
                }
            });

        return [
            'orders' => $orderMap,
            'counts' => $counts,
            'ids' => $ids,
            'not_lost_ids' => $notLostIds,
            'high_value_threshold' => $threshold,
        ];
    }
}
