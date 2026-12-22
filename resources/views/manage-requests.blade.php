@extends('layouts.app')

@section('title', 'Request Management')

@section('content')
<!-- Header Section -->
<div class="mb-10 flex flex-col md:flex-row md:items-end justify-between gap-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-[0.2em] text-on-surface-variant mb-2 block">System Overview</span>
        <h3 class="font-headline text-4xl font-extrabold text-primary tracking-tight">Active Maintenance Requests</h3>
        <p class="text-on-surface-variant mt-2 max-w-xl">Oversee and coordinate system-wide maintenance operations across all facility zones. Real-time status tracking and technician allocation.</p>
    </div>
    @if(\App\Models\User::canExportReports())
    <div class="flex gap-3">
        <button onclick="window.location.href='/monthly-report'" class="flex items-center gap-2 px-5 py-2.5 aurora-gradient text-white rounded-md font-semibold text-sm transition-transform active:scale-95 shadow-lg shadow-primary/10">
            <span class="material-symbols-outlined text-[18px]" data-icon="download">download</span>
            Export Report
        </button>
    </div>
    @endif
</div>

<!-- Request Statistics (Bento Style) -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
    <div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-b-2 border-primary-fixed border border-surface-container-high/40">
        <div class="flex justify-between items-start mb-4">
            <span class="material-symbols-outlined text-primary p-2 bg-primary-fixed/30 rounded-lg" data-icon="pending_actions">pending_actions</span>
            <span class="text-xs font-bold text-on-surface-variant">Review</span>
        </div>
        <p class="text-sm font-medium text-on-surface-variant">Pending</p>
        <h4 id="mreqPendingCount" class="text-3xl font-black text-on-surface mt-1">--</h4>
    </div>
    
    <div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-b-2 border-secondary-fixed border border-surface-container-high/40">
        <div class="flex justify-between items-start mb-4">
            <span class="material-symbols-outlined text-secondary p-2 bg-secondary-fixed/30 rounded-lg" data-icon="sync">sync</span>
            <span class="text-xs font-bold text-on-surface-variant">Underway</span>
        </div>
        <p class="text-sm font-medium text-on-surface-variant">In Progress</p>
        <h4 id="mreqInProgressCount" class="text-3xl font-black text-on-surface mt-1">--</h4>
    </div>
    
    <div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-b-2 border-tertiary-fixed border border-surface-container-high/40">
        <div class="flex justify-between items-start mb-4">
            <span class="material-symbols-outlined text-tertiary p-2 bg-tertiary-fixed/30 rounded-lg" data-icon="inventory_2">inventory_2</span>
            <span class="text-xs font-bold text-amber-600">Logistics</span>
        </div>
        <p class="text-sm font-medium text-on-surface-variant">Waiting for Parts</p>
        <h4 id="mreqWaitingCount" class="text-3xl font-black text-on-surface mt-1">--</h4>
    </div>
    
    <div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm border-b-2 border-primary-fixed border border-surface-container-high/40">
        <div class="flex justify-between items-start mb-4">
            <span class="material-symbols-outlined text-emerald-800 p-2 bg-emerald-100 rounded-lg" data-icon="check_circle">check_circle</span>
            <span class="text-xs font-bold text-primary">Certified</span>
        </div>
        <p class="text-sm font-medium text-on-surface-variant">Completed / Resolved</p>
        <h4 id="mreqCompletedCount" class="text-3xl font-black text-on-surface mt-1">--</h4>
    </div>
</div>

<!-- Request Table -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm border border-outline-variant/20 overflow-hidden mb-10">
    <div class="px-6 py-4 border-b border-outline-variant/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h3 class="font-headline font-bold text-lg text-emerald-950">All Maintenance Requests</h3>
        <div class="flex flex-wrap items-center gap-2.5">
            <select id="mreqStatusFilter" onchange="filterRequestsTable(this.value)" aria-label="Filter requests by status" class="text-xs font-bold bg-surface-container-low border border-outline-variant/30 rounded-lg px-3 py-1.5 text-on-surface focus:ring-2 focus:ring-primary/20 cursor-pointer">
                <option value="all">All Statuses</option>
                <option value="Pending">Pending</option>
                <option value="In Progress">In Progress</option>
                <option value="Waiting for Parts">Waiting for Parts</option>
                <option value="Completed">Completed</option>
            </select>
            <div class="flex items-center gap-1.5 bg-surface-container-low px-3 py-1.5 rounded-lg border border-outline-variant/30">
                <span class="material-symbols-outlined text-[16px] text-emerald-800">sort</span>
                <select id="mreqSortOrder" onchange="sortRequestsTable(this.value)" aria-label="Sort requests" class="text-xs font-bold bg-transparent border-none text-slate-700 py-0 pl-0.5 pr-6 focus:ring-0 cursor-pointer">
                    <option value="date_desc">🕒 Time: Newest First</option>
                    <option value="date_asc">⏳ Time: Oldest First</option>
                    <option value="priority_desc">⚡ Priority: High to Low</option>
                    <option value="priority_asc">🔽 Priority: Low to High</option>
                    <option value="status">📋 Status</option>
                </select>
            </div>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-outline-variant/20 text-xs uppercase tracking-widest text-on-surface-variant font-bold">
                    <th class="px-6 py-4">Request ID</th>
                    <th class="px-6 py-4">Equipment</th>
                    <th class="px-6 py-4">Category</th>
                    <th class="px-6 py-4">Priority</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Date</th>
                    @if(\App\Models\User::canMaintainRequests())
                    <th class="px-6 py-4 text-right">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody id="requestsTableBody" class="divide-y divide-outline-variant/10">
                <tr>
                    <td colspan="{{ \App\Models\User::canMaintainRequests() ? 7 : 6 }}" class="px-6 py-8 text-center text-slate-500">Loading requests...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

@if(\App\Models\User::canMaintainRequests())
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
@endif

@endsection
