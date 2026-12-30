@extends('layouts.app')

@section('title', 'QR Usage Logger')

@section('content')
<div class="p-2 sm:p-4 md:p-8 max-w-2xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">QR Quick Usage</span>
            <h3 class="font-headline text-2xl md:text-3xl font-extrabold tracking-tight text-primary mt-1">{{ $equipment->name }}</h3>
            <p class="text-xs text-slate-500 mt-1">
                #EQ-{{ $equipment->equipment_id }} • {{ $equipment->category }} • {{ $equipment->geographical_area ?? 'Main Facility' }}
            </p>
        </div>
        <a href="/qr-scanner" class="px-4 py-2 bg-surface-container-lowest border border-outline-variant/50 rounded-lg text-xs font-bold text-primary hover:bg-primary/5 transition-colors inline-flex items-center gap-1.5 shrink-0">
            <span class="material-symbols-outlined text-sm">qr_code_scanner</span>
            Multi-QR Program Scanner
        </a>
    </div>

    <div class="flex flex-wrap gap-2">
        @if(($equipment->group_size ?? 1) > 1)
        <span class="px-3 py-1 bg-emerald-900 text-white rounded-full text-xs font-bold">
            Group Set: {{ $equipment->group_size }} Units / Scan
        </span>
        @endif
        @if($equipment->serial_number)
        <span class="px-3 py-1 bg-surface-container-lowest border border-outline-variant/40 rounded-full text-xs font-bold text-emerald-950">
            No. Siri: {{ $equipment->serial_number }}
        </span>
        @endif
        @if($equipment->size)
        <span class="px-3 py-1 bg-surface-container-lowest border border-outline-variant/40 rounded-full text-xs font-bold text-emerald-950">
            Size: {{ $equipment->size }}
        </span>
        @endif
    </div>

    <!-- Safety Alert if Poor or Under Maintenance -->
    @php
        $isEquipmentUnsafe = in_array($equipment->status, ['Poor', 'Under Maintenance'], true);
    @endphp
    <div id="qrSafetyBanner" class="{{ $isEquipmentUnsafe ? '' : 'hidden' }} bg-error-container text-on-error-container border border-error/30 rounded-xl p-4 flex items-start gap-3 shadow-sm">
        <span class="material-symbols-outlined text-error shrink-0">warning</span>
        <div>
            <h4 class="font-bold text-sm">Safety Warning: {{ $equipment->status }}</h4>
            <p class="text-xs mt-0.5">This item is flagged as <strong>{{ $equipment->status }}</strong>. Do not issue it for active use until maintenance is completed and certified.</p>
        </div>
    </div>

    <!-- Feedback Banner -->
    <div id="qrFeedbackBanner" class="hidden rounded-xl p-4 text-sm font-semibold shadow-sm"></div>

    <!-- Usage Card -->
    @php
        $percent = $equipment->max_usage_limit > 0
            ? min(100, round(($equipment->usage_count / $equipment->max_usage_limit) * 100, 1))
            : 0;
        $barClass = in_array($equipment->status, ['Poor', 'Under Maintenance'], true)
            ? 'bg-red-500'
            : ($percent >= 80 ? 'bg-amber-500' : 'bg-emerald-500');
    @endphp
    <div class="bg-surface-container-lowest rounded-2xl p-6 border border-surface-container-high shadow-sm space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">Current Usage</span>
                <p id="qrUsageNumbers" class="text-2xl sm:text-3xl font-extrabold text-emerald-950 mt-1 whitespace-nowrap">{{ $equipment->usage_count }} / {{ $equipment->max_usage_limit }}</p>
            </div>
            <span id="qrStatusBadge" class="px-3 py-1 {{ in_array($equipment->status, ['Poor', 'Under Maintenance'], true) ? 'bg-error text-white' : 'bg-primary-fixed text-on-primary-fixed' }} text-xs font-black uppercase tracking-wider rounded-full shrink-0">
                {{ $equipment->status }}
            </span>
        </div>

        <div class="w-full bg-surface-container-high rounded-full h-3 overflow-hidden">
            <div id="qrUsageBar" class="{{ $barClass }} h-3 rounded-full transition-all duration-300" style="width: {{ $percent }}%"></div>
        </div>

        <div>
            <label for="qr_activity_date" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1">Usage / Activity Date</label>
            <input type="date" id="qr_activity_date" value="{{ date('Y-m-d') }}" class="w-full sm:w-56 bg-surface-container-high border-none rounded-lg py-2 px-3 text-sm font-semibold focus:ring-2 focus:ring-primary/20">
        </div>

        <!-- 1-Tap Quick Actions -->
        <div class="space-y-3 pt-1">
            <span class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">Quick Log</span>
            <div class="grid grid-cols-3 gap-2 sm:gap-3">
                <button type="button" onclick="submitQrUsage(1)" class="qr-log-btn py-3.5 px-2 aurora-gradient text-white font-bold rounded-xl shadow-md hover:opacity-95 active:scale-95 transition-all text-xs sm:text-sm whitespace-nowrap">
                    +1 Use
                </button>
                <button type="button" onclick="submitQrUsage(2)" class="qr-log-btn py-3.5 px-2 bg-surface-container-low border border-outline-variant/50 text-emerald-950 font-bold rounded-xl hover:bg-primary/10 active:scale-95 transition-all text-xs sm:text-sm whitespace-nowrap">
                    +2 Uses
                </button>
                <button type="button" onclick="submitQrUsage(5)" class="qr-log-btn py-3.5 px-2 bg-surface-container-low border border-outline-variant/50 text-emerald-950 font-bold rounded-xl hover:bg-primary/10 active:scale-95 transition-all text-xs sm:text-sm whitespace-nowrap">
                    +5 Uses
                </button>
            </div>
        </div>

        <!-- Custom Amount -->
        <form id="qrCustomUsageForm" class="pt-3 border-t border-outline-variant/20 flex items-end gap-3">
            <div class="flex-1">
                <label for="qr_custom_amount" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1">Custom Amount</label>
                <input type="number" id="qr_custom_amount" min="1" max="500" required placeholder="e.g. 10" class="w-full bg-surface-container-high border-none rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-primary/20">
            </div>
            <button type="submit" class="qr-log-btn px-5 py-2.5 bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-bold rounded-lg shadow transition-all">
                Log Custom
            </button>
        </form>
    </div>

    @if(($equipment->group_size ?? 1) > 1 && is_array($equipment->group_items) && count($equipment->group_items) > 0)
    <div class="bg-surface-container-lowest rounded-2xl p-5 border border-surface-container-high shadow-sm space-y-3">
        <div class="flex items-center justify-between">
            <h4 class="font-headline font-bold text-sm text-emerald-950">Included Set Units ({{ count($equipment->group_items) }} Pairs Covered Per Scan)</h4>
            <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full">1 Scan = All {{ count($equipment->group_items) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-500 border-b border-slate-200">
                        <th class="py-2 pr-3">Code</th>
                        <th class="py-2 pr-3">Seat Harness Tag</th>
                        <th class="py-2">Helmet Code</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($equipment->group_items as $member)
                    <tr>
                        <td class="py-1.5 pr-3 font-bold text-emerald-950">{{ $member['set_code'] ?? '' }}</td>
                        <td class="py-1.5 pr-3 font-mono text-slate-700">{{ $member['harness_tag'] ?? '' }}</td>
                        <td class="py-1.5 font-mono text-slate-700">{{ $member['helmet_code'] ?? '' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Bottom Shortcuts -->
    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
        <a href="/submit-request?equipment_id={{ $equipment->equipment_id }}" class="px-4 py-2.5 bg-surface-container-lowest border border-error/40 text-error font-bold text-xs rounded-lg hover:bg-error hover:text-white transition-all inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-sm">report_problem</span>
            Report Issue for This Item
        </a>
        <a href="/equipment-usage" class="px-4 py-2.5 bg-surface-container-lowest border border-outline-variant/50 text-on-surface-variant font-bold text-xs rounded-lg hover:bg-surface-container-low transition-all inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-sm">list</span>
            All Usage Tracking
        </a>
    </div>
</div>

<script>
    window.submitQrUsage = async function(amount) {
        const buttons = document.querySelectorAll('.qr-log-btn');
        const feedback = document.getElementById('qrFeedbackBanner');
        const activityDate = document.getElementById('qr_activity_date')?.value || '';
        buttons.forEach(b => b.disabled = true);

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch('/api/qr/equipment/{{ $equipment->qr_token }}/usage', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ added_usage: amount, activity_date: activityDate })
            });

            const result = await res.json();
            if (result.status === 'success' && result.data) {
                const eq = result.data;
                const pct = eq.max_usage_limit > 0 ? Math.min(100, (eq.usage_count / eq.max_usage_limit) * 100) : 0;

                document.getElementById('qrUsageNumbers').textContent = `${eq.usage_count} / ${eq.max_usage_limit}`;
                const bar = document.getElementById('qrUsageBar');
                bar.style.width = `${pct}%`;

                const badge = document.getElementById('qrStatusBadge');
                badge.textContent = eq.status;
                if (eq.status === 'Poor' || eq.status === 'Under Maintenance') {
                    bar.className = 'bg-red-500 h-3 rounded-full transition-all duration-300';
                    badge.className = 'px-3 py-1 bg-error text-white text-xs font-black uppercase tracking-wider rounded-full';
                    document.getElementById('qrSafetyBanner').classList.remove('hidden');
                } else if (pct >= 80) {
                    bar.className = 'bg-amber-500 h-3 rounded-full transition-all duration-300';
                }

                feedback.className = result.alert
                    ? 'rounded-xl p-4 text-sm font-semibold shadow-sm bg-error-container text-on-error-container border border-error/30'
                    : 'rounded-xl p-4 text-sm font-semibold shadow-sm bg-primary-fixed text-on-primary-fixed border border-primary/20';
                feedback.textContent = result.alert
                    ? `Logged +${amount} usage (${activityDate || 'today'}). ALERT: Usage limit reached — automated maintenance ticket generated!`
                    : `Logged +${amount} usage (${activityDate || 'today'}) successfully! Current usage: ${eq.usage_count} / ${eq.max_usage_limit}.`;
                feedback.classList.remove('hidden');
            } else {
                feedback.className = 'rounded-xl p-4 text-sm font-semibold shadow-sm bg-error-container text-on-error-container';
                feedback.textContent = result.message || 'Unable to log usage.';
                feedback.classList.remove('hidden');
            }
        } catch (err) {
            console.error(err);
            feedback.className = 'rounded-xl p-4 text-sm font-semibold shadow-sm bg-error-container text-on-error-container';
            feedback.textContent = 'Network error occurred while logging QR usage.';
            feedback.classList.remove('hidden');
        } finally {
            buttons.forEach(b => b.disabled = false);
        }
    };

    document.getElementById('qrCustomUsageForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const input = document.getElementById('qr_custom_amount');
        const val = parseInt(input.value, 10);
        if (val > 0) {
            window.submitQrUsage(val);
            input.value = '';
        }
    });
</script>
@endsection
