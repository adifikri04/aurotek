@extends('layouts.app')

@section('title', 'Equipment Inventory')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div>
                        <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Inventory Management</span>
                        <h3 class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">Equipment Inventory</h3>
                    </div>
                    @if(\App\Models\User::canAddEquipment())
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="/equipment-qr-tags" target="_blank" class="px-4 py-2.5 bg-surface-container-lowest border border-outline-variant/60 text-primary font-bold rounded-md flex items-center gap-2 hover:bg-primary/5 transition-all shadow-sm text-sm">
                            <span class="material-symbols-outlined text-sm">qr_code_2</span> Print QR Tags
                        </a>
                        <button onclick="openEquipmentModal()" class="px-6 py-2.5 aurora-gradient text-white font-bold rounded-md flex items-center gap-2 active:scale-95 transition-all shadow-md">
                            <span class="material-symbols-outlined text-sm">add</span> Add Equipment
                        </button>
                    </div>
                    @endif
                </div>
                <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden border border-surface-container-high/50">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
                                    <th class="px-6 py-4">ID</th>
                                    <th class="px-6 py-4">Name & Category</th>
                                    <th class="px-6 py-4">Serial No.</th>
                                    <th class="px-6 py-4">Condition</th>
                                    <th class="px-6 py-4">Max Usage Limit</th>
                                    <th class="px-6 py-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="inventoryTableBody" class="divide-y divide-surface-container-high">
                                <tr>
                                    <td colspan="6" class="px-6 py-5 text-center text-on-surface-variant font-medium">Loading inventory...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- Add/Edit Equipment Modal -->
            <div id="equipmentModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
                <div class="bg-surface-container-lowest rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl border border-surface-container-high">
                    <div class="px-6 py-4 border-b border-surface-container-high flex justify-between items-center bg-surface-container-low/50">
                        <h3 class="font-headline font-bold text-xl text-emerald-950" id="modalTitle">Add New Equipment</h3>
                        <button type="button" onclick="closeEquipmentModal()" class="text-slate-400 hover:text-error transition-colors">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <form id="equipmentForm" class="p-6 space-y-4">
                        <input type="hidden" id="eq_id" value="">
                        
                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Name</label>
                            <input type="text" id="eq_name" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Category</label>
                                <select id="eq_category" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                                    <option value="Water Sports">Water Sports</option>
                                    <option value="High Rope & Adventure">High Rope & Adventure</option>
                                    <option value="Camping & Outdoor">Camping & Outdoor</option>
                                    <option value="ATV Equipment">ATV Equipment</option>
                                    <option value="Safety & Rescue">Safety & Rescue</option>
                                    <option value="Safety Gear">Safety Gear</option>
                                    <option value="Mechanical">Mechanical</option>
                                    <option value="Facility">Facility</option>
                                    <option value="Vehicle">Vehicle</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Status</label>
                                <select id="eq_status" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                                    <option value="Good">Good</option>
                                    <option value="Worn">Worn</option>
                                    <option value="Maintenance Required">Maintenance Required</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Serial No. / No. Siri <span class="text-slate-400 font-normal normal-case">(Optional)</span></label>
                                <input type="text" id="eq_serial" class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20" placeholder="e.g. HLM-001">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Size / Variant <span class="text-slate-400 font-normal normal-case">(Optional)</span></label>
                                <input type="text" id="eq_size" class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20" placeholder="e.g. S, M, L, XL">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Max Usage Limit</label>
                                <input type="number" id="eq_limit" min="1" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Geographical Area</label>
                                <input type="text" id="eq_area" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20" placeholder="e.g. Zone A">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Purchase / Payment Proof <span class="text-slate-400 font-normal normal-case">(Optional — Receipt, Invoice, PDF/Image)</span></label>
                            <input type="file" id="eq_proof" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-primary/10 file:text-primary hover:file:bg-primary/20">
                            <div id="eq_existing_proof" class="hidden mt-1.5 text-xs"></div>
                        </div>
                        
                        <div class="pt-4 flex justify-end gap-3">
                            <button type="button" onclick="closeEquipmentModal()" class="px-5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-md transition-colors">Cancel</button>
                            <button type="submit" class="px-5 py-2 aurora-gradient text-white text-sm font-semibold rounded-md shadow hover:opacity-90 transition-opacity">Save Equipment</button>
                        </div>
                    </form>
                </div>
            </div>

            @if(\App\Models\User::canAddEquipment())
            <!-- Item QR Code Modal -->
            <div id="qrModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
                <div class="bg-surface-container-lowest rounded-2xl w-full max-w-sm shadow-2xl border border-surface-container-high overflow-hidden">
                    <div class="px-6 py-4 border-b border-surface-container-high flex justify-between items-center bg-surface-container-low/50">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary">qr_code_2</span>
                            <h3 class="font-headline font-bold text-lg text-emerald-950">Item QR Code</h3>
                        </div>
                        <button type="button" onclick="closeQrModal()" class="text-slate-400 hover:text-error transition-colors">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <div class="p-6 text-center space-y-4">
                        <div>
                            <h4 id="qr_eq_name" class="font-bold text-base text-emerald-950">Equipment Name</h4>
                            <p id="qr_eq_meta" class="text-xs text-slate-500 mt-0.5">#EQ-0</p>
                        </div>
                        <div id="qrCodePreviewContainer" class="inline-flex items-center justify-center p-4 bg-white rounded-xl border border-slate-200 shadow-inner"></div>
                        <p id="qr_eq_url" class="text-[11px] font-mono text-slate-400 break-all"></p>
                        <div class="flex justify-center gap-3 pt-2">
                            <a id="qr_open_link" href="#" target="_blank" class="px-4 py-2 bg-surface-container-low border border-outline-variant/50 text-primary text-xs font-bold rounded-md hover:bg-primary/5 transition-colors">Open Scan Page</a>
                            <a id="qr_print_link" href="#" target="_blank" class="px-4 py-2 aurora-gradient text-white text-xs font-bold rounded-md shadow hover:opacity-90 transition-opacity flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">print</span> Print Tag
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
            @endif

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
