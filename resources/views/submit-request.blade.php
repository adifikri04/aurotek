@extends('layouts.app')

@section('title', 'Submit Maintenance Request')

@section('content')
<!-- Form Content Container -->
<div class="p-4 md:p-8 max-w-5xl mx-auto">
    <div class="mb-8 flex flex-col md:flex-row md:items-end md:justify-between gap-6">
        <div>
            <span class="text-xs font-bold tracking-widest uppercase text-on-surface-variant mb-2 block">Maintenance Log</span>
            <h2 class="font-headline font-extrabold text-3xl md:text-4xl text-emerald-950 tracking-tight">Submit Request</h2>
            <p class="text-slate-500 mt-2 max-w-lg text-sm">Initiate a professional maintenance ticket for facility-related tasks. Our response team typically reviews submissions within 2 business hours.</p>
        </div>
        <div class="flex gap-3">
            <button type="button" class="px-5 py-2.5 rounded-md text-xs font-bold text-on-surface hover:bg-surface-container-high transition-colors" onclick="window.location.href='/manage-requests'">
                Cancel
            </button>
            <button type="submit" form="submitRequestForm" class="px-6 py-2.5 aurora-gradient text-white rounded-md text-xs font-bold shadow hover:opacity-90 active:scale-95 transition-all flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm">send</span>
                Submit Ticket
            </button>
        </div>
    </div>

    <!-- Bento Layout Form -->
    <form id="submitRequestForm" class="grid grid-cols-1 md:grid-cols-12 gap-8">
        <!-- Primary Form Fields (Left Column) -->
        <div class="md:col-span-7 space-y-6">
            <!-- Category Classification Card -->
            <div class="bg-surface-container-lowest rounded-xl p-6 shadow-sm border border-outline-variant/20">
                <h3 class="font-headline font-bold text-base text-emerald-900 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-600">category</span>
                    Category
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <label class="group cursor-pointer">
                        <input class="hidden peer" name="category" type="radio" value="Water Sports" checked />
                        <div class="p-3.5 rounded-lg border border-transparent bg-surface-container-low peer-checked:bg-primary-fixed peer-checked:border-primary/20 transition-all flex flex-col gap-2 items-center text-center">
                            <span class="material-symbols-outlined text-emerald-900">kayaking</span>
                            <span class="text-xs font-bold text-emerald-950">Water Sports</span>
                        </div>
                    </label>
                    <label class="group cursor-pointer">
                        <input class="hidden peer" name="category" type="radio" value="High Rope & Adventure" />
                        <div class="p-3.5 rounded-lg border border-transparent bg-surface-container-low peer-checked:bg-primary-fixed peer-checked:border-primary/20 transition-all flex flex-col gap-2 items-center text-center">
                            <span class="material-symbols-outlined text-emerald-900">paragliding</span>
                            <span class="text-xs font-bold text-emerald-950">High Rope</span>
                        </div>
                    </label>
                    <label class="group cursor-pointer">
                        <input class="hidden peer" name="category" type="radio" value="ATV Equipment" />
                        <div class="p-3.5 rounded-lg border border-transparent bg-surface-container-low peer-checked:bg-primary-fixed peer-checked:border-primary/20 transition-all flex flex-col gap-2 items-center text-center">
                            <span class="material-symbols-outlined text-emerald-900">two_wheeler</span>
                            <span class="text-xs font-bold text-emerald-950">ATV</span>
                        </div>
                    </label>
                    <label class="group cursor-pointer">
                        <input class="hidden peer" name="category" type="radio" value="Camping & Outdoor" />
                        <div class="p-3.5 rounded-lg border border-transparent bg-surface-container-low peer-checked:bg-primary-fixed peer-checked:border-primary/20 transition-all flex flex-col gap-2 items-center text-center">
                            <span class="material-symbols-outlined text-emerald-900">camping</span>
                            <span class="text-xs font-bold text-emerald-950">Camping</span>
                        </div>
                    </label>
                    <label class="group cursor-pointer">
                        <input class="hidden peer" name="category" type="radio" value="Safety & Rescue" />
                        <div class="p-3.5 rounded-lg border border-transparent bg-surface-container-low peer-checked:bg-primary-fixed peer-checked:border-primary/20 transition-all flex flex-col gap-2 items-center text-center">
                            <span class="material-symbols-outlined text-emerald-900">health_and_safety</span>
                            <span class="text-xs font-bold text-emerald-950">Safety</span>
                        </div>
                    </label>
                    <label class="group cursor-pointer">
                        <input class="hidden peer" name="category" type="radio" value="Facility" />
                        <div class="p-3.5 rounded-lg border border-transparent bg-surface-container-low peer-checked:bg-primary-fixed peer-checked:border-primary/20 transition-all flex flex-col gap-2 items-center text-center">
                            <span class="material-symbols-outlined text-emerald-900">apartment</span>
                            <span class="text-xs font-bold text-emerald-950">Facility</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- General Information Card -->
            <div class="bg-surface-container-lowest rounded-xl p-6 shadow-sm border border-outline-variant/20">
                <h3 class="font-headline font-bold text-base text-emerald-900 mb-5 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-600">domain</span>
                    Equipment Details
                </h3>
                <div class="space-y-5">
                    <!-- Equipment Dropdown -->
                    <div>
                        <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2">Equipment Asset</label>
                        <div class="relative">
                            <select id="equipment_id" required class="w-full bg-surface-container-high border-none rounded py-3 px-4 text-sm font-medium appearance-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20">
                                <option disabled selected value="">Loading equipment...</option>
                            </select>
                            <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400">expand_more</span>
                        </div>
                    </div>
                    <!-- Description Textarea -->
                    <div>
                        <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2">Issue Description</label>
                        <textarea id="description" required class="w-full bg-surface-container-high border-none rounded py-3 px-4 text-sm font-medium focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 resize-none" placeholder="Provide a detailed overview of the maintenance requirement, issue observed, or wear & tear..." rows="6"></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Secondary Context (Right Column) -->
        <div class="md:col-span-5 space-y-6">
            <!-- Priority Selector -->
            <div class="bg-surface-container-lowest rounded-xl p-6 shadow-sm border border-outline-variant/20">
                <h3 class="font-headline font-bold text-base text-emerald-900 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-600">flag</span>
                    Priority Level
                </h3>
                <div class="space-y-2.5">
                    <label class="flex items-center justify-between p-3 rounded-lg bg-surface-container-low cursor-pointer hover:bg-surface-container transition-colors border border-transparent hover:border-outline-variant/30">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-rose-600 animate-pulse"></span>
                            <div>
                                <span class="text-xs font-bold text-emerald-950 block">Critical</span>
                                <span class="text-[11px] text-slate-500">Immediate safety hazard or complete breakdown</span>
                            </div>
                        </div>
                        <input class="text-primary focus:ring-primary w-4 h-4 cursor-pointer" name="priority" type="radio" value="Critical" />
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-lg bg-surface-container-low cursor-pointer hover:bg-surface-container transition-colors border border-transparent hover:border-outline-variant/30">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-red-500"></span>
                            <div>
                                <span class="text-xs font-bold text-emerald-950 block">High</span>
                                <span class="text-[11px] text-slate-500">Severe performance drop or urgent repair</span>
                            </div>
                        </div>
                        <input class="text-primary focus:ring-primary w-4 h-4 cursor-pointer" name="priority" type="radio" value="High" />
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-lg bg-surface-container-low cursor-pointer hover:bg-surface-container transition-colors border border-transparent hover:border-outline-variant/30">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                            <div>
                                <span class="text-xs font-bold text-emerald-950 block">Medium</span>
                                <span class="text-[11px] text-slate-500">Standard operational wear and scheduled maintenance</span>
                            </div>
                        </div>
                        <input checked class="text-primary focus:ring-primary w-4 h-4 cursor-pointer" name="priority" type="radio" value="Medium" />
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-lg bg-surface-container-low cursor-pointer hover:bg-surface-container transition-colors border border-transparent hover:border-outline-variant/30">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-slate-400"></span>
                            <div>
                                <span class="text-xs font-bold text-emerald-950 block">Low</span>
                                <span class="text-[11px] text-slate-500">Minor cosmetic or non-critical routine check</span>
                            </div>
                        </div>
                        <input class="text-primary focus:ring-primary w-4 h-4 cursor-pointer" name="priority" type="radio" value="Low" />
                    </label>
                </div>
                <p class="mt-3 text-[11px] text-slate-400 italic">High & Critical priority tickets notify available technicians immediately.</p>
            </div>

            <!-- Guidance Tip Card -->
            <div class="aurora-gradient rounded-xl p-5 text-white overflow-hidden relative shadow-md">
                <div class="relative z-10">
                    <h4 class="font-headline font-bold text-sm mb-1.5 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-sm">support_agent</span>
                        Need Urgent Assistance?
                    </h4>
                    <p class="text-emerald-100 text-xs leading-relaxed opacity-90">If this is an emergency or immediate safety threat on an active guest activity, alert the Emergency Operations Desk directly via field radio.</p>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
