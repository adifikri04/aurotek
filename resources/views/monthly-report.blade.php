@extends('layouts.app')

@section('title', 'Equipment & Maintenance Reports')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-8">
    <!-- Report Type Switcher (Separated Maintenance Report vs Usage Report) -->
    <div class="inline-flex bg-surface-container-lowest p-1.5 rounded-xl border border-outline-variant/40 shadow-sm" role="tablist" aria-label="Report type">
        <button type="button" id="tabMaintenanceReportBtn" class="report-type-tab px-5 py-2.5 rounded-lg text-xs font-bold transition-all bg-primary text-white shadow-sm">
            Maintenance Report
        </button>
        <button type="button" id="tabUsageReportBtn" class="report-type-tab px-5 py-2.5 rounded-lg text-xs font-bold transition-all text-on-surface-variant hover:text-primary">
            Equipment Usage Report
        </button>
    </div>

    <!-- ===================================== -->
    <!-- PANEL 1: MAINTENANCE REPORT (Existing)-->
    <!-- ===================================== -->
    <div id="maintenanceReportPanel" class="space-y-6 md:space-y-8">
        <!-- Page Header & Controls -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div>
                <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Analytics &amp; Export</span>
                <h3 id="reportPageHeading" class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">Monthly Report</h3>
                <p id="reportDateRangeLabel" class="text-sm text-slate-500 mt-1">Select a reporting window below to preview metrics and generate your PDF report.</p>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <select id="reportCategoryFilter" aria-label="Filter report by category" class="bg-surface-container-lowest border border-outline-variant/40 rounded-lg px-4 py-2 text-xs font-bold text-on-surface focus:ring-2 focus:ring-primary/20 shadow-sm">
                    <option value="all">All Categories</option>
                </select>

                <div class="inline-flex bg-surface-container-low p-1 rounded-lg border border-outline-variant/40" role="group" aria-label="Report duration">
                    <button type="button" data-period="monthly" class="report-period-btn px-4 py-2 rounded-md text-xs font-bold transition-all bg-primary text-white shadow-sm">
                        Monthly
                    </button>
                    <button type="button" data-period="6_months" class="report-period-btn px-4 py-2 rounded-md text-xs font-bold transition-all text-on-surface-variant hover:text-primary">
                        6 Months
                    </button>
                    <button type="button" data-period="1_year" class="report-period-btn px-4 py-2 rounded-md text-xs font-bold transition-all text-on-surface-variant hover:text-primary">
                        1 Year
                    </button>
                </div>

                <a id="downloadReportLink" href="/api/generate-monthly-report?period=monthly" target="_blank" class="px-6 py-2.5 aurora-gradient text-white font-bold rounded-md flex items-center gap-2 active:scale-95 transition-all shadow-md text-sm">
                    <span class="material-symbols-outlined text-sm">download</span>
                    <span id="downloadReportText">Download Monthly PDF</span>
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-3xl text-primary">trending_up</span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Current Fleet</span>
                </div>
                <h4 class="text-sm font-bold text-on-surface-variant">Equipment Health</h4>
                <p id="statEquipmentHealth" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
            </div>

            <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-3xl text-secondary">task_alt</span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Selected Period</span>
                </div>
                <h4 class="text-sm font-bold text-on-surface-variant">Tasks Completed</h4>
                <p id="statCompletedTasks" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
            </div>

            <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-3xl text-amber-600">assignment</span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Selected Period</span>
                </div>
                <h4 class="text-sm font-bold text-on-surface-variant">Total Requests</h4>
                <p id="statTotalRequests" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
            </div>

            <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-3xl text-error">warning</span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Action Needed</span>
                </div>
                <h4 class="text-sm font-bold text-on-surface-variant">Needs Maintenance</h4>
                <p id="statNeedsMaintenance" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
            </div>
        </div>

        <!-- Period Maintenance Activity Preview -->
        <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden border border-surface-container-high/50">
            <div class="px-6 py-4 border-b border-surface-container-high flex items-center justify-between bg-slate-50/60">
                <div>
                    <h4 class="font-headline font-bold text-lg text-emerald-950">Maintenance Activity Preview</h4>
                    <p id="previewSubtitle" class="text-xs text-slate-500">Requests recorded within the selected reporting window</p>
                </div>
                <span id="previewCountBadge" class="px-3 py-1 bg-primary-fixed text-on-primary-fixed text-xs font-bold rounded-full">0 records</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
                            <th class="px-6 py-3">Request ID</th>
                            <th class="px-6 py-3">Equipment</th>
                            <th class="px-6 py-3">Priority</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Reported Date</th>
                        </tr>
                    </thead>
                    <tbody id="reportPreviewTableBody" class="divide-y divide-surface-container-high">
                        <tr>
                            <td colspan="5" class="px-6 py-6 text-center text-slate-500 text-sm">Loading report data...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ===================================== -->
    <!-- PANEL 2: SEPARATE USAGE REPORT        -->
    <!-- ===================================== -->
    <div id="usageReportPanel" class="hidden space-y-6 md:space-y-8">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div>
                <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Usage Analytics &amp; Export</span>
                <h3 id="usageReportPageHeading" class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">Equipment Usage Report</h3>
                <p id="usageReportDateRangeLabel" class="text-sm text-slate-500 mt-1">Filter dated QR &amp; manual usage logs by window, custom dates, or category.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <select id="usageReportCategoryFilter" aria-label="Filter usage report by category" class="bg-surface-container-lowest border border-outline-variant/40 rounded-lg px-4 py-2 text-xs font-bold text-on-surface shadow-sm">
                    <option value="all">All Categories</option>
                </select>

                <select id="usageReportUserFilter" aria-label="Filter usage report by logged user" class="bg-surface-container-lowest border border-outline-variant/40 rounded-lg px-4 py-2 text-xs font-bold text-on-surface shadow-sm">
                    <option value="all">All Users</option>
                </select>

                <input type="date" id="usageReportStartDate" aria-label="Usage report start date" class="bg-surface-container-lowest border border-outline-variant/40 rounded-lg px-3 py-2 text-xs font-semibold">
                <input type="date" id="usageReportEndDate" aria-label="Usage report end date" class="bg-surface-container-lowest border border-outline-variant/40 rounded-lg px-3 py-2 text-xs font-semibold">

                <div class="inline-flex bg-surface-container-low p-1 rounded-lg border border-outline-variant/40" role="group" aria-label="Usage report duration">
                    <button type="button" data-usage-period="monthly" class="usage-period-btn px-4 py-2 rounded-md text-xs font-bold transition-all bg-primary text-white shadow-sm">Monthly</button>
                    <button type="button" data-usage-period="6_months" class="usage-period-btn px-4 py-2 rounded-md text-xs font-bold transition-all text-on-surface-variant hover:text-primary">6 Months</button>
                    <button type="button" data-usage-period="1_year" class="usage-period-btn px-4 py-2 rounded-md text-xs font-bold transition-all text-on-surface-variant hover:text-primary">1 Year</button>
                </div>

                <a id="downloadUsageReportLink" href="/api/generate-usage-report?period=monthly" target="_blank" class="px-6 py-2.5 aurora-gradient text-white font-bold rounded-md flex items-center gap-2 active:scale-95 transition-all shadow-md text-sm">
                    <span class="material-symbols-outlined text-sm">download</span>
                    <span>Download Usage PDF</span>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-3xl text-primary">qr_code_scanner</span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Usage Entries</span>
                </div>
                <h4 class="text-sm font-bold text-on-surface-variant">Total Usage Logs</h4>
                <p id="statUsageTotalLogs" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
            </div>
            <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-3xl text-secondary">autorenew</span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Sets / Items</span>
                </div>
                <h4 class="text-sm font-bold text-on-surface-variant">Total Cycles Logged</h4>
                <p id="statUsageTotalCycles" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
            </div>
            <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-3xl text-emerald-700">qr_code_2</span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">QR Scanner &amp; Tags</span>
                </div>
                <h4 class="text-sm font-bold text-on-surface-variant">QR Usage Logs</h4>
                <p id="statUsageQrLogs" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
            </div>
            <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-3xl text-amber-600">event_available</span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Borang A1</span>
                </div>
                <h4 class="text-sm font-bold text-on-surface-variant">Programs Recorded</h4>
                <p id="statUsagePrograms" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
            </div>
        </div>

        <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden border border-surface-container-high/50">
            <div class="px-6 py-4 border-b border-surface-container-high flex items-center justify-between bg-slate-50/60">
                <div>
                    <h4 class="font-headline font-bold text-lg text-emerald-950">Dated Equipment Usage Log Preview</h4>
                    <p class="text-xs text-slate-500">All QR and manual usage records with program details and activity dates</p>
                </div>
                <span id="usagePreviewCountBadge" class="px-3 py-1 bg-primary-fixed text-on-primary-fixed text-xs font-bold rounded-full">0 logs</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
                            <th class="px-6 py-3">Date</th>
                            <th class="px-6 py-3">Equipment / Set</th>
                            <th class="px-6 py-3">Program &amp; Agency</th>
                            <th class="px-6 py-3">Usage Added</th>
                            <th class="px-6 py-3">Source</th>
                            <th class="px-6 py-3">Logged By</th>
                        </tr>
                    </thead>
                    <tbody id="usageReportPreviewBody" class="divide-y divide-surface-container-high">
                        <tr>
                            <td colspan="6" class="px-6 py-6 text-center text-slate-500 text-sm">Switch to Usage Report to load dated logs...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const periodMeta = {
            monthly: { heading: 'Monthly Report', buttonLabel: 'Download Monthly PDF' },
            '6_months': { heading: '6-Month Report', buttonLabel: 'Download 6-Month PDF' },
            '1_year': { heading: '1-Year Report', buttonLabel: 'Download 1-Year PDF' }
        };

        const buttons = document.querySelectorAll('.report-period-btn');
        const categorySelect = document.getElementById('reportCategoryFilter');
        const downloadLink = document.getElementById('downloadReportLink');
        const downloadText = document.getElementById('downloadReportText');
        const headingEl = document.getElementById('reportPageHeading');
        const dateRangeEl = document.getElementById('reportDateRangeLabel');
        const previewTableBody = document.getElementById('reportPreviewTableBody');
        const previewCountBadge = document.getElementById('previewCountBadge');

        const tabMaintBtn = document.getElementById('tabMaintenanceReportBtn');
        const tabUsageBtn = document.getElementById('tabUsageReportBtn');
        const maintPanel = document.getElementById('maintenanceReportPanel');
        const usagePanel = document.getElementById('usageReportPanel');
        const usageButtons = document.querySelectorAll('.usage-period-btn');
        const usageCategorySelect = document.getElementById('usageReportCategoryFilter');
        const usageUserSelect = document.getElementById('usageReportUserFilter');
        const usageStartInput = document.getElementById('usageReportStartDate');
        const usageEndInput = document.getElementById('usageReportEndDate');
        const downloadUsageLink = document.getElementById('downloadUsageReportLink');

        let currentPeriod = 'monthly';
        let currentCategory = 'all';
        let currentUsagePeriod = 'monthly';
        let currentUsageCategory = 'all';
        let currentUsageLoggedBy = 'all';

        function escapeText(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function setActiveButton(selectedPeriod) {
            buttons.forEach(btn => {
                btn.className = btn.dataset.period === selectedPeriod
                    ? 'report-period-btn px-4 py-2 rounded-md text-xs font-bold transition-all bg-primary text-white shadow-sm'
                    : 'report-period-btn px-4 py-2 rounded-md text-xs font-bold transition-all text-on-surface-variant hover:text-primary';
            });
        }

        function setActiveUsageButton(selectedPeriod) {
            usageButtons.forEach(btn => {
                btn.className = btn.dataset.usagePeriod === selectedPeriod
                    ? 'usage-period-btn px-4 py-2 rounded-md text-xs font-bold transition-all bg-primary text-white shadow-sm'
                    : 'usage-period-btn px-4 py-2 rounded-md text-xs font-bold transition-all text-on-surface-variant hover:text-primary';
            });
        }

        function populateCategoryOptions(selectEl, categories, selected) {
            if (!selectEl || !Array.isArray(categories)) return;
            const currentVal = selected || 'all';
            selectEl.innerHTML = '<option value="all">All Categories</option>' +
                categories.map(cat => `<option value="${escapeText(cat)}">${escapeText(cat)}</option>`).join('');
            selectEl.value = currentVal;
        }

        async function loadReport(period, category) {
            currentPeriod = period;
            currentCategory = category || 'all';
            const meta = periodMeta[currentPeriod] || periodMeta.monthly;
            setActiveButton(currentPeriod);

            headingEl.textContent = meta.heading;
            downloadText.textContent = meta.buttonLabel;
            downloadLink.href = '/api/generate-monthly-report?period=' + encodeURIComponent(currentPeriod) + '&category=' + encodeURIComponent(currentCategory);

            try {
                const response = await fetch('/api/report-summary?period=' + encodeURIComponent(currentPeriod) + '&category=' + encodeURIComponent(currentCategory));
                const result = await response.json();

                if (result.status !== 'success') {
                    dateRangeEl.textContent = 'Unable to load report metrics.';
                    return;
                }

                const { date_range, summary, requests, categories, category_label } = result.data;
                populateCategoryOptions(categorySelect, categories, result.data.category);
                populateCategoryOptions(usageCategorySelect, categories, currentUsageCategory);
                dateRangeEl.textContent = 'Reporting Period: ' + date_range.formatted + ' • Category: ' + (category_label || 'All Categories');
                document.getElementById('statEquipmentHealth').textContent = summary.equipment_health_percent + '%';
                document.getElementById('statCompletedTasks').textContent = summary.completed_requests;
                document.getElementById('statTotalRequests').textContent = summary.total_requests;
                document.getElementById('statNeedsMaintenance').textContent = summary.maintenance_required_count;

                previewCountBadge.textContent = requests.length + (requests.length === 1 ? ' record' : ' records');

                if (requests.length === 0) {
                    previewTableBody.innerHTML = '<tr><td colspan="5" class="px-6 py-6 text-center text-slate-500 text-sm">No maintenance requests found in this reporting period.</td></tr>';
                    return;
                }

                previewTableBody.innerHTML = requests.map(req => {
                    const formattedDate = req.created_at
                        ? new Date(req.created_at).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' })
                        : 'N/A';

                    return `
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-6 py-4 font-mono font-bold text-xs text-emerald-950">REQ-${String(req.request_id).padStart(4, '0')}</td>
                            <td class="px-6 py-4 text-sm font-semibold text-slate-800">${escapeText(req.equipment_name || 'Equipment')}</td>
                            <td class="px-6 py-4 text-xs font-bold text-slate-600">${escapeText(req.priority || 'Medium')}</td>
                            <td class="px-6 py-4 text-xs font-bold text-primary">${escapeText(req.status)}</td>
                            <td class="px-6 py-4 text-xs text-slate-500">${escapeText(formattedDate)}</td>
                        </tr>
                    `;
                }).join('');
            } catch (error) {
                console.error('Error loading report summary:', error);
                dateRangeEl.textContent = 'Error loading report summary.';
            }
        }

        function populateUserOptions(selectEl, users, selected) {
            if (!selectEl || !Array.isArray(users)) return;
            const currentVal = selected || 'all';
            selectEl.innerHTML = '<option value="all">All Users</option>' +
                users.map(u => `<option value="${escapeText(u)}">${escapeText(u)}</option>`).join('');
            selectEl.value = currentVal;
        }

        async function loadUsageReport(period, category, loggedBy) {
            currentUsagePeriod = period;
            currentUsageCategory = category || 'all';
            currentUsageLoggedBy = loggedBy || 'all';
            setActiveUsageButton(currentUsagePeriod);

            const qs = new URLSearchParams({
                period: currentUsagePeriod,
                category: currentUsageCategory,
                logged_by: currentUsageLoggedBy
            });
            if (usageStartInput?.value) qs.set('start_date', usageStartInput.value);
            if (usageEndInput?.value) qs.set('end_date', usageEndInput.value);

            downloadUsageLink.href = '/api/generate-usage-report?' + qs.toString();

            try {
                const res = await fetch('/api/usage-report-summary?' + qs.toString());
                const result = await res.json();
                if (result.status !== 'success') return;

                const { date_range, summary, logs, categories, category_label, logged_by, logged_by_options } = result.data;
                populateCategoryOptions(usageCategorySelect, categories, result.data.category);
                populateUserOptions(usageUserSelect, logged_by_options, logged_by);
                const userNote = (logged_by && logged_by !== 'all') ? ` • Logged By: ${logged_by}` : '';
                document.getElementById('usageReportDateRangeLabel').textContent =
                    'Usage Period: ' + date_range.formatted + ' • Category: ' + (category_label || 'All Categories') + userNote;
                document.getElementById('statUsageTotalLogs').textContent = summary.total_logs;
                document.getElementById('statUsageTotalCycles').textContent = summary.total_cycles;
                document.getElementById('statUsageQrLogs').textContent = summary.qr_logs_count;
                document.getElementById('statUsagePrograms').textContent = summary.unique_programs;

                document.getElementById('usagePreviewCountBadge').textContent = logs.length + (logs.length === 1 ? ' log' : ' logs');
                const body = document.getElementById('usageReportPreviewBody');
                if (logs.length === 0) {
                    body.innerHTML = '<tr><td colspan="6" class="px-6 py-6 text-center text-slate-500 text-sm">No usage logs found in this date window.</td></tr>';
                    return;
                }

                body.innerHTML = logs.map(log => {
                    const prog = log.program_name
                        ? `<div class="font-semibold text-emerald-950">${escapeText(log.program_name)}</div><div class="text-[11px] text-slate-500">${escapeText(log.agency_name || '')}${log.participant_count ? ' • ' + log.participant_count + ' peserta' : ''}</div>`
                        : '<span class="text-slate-400">—</span>';
                    const srcLabel = log.source === 'qr_batch' ? 'QR Batch' : (log.source === 'qr_direct' ? 'QR Scan' : 'Manual');
                    const loggerName = log.logged_by_display || log.logged_by_name || 'System';
                    const roleBadge = log.logged_by_role
                        ? `<span class="inline-block px-2 py-0.5 mt-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-bold uppercase">${escapeText(log.logged_by_role)}</span>`
                        : '';
                    return `
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-6 py-4 text-xs font-mono font-bold text-slate-700">${escapeText(log.activity_date || 'N/A')}</td>
                            <td class="px-6 py-4 text-sm font-semibold text-slate-800">${escapeText(log.equipment_name || 'Equipment')}</td>
                            <td class="px-6 py-4 text-xs">${prog}</td>
                            <td class="px-6 py-4 text-xs font-bold text-primary">+${log.added_usage} ${log.added_usage === 1 ? 'use' : 'uses'}</td>
                            <td class="px-6 py-4 text-xs font-bold text-slate-600">${escapeText(srcLabel)}</td>
                            <td class="px-6 py-4 text-xs text-slate-700">
                                <div class="font-semibold text-emerald-950">${escapeText(loggerName)}</div>
                                ${roleBadge}
                            </td>
                        </tr>
                    `;
                }).join('');
            } catch (err) {
                console.error('Error loading usage report:', err);
            }
        }

        function switchReportTab(tab) {
            const isUsage = tab === 'usage';
            maintPanel.classList.toggle('hidden', isUsage);
            usagePanel.classList.toggle('hidden', !isUsage);
            tabMaintBtn.className = !isUsage
                ? 'report-type-tab px-5 py-2.5 rounded-lg text-xs font-bold transition-all bg-primary text-white shadow-sm'
                : 'report-type-tab px-5 py-2.5 rounded-lg text-xs font-bold transition-all text-on-surface-variant hover:text-primary';
            tabUsageBtn.className = isUsage
                ? 'report-type-tab px-5 py-2.5 rounded-lg text-xs font-bold transition-all bg-primary text-white shadow-sm'
                : 'report-type-tab px-5 py-2.5 rounded-lg text-xs font-bold transition-all text-on-surface-variant hover:text-primary';
            if (isUsage) {
                loadUsageReport(currentUsagePeriod, currentUsageCategory, currentUsageLoggedBy);
            }
        }

        tabMaintBtn?.addEventListener('click', () => switchReportTab('maintenance'));
        tabUsageBtn?.addEventListener('click', () => switchReportTab('usage'));

        buttons.forEach(btn => {
            btn.addEventListener('click', () => loadReport(btn.dataset.period, currentCategory));
        });
        if (categorySelect) {
            categorySelect.addEventListener('change', () => loadReport(currentPeriod, categorySelect.value));
        }

        usageButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                if (usageStartInput) usageStartInput.value = '';
                if (usageEndInput) usageEndInput.value = '';
                loadUsageReport(btn.dataset.usagePeriod, currentUsageCategory, currentUsageLoggedBy);
            });
        });
        usageCategorySelect?.addEventListener('change', () => loadUsageReport(currentUsagePeriod, usageCategorySelect.value, currentUsageLoggedBy));
        usageUserSelect?.addEventListener('change', () => loadUsageReport(currentUsagePeriod, currentUsageCategory, usageUserSelect.value));
        usageStartInput?.addEventListener('change', () => loadUsageReport(currentUsagePeriod, currentUsageCategory, currentUsageLoggedBy));
        usageEndInput?.addEventListener('change', () => loadUsageReport(currentUsagePeriod, currentUsageCategory, currentUsageLoggedBy));

        const params = new URLSearchParams(window.location.search);
        const urlPeriod = params.get('period');
        const urlCategory = params.get('category') || 'all';
        const initialPeriod = periodMeta[urlPeriod] ? urlPeriod : 'monthly';
        loadReport(initialPeriod, urlCategory);
        if (params.get('tab') === 'usage') {
            switchReportTab('usage');
        }
    });
</script>
@endsection
