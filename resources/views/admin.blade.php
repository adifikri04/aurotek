@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-10">
<!-- Hero / Welcome Header -->
<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
<div>
<span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Maintenance Dashboard</span>
<h3 class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">Hello, Admin</h3>
</div>
<div class="flex flex-wrap gap-3">
<button onclick="window.location.href='/monthly-report'" class="px-5 py-2.5 bg-surface-container-highest border border-outline-variant text-on-surface font-bold rounded-md flex items-center gap-2 hover:bg-surface-container-high transition-all active:scale-95">
<span class="material-symbols-outlined text-sm">download</span>
                        Export Reports
                    </button>
<button onclick="window.location.href='/submit-request'" class="px-6 py-2.5 aurora-gradient text-white font-bold rounded-md flex items-center gap-2 active:scale-95 transition-all shadow-md shadow-emerald-900/10">
<span class="material-symbols-outlined text-sm">add</span>
                        New Request
                    </button>
</div>
</div>
<!-- Bento Grid Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6">
<!-- Total Requests -->
<div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-b-4 border-emerald-900/10">
<div class="flex items-center justify-between mb-4">
<div class="w-10 h-10 bg-surface-container-low rounded-lg flex items-center justify-center text-primary">
<span class="material-symbols-outlined">analytics</span>
</div>
<span class="text-xs font-label font-bold text-on-surface-variant">+12% vs last month</span>
</div>
<p class="text-slate-500 text-sm font-medium">Total Requests</p>
<h4 class="text-3xl font-headline font-extrabold text-emerald-950 mt-1">{{ $stats['total'] ?? '1,284' }}</h4>
</div>
<!-- Pending -->
<div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-b-4 border-tertiary-fixed/30">
<div class="flex items-center justify-between mb-4">
<div class="w-10 h-10 bg-tertiary-fixed/20 rounded-lg flex items-center justify-center text-on-tertiary-fixed">
<span class="material-symbols-outlined">hourglass_empty</span>
</div>
<div class="maintenance-pulse"></div>
</div>
<p class="text-slate-500 text-sm font-medium">Pending Requests</p>
<h4 class="text-3xl font-headline font-extrabold text-emerald-950 mt-1">{{ $stats['pending'] ?? '42' }}</h4>
</div>
<!-- In Progress -->
<div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-b-4 border-secondary-container/30">
<div class="flex items-center justify-between mb-4">
<div class="w-10 h-10 bg-secondary-fixed/20 rounded-lg flex items-center justify-center text-secondary">
<span class="material-symbols-outlined">engineering</span>
</div>
</div>
<p class="text-slate-500 text-sm font-medium">In Progress</p>
<h4 class="text-3xl font-headline font-extrabold text-emerald-950 mt-1">{{ $stats['in_progress'] ?? '156' }}</h4>
</div>
<!-- Completed -->
<div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-b-4 border-primary-fixed/30">
<div class="flex items-center justify-between mb-4">
<div class="w-10 h-10 bg-primary-fixed/20 rounded-lg flex items-center justify-center text-primary">
<span class="material-symbols-outlined">check_circle</span>
</div>
</div>
<p class="text-slate-500 text-sm font-medium">Completed</p>
<h4 class="text-3xl font-headline font-extrabold text-emerald-950 mt-1">{{ $stats['completed'] ?? '1,086' }}</h4>
</div>
</div>
<!-- Quick Actions Panel -->
<section class="bg-emerald-950 p-5 md:p-8 rounded-2xl text-white">
<div class="flex items-center gap-3 mb-6">
<span class="material-symbols-outlined text-primary-fixed">bolt</span>
<h5 class="font-headline font-extrabold text-xl">Quick Actions</h5>
</div>
<div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
<button class="flex flex-col items-center gap-3 p-4 bg-white/10 hover:bg-white/20 transition-all rounded-xl border border-white/5 active:scale-95 text-center">
<div class="w-12 h-12 rounded-full bg-emerald-500/20 flex items-center justify-center">
<span class="material-symbols-outlined text-emerald-200">person_add</span>
</div>
<span class="text-sm font-semibold">Add User</span>
</button>
<button class="flex flex-col items-center gap-3 p-4 bg-red-500/10 hover:bg-red-500/20 transition-all rounded-xl border border-red-500/20 active:scale-95 text-center">
<div class="w-12 h-12 rounded-full bg-red-500/20 flex items-center justify-center">
<span class="material-symbols-outlined text-red-200">emergency_home</span>
</div>
<span class="text-sm font-semibold">Emergency Dispatch</span>
</button>
<button class="flex flex-col items-center gap-3 p-4 bg-white/10 hover:bg-white/20 transition-all rounded-xl border border-white/5 active:scale-95 text-center">
<div class="w-12 h-12 rounded-full bg-emerald-500/20 flex items-center justify-center">
<span class="material-symbols-outlined text-emerald-200">inventory</span>
</div>
<span class="text-sm font-semibold">Inventory Log</span>
</button>
<button class="flex flex-col items-center gap-3 p-4 bg-white/10 hover:bg-white/20 transition-all rounded-xl border border-white/5 active:scale-95 text-center">
<div class="w-12 h-12 rounded-full bg-emerald-500/20 flex items-center justify-center">
<span class="material-symbols-outlined text-emerald-200">notifications_active</span>
</div>
<span class="text-sm font-semibold">Global Broadcast</span>
</button>
<button class="flex flex-col items-center gap-3 p-4 bg-white/10 hover:bg-white/20 transition-all rounded-xl border border-white/5 active:scale-95 text-center col-span-2 md:col-span-1">
<div class="w-12 h-12 rounded-full bg-emerald-500/20 flex items-center justify-center">
<span class="material-symbols-outlined text-emerald-200">calendar_month</span>
</div>
<span class="text-sm font-semibold">Schedule Audit</span>
</button>
</div>
</section>
<!-- Main Content Area: Table & Visuals -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
<!-- Recent Requests Table -->
<div class="lg:col-span-2 bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden border border-surface-container-high/50">
<div class="p-6 flex items-center justify-between border-b border-surface-container-high/50">
<div class="flex items-center gap-4">
<h5 class="font-headline font-bold text-lg text-emerald-950">Recent Maintenance Requests</h5>
<span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 text-[10px] font-bold rounded">LIVE</span>
</div>
<button class="text-sm font-bold text-emerald-700 hover:underline">View All Requests</button>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left">
<thead>
<tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
<th class="px-6 py-4">ID</th>
<th class="px-6 py-4">Location</th>
<td class="px-6 py-5">
<div class="flex flex-col">
<span class="text-sm font-semibold">Server Room 1</span>
<span class="text-xs text-slate-400">Basement Level</span>
</div>
</td>
<td class="px-6 py-5">
<span class="text-sm text-on-surface-variant">Connectivity</span>
</td>
<td class="px-6 py-5">
<span class="px-3 py-1 bg-primary-fixed text-on-primary-fixed text-[10px] font-black uppercase tracking-wider rounded-full">Completed</span>
</td>
<td class="px-6 py-5 text-right">
<button class="px-4 py-1.5 bg-white border border-outline-variant text-primary text-xs font-bold rounded-md hover:bg-primary hover:text-white transition-all shadow-sm active:scale-95">
                                            Manage
                                        </button>
</td>
</tr>
<tr class="hover:bg-slate-50/50 transition-colors">
<td class="px-6 py-5 font-bold text-sm text-emerald-950">#AUR-8917</td>
<td class="px-6 py-5">
<div class="flex flex-col">
<span class="text-sm font-semibold">Outdoor Plaza</span>
<span class="text-xs text-slate-400">Water Feature</span>
</div>
</td>
<td class="px-6 py-5">
<span class="text-sm text-on-surface-variant">Plumbing</span>
</td>
<td class="px-6 py-5">
<span class="px-3 py-1 bg-primary-fixed text-on-primary-fixed text-[10px] font-black uppercase tracking-wider rounded-full">Completed</span>
</td>
<td class="px-6 py-5 text-right">
<button class="px-4 py-1.5 bg-white border border-outline-variant text-primary text-xs font-bold rounded-md hover:bg-primary hover:text-white transition-all shadow-sm active:scale-95">
                                            Manage
                                        </button>
</td>
</tr>
</tbody>
</table>
</div>
</div>
<!-- Secondary Column: System Status -->
<div class="flex flex-col gap-8">
<!-- System Pulse Detail -->
<div class="aurora-gradient p-6 rounded-xl text-white shadow-lg flex items-center justify-between">
<div>
<p class="text-[10px] font-black uppercase tracking-[0.2em] opacity-70">System Integrity</p>
<h6 class="text-xl font-headline font-bold">98.4% Operational</h6>
<div class="flex gap-1 mt-2">
<div class="h-1 w-8 bg-emerald-400 rounded-full"></div>
<div class="h-1 w-8 bg-emerald-400 rounded-full"></div>
<div class="h-1 w-8 bg-emerald-400 rounded-full"></div>
<div class="h-1 w-4 bg-emerald-400/30 rounded-full"></div>
</div>
</div>
<div class="w-12 h-12 flex items-center justify-center bg-white/10 rounded-full border border-white/20">
<span class="material-symbols-outlined text-white" style="font-variation-settings: 'FILL' 1;">cloud_done</span>
</div>
</div>
</div>
</div>
</div>



<script>
    document.addEventListener('DOMContentLoaded', () => {
        const role = localStorage.getItem('userRole');
        if (role) {
            const dashboardLink = document.querySelector('nav a');
            if (dashboardLink) {
                // Determine if we need to update active state for the dashboard link
                // If the current page matches the role dashboard, and it's not manage-requests or submit-request
                dashb
@endsection

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const role = localStorage.getItem('userRole');
        if (role) {
            const dashboardLink = document.querySelector('nav a');
            if (dashboardLink) {
                // Determine if we need to update active state for the dashboard link
                // If the current page matches the role dashboard, and it's not manage-requests or submit-request
                dashboardLink.href = '/' + role;
            }
        }
    });
</script>
