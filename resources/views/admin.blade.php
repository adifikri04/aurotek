@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-10">
    <!-- Hero / Welcome Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Maintenance Dashboard</span>
            <h3 class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">Hello, {{ \Illuminate\Support\Facades\Auth::check() ? \Illuminate\Support\Facades\Auth::user()->username : 'Admin' }}</h3>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="button" onclick="window.location.href='/monthly-report'" class="px-5 py-2.5 bg-surface-container-highest border border-outline-variant text-on-surface font-bold rounded-md flex items-center gap-2 hover:bg-surface-container-high transition-all active:scale-95">
                <span class="material-symbols-outlined text-sm">download</span>
                Export Reports
            </button>
            <button type="button" onclick="window.location.href='/submit-request'" class="px-6 py-2.5 aurora-gradient text-white font-bold rounded-md flex items-center gap-2 active:scale-95 transition-all shadow-md shadow-emerald-900/10">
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
                <span class="text-xs font-label font-bold text-on-surface-variant">{{ $stats['total_equipment'] ?? 0 }} Assets</span>
            </div>
            <p class="text-slate-500 text-sm font-medium">Total Requests</p>
            <h4 class="text-3xl font-headline font-extrabold text-emerald-950 mt-1">{{ $stats['total'] ?? 0 }}</h4>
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
            <h4 class="text-3xl font-headline font-extrabold text-emerald-950 mt-1">{{ $stats['pending'] ?? 0 }}</h4>
        </div>
        <!-- In Progress -->
        <div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-b-4 border-secondary-container/30">
            <div class="flex items-center justify-between mb-4">
                <div class="w-10 h-10 bg-secondary-fixed/20 rounded-lg flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined">engineering</span>
                </div>
                <span class="text-xs font-label font-bold text-secondary">Active Work</span>
            </div>
            <p class="text-slate-500 text-sm font-medium">In Progress</p>
            <h4 class="text-3xl font-headline font-extrabold text-emerald-950 mt-1">{{ $stats['in_progress'] ?? 0 }}</h4>
        </div>
        <!-- Completed -->
        <div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-b-4 border-primary-fixed/30">
            <div class="flex items-center justify-between mb-4">
                <div class="w-10 h-10 bg-primary-fixed/20 rounded-lg flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined">check_circle</span>
                </div>
                <span class="text-xs font-label font-bold text-primary">{{ $stats['efficiency'] ?? 100 }}% Rate</span>
            </div>
            <p class="text-slate-500 text-sm font-medium">Completed</p>
            <h4 class="text-3xl font-headline font-extrabold text-emerald-950 mt-1">{{ $stats['completed'] ?? 0 }}</h4>
        </div>
    </div>

    <!-- Quick Actions Panel -->
    <section class="bg-emerald-950 p-5 md:p-8 rounded-2xl text-white">
        <div class="flex items-center gap-3 mb-6">
            <span class="material-symbols-outlined text-primary-fixed">bolt</span>
            <h5 class="font-headline font-extrabold text-xl">Quick Actions</h5>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
            <button type="button" onclick="window.location.href='/user-management'" class="flex flex-col items-center gap-3 p-4 bg-white/10 hover:bg-white/20 transition-all rounded-xl border border-white/5 active:scale-95 text-center">
                <div class="w-12 h-12 rounded-full bg-emerald-500/20 flex items-center justify-center">
                    <span class="material-symbols-outlined text-emerald-200">person_add</span>
                </div>
                <span class="text-sm font-semibold">Add User</span>
            </button>
            <button type="button" onclick="window.location.href='/submit-request?priority=Critical'" class="flex flex-col items-center gap-3 p-4 bg-red-500/10 hover:bg-red-500/20 transition-all rounded-xl border border-red-500/20 active:scale-95 text-center">
                <div class="w-12 h-12 rounded-full bg-red-500/20 flex items-center justify-center">
                    <span class="material-symbols-outlined text-red-200">emergency_home</span>
                </div>
                <span class="text-sm font-semibold">Emergency Dispatch</span>
            </button>
            <button type="button" onclick="window.location.href='/equipment-inventory'" class="flex flex-col items-center gap-3 p-4 bg-white/10 hover:bg-white/20 transition-all rounded-xl border border-white/5 active:scale-95 text-center">
                <div class="w-12 h-12 rounded-full bg-emerald-500/20 flex items-center justify-center">
                    <span class="material-symbols-outlined text-emerald-200">inventory</span>
                </div>
                <span class="text-sm font-semibold">Inventory Log</span>
            </button>
            <button type="button" onclick="openBroadcastModal()" class="flex flex-col items-center gap-3 p-4 bg-white/10 hover:bg-white/20 transition-all rounded-xl border border-white/5 active:scale-95 text-center">
                <div class="w-12 h-12 rounded-full bg-emerald-500/20 flex items-center justify-center">
                    <span class="material-symbols-outlined text-emerald-200">notifications_active</span>
                </div>
                <span class="text-sm font-semibold">Global Broadcast</span>
            </button>
            <button type="button" onclick="window.location.href='/inspections'" class="flex flex-col items-center gap-3 p-4 bg-white/10 hover:bg-white/20 transition-all rounded-xl border border-white/5 active:scale-95 text-center col-span-2 md:col-span-1">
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
                <button type="button" onclick="window.location.href='/manage-requests'" class="text-sm font-bold text-emerald-700 hover:underline">View All Requests</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
                            <th class="px-6 py-4">ID</th>
                            <th class="px-6 py-4">Equipment &amp; Location</th>
                            <th class="px-6 py-4">Category</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container-high">
                        @forelse($recentRequests ?? [] as $req)
                        @php
                            $statusClass = match($req->status) {
                                'Pending' => 'bg-surface-container-high text-on-surface',
                                'In Progress' => 'bg-secondary-fixed text-on-secondary-fixed',
                                'Waiting for Parts' => 'bg-amber-100 text-amber-900',
                                default => 'bg-primary-fixed text-on-primary-fixed',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 font-bold text-sm font-mono text-emerald-950">REQ-{{ str_pad((string) $req->request_id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col">
                                    <span class="text-sm font-semibold text-slate-800">{{ $req->equipment_name ?? 'Equipment Asset' }}</span>
                                    <span class="text-xs text-slate-400">{{ $req->geographical_area ?? 'Main Facility' }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-xs font-semibold text-on-surface-variant">{{ $req->equipment_category ?? 'General' }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 {{ $statusClass }} text-[10px] font-black uppercase tracking-wider rounded-full">{{ $req->status }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button type="button" onclick="window.location.href='/manage-requests'" class="px-4 py-1.5 bg-white border border-outline-variant text-primary text-xs font-bold rounded-md hover:bg-primary hover:text-white transition-all shadow-sm active:scale-95">
                                    View
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500">No maintenance requests found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Secondary Column: System Status -->
        <div class="flex flex-col gap-6">
            <!-- System Pulse Detail -->
            <div class="aurora-gradient p-6 rounded-xl text-white shadow-lg flex items-center justify-between">
                <div class="flex-1 pr-4">
                    <p class="text-[10px] font-black uppercase tracking-[0.2em] opacity-70">System Integrity</p>
                    <h6 class="text-xl font-headline font-bold mt-0.5">{{ $stats['fleet_health_percent'] ?? 100 }}% Operational</h6>
                    <p class="text-xs text-emerald-100/80 mt-1">{{ $stats['maintenance_required'] ?? 0 }} of {{ $stats['total_equipment'] ?? 0 }} assets flagged</p>
                    <div class="w-full bg-white/15 h-1.5 rounded-full overflow-hidden mt-3">
                        <div class="h-full bg-emerald-400 rounded-full" style="width: {{ $stats['fleet_health_percent'] ?? 100 }}%"></div>
                    </div>
                </div>
                <div class="w-12 h-12 flex items-center justify-center bg-white/10 rounded-full border border-white/20 shrink-0">
                    <span class="material-symbols-outlined text-white" style="font-variation-settings: 'FILL' 1;">cloud_done</span>
                </div>
            </div>

            <!-- Alerts Shortcut Card -->
            <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm flex flex-col justify-between gap-4">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-400">Admin Alerts</p>
                    <h6 class="font-headline font-bold text-lg text-emerald-950 mt-1">Notification Center</h6>
                    <p class="text-xs text-slate-500 mt-1">View usage threshold alerts, newly filed tickets, technician repair updates, and system broadcasts.</p>
                </div>
                <button type="button" onclick="window.location.href='/notification-center'" class="w-full py-2.5 bg-surface-container-low hover:bg-primary hover:text-white text-primary text-xs font-bold rounded-lg border border-outline-variant/40 transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">notifications</span>
                    Open Notifications
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Global Broadcast Modal -->
<div id="globalBroadcastModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-surface-container-lowest rounded-2xl w-full max-w-lg shadow-2xl border border-surface-container-high overflow-hidden">
        <div class="px-6 py-4 border-b border-surface-container-high flex justify-between items-center bg-surface-container-low/50">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700">campaign</span>
                <h3 class="font-headline font-bold text-lg text-emerald-950">Send Global Broadcast</h3>
            </div>
            <button type="button" onclick="closeBroadcastModal()" class="text-slate-400 hover:text-error transition-colors">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form id="globalBroadcastForm" class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Announcement Title</label>
                <input type="text" id="bc_title" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20" placeholder="e.g. Safety Inspection Briefing at 08:00 AM">
            </div>
            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Severity Level</label>
                <select id="bc_severity" class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm font-semibold focus:ring-2 focus:ring-primary/20">
                    <option value="info">Information</option>
                    <option value="warning">Warning / Caution</option>
                    <option value="critical">Critical Alert</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Message</label>
                <textarea id="bc_message" rows="4" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20 resize-none" placeholder="Message will be delivered to all Admins, Staff, and Technicians in the Notification Center..."></textarea>
            </div>
            <div class="pt-3 flex justify-end gap-3 border-t border-surface-container-high/60">
                <button type="button" onclick="closeBroadcastModal()" class="px-5 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-md transition-colors">Cancel</button>
                <button type="submit" id="bcSubmitBtn" class="px-5 py-2 aurora-gradient text-white text-xs font-bold rounded-md shadow hover:opacity-90 transition-opacity">Send Broadcast</button>
            </div>
        </form>
    </div>
</div>

<script>
    window.openBroadcastModal = function() {
        document.getElementById('globalBroadcastModal')?.classList.remove('hidden');
    };

    window.closeBroadcastModal = function() {
        document.getElementById('globalBroadcastModal')?.classList.add('hidden');
    };

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('globalBroadcastForm');
        if (form) {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const btn = document.getElementById('bcSubmitBtn');
                if (btn) btn.disabled = true;

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch('/api/notifications/broadcast', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            title: document.getElementById('bc_title').value,
                            severity: document.getElementById('bc_severity').value,
                            message: document.getElementById('bc_message').value
                        })
                    });
                    const result = await res.json();
                    if (result.status === 'success') {
                        form.reset();
                        closeBroadcastModal();
                        if (window.refreshNotificationBadge) window.refreshNotificationBadge();
                        alert(result.message);
                    } else {
                        alert(result.message || 'Failed to send broadcast');
                    }
                } catch (err) {
                    console.error(err);
                    alert('Network error sending broadcast.');
                } finally {
                    if (btn) btn.disabled = false;
                }
            });
        }
    });
</script>
@endsection
