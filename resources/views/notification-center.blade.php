@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Alerts</span>
                        <h3 class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">Notification Center</h3>
                    </div>
                </div>
                <div class="space-y-4">
                    <div class="p-4 bg-red-50 border-l-4 border-red-500 rounded-r-lg shadow-sm flex items-start gap-4">
                        <span class="material-symbols-outlined text-red-500 mt-1">warning</span>
                        <div>
                            <h4 class="font-bold text-red-900 text-lg">Maintenance Required: ATV Vehicle 1</h4>
                            <p class="text-sm text-red-700 mt-1">Equipment #EQ-204 has reached its maximum usage limit of 100 hours. Immediate maintenance is required.</p>
                            <span class="text-xs text-red-500 font-semibold mt-2 block">2 hours ago</span>
                        </div>
                    </div>
                    <div class="p-4 bg-blue-50 border-l-4 border-blue-500 rounded-r-lg shadow-sm flex items-start gap-4">
                        <span class="material-symbols-outlined text-blue-500 mt-1">event</span>
                        <div>
                            <h4 class="font-bold text-blue-900 text-lg">Scheduled Maintenance Reminder</h4>
                            <p class="text-sm text-blue-700 mt-1">Routine inspection for the Main Generator is scheduled for tomorrow at 08:00 AM.</p>
                            <span class="text-xs text-blue-500 font-semibold mt-2 block">1 day ago</span>
                        </div>
                    </div>
                </div>
            </div>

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
