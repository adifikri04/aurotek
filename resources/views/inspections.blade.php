@extends('layouts.app')

@section('title', 'External Inspection')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-8">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Annual Compliance &amp; Certification</span>
            <h3 class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">External Inspection</h3>
            <p class="text-sm text-slate-500 mt-1">Manage annual third-party facility inspections and archive official compliance certificates.</p>
        </div>
        <button type="button" onclick="openInspectionModal()" class="px-6 py-2.5 aurora-gradient text-white font-bold rounded-md flex items-center gap-2 active:scale-95 transition-all shadow-md text-sm">
            <span class="material-symbols-outlined text-sm">add_circle</span>
            Record Annual Inspection
        </button>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="material-symbols-outlined text-3xl text-primary">fact_check</span>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">All Years</span>
            </div>
            <h4 class="text-sm font-bold text-on-surface-variant">Total Inspections</h4>
            <p id="inspTotalCount" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
        </div>

        <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="material-symbols-outlined text-3xl text-emerald-700">workspace_premium</span>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Compliance</span>
            </div>
            <h4 class="text-sm font-bold text-on-surface-variant">Certificates Uploaded</h4>
            <p id="inspCertCount" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
        </div>

        <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container-high shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="material-symbols-outlined text-3xl text-secondary">event_available</span>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Latest Audit</span>
            </div>
            <h4 class="text-sm font-bold text-on-surface-variant">Latest Inspection Year</h4>
            <p id="inspLatestYear" class="text-3xl font-extrabold text-emerald-950 mt-1">--</p>
        </div>
    </div>

    <!-- Inspections Table -->
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden border border-surface-container-high/50">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
                        <th class="px-6 py-4">Year</th>
                        <th class="px-6 py-4">Inspection &amp; Inspector</th>
                        <th class="px-6 py-4">Inspection Date</th>
                        <th class="px-6 py-4">Valid Until</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Certificate</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="inspectionsTableBody" class="divide-y divide-surface-container-high">
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-slate-500 font-medium">Loading inspection records...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Record Annual Inspection Modal -->
<div id="inspectionModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-surface-container-lowest rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl border border-surface-container-high">
        <div class="px-6 py-4 border-b border-surface-container-high flex justify-between items-center bg-surface-container-low/50">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700">workspace_premium</span>
                <h3 class="font-headline font-bold text-lg text-emerald-950">Record Annual External Inspection</h3>
            </div>
            <button type="button" onclick="closeInspectionModal()" class="text-slate-400 hover:text-error transition-colors">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form id="inspectionForm" class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Inspection Title</label>
                <input type="text" id="insp_title" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20" placeholder="e.g. Annual Safety & Equipment Audit">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">External Inspector / Agency</label>
                    <input type="text" id="insp_org" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20" placeholder="e.g. DOSH / External Auditor">
                </div>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Inspection Year</label>
                    <input type="number" id="insp_year" min="2000" max="2100" required value="{{ now()->year }}" class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Inspection Date</label>
                    <input type="date" id="insp_date" required value="{{ now()->toDateString() }}" class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                </div>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Certificate Expiry / Next Audit</label>
                    <input type="date" id="insp_expiry" class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Inspection Result</label>
                <select id="insp_status" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                    <option value="Passed">Passed / Certified</option>
                    <option value="Conditional">Conditional Pass</option>
                    <option value="Pending Renewal">Pending Renewal</option>
                    <option value="Failed">Failed / Action Required</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Inspection Certificate (PDF / Image / DOC)</label>
                <input type="file" id="insp_certificate" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-primary/10 file:text-primary hover:file:bg-primary/20">
            </div>

            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Remarks / Auditor Findings</label>
                <textarea id="insp_notes" rows="3" class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20 resize-none" placeholder="Summary of external auditor findings or certificate reference number..."></textarea>
            </div>

            <div class="pt-3 flex justify-end gap-3 border-t border-surface-container-high/60">
                <button type="button" onclick="closeInspectionModal()" class="px-5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-md transition-colors">Cancel</button>
                <button type="submit" id="inspSubmitBtn" class="px-5 py-2 aurora-gradient text-white text-sm font-semibold rounded-md shadow hover:opacity-90 transition-opacity">Save Inspection</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tbody = document.getElementById('inspectionsTableBody');
        const form = document.getElementById('inspectionForm');

        function escapeText(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function getStatusBadge(status) {
            if (status === 'Passed') {
                return '<span class="px-3 py-1 bg-primary-fixed text-on-primary-fixed text-[10px] font-black uppercase tracking-wider rounded-full">Passed</span>';
            }
            if (status === 'Failed') {
                return '<span class="px-3 py-1 bg-error-container text-on-error-container text-[10px] font-black uppercase tracking-wider rounded-full">Failed</span>';
            }
            return `<span class="px-3 py-1 bg-amber-100 text-amber-900 text-[10px] font-black uppercase tracking-wider rounded-full">${escapeText(status)}</span>`;
        }

        window.loadInspections = async function() {
            if (!tbody) return;
            try {
                const res = await fetch('/api/inspections');
                const result = await res.json();
                if (result.status !== 'success') {
                    tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-8 text-center text-error">Unable to load inspections.</td></tr>';
                    return;
                }

                const items = result.data || [];
                document.getElementById('inspTotalCount').textContent = items.length;
                document.getElementById('inspCertCount').textContent = items.filter(i => i.certificate_path).length;
                document.getElementById('inspLatestYear').textContent = items.length > 0 ? items[0].inspection_year : '—';

                if (items.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-8 text-center text-slate-500">No external inspections recorded yet. Click "Record Annual Inspection" to add one.</td></tr>';
                    return;
                }

                tbody.innerHTML = items.map(item => {
                    const certHtml = item.certificate_path
                        ? `<a href="/uploads/${escapeText(item.certificate_path)}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-xs font-bold hover:bg-emerald-100 transition-colors"><span class="material-symbols-outlined text-sm">workspace_premium</span>${escapeText(item.certificate_name || 'View Cert')}</a>`
                        : '<span class="text-xs text-slate-400 italic">No cert uploaded</span>';

                    return `
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-5 font-mono font-bold text-sm text-emerald-950">${escapeText(item.inspection_year)}</td>
                            <td class="px-6 py-5">
                                <div class="flex flex-col">
                                    <span class="text-sm font-bold text-slate-800">${escapeText(item.title)}</span>
                                    <span class="text-xs text-slate-500">${escapeText(item.inspector_organization)}</span>
                                    ${item.notes ? `<span class="text-[11px] text-slate-400 mt-0.5">${escapeText(item.notes)}</span>` : ''}
                                </div>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">${escapeText(item.inspection_date)}</td>
                            <td class="px-6 py-5 text-sm text-slate-600">${item.expiry_date ? escapeText(item.expiry_date) : '—'}</td>
                            <td class="px-6 py-5">${getStatusBadge(item.status)}</td>
                            <td class="px-6 py-5">${certHtml}</td>
                            <td class="px-6 py-5 text-right">
                                <button type="button" onclick="deleteInspection(${item.inspection_id})" class="px-3 py-1.5 bg-white border border-error text-error text-xs font-bold rounded-md hover:bg-error hover:text-white transition-all shadow-sm">Delete</button>
                            </td>
                        </tr>
                    `;
                }).join('');
            } catch (err) {
                console.error('Error loading inspections:', err);
                tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-8 text-center text-error">Error loading inspection records.</td></tr>';
            }
        };

        window.openInspectionModal = function() {
            const modal = document.getElementById('inspectionModal');
            if (modal) {
                form?.reset();
                modal.classList.remove('hidden');
            }
        };

        window.closeInspectionModal = function() {
            const modal = document.getElementById('inspectionModal');
            if (modal) modal.classList.add('hidden');
        };

        window.deleteInspection = async function(id) {
            if (!confirm('Are you sure you want to delete this inspection record?')) return;
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch('/api/inspections/' + id, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                });
                const result = await res.json();
                if (result.status === 'success') {
                    window.loadInspections();
                } else {
                    alert(result.message || 'Failed to delete inspection record');
                }
            } catch (err) {
                console.error(err);
            }
        };

        if (form) {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const btn = document.getElementById('inspSubmitBtn');
                if (btn) btn.disabled = true;

                try {
                    const formData = new FormData();
                    formData.append('title', document.getElementById('insp_title').value);
                    formData.append('inspector_organization', document.getElementById('insp_org').value);
                    formData.append('inspection_year', document.getElementById('insp_year').value);
                    formData.append('inspection_date', document.getElementById('insp_date').value);
                    const expiry = document.getElementById('insp_expiry').value;
                    if (expiry) formData.append('expiry_date', expiry);
                    formData.append('status', document.getElementById('insp_status').value);
                    formData.append('notes', document.getElementById('insp_notes').value);

                    const certInput = document.getElementById('insp_certificate');
                    if (certInput && certInput.files && certInput.files[0]) {
                        formData.append('certificate', certInput.files[0]);
                    }

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch('/api/inspections', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: formData
                    });
                    const result = await res.json();
                    if (result.status === 'success') {
                        closeInspectionModal();
                        window.loadInspections();
                    } else {
                        alert(result.message || 'Failed to save inspection');
                    }
                } catch (err) {
                    console.error(err);
                    alert('Error saving inspection record.');
                } finally {
                    if (btn) btn.disabled = false;
                }
            });
        }

        window.loadInspections();
    });
</script>
@endsection
