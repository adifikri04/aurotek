@extends('layouts.app')

@section('title', 'User Management')

@section('content')
<div class="p-2 sm:p-4 md:p-8 space-y-6 md:space-y-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Administration</span>
                        <h3 class="font-headline text-4xl font-extrabold tracking-tight text-primary mt-1">User Management</h3>
                    </div>
                    <button onclick="openUserModal()" class="px-6 py-2.5 aurora-gradient text-white font-bold rounded-md flex items-center gap-2 active:scale-95 transition-all shadow-md">
                        <span class="material-symbols-outlined text-sm">person_add</span> Add User
                    </button>
                </div>
                <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden border border-surface-container-high/50">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-slate-50/80 text-on-surface-variant font-label text-xs uppercase tracking-widest">
                                    <th class="px-6 py-4">Name</th>
                                    <th class="px-6 py-4">Email</th>
                                    <th class="px-6 py-4">Role</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="userTableBody" class="divide-y divide-surface-container-high">
                                <tr>
                                    <td colspan="5" class="px-6 py-5 text-center text-slate-500">Loading users...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Add User Modal -->
            <div id="addUserModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
                <div class="bg-surface-container-lowest rounded-2xl w-full max-w-sm shadow-2xl border border-surface-container-high overflow-hidden">
                    <div class="px-6 py-4 border-b border-surface-container-high flex justify-between items-center bg-surface-container-low/50">
                        <h3 class="font-headline font-bold text-xl text-emerald-950">Add New User</h3>
                        <button type="button" onclick="closeUserModal()" class="text-slate-400 hover:text-error transition-colors">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <form id="addUserForm" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Username / Email</label>
                            <input type="text" id="new_username" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Password</label>
                            <input type="password" id="new_password" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Role</label>
                            <select id="new_role" required class="w-full bg-surface-container-high border-none rounded py-2 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                                <option value="Admin">Admin</option>
                                <option value="Staff">Staff</option>
                                <option value="Technician">Technician</option>
                            </select>
                        </div>
                        <div class="pt-4 flex justify-end gap-3">
                            <button type="button" onclick="closeUserModal()" class="px-5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-md transition-colors">Cancel</button>
                            <button type="submit" class="px-5 py-2 aurora-gradient text-white text-sm font-semibold rounded-md shadow hover:opacity-90 transition-opacity">Create User</button>
                        </div>
                    </form>
                </div>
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
