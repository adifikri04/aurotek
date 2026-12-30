@extends('layouts.app')

@section('title', 'Usage Tracking')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div>
                        <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Usage Monitoring</span>
                        <h3 class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">Equipment Usage Tracking</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                        <div class="relative flex-1 md:w-80">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
                            <input
                                type="text"
                                id="usageSearchInput"
                                placeholder="Search equipment by name, ID, serial, or category..."
                                aria-label="Search equipment"
                                class="w-full bg-surface-container-lowest border border-outline-variant/50 rounded-lg pl-10 pr-9 py-2.5 text-sm text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary shadow-sm transition-all"
                            />
                            <button
                                type="button"
                                id="clearUsageSearchBtn"
                                onclick="clearUsageSearch()"
                                aria-label="Clear search"
                                class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors"
                            >
                                <span class="material-symbols-outlined text-lg">close</span>
                            </button>
                        </div>
                        <a href="/qr-scanner" class="px-4 py-2.5 aurora-gradient text-white font-bold rounded-lg flex items-center gap-2 text-sm shadow-sm hover:opacity-95 active:scale-95 transition-all whitespace-nowrap">
                            <span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
                            Scan QR
                        </a>
                    </div>
                </div>
                <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden border border-surface-container-high/50">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
                                    <th class="px-6 py-4">Equipment</th>
                                    <th class="px-6 py-4">Serial No.</th>
                                    <th id="sortCurrentUsageHeader" class="px-6 py-4" aria-sort="none">
                                        <button type="button" id="sortCurrentUsageBtn" onclick="toggleUsageSort()" class="inline-flex items-center gap-1.5 font-label text-xs uppercase tracking-widest text-on-surface-variant hover:text-primary transition-colors cursor-pointer select-none focus:outline-none" title="Sort by Current Usage (Ascending / Descending / Clear)">
                                            <span>Current Usage</span>
                                            <span id="sortCurrentUsageIcon" class="material-symbols-outlined text-[16px] text-slate-400">swap_vert</span>
                                        </button>
                                    </th>
                                    <th class="px-6 py-4">Limit</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="usageTableBody" class="divide-y divide-surface-container-high">
                                <tr>
                                    <td colspan="6" class="px-6 py-5 text-center text-on-surface-variant font-medium">Loading usage data...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Dated QR & Manual Usage History -->
                <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden border border-surface-container-high/50">
                    <div class="px-6 py-4 border-b border-surface-container-high/60 flex flex-col lg:flex-row lg:items-center justify-between gap-3 bg-slate-50/60">
                        <div>
                            <h4 class="font-headline font-bold text-lg text-emerald-950">QR &amp; Manual Usage History</h4>
                            <p class="text-xs text-slate-500">Every dated usage cycle recorded manually, via single QR, or via Program Batch QR scan.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="date" id="usageHistStartDate" aria-label="Filter usage from date" class="text-xs font-semibold bg-white border border-outline-variant/40 rounded-lg px-3 py-1.5 text-on-surface">
                            <span class="text-xs text-slate-400">to</span>
                            <input type="date" id="usageHistEndDate" aria-label="Filter usage to date" class="text-xs font-semibold bg-white border border-outline-variant/40 rounded-lg px-3 py-1.5 text-on-surface">
                            <select id="usageHistSourceFilter" aria-label="Filter usage by source" class="text-xs font-bold bg-white border border-outline-variant/40 rounded-lg px-3 py-1.5 text-on-surface">
                                <option value="all">All Sources</option>
                                <option value="qr_batch">QR Batch (Program)</option>
                                <option value="qr_direct">QR Single Scan</option>
                                <option value="manual">Manual Log</option>
                            </select>
                            <button type="button" onclick="loadUsageHistory()" class="px-3 py-1.5 bg-primary text-white text-xs font-bold rounded-lg hover:opacity-90">Filter</button>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
                                    <th class="px-6 py-3">Activity Date</th>
                                    <th class="px-6 py-3">Equipment / Set</th>
                                    <th class="px-6 py-3">Program / Agency</th>
                                    <th class="px-6 py-3">Cycles / Units</th>
                                    <th class="px-6 py-3">Source</th>
                                    <th class="px-6 py-3">Logged By</th>
                                </tr>
                            </thead>
                            <tbody id="usageHistoryTableBody" class="divide-y divide-surface-container-high">
                                <tr>
                                    <td colspan="6" class="px-6 py-5 text-center text-slate-500 text-sm">Loading usage history...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- Log Usage Modal -->
            <div id="usageModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
                <div class="bg-surface-container-lowest rounded-2xl w-full max-w-sm shadow-2xl border border-surface-container-high overflow-hidden">
                    <div class="px-6 py-4 border-b border-surface-container-high flex justify-between items-center bg-surface-container-low/50">
                        <h3 class="font-headline font-bold text-xl text-emerald-950">Log Equipment Usage</h3>
                        <button type="button" onclick="closeUsageModal()" class="text-slate-400 hover:text-error transition-colors">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <form id="usageForm" class="p-6 space-y-4">
                        <input type="hidden" id="usage_eq_id" value="">
                        
                        <div>
                            <p class="text-sm font-bold text-emerald-950 mb-1" id="usage_eq_name">Equipment Name</p>
                            <p class="text-xs text-slate-500 mb-4" id="usage_eq_current">Current Usage: 0 / 100</p>
                        </div>
                        
                        <div>
                            <label for="usage_activity_date" class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Usage Date</label>
                            <input type="date" id="usage_activity_date" value="{{ date('Y-m-d') }}" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                        </div>

                        <div>
                            <label for="usage_add_amount" class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Add Usage (Cycles/Hours)</label>
                            <input type="number" id="usage_add_amount" min="1" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20" placeholder="e.g. 5">
                        </div>
                        
                        <div class="pt-4 flex justify-end gap-3">
                            <button type="button" onclick="closeUsageModal()" class="px-5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-md transition-colors">Cancel</button>
                            <button type="submit" class="px-5 py-2 aurora-gradient text-white text-sm font-semibold rounded-md shadow hover:opacity-90 transition-opacity">Submit</button>
                        </div>
                    </form>
                </div>
            </div>

@endsection
