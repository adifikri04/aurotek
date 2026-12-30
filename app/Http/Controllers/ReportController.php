<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Supported report period definitions keyed by canonical period identifier.
     *
     * @var array<string, array{key: string, label: string, title: string, months: int}>
     */
    private const PERIOD_CONFIGS = [
        'monthly' => [
            'key' => 'monthly',
            'label' => 'Monthly',
            'title' => 'Monthly Equipment Usage & Maintenance Report',
            'months' => 1,
        ],
        '6_months' => [
            'key' => '6_months',
            'label' => '6 Months',
            'title' => '6-Month Equipment Usage & Maintenance Report',
            'months' => 6,
        ],
        '1_year' => [
            'key' => '1_year',
            'label' => '1 Year',
            'title' => '1-Year Equipment Usage & Maintenance Report',
            'months' => 12,
        ],
    ];

    /**
     * Aliases accepted for the period query parameter.
     *
     * @var array<string, string>
     */
    private const PERIOD_ALIASES = [
        '1m' => 'monthly',
        '1_month' => 'monthly',
        'month' => 'monthly',
        'monthly' => 'monthly',
        '6m' => '6_months',
        '6month' => '6_months',
        '6months' => '6_months',
        '6_month' => '6_months',
        '6_months' => '6_months',
        '1y' => '1_year',
        '1year' => '1_year',
        '1_year' => '1_year',
        'year' => '1_year',
        'yearly' => '1_year',
        'annual' => '1_year',
    ];

    /**
     * Generate printable equipment and maintenance report for the selected period and category.
     */
    public function generateMonthlyReport(Request $request): View
    {
        if (! User::canExportReports()) {
            abort(403, 'Unauthorized. Only administrators can export reports.');
        }

        $reportData = $this->buildReportData(
            (string) $request->query('period', 'monthly'),
            (string) $request->query('category', 'all')
        );

        return view('pdf.monthly-report', $reportData);
    }

    /**
     * Return report summary metrics and maintenance activity for the selected period and category.
     */
    public function getSummary(Request $request): JsonResponse
    {
        if (! User::canExportReports()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only administrators can access reports.',
            ], 403);
        }

        try {
            $reportData = $this->buildReportData(
                (string) $request->query('period', 'monthly'),
                (string) $request->query('category', 'all')
            );

            return response()->json([
                'status' => 'success',
                'data' => [
                    'period' => $reportData['period'],
                    'category' => $reportData['selectedCategory'],
                    'category_label' => $reportData['selectedCategoryLabel'],
                    'categories' => $reportData['categories'],
                    'date_range' => [
                        'start' => $reportData['startDate']->toDateString(),
                        'end' => $reportData['endDate']->toDateString(),
                        'formatted' => $reportData['dateRangeFormatted'],
                    ],
                    'summary' => $reportData['summary'],
                    'requests' => $reportData['requests'],
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to load report summary: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Resolve a raw period query value into a canonical period configuration.
     *
     * @return array{key: string, label: string, title: string, months: int}
     */
    private function resolvePeriod(string $rawPeriod): array
    {
        $normalized = strtolower(trim($rawPeriod));
        $canonicalKey = self::PERIOD_ALIASES[$normalized] ?? 'monthly';

        return self::PERIOD_CONFIGS[$canonicalKey];
    }

    /**
     * Build equipment, maintenance request, and summary metrics for a report period and category.
     *
     * @return array{
     *     period: array{key: string, label: string, title: string, months: int},
     *     selectedCategory: string,
     *     selectedCategoryLabel: string,
     *     categories: Collection<int, string>,
     *     startDate: Carbon,
     *     endDate: Carbon,
     *     dateRangeFormatted: string,
     *     generatedBy: string,
     *     equipment: Collection<int, Equipment>,
     *     requests: Collection<int, object>,
     *     requestCountsByEquipment: Collection<int|string, int>,
     *     summary: array{
     *         total_equipment: int,
     *         maintenance_required_count: int,
     *         equipment_health_percent: int,
     *         total_requests: int,
     *         completed_requests: int,
     *         pending_requests: int,
     *         in_progress_requests: int
     *     }
     * }
     */
    private function buildReportData(string $rawPeriod, string $rawCategory = 'all'): array
    {
        $period = $this->resolvePeriod($rawPeriod);
        $selectedCategory = trim($rawCategory);
        if ($selectedCategory === '' || strtolower($selectedCategory) === 'all') {
            $selectedCategory = 'all';
        }
        $selectedCategoryLabel = $selectedCategory === 'all' ? 'All Categories' : $selectedCategory;

        $endDate = Carbon::now();
        $startDate = $endDate->copy()->subMonthsNoOverflow($period['months'])->startOfDay();
        $dateRangeFormatted = $startDate->format('M j, Y').' – '.$endDate->format('M j, Y');

        $categories = Equipment::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->filter()
            ->values();

        $equipmentQuery = Equipment::orderBy('category')->orderBy('name');
        if ($selectedCategory !== 'all') {
            $equipmentQuery->where('category', $selectedCategory);
        }
        $equipment = $equipmentQuery->get();

        $requestsQuery = DB::table('maintenance_requests as m')
            ->leftJoin('equipment as e', 'm.equipment_id', '=', 'e.equipment_id')
            ->leftJoin('users as u_tech', 'm.technician_id', '=', 'u_tech.user_id')
            ->leftJoin('users as u_sub', 'm.submitted_by', '=', 'u_sub.user_id')
            ->select(
                'm.request_id',
                'm.equipment_id',
                'm.description',
                'm.status',
                'm.priority',
                'm.technician_notes',
                'm.created_at',
                'm.completed_at',
                'e.name as equipment_name',
                'e.category as equipment_category',
                'e.geographical_area',
                'u_tech.username as technician_name',
                'u_sub.username as submitted_by_name'
            )
            ->where(function ($query) use ($startDate, $endDate): void {
                $query->whereBetween('m.created_at', [$startDate, $endDate])
                    ->orWhereBetween('m.completed_at', [$startDate, $endDate]);
            });

        if ($selectedCategory !== 'all') {
            $requestsQuery->where('e.category', $selectedCategory);
        }

        $requests = $requestsQuery->orderBy('m.created_at', 'desc')->get();

        $requestCountsByEquipment = $requests->groupBy('equipment_id')->map->count();

        $totalEquipment = $equipment->count();
        $maintenanceRequiredCount = $equipment->whereIn('status', ['Poor', 'Under Maintenance'])->count();
        $healthyCount = $totalEquipment - $maintenanceRequiredCount;
        $equipmentHealthPercent = $totalEquipment > 0
            ? (int) round(($healthyCount / $totalEquipment) * 100)
            : 100;

        $summary = [
            'total_equipment' => $totalEquipment,
            'maintenance_required_count' => $maintenanceRequiredCount,
            'equipment_health_percent' => $equipmentHealthPercent,
            'total_requests' => $requests->count(),
            'completed_requests' => $requests->whereIn('status', ['Completed', 'Resolved'])->count(),
            'pending_requests' => $requests->where('status', 'Pending')->count(),
            'in_progress_requests' => $requests->whereIn('status', ['In Progress', 'Waiting for Parts'])->count(),
        ];

        $generatedBy = Auth::check() ? (string) Auth::user()->username : 'System Administrator';

        return [
            'period' => $period,
            'selectedCategory' => $selectedCategory,
            'selectedCategoryLabel' => $selectedCategoryLabel,
            'categories' => $categories,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dateRangeFormatted' => $dateRangeFormatted,
            'generatedBy' => $generatedBy,
            'equipment' => $equipment,
            'requests' => $requests,
            'requestCountsByEquipment' => $requestCountsByEquipment,
            'summary' => $summary,
        ];
    }

    /**
     * Generate printable separated equipment usage report (with activity dates and program details).
     */
    public function generateUsageReport(Request $request): View
    {
        if (! User::canExportReports()) {
            abort(403, 'Unauthorized. Only administrators can export usage reports.');
        }

        $reportData = $this->buildUsageReportData(
            (string) $request->query('period', 'monthly'),
            (string) $request->query('category', 'all'),
            $request->query('start_date'),
            $request->query('end_date')
        );

        return view('pdf.usage-report', $reportData);
    }

    /**
     * Return separated equipment usage summary metrics and dated usage logs (Admin only).
     */
    public function getUsageSummary(Request $request): JsonResponse
    {
        if (! User::canExportReports()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only administrators can access usage reports.',
            ], 403);
        }

        try {
            $reportData = $this->buildUsageReportData(
                (string) $request->query('period', 'monthly'),
                (string) $request->query('category', 'all'),
                $request->query('start_date'),
                $request->query('end_date')
            );

            return response()->json([
                'status' => 'success',
                'data' => [
                    'period' => $reportData['period'],
                    'category' => $reportData['selectedCategory'],
                    'category_label' => $reportData['selectedCategoryLabel'],
                    'categories' => $reportData['categories'],
                    'date_range' => [
                        'start' => $reportData['startDate']->toDateString(),
                        'end' => $reportData['endDate']->toDateString(),
                        'formatted' => $reportData['dateRangeFormatted'],
                    ],
                    'summary' => $reportData['summary'],
                    'logs' => $reportData['logs'],
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to load usage report: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Build dated usage log dataset, program count, and unit totals for the Usage Report.
     *
     * @return array{
     *     period: array{key: string, label: string, title: string, months: int},
     *     selectedCategory: string,
     *     selectedCategoryLabel: string,
     *     categories: Collection<int, string>,
     *     startDate: Carbon,
     *     endDate: Carbon,
     *     dateRangeFormatted: string,
     *     generatedBy: string,
     *     logs: Collection<int, object>,
     *     summary: array{
     *         total_logs: int,
     *         total_cycles: int,
     *         total_units_deployed: int,
     *         unique_programs: int,
     *         qr_logs_count: int,
     *         manual_logs_count: int
     *     }
     * }
     */
    private function buildUsageReportData(
        string $rawPeriod,
        string $rawCategory = 'all',
        ?string $customStart = null,
        ?string $customEnd = null
    ): array {
        $period = $this->resolvePeriod($rawPeriod);
        $selectedCategory = trim($rawCategory);
        if ($selectedCategory === '' || strtolower($selectedCategory) === 'all') {
            $selectedCategory = 'all';
        }
        $selectedCategoryLabel = $selectedCategory === 'all' ? 'All Categories' : $selectedCategory;

        $endDate = $customEnd ? Carbon::parse($customEnd)->endOfDay() : Carbon::now();
        $startDate = $customStart
            ? Carbon::parse($customStart)->startOfDay()
            : $endDate->copy()->subMonthsNoOverflow($period['months'])->startOfDay();
        $dateRangeFormatted = $startDate->format('M j, Y').' – '.$endDate->format('M j, Y');

        $categories = Equipment::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->filter()
            ->values();

        $logs = collect();
        if (Schema::hasTable('usage_logs')) {
            $query = DB::table('usage_logs as u')
                ->leftJoin('equipment as e', 'u.equipment_id', '=', 'e.equipment_id')
                ->select(
                    'u.*',
                    'e.name as equipment_name',
                    'e.category as equipment_category',
                    'e.serial_number',
                    'e.geographical_area',
                    'e.group_size'
                )
                ->whereBetween('u.activity_date', [$startDate->toDateString(), $endDate->toDateString()]);

            if ($selectedCategory !== 'all') {
                $query->where('e.category', $selectedCategory);
            }

            $logs = $query
                ->orderBy('u.activity_date', 'desc')
                ->orderBy('u.usage_log_id', 'desc')
                ->get();
        }

        $uniquePrograms = $logs
            ->filter(fn (object $row): bool => ! empty($row->program_name))
            ->map(fn (object $row): string => trim((string) $row->program_name).'|'.(string) $row->activity_date)
            ->unique()
            ->count();

        $summary = [
            'total_logs' => $logs->count(),
            'total_cycles' => (int) $logs->sum('added_usage'),
            'total_units_deployed' => (int) $logs->sum('units_count'),
            'unique_programs' => $uniquePrograms,
            'qr_logs_count' => $logs->whereIn('source', ['qr_direct', 'qr_batch'])->count(),
            'manual_logs_count' => $logs->where('source', 'manual')->count(),
        ];

        $generatedBy = Auth::check() ? (string) Auth::user()->username : 'System Administrator';

        return [
            'period' => [
                'key' => $period['key'],
                'label' => $period['label'],
                'title' => $period['label'].' Equipment Usage Report',
                'months' => $period['months'],
            ],
            'selectedCategory' => $selectedCategory,
            'selectedCategoryLabel' => $selectedCategoryLabel,
            'categories' => $categories,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dateRangeFormatted' => $dateRangeFormatted,
            'generatedBy' => $generatedBy,
            'logs' => $logs,
            'summary' => $summary,
        ];
    }
}
