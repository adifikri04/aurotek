@extends('layouts.app')

@section('title', 'QR Scanner')

@section('content')
<div class="p-2 sm:p-4 md:p-8 max-w-4xl mx-auto space-y-6">
    <div>
        <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Borang Aktiviti Program &amp; Multi-QR Logging</span>
        <h3 class="font-headline text-3xl font-extrabold tracking-tight text-primary mt-1">Scan Equipment QR — Program Batch</h3>
        <p class="text-sm text-slate-500 mt-1">Fill out Bahagian A &amp; C once for your program, then scan multiple QR codes continuously to log all equipment in one batch.</p>
    </div>

    <!-- Step 1: Borang Aktiviti Program (Bahagian A & C) -->
    <div class="bg-surface-container-lowest rounded-2xl border border-surface-container-high shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-surface-container-high bg-emerald-950 text-white flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="font-headline font-bold text-base">Borang Aktiviti Program Unit Aurora (Bahagian A &amp; C)</h4>
                <p class="text-[11px] text-emerald-200">Required before scanning equipment QR tags for a program</p>
            </div>
            <span id="programFormBadge" class="px-3 py-1 rounded-full text-[11px] font-bold bg-amber-400/20 text-amber-200 border border-amber-300/30">
                Pending Form Input
            </span>
        </div>

        <form id="programActivityForm" class="p-6 space-y-5">
            <div class="space-y-3">
                <div class="text-xs font-extrabold uppercase tracking-wider text-primary border-b border-emerald-900/10 pb-1">
                    Bahagian A : Maklumat Program
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="progAgencyName" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1">Nama Agensi / Sekolah</label>
                        <input type="text" id="progAgencyName" required placeholder="e.g. SMK Tanjung Malim / UPSI" class="w-full bg-surface-container-high border-none rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                    </div>
                    <div>
                        <label for="progName" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1">Nama Program</label>
                        <input type="text" id="progName" required placeholder="e.g. Kem Kepimpinan &amp; High Rope" class="w-full bg-surface-container-high border-none rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                    </div>
                    <div>
                        <label for="progActivityDate" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1">Tarikh Aktiviti</label>
                        <input type="date" id="progActivityDate" value="{{ date('Y-m-d') }}" required class="w-full bg-surface-container-high border-none rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                    </div>
                    <div>
                        <label for="progParticipants" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1">Bil Peserta</label>
                        <input type="number" id="progParticipants" min="1" max="10000" required placeholder="e.g. 40" class="w-full bg-surface-container-high border-none rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                    </div>
                </div>
            </div>

            <div class="space-y-2">
                <div class="text-xs font-extrabold uppercase tracking-wider text-primary border-b border-emerald-900/10 pb-1">
                    Bahagian C : Jadual Aktiviti Program
                </div>
                <label for="progSchedule" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">Jadual Aktiviti Program</label>
                <textarea id="progSchedule" rows="3" required placeholder="e.g. 08:30 AM Taklimat Keselamatan, 09:00 AM High Rope &amp; Flying Fox, 02:30 PM Water Rafting" class="w-full bg-surface-container-high border-none rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-primary/20"></textarea>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-1">
                <button type="submit" id="saveProgramBtn" class="px-5 py-2.5 aurora-gradient text-white text-xs font-bold rounded-lg shadow hover:opacity-95 inline-flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">check_circle</span>
                    Confirm Program Details &amp; Unlock QR Scanner
                </button>
            </div>
        </form>

        <!-- Locked Summary View -->
        <div id="programSummaryCard" class="hidden p-6 bg-emerald-50/70 space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1">
                    <p id="summaryProgramTitle" class="text-base font-extrabold text-emerald-950"></p>
                    <p id="summaryProgramMeta" class="text-xs font-semibold text-emerald-800"></p>
                    <p id="summaryProgramSchedule" class="text-xs text-slate-600 whitespace-pre-line pt-1"></p>
                </div>
                <button type="button" id="editProgramBtn" class="px-3.5 py-2 bg-white border border-emerald-800/30 text-emerald-900 text-xs font-bold rounded-lg hover:bg-emerald-900 hover:text-white transition-all">
                    Edit Program Form
                </button>
            </div>
        </div>
    </div>

    <!-- Step 2: Continuous Multi-QR Scanner + Scanned Items Queue -->
    <div id="multiQrSection" class="bg-surface-container-lowest rounded-2xl p-6 border border-surface-container-high shadow-sm space-y-5 relative">
        <div id="scannerLockNotice" class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold flex items-center gap-2">
            <span class="material-symbols-outlined text-base shrink-0">lock</span>
            <span>Please complete and confirm <strong>Bahagian A &amp; Bahagian C</strong> above first to unlock batch QR scanning.</span>
        </div>

        <div id="scannerStatusMsg" class="hidden text-xs font-semibold rounded-lg p-3 bg-emerald-50 text-emerald-900 border border-emerald-200"></div>

        <div id="qrReader" class="w-full rounded-xl overflow-hidden bg-slate-900/5 border border-outline-variant/30 min-h-[240px] flex items-center justify-center text-xs text-slate-500">
            Click "Start Continuous QR Scanner" below to scan multiple equipment tags in sequence.
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="button" id="startScannerBtn" disabled class="px-5 py-2.5 aurora-gradient text-white text-xs font-bold rounded-lg shadow flex items-center gap-1.5 disabled:opacity-45 disabled:cursor-not-allowed">
                <span class="material-symbols-outlined text-sm">videocam</span>
                Start Continuous QR Scanner
            </button>
            <button type="button" id="stopScannerBtn" class="hidden px-5 py-2.5 bg-surface-container-low border border-outline-variant/50 text-on-surface text-xs font-bold rounded-lg">
                Stop Camera
            </button>
        </div>

        <form id="manualQrTokenForm" class="pt-4 border-t border-outline-variant/20 space-y-2">
            <label for="manualQrInput" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">Add Equipment QR Link / Token to Batch</label>
            <div class="flex gap-2">
                <input type="text" id="manualQrInput" required placeholder="Paste QR URL or token (scans add directly to queue below)..." class="flex-1 bg-surface-container-high border-none rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                <button type="submit" id="manualAddQrBtn" disabled class="px-5 py-2.5 bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-bold rounded-lg disabled:opacity-45 disabled:cursor-not-allowed">Add to List</button>
            </div>
        </form>

        <!-- Scanned Batch Queue -->
        <div class="pt-4 border-t border-outline-variant/20 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h4 class="font-headline font-bold text-base text-emerald-950">Scanned Equipment Queue</h4>
                    <p class="text-xs text-slate-500">Review scanned items/sets below, then submit all usage logs at once.</p>
                </div>
                <span id="batchQueueCount" class="px-3 py-1 rounded-full bg-primary-fixed text-on-primary-fixed text-xs font-bold">0 items scanned</span>
            </div>

            <div class="overflow-x-auto border border-surface-container-high rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 text-on-surface-variant uppercase tracking-wider">
                            <th class="px-4 py-3">Equipment / Set</th>
                            <th class="px-4 py-3">Group Coverage</th>
                            <th class="px-4 py-3">Current / Limit</th>
                            <th class="px-4 py-3">Uses to Log</th>
                            <th class="px-4 py-3 text-right">Remove</th>
                        </tr>
                    </thead>
                    <tbody id="batchQueueBody" class="divide-y divide-surface-container-high">
                        <tr>
                            <td colspan="5" class="px-4 py-5 text-center text-slate-400">No QR codes scanned yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <button type="button" id="clearBatchQueueBtn" class="hidden px-4 py-2 text-xs font-bold text-slate-600 hover:text-error">
                    Clear Queue
                </button>
                <button type="button" id="submitBatchUsageBtn" disabled class="ml-auto px-6 py-3 aurora-gradient text-white text-xs font-bold rounded-xl shadow-md hover:opacity-95 disabled:opacity-45 disabled:cursor-not-allowed inline-flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">playlist_add_check</span>
                    <span id="submitBatchText">Log Usage for All Scanned Items (0)</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const PROGRAM_STORAGE_KEY = 'aurotek_active_program_form';
        const formEl = document.getElementById('programActivityForm');
        const summaryEl = document.getElementById('programSummaryCard');
        const badgeEl = document.getElementById('programFormBadge');
        const lockNotice = document.getElementById('scannerLockNotice');
        const startBtn = document.getElementById('startScannerBtn');
        const stopBtn = document.getElementById('stopScannerBtn');
        const manualAddBtn = document.getElementById('manualAddQrBtn');
        const statusEl = document.getElementById('scannerStatusMsg');
        const batchBody = document.getElementById('batchQueueBody');
        const batchCountEl = document.getElementById('batchQueueCount');
        const submitBatchBtn = document.getElementById('submitBatchUsageBtn');
        const submitBatchText = document.getElementById('submitBatchText');
        const clearBatchBtn = document.getElementById('clearBatchQueueBtn');

        let html5Qr = null;
        let activeProgram = null;
        let batchItems = [];
        const recentScanCooldown = {};

        function esc(str) {
            const div = document.createElement('div');
            div.textContent = str ?? '';
            return div.innerHTML;
        }

        function showStatus(msg, isError = false) {
            statusEl.textContent = msg;
            statusEl.className = isError
                ? 'text-xs font-semibold rounded-lg p-3 bg-error-container text-on-error-container border border-error/30'
                : 'text-xs font-semibold rounded-lg p-3 bg-emerald-50 text-emerald-900 border border-emerald-200';
            statusEl.classList.remove('hidden');
        }

        function setScannerUnlocked(unlocked) {
            startBtn.disabled = !unlocked;
            manualAddBtn.disabled = !unlocked;
            lockNotice.classList.toggle('hidden', unlocked);
            renderBatchQueue();
        }

        function applyProgramState(program) {
            activeProgram = program;
            if (!program) {
                formEl.classList.remove('hidden');
                summaryEl.classList.add('hidden');
                badgeEl.textContent = 'Pending Form Input';
                badgeEl.className = 'px-3 py-1 rounded-full text-[11px] font-bold bg-amber-400/20 text-amber-200 border border-amber-300/30';
                setScannerUnlocked(false);
                return;
            }

            document.getElementById('progAgencyName').value = program.agency_name;
            document.getElementById('progName').value = program.program_name;
            document.getElementById('progActivityDate').value = program.activity_date;
            document.getElementById('progParticipants').value = program.participant_count;
            document.getElementById('progSchedule').value = program.activity_schedule;

            document.getElementById('summaryProgramTitle').textContent = `${program.program_name} (${program.agency_name})`;
            document.getElementById('summaryProgramMeta').textContent = `Tarikh: ${program.activity_date} • Peserta: ${program.participant_count} orang`;
            document.getElementById('summaryProgramSchedule').textContent = `Jadual (Bahagian C): ${program.activity_schedule}`;

            formEl.classList.add('hidden');
            summaryEl.classList.remove('hidden');
            badgeEl.textContent = 'Program Locked & Ready';
            badgeEl.className = 'px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-400/25 text-emerald-100 border border-emerald-300/40';
            setScannerUnlocked(true);
        }

        function extractToken(rawValue) {
            const raw = String(rawValue || '').trim();
            if (!raw) return null;
            const match = raw.match(/\/qr\/equipment\/([A-Za-z0-9_-]+)/);
            const token = match ? match[1] : raw;
            return /^[A-Za-z0-9_-]+$/.test(token) ? token : null;
        }

        async function addTokenToQueue(token) {
            if (!activeProgram) {
                showStatus('Please confirm Bahagian A & C form first.', true);
                return;
            }

            const existing = batchItems.find(item => item.qr_token === token);
            if (existing) {
                existing.added_usage += 1;
                renderBatchQueue();
                showStatus(`Incremented queued count for ${existing.name} to ${existing.added_usage}.`);
                return;
            }

            try {
                const res = await fetch('/api/qr/equipment/' + encodeURIComponent(token), {
                    headers: { 'Accept': 'application/json' }
                });
                const result = await res.json();
                if (result.status !== 'success' || !result.data) {
                    showStatus(result.message || 'Unrecognized QR token.', true);
                    return;
                }

                const eq = result.data;
                batchItems.push({
                    equipment_id: eq.equipment_id,
                    qr_token: eq.qr_token,
                    name: eq.name,
                    serial_number: eq.serial_number,
                    group_size: eq.group_size || 1,
                    usage_count: eq.usage_count || 0,
                    max_usage_limit: eq.max_usage_limit || 100,
                    status: eq.status,
                    added_usage: 1
                });
                renderBatchQueue();
                const unitNote = (eq.group_size || 1) > 1 ? ` (${eq.group_size} items in set)` : '';
                showStatus(`Added to queue: ${eq.name}${unitNote}. Scan your next QR or click Submit.`);
            } catch (err) {
                console.error(err);
                showStatus('Network error while looking up QR code.', true);
            }
        }

        function renderBatchQueue() {
            const totalUses = batchItems.reduce((sum, it) => sum + (it.added_usage || 1), 0);
            batchCountEl.textContent = `${batchItems.length} QR item(s) • ${totalUses} use(s)`;
            submitBatchText.textContent = `Log Usage for All Scanned Items (${batchItems.length})`;
            submitBatchBtn.disabled = !activeProgram || batchItems.length === 0;
            clearBatchBtn.classList.toggle('hidden', batchItems.length === 0);

            if (batchItems.length === 0) {
                batchBody.innerHTML = '<tr><td colspan="5" class="px-4 py-5 text-center text-slate-400">No QR codes scanned yet.</td></tr>';
                return;
            }

            batchBody.innerHTML = batchItems.map((item, idx) => {
                const groupLabel = item.group_size > 1
                    ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-900 font-bold">Group (${item.group_size} items)</span>`
                    : '<span class="text-slate-500">Single (1)</span>';
                const statusWarn = (item.status === 'Poor' || item.status === 'Under Maintenance')
                    ? `<span class="ml-1 px-1.5 py-0.5 rounded bg-error text-white text-[10px] font-bold">${esc(item.status)}</span>`
                    : '';

                return `
                    <tr>
                        <td class="px-4 py-3 font-semibold text-emerald-950">
                            ${esc(item.name)}${statusWarn}
                            <div class="text-[11px] text-slate-400 font-mono">${esc(item.serial_number || '#EQ-' + item.equipment_id)}</div>
                        </td>
                        <td class="px-4 py-3">${groupLabel}</td>
                        <td class="px-4 py-3 font-mono">${item.usage_count} / ${item.max_usage_limit}</td>
                        <td class="px-4 py-3">
                            <input type="number" min="1" max="500" value="${item.added_usage}" data-idx="${idx}" class="batch-qty-input w-20 bg-surface-container-high border-none rounded py-1 px-2 text-xs font-bold">
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" data-remove="${idx}" class="batch-remove-btn text-error font-bold hover:underline">Remove</button>
                        </td>
                    </tr>
                `;
            }).join('');

            batchBody.querySelectorAll('.batch-qty-input').forEach(inp => {
                inp.addEventListener('change', (e) => {
                    const i = parseInt(e.target.dataset.idx, 10);
                    const val = Math.max(1, parseInt(e.target.value, 10) || 1);
                    batchItems[i].added_usage = val;
                    renderBatchQueue();
                });
            });

            batchBody.querySelectorAll('.batch-remove-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    const i = parseInt(e.target.dataset.remove, 10);
                    batchItems.splice(i, 1);
                    renderBatchQueue();
                });
            });
        }

        formEl?.addEventListener('submit', (e) => {
            e.preventDefault();
            const program = {
                agency_name: document.getElementById('progAgencyName').value.trim(),
                program_name: document.getElementById('progName').value.trim(),
                activity_date: document.getElementById('progActivityDate').value,
                participant_count: parseInt(document.getElementById('progParticipants').value, 10) || 1,
                activity_schedule: document.getElementById('progSchedule').value.trim(),
            };
            sessionStorage.setItem(PROGRAM_STORAGE_KEY, JSON.stringify(program));
            applyProgramState(program);
            showStatus('Program details confirmed. You can now scan multiple QR codes continuously.');
        });

        document.getElementById('editProgramBtn')?.addEventListener('click', () => {
            applyProgramState(null);
        });

        startBtn?.addEventListener('click', async () => {
            if (!activeProgram) return;
            if (typeof Html5Qrcode !== 'function') {
                showStatus('Camera library unavailable. Paste QR tokens below to build your batch.', true);
                return;
            }

            try {
                html5Qr = new Html5Qrcode('qrReader');
                await html5Qr.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => {
                        const token = extractToken(decodedText);
                        if (!token) return;
                        const nowMs = Date.now();
                        if (recentScanCooldown[token] && (nowMs - recentScanCooldown[token]) < 2000) {
                            return;
                        }
                        recentScanCooldown[token] = nowMs;
                        addTokenToQueue(token);
                    },
                    () => {}
                );
                startBtn.classList.add('hidden');
                stopBtn.classList.remove('hidden');
                statusEl.classList.add('hidden');
            } catch (err) {
                console.error(err);
                showStatus('Unable to access camera (mobile browsers require HTTPS for in-page camera). Paste QR links/tokens below instead.', true);
            }
        });

        stopBtn?.addEventListener('click', async () => {
            if (html5Qr) {
                await html5Qr.stop().catch(() => {});
                html5Qr.clear();
            }
            stopBtn.classList.add('hidden');
            startBtn.classList.remove('hidden');
        });

        document.getElementById('manualQrTokenForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = document.getElementById('manualQrInput');
            const token = extractToken(input.value);
            if (!token) {
                showStatus('Invalid QR token or link.', true);
                return;
            }
            await addTokenToQueue(token);
            input.value = '';
        });

        clearBatchBtn?.addEventListener('click', () => {
            batchItems = [];
            renderBatchQueue();
        });

        submitBatchBtn?.addEventListener('click', async () => {
            if (!activeProgram || batchItems.length === 0) return;
            submitBatchBtn.disabled = true;

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch('/api/qr/batch-usage', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        ...activeProgram,
                        items: batchItems.map(i => ({ qr_token: i.qr_token, added_usage: i.added_usage }))
                    })
                });
                const result = await res.json();
                if (result.status === 'success') {
                    const alertNote = result.alerts_triggered > 0
                        ? ` (${result.alerts_triggered} item(s) hit Poor threshold & generated alert tickets!)`
                        : '';
                    const loggedUses = Array.isArray(result.results)
                        ? result.results.reduce((sum, r) => sum + (r.added_usage || 1), 0)
                        : batchItems.reduce((sum, i) => sum + (i.added_usage || 1), 0);
                    showStatus(`Batch logged ${result.logged_count} item(s) (+${loggedUses} use(s)) for "${activeProgram.program_name}" (${activeProgram.activity_date}).${alertNote}`);
                    batchItems = [];
                    renderBatchQueue();
                } else {
                    showStatus(result.message || 'Failed to submit batch usage.', true);
                }
            } catch (err) {
                console.error(err);
                showStatus('Network error occurred while submitting batch usage.', true);
            } finally {
                submitBatchBtn.disabled = !activeProgram || batchItems.length === 0;
            }
        });

        try {
            const saved = sessionStorage.getItem(PROGRAM_STORAGE_KEY);
            if (saved) {
                applyProgramState(JSON.parse(saved));
            } else {
                setScannerUnlocked(false);
            }
        } catch (e) {
            setScannerUnlocked(false);
        }
    });
</script>
@endsection
