<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function showAdminDashboard(): View|RedirectResponse
    {
        if ($redirect = $this->ensureDashboardRole('admin')) {
            return $redirect;
        }

        $stats = $this->buildCommonStats();
        $recentRequests = $this->fetchRecentRequests(6);

        return view('admin', compact('stats', 'recentRequests'));
    }

    public function showStaffDashboard(): View|RedirectResponse
    {
        if ($redirect = $this->ensureDashboardRole('staff')) {
            return $redirect;
        }

        $stats = $this->buildCommonStats();
        $recentRequests = $this->fetchRecentRequests(10);
        $recentNotifications = $this->fetchRecentNotifications(3);

        return view('staff', compact('stats', 'recentRequests', 'recentNotifications'));
    }

    public function showTechnicianDashboard(): View|RedirectResponse
    {
        if ($redirect = $this->ensureDashboardRole('technician')) {
            return $redirect;
        }

        $stats = $this->buildCommonStats();

        return view('technician', compact('stats'));
    }

    /**
     * Ensure dashboard pages only render for an authenticated user matching that role.
     */
    private function ensureDashboardRole(string $expectedRole): ?RedirectResponse
    {
        if (! Auth::check()) {
            return redirect('/');
        }

        $activeRole = User::activeRole();
        if ($activeRole === '') {
            return redirect('/');
        }

        if ($activeRole !== $expectedRole) {
            return redirect('/'.$activeRole);
        }

        return null;
    }

    /**
     * Build shared dashboard request and equipment fleet metrics.
     *
     * @return array{
     *     total: int,
     *     pending: int,
     *     in_progress: int,
     *     completed: int,
     *     active: int,
     *     efficiency: int,
     *     total_equipment: int,
     *     maintenance_required: int,
     *     fleet_health_percent: float|int
     * }
     */
    private function buildCommonStats(): array
    {
        $total = DB::table('maintenance_requests')->count();
        $pending = DB::table('maintenance_requests')->where('status', 'Pending')->count();
        $inProgress = DB::table('maintenance_requests')->whereIn('status', ['In Progress', 'Waiting for Parts'])->count();
        $completed = DB::table('maintenance_requests')->whereIn('status', ['Resolved', 'Completed'])->count();
        $active = $pending + $inProgress;
        $efficiency = $total > 0 ? (int) round(($completed / $total) * 100) : 100;

        $totalEquipment = Schema::hasTable('equipment') ? DB::table('equipment')->count() : 0;
        $maintenanceRequired = Schema::hasTable('equipment')
            ? DB::table('equipment')->whereIn('status', ['Poor', 'Under Maintenance'])->count()
            : 0;
        $fleetHealthPercent = $totalEquipment > 0
            ? round((($totalEquipment - $maintenanceRequired) / $totalEquipment) * 100, 1)
            : 100;

        return [
            'total' => $total,
            'pending' => $pending,
            'in_progress' => $inProgress,
            'completed' => $completed,
            'active' => $active,
            'efficiency' => $efficiency,
            'total_equipment' => $totalEquipment,
            'maintenance_required' => $maintenanceRequired,
            'fleet_health_percent' => $fleetHealthPercent,
        ];
    }

    /**
     * Fetch recent maintenance requests joined with equipment details.
     *
     * @return Collection<int, object>
     */
    private function fetchRecentRequests(int $limit): Collection
    {
        return DB::table('maintenance_requests as m')
            ->leftJoin('equipment as e', 'm.equipment_id', '=', 'e.equipment_id')
            ->select(
                'm.request_id',
                'm.description',
                'm.priority',
                'm.status',
                'm.created_at',
                'e.name as equipment_name',
                'e.category as equipment_category',
                'e.geographical_area'
            )
            ->orderBy('m.created_at', 'desc')
            ->orderBy('m.request_id', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Fetch the latest notifications for the authenticated user if the notifications table exists.
     *
     * @return Collection<int, object>
     */
    private function fetchRecentNotifications(int $limit): Collection
    {
        if (! Auth::check() || ! Schema::hasTable('notifications')) {
            return collect();
        }

        return DB::table('notifications')
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->orderBy('notification_id', 'desc')
            ->limit($limit)
            ->get();
    }
}
