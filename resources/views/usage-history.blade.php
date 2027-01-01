@extends('layouts.app')

@section('title', 'Usage History')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-8">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Audit &amp; Activity Logs</span>
            <h3 class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">QR &amp; Manual Usage History</h3>
            <p class="text-sm text-slate-500 mt-1">Every dated usage cycle recorded manually, via single QR scan, or via Program Batch QR scan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="/equipment-usage" class="px-4 py-2.5 bg-surface-container-lowest border border-outline-variant/60 text-primary font-bold rounded-lg flex items-center gap-2 text-sm shadow-sm hover:bg-primary/5 transition-all whitespace-nowrap">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Back to Usage Tracking
            </a>
            <a href="/qr-scanner" class="px-4 py-2.5 aurora-gradient text-white font-bold rounded-lg flex items-center gap-2 text-sm shadow-sm hover:opacity-95 active:scale-95 transition-all whitespace-nowrap">
                <span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
                Scan QR
            </a>
        </div>
    </div>

    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden border border-surface-container-high/50">
        <div class="px-6 py-4 border-b border-surface-container-high/60 flex flex-col lg:flex-row lg:items-center justify-between gap-3 bg-slate-50/60">
            <div class="text-xs font-bold text-slate-500">Filter Usage Records</div>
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
                <button type="button" onclick="loadUsageHistory()" class="px-4 py-1.5 bg-primary text-white text-xs font-bold rounded-lg hover:opacity-90">Filter</button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
                        <th class="px-6 py-3">Activity Date</th>
                        <th class="px-6 py-3">Equipment / Set</th>
                        <th class="px-6 py-3">Program / Agency</th>
                        <th class="px-6 py-3">Usage Added</th>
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

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof window.loadUsageHistory === 'function') {
            window.loadUsageHistory();
        }
        document.getElementById('usageHistSourceFilter')?.addEventListener('change', () => window.loadUsageHistory?.());
        document.getElementById('usageHistStartDate')?.addEventListener('change', () => window.loadUsageHistory?.());
        document.getElementById('usageHistEndDate')?.addEventListener('change', () => window.loadUsageHistory?.());
    });
</script>
@endsection
