<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function showAdminDashboard()
    {
        $stats = [
            'total' => DB::table('maintenance_requests')->count(),
            'pending' => DB::table('maintenance_requests')->where('status', 'Pending')->count(),
            'in_progress' => DB::table('maintenance_requests')->where('status', 'In Progress')->count(),
            'completed' => DB::table('maintenance_requests')->whereIn('status', ['Resolved', 'Completed'])->count(),
        ];

        return view('admin', compact('stats'));
    }

    public function showStaffDashboard()
    {
        $stats = [
            'total' => DB::table('maintenance_requests')->count(),
            'pending' => DB::table('maintenance_requests')->where('status', 'Pending')->count(),
            'in_progress' => DB::table('maintenance_requests')->where('status', 'In Progress')->count(),
            'completed' => DB::table('maintenance_requests')->whereIn('status', ['Resolved', 'Completed'])->count(),
        ];

        return view('staff', compact('stats'));
    }

    public function showTechnicianDashboard()
    {
        $total = DB::table('maintenance_requests')->count();
        $pending = DB::table('maintenance_requests')->where('status', 'Pending')->count();
        $inProgress = DB::table('maintenance_requests')->whereIn('status', ['In Progress', 'Waiting for Parts'])->count();
        $completed = DB::table('maintenance_requests')->whereIn('status', ['Resolved', 'Completed'])->count();
        $active = $pending + $inProgress;
        $efficiency = $total > 0 ? round(($completed / $total) * 100) : 100;

        $stats = [
            'total' => $total,
            'pending' => $pending,
            'in_progress' => $inProgress,
            'completed' => $completed,
            'active' => $active,
            'efficiency' => $efficiency,
        ];

        return view('technician', compact('stats'));
    }
}
