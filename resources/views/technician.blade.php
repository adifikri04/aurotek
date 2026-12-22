@extends('layouts.app')

@section('title', 'Technician Dashboard')

@section('content')

<!-- Dashboard Header -->
<div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
    <div>
        <span class="font-label text-xs font-bold uppercase tracking-[0.2em] text-on-surface-variant">Technician Field Portal</span>
        <h2 class="font-headline text-4xl md:text-5xl font-extrabold text-primary tracking-tighter mt-1">Active Maintenance Dispatch</h2>
    </div>
    <div class="flex items-center gap-4 bg-surface-container-lowest p-3 rounded-xl border border-surface-container-high/60 shadow-sm">
        <div class="flex flex-col items-end px-3 border-r border-outline-variant/20">
            <span class="text-[10px] font-bold text-on-surface-variant uppercase tracking-wider">Field Status</span>
            <span class="flex items-center gap-2 text-primary font-bold text-xs mt-0.5">
                <span class="maintenance-pulse"></span>
                Active Duty
            </span>
        </div>
        <div class="flex flex-col items-end px-3">
            <span class="text-[10px] font-bold text-on-surface-variant uppercase tracking-wider">Role</span>
            <div class="flex items-center gap-1.5 text-emerald-800 font-bold text-xs mt-0.5">
                <span class="material-symbols-outlined text-sm">engineering</span>
                Certified Technician
            </div>
        </div>
    </div>
</div>

<!-- Dashboard Grid -->
<div class="grid grid-cols-12 gap-8">
    <!-- Left Column: Metrics Summary & Active Facility -->
    <div class="col-span-12 lg:col-span-4 flex flex-col gap-6">
        <!-- Prominent Location Card -->
        <div class="bg-primary p-7 rounded-2xl shadow-lg text-white relative overflow-hidden">
            <div class="absolute -right-8 -bottom-8 opacity-10">
                <span class="material-symbols-outlined text-[12rem]">map</span>
            </div>
            <p class="font-label text-xs font-bold uppercase tracking-widest mb-3 text-primary-fixed flex items-center gap-1">
                <span class="material-symbols-outlined text-sm">pin_drop</span>
                Operational Facility
            </p>
            <div class="flex flex-col gap-4 relative z-10">
                <div>
                    <h3 class="font-headline font-black text-2xl leading-tight">Aurora Adventure & Eco-Park</h3>
                    <p class="text-emerald-100/70 text-xs mt-1 leading-relaxed">Waterfront Lake Dock • High Ropes Course • ATV Track • Campsite Depot</p>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/10 text-xs">
                    <div>
                        <span class="text-emerald-200/70 block text-[10px] uppercase font-bold">Total Assets</span>
                        <span class="font-bold text-white text-base">{{ $stats['total_equipment'] ?? 0 }} Tracked</span>
                    </div>
                    <div>
                        <span class="text-emerald-200/70 block text-[10px] uppercase font-bold">Fast Response</span>
                        <span class="font-bold text-white text-base">&lt; 2 hrs</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dynamic Assigned Tasks Counter -->
        <div class="bg-surface-container-lowest p-7 rounded-2xl shadow-sm border border-surface-container-high/60 relative overflow-hidden group">
            <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity">
                <span class="material-symbols-outlined text-8xl">assignment_late</span>
            </div>
            <span id="techActiveCount" class="text-4xl font-headline font-black text-primary">{{ str_pad($stats['active'] ?? 0, 2, '0', STR_PAD_LEFT) }}</span>
            <p class="font-headline font-bold text-on-surface mt-2 text-base">Active Maintenance Tickets</p>
            <p class="text-xs text-on-surface-variant mt-1.5">
                <span id="techPendingCount" class="font-bold text-error">{{ $stats['pending'] ?? 0 }}</span> pending review, 
                <span id="techInProgressCount" class="font-bold text-secondary">{{ $stats['in_progress'] ?? 0 }}</span> in progress
            </p>
        </div>

        <!-- Dynamic Efficiency Rating -->
        <div class="bg-primary-container p-7 rounded-2xl shadow-sm text-primary-fixed border border-primary/20">
            <div class="flex items-baseline justify-between">
                <span id="techEfficiencyRating" class="text-4xl font-headline font-black">{{ $stats['efficiency'] ?? 100 }}%</span>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-200">Resolution Rate</span>
            </div>
            <p class="font-headline font-bold mt-2 text-sm text-emerald-100">Equipment Fleet Health</p>
            <div class="mt-4 w-full bg-white/15 h-2 rounded-full overflow-hidden">
                <div id="techEfficiencyBar" class="h-full bg-primary-fixed rounded-full transition-all duration-500" style="width: {{ $stats['efficiency'] ?? 100 }}%"></div>
            </div>
        </div>
    </div>

    <!-- Right Column: Task Queue with Real-time Maintenance Actions -->
    <div class="col-span-12 lg:col-span-8 flex flex-col gap-6">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-3 border-b border-surface-container-high/60">
            <div>
                <h3 class="font-headline text-2xl font-extrabold text-primary">Field Maintenance Queue</h3>
                <p class="text-xs text-slate-500 mt-0.5">Review, accept, repair, and certify maintenance tickets in real time.</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-3">
                <!-- Priority / Date Sort Dropdown -->
                <div class="flex items-center gap-1.5 bg-surface-container-low px-3 py-1.5 rounded-lg border border-outline-variant/30 shadow-sm">
                    <span class="material-symbols-outlined text-[18px] text-emerald-800">sort</span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Sort:</span>
                    <select id="techSortOrder" onchange="changeTechnicianSort(this.value)" class="text-xs font-bold bg-transparent border-none text-slate-700 py-0.5 pl-1 pr-6 focus:ring-0 cursor-pointer">
                        <option value="priority_desc">⚡ Priority: High to Low</option>
                        <option value="priority_asc">🔽 Priority: Low to High</option>
                        <option value="date_desc">🕒 Time: Newest First</option>
                        <option value="date_asc">⏳ Time: Oldest First</option>
                        <option value="status">📋 Status</option>
                    </select>
                </div>

                <!-- Filter Pills -->
                <div class="flex flex-wrap gap-1.5">
                    <button onclick="loadTechnicianTasks('active')" data-filter="active" class="tech-filter-btn px-4 py-1.5 rounded-full bg-primary text-white text-xs font-bold shadow-sm transition-all">Active Queue</button>
                    <button onclick="loadTechnicianTasks('pending')" data-filter="pending" class="tech-filter-btn px-4 py-1.5 rounded-full bg-white text-xs font-bold text-on-surface-variant hover:bg-slate-100 shadow-sm border border-outline-variant/10 transition-all">Pending</button>
                    <button onclick="loadTechnicianTasks('in_progress')" data-filter="in_progress" class="tech-filter-btn px-4 py-1.5 rounded-full bg-white text-xs font-bold text-on-surface-variant hover:bg-slate-100 shadow-sm border border-outline-variant/10 transition-all">In Progress</button>
                    <button onclick="loadTechnicianTasks('waiting_for_parts')" data-filter="waiting_for_parts" class="tech-filter-btn px-4 py-1.5 rounded-full bg-white text-xs font-bold text-on-surface-variant hover:bg-slate-100 shadow-sm border border-outline-variant/10 transition-all">Waiting for Parts</button>
                    <button onclick="loadTechnicianTasks('completed')" data-filter="completed" class="tech-filter-btn px-4 py-1.5 rounded-full bg-white text-xs font-bold text-on-surface-variant hover:bg-slate-100 shadow-sm border border-outline-variant/10 transition-all">Completed</button>
                    <button onclick="loadTechnicianTasks('all')" data-filter="all" class="tech-filter-btn px-4 py-1.5 rounded-full bg-white text-xs font-bold text-on-surface-variant hover:bg-slate-100 shadow-sm border border-outline-variant/10 transition-all">All</button>
                </div>
            </div>
        </div>

        <!-- Dynamic Task Queue Container -->
        <div id="technicianTaskQueue" class="space-y-5">
            <div class="bg-surface-container-lowest p-12 rounded-xl text-center text-slate-500 font-medium border border-surface-container-high/50">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-4 border-primary border-t-transparent mb-3"></div>
                <p class="text-sm">Connecting to maintenance dispatch...</p>
            </div>
        </div>
    </div>
</div>

<!-- Maintain Request Modal -->
<div id="maintainRequestModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-surface-container-lowest rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl border border-surface-container-high animate-in fade-in zoom-in-95 duration-150">
        <div class="px-6 py-4 border-b border-surface-container-high flex justify-between items-center bg-surface-container-low/50">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700">build_circle</span>
                <h3 class="font-headline font-bold text-lg text-emerald-950" id="maintModalTitle">Maintain Request #REQ-0000</h3>
            </div>
            <button type="button" onclick="closeMaintainModal()" class="text-slate-400 hover:text-error transition-colors">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        
        <form id="maintainForm" class="p-6 space-y-5">
            <input type="hidden" id="maint_request_id" value="">
            
            <!-- Asset Overview Banner -->
            <div class="bg-surface-container-low p-4 rounded-xl border border-outline-variant/15 flex flex-col gap-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500" id="maint_eq_category">Category</span>
                    <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-slate-200 text-slate-700" id="maint_current_status_badge">Pending</span>
                </div>
                <h4 class="text-base font-extrabold text-emerald-950" id="maint_eq_name">Equipment Asset</h4>
                <p class="text-xs text-slate-500 flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">location_on</span>
                    <span id="maint_eq_location">Location</span>
                </p>
                <div class="mt-2 pt-2 border-t border-slate-200/60">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Reported Issue / Work Order:</p>
                    <p class="text-xs text-slate-700 italic bg-white/80 p-2.5 rounded border border-slate-200/40" id="maint_description">Description...</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Maintenance Status Selection -->
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1.5">Update Maintenance Status</label>
                    <select id="maint_status" required class="w-full bg-surface-container-high border-none rounded py-2.5 px-3 text-sm font-semibold focus:ring-2 focus:ring-primary/20">
                        <option value="In Progress">In Progress (Active Repair)</option>
                        <option value="Waiting for Parts">Waiting for Parts</option>
                        <option value="Completed">Completed / Resolved (Certify Good Condition)</option>
                        <option value="Pending">Pending (Under Review)</option>
                    </select>
                </div>

                <!-- Priority Level Selection -->
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1.5">Priority Level</label>
                    <select id="maint_priority" class="w-full bg-surface-container-high border-none rounded py-2.5 px-3 text-sm font-semibold focus:ring-2 focus:ring-primary/20">
                        <option value="Critical">🔴 Critical (Immediate Attention)</option>
                        <option value="High">🟠 High (Urgent)</option>
                        <option value="Medium">🟡 Medium (Normal)</option>
                        <option value="Low">⚪ Low (Routine)</option>
                    </select>
                </div>
            </div>
            <p class="text-[11px] text-slate-500">Selecting <strong>Completed</strong> automatically updates the equipment status to "Good" and logs the entry into Maintenance History.</p>

            <!-- Technician Action / Work Notes -->
            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1.5">Technician Maintenance Notes / Work Performed</label>
                <textarea id="maint_notes" rows="4" class="w-full bg-surface-container-high border-none rounded py-2.5 px-3 text-sm focus:ring-2 focus:ring-primary/20 resize-none" placeholder="Detail any physical maintenance, parts replaced, inspections completed, or post-repair test results..."></textarea>
            </div>

            <!-- Optional Maintenance Report / Proof Upload -->
            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1.5">Maintenance Report / Proof <span class="text-slate-400 font-normal normal-case">(Optional — PDF, Image, DOC)</span></label>
                <input type="file" id="maint_proof" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-primary/10 file:text-primary hover:file:bg-primary/20">
                <div id="maint_existing_proof" class="hidden mt-1.5 text-xs"></div>
            </div>

            <!-- Modal Action Buttons -->
            <div class="pt-2 flex justify-end gap-3 border-t border-surface-container-high/60">
                <button type="button" onclick="closeMaintainModal()" class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-md transition-colors">Cancel</button>
                <button type="submit" id="maintSubmitBtn" class="px-6 py-2.5 aurora-gradient text-white text-xs font-bold rounded-md shadow hover:opacity-90 transition-opacity flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">save</span>
                    Save Maintenance Record
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
