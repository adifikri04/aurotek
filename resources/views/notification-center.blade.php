@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-8 max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Alerts &amp; Updates</span>
            <h3 class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">Notification Center</h3>
            <p class="text-sm text-slate-500 mt-1">Real-time maintenance alerts, threshold warnings, ticket updates, and system broadcasts.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="inline-flex bg-surface-container-low p-1 rounded-lg border border-outline-variant/30">
                <button type="button" onclick="loadNotifications('all')" data-noti-filter="all" class="noti-filter-btn px-4 py-1.5 rounded-md text-xs font-bold bg-primary text-white shadow-sm transition-all">
                    All
                </button>
                <button type="button" onclick="loadNotifications('unread')" data-noti-filter="unread" class="noti-filter-btn px-4 py-1.5 rounded-md text-xs font-bold text-on-surface-variant hover:text-primary transition-all inline-flex items-center gap-1.5">
                    <span>Unread</span>
                    <span id="notiPageUnreadCount" class="px-1.5 py-0.5 text-[10px] font-black rounded-full bg-error/10 text-error">0</span>
                </button>
            </div>
            <div class="flex items-center gap-1.5 bg-surface-container-low px-3 py-1.5 rounded-lg border border-outline-variant/30">
                <span class="material-symbols-outlined text-[16px] text-emerald-800">sort</span>
                <select id="notiSortOrder" onchange="sortNotifications(this.value)" aria-label="Sort notifications by time" class="text-xs font-bold bg-transparent border-none text-slate-700 py-0 pl-0.5 pr-6 focus:ring-0 cursor-pointer">
                    <option value="time_desc">🕒 Time: Newest First</option>
                    <option value="time_asc">⏳ Time: Oldest First</option>
                </select>
            </div>
            <button type="button" id="markAllReadBtn" onclick="markAllNotificationsRead()" class="px-4 py-2 bg-surface-container-lowest border border-outline-variant/50 text-primary text-xs font-bold rounded-lg hover:bg-primary hover:text-white transition-all shadow-sm inline-flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm">done_all</span>
                Mark All Read
            </button>
        </div>
    </div>

    <div id="notificationsContainer" class="space-y-4">
        <div class="bg-surface-container-lowest p-10 rounded-xl border border-surface-container-high text-center text-slate-500 text-sm">
            Loading notifications...
        </div>
    </div>
</div>
@endsection
