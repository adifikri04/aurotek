@extends('layouts.app')

@section('title', 'Maintenance History')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Records & Certifications</span>
            <h3 class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">Maintenance History</h3>
            <p class="text-sm text-slate-500 mt-1">Verified audit log of completed equipment repairs, parts replacements, and safety inspections.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-1.5 bg-surface-container-lowest px-3 py-2 rounded-md border border-surface-container-high/60 shadow-sm">
                <span class="material-symbols-outlined text-[16px] text-emerald-800">sort</span>
                <select id="historySortOrder" onchange="sortMaintenanceHistory(this.value)" aria-label="Sort maintenance history by time" class="text-xs font-bold bg-transparent border-none text-slate-700 py-0 pl-0.5 pr-6 focus:ring-0 cursor-pointer">
                    <option value="time_desc">🕒 Time: Newest First</option>
                    <option value="time_asc">⏳ Time: Oldest First</option>
                </select>
            </div>
            @if(\App\Models\User::canExportReports())
            <button onclick="window.print()" class="px-5 py-2.5 bg-surface-container-lowest text-on-surface-variant font-bold text-xs rounded-md border border-surface-container-high/60 shadow-sm hover:bg-surface-container-low transition-colors flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm">print</span>
                Print Logs
            </button>
            @endif
        </div>
    </div>
    
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden border border-surface-container-high/50">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
                        <th class="px-6 py-4">Task ID</th>
                        <th class="px-6 py-4">Equipment / Area</th>
                        <th class="px-6 py-4">Category</th>
                        <th class="px-6 py-4">Date Completed</th>
                        <th class="px-6 py-4">Certified By</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="historyTableBody" class="divide-y divide-surface-container-high">
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-500 font-medium">Loading maintenance records...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- History Log Modal -->
<div id="historyLogModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-surface-container-lowest rounded-2xl w-full max-w-lg shadow-2xl border border-surface-container-high overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="px-6 py-4 border-b border-surface-container-high flex justify-between items-center bg-surface-container-low/50">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700">verified</span>
                <h3 class="font-headline font-bold text-lg text-emerald-950" id="histLogTitle">Maintenance Certification</h3>
            </div>
            <button type="button" onclick="closeHistoryLogModal()" class="text-slate-400 hover:text-error transition-colors">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="p-6 space-y-4">
            <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/60">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider" id="histLogCategory">Category</p>
                <h4 class="text-lg font-extrabold text-emerald-950 mt-0.5" id="histLogEquipment">Equipment Name</h4>
                <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">location_on</span>
                    <span id="histLogLocation">Location</span>
                </p>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Technician Work Performed & Notes:</p>
                <div class="bg-emerald-50/40 p-4 rounded-xl border border-emerald-100 text-sm text-slate-700 leading-relaxed italic" id="histLogNotes">
                    Notes...
                </div>
            </div>
            <div id="histLogProofContainer" class="hidden">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Attached Report / Proof:</p>
                <a id="histLogProofLink" href="#" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-primary/10 text-primary text-xs font-bold hover:bg-primary/20 transition-colors">
                    <span class="material-symbols-outlined text-sm">attach_file</span>
                    <span id="histLogProofName">View Attachment</span>
                </a>
            </div>
            <div class="flex justify-between items-center text-xs text-slate-400 pt-2 border-t border-slate-200/50">
                <span id="histLogCertifier">Certified by Technician</span>
                <span id="histLogDate">Date</span>
            </div>
            <div class="pt-2 flex justify-end">
                <button type="button" onclick="closeHistoryLogModal()" class="px-5 py-2.5 aurora-gradient text-white text-xs font-bold rounded-md shadow">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection
