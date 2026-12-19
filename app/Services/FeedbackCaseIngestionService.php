<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FeedbackCaseIngestionService
{
    public function ingestAll(int $limitPerSource = 2000): array
    {
        $google = $this->ingestGoogleAndInstagramAiItems($limitPerSource);
        $guest = $this->ingestGuestCommentForms($limitPerSource);
        $backfill = $this->backfillMissingOutlets();

        return [
            'google_instagram' => $google,
            'guest_comment' => $guest,
            'outlet_backfill' => $backfill,
            'total_upserted' => $google['upserted'] + $guest['upserted'],
        ];
    }

    /**
     * Isi id_outlet case Google Review yang kosong.
     * Report manual_db mencakup banyak outlet, jadi outlet diambil dari review sumber.
     *
     * @return array{manual: int, report: int, reports_updated: int}
     */
    public function backfillMissingOutlets(): array
    {
        if (! Schema::hasTable('feedback_cases')) {
            return ['manual' => 0, 'report' => 0, 'reports_updated' => 0];
        }

        return [
            'manual' => $this->backfillManualGoogleReviewOutlets(),
            'report' => $this->backfillSingleOutletReportCases(),
            'reports_updated' => $this->backfillSingleOutletReports(),
        ];
    }

    public function ingestGoogleAndInstagramAiItems(int $limit = 2000): array
    {
        $selectGi = [
            'i.id',
            'i.report_id',
            'i.author',
            'i.review_date',
            'i.text',
            'i.severity',
            'i.topics',
            'i.summary_id',
            'i.source_account',
            'i.source_post_url',
            'r.source',
            'r.id_outlet',
            'r.place_id',
            'r.nama_outlet',
            'r.place_name',
            'i.created_at',
        ];
        if (Schema::hasColumn('google_review_ai_items', 'source_item_id')) {
            $selectGi[] = 'i.source_item_id';
        }
        if (Schema::hasColumn('google_review_ai_items', 'follow_up_target')) {
            $selectGi[] = 'i.follow_up_target';
            $selectGi[] = 'i.impact';
        }

        $rows = DB::table('google_review_ai_items as i')
            ->join('google_review_ai_reports as r', 'r.id', '=', 'i.report_id')
            ->select($selectGi)
            ->where('r.status', 'completed')
            ->orderByDesc('i.id')
            ->limit(max(1, min(10000, $limit)))
            ->get();

        $sourceRefs = $rows
            ->map(fn ($row) => 'gri:'.$row->id)
            ->values()
            ->all();
        $existingMetaByRef = $sourceRefs === []
            ? []
            : DB::table('feedback_cases')
                ->whereIn('source_ref', $sourceRefs)
                ->pluck('meta', 'source_ref')
                ->all();
        $existingOutletByRef = $sourceRefs === []
            ? []
            : DB::table('feedback_cases')
                ->whereIn('source_ref', $sourceRefs)
                ->pluck('id_outlet', 'source_ref')
                ->all();
        $manualOutletByReviewId = $this->manualReviewOutletMap($rows);
        $outletLookup = $this->outletLookupMaps();

        $payload = [];
        foreach ($rows as $row) {
            $source = (string) ($row->source ?? '');
            $sourceType = $source === 'instagram_comments_db' ? 'instagram_comment' : 'google_review';
            $eventAt = $this->normalizeEventAt($row->review_date ?? null, $row->created_at ?? null);
            $severity = $this->normalizeSeverity($row->severity ?? null);
            $topics = $this->normalizeTopics($row->topics ?? null);
            $risk = $this->riskScoreFromSeverity($severity);
            $sla = $this->slaMinutesFromSeverity($severity);

            $dueAt = null;
            if ($sla !== null) {
                $dueAt = Carbon::parse($eventAt)->addMinutes($sla)->format('Y-m-d H:i:s');
            }

            $meta = [
                'source' => $source,
                'source_post_url' => (string) ($row->source_post_url ?? ''),
                'origin' => 'google_review_ai_items',
            ];
            if (Schema::hasColumn('google_review_ai_items', 'follow_up_target')) {
                $fu = $this->nullableTrim($row->follow_up_target ?? null);
                $impact = $this->normalizeImpactJson($row->impact ?? null);
                if ($fu !== null) {
                    $meta['follow_up_target'] = $fu;
                }
                if ($impact !== []) {
                    $meta['impact'] = $impact;
                }
            }

            $sourceRef = 'gri:'.$row->id;
            $payload[] = [
                'source_type' => $sourceType,
                'source_ref' => $sourceRef,
                'source_report_id' => (int) $row->report_id,
                'source_item_id' => (int) $row->id,
                'id_outlet' => $this->resolveAiItemOutletId(
                    $row,
                    $manualOutletByReviewId,
                    $outletLookup,
                    $existingOutletByRef[$sourceRef] ?? null,
                ),
                'channel_account' => $this->nullableTrim($row->source_account ?? null),
                'author_name' => $this->nullableTrim($row->author ?? null),
                'customer_contact' => null,
                'event_at' => $eventAt,
                'severity' => $severity,
                'topics' => json_encode($topics, JSON_UNESCAPED_UNICODE),
                'summary_id' => $this->limitText($row->summary_id ?? null, 500),
                'raw_text' => $row->text !== null ? (string) $row->text : null,
                'risk_score' => $risk,
                'sla_minutes' => $sla,
                'due_at' => $dueAt,
                'meta' => $this->mergeMetaForIngestion($existingMetaByRef[$sourceRef] ?? null, $meta),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($payload !== []) {
            DB::table('feedback_cases')->upsert(
                $payload,
                ['source_ref'],
                [
                    'source_type',
                    'source_report_id',
                    'source_item_id',
                    'id_outlet',
                    'channel_account',
                    'author_name',
                    'event_at',
                    'severity',
                    'topics',
                    'summary_id',
                    'raw_text',
                    'risk_score',
                    'sla_minutes',
                    'due_at',
                    'meta',
                    'updated_at',
                ]
            );
        }

        return [
            'selected' => count($rows),
            'upserted' => count($payload),
        ];
    }

    public function ingestGuestCommentForms(int $limit = 2000): array
    {
        $selectGcf = [
            'id',
            'id_outlet',
            'guest_name',
            'guest_phone',
            'comment_text',
            'issue_severity',
            'issue_topics',
            'issue_summary_id',
            'marketing_source',
            'visit_date',
            'verified_at',
            'created_at',
        ];
        if (Schema::hasColumn('guest_comment_forms', 'issue_follow_up_target')) {
            $selectGcf[] = 'issue_follow_up_target';
            $selectGcf[] = 'issue_impact';
        }
        if (Schema::hasColumn('guest_comment_forms', 'guest_email')) {
            $selectGcf[] = 'guest_email';
        }

        $rows = DB::table('guest_comment_forms')
            ->select($selectGcf)
            ->where('status', 'verified')
            ->whereNotNull('comment_text')
            ->where('comment_text', '!=', '')
            ->orderByDesc('id')
            ->limit(max(1, min(10000, $limit)))
            ->get();

        $sourceRefs = $rows
            ->map(fn ($row) => 'gcf:'.$row->id)
            ->values()
            ->all();
        $existingMetaByRef = $sourceRefs === []
            ? []
            : DB::table('feedback_cases')
                ->whereIn('source_ref', $sourceRefs)
                ->pluck('meta', 'source_ref')
                ->all();

        $payload = [];
        foreach ($rows as $row) {
            $eventAt = $this->normalizeEventAt($row->verified_at ?? null, $row->created_at ?? null);
            $severity = $this->normalizeSeverity($row->issue_severity ?? null);
            $topics = $this->normalizeTopics($row->issue_topics ?? null);
            $risk = $this->riskScoreFromSeverity($severity);
            $sla = $this->slaMinutesFromSeverity($severity);

            $dueAt = null;
            if ($sla !== null) {
                $dueAt = Carbon::parse($eventAt)->addMinutes($sla)->format('Y-m-d H:i:s');
            }

            $meta = [
                'origin' => 'guest_comment_forms',
                'marketing_source' => $this->nullableTrim($row->marketing_source ?? null),
                'visit_date' => $this->nullableTrim($row->visit_date ?? null),
            ];
            if (Schema::hasColumn('guest_comment_forms', 'issue_follow_up_target')) {
                $fu = $this->nullableTrim($row->issue_follow_up_target ?? null);
                $impact = $this->normalizeImpactJson($row->issue_impact ?? null);
                if ($fu !== null) {
                    $meta['follow_up_target'] = $fu;
                }
                if ($impact !== []) {
                    $meta['impact'] = $impact;
                }
            }
            if (Schema::hasColumn('guest_comment_forms', 'guest_email')) {
                $em = $this->nullableTrim($row->guest_email ?? null);
                if ($em !== null) {
                    $meta['customer_email'] = $em;
                }
            }

            $sourceRef = 'gcf:'.$row->id;
            $payload[] = [
                'source_type' => 'guest_comment',
                'source_ref' => $sourceRef,
                'source_report_id' => null,
                'source_item_id' => (int) $row->id,
                'id_outlet' => $row->id_outlet !== null ? (int) $row->id_outlet : null,
                'channel_account' => null,
                'author_name' => $this->nullableTrim($row->guest_name ?? null),
                'customer_contact' => $this->nullableTrim($row->guest_phone ?? null),
                'event_at' => $eventAt,
                'severity' => $severity,
                'topics' => json_encode($topics, JSON_UNESCAPED_UNICODE),
                'summary_id' => $this->limitText($row->issue_summary_id ?? null, 500),
                'raw_text' => $row->comment_text !== null ? (string) $row->comment_text : null,
                'risk_score' => $risk,
                'sla_minutes' => $sla,
                'due_at' => $dueAt,
                'meta' => $this->mergeMetaForIngestion($existingMetaByRef[$sourceRef] ?? null, $meta),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($payload !== []) {
            DB::table('feedback_cases')->upsert(
                $payload,
                ['source_ref'],
                [
                    'source_type',
                    'source_item_id',
                    'id_outlet',
                    'author_name',
                    'customer_contact',
                    'event_at',
                    'severity',
                    'topics',
                    'summary_id',
                    'raw_text',
                    'risk_score',
                    'sla_minutes',
                    'due_at',
                    'meta',
                    'updated_at',
                ]
            );
        }

        return [
            'selected' => count($rows),
            'upserted' => count($payload),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, object>  $rows
     * @return array<int, int>
     */
    private function manualReviewOutletMap($rows): array
    {
        if (! Schema::hasTable('google_review_manual_reviews') || ! Schema::hasColumn('google_review_ai_items', 'source_item_id')) {
            return [];
        }

        $reviewIds = [];
        foreach ($rows as $row) {
            if ((string) ($row->source ?? '') !== 'manual_db') {
                continue;
            }
            $reviewId = (int) ($row->source_item_id ?? 0);
            if ($reviewId > 0) {
                $reviewIds[$reviewId] = $reviewId;
            }
        }

        if ($reviewIds === []) {
            return [];
        }

        $map = [];
        $reviews = DB::table('google_review_manual_reviews')
            ->whereIn('id', array_values($reviewIds))
            ->get(['id', 'id_outlet']);
        foreach ($reviews as $review) {
            $outletId = (int) ($review->id_outlet ?? 0);
            if ($outletId > 0) {
                $map[(int) $review->id] = $outletId;
            }
        }

        return $map;
    }

    /**
     * @return array{by_place_id: array<string, int>, by_name: array<string, int>}
     */
    private function outletLookupMaps(): array
    {
        $byPlaceId = [];
        $byName = [];
        $nameCounts = [];

        $outlets = DB::table('tbl_data_outlet')->get(['id_outlet', 'nama_outlet', 'place_id']);
        foreach ($outlets as $outlet) {
            $outletId = (int) $outlet->id_outlet;
            if ($outletId <= 0) {
                continue;
            }

            $placeId = trim((string) ($outlet->place_id ?? ''));
            if ($placeId !== '' && ! isset($byPlaceId[$placeId])) {
                $byPlaceId[$placeId] = $outletId;
            }

            $name = mb_strtolower(trim((string) ($outlet->nama_outlet ?? '')));
            if ($name === '') {
                continue;
            }
            $nameCounts[$name] = ($nameCounts[$name] ?? 0) + 1;
            $byName[$name] = $outletId;
        }

        foreach ($nameCounts as $name => $count) {
            if ($count > 1) {
                unset($byName[$name]);
            }
        }

        return [
            'by_place_id' => $byPlaceId,
            'by_name' => $byName,
        ];
    }

    /**
     * @param  array<int, int>  $manualOutletByReviewId
     * @param  array{by_place_id: array<string, int>, by_name: array<string, int>}  $outletLookup
     */
    private function resolveAiItemOutletId(
        object $row,
        array $manualOutletByReviewId,
        array $outletLookup,
        mixed $existingOutlet,
    ): ?int {
        $reportOutlet = (int) ($row->id_outlet ?? 0);
        if ($reportOutlet > 0) {
            return $reportOutlet;
        }

        if ((string) ($row->source ?? '') === 'manual_db') {
            $reviewId = (int) ($row->source_item_id ?? 0);
            $manualOutlet = (int) ($manualOutletByReviewId[$reviewId] ?? 0);
            if ($manualOutlet > 0) {
                return $manualOutlet;
            }
        } else {
            $placeId = trim((string) ($row->place_id ?? ''));
            if ($placeId !== '' && isset($outletLookup['by_place_id'][$placeId])) {
                return $outletLookup['by_place_id'][$placeId];
            }

            foreach ([$row->nama_outlet ?? null, $row->place_name ?? null] as $name) {
                $key = mb_strtolower(trim((string) $name));
                if ($key !== '' && isset($outletLookup['by_name'][$key])) {
                    return $outletLookup['by_name'][$key];
                }
            }
        }

        $kept = (int) ($existingOutlet ?? 0);

        return $kept > 0 ? $kept : null;
    }

    private function backfillManualGoogleReviewOutlets(): int
    {
        if (
            ! Schema::hasTable('google_review_ai_items')
            || ! Schema::hasTable('google_review_ai_reports')
            || ! Schema::hasTable('google_review_manual_reviews')
            || ! Schema::hasColumn('google_review_ai_items', 'source_item_id')
        ) {
            return 0;
        }

        return DB::update(
            'UPDATE feedback_cases c
             INNER JOIN google_review_ai_items i ON i.id = c.source_item_id
             INNER JOIN google_review_ai_reports r ON r.id = i.report_id
             INNER JOIN google_review_manual_reviews m ON m.id = i.source_item_id
             SET c.id_outlet = m.id_outlet, c.updated_at = ?
             WHERE c.source_type = ?
               AND (c.id_outlet IS NULL OR c.id_outlet = 0)
               AND r.source = ?
               AND m.id_outlet IS NOT NULL
               AND m.id_outlet > 0',
            [now(), 'google_review', 'manual_db'],
        );
    }

    private function backfillSingleOutletReportCases(): int
    {
        if (! Schema::hasTable('google_review_ai_reports')) {
            return 0;
        }

        $updated = 0;
        $lookup = $this->outletLookupMaps();
        $reports = DB::table('google_review_ai_reports')
            ->whereNotIn('source', ['manual_db', 'instagram_comments_db'])
            ->get(['id', 'id_outlet', 'place_id', 'nama_outlet', 'place_name']);

        foreach ($reports as $report) {
            $outletId = $this->resolveReportOutletId($report, $lookup);
            if ($outletId === null) {
                continue;
            }

            $updated += DB::table('feedback_cases')
                ->where('source_report_id', $report->id)
                ->where('source_type', 'google_review')
                ->where(function ($q) {
                    $q->whereNull('id_outlet')->orWhere('id_outlet', 0);
                })
                ->update([
                    'id_outlet' => $outletId,
                    'updated_at' => now(),
                ]);
        }

        return $updated;
    }

    private function backfillSingleOutletReports(): int
    {
        if (! Schema::hasTable('google_review_ai_reports')) {
            return 0;
        }

        $updated = 0;
        $lookup = $this->outletLookupMaps();
        $reports = DB::table('google_review_ai_reports')
            ->whereNotIn('source', ['manual_db', 'instagram_comments_db'])
            ->where(function ($q) {
                $q->whereNull('id_outlet')->orWhere('id_outlet', 0);
            })
            ->get(['id', 'id_outlet', 'place_id', 'nama_outlet', 'place_name']);

        foreach ($reports as $report) {
            $outletId = $this->resolveReportOutletId($report, $lookup);
            if ($outletId === null) {
                continue;
            }

            $outletName = DB::table('tbl_data_outlet')->where('id_outlet', $outletId)->value('nama_outlet');
            $updated += DB::table('google_review_ai_reports')
                ->where('id', $report->id)
                ->update([
                    'id_outlet' => $outletId,
                    'nama_outlet' => $outletName,
                    'updated_at' => now(),
                ]);
        }

        return $updated;
    }

    /**
     * @param  array{by_place_id: array<string, int>, by_name: array<string, int>}  $lookup
     */
    private function resolveReportOutletId(object $report, array $lookup): ?int
    {
        $reportOutlet = (int) ($report->id_outlet ?? 0);
        if ($reportOutlet > 0) {
            return $reportOutlet;
        }

        $placeId = trim((string) ($report->place_id ?? ''));
        if ($placeId !== '' && isset($lookup['by_place_id'][$placeId])) {
            return $lookup['by_place_id'][$placeId];
        }

        foreach ([$report->nama_outlet ?? null, $report->place_name ?? null] as $name) {
            $key = mb_strtolower(trim((string) $name));
            if ($key !== '' && isset($lookup['by_name'][$key])) {
                return $lookup['by_name'][$key];
            }
        }

        return null;
    }

    private function normalizeEventAt(mixed $primary, mixed $fallback): string
    {
        foreach ([$primary, $fallback] as $value) {
            if ($value === null || $value === '') {
                continue;
            }
            try {
                return Carbon::parse((string) $value)->format('Y-m-d H:i:s');
            } catch (\Throwable) {
                continue;
            }
        }

        return now()->format('Y-m-d H:i:s');
    }

    private function normalizeSeverity(mixed $severity): string
    {
        $s = strtolower(trim((string) ($severity ?? '')));
        $legacy = [
            'mild_negative' => 'minor',
            'negative' => 'major',
            'severe' => 'critical',
        ];
        if (isset($legacy[$s])) {
            $s = $legacy[$s];
        }

        $allowed = ['positive', 'neutral', 'minor', 'major', 'critical'];

        return in_array($s, $allowed, true) ? $s : 'neutral';
    }

    /**
     * @return array<int, string>
     */
    private function normalizeImpactJson(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);

            return $this->normalizeImpactJson($decoded);
        }
        if (! is_array($raw)) {
            return [];
        }
        $labels = ['reputasi', 'finansial', 'operasional'];
        $out = [];
        foreach ($raw as $v) {
            $x = strtolower(trim((string) $v));
            if (in_array($x, $labels, true)) {
                $out[$x] = $x;
            }
        }

        return array_values($out);
    }

    private function normalizeTopics(mixed $topics): array
    {
        if (is_string($topics) && trim($topics) !== '') {
            $decoded = json_decode($topics, true);
            if (is_array($decoded)) {
                $topics = $decoded;
            }
        }

        if (! is_array($topics) || $topics === []) {
            return ['other'];
        }

        $normalized = array_values(array_filter(array_map(function ($topic) {
            return trim((string) $topic);
        }, $topics)));

        return $normalized !== [] ? $normalized : ['other'];
    }

    private function riskScoreFromSeverity(string $severity): int
    {
        return match ($severity) {
            'critical' => 95,
            'major' => 75,
            'minor' => 50,
            'neutral' => 20,
            default => 10,
        };
    }

    private function slaMinutesFromSeverity(string $severity): ?int
    {
        return match ($severity) {
            'critical' => 30,
            'major' => 120,
            'minor' => 1440,
            default => null,
        };
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);

        return $s === '' ? null : $s;
    }

    private function limitText(mixed $value, int $max): ?string
    {
        $s = $this->nullableTrim($value);
        if ($s === null) {
            return null;
        }

        return mb_substr($s, 0, $max);
    }

    /**
     * Preserve user-managed meta keys (regional/capa/etc) when sync upsert runs.
     */
    private function mergeMetaForIngestion(mixed $existingMetaRaw, array $incomingMeta): string
    {
        $existing = [];
        if (is_string($existingMetaRaw) && trim($existingMetaRaw) !== '') {
            $decoded = json_decode($existingMetaRaw, true);
            if (is_array($decoded)) {
                $existing = $decoded;
            }
        }

        $merged = $existing;
        foreach ($incomingMeta as $k => $v) {
            $merged[$k] = $v;
        }

        return json_encode($merged, JSON_UNESCAPED_UNICODE);
    }
}
