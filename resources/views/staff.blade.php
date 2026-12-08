@extends('layouts.app')

@section('title', 'Staff Dashboard')

@section('content')
<div class="p-2 sm:p-6 md:p-12 max-w-7xl mx-auto">
<!-- Hero Section -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-8 mb-12">
<div class="space-y-2">
<div class="flex items-center gap-2">
<span class="text-[10px] font-bold tracking-[0.2em] text-on-surface-variant uppercase">Staff Dashboard</span>
<div class="h-[1px] w-8 bg-outline-variant"></div>
</div>
<h2 class="text-4xl font-headline font-extrabold tracking-tight text-on-surface">Welcome back, Sarah Jenkins.</h2>
<p class="text-on-surface-variant max-w-lg">Real-time status of northern wing properties and maintenance cycles.</p>
</div>
<!-- Highly Prominent Submit Button -->
<button onclick="window.location.href='/submit-request'" class="shine-effect aurora-gradient text-on-primary px-6 py-4 md:px-10 md:py-5 rounded-xl font-bold flex items-center gap-4 shadow-xl shadow-emerald-900/20 hover:scale-[1.02] active:scale-95 transition-all group">
<div class="bg-white/20 p-2 rounded-lg group-hover:bg-white/30 transition-colors">
<span class="material-symbols-outlined text-2xl">add_box</span>
</div>
<div class="text-left">
<span class="block text-sm font-bold uppercase tracking-widest leading-none mb-1">New Request</span>
<span class="block text-xs font-normal opacity-80 leading-none">Submit maintenance ticket</span>
</div>
</button>
</div>
<div class="grid grid-cols-12 gap-8 mb-12">
<!-- Main Dashboard Column -->
<div class="col-span-12 lg:col-span-8 space-y-8">
<!-- Bento Grid Dashboard -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
<!-- System Status Card -->
<div class="col-span-2 lg:col-span-1 bg-surface-container-lowest p-8 rounded-2xl border border-outline-variant/10 shadow-sm flex flex-col justify-between min-h-[220px] hover:border-emerald-200 transition-colors">
<div class="flex justify-between items-start">
<div class="maintenance-pulse"></div>
<span class="text-[10px] font-bold text-emerald-800 bg-emerald-100 px-3 py-1 rounded-full uppercase">Telemetry Live</span>
</div>
<div>
<h3 class="text-4xl font-headline font-black text-primary mb-1">98.2%</h3>
<p class="text-on-surface-variant text-sm font-medium">Facility Uptime Score</p>
</div>
<div class="h-2 w-full bg-surface-container-high rounded-full overflow-hidden">
<div class="h-full bg-emerald-700 w-[98%]"></div>
</div>
</div>
<!-- Active Workloads -->
<div class="col-span-2 lg:col-span-1 bg-surface-container-lowest p-8 rounded-2xl border border-outline-variant/10 shadow-sm flex flex-col justify-between hover:border-secondary/20 transition-colors">
<h4 class="font-headline font-bold text-lg text-on-surface">Queue Overview</h4>
<div class="flex flex-col gap-6">
<div class="flex items-center gap-4">
<div class="bg-secondary-fixed w-12 h-12 rounded-xl flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-on-secondary-fixed">engineering</span>
</div>
<div>
<p class="text-2xl font-bold leading-none">14</p>
<p class="text-xs text-on-surface-variant font-medium mt-1">Ongoing Tasks</p>
</div>
<div class="ml-auto bg-slate-100 px-2 py-1 rounded text-[10px] font-bold text-slate-500 tracking-tighter">NORTH WING</div>
</div>
<div class="flex items-center gap-4">
<div class="bg-tertiary-fixed w-12 h-12 rounded-xl flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-on-tertiary-fixed">pending_actions</span>
</div>
<div>
<p class="text-2xl font-bold leading-none">03</p>
<p class="text-xs text-on-surface-variant font-medium mt-1">Pending Review</p>
</div>
<div class="ml-auto bg-orange-50 px-2 py-1 rounded text-[10px] font-bold text-orange-600 tracking-tighter">URGENT</div>
</div>
</div>
</div>
</div>
<!-- Maintenance List -->
<div class="bg-surface-container-lowest rounded-2xl p-8 border border-outline-variant/10 shadow-sm">
<div class="flex items-center justify-between mb-8">
<div>
<h3 class="text-2xl font-headline font-bold text-on-surface">Recent Submissions</h3>
<p class="text-on-surface-variant text-sm mt-1">Current status of your reported issues</p>
</div>
<button class="text-on-surface font-semibold text-sm flex items-center gap-2 hover:bg-surface-container-high px-4 py-2 rounded-lg transition-colors border border-outline-variant/20">
<span class="material-symbols-outlined text-sm">filter_list</span> Filter
                            </button>
</div>
<div class="divide-y divide-outline-variant/10">
<!-- Request Item 1 -->
<div class="group py-6 first:pt-0 last:pb-0">
<div class="flex flex-col md:flex-row md:items-center gap-6">
<div class="w-12 h-12 rounded-xl bg-surface-container-high flex items-center justify-center shrink-0 group-hover:bg-amber-50 group-hover:text-amber-700 transition-colors">
<span class="material-symbols-outlined">ac_unit</span>
</div>
<div class="flex-grow">
<div class="flex items-center gap-3 mb-1">
<h5 class="font-bold text-on-surface group-hover:text-primary transition-colors">HVAC Unit Noise - North Wing 4B</h5>
<span class="bg-amber-100 text-amber-800 text-[9px] font-black px-2 py-0.5 rounded uppercase tracking-wider">Pending</span>
</div>
<p class="text-on-surface-variant text-sm line-clamp-1">Intermittent grinding sound reported by staff. Requires immediate inspection before full cycle failure.</p>
<div class="mt-2 flex items-center gap-4">
<a class="text-xs font-bold text-emerald-700 hover:text-emerald-900 flex items-center gap-1 group/link" href="#">
                                                View Details <span class="material-symbols-outlined text-sm group-hover/link:translate-x-0.5 transition-transform">arrow_forward</span>
</a>
<span class="text-[10px] text-outline uppercase font-bold tracking-tight">ID: REQ-88219</span>
</div>
</div>
<div class="text-right shrink-0">
<p class="text-sm font-bold text-on-surface">Oct 24, 2023</p>
<p class="text-[10px] text-on-surface-variant">2 hours ago</p>
</div>
</div>
</div>
<!-- Request Item 2 -->
<div class="group py-6">
<div class="flex flex-col md:flex-row md:items-center gap-6">
<div class="w-12 h-12 rounded-xl bg-surface-container-high flex items-center justify-center shrink-0 group-hover:bg-blue-50 group-hover:text-blue-700 transition-colors">
<span class="material-symbols-outlined">lightbulb</span>
</div>
<div class="flex-grow">
<div class="flex items-center gap-3 mb-1">
<h5 class="font-bold text-on-surface group-hover:text-primary transition-colors">Lobby Lighting Panel Retrofit</h5>
<span class="bg-blue-100 text-blue-800 text-[9px] font-black px-2 py-0.5 rounded uppercase tracking-wider">In Progress</span>
</div>
<p class="text-on-surface-variant text-sm line-clamp-1">Switching main lobby arrays to energy-efficient LED modules. Assigned to Electrician Team B.</p>
<div class="mt-2 flex items-center gap-4">
<a class="text-xs font-bold text-emerald-700 hover:text-emerald-900 flex items-center gap-1 group/link" href="#">
                                                Track Progress <span class="material-symbols-outlined text-sm group-hover/link:translate-x-0.5 transition-transform">arrow_forward</span>
</a>
<span class="text-[10px] text-outline uppercase font-bold tracking-tight">ID: REQ-88104</span>
</div>
</div>
<div class="text-right shrink-0">
<p class="text-sm font-bold text-on-surface">Oct 22, 2023</p>
<p class="text-[10px] text-on-surface-variant">2 days ago</p>
</div>
</div>
</div>
<!-- Request Item 3 -->
<div class="group py-6">
<div class="flex flex-col md:flex-row md:items-center gap-6">
<div class="w-12 h-12 rounded-xl bg-surface-container-high flex items-center justify-center shrink-0 group-hover:bg-emerald-50 group-hover:text-emerald-700 transition-colors">
<span class="material-symbols-outlined">water_drop</span>
</div>
<div class="flex-grow">
<div class="flex items-center gap-3 mb-1">
<h5 class="font-bold text-on-surface group-hover:text-primary transition-colors">Cafeteria Pipe Leak - Main Line</h5>
<span class="bg-emerald-100 text-emerald-800 text-[9px] font-black px-2 py-0.5 rounded uppercase tracking-wider">Completed</span>
</div>
<p class="text-on-surface-variant text-sm line-clamp-1">Sealed joint 14A. Pressure tested and verified. Area cleaned and returned to service.</p>
<div class="mt-2 flex items-center gap-4">
<a class="text-xs font-bold text-emerald-700 hover:text-emerald-900 flex items-center gap-1 group/link" href="#">
                                                View Completion Report <span class="material-symbols-outlined text-sm group-hover/link:translate-x-0.5 transition-transform">arrow_forward</span>
</a>
<span class="text-[10px] text-outline uppercase font-bold tracking-tight">ID: REQ-87992</span>
</div>
</div>
<div class="text-right shrink-0">
<p class="text-sm font-bold text-on-surface">Oct 19, 2023</p>
<p class="text-[10px] text-on-surface-variant">5 days ago</p>
</div>
</div>
</div>
</div>
<div class="mt-8 pt-8 border-t border-outline-variant/10 flex justify-center">
<button class="bg-surface hover:bg-surface-container-high border border-outline-variant/30 text-primary px-8 py-3 rounded-lg text-sm font-bold transition-all active:scale-95 flex items-center gap-2">
<span class="material-symbols-outlined text-lg">history</span> View All Historical Requests
                            </button>
</div>
</div>
</div>
<!-- Right Sidebar: News & Info -->
<div class="col-span-12 lg:col-span-4 space-y-8">
<!-- Company News & Safety Section -->
<div class="bg-surface-container-lowest rounded-2xl p-6 border border-outline-variant/10 shadow-sm">
<div class="flex items-center justify-between mb-6">
<h4 class="font-headline font-bold text-lg flex items-center gap-2">
<span class="material-symbols-outlined text-primary">campaign</span>
                                Company News
                            </h4>
<a class="text-[10px] font-bold text-emerald-700 uppercase hover:underline" href="#">See All</a>
</div>
<div class="space-y-4">
<div class="p-4 bg-emerald-50/50 rounded-xl border border-emerald-100 group cursor-pointer hover:bg-emerald-50 transition-colors">
<div class="flex items-center gap-2 mb-2">
<span class="bg-emerald-600 text-[8px] text-white font-black px-1.5 py-0.5 rounded uppercase">NEW POLICY</span>
<span class="text-[10px] text-emerald-800 font-bold">2h ago</span>
</div>
<h5 class="font-bold text-sm text-emerald-950 group-hover:underline">Updated Safety Protocols for HVAC</h5>
<p class="text-xs text-emerald-800/70 mt-1 leading-relaxed">Mandatory double-locking on all exterior units starts Monday.</p>
</div>
<div class="p-4 bg-slate-50 rounded-xl border border-slate-100 group cursor-pointer hover:bg-slate-100 transition-colors">
<div class="flex items-center gap-2 mb-2">
<span class="bg-slate-500 text-[8px] text-white font-black px-1.5 py-0.5 rounded uppercase">EVENT</span>
<span class="text-[10px] text-slate-500 font-bold">Yesterday</span>
</div>
<h5 class="font-bold text-sm text-on-surface group-hover:underline">Monthly Staff Training Session</h5>
<p class="text-xs text-on-surface-variant mt-1 leading-relaxed">Join us on Friday for the new telemetry software walkthrough.</p>
</div>
</div>
</div>
<!-- Safety Tips -->
<div class="bg-primary text-on-primary rounded-2xl p-6 shadow-lg shadow-primary/10 relative overflow-hidden group">
<span class="material-symbols-outlined absolute -right-4 -top-4 text-white/10 text-9xl rotate-12 group-hover:rotate-0 transition-transform duration-500">health_and_safety</span>
<div class="relative z-10">
<h4 class="font-headline font-bold text-lg flex items-center gap-2 mb-4">
<span class="material-symbols-outlined text-emerald-300">verified_user</span>
                                Safety Tip of the Day
                            </h4>
<p class="text-sm font-medium leading-relaxed mb-6 opacity-90 italic">"Always verify electrical lockout procedures with your supervisor before beginning any high-voltage panel repairs."</p>
<button class="w-full py-3 bg-white/10 hover:bg-white/20 rounded-lg text-xs font-bold uppercase tracking-widest transition-colors">Browse Safety Manual</button>
</div>
</div>
<!-- Support Card -->
<div class="bg-amber-50 rounded-2xl p-6 border border-amber-200">
<div class="flex gap-4">
<div class="bg-amber-100 w-10 h-10 rounded-lg flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-amber-800">support_agent</span>
</div>
<div>
<h5 class="font-bold text-on-surface text-sm mb-1">Emergency Dispatch</h5>
<p class="text-xs text-on-surface-variant leading-relaxed mb-4">For immediate safety hazards or structural failures, contact our 24/7 hotline.</p>
<button class="flex items-center gap-2 text-xs font-black text-amber-900 uppercase tracking-wider group">
                                    Call Now <span class="material-symbols-outlined text-lg group-hover:translate-x-1 transition-transform">call</span>
</button>
</div>
</div>
</div>
</div>
</div>
<!-- Visual Featured Area -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-8">
<div class="md:col-span-3 relative h-80 rounded-2xl overflow-hidden group shadow-lg">
<img alt="Maintenance crew at work" class="w-full h-full object-cover transition-transform duration-1000 group-hover:scale-105" src="https://lh3.googleusercontent.com/aida-public/AB6AXuBRVb_GmdzZ-Uda96gAhEetK_wwP7arBPLbiP_u_VCYm53cludO7xmiM05X8Js-ve2NHQ60K1CZdAhsm-G_yOxVk46yak1jWrUnyFL01kNWVFaed9Uv3jGPGU1GLNqn341q95DY27ceWsXHHG7sa5keFGxz88mi_vwmEeUujzm3ThE2Pa9eiCtCSKm2O7quaV4oqHxKAKY0nogOCAn2qCdGlcYZ_hqZT5jeFil4b-wJlx12WOy72nhd1PJ6yXy-g8LsktxOzgO445aZ"/>
<div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent flex items-end p-10">
<div class="text-white">
<span class="bg-emerald-600 text-[10px] font-black px-2 py-1 rounded uppercase mb-4 inline-block">Featured Highlight</span>
<h4 class="text-3xl font-bold font-headline mb-2">Our Commitment to Excellence</h4>
<p class="text-sm text-white/80 max-w-xl">Aurora's maintenance crew has achieved a 0-incident record for 400 consecutive days. Thank you for following our updated safety protocols.</p>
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
                dashboardLink.href = '/' + role;
            }
        }
    });
</script>

@endsection
