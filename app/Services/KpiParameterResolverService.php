<?php

namespace App\Services;

use App\Models\EmployeeOnboarding;
use App\Models\KpiParameter;
use App\Models\UpsellingSalesAchievement;
use App\Models\UserRegional;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class KpiParameterResolverService
{
    /** @var list<string> */
    private const ANALYZER_RESOLVER_KEYS = [
        'cost_report_cogs',
        'outlet_analyzer_payroll',
        'outlet_analyzer_petty_cash',
        'outlet_internal_use_waste',
        'lost_breakage',
        'guest_comment_gsi',
    ];

    /** @var list<string> */
    private const MANUAL_COGS_RESOLVER_KEYS = [
        'manual_cogs_percent',
        'manual_deviation_percent',
        'manual_catcost_percent',
    ];

    /** @var list<string> */
    private const QA2_RECIPE_COMPLIANCE_PARAMETER_CODES = [
        'BRA-1.5.3',
        'BRA-1.4.6',
    ];

    /** Resolver yang membandingkan bulan spesifik — tidak dijumlahkan lintas quarter. */
    private const MONTH_SPECIFIC_RESOLVER_KEYS = [
        'outlet_avg_check_data_month',
        'outlet_avg_check_prev_month',
    ];

    /**
     * Bulan data KPI untuk resolver — prioritas data_period_month, fallback evaluasi -1 bulan.
     */
    private function dataPeriodMonthFromContext(array $context): string
    {
        $dataMonth = (string) ($context['data_period_month'] ?? '');
        if (preg_match('/^\d{4}-\d{2}$/', $dataMonth)) {
            return $dataMonth;
        }

        $evaluationMonth = (string) ($context['evaluation_period_month'] ?? '');
        if (preg_match('/^\d{4}-\d{2}$/', $evaluationMonth)) {
            return Carbon::createFromFormat('Y-m', $evaluationMonth)
                ->subMonth()
                ->format('Y-m');
        }

        return (string) ($context['period_month'] ?? '');
    }

    /** @var array<string, array<string, mixed>> */
    private array $analyzerCache = [];

    /** @var array<string, array{total: float, count: int, match: string|null}> */
    private array $revenueCache = [];

    /** @var array<string, float|null> */
    private array $budgetCache = [];

    /** @var array<string, array<int, float>> */
    private array $ticketCountCache = [];

    /** @var array<string, array<int, array{total: float, closed: float, overdue: float, compliant: float}>> */
    private array $improvementTicketStatsCache = [];

    /** @var array<string, array<int, float>> */
    private array $pettyCashBudgetByOutletCache = [];

    private const PERSISTENT_ANALYZER_CACHE_TTL_MINUTES = 120;

    private ?bool $hasTicketsTable = null;

    private ?bool $hasTicketCategoriesTable = null;

    private ?bool $hasTicketStatusesTable = null;

    private ?bool $hasTrainingTable = null;

    /** @var list<int>|null */
    private ?array $foodCourtOutletIds = null;

    /** @var list<string> */
    private const CVCC_NEGATIVE_SEVERITIES = [
        'minor', 'major', 'critical', 'mild_negative', 'negative', 'severe',
    ];

    public function __construct(
        private OutletAnalyzerService $outletAnalyzer,
        private RegionalVisitAnalyticsService $regionalVisits,
        private PettyCashLockBudgetService $pettyCashLockBudget,
        private FeedbackCapaService $feedbackCapaService,
        private UpsellingSalesAchievementService $upsellingAchievement,
    ) {}

    /**
     * Pre-load data berat sekali sebelum resolve banyak parameter.
     *
     * @param  array{outlet_ids?: list<int>, outlet_id?: int|null, user_id?: int|null, period_month: string}  $context
     * @param  iterable<KpiParameter>  $parameters
     */
    public function prefetch(array $context, iterable $parameters): void
    {
        $this->prefetchForParameters($context, $parameters);
    }

    /**
     * Pre-load hanya data yang dibutuhkan parameter terkait (lebih ringan dari prefetch penuh).
     *
     * @param  array{outlet_ids?: list<int>, outlet_id?: int|null, user_id?: int|null, period_month: string}  $context
     * @param  iterable<KpiParameter>  $parameters
     */
    public function prefetchForParameters(array $context, iterable $parameters): void
    {
        $outletIds = $this->outletIdsFromContext($context);
        $periodMonth = $this->dataPeriodMonthFromContext($context);

        if (empty($outletIds) || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            return;
        }

        $resolverKeys = [];
        foreach ($parameters as $param) {
            $key = $param->erpMapping?->resolver_key ?? '';
            if ($key !== '') {
                $resolverKeys[$key] = true;
            }
        }

        if ($resolverKeys === []) {
            return;
        }

        if (! empty(array_intersect(array_keys($resolverKeys), self::ANALYZER_RESOLVER_KEYS))) {
            $this->prefetchAnalyzers($outletIds, $periodMonth);
        }

        if (isset($resolverKeys['daily_revenue_forecast']) || isset($resolverKeys['pos_order_count'])) {
            $useFullCalendarMonth = (bool) ($context['use_full_calendar_month'] ?? true);
            $this->queryOrderRevenue($outletIds, $periodMonth, ! $useFullCalendarMonth);
        }

        $year = (int) substr($periodMonth, 0, 4);
        $month = (int) substr($periodMonth, 5, 2);

        if (isset($resolverKeys['daily_revenue_forecast_budget'])) {
            $this->resolveMonthlyBudget($outletIds, $month, $year);
        }

        if (isset($resolverKeys['petty_cash_lock_budget'])) {
            $this->prefetchPettyCashLockBudgets($outletIds, $year, $month);
        }

        $period = $this->outletAnalyzer->calendarPeriod($periodMonth);
        if (isset($resolverKeys['ticket_complaint_count'])) {
            $this->getTicketCountsByOutlet(
                $outletIds,
                $period['start_date'],
                $period['end_date'],
                'complaint',
                null,
                (int) ($context['user_id'] ?? 0),
            );
        }
        if (isset($resolverKeys['ticket_improvement_closed']) || isset($resolverKeys['ticket_improvement_total'])) {
            $this->getImprovementTicketStatsByOutlet(
                $outletIds,
                $period['start_date'],
                $period['end_date'],
                (int) ($context['user_id'] ?? 0),
            );
        }

        if (isset($resolverKeys['retail_petty_cash_usage'])) {
            $this->resolveRetailPettyCashUsage($outletIds, $periodMonth);
        }

        if (! empty(array_intersect(array_keys($resolverKeys), self::MANUAL_COGS_RESOLVER_KEYS))) {
            $year = (int) substr($periodMonth, 0, 4);
            $month = (int) substr($periodMonth, 5, 2);
            $this->resolveManualOutletPercent(
                'manual_cogs_deviation_catcost',
                'manual_cogs_deviation_catcost_items',
                'cogs_percent',
                $outletIds,
                $month,
                $year,
            );
        }
    }

    /**
     * Resolve semua parameter untuk tiap outlet — satu prefetch, lalu baca cache.
     *
     * @param  list<int>  $outletIds
     * @param  iterable<KpiParameter>  $parameters
     * @param  array<string, mixed>  $baseContext
     * @return array<int, array<string, ?float>>
     */
    public function resolveParameterGridForOutlets(
        array $outletIds,
        iterable $parameters,
        array $baseContext,
        string $frequency = 'monthly',
        ?array $dataMonths = null,
    ): array {
        $params = $parameters instanceof Collection ? $parameters : collect($parameters);
        $grid = [];

        foreach ($outletIds as $outletId) {
            $grid[(int) $outletId] = [];
        }

        if ($params->isEmpty() || $outletIds === []) {
            return $grid;
        }

        $evaluationMonth = (string) ($baseContext['evaluation_period_month'] ?? '');
        if ($dataMonths === null && preg_match('/^\d{4}-\d{2}$/', $evaluationMonth)) {
            $dataMonths = $this->frequencyDataMonths($frequency, $evaluationMonth);
        }

        if ($dataMonths !== null && count($dataMonths) > 1) {
            $this->prefetchForParametersMultiMonth($baseContext, $params, $dataMonths);
        } else {
            $this->prefetchForParameters($baseContext, $params);
        }

        foreach ($outletIds as $outletId) {
            $outletId = (int) $outletId;
            $context = array_merge($baseContext, [
                'outlet_ids' => [$outletId],
                'outlet_id' => $outletId,
            ]);

            foreach ($params as $param) {
                // Parameter employee-scope (mis. target kunjungan total) bukan nilai per outlet.
                if ($param->scope_type === 'employee') {
                    $grid[$outletId][$param->code] = null;
                    continue;
                }

                $grid[$outletId][$param->code] = ($dataMonths !== null && count($dataMonths) > 1)
                    ? $this->resolveAcrossMonths($param, $context, $dataMonths)
                    : $this->resolve($param, $context);
            }
        }

        return $grid;
    }

    /**
     * @param  list<int>  $outletIds
     */
    public function clearPersistentCaches(array $outletIds, string $periodMonth): void
    {
        foreach (array_unique(array_filter(array_map('intval', $outletIds))) as $outletId) {
            if ($outletId > 0) {
                Cache::forget($this->persistentAnalyzerCacheKey($outletId, $periodMonth));
            }
        }
    }

    private function persistentAnalyzerCacheKey(int $outletId, string $periodMonth): string
    {
        return 'kpi_outlet_analyzer:' . $outletId . ':' . $periodMonth;
    }

    /**
     * @param  list<int>  $outletIds
     */
    private function prefetchPettyCashLockBudgets(array $outletIds, int $year, int $month): void
    {
        $cacheKey = $this->scopeCacheKey($outletIds, sprintf('%04d-%02d', $year, $month)) . ':petty_lock';
        if (isset($this->pettyCashBudgetByOutletCache[$cacheKey])) {
            return;
        }

        $this->pettyCashBudgetByOutletCache[$cacheKey] = $this->pettyCashLockBudget
            ->lockBudgetsByOutlet($outletIds, $year, $month);
    }

    /**
     * @param  list<int>  $outletIds
     */
    public function prefetchAnalyzers(array $outletIds, string $periodMonth): void
    {
        foreach (array_unique(array_filter(array_map('intval', $outletIds))) as $outletId) {
            if ($outletId > 0) {
                $this->getAnalyzerData($outletId, $periodMonth);
            }
        }
    }

    /**
     * @param  array{outlet_id?: int|null, user_id?: int|null, period_month: string}  $context
     */
    public function resolve(KpiParameter $parameter, array $context): ?float
    {
        try {
            return $this->resolveValue($parameter, $context);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Resolve parameter dengan agregasi multi-bulan sesuai frequency (monthly / quarterly).
     *
     * @param  list<string>  $dataMonths  Daftar Y-m, urutan kronologis.
     */
    public function resolveAcrossMonths(KpiParameter $parameter, array $baseContext, array $dataMonths): ?float
    {
        $dataMonths = array_values(array_filter($dataMonths, fn (string $m) => preg_match('/^\d{4}-\d{2}$/', $m)));

        if ($dataMonths === []) {
            return null;
        }

        if (count($dataMonths) === 1) {
            return $this->resolve($parameter, $this->contextForDataMonth($baseContext, $dataMonths[0]));
        }

        if ($this->isMonthSpecificResolver($parameter)) {
            return $this->resolve(
                $parameter,
                $this->contextForDataMonth($baseContext, $dataMonths[array_key_last($dataMonths)]),
            );
        }

        try {
            $this->prefetchForParametersMultiMonth($baseContext, [$parameter], $dataMonths);

            $values = [];
            foreach ($dataMonths as $month) {
                $value = $this->resolve($parameter, $this->contextForDataMonth($baseContext, $month));
                if ($value !== null) {
                    $values[] = $value;
                }
            }

            return $this->aggregateFrequencyValues($values, $this->frequencyAggregationMethod($parameter));
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * @param  iterable<KpiParameter>  $parameters
     * @param  list<string>  $dataMonths
     */
    public function prefetchForParametersMultiMonth(array $baseContext, iterable $parameters, array $dataMonths): void
    {
        foreach (array_unique($dataMonths) as $month) {
            if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                $this->prefetchForParameters($this->contextForDataMonth($baseContext, $month), $parameters);
            }
        }
    }

    /**
     * @param  list<float>  $values
     */
    public function aggregateFrequencyValues(array $values, string $method): ?float
    {
        if ($values === []) {
            return null;
        }

        return match ($method) {
            'avg', 'average', 'mean' => round(array_sum($values) / count($values), 4),
            default => round(array_sum($values), 4),
        };
    }

    public function frequencyAggregationMethod(KpiParameter $parameter): string
    {
        $mapping = $parameter->erpMapping;
        $erpAgg = strtolower(trim((string) ($mapping?->aggregation ?? '')));

        if (in_array($erpAgg, ['avg', 'average', 'mean'], true)) {
            return 'avg';
        }

        if (in_array($erpAgg, ['count', 'sum'], true)) {
            return 'sum';
        }

        return match ((string) $parameter->data_type) {
            'percent' => 'avg',
            default => 'sum',
        };
    }

    /**
     * @param  array<string, mixed>  $baseContext
     * @return array<string, mixed>
     */
    public function contextForDataMonth(array $baseContext, string $dataMonth): array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $dataMonth)) {
            return $baseContext;
        }

        $calendar = $this->outletAnalyzer->calendarPeriod($dataMonth);
        $attendance = $this->outletAnalyzer->payrollPeriod($dataMonth);

        return array_merge($baseContext, [
            'data_period_month' => $dataMonth,
            'period_month' => $dataMonth,
            'period_start' => $calendar['start_date'],
            'period_end' => $calendar['end_date'],
            'attendance_start' => $attendance['start_date'],
            'attendance_end' => $attendance['end_date'],
        ]);
    }

    private function isMonthSpecificResolver(KpiParameter $parameter): bool
    {
        $key = (string) ($parameter->erpMapping?->resolver_key ?? '');

        return in_array($key, self::MONTH_SPECIFIC_RESOLVER_KEYS, true);
    }

    /**
     * @return list<string>
     */
    private function frequencyDataMonths(string $frequency, string $evaluationPeriodMonth): array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $evaluationPeriodMonth)) {
            return [];
        }

        $end = Carbon::createFromFormat('Y-m', $evaluationPeriodMonth)->subMonth();
        $monthCount = strtolower(trim($frequency ?: 'monthly')) === 'quarterly' ? 3 : 1;
        $months = [];

        for ($offset = $monthCount - 1; $offset >= 0; $offset--) {
            $months[] = $end->copy()->subMonths($offset)->format('Y-m');
        }

        return $months;
    }

    /**
     * Diagnosa kenapa nilai ERP bisa kosong / nol.
     *
     * @param  array{outlet_id?: int|null, user_id?: int|null, period_month: string}  $context
     * @return array<string, mixed>
     */
    public function diagnose(array $context): array
    {
        $outletIds = $this->outletIdsFromContext($context);
        $periodMonth = $this->dataPeriodMonthFromContext($context);
        $erpDataScope = (string) ($context['erp_data_scope'] ?? 'employee_outlet');
        /** @var list<string> $parameterCodes */
        $parameterCodes = array_values(array_unique(array_filter(
            array_map('strval', $context['parameter_codes'] ?? []),
        )));
        $usesParameter = static fn (string $code): bool => $parameterCodes === [] || in_array($code, $parameterCodes, true);

        $issues = [];
        $hints = [];

        if (!preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            $issues[] = 'Format periode tidak valid.';
        }

        if ($erpDataScope !== 'all_outlets' && empty($outletIds)) {
            $issues[] = 'Belum ada outlet dalam scope data ERP — pilih outlet di setting evaluasi.';
        }

        $scopeOutlets = DB::table('tbl_data_outlet')
            ->whereIn('id_outlet', $outletIds)
            ->select('id_outlet', 'nama_outlet', 'qr_code')
            ->orderBy('nama_outlet')
            ->get();

        $revenueMtd = null;
        $revenueMatch = null;
        $orderCount = null;
        $budgetAmount = null;

        if (!empty($outletIds) && preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            $useFullCalendarMonth = (bool) ($context['use_full_calendar_month'] ?? true);
            $revenueProbe = $this->queryOrderRevenue($outletIds, $periodMonth, ! $useFullCalendarMonth);
            $revenueMtd = $revenueProbe['total'];
            $revenueMatch = $revenueProbe['match'];
            $orderCount = $revenueProbe['count'];

            if ($orderCount === 0 && $usesParameter('D001')) {
                $hints[] = 'Tidak ada order POS untuk scope outlet di periode ' . $periodMonth
                    . ' — pastikan outlet yang dipilih benar dan punya transaksi.';
            }

            $year = (int) substr($periodMonth, 0, 4);
            $month = (int) substr($periodMonth, 5, 2);
            $budgetAmount = $this->resolveMonthlyBudget($outletIds, $month, $year);
            if ($budgetAmount === 0.0 && $usesParameter('D002')) {
                $hints[] = "Budget belum di-set di Revenue Targets (Target Pendapatan) atau outlet_monthly_budgets untuk {$periodMonth} — D002 akan 0.";
                $budgetAmount = null;
            }

            $usesManualCogs = $usesParameter('D048') || $usesParameter('D049') || $usesParameter('D050');
            if ($usesManualCogs && DB::getSchemaBuilder()->hasTable('manual_cogs_deviation_catcost')) {
                $manualHeaderExists = DB::table('manual_cogs_deviation_catcost')
                    ->where('month', $month)
                    ->where('year', $year)
                    ->exists();

                if (! $manualHeaderExists) {
                    $hints[] = "Manual COGS, Deviation & Catcost belum diinput untuk {$periodMonth} (bulan data KPI) — D048/D049/D050 akan kosong.";
                }
            }

            $usesCvcc = $usesParameter('D040') || $usesParameter('D041') || $usesParameter('D042')
                || $usesParameter('D053') || $usesParameter('D054') || $usesParameter('D055');
            if ($usesCvcc) {
                $userId = (int) ($context['user_id'] ?? 0);
                $cvccScope = $userId > 0 ? $this->resolveCvccRegionalScope($userId) : null;
                if ($cvccScope === null) {
                    $hints[] = 'Karyawan belum terdaftar di Regional Management — pembilang CVCC complaint (D040/D041/D042, D053/D054) tidak bisa dihitung (D055 total tetap dihitung tanpa regional).';
                }
            }

            if ($usesParameter('D026') && $outletIds !== []) {
                $withPlaceId = (int) DB::table('tbl_data_outlet')
                    ->whereIn('id_outlet', $outletIds)
                    ->whereNotNull('place_id')
                    ->where('place_id', '!=', '')
                    ->count();
                $missingPlaceId = count($outletIds) - $withPlaceId;
                if ($withPlaceId === 0) {
                    $hints[] = 'Outlet scope belum punya place_id — D026 fallback ke Manual Monthly Google Review (atau kosong jika manual belum diisi).';
                } elseif ($missingPlaceId > 0) {
                    $hints[] = "{$missingPlaceId} outlet tanpa place_id — D026 pakai Google Places untuk yang ada, sisanya fallback manual.";
                }
            }
        }

        if ($usesParameter('D014') && $this->hasTicketCategoriesTable()) {
            $complaintCats = (int) DB::table('ticket_categories')
                ->where(function ($q) {
                    $q->where('name', 'like', '%complaint%')
                        ->orWhere('name', 'like', '%komplain%')
                        ->orWhere('name', 'like', '%keluhan%');
                })
                ->count();

            if ($complaintCats === 0) {
                $hints[] = 'Tidak ada kategori ticket "complaint/komplain" — D014 akan 0.';
            }
        }

        return [
            'erp_data_scope' => $erpDataScope,
            'scope_label' => match ($erpDataScope) {
                'all_outlets' => 'Semua outlet operasional',
                'employee_outlet' => 'Outlet karyawan',
                'single_outlet' => '1 outlet',
                'multiple_outlets' => 'Beberapa outlet',
                default => $erpDataScope,
            },
            'scope_outlet_ids' => $outletIds,
            'scope_outlet_count' => count($outletIds),
            'scope_outlet_names' => $scopeOutlets->pluck('nama_outlet')->all(),
            'scope_outlet_names_preview' => $erpDataScope === 'all_outlets' && $scopeOutlets->count() > 8
                ? $scopeOutlets->take(8)->pluck('nama_outlet')->push('… +' . ($scopeOutlets->count() - 8) . ' outlet lainnya')->all()
                : $scopeOutlets->pluck('nama_outlet')->all(),
            'evaluation_period_month' => (string) ($context['evaluation_period_month'] ?? ''),
            'data_period_month' => $periodMonth,
            'data_period_start' => (string) ($context['period_start'] ?? ''),
            'data_period_end' => (string) ($context['period_end'] ?? ''),
            'period_month' => $periodMonth,
            'order_count' => $orderCount,
            'revenue_mtd' => $revenueMtd,
            'revenue_match_kode' => $revenueMatch,
            'budget_amount' => $budgetAmount,
            'issues' => $issues,
            'hints' => $hints,
        ];
    }

    /**
     * @param  array{outlet_ids?: list<int>, outlet_id?: int|null, user_id?: int|null, period_month: string, erp_data_scope?: string}  $context
     */
    private function resolveValue(KpiParameter $parameter, array $context): ?float
    {
        $mapping = $parameter->erpMapping;
        if (!$mapping || $mapping->status !== 'A') {
            return null;
        }

        $outletIds = $this->outletIdsFromContext($context);
        $periodMonth = $this->dataPeriodMonthFromContext($context);

        if (!preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            return null;
        }

        $period = $this->outletAnalyzer->calendarPeriod($periodMonth);
        $year = (int) substr($periodMonth, 0, 4);
        $month = (int) substr($periodMonth, 5, 2);
        $useFullCalendarMonth = (bool) ($context['use_full_calendar_month'] ?? true);
        $attendanceStart = (string) ($context['attendance_start'] ?? $this->outletAnalyzer->payrollPeriod($periodMonth)['start_date']);
        $attendanceEnd = (string) ($context['attendance_end'] ?? $this->outletAnalyzer->payrollPeriod($periodMonth)['end_date']);

        $aggregation = strtolower(trim((string) ($mapping->aggregation ?? 'sum')));
        $isCvccResolver = str_starts_with((string) $mapping->resolver_key, 'cvcc_');

        if ($parameter->scope_type !== 'employee' && empty($outletIds) && ! $isCvccResolver) {
            return null;
        }

        $standalone = match ($mapping->resolver_key) {
            'daily_revenue_forecast' => $this->resolveOrderPosMetric($outletIds, $periodMonth, $aggregation, $useFullCalendarMonth),
            'pos_order_count' => $this->resolveOrderPosMetric($outletIds, $periodMonth, 'count', $useFullCalendarMonth),
            'daily_revenue_forecast_budget' => $this->resolveMonthlyBudget($outletIds, $month, $year),
            'petty_cash_lock_budget' => $this->pettyCashLockBudget->sumLockBudgetForOutlets($outletIds, $year, $month),
            'training_compliance' => $this->resolveTrainingCompliance((int) ($context['user_id'] ?? 0), $attendanceStart, $attendanceEnd),
            'just_academy_training_completion' => $this->resolveJustAcademyTrainingCompletion(
                (int) ($context['user_id'] ?? 0),
                $periodMonth,
            ),
            'just_academy_competency_assessment_score' => $this->resolveJustAcademyCompetencyAssessmentScore(
                (int) ($context['user_id'] ?? 0),
                $periodMonth,
            ),
            'qa2_audit1_score' => $this->resolveQa2Audit1Score(
                $outletIds,
                $period['start_date'],
                $period['end_date'],
                null,
                (int) ($context['user_id'] ?? 0),
                true,
            ),
            'qa2_recipe_compliance_score' => $this->resolveQa2RecipeComplianceScore(
                $outletIds,
                $period['start_date'],
                $period['end_date'],
            ),
            'ticket_complaint_count' => $this->resolveTicketCount(
                $outletIds,
                $period['start_date'],
                $period['end_date'],
                'complaint',
                null,
                (int) ($context['user_id'] ?? 0),
            ),
            'ticket_improvement_closed' => $this->resolveTicketCount(
                $outletIds,
                $period['start_date'],
                $period['end_date'],
                'improvement',
                true,
                (int) ($context['user_id'] ?? 0),
            ),
            'ticket_improvement_total' => $this->resolveTicketCount(
                $outletIds,
                $period['start_date'],
                $period['end_date'],
                'improvement',
                false,
                (int) ($context['user_id'] ?? 0),
            ),
            'regional_target_outlet_visits' => $this->resolveRegionalTargetOutletVisits((int) ($context['user_id'] ?? 0)),
            'regional_visit_report' => $this->resolveRegionalUserVisitCount(
                $outletIds,
                $period['start_date'],
                $period['end_date'],
                (int) ($context['user_id'] ?? 0),
            ),
            'retail_petty_cash_usage' => $this->resolveRetailPettyCashUsage($outletIds, $periodMonth),
            'manual_cogs_percent' => $this->resolveManualOutletPercent(
                'manual_cogs_deviation_catcost',
                'manual_cogs_deviation_catcost_items',
                'cogs_percent',
                $outletIds,
                $month,
                $year,
            ),
            'manual_deviation_percent' => $this->resolveManualOutletPercent(
                'manual_cogs_deviation_catcost',
                'manual_cogs_deviation_catcost_items',
                'deviation_percent',
                $outletIds,
                $month,
                $year,
            ),
            'manual_catcost_percent' => $this->resolveManualOutletPercent(
                'manual_cogs_deviation_catcost',
                'manual_cogs_deviation_catcost_items',
                'catcost_percent',
                $outletIds,
                $month,
                $year,
            ),
            'manual_lost_breakage_percent' => $this->resolveManualOutletPercent(
                'asset_manual_monthly_lost_breakage',
                'asset_manual_monthly_lost_breakage_items',
                'lost_breakage_percent',
                $outletIds,
                $month,
                $year,
            ),
            'manual_labor_cost_percent' => $this->resolveManualOutletPercent(
                'manual_monthly_labor_cost',
                'manual_monthly_labor_cost_items',
                'labor_cost_percent',
                $outletIds,
                $month,
                $year,
            ),
            'manual_google_review_rating_avg' => $this->resolveManualGoogleReviewRatingAvg(
                $outletIds,
                $month,
                $year,
            ),
            'upselling_actual_fb_revenue' => $this->resolveUpsellingActualFbRevenue($outletIds, $month, $year),
            'upselling_target_fb_revenue' => $this->resolveUpsellingTargetFbRevenue($outletIds, $month, $year),
            'outlet_avg_check_data_month' => $this->resolveOutletSalesAvgCheckPerPax($outletIds, $periodMonth),
            'outlet_avg_check_prev_month' => $this->resolveOutletSalesAvgCheckPerPax(
                $outletIds,
                Carbon::createFromFormat('Y-m', $periodMonth)->subMonth()->format('Y-m'),
            ),
            'employee_induction_on_time_percent' => $this->resolveEmployeeInductionOnTimePercent(
                $outletIds,
                $periodMonth,
                (int) ($context['user_id'] ?? 0),
            ),
            'employee_coaching_person_count' => $this->resolveEmployeeCoachingPersonCount(
                (int) ($context['user_id'] ?? 0),
                $outletIds,
                $periodMonth,
            ),
            'sop_development_completion_percent' => $this->resolveSopDevelopmentCompletionPercent(
                (int) ($context['user_id'] ?? 0),
                $periodMonth,
            ),
            'npd_approved_product_count' => $this->resolveNpdApprovedProductCount(
                (int) ($context['user_id'] ?? 0),
                $periodMonth,
            ),
            'competitor_benchmark_execution_count' => $this->resolveCompetitorBenchmarkExecutionCount(
                (int) ($context['user_id'] ?? 0),
                $periodMonth,
            ),
            'fb_product_calibration_completion_percent' => $this->resolveFbProductCalibrationCompletionPercent(
                (int) ($context['user_id'] ?? 0),
                $outletIds,
                $period['start_date'],
                $period['end_date'],
            ),
            'cvcc_avg_resolution_hours' => $this->resolveCvccAvgResolutionHours(
                (int) ($context['user_id'] ?? 0),
                $period['start_date'],
                $period['end_date'],
                $this->singleOutletIdFromContext($context),
                $outletIds,
            ),
            'cvcc_service_negative_complaint_count' => $this->resolveCvccDivisionNegativeComplaintCount(
                (int) ($context['user_id'] ?? 0),
                $period['start_date'],
                $period['end_date'],
                'service',
                $this->singleOutletIdFromContext($context),
                $outletIds,
            ),
            'cvcc_service_complaint_count' => $this->resolveCvccDivisionNegativeComplaintCount(
                (int) ($context['user_id'] ?? 0),
                $period['start_date'],
                $period['end_date'],
                'service',
                $this->singleOutletIdFromContext($context),
                $outletIds,
            ),
            'cvcc_beverage_complaint_count' => $this->resolveCvccDivisionNegativeComplaintCount(
                (int) ($context['user_id'] ?? 0),
                $period['start_date'],
                $period['end_date'],
                'bar',
                $this->singleOutletIdFromContext($context),
                $outletIds,
            ),
            'cvcc_food_complaint_count' => $this->resolveCvccDivisionNegativeComplaintCount(
                (int) ($context['user_id'] ?? 0),
                $period['start_date'],
                $period['end_date'],
                'kitchen',
                $this->singleOutletIdFromContext($context),
                $outletIds,
            ),
            'cvcc_total_review_count' => $this->resolveCvccTotalReviewCount(
                (int) ($context['user_id'] ?? 0),
                $period['start_date'],
                $period['end_date'],
                $this->singleOutletIdFromContext($context),
                $outletIds,
            ),
            default => null,
        };

        if ($standalone !== null || in_array($mapping->resolver_key, [
            'daily_revenue_forecast',
            'pos_order_count',
            'daily_revenue_forecast_budget',
            'petty_cash_lock_budget',
            'training_compliance',
            'just_academy_training_completion',
            'just_academy_competency_assessment_score',
            'qa2_audit1_score',
            'qa2_recipe_compliance_score',
            'ticket_complaint_count',
            'ticket_improvement_closed',
            'ticket_improvement_total',
            'regional_target_outlet_visits',
            'regional_visit_report',
            'retail_petty_cash_usage',
            'manual_cogs_percent',
            'manual_deviation_percent',
            'manual_catcost_percent',
            'manual_lost_breakage_percent',
            'manual_labor_cost_percent',
            'manual_google_review_rating_avg',
            'upselling_actual_fb_revenue',
            'upselling_target_fb_revenue',
            'outlet_avg_check_data_month',
            'outlet_avg_check_prev_month',
            'employee_induction_on_time_percent',
            'employee_coaching_person_count',
            'sop_development_completion_percent',
            'npd_approved_product_count',
            'competitor_benchmark_execution_count',
            'fb_product_calibration_completion_percent',
            'cvcc_avg_resolution_hours',
            'cvcc_service_negative_complaint_count',
            'cvcc_service_complaint_count',
            'cvcc_beverage_complaint_count',
            'cvcc_food_complaint_count',
            'cvcc_total_review_count',
        ], true)) {
            return $standalone;
        }

        return match ($mapping->resolver_key) {
            'cost_report_cogs' => $this->sumAnalyzerPath($outletIds, $periodMonth, ['fj_inventory', 'line_total']),
            'outlet_analyzer_payroll' => $this->sumAnalyzerPath($outletIds, $periodMonth, ['payroll', 'total_gaji']),
            'outlet_analyzer_petty_cash' => $this->sumAnalyzerPath($outletIds, $periodMonth, ['petty_cash', 'total']),
            'outlet_internal_use_waste' => $this->sumCategoryCost($outletIds, $periodMonth, $parameter->code),
            'lost_breakage' => $this->sumCategoryCostByType($outletIds, $periodMonth, 'stock_cut'),
            'guest_comment_gsi' => $this->sumAnalyzerPath($outletIds, $periodMonth, ['guest_comment_gsi', 'total_forms']),
            default => null,
        };
    }

    /**
     * @param  array{outlet_ids?: list<int>, outlet_id?: int|null}  $context
     * @return list<int>
     */
    private function outletIdsFromContext(array $context): array
    {
        if (!empty($context['outlet_ids']) && is_array($context['outlet_ids'])) {
            return array_values(array_unique(array_filter(array_map('intval', $context['outlet_ids']))));
        }

        $id = (int) ($context['outlet_id'] ?? 0);

        return $id > 0 ? [$id] : [];
    }

    /**
     * @param  list<int>  $outletIds
     * @param  list<string>  $path
     */
    private function sumAnalyzerPath(array $outletIds, string $periodMonth, array $path): ?float
    {
        $total = 0.0;
        $found = false;

        foreach ($outletIds as $outletId) {
            $analyzer = $this->getAnalyzerData((int) $outletId, $periodMonth);
            if ($analyzer === null) {
                continue;
            }

            $value = $analyzer;
            foreach ($path as $key) {
                $value = is_array($value) ? ($value[$key] ?? null) : null;
                if ($value === null) {
                    break;
                }
            }

            if (is_numeric($value)) {
                $total += (float) $value;
                $found = true;
            }
        }

        return $found ? round($total, 2) : null;
    }

    /**
     * @param  list<int>  $outletIds
     */
    private function sumCategoryCost(array $outletIds, string $periodMonth, string $parameterCode): ?float
    {
        return match ($parameterCode) {
            'D005' => $this->sumCategoryCostByType($outletIds, $periodMonth, 'waste'),
            'D006' => $this->sumCategoryCostByType($outletIds, $periodMonth, 'spoil'),
            default => $this->sumAnalyzerPath($outletIds, $periodMonth, ['category_cost_outlet', 'total']),
        };
    }

    /**
     * @param  list<int>  $outletIds
     */
    private function sumCategoryCostByType(array $outletIds, string $periodMonth, string $type): ?float
    {
        $total = 0.0;
        $found = false;

        foreach ($outletIds as $outletId) {
            $analyzer = $this->getAnalyzerData((int) $outletId, $periodMonth);
            if ($analyzer === null) {
                continue;
            }

            foreach ($analyzer['category_cost_outlet']['modes'] ?? [] as $mode) {
                if (($mode['key'] ?? '') === $type) {
                    $total += (float) ($mode['amount'] ?? 0);
                    $found = true;
                    break;
                }
            }
        }

        return $found ? round($total, 2) : null;
    }

    /**
     * Revenue bulan kalender penuh (sum) atau jumlah order POS sesuai aggregation.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveOrderPosMetric(
        array $outletIds,
        string $periodMonth,
        string $aggregation = 'sum',
        bool $useFullCalendarMonth = false,
    ): ?float {
        if (empty($outletIds)) {
            return null;
        }

        $result = $this->queryOrderRevenue($outletIds, $periodMonth, ! $useFullCalendarMonth);
        if ($result['match'] === null) {
            return null;
        }

        return match (strtolower(trim($aggregation))) {
            'count' => (float) $result['count'],
            'avg' => $result['count'] > 0 ? round($result['total'] / $result['count'], 2) : null,
            default => $result['total'],
        };
    }
    /**
     * @param  list<int>  $outletIds
     * @return array{total: float, count: int, match: string|null}
     */
    private function queryOrderRevenue(array $outletIds, string $periodMonth, bool $mtdOnly = true): array
    {
        $cacheKey = $this->scopeCacheKey($outletIds, $periodMonth) . ($mtdOnly ? ':mtd' : ':full');
        if (isset($this->revenueCache[$cacheKey])) {
            return $this->revenueCache[$cacheKey];
        }

        $empty = ['total' => 0.0, 'count' => 0, 'match' => null];
        if (empty($outletIds) || !preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            return $this->revenueCache[$cacheKey] = $empty;
        }

        $outlets = DB::table('tbl_data_outlet')
            ->whereIn('id_outlet', array_unique(array_filter(array_map('intval', $outletIds))))
            ->select('id_outlet', 'nama_outlet', 'qr_code')
            ->get();

        if ($outlets->isEmpty()) {
            return $this->revenueCache[$cacheKey] = $empty;
        }

        $year = (int) substr($periodMonth, 0, 4);
        $month = (int) substr($periodMonth, 5, 2);

        $orderQuery = DB::table('orders')
            ->where('status', '!=', 'cancelled')
            ->where('grand_total', '>', 0);

        if ($mtdOnly) {
            $currentDate = Carbon::now();
            $mtdEndDay = ($currentDate->year === $year && $currentDate->month === $month)
                ? $currentDate->day
                : Carbon::create($year, $month, 1)->daysInMonth;

            $orderQuery->whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->whereDay('created_at', '<=', $mtdEndDay);
        } else {
            $period = $this->outletAnalyzer->calendarPeriod($periodMonth);
            $orderQuery->whereDate('created_at', '>=', $period['start_date'])
                ->whereDate('created_at', '<=', $period['end_date']);
        }

        /** @var \Illuminate\Support\Collection<string, object{total: float, cnt: int}> $aggregates */
        $aggregates = $orderQuery
            ->select('kode_outlet', DB::raw('SUM(grand_total) as total'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('kode_outlet')
            ->get()
            ->keyBy(fn ($row) => strtolower(trim((string) $row->kode_outlet)));

        $total = 0.0;
        $count = 0;
        $matches = [];

        foreach ($outlets as $outlet) {
            $outletId = (int) $outlet->id_outlet;
            $candidates = array_values(array_unique(array_filter([
                trim((string) ($outlet->qr_code ?? '')),
                trim((string) ($outlet->nama_outlet ?? '')),
                (string) $outletId,
            ])));

            $matched = false;
            foreach ($candidates as $code) {
                $row = $aggregates->get(strtolower($code));
                if ($row) {
                    $total += (float) $row->total;
                    $count += (int) $row->cnt;
                    $matches[] = $code;
                    $matched = true;
                    break;
                }
            }

            if ($matched) {
                continue;
            }

            $qrCode = trim((string) ($outlet->qr_code ?? ''));
            if ($qrCode === '') {
                continue;
            }

            $joined = DB::table('orders')
                ->join('tbl_data_outlet as o', 'orders.kode_outlet', '=', 'o.qr_code')
                ->where('o.id_outlet', $outletId)
                ->where('orders.status', '!=', 'cancelled')
                ->where('orders.grand_total', '>', 0);

            if ($mtdOnly) {
                $currentDate = Carbon::now();
                $mtdEndDay = ($currentDate->year === $year && $currentDate->month === $month)
                    ? $currentDate->day
                    : Carbon::create($year, $month, 1)->daysInMonth;

                $joined->whereYear('orders.created_at', $year)
                    ->whereMonth('orders.created_at', $month)
                    ->whereDay('orders.created_at', '<=', $mtdEndDay);
            } else {
                $period = $this->outletAnalyzer->calendarPeriod($periodMonth);
                $joined->whereDate('orders.created_at', '>=', $period['start_date'])
                    ->whereDate('orders.created_at', '<=', $period['end_date']);
            }

            $joinedCount = (int) (clone $joined)->count();
            if ($joinedCount > 0) {
                $total += (float) (clone $joined)->sum('orders.grand_total');
                $count += $joinedCount;
                $matches[] = $qrCode !== '' ? $qrCode : "join:{$outletId}";
            }
        }

        return $this->revenueCache[$cacheKey] = [
            'total' => round($total, 2),
            'count' => $count,
            'match' => $matches !== [] ? implode(', ', array_unique($matches)) : null,
        ];
    }

    private function nullableAmount(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }

    public function clearCache(): void
    {
        $this->analyzerCache = [];
        $this->revenueCache = [];
        $this->budgetCache = [];
        $this->ticketCountCache = [];
        $this->improvementTicketStatsCache = [];
        $this->pettyCashBudgetByOutletCache = [];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getAnalyzerData(int $outletId, string $periodMonth): ?array
    {
        $cacheKey = "{$outletId}:{$periodMonth}";
        if (isset($this->analyzerCache[$cacheKey])) {
            return $this->analyzerCache[$cacheKey];
        }

        $persistentKey = $this->persistentAnalyzerCacheKey($outletId, $periodMonth);
        $data = Cache::remember(
            $persistentKey,
            now()->addMinutes(self::PERSISTENT_ANALYZER_CACHE_TTL_MINUTES),
            fn () => $this->outletAnalyzer->analyzeForKpi($outletId, $periodMonth),
        );

        if ($data === null) {
            return null;
        }

        $this->analyzerCache[$cacheKey] = $data;

        return $data;
    }

    /**
     * @param  list<int>  $outletIds
     */
    private function scopeCacheKey(array $outletIds, string $periodMonth): string
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $outletIds))));
        sort($ids);

        return implode(',', $ids) . ':' . $periodMonth;
    }

    /**
     * @param  list<int>  $outletIds
     */
    private function resolveMonthlyBudget(array $outletIds, int $month, int $year): ?float
    {
        if (empty($outletIds)) {
            return null;
        }

        $cacheKey = $this->scopeCacheKey($outletIds, "{$year}-" . str_pad((string) $month, 2, '0', STR_PAD_LEFT)) . ':budget';
        if (array_key_exists($cacheKey, $this->budgetCache)) {
            return $this->budgetCache[$cacheKey];
        }

        $outletIdList = array_values(array_unique(array_filter(array_map('intval', $outletIds))));
        $monthStart = sprintf('%04d-%02d-01', $year, $month);

        $revenueTargetTotal = 0.0;
        $hasRevenueTarget = false;
        foreach ($outletIdList as $outletId) {
            if ($outletId <= 0) {
                continue;
            }

            $header = DB::table('outlet_revenue_target_headers')
                ->where('outlet_id', $outletId)
                ->where('target_month', $monthStart)
                ->first(['id', 'monthly_target']);

            if ($header === null) {
                continue;
            }

            $amount = (float) ($header->monthly_target ?? 0);
            if ($amount <= 0) {
                $amount = (float) (DB::table('outlet_revenue_target_details')
                    ->where('header_id', $header->id)
                    ->sum('forecast_revenue') ?? 0);
            }

            if ($amount > 0) {
                $hasRevenueTarget = true;
                $revenueTargetTotal += $amount;
            }
        }

        if ($hasRevenueTarget) {
            return $this->budgetCache[$cacheKey] = round($revenueTargetTotal, 2);
        }

        $qrCodes = DB::table('tbl_data_outlet')
            ->whereIn('id_outlet', $outletIdList)
            ->pluck('qr_code')
            ->map(fn ($qr) => trim((string) $qr))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($qrCodes === []) {
            return $this->budgetCache[$cacheKey] = 0.0;
        }

        $budgets = DB::table('outlet_monthly_budgets')
            ->whereIn('outlet_qr_code', $qrCodes)
            ->where('month', $month)
            ->where('year', $year)
            ->pluck('budget_amount');

        if ($budgets->isEmpty()) {
            return $this->budgetCache[$cacheKey] = 0.0;
        }

        return $this->budgetCache[$cacheKey] = round((float) $budgets->sum(), 2);
    }

    private function resolveRegionalTargetOutletVisits(int $userId): ?float
    {
        if ($userId <= 0) {
            return null;
        }

        $assignment = UserRegional::where('user_id', $userId)->first();
        if ($assignment === null) {
            return null;
        }

        $targets = $assignment->outlet_visit_targets ?? [];
        if (is_string($targets)) {
            $decoded = json_decode($targets, true);
            $targets = is_array($decoded) ? $decoded : [];
        }
        if (is_array($targets) && $targets !== []) {
            $sum = (int) collect($targets)->sum(fn ($row) => (int) ($row['target_visits'] ?? 0));

            return $sum > 0 ? (float) $sum : null;
        }

        $target = $assignment->target_outlet_visits;
        if ($target === null || $target === '') {
            return null;
        }

        return (float) $target;
    }

    /**
     * Kunjungan (hari) di outlet yang di-set di Regional Management saja.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveRegionalUserVisitCount(array $outletIds, string $startDate, string $endDate, int $userId): ?float
    {
        if ($userId <= 0) {
            return null;
        }

        // Harus terdaftar Regional Management (punya target visit).
        $assignment = UserRegional::where('user_id', $userId)->first();
        if ($assignment === null) {
            return null;
        }

        if ($this->regionalTargetOutletIds($assignment) === []) {
            return null;
        }

        // Semua hari kunjungan ke outlet manapun (termasuk backup di luar area target).
        // Sebelumnya hanya outlet di outlet_visit_targets — visit backup tidak masuk D021.
        $stats = $this->regionalVisits->getVisitStats([$userId], $startDate, $endDate);

        return (float) ($stats['summary']['total_visit_days'] ?? 0);
    }

    /**
     * @return list<int>
     */
    private function regionalTargetOutletIds(UserRegional $assignment): array
    {
        $targets = $assignment->outlet_visit_targets ?? [];
        if (is_string($targets)) {
            $decoded = json_decode($targets, true);
            $targets = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($targets)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(fn ($row) => (int) ($row['outlet_id'] ?? 0), $targets),
            fn (int $id) => $id > 0,
        )));
    }

    private function resolveTrainingCompliance(int $userId, string $start, string $end): ?float
    {
        if ($userId <= 0) {
            return null;
        }

        if (!$this->hasTrainingTable()) {
            return null;
        }

        $stats = DB::table('training_assignments')
            ->where('user_id', $userId)
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed')
            ->first();

        $total = (int) ($stats->total ?? 0);
        if ($total === 0) {
            return null;
        }

        return round(((int) ($stats->completed ?? 0) / $total) * 100, 2);
    }

    /**
     * User + bawahan untuk scope training Just Academy / calibration.
     * Sumber: Regional Management (user_regional.supervisor_position_id = jabatan user),
     * hanya user status aktif (A). Tidak memakai pohon jabatan org chart
     * (supaya jabatan lain di bawah GM, mis. Chief Engineering, tidak ikut).
     *
     * @return list<int>
     */
    private function resolveTrainingScopeUserIds(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $user = DB::table('users')->where('id', $userId)->first(['id', 'id_jabatan', 'status']);
        if (! $user) {
            return [];
        }

        $scopeIds = [(int) $user->id];
        $jabatanId = (int) ($user->id_jabatan ?? 0);

        if (
            $jabatanId <= 0
            || ! DB::getSchemaBuilder()->hasTable('user_regional')
            || ! DB::getSchemaBuilder()->hasColumn('user_regional', 'supervisor_position_id')
        ) {
            return $scopeIds;
        }

        $regionalUserIds = DB::table('user_regional as ur')
            ->join('users as u', 'u.id', '=', 'ur.user_id')
            ->where('ur.supervisor_position_id', $jabatanId)
            ->where('u.status', 'A')
            ->pluck('ur.user_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0 && $id !== (int) $user->id)
            ->values()
            ->all();

        return array_values(array_unique(array_merge($scopeIds, $regionalUserIds)));
    }

    /**
     * Training plan yang overlap bulan data KPI saja (bukan sampai bulan penilaian).
     * trainerOnly: hanya jadwal di mana user adalah trainer internal (bukan created_by / bawahan).
     * Selain itu: dibuat oleh atau trainer = user + bawahan langsung.
     *
     * @return list<int>
     */
    private function resolveJustAcademyScopedScheduleIds(
        int $userId,
        string $periodMonth,
        ?string $categoryName = null,
        ?string $evaluationMonth = null,
        bool $trainerOnly = false,
    ): array {
        if ($userId <= 0 || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            return [];
        }

        if (! DB::getSchemaBuilder()->hasTable('ja_schedules')) {
            return [];
        }

        $scopeUserIds = $trainerOnly ? [$userId] : $this->resolveTrainingScopeUserIds($userId);
        if ($scopeUserIds === []) {
            return [];
        }

        $rangeStart = sprintf('%s-01 00:00:00', $periodMonth);
        // Window KPI = bulan data saja. $evaluationMonth diabaikan (tetap di signature untuk kompatibilitas call site lama).
        unset($evaluationMonth);
        $rangeEnd = date('Y-m-t 23:59:59', strtotime($periodMonth . '-01'));

        $query = DB::table('ja_schedules as s')
            ->whereIn('s.status', ['published', 'ongoing', 'completed'])
            ->where('s.start_at', '<=', $rangeEnd)
            ->whereRaw('COALESCE(s.end_at, s.start_at) >= ?', [$rangeStart]);

        if ($trainerOnly) {
            if (! DB::getSchemaBuilder()->hasTable('ja_schedule_trainers')) {
                return [];
            }

            $query->whereIn('s.id', function ($sub) use ($scopeUserIds) {
                $sub->from('ja_schedule_trainers')
                    ->whereIn('user_id', $scopeUserIds)
                    ->where(function ($trainer) {
                        $trainer->where('trainer_type', 'internal')
                            ->orWhereNull('trainer_type')
                            ->orWhere('trainer_type', '');
                    })
                    ->select('schedule_id');
            });
        } else {
            $query->where(function ($q) use ($scopeUserIds) {
                $q->whereIn('s.created_by', $scopeUserIds);

                if (DB::getSchemaBuilder()->hasTable('ja_schedule_trainers')) {
                    $q->orWhereIn('s.id', function ($sub) use ($scopeUserIds) {
                        $sub->from('ja_schedule_trainers')
                            ->whereIn('user_id', $scopeUserIds)
                            ->where(function ($trainer) {
                                $trainer->where('trainer_type', 'internal')
                                    ->orWhereNull('trainer_type')
                                    ->orWhere('trainer_type', '');
                            })
                            ->select('schedule_id');
                    });
                }
            });
        }

        if (
            $categoryName !== null
            && DB::getSchemaBuilder()->hasTable('ja_programs')
            && DB::getSchemaBuilder()->hasTable('ja_categories')
        ) {
            $needle = strtolower(trim($categoryName));
            $like = '%' . $needle . '%';
            $query->whereIn('s.program_id', function ($sub) use ($needle, $like) {
                $sub->from('ja_programs as p')
                    ->leftJoin('ja_categories as c', 'c.id', '=', 'p.category_id')
                    ->where(function ($w) use ($needle, $like) {
                        $w->whereRaw('LOWER(TRIM(c.name)) = ?', [$needle])
                            ->orWhereRaw('LOWER(c.name) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(p.title) LIKE ?', [$like]);
                    })
                    ->select('p.id');
            });
        }

        return $query
            ->pluck('s.id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * % modul selesai oleh semua peserta pada satu jadwal training.
     * Pakai item wajib; jika tidak ada yang ditandai wajib, seluruh curriculum dihitung.
     * Tidak ada peserta = 0% (training sudah dijadwalkan, belum ada completion).
     */
    private function calculateJustAcademyScheduleModuleCompletionPercent(int $scheduleId): ?float
    {
        [$completed, $total] = $this->countJustAcademyScheduleModuleCompletion($scheduleId);
        if ($total === 0) {
            return null;
        }

        return round(($completed / $total) * 100, 2);
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function getJustAcademyScheduleCurriculumItems(int $scheduleId)
    {
        $itemsQuery = DB::table('ja_program_items as pi')
            ->join('ja_schedules as s', 's.program_id', '=', 'pi.program_id')
            ->where('s.id', $scheduleId)
            ->select('pi.item_type', 'pi.material_id', 'pi.quiz_id', 'pi.is_required');

        $requiredItems = (clone $itemsQuery)->where('pi.is_required', 1)->get();

        return $requiredItems->isNotEmpty() ? $requiredItems : $itemsQuery->get();
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function countJustAcademyScheduleModuleCompletion(int $scheduleId): array
    {
        $items = $this->getJustAcademyScheduleCurriculumItems($scheduleId);
        if ($items->isEmpty()) {
            return [0, 0];
        }

        $participantIds = DB::table('ja_schedule_participants')
            ->where('schedule_id', $scheduleId)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $itemCount = $items->count();
        if ($participantIds === []) {
            return [0, $itemCount];
        }

        $materialIds = $items->where('item_type', 'material')->pluck('material_id')->filter()->map(fn ($id) => (int) $id)->unique()->all();
        $quizIds = $items->where('item_type', 'quiz')->pluck('quiz_id')->filter()->map(fn ($id) => (int) $id)->unique()->all();

        $materialDone = [];
        if ($materialIds !== [] && DB::getSchemaBuilder()->hasTable('ja_material_progress')) {
            $rows = DB::table('ja_material_progress')
                ->where('schedule_id', $scheduleId)
                ->whereIn('user_id', $participantIds)
                ->whereIn('material_id', $materialIds)
                ->get(['user_id', 'material_id']);
            foreach ($rows as $row) {
                $materialDone[(int) $row->user_id . ':' . (int) $row->material_id] = true;
            }
        }

        $quizDone = [];
        if ($quizIds !== [] && DB::getSchemaBuilder()->hasTable('ja_quiz_attempts')) {
            $rows = DB::table('ja_quiz_attempts')
                ->where('schedule_id', $scheduleId)
                ->whereIn('user_id', $participantIds)
                ->whereIn('quiz_id', $quizIds)
                ->whereNotNull('submitted_at')
                ->get(['user_id', 'quiz_id']);
            foreach ($rows as $row) {
                $quizDone[(int) $row->user_id . ':' . (int) $row->quiz_id] = true;
            }
        }

        $completed = 0;
        $total = 0;
        foreach ($participantIds as $participantId) {
            foreach ($items as $item) {
                $total++;
                if ($item->item_type === 'material' && $item->material_id) {
                    if (! empty($materialDone[$participantId . ':' . (int) $item->material_id])) {
                        $completed++;
                    }
                    continue;
                }

                if ($item->item_type === 'quiz' && $item->quiz_id && ! empty($quizDone[$participantId . ':' . (int) $item->quiz_id])) {
                    $completed++;
                }
            }
        }

        return [$completed, $total];
    }

    /**
     * Just Academy — completion training.
     * D018 (method null) & D019 (Competency Assessment):
     * % jadwal yang di-conduct (status completed) dari training plan
     * yang dibuat user evaluasi + bawahan langsung di bulan data KPI.
     * Contoh: buat 10, conduct 5 → 50%.
     * D019 hanya menghitung plan method Competency Assessment.
     */
    private function resolveJustAcademyTrainingCompletion(
        int $userId,
        string $periodMonth,
        ?string $methodName = null,
        ?string $evaluationMonth = null,
    ): ?float {
        if ($userId <= 0 || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            return null;
        }

        return $this->resolveJustAcademyCreatedScheduleConductPercent(
            $userId,
            $periodMonth,
            null,
            $methodName,
        );
    }

    /**
     * (jadwal created_by user/bawahan berstatus completed) /
     * (jadwal created_by user/bawahan published|ongoing|completed) × 100
     * pada bulan data KPI saja.
     * Opsional filter method/category (mis. Competency Assessment untuk D019).
     * Tidak ada jadwal dibuat di periode = 100%.
     */
    private function resolveJustAcademyCreatedScheduleConductPercent(
        int $userId,
        string $periodMonth,
        ?string $evaluationMonth = null,
        ?string $methodName = null,
    ): ?float {
        $schedules = $this->listJustAcademyCreatedConductSchedules(
            $userId,
            $periodMonth,
            null,
            $methodName,
        );

        if ($schedules === null) {
            return null;
        }

        $total = count($schedules);
        if ($total === 0) {
            return 100.0;
        }

        $conducted = count(array_filter($schedules, fn (array $row) => $row['conducted']));

        return round(($conducted / $total) * 100, 2);
    }

    /**
     * Daftar training plan yang masuk perhitungan conduct (D018/D019).
     *
     * @return list<array{
     *     id: int,
     *     title: string,
     *     status: string,
     *     conducted: bool,
     *     created_by: int,
     *     created_by_name: string,
     *     method_name: string|null,
     *     start_at: string|null,
     *     end_at: string|null
     * }>|null  null jika tabel Just Academy tidak ada
     */
    public function listJustAcademyCreatedConductSchedules(
        int $userId,
        string $periodMonth,
        ?string $evaluationMonth = null,
        ?string $methodName = null,
    ): ?array {
        if ($userId <= 0 || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            return [];
        }

        if (! DB::getSchemaBuilder()->hasTable('ja_schedules')) {
            return null;
        }

        $scopeUserIds = $this->resolveTrainingScopeUserIds($userId);
        if ($scopeUserIds === []) {
            return [];
        }

        $rangeStart = sprintf('%s-01 00:00:00', $periodMonth);
        // Window KPI = bulan data saja. $evaluationMonth diabaikan (kompatibilitas call site lama).
        unset($evaluationMonth);
        $rangeEnd = date('Y-m-t 23:59:59', strtotime($periodMonth . '-01'));

        $query = DB::table('ja_schedules as s')
            ->leftJoin('users as u', 'u.id', '=', 's.created_by')
            ->leftJoin('ja_programs as p', 'p.id', '=', 's.program_id')
            ->leftJoin('ja_categories as c', 'c.id', '=', 'p.category_id')
            ->whereIn('s.created_by', $scopeUserIds)
            ->whereIn('s.status', ['published', 'ongoing', 'completed'])
            ->where('s.start_at', '<=', $rangeEnd)
            ->whereRaw('COALESCE(s.end_at, s.start_at) >= ?', [$rangeStart]);

        if (
            $methodName !== null
            && DB::getSchemaBuilder()->hasTable('ja_programs')
            && DB::getSchemaBuilder()->hasTable('ja_categories')
        ) {
            $needle = strtolower(trim($methodName));
            $like = '%' . $needle . '%';
            $query->where(function ($w) use ($needle, $like) {
                $w->whereRaw('LOWER(TRIM(c.name)) = ?', [$needle])
                    ->orWhereRaw('LOWER(c.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(p.title) LIKE ?', [$like]);
            });
        }

        $rows = $query
            ->orderByDesc('s.start_at')
            ->orderBy('s.id')
            ->get([
                's.id',
                's.title',
                's.status',
                's.created_by',
                's.start_at',
                's.end_at',
                'u.nama_lengkap as created_by_name',
                'c.name as method_name',
            ]);

        return $rows->map(function ($row) {
            $status = (string) ($row->status ?? '');

            return [
                'id' => (int) $row->id,
                'title' => (string) ($row->title ?? ''),
                'status' => $status,
                'conducted' => $status === 'completed',
                'created_by' => (int) ($row->created_by ?? 0),
                'created_by_name' => (string) ($row->created_by_name ?? ''),
                'method_name' => $row->method_name !== null ? (string) $row->method_name : null,
                'start_at' => $row->start_at ? (string) $row->start_at : null,
                'end_at' => $row->end_at ? (string) $row->end_at : null,
            ];
        })->values()->all();
    }

    /**
     * Just Academy — % plan method Competency Assessment yang dibuat user/bawahan
     * dan sudah di-conduct (status completed). Rumus sama dengan D018.
     */
    private function resolveJustAcademyCompetencyAssessmentScore(
        int $userId,
        string $periodMonth,
        ?string $evaluationMonth = null,
    ): ?float {
        return $this->resolveJustAcademyTrainingCompletion(
            $userId,
            $periodMonth,
            'Competency Assessment',
            null,
        );
    }

    /**
     * QA2 Audits — skor compliance C / (C + NC) per outlet, lalu rata-rata antar outlet scope.
     * Filter divisi dari Regional Management area (Bar/Kitchen/Service → template BRA/KTA/SVA).
     * Outlet food court (is_fc = 1) memakai template FCA bila $foodCourtUsesFca.
     * Tanpa assignment regional: semua template (perilaku lama).
     *
     * @param  list<int>  $outletIds
     * @param  list<string>|null  $parameterCodes  Filter parameter QA2 (mis. BRA-1.5.3). Null = semua item audit.
     */
    private function resolveQa2Audit1Score(
        array $outletIds,
        string $startDate,
        string $endDate,
        ?array $parameterCodes = null,
        int $userId = 0,
        bool $foodCourtUsesFca = false,
    ): ?float {
        if (empty($outletIds) || ! DB::getSchemaBuilder()->hasTable('qa2_audits')) {
            return null;
        }

        $regionalTemplateIds = $this->resolveQa2TemplateIdsForRegionalUser($userId);
        $fcaTemplateIds = $foodCourtUsesFca ? $this->qa2TemplateIdsByCodes(['FCA']) : null;

        $scores = [];
        foreach (array_values(array_unique(array_filter(array_map('intval', $outletIds)))) as $outletId) {
            if ($outletId <= 0) {
                continue;
            }

            $templateIds = $regionalTemplateIds;
            if ($foodCourtUsesFca && $this->outletIsFoodCourt($outletId)) {
                $templateIds = $fcaTemplateIds ?? [];
            }

            $score = $this->resolveQa2AuditScoreForOutlet(
                $outletId,
                $startDate,
                $endDate,
                $parameterCodes,
                $templateIds,
            );
            if ($score !== null) {
                $scores[] = $score;
            }
        }

        if ($scores === []) {
            return null;
        }

        return round(array_sum($scores) / count($scores), 2);
    }

    /**
     * Template QA2 yang relevan untuk area Regional Management karyawan.
     * Bar → BRA, Service → SVA, Kitchen → KTA. Multi-area digabung.
     * Null = tidak filter (semua template).
     *
     * @return list<int>|null
     */
    private function resolveQa2TemplateIdsForRegionalUser(int $userId): ?array
    {
        if ($userId <= 0 || ! DB::getSchemaBuilder()->hasTable('qa2_templates')) {
            return null;
        }

        $areas = UserRegional::areasForUserId($userId);
        if ($areas === []) {
            return null;
        }

        $codes = [];
        foreach ($areas as $area) {
            $codes = array_merge($codes, $this->regionalAreaToQa2TemplateCodes((string) $area));
        }
        $codes = array_values(array_unique(array_filter($codes)));
        if ($codes === []) {
            return null;
        }

        return $this->qa2TemplateIdsByCodes($codes);
    }

    /**
     * @param  list<string>  $codes
     * @return list<int>|null
     */
    private function qa2TemplateIdsByCodes(array $codes): ?array
    {
        $codes = array_values(array_unique(array_filter(array_map('strval', $codes))));
        if ($codes === [] || ! DB::getSchemaBuilder()->hasTable('qa2_templates')) {
            return null;
        }

        $ids = DB::table('qa2_templates')
            ->whereIn('code', $codes)
            ->where('status', 'A')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        return $ids === [] ? null : $ids;
    }

    private function outletIsFoodCourt(int $outletId): bool
    {
        if ($outletId <= 0 || ! DB::getSchemaBuilder()->hasColumn('tbl_data_outlet', 'is_fc')) {
            return false;
        }

        if ($this->foodCourtOutletIds === null) {
            $this->foodCourtOutletIds = DB::table('tbl_data_outlet')
                ->where('is_fc', 1)
                ->pluck('id_outlet')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values()
                ->all();
        }

        return in_array($outletId, $this->foodCourtOutletIds, true);
    }

    /**
     * @return list<string>
     */
    private function regionalAreaToQa2TemplateCodes(string $area): array
    {
        return match (trim($area)) {
            'Bar' => ['BRA'],
            'Service' => ['SVA'],
            'Kitchen' => ['KTA'],
            default => [],
        };
    }

    /**
     * QA2 — Recipe Compliance: C / (C + NC) untuk parameter recipe (BRA-1.5.3, BRA-1.4.6) per outlet.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveQa2RecipeComplianceScore(array $outletIds, string $startDate, string $endDate): ?float
    {
        return $this->resolveQa2Audit1Score(
            $outletIds,
            $startDate,
            $endDate,
            self::QA2_RECIPE_COMPLIANCE_PARAMETER_CODES,
        );
    }

    /**
     * F&B Product Calibration — % jadwal selesai (conductor = user dinilai + bawahan langsung) per outlet, rata-rata scope.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveFbProductCalibrationCompletionPercent(
        int $userId,
        array $outletIds,
        string $startDate,
        string $endDate,
    ): ?float {
        if ($userId <= 0 || empty($outletIds) || ! DB::getSchemaBuilder()->hasTable('fb_product_calibrations')) {
            return null;
        }

        $conductorUserIds = $this->resolveTrainingScopeUserIds($userId);
        if ($conductorUserIds === []) {
            return null;
        }

        $scores = [];
        foreach (array_values(array_unique(array_filter(array_map('intval', $outletIds)))) as $outletId) {
            if ($outletId <= 0) {
                continue;
            }

            $score = $this->resolveFbProductCalibrationCompletionForOutlet(
                $outletId,
                $conductorUserIds,
                $startDate,
                $endDate,
            );
            if ($score !== null) {
                $scores[] = $score;
            }
        }

        if ($scores === []) {
            return null;
        }

        return round(array_sum($scores) / count($scores), 2);
    }

    /**
     * @param  list<int>  $conductorUserIds
     */
    private function resolveFbProductCalibrationCompletionForOutlet(
        int $outletId,
        array $conductorUserIds,
        string $startDate,
        string $endDate,
    ): ?float {
        $stats = DB::table('fb_product_calibrations')
            ->whereNull('deleted_at')
            ->where('outlet_id', $outletId)
            ->whereDate('scheduled_date', '>=', $startDate)
            ->whereDate('scheduled_date', '<=', $endDate)
            ->whereIn('conductor_id', $conductorUserIds)
            ->where('status', '!=', 'cancelled')
            ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed, COUNT(*) as total")
            ->first();

        $total = (int) ($stats->total ?? 0);
        if ($total === 0) {
            return null;
        }

        return round(((int) ($stats->completed ?? 0) / $total) * 100, 2);
    }

    /**
     * Skor compliance QA2 untuk satu outlet: C / (C + NC) dari audit submitted di periode.
     *
     * @param  list<string>|null  $parameterCodes
     * @param  list<int>|null  $templateIds  Null = semua template; list kosong = tidak ada skor.
     */
    private function resolveQa2AuditScoreForOutlet(
        int $outletId,
        string $startDate,
        string $endDate,
        ?array $parameterCodes = null,
        ?array $templateIds = null,
    ): ?float {
        if ($outletId <= 0 || ! DB::getSchemaBuilder()->hasTable('qa2_audits')) {
            return null;
        }

        if ($templateIds !== null && $templateIds === []) {
            return null;
        }

        $startDate = substr(trim($startDate), 0, 10);
        $endDate = substr(trim($endDate), 0, 10);

        $auditsQuery = DB::table('qa2_audits')
            ->where('outlet_id', $outletId)
            ->where('status', 'submitted')
            ->whereBetween('audit_datetime', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        if ($templateIds !== null) {
            $auditsQuery->whereIn('template_id', $templateIds);
        }

        $auditIds = $auditsQuery->pluck('id');

        if ($auditIds->isEmpty()) {
            return null;
        }

        $query = DB::table('qa2_audit_items')
            ->whereIn('audit_id', $auditIds)
            ->whereIn('result', ['C', 'NC']);

        if ($parameterCodes !== null && $parameterCodes !== []) {
            $codes = array_values(array_unique(array_filter(array_map('strval', $parameterCodes))));
            $query->where(function ($q) use ($codes) {
                $q->whereIn('parameter_code', $codes);
                if (DB::getSchemaBuilder()->hasTable('qa2_parameters')) {
                    $q->orWhereIn('parameter_id', function ($sub) use ($codes) {
                        $sub->from('qa2_parameters')
                            ->whereIn('code', $codes)
                            ->select('id');
                    });
                }
            });
        }

        $stats = $query
            ->selectRaw("SUM(CASE WHEN result = 'C' THEN 1 ELSE 0 END) as compliant")
            ->selectRaw('COUNT(*) as total')
            ->first();

        $total = (int) ($stats->total ?? 0);
        if ($total === 0) {
            return null;
        }

        return round(((int) ($stats->compliant ?? 0) / $total) * 100, 2);
    }

    /**
     * @param  list<int>  $outletIds
     */
    private function resolveTicketCount(
        array $outletIds,
        string $start,
        string $end,
        string $kind,
        ?bool $closedOnly = null,
        int $kpiUserId = 0,
    ): ?float {
        if (empty($outletIds)) {
            return null;
        }

        $counts = $this->getTicketCountsByOutlet($outletIds, $start, $end, $kind, $closedOnly, $kpiUserId);

        return array_sum($counts);
    }

    /**
     * @param  list<int>  $outletIds
     * @return array<int, float>
     */
    private function getTicketCountsByOutlet(
        array $outletIds,
        string $start,
        string $end,
        string $kind,
        ?bool $closedOnly,
        int $kpiUserId = 0,
    ): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $outletIds))));
        sort($ids);

        $cacheKey = implode(',', $ids) . ":{$start}:{$end}:{$kind}:"
            . ($closedOnly === true ? 'closed' : ($closedOnly === false ? 'all' : 'any'))
            . ':u' . max(0, $kpiUserId);
        if (isset($this->ticketCountCache[$cacheKey])) {
            return $this->ticketCountCache[$cacheKey];
        }

        $empty = array_fill_keys($ids, 0.0);
        if (! $this->hasTicketsTable()) {
            return $this->ticketCountCache[$cacheKey] = $empty;
        }

        if ($kind === 'improvement') {
            $stats = $this->getImprovementTicketStatsByOutlet($ids, $start, $end, $kpiUserId);
            $counts = [];
            foreach ($ids as $id) {
                $row = $stats[$id] ?? ['total' => 0.0, 'compliant' => 0.0];
                $counts[$id] = $closedOnly === true
                    ? (float) $row['compliant']
                    : (float) $row['total'];
            }

            return $this->ticketCountCache[$cacheKey] = $counts;
        }

        if (! $this->hasTicketCategoriesTable()) {
            return $this->ticketCountCache[$cacheKey] = $empty;
        }

        $query = DB::table('tickets as t')
            ->join('ticket_categories as tc', 't.category_id', '=', 'tc.id')
            ->whereIn('t.outlet_id', $ids)
            ->whereDate('t.created_at', '>=', $start)
            ->whereDate('t.created_at', '<=', $end);

        if ($kind === 'complaint') {
            $query->where(function ($q) {
                $q->where('tc.name', 'like', '%complaint%')
                    ->orWhere('tc.name', 'like', '%komplain%')
                    ->orWhere('tc.name', 'like', '%keluhan%')
                    ->orWhere('tc.description', 'like', '%complaint%')
                    ->orWhere('tc.description', 'like', '%komplain%');
            });

            if ($closedOnly === true && $this->hasTicketStatusesTable()) {
                $query->join('ticket_statuses as ts', 't.status_id', '=', 'ts.id')
                    ->where(function ($q) {
                        $q->where('ts.is_final', 1)
                            ->orWhereIn('ts.slug', ['closed', 'resolved', 'done']);
                    });
            }
        }

        $rows = $query
            ->select('t.outlet_id', DB::raw('COUNT(t.id) as cnt'))
            ->groupBy('t.outlet_id')
            ->pluck('cnt', 'outlet_id');

        foreach ($ids as $id) {
            $empty[$id] = (float) ($rows[$id] ?? 0);
        }

        return $this->ticketCountCache[$cacheKey] = $empty;
    }

    /**
     * Statistik ticket improvement per outlet (KPI D023/D024).
     * D023 = compliant (total − overdue), D024 = total. Overdue = belum closed & due_date lewat akhir periode.
     *
     * Jika $kpiUserId diisi: hanya ticket yang dibuat oleh user KPI tersebut
     * (created_by = karyawan dinilai), bukan semua ticket outlet / divisi regional.
     *
     * @param  list<int>  $outletIds
     * @return array<int, array{total: float, closed: float, overdue: float, compliant: float}>
     */
    public function getImprovementTicketStatsByOutlet(
        array $outletIds,
        string $startDate,
        string $endDate,
        int $kpiUserId = 0,
    ): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $outletIds))));
        sort($ids);

        $emptyRow = static fn (): array => [
            'total' => 0.0,
            'closed' => 0.0,
            'overdue' => 0.0,
            'compliant' => 0.0,
        ];

        $result = [];
        foreach ($ids as $id) {
            $result[$id] = $emptyRow();
        }

        if ($ids === []) {
            return $result;
        }

        $creatorUserIds = $this->resolveImprovementTicketCreatorUserIds($kpiUserId);
        $creatorScopeKey = $creatorUserIds === null
            ? 'all'
            : ('user:' . implode(',', $creatorUserIds));

        $cacheKey = implode(',', $ids) . ":{$startDate}:{$endDate}:improvement_stats:{$creatorScopeKey}";
        if (isset($this->improvementTicketStatsCache[$cacheKey])) {
            return $this->improvementTicketStatsCache[$cacheKey];
        }

        if (! $this->hasTicketsTable()) {
            return $this->improvementTicketStatsCache[$cacheKey] = $result;
        }

        // Ada user KPI tapi creator scope kosong → 0 (jangan fallback ke semua ticket outlet).
        if ($kpiUserId > 0 && $creatorUserIds !== null && $creatorUserIds === []) {
            return $this->improvementTicketStatsCache[$cacheKey] = $result;
        }

        $overdueCutoff = Carbon::parse($endDate)->addDay()->startOfDay();

        $query = DB::table('tickets as t')
            ->whereIn('t.outlet_id', $ids)
            ->whereDate('t.created_at', '>=', $startDate)
            ->whereDate('t.created_at', '<=', $endDate);

        if ($creatorUserIds !== null) {
            $query->whereIn('t.created_by', $creatorUserIds);
        }

        if ($this->hasTicketStatusesTable()) {
            $query->join('ticket_statuses as ts', 't.status_id', '=', 'ts.id')
                ->where('ts.slug', '!=', 'cancelled')
                ->select('t.outlet_id', 't.due_date', 'ts.slug', 'ts.is_final');
        } else {
            $query->select('t.outlet_id', 't.due_date', DB::raw("'open' as slug"), DB::raw('0 as is_final'));
        }

        foreach ($query->get() as $ticket) {
            $outletId = (int) $ticket->outlet_id;
            if (! isset($result[$outletId])) {
                continue;
            }

            $slug = (string) ($ticket->slug ?? 'unknown');
            $isFinal = (bool) ($ticket->is_final ?? false);
            $isClosed = $isFinal || in_array($slug, ['closed', 'resolved', 'done'], true);

            $result[$outletId]['total']++;

            if ($isClosed) {
                $result[$outletId]['closed']++;
            }

            $dueDate = $ticket->due_date ? Carbon::parse($ticket->due_date) : null;
            $isOverdue = ! $isClosed && $dueDate !== null && $dueDate->lt($overdueCutoff);

            if ($isOverdue) {
                $result[$outletId]['overdue']++;
            }
        }

        foreach ($ids as $id) {
            $result[$id]['compliant'] = max(0.0, $result[$id]['total'] - $result[$id]['overdue']);
        }

        return $this->improvementTicketStatsCache[$cacheKey] = $result;
    }

    /**
     * Creator ticket yang dihitung untuk Follow-up Improvement Action.
     * Scope = hanya user KPI yang dinilai (ticket yang dia buat sendiri).
     *
     * @return list<int>|null null = tanpa filter creator (tanpa user context)
     */
    private function resolveImprovementTicketCreatorUserIds(int $kpiUserId): ?array
    {
        if ($kpiUserId <= 0) {
            return null;
        }

        $exists = DB::table('users')->where('id', $kpiUserId)->exists();

        return $exists ? [$kpiUserId] : [];
    }

    private function hasTicketsTable(): bool
    {
        return $this->hasTicketsTable ??= DB::getSchemaBuilder()->hasTable('tickets');
    }

    private function hasTicketCategoriesTable(): bool
    {
        return $this->hasTicketCategoriesTable ??= DB::getSchemaBuilder()->hasTable('ticket_categories');
    }

    private function hasTicketStatusesTable(): bool
    {
        return $this->hasTicketStatusesTable ??= DB::getSchemaBuilder()->hasTable('ticket_statuses');
    }

    private function hasTrainingTable(): bool
    {
        return $this->hasTrainingTable ??= DB::getSchemaBuilder()->hasTable('training_assignments');
    }

    /**
     * Retail Food + Retail Non Food (approved, non contra_bon) — sama seperti Retail Food lock budget.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveRetailPettyCashUsage(array $outletIds, string $periodMonth): ?float
    {
        if (empty($outletIds) || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            return null;
        }

        $total = 0.0;
        $found = false;

        foreach ($outletIds as $outletId) {
            $outletId = (int) $outletId;
            if ($outletId <= 0) {
                continue;
            }

            $retailFood = (float) (DB::table('retail_food')
                ->where('outlet_id', $outletId)
                ->where('status', 'approved')
                ->where('payment_method', '!=', 'contra_bon')
                ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$periodMonth])
                ->sum('total_amount') ?? 0);

            $retailNonFood = (float) (DB::table('retail_non_food')
                ->where('outlet_id', $outletId)
                ->where('status', 'approved')
                ->where('payment_method', '!=', 'contra_bon')
                ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$periodMonth])
                ->sum('total_amount') ?? 0);

            if ($retailFood > 0 || $retailNonFood > 0) {
                $found = true;
            }

            $total += $retailFood + $retailNonFood;
        }

        return $found ? round($total, 2) : null;
    }

    /**
     * Rata-rata persen per outlet dari menu manual bulanan (COGS / Deviation / Catcost / L&B / Labor).
     *
     * @param  list<int>  $outletIds
     */
    private function resolveManualOutletPercent(
        string $headerTable,
        string $itemsTable,
        string $percentColumn,
        array $outletIds,
        int $month,
        int $year,
    ): ?float {
        if (empty($outletIds) || ! DB::getSchemaBuilder()->hasTable($headerTable)) {
            return null;
        }

        $headerId = DB::table($headerTable)
            ->where('month', $month)
            ->where('year', $year)
            ->value('id');

        if (! $headerId) {
            return null;
        }

        $fk = match ($headerTable) {
            'manual_cogs_deviation_catcost' => 'manual_cogs_deviation_catcost_id',
            'asset_manual_monthly_lost_breakage' => 'asset_manual_monthly_lost_breakage_id',
            'manual_monthly_labor_cost' => 'manual_monthly_labor_cost_id',
            default => null,
        };

        if ($fk === null) {
            return null;
        }

        if ($headerTable === 'manual_cogs_deviation_catcost') {
            return $this->averageManualCogsDeviationCatcostPercent($itemsTable, $fk, (int) $headerId, $percentColumn, $outletIds);
        }

        $values = DB::table($itemsTable)
            ->where($fk, $headerId)
            ->whereIn('outlet_id', array_map('intval', $outletIds))
            ->whereNotNull($percentColumn)
            ->pluck($percentColumn)
            ->map(fn ($v) => (float) $v);

        if ($values->isEmpty()) {
            return null;
        }

        return round($values->avg(), 4);
    }

    /**
     * Rata-rata Google Review rating per outlet di scope.
     * Prioritas: Google Places API via tbl_data_outlet.place_id (rating Maps terkini, cache 24 jam).
     * Fallback: Manual Monthly Google Review untuk outlet tanpa place_id / gagal fetch.
     *
     * Catatan: Places API mengembalikan rating kumulatif terkini (bukan rata-rata review
     * khusus bulan KPI). Cocok untuk target rating outlet di Maps.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveManualGoogleReviewRatingAvg(array $outletIds, int $month, int $year): ?float
    {
        if (empty($outletIds)) {
            return null;
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $outletIds))));
        $ratings = [];
        $coveredByPlaces = [];

        $outlets = DB::table('tbl_data_outlet')
            ->whereIn('id_outlet', $ids)
            ->whereNotNull('place_id')
            ->where('place_id', '!=', '')
            ->get(['id_outlet', 'place_id']);

        if ($outlets->isNotEmpty()) {
            $places = app(GooglePlacesService::class);
            foreach ($outlets as $outlet) {
                $placeId = trim((string) $outlet->place_id);
                if ($placeId === '') {
                    continue;
                }

                // Places API (New) resource path expects ChIJ… (tanpa prefix places/).
                $placeId = preg_replace('#^places/#i', '', $placeId) ?: $placeId;

                try {
                    $details = $places->getPlaceDetails($placeId);
                    $rating = (float) ($details['rating'] ?? 0);
                    if ($rating > 0) {
                        $ratings[] = $rating;
                        $coveredByPlaces[(int) $outlet->id_outlet] = true;
                    }
                } catch (\Throwable $e) {
                    \Log::warning('KPI Google Places rating fetch failed', [
                        'outlet_id' => (int) $outlet->id_outlet,
                        'place_id' => $placeId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $missingIds = array_values(array_filter(
            $ids,
            static fn (int $id): bool => ! isset($coveredByPlaces[$id]),
        ));

        if ($missingIds !== [] && DB::getSchemaBuilder()->hasTable('manual_monthly_google_review')) {
            $headerId = DB::table('manual_monthly_google_review')
                ->where('month', $month)
                ->where('year', $year)
                ->value('id');

            if ($headerId) {
                $manual = DB::table('manual_monthly_google_review_items')
                    ->where('manual_monthly_google_review_id', $headerId)
                    ->whereIn('outlet_id', $missingIds)
                    ->where('rating', '>', 0)
                    ->pluck('rating')
                    ->map(fn ($v) => (float) $v);

                foreach ($manual as $rating) {
                    $ratings[] = $rating;
                }
            }
        }

        if ($ratings === []) {
            return null;
        }

        return round(array_sum($ratings) / count($ratings), 4);
    }

    /**
     * Ambil % dari kolom persen; jika kosong/0 tapi nilai rupiah ada, hitung dari nilai / cogs_value.
     *
     * @param  list<int>  $outletIds
     */
    private function averageManualCogsDeviationCatcostPercent(
        string $itemsTable,
        string $fk,
        int $headerId,
        string $percentColumn,
        array $outletIds,
    ): ?float {
        $rows = DB::table($itemsTable)
            ->where($fk, $headerId)
            ->whereIn('outlet_id', array_map('intval', $outletIds))
            ->get([
                'cogs_value',
                'cogs_percent',
                'deviation_value',
                'deviation_percent',
                'catcost_value',
                'catcost_percent',
            ]);

        if ($rows->isEmpty()) {
            return null;
        }

        $values = $rows
            ->map(function ($row) use ($percentColumn) {
                return match ($percentColumn) {
                    'cogs_percent' => $this->resolveManualCogsMetricPercent(
                        (float) ($row->cogs_percent ?? 0),
                        (float) ($row->cogs_value ?? 0),
                        (float) ($row->cogs_value ?? 0),
                    ),
                    'deviation_percent' => $this->resolveManualCogsMetricPercent(
                        (float) ($row->deviation_percent ?? 0),
                        (float) ($row->deviation_value ?? 0),
                        (float) ($row->cogs_value ?? 0),
                    ),
                    'catcost_percent' => $this->resolveManualCogsMetricPercent(
                        (float) ($row->catcost_percent ?? 0),
                        (float) ($row->catcost_value ?? 0),
                        (float) ($row->cogs_value ?? 0),
                    ),
                    default => null,
                };
            })
            ->filter(fn ($value) => $value !== null);

        if ($values->isEmpty()) {
            return null;
        }

        return round($values->avg(), 4);
    }

    /**
     * Prioritas kolom % manual; fallback hitung (nilai / cogs_value) × 100.
     */
    private function resolveManualCogsMetricPercent(float $storedPercent, float $metricValue, float $cogsValue): ?float
    {
        if (abs($storedPercent) > 0.0000001) {
            return $storedPercent;
        }

        if (abs($metricValue) < 0.0000001) {
            return 0.0;
        }

        if (abs($cogsValue) < 0.0000001) {
            return null;
        }

        return ($metricValue / $cogsValue) * 100;
    }

    /**
     * Scope CVCC dari Regional Management: area user + bawahan (jika ada).
     *
     * @return array{regional_user_ids: list<int>, areas: list<string>, area: string, capa_divisions: list<string>, capa_division: string}|null
     */
    private function resolveCvccRegionalScope(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $assignment = UserRegional::query()->where('user_id', $userId)->first();
        $areas = $assignment?->resolveAreas() ?? [];
        if ($assignment === null || $areas === []) {
            return null;
        }

        $jabatanId = (int) (DB::table('users')->where('id', $userId)->value('id_jabatan') ?? 0);

        $subordinateIds = [];
        if ($jabatanId > 0 && DB::getSchemaBuilder()->hasColumn('user_regional', 'supervisor_position_id')) {
            $subordinateIds = DB::table('user_regional')
                ->where('supervisor_position_id', $jabatanId)
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values()
                ->all();
        }

        $regionalUserIds = $subordinateIds !== []
            ? array_values(array_unique(array_merge([$userId], $subordinateIds)))
            : [$userId];

        $capaDivisions = array_map(
            fn (string $area) => $this->regionalAreaToCapaDivision($area),
            $areas,
        );

        return [
            'regional_user_ids' => $regionalUserIds,
            'areas' => $areas,
            'area' => $areas[0],
            'capa_divisions' => $capaDivisions,
            'capa_division' => $capaDivisions[0],
        ];
    }

    private function regionalAreaToCapaDivision(string $area): string
    {
        return match ($area) {
            'Bar' => 'bar',
            'Kitchen' => 'kitchen',
            'Service' => 'service',
            default => strtolower($area),
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeFeedbackCaseMeta(mixed $meta): ?array
    {
        if (is_array($meta)) {
            return $meta;
        }

        if ($meta === null || $meta === '') {
            return null;
        }

        $decoded = json_decode((string) $meta, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return list<int>
     */
    private function extractRegionalUserIdsFromMetaArray(array $meta): array
    {
        if (! isset($meta['regional_user_ids']) || ! is_array($meta['regional_user_ids'])) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $meta['regional_user_ids']),
            fn ($id) => $id > 0,
        )));
    }

    /**
     * @param  array{regional_user_ids: list<int>, areas: list<string>, area: string, capa_divisions: list<string>, capa_division: string}  $scope
     */
    private function caseMatchesCvccRegionalScope(mixed $meta, array $scope, bool $requireCapaInput = false): bool
    {
        $decoded = $this->decodeFeedbackCaseMeta($meta);
        if ($decoded === null) {
            return false;
        }

        $caseRegionalIds = $this->extractRegionalUserIdsFromMetaArray($decoded);
        if ($caseRegionalIds === []) {
            return false;
        }

        $allowedIds = array_flip($scope['regional_user_ids']);
        $matchedRegionalIds = array_values(array_filter(
            $caseRegionalIds,
            fn (int $id) => isset($allowedIds[$id]),
        ));

        if ($matchedRegionalIds === []) {
            return false;
        }

        $scopeAreas = $scope['areas'] ?? [$scope['area'] ?? ''];
        if (! $this->regionalUsersMatchScopeAreas($matchedRegionalIds, $scopeAreas)) {
            return false;
        }

        if (! $requireCapaInput) {
            return true;
        }

        $capaDivisions = $scope['capa_divisions'] ?? [$scope['capa_division'] ?? ''];
        foreach ($capaDivisions as $division) {
            $division = (string) $division;
            $capaDivision = $decoded['capa_divisions'][$division] ?? null;
            if (! is_array($capaDivision) && $division === 'service' && isset($decoded['capa']) && is_array($decoded['capa'])) {
                $capaDivision = $decoded['capa'];
            }

            if (is_array($capaDivision) && $this->feedbackCapaService->storedCapaHasUserInput($capaDivision)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<int>  $matchedRegionalUserIds
     * @param  list<string>  $scopeAreas
     */
    private function regionalUsersMatchScopeAreas(array $matchedRegionalUserIds, array $scopeAreas): bool
    {
        $scopeAreas = UserRegional::normalizeAreasList($scopeAreas);
        if ($matchedRegionalUserIds === [] || $scopeAreas === []) {
            return false;
        }

        $assignments = UserRegional::query()
            ->whereIn('user_id', $matchedRegionalUserIds)
            ->get();

        foreach ($assignments as $assignment) {
            if (array_intersect($assignment->resolveAreas(), $scopeAreas) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Filter CVCC per id_outlet hanya saat context benar-benar single-outlet
     * (breakdown per outlet / scope 1 outlet).
     *
     * Jangan pakai outlet_id "pertama" dari evaluasi multi-outlet — buildErpContext
     * selalu mengisi outlet_id = outlet_ids[0], yang membuat D053/D054/D055 jadi 0.
     */
    private function singleOutletIdFromContext(array $context): ?int
    {
        $outletIds = $context['outlet_ids'] ?? [];
        if (is_array($outletIds)) {
            $outletIds = array_values(array_unique(array_filter(
                array_map('intval', $outletIds),
                fn (int $id) => $id > 0,
            )));

            if (count($outletIds) > 1) {
                return null;
            }

            if (count($outletIds) === 1) {
                return $outletIds[0];
            }
        }

        if (isset($context['outlet_id']) && (int) $context['outlet_id'] > 0) {
            return (int) $context['outlet_id'];
        }

        return null;
    }

    private function normalizeCvccPeriodDate(string $date): string
    {
        return substr(trim($date), 0, 10);
    }

    /**
     * @param  list<int>  $outletIds  Filter multi-outlet (agregat evaluasi). Diabaikan jika $outletId diisi.
     * @return list<object{meta: mixed, event_at: mixed, resolved_at: mixed, severity: mixed}>
     */
    private function fetchCvccCasesByRegionalAssignedPeriod(
        string $startDate,
        string $endDate,
        ?int $outletId = null,
        array $outletIds = [],
    ): array {
        if (! DB::getSchemaBuilder()->hasTable('feedback_cases')) {
            return [];
        }

        $startDate = $this->normalizeCvccPeriodDate($startDate);
        $endDate = $this->normalizeCvccPeriodDate($endDate);
        $startAt = $startDate . ' 00:00:00';
        $endAt = $endDate . ' 23:59:59';

        $query = DB::table('feedback_cases')
            ->whereNotNull('meta')
            ->whereRaw(
                'JSON_UNQUOTE(JSON_EXTRACT(meta, ?)) BETWEEN ? AND ?',
                ['$.regional_assigned_at', $startAt, $endAt],
            )
            ->whereRaw('JSON_LENGTH(COALESCE(JSON_EXTRACT(meta, ?), JSON_ARRAY())) > 0', ['$.regional_user_ids']);

        $this->applyCvccOutletFilter($query, $outletId, $outletIds);

        return $query->get(['meta', 'event_at', 'resolved_at', 'severity'])->all();
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     * @param  list<int>  $outletIds
     */
    private function applyCvccOutletFilter(mixed $query, ?int $outletId, array $outletIds = []): void
    {
        if ($outletId !== null && $outletId > 0) {
            $query->where('id_outlet', $outletId);

            return;
        }

        $ids = array_values(array_unique(array_filter(
            array_map('intval', $outletIds),
            fn (int $id) => $id > 0,
        )));

        if ($ids !== []) {
            // Multi-outlet eval: hanya case di outlet scope (exclude null / luar area).
            $query->whereIn('id_outlet', $ids);
        }
    }

    private function extractRegionalAssignedAtTimestamp(mixed $meta): ?int
    {
        $decoded = $this->decodeFeedbackCaseMeta($meta);
        if ($decoded === null) {
            return null;
        }

        $raw = trim((string) ($decoded['regional_assigned_at'] ?? ''));
        if ($raw === '') {
            return null;
        }

        $ts = strtotime($raw);

        return $ts !== false ? $ts : null;
    }

    /**
     * @param  list<int>  $outletIds
     * @return list<object{meta: mixed, event_at: mixed, resolved_at: mixed, severity: mixed}>
     */
    private function fetchCvccCasesForPeriod(
        string $startDate,
        string $endDate,
        bool $resolvedOnly = false,
        ?int $outletId = null,
        array $outletIds = [],
    ): array {
        if (! DB::getSchemaBuilder()->hasTable('feedback_cases')) {
            return [];
        }

        $startDate = $this->normalizeCvccPeriodDate($startDate);
        $endDate = $this->normalizeCvccPeriodDate($endDate);

        $query = DB::table('feedback_cases')
            ->whereBetween('event_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        if ($resolvedOnly) {
            $query->whereNotNull('resolved_at');
        }

        $this->applyCvccOutletFilter($query, $outletId, $outletIds);

        return $query->get(['meta', 'event_at', 'resolved_at', 'severity'])->all();
    }

    /**
     * Rata-rata jam resolusi CVCC sejak assign regional.
     * Scope sama dengan complaint ratio per divisi:
     * - outlet (single / multi dari context)
     * - divisi dari area Regional Management (bar / kitchen / service)
     * - hanya negative + CAPA divisi sudah diisi
     * - periode by event_at (selaras D040/D041/D042/D054)
     *
     * @param  list<int>  $outletIds
     */
    private function resolveCvccAvgResolutionHours(
        int $userId,
        string $startDate,
        string $endDate,
        ?int $outletId = null,
        array $outletIds = [],
    ): ?float {
        $scope = $this->resolveCvccRegionalScope($userId);
        if ($scope === null) {
            return null;
        }

        $endDate = $this->normalizeCvccPeriodDate($endDate);
        $periodEndTs = strtotime($endDate . ' 23:59:59');
        if ($periodEndTs === false) {
            return null;
        }

        $hours = [];
        foreach ($this->fetchCvccCasesForPeriod(
            $startDate,
            $endDate,
            outletId: $outletId,
            outletIds: $outletIds,
        ) as $row) {
            if (! in_array(strtolower(trim((string) ($row->severity ?? ''))), self::CVCC_NEGATIVE_SEVERITIES, true)) {
                continue;
            }

            // Wajib CAPA divisi (bar/kitchen/service sesuai area karyawan) sudah diisi —
            // selaras beverage/food/service complaint ratio.
            if (! $this->caseMatchesCvccRegionalScope($row->meta, $scope, requireCapaInput: true)) {
                continue;
            }

            $assignedAt = $this->extractRegionalAssignedAtTimestamp($row->meta);
            if ($assignedAt === null) {
                continue;
            }

            $resolvedAt = $row->resolved_at ? strtotime((string) $row->resolved_at) : false;
            if ($resolvedAt !== false && $resolvedAt >= $assignedAt && $resolvedAt <= $periodEndTs) {
                $hours[] = ($resolvedAt - $assignedAt) / 3600;
                continue;
            }

            // Belum resolve dalam periode data → anggap durasi sampai akhir bulan (biasanya > 24 jam).
            if ($assignedAt <= $periodEndTs) {
                $hours[] = max(0, ($periodEndTs - $assignedAt) / 3600);
            }
        }

        // Tidak ada komplain divisi di periode = 0 jam resolusi (lebih baik dari target <= 24 jam).
        if ($hours === []) {
            return 0.0;
        }

        return round(array_sum($hours) / count($hours), 2);
    }

    /**
     * Komplain CVCC negative yang masuk regional karyawan (bar / kitchen / service).
     * Pembilang complaint ratio: dihitung dari assign regional, bukan wajib CAPA terisi.
     * Tidak ada komplain = 0 (memenuhi target lower-is-better).
     *
     * @param  list<int>  $outletIds
     */
    private function resolveCvccDivisionNegativeComplaintCount(
        int $userId,
        string $startDate,
        string $endDate,
        string $division,
        ?int $outletId = null,
        array $outletIds = [],
    ): ?float {
        $scope = $this->resolveCvccRegionalScope($userId);
        if ($scope === null) {
            return null;
        }

        $division = strtolower(trim($division));
        $divisionArea = match ($division) {
            'bar' => 'Bar',
            'kitchen' => 'Kitchen',
            'service' => 'Service',
            default => null,
        };
        if ($divisionArea === null) {
            return null;
        }

        // Scope area = divisi parameter (Service/Bar/Kitchen), bukan semua area karyawan.
        $scope['areas'] = [$divisionArea];
        $scope['area'] = $divisionArea;
        $scope['capa_divisions'] = [$division];
        $scope['capa_division'] = $division;

        $count = 0;
        foreach ($this->fetchCvccCasesForPeriod(
            $startDate,
            $endDate,
            outletId: $outletId,
            outletIds: $outletIds,
        ) as $row) {
            if (! in_array(strtolower(trim((string) ($row->severity ?? ''))), self::CVCC_NEGATIVE_SEVERITIES, true)) {
                continue;
            }

            // "Masuk regional" = case di-assign ke regional user scope + area divisi.
            // Tidak wajib CAPA sudah diisi.
            if (! $this->caseMatchesCvccRegionalScope($row->meta, $scope, requireCapaInput: false)) {
                continue;
            }

            $count++;
        }

        return (float) $count;
    }

    /**
     * Total semua komplain CVCC negative pada periode (outlet scope).
     * Denominator complaint ratio — tanpa melihat assign regional / CAPA / divisi.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveCvccTotalReviewCount(
        int $userId,
        string $startDate,
        string $endDate,
        ?int $outletId = null,
        array $outletIds = [],
    ): ?float {
        // userId hanya untuk signature resolver; total tidak bergantung regional karyawan.
        unset($userId);

        $count = 0;
        foreach ($this->fetchCvccCasesForPeriod(
            $startDate,
            $endDate,
            outletId: $outletId,
            outletIds: $outletIds,
        ) as $row) {
            if (! in_array(strtolower(trim((string) ($row->severity ?? ''))), self::CVCC_NEGATIVE_SEVERITIES, true)) {
                continue;
            }

            $count++;
        }

        return (float) $count;
    }

    /**
     * Actual F&B revenue upselling (POS) dari menu Upselling Sales Achievement — bulan data KPI.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveUpsellingActualFbRevenue(array $outletIds, int $month, int $year): ?float
    {
        $totals = $this->resolveUpsellingFbRevenueTotals($outletIds, $month, $year);

        return $totals !== null ? $totals['actual'] : null;
    }

    /**
     * Target F&B revenue upselling dari menu Upselling Sales Achievement — bulan data KPI.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveUpsellingTargetFbRevenue(array $outletIds, int $month, int $year): ?float
    {
        $totals = $this->resolveUpsellingFbRevenueTotals($outletIds, $month, $year);

        return $totals !== null ? $totals['target'] : null;
    }

    /**
     * @param  list<int>  $outletIds
     * @return array{actual: float, target: float}|null
     */
    private function resolveUpsellingFbRevenueTotals(array $outletIds, int $month, int $year): ?array
    {
        if ($outletIds === [] || ! DB::getSchemaBuilder()->hasTable('upselling_sales_achievements')) {
            return null;
        }

        $actual = 0.0;
        $target = 0.0;
        $found = false;

        foreach ($outletIds as $outletId) {
            $outletId = (int) $outletId;
            if ($outletId <= 0) {
                continue;
            }

            $achievement = UpsellingSalesAchievement::query()
                ->where('outlet_id', $outletId)
                ->where('month', $month)
                ->where('year', $year)
                ->first();

            if ($achievement === null) {
                continue;
            }

            $detail = $this->upsellingAchievement->buildDetailRows($achievement);
            $actual += (float) ($detail['totals']['actual_fb_revenue'] ?? 0);
            $target += (float) ($detail['totals']['target_fb_revenue'] ?? 0);
            $found = true;
        }

        if (! $found) {
            return null;
        }

        return [
            'actual' => round($actual, 2),
            'target' => round($target, 2),
        ];
    }

    /**
     * Rata-rata check per pax (grand_total / pax) dari POS orders — sama seperti Outlet Sales Report.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveOutletSalesAvgCheckPerPax(array $outletIds, string $periodMonth): ?float
    {
        if ($outletIds === [] || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            return null;
        }

        $year = (int) substr($periodMonth, 0, 4);
        $month = (int) substr($periodMonth, 5, 2);
        $dateFrom = sprintf('%04d-%02d-01', $year, $month);
        $dateTo = date('Y-m-t', strtotime($dateFrom));

        $qrCodes = DB::table('tbl_data_outlet')
            ->whereIn('id_outlet', array_map('intval', $outletIds))
            ->where('status', 'A')
            ->pluck('qr_code')
            ->filter(fn ($code) => trim((string) $code) !== '')
            ->values()
            ->all();

        if ($qrCodes === []) {
            return null;
        }

        $row = DB::table('orders')
            ->whereIn('orders.kode_outlet', $qrCodes)
            ->whereDate('orders.created_at', '>=', $dateFrom)
            ->whereDate('orders.created_at', '<=', $dateTo)
            ->selectRaw('SUM(COALESCE(orders.grand_total, 0)) as grand_total')
            ->selectRaw('SUM(COALESCE(orders.pax, 0)) as total_pax')
            ->first();

        $totalPax = (float) ($row->total_pax ?? 0);
        if ($totalPax <= 0) {
            return null;
        }

        return round((float) ($row->grand_total ?? 0) / $totalPax, 2);
    }

    /**
     * % minggu induction tepat waktu di outlet scope KPI user.
     * Bukan induction milik user evaluasi — milik karyawan yang di-induction di outlet perhitungan.
     *
     * Hanya minggu yang sudah terbuka (1..unlocked_week) dan jatuh tempo di bulan data KPI.
     * Jam minggu 1 = max(start_date, created_at) supaya start yang di-backdate tidak langsung overdue.
     * Minggu berikutnya: 7 hari sejak minggu sebelumnya di-approve.
     * Tepat waktu = submit (atau approve jika submit kosong) ≤ due date minggu itu.
     * Tidak ada minggu jatuh tempo = 100% (tidak ada yang telat).
     *
     * @param  list<int>  $outletIds
     */
    private function resolveEmployeeInductionOnTimePercent(
        array $outletIds,
        string $periodMonth,
        int $kpiUserId = 0,
        ?string $evaluationMonth = null,
    ): ?float {
        $outletIds = array_values(array_unique(array_filter(array_map('intval', $outletIds))));
        if (
            $outletIds === []
            || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth)
            || ! DB::getSchemaBuilder()->hasTable('employee_onboardings')
        ) {
            return null;
        }

        $periodStart = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth()->startOfDay();
        // Window KPI = bulan data saja. $evaluationMonth diabaikan (kompatibilitas call site lama).
        unset($evaluationMonth);
        $periodEnd = Carbon::createFromFormat('Y-m', $periodMonth)->endOfMonth()->endOfDay();
        $now = now();

        $query = EmployeeOnboarding::query()
            ->with(['weekSubmissions', 'employee:id,id_outlet'])
            ->whereIn('status', ['in_progress', 'completed'])
            ->where(function ($q) use ($outletIds) {
                $q->whereIn('outlet_id', $outletIds)
                    ->orWhereHas('employee', fn ($emp) => $emp->whereIn('id_outlet', $outletIds));
            });

        if ($kpiUserId > 0) {
            $query->where(function ($q) use ($kpiUserId) {
                $q->whereNull('employee_user_id')
                    ->orWhere('employee_user_id', '!=', $kpiUserId);
            });
        }

        $onTime = 0;
        $total = 0;

        foreach ($query->get() as $onboarding) {
            [$weekOnTime, $weekTotal] = self::scoreInductionWeeksOnTime(
                $this->inductionClockStart($onboarding),
                max((int) $onboarding->unlocked_week, (int) $onboarding->current_week, 1),
                max(1, (int) $onboarding->total_weeks),
                $onboarding->weekSubmissions,
                $periodStart,
                $periodEnd,
                $now,
            );
            $onTime += $weekOnTime;
            $total += $weekTotal;
        }

        if ($total === 0) {
            return 100.0;
        }

        return round(($onTime / $total) * 100, 2);
    }

    private function inductionClockStart(EmployeeOnboarding $onboarding): ?Carbon
    {
        $start = $onboarding->start_date
            ? Carbon::parse($onboarding->start_date)->startOfDay()
            : null;
        $created = $onboarding->created_at
            ? Carbon::parse($onboarding->created_at)->startOfDay()
            : null;

        if ($start && $created) {
            return $created->gt($start) ? $created : $start;
        }

        return $start ?? $created;
    }

    /**
     * @param  iterable<int, object>  $submissions
     * @return array{0: int, 1: int}
     */
    private static function scoreInductionWeeksOnTime(
        ?Carbon $clockStart,
        int $unlockedWeek,
        int $totalWeeks,
        iterable $submissions,
        Carbon $periodStart,
        Carbon $periodEnd,
        Carbon $now,
    ): array {
        if ($clockStart === null) {
            return [0, 0];
        }

        $byWeek = collect($submissions)->keyBy(fn ($row) => (int) ($row->week_number ?? 0));
        $maxWeek = min($totalWeeks, max(1, $unlockedWeek));
        $onTime = 0;
        $total = 0;
        $weekAvailableAt = $clockStart->copy()->startOfDay();

        for ($week = 1; $week <= $maxWeek; $week++) {
            if ($week > 1) {
                $previous = $byWeek->get($week - 1);
                $previousApproved = $previous?->approved_at ?? null;
                $weekAvailableAt = $previousApproved
                    ? Carbon::parse($previousApproved)->startOfDay()
                    : $clockStart->copy()->addDays(($week - 1) * 7);
            }

            $dueAt = $weekAvailableAt->copy()->addDays(6)->endOfDay();
            if ($dueAt->gt($now) || $dueAt->lt($periodStart) || $dueAt->gt($periodEnd)) {
                continue;
            }

            $total++;
            $submission = $byWeek->get($week);
            $completedAt = $submission?->submitted_at ?? $submission?->approved_at;

            if (
                $submission
                && in_array((string) $submission->status, ['submitted', 'approved'], true)
                && $completedAt !== null
                && Carbon::parse($completedAt)->lte($dueAt)
            ) {
                $onTime++;
            }
        }

        return [$onTime, $total];
    }

    /**
     * Jumlah karyawan unik yang di-coaching oleh user evaluasi di bulan data KPI.
     *
     * @param  list<int>  $outletIds
     */
    private function resolveEmployeeCoachingPersonCount(int $userId, array $outletIds, string $periodMonth): ?float
    {
        if ($userId <= 0 || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth) || ! DB::getSchemaBuilder()->hasTable('employee_coachings')) {
            return null;
        }

        $periodStart = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth()->startOfDay();
        $periodEnd = Carbon::createFromFormat('Y-m', $periodMonth)->endOfMonth()->endOfDay();

        $query = DB::table('employee_coachings')
            ->where('created_by', $userId)
            ->whereBetween('created_at', [$periodStart, $periodEnd]);

        if ($outletIds !== []) {
            $query->whereIn('outlet_id', array_map('intval', $outletIds));
        }

        $count = (int) $query->distinct()->count('employee_id');

        return (float) $count;
    }

    /**
     * % SOP Development yang dibuat user evaluasi dan sudah di-upload / selesai.
     * Approved atau pending (sudah ada file) = complete. Draft tanpa file = belum.
     */
    private function resolveSopDevelopmentCompletionPercent(
        int $userId,
        string $periodMonth,
        ?string $evaluationMonth = null,
    ): ?float {
        if (
            $userId <= 0
            || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth)
            || ! DB::getSchemaBuilder()->hasTable('sop_development_completions')
        ) {
            return null;
        }

        $periodStart = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth()->startOfDay();
        // Window KPI = bulan data saja. $evaluationMonth diabaikan (kompatibilitas call site lama).
        unset($evaluationMonth);
        $periodEnd = Carbon::createFromFormat('Y-m', $periodMonth)->endOfMonth()->endOfDay();

        $rows = DB::table('sop_development_completions')
            ->where('user_id', $userId)
            ->where(function ($q) use ($periodStart, $periodEnd) {
                $q->whereBetween('created_at', [$periodStart, $periodEnd])
                    ->orWhereBetween('submitted_at', [$periodStart, $periodEnd]);
            })
            ->get(['id', 'status', 'file_path']);

        if ($rows->isEmpty()) {
            return 0.0;
        }

        $completed = $rows->filter(function ($row) {
            $status = (string) ($row->status ?? '');
            $hasFile = trim((string) ($row->file_path ?? '')) !== '';

            return $status === 'approved' || ($status === 'pending' && $hasFile);
        })->count();

        return round(($completed / $rows->count()) * 100, 2);
    }

    private function resolveNpdApprovedProductCount(int $userId, string $periodMonth): ?float
    {
        if ($userId <= 0 || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            return null;
        }

        if (
            ! DB::getSchemaBuilder()->hasTable('npd_plan_reports')
            || ! DB::getSchemaBuilder()->hasTable('npd_plan_report_items')
        ) {
            return null;
        }

        $monthStart = $periodMonth.'-01';

        $rows = DB::table('npd_plan_report_items as i')
            ->join('npd_plan_reports as r', 'r.id', '=', 'i.report_id')
            ->whereNull('r.deleted_at')
            ->where('r.status', 'approved')
            ->whereDate('r.report_month', $monthStart)
            ->get(['i.id', 'i.pics', 'r.created_by']);

        $count = $rows->filter(function ($row) use ($userId) {
            if ((int) ($row->created_by ?? 0) === $userId) {
                return true;
            }

            return $this->userMatchesPicJson((string) ($row->pics ?? ''), $userId);
        })->count();

        return (float) $count;
    }

    private function resolveCompetitorBenchmarkExecutionCount(int $userId, string $periodMonth): ?float
    {
        if ($userId <= 0 || ! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            return null;
        }

        if (
            ! DB::getSchemaBuilder()->hasTable('competitor_benchmark_reports')
            || ! DB::getSchemaBuilder()->hasTable('competitor_benchmark_report_items')
        ) {
            return null;
        }

        $monthStart = $periodMonth.'-01';

        // Hanya report yang dibuat user sendiri — PIC bersama di report food/beverage
        // orang lain tidak ikut dihitung (hindari beverage dapat credit food & sebaliknya).
        $count = (int) DB::table('competitor_benchmark_report_items as i')
            ->join('competitor_benchmark_reports as r', 'r.id', '=', 'i.report_id')
            ->whereNull('r.deleted_at')
            ->where('r.status', 'approved')
            ->whereDate('r.report_month', $monthStart)
            ->where('r.created_by', $userId)
            ->count('i.id');

        return (float) $count;
    }

    private function userMatchesPicJson(string $picsJson, int $userId): bool
    {
        if ($userId <= 0 || trim($picsJson) === '') {
            return false;
        }

        $pics = json_decode($picsJson, true);
        if (! is_array($pics)) {
            return false;
        }

        foreach ($pics as $pic) {
            if ((int) ($pic['id'] ?? 0) === $userId) {
                return true;
            }
        }

        return false;
    }
}
