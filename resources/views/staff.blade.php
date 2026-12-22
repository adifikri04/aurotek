@extends('layouts.app')

@section('title', 'Staff Dashboard')

@section('content')
<div class="p-2 sm:p-6 md:p-10 max-w-7xl mx-auto">
    <!-- Hero Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-10">
        <div class="space-y-2">
            <div class="flex items-center gap-2">
                <span class="text-[10px] font-bold tracking-[0.2em] text-on-surface-variant uppercase">Staff Dashboard</span>
                <div class="h-[1px] w-8 bg-outline-variant"></div>
            </div>
            <h2 class="text-3xl md:text-4xl font-headline font-extrabold tracking-tight text-on-surface">Welcome back, {{ \Illuminate\Support\Facades\Auth::check() ? \Illuminate\Support\Facades\Auth::user()->username : 'Staff Member' }}.</h2>
            <p class="text-on-surface-variant max-w-lg text-sm">Real-time equipment condition and maintenance tracking across Aurora Adventure &amp; Eco-Park.</p>
        </div>
        <!-- Prominent Submit Button -->
        <button type="button" onclick="window.location.href='/submit-request'" class="shine-effect aurora-gradient text-on-primary px-6 py-4 md:px-9 md:py-5 rounded-xl font-bold flex items-center gap-4 shadow-xl shadow-emerald-900/20 hover:scale-[1.02] active:scale-95 transition-all group">
            <div class="bg-white/20 p-2 rounded-lg group-hover:bg-white/30 transition-colors">
                <span class="material-symbols-outlined text-2xl">add_box</span>
            </div>
            <div class="text-left">
                <span class="block text-sm font-bold uppercase tracking-widest leading-none mb-1">New Request</span>
                <span class="block text-xs font-normal opacity-80 leading-none">Submit maintenance ticket</span>
            </div>
        </button>
    </div>

    <div class="grid grid-cols-12 gap-8 mb-10">
        <!-- Main Dashboard Column -->
        <div class="col-span-12 lg:col-span-8 space-y-8">
            <!-- Bento Grid Dashboard -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- System Status Card -->
                <div class="bg-surface-container-lowest p-7 rounded-2xl border border-outline-variant/10 shadow-sm flex flex-col justify-between min-h-[210px] hover:border-emerald-200 transition-colors">
                    <div class="flex justify-between items-start">
                        <div class="maintenance-pulse"></div>
                        <span class="text-[10px] font-bold text-emerald-800 bg-emerald-100 px-3 py-1 rounded-full uppercase">Fleet Live</span>
                    </div>
                    <div>
                        <h3 class="text-4xl font-headline font-black text-primary mb-1">{{ $stats['fleet_health_percent'] ?? 100 }}%</h3>
                        <p class="text-on-surface-variant text-sm font-medium">Equipment Readiness Score ({{ ($stats['total_equipment'] ?? 0) - ($stats['maintenance_required'] ?? 0) }} / {{ $stats['total_equipment'] ?? 0 }} ready)</p>
                    </div>
                    <div class="h-2 w-full bg-surface-container-high rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-700" style="width: {{ $stats['fleet_health_percent'] ?? 100 }}%"></div>
                    </div>
                </div>

                <!-- Active Workloads -->
                <div class="bg-surface-container-lowest p-7 rounded-2xl border border-outline-variant/10 shadow-sm flex flex-col justify-between hover:border-secondary/20 transition-colors">
                    <h4 class="font-headline font-bold text-lg text-on-surface">Queue Overview</h4>
                    <div class="flex flex-col gap-5 mt-3">
                        <div class="flex items-center gap-4">
                            <div class="bg-secondary-fixed w-12 h-12 rounded-xl flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-on-secondary-fixed">engineering</span>
                            </div>
                            <div>
                                <p class="text-2xl font-bold leading-none">{{ str_pad((string) ($stats['in_progress'] ?? 0), 2, '0', STR_PAD_LEFT) }}</p>
                                <p class="text-xs text-on-surface-variant font-medium mt-1">Ongoing Tasks</p>
                            </div>
                            <div class="ml-auto bg-slate-100 px-2 py-1 rounded text-[10px] font-bold text-slate-500 tracking-tighter">IN REPAIR</div>
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="bg-tertiary-fixed w-12 h-12 rounded-xl flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-on-tertiary-fixed">pending_actions</span>
                            </div>
                            <div>
                                <p class="text-2xl font-bold leading-none">{{ str_pad((string) ($stats['pending'] ?? 0), 2, '0', STR_PAD_LEFT) }}</p>
                                <p class="text-xs text-on-surface-variant font-medium mt-1">Pending Review</p>
                            </div>
                            <div class="ml-auto bg-orange-50 px-2 py-1 rounded text-[10px] font-bold text-orange-600 tracking-tighter">AWAITING</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Maintenance List -->
            <div class="bg-surface-container-lowest rounded-2xl p-6 sm:p-8 border border-outline-variant/10 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                    <div>
                        <h3 class="text-2xl font-headline font-bold text-on-surface">Recent Submissions</h3>
                        <p class="text-on-surface-variant text-sm mt-1">Live status of recent facility maintenance tickets</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <select id="staffStatusFilter" onchange="filterStaffRequests(this.value)" aria-label="Filter recent requests" class="text-xs font-bold bg-surface-container-low border border-outline-variant/30 rounded-lg px-3 py-2 text-on-surface focus:ring-2 focus:ring-primary/20 cursor-pointer">
                            <option value="all">All Statuses</option>
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Waiting for Parts">Waiting for Parts</option>
                            <option value="Completed">Completed</option>
                        </select>
                        <div class="flex items-center gap-1.5 bg-surface-container-low px-3 py-1.5 rounded-lg border border-outline-variant/30">
                            <span class="material-symbols-outlined text-[16px] text-emerald-800">sort</span>
                            <select id="staffSortOrder" onchange="sortStaffRequests(this.value)" aria-label="Sort recent requests" class="text-xs font-bold bg-transparent border-none text-slate-700 py-0.5 pl-0.5 pr-6 focus:ring-0 cursor-pointer">
                                <option value="date_desc">🕒 Time: Newest First</option>
                                <option value="date_asc">⏳ Time: Oldest First</option>
                                <option value="priority_desc">⚡ Priority: High to Low</option>
                                <option value="priority_asc">🔽 Priority: Low to High</option>
                                <option value="status">📋 Status</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div id="staffRecentRequestsList" class="divide-y divide-outline-variant/10">
                    @forelse($recentRequests ?? [] as $req)
                    @php
                        $statusColors = match($req->status) {
                            'Pending' => 'bg-amber-100 text-amber-800',
                            'In Progress' => 'bg-blue-100 text-blue-800',
                            'Waiting for Parts' => 'bg-orange-100 text-orange-800',
                            default => 'bg-emerald-100 text-emerald-800',
                        };
                        $reqCode = 'REQ-'.str_pad((string) $req->request_id, 4, '0', STR_PAD_LEFT);
                        $createdLabel = $req->created_at ? \Carbon\Carbon::parse($req->created_at, 'UTC')->setTimezone('Asia/Kuala_Lumpur')->format('M j, Y • g:i A') : 'Recent';
                        $createdTs = $req->created_at ? \Carbon\Carbon::parse($req->created_at)->timestamp : 0;
                        $targetUrl = in_array($req->status, ['Completed', 'Resolved'], true) ? '/maintenance-history' : '/manage-requests';
                    @endphp
                    <div class="staff-req-item group py-5 first:pt-0 last:pb-0" data-status="{{ $req->status }}" data-priority="{{ $req->priority ?? 'Medium' }}" data-created="{{ $createdTs }}" data-id="{{ $req->request_id }}">
                        <div class="flex flex-col md:flex-row md:items-center gap-4">
                            <div class="w-11 h-11 rounded-xl bg-surface-container-high flex items-center justify-center shrink-0 text-emerald-800">
                                <span class="material-symbols-outlined">build_circle</span>
                            </div>
                            <div class="flex-grow min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <h5 class="font-bold text-on-surface group-hover:text-primary transition-colors">{{ $req->equipment_name ?? 'Equipment Asset' }}</h5>
                                    <span class="{{ $statusColors }} text-[9px] font-black px-2 py-0.5 rounded uppercase tracking-wider">{{ $req->status }}</span>
                                    <span class="text-[10px] font-bold text-slate-500">{{ $req->priority ?? 'Medium' }}</span>
                                </div>
                                <p class="text-on-surface-variant text-sm line-clamp-1">{{ $req->description }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-4">
                                    <a class="text-xs font-bold text-emerald-700 hover:text-emerald-900 flex items-center gap-1 group/link" href="{{ $targetUrl }}">
                                        View Details <span class="material-symbols-outlined text-sm group-hover/link:translate-x-0.5 transition-transform">arrow_forward</span>
                                    </a>
                                    <span class="text-[10px] text-outline uppercase font-bold tracking-tight">ID: {{ $reqCode }}</span>
                                    @if($req->geographical_area)
                                    <span class="text-[10px] text-slate-400 font-semibold">{{ $req->geographical_area }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-left md:text-right shrink-0">
                                <p class="text-sm font-bold text-on-surface">{{ $createdLabel }}</p>
                                <p class="text-[10px] text-on-surface-variant">{{ $req->equipment_category ?? 'General' }}</p>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="py-8 text-center text-sm text-slate-500">No maintenance requests submitted yet.</div>
                    @endforelse
                </div>

                <div class="mt-6 pt-6 border-t border-outline-variant/10 flex flex-wrap justify-center gap-3">
                    <button type="button" onclick="window.location.href='/manage-requests'" class="bg-surface hover:bg-surface-container-high border border-outline-variant/30 text-primary px-6 py-2.5 rounded-lg text-xs font-bold transition-all active:scale-95 flex items-center gap-2">
                        <span class="material-symbols-outlined text-base">list_alt</span> View All Active Requests
                    </button>
                    <button type="button" onclick="window.location.href='/maintenance-history'" class="bg-surface hover:bg-surface-container-high border border-outline-variant/30 text-primary px-6 py-2.5 rounded-lg text-xs font-bold transition-all active:scale-95 flex items-center gap-2">
                        <span class="material-symbols-outlined text-base">history</span> Maintenance History
                    </button>
                </div>
            </div>
        </div>

        <!-- Right Sidebar: Notifications, Safety & Quick Shortcuts -->
        <div class="col-span-12 lg:col-span-4 space-y-6">
            <!-- Recent Alerts / Updates -->
            <div class="bg-surface-container-lowest rounded-2xl p-6 border border-outline-variant/10 shadow-sm">
                <div class="flex items-center justify-between mb-5">
                    <h4 class="font-headline font-bold text-lg flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">notifications</span>
                        Recent Alerts
                    </h4>
                    <a class="text-[10px] font-bold text-emerald-700 uppercase hover:underline" href="/notification-center">See All</a>
                </div>
                <div class="space-y-3">
                    @forelse($recentNotifications ?? [] as $noti)
                    <a href="{{ $noti->link ?: '/notification-center' }}" class="block p-4 bg-emerald-50/50 rounded-xl border border-emerald-100 hover:bg-emerald-50 transition-colors">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="bg-emerald-700 text-[8px] text-white font-black px-1.5 py-0.5 rounded uppercase">{{ strtoupper($noti->severity ?? 'INFO') }}</span>
                            <span class="text-[10px] text-emerald-800 font-bold">{{ $noti->created_at ? \Carbon\Carbon::parse($noti->created_at)->diffForHumans() : 'Recent' }}</span>
                        </div>
                        <h5 class="font-bold text-sm text-emerald-950">{{ $noti->title }}</h5>
                        <p class="text-xs text-emerald-800/80 mt-1 line-clamp-2">{{ $noti->message }}</p>
                    </a>
                    @empty
                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-100">
                        <h5 class="font-bold text-sm text-on-surface">All Caught Up</h5>
                        <p class="text-xs text-on-surface-variant mt-1 leading-relaxed">Notifications for ticket completions and system broadcasts will appear here.</p>
                    </div>
                    @endforelse
                </div>
            </div>

            <!-- Safety Tips -->
            <div class="bg-primary text-on-primary rounded-2xl p-6 shadow-lg shadow-primary/10 relative overflow-hidden group">
                <span class="material-symbols-outlined absolute -right-4 -top-4 text-white/10 text-9xl rotate-12 group-hover:rotate-0 transition-transform duration-500">health_and_safety</span>
                <div class="relative z-10">
                    <h4 class="font-headline font-bold text-lg flex items-center gap-2 mb-3">
                        <span class="material-symbols-outlined text-emerald-300">verified_user</span>
                        Safety Tip of the Day
                    </h4>
                    <p class="text-sm font-medium leading-relaxed mb-5 opacity-90 italic">"Always scan or log equipment usage after every guest session and never issue gear marked Maintenance Required."</p>
                    <button type="button" onclick="openSafetyManualModal()" class="w-full py-2.5 bg-white/10 hover:bg-white/20 rounded-lg text-xs font-bold uppercase tracking-widest transition-colors">Browse Safety Guidelines</button>
                </div>
            </div>

            <!-- Emergency Dispatch Card -->
            <div class="bg-amber-50 rounded-2xl p-6 border border-amber-200">
                <div class="flex gap-4">
                    <div class="bg-amber-100 w-10 h-10 rounded-lg flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-amber-800">support_agent</span>
                    </div>
                    <div>
                        <h5 class="font-bold text-on-surface text-sm mb-1">Emergency Dispatch</h5>
                        <p class="text-xs text-on-surface-variant leading-relaxed mb-3">Spotted a critical hazard on ATVs, high ropes, or watercraft? Submit an immediate Critical ticket.</p>
                        <button type="button" onclick="window.location.href='/submit-request?priority=Critical'" class="flex items-center gap-2 text-xs font-black text-amber-900 uppercase tracking-wider group">
                            Report Critical Issue <span class="material-symbols-outlined text-lg group-hover:translate-x-1 transition-transform">arrow_forward</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Safety Guidelines Modal -->
<div id="safetyManualModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-surface-container-lowest rounded-2xl w-full max-w-lg shadow-2xl border border-surface-container-high overflow-hidden">
        <div class="px-6 py-4 border-b border-surface-container-high flex justify-between items-center bg-surface-container-low/50">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700">health_and_safety</span>
                <h3 class="font-headline font-bold text-lg text-emerald-950">Aurora Field Safety Guidelines</h3>
            </div>
            <button type="button" onclick="closeSafetyManualModal()" class="text-slate-400 hover:text-error transition-colors">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="p-6 space-y-3 text-xs text-slate-700 leading-relaxed">
            <div class="p-3 bg-surface-container-low rounded-lg">
                <strong class="text-emerald-950 block mb-0.5">1. Pre-Session Visual &amp; QR Check</strong>
                Scan the item's QR tag via <a href="/qr-scanner" class="text-primary font-bold underline">QR Scanner</a> before and after use. Do not issue any item showing <em>Maintenance Required</em> or <em>Under Maintenance</em>.
            </div>
            <div class="p-3 bg-surface-container-low rounded-lg">
                <strong class="text-emerald-950 block mb-0.5">2. High Rope &amp; Water Sports Lockout</strong>
                Harnesses, carabiners, flying fox trolleys, PFDs, and kayak hulls with cracks or frayed webbing must be immediately tagged out with a <strong>Critical</strong> ticket.
            </div>
            <div class="p-3 bg-surface-container-low rounded-lg">
                <strong class="text-emerald-950 block mb-0.5">3. ATV &amp; Facility Inspection</strong>
                Log ride cycles after each trail session. Report engine overheating, brake wear, or facility power issues immediately.
            </div>
            <div class="pt-2 flex justify-end">
                <button type="button" onclick="closeSafetyManualModal()" class="px-5 py-2 aurora-gradient text-white font-bold rounded-md">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.filterStaffRequests = function(status) {
        document.querySelectorAll('.staff-req-item').forEach(el => {
            const itemStatus = el.getAttribute('data-status') || '';
            const show = status === 'all' || itemStatus === status || (status === 'Completed' && itemStatus === 'Resolved');
            el.classList.toggle('hidden', !show);
        });
    };

    window.sortStaffRequests = function(sortVal) {
        const container = document.getElementById('staffRecentRequestsList');
        if (!container) return;

        const items = Array.from(container.querySelectorAll('.staff-req-item'));
        if (items.length <= 1) return;

        const priorityWeights = { 'critical': 4, 'high': 3, 'medium': 2, 'low': 1 };
        const statusWeights = { 'pending': 1, 'in progress': 2, 'waiting for parts': 3, 'completed': 4, 'resolved': 4 };

        items.sort((a, b) => {
            const pA = priorityWeights[(a.getAttribute('data-priority') || 'medium').toLowerCase()] || 0;
            const pB = priorityWeights[(b.getAttribute('data-priority') || 'medium').toLowerCase()] || 0;
            const sA = statusWeights[(a.getAttribute('data-status') || '').toLowerCase()] || 99;
            const sB = statusWeights[(b.getAttribute('data-status') || '').toLowerCase()] || 99;
            const dA = Number(a.getAttribute('data-created')) || 0;
            const dB = Number(b.getAttribute('data-created')) || 0;

            if (sortVal === 'priority_desc') {
                return pB !== pA ? pB - pA : dB - dA;
            }
            if (sortVal === 'priority_asc') {
                return pA !== pB ? pA - pB : dB - dA;
            }
            if (sortVal === 'date_asc') {
                return dA - dB;
            }
            if (sortVal === 'status') {
                return sA !== sB ? sA - sB : pB - pA;
            }
            return dB - dA;
        });

        items.forEach(item => container.appendChild(item));
    };

    window.openSafetyManualModal = function() {
        document.getElementById('safetyManualModal')?.classList.remove('hidden');
    };

    window.closeSafetyManualModal = function() {
        document.getElementById('safetyManualModal')?.classList.add('hidden');
    };
</script>
@endsection
