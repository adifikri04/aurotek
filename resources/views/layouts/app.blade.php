<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-role" content="{{ \App\Models\User::activeRole() }}">
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Aurora Maintenance System</title>
    <!-- Fonts -->
    <link href="{{ asset('assets/css/style.css') }}?v=2" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script src="{{ asset('assets/js/main.js') }}?v=12" defer></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "surface-container-high": "#e7e8e9",
                        "secondary": "#3a608d",
                        "primary-fixed-dim": "#a5d0b9",
                        "background": "#f8f9fa",
                        "surface": "#f8f9fa",
                        "secondary-fixed-dim": "#a4c9fc",
                        "on-surface": "#191c1d",
                        "primary": "#012d1d",
                        "tertiary": "#3b1f00",
                        "inverse-primary": "#a5d0b9",
                        "on-primary-fixed": "#002114",
                        "on-surface-variant": "#414844",
                        "surface-container-highest": "#e1e3e4",
                        "on-primary": "#ffffff",
                        "tertiary-fixed-dim": "#f0bd8b",
                        "secondary-fixed": "#d3e4ff",
                        "inverse-on-surface": "#f0f1f2",
                        "error-container": "#ffdad6",
                        "surface-container-low": "#f3f4f5",
                        "outline": "#717973",
                        "on-primary-fixed-variant": "#274e3d",
                        "error": "#ba1a1a",
                        "on-background": "#191c1d",
                        "tertiary-container": "#56340e",
                        "on-primary-container": "#86af99",
                        "on-secondary-fixed": "#001c38",
                        "outline-variant": "#c1c8c2",
                        "surface-bright": "#f8f9fa",
                        "on-tertiary-container": "#cd9d6d",
                        "on-tertiary-fixed-variant": "#623f18",
                        "on-secondary-container": "#2f5683",
                        "primary-fixed": "#c1ecd4",
                        "on-secondary-fixed-variant": "#204874",
                        "on-secondary": "#ffffff",
                        "surface-dim": "#d9dadb",
                        "tertiary-fixed": "#ffdcbd",
                        "secondary-container": "#a7ccff",
                        "surface-tint": "#3f6653",
                        "primary-container": "#1b4332",
                        "inverse-surface": "#2e3132",
                        "on-error-container": "#93000a",
                        "surface-container": "#edeeef",
                        "on-tertiary": "#ffffff",
                        "surface-container-lowest": "#ffffff",
                        "on-error": "#ffffff",
                        "on-tertiary-fixed": "#2c1600",
                        "surface-variant": "#e1e3e4"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.125rem",
                        "lg": "0.25rem",
                        "xl": "0.5rem",
                        "full": "0.75rem"
                    },
                    "fontFamily": {
                        "headline": ["Manrope"],
                        "body": ["Inter"],
                        "label": ["Inter"]
                    }
                }
            }
        }
    </script>
    <style>
        .aurora-glass-bg {
            background: linear-gradient(135deg, #e5f3eb 0%, #eef5f8 48%, #dff0e8 100%);
        }
    </style>
</head>
<body class="aurora-glass-bg text-on-surface font-body min-h-screen flex relative overflow-x-hidden">
    <!-- Ambient Glassmorphism Backdrop -->
    <div class="fixed inset-0 -z-10 pointer-events-none overflow-hidden">
        <div class="absolute -top-28 -left-20 w-[34rem] h-[34rem] rounded-full bg-emerald-300/35 blur-[120px]"></div>
        <div class="absolute top-1/3 right-[-8rem] w-[36rem] h-[36rem] rounded-full bg-teal-200/40 blur-[130px]"></div>
        <div class="absolute -bottom-32 left-1/3 w-[32rem] h-[32rem] rounded-full bg-sky-200/40 blur-[120px]"></div>
    </div>
    
    <!-- Mobile Sidebar Backdrop -->
    <div id="mobileSidebarBackdrop" onclick="closeMobileSidebar()" class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs hidden lg:hidden"></div>

    <!-- SideNavBar (Fixed on Desktop, Drawer on Mobile) -->
    <aside id="appSidebar" class="fixed left-0 top-0 h-screen w-64 z-50 glass-surface border-r border-white/60 shadow-[4px_0_24px_rgba(1,45,29,0.05)] flex flex-col p-4 gap-2 -translate-x-full lg:translate-x-0 transition-transform duration-200">
        <div class="mb-6 px-2 flex items-center justify-center relative">
            <img src="{{ asset('assets/images/logo.png') }}" class="h-24 w-auto object-contain" alt="Aurotek Logo">
            <button type="button" onclick="closeMobileSidebar()" aria-label="Close navigation" class="lg:hidden absolute right-0 top-0 p-1.5 rounded-lg text-slate-500 hover:bg-white/60 hover:text-emerald-950">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        
        <nav class="flex flex-col gap-1 flex-grow overflow-y-auto">
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('admin') || request()->is('staff') || request()->is('technician') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} rounded-lg transition-all duration-200" href="#" id="dynamicDashboardLink">
                <span class="material-symbols-outlined">dashboard</span>
                <span class="font-label text-sm">Dashboard</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('manage-requests') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} transition-all duration-200 rounded-lg" href="/manage-requests">
                <span class="material-symbols-outlined">list_alt</span>
                <span class="font-label text-sm">Requests</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('submit-request') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} transition-all duration-200 rounded-lg" href="/submit-request">
                <span class="material-symbols-outlined">add_task</span>
                <span class="font-label text-sm">Submit Request</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('equipment-inventory') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} transition-all duration-200 rounded-lg" href="/equipment-inventory">
                <span class="material-symbols-outlined">inventory_2</span>
                <span class="font-label text-sm">Equipment Inventory</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('equipment-usage') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} transition-all duration-200 rounded-lg" href="/equipment-usage">
                <span class="material-symbols-outlined">data_usage</span>
                <span class="font-label text-sm">Usage Tracking</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('qr-scanner') || request()->is('qr/*') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} transition-all duration-200 rounded-lg" href="/qr-scanner">
                <span class="material-symbols-outlined">qr_code_scanner</span>
                <span class="font-label text-sm">QR Scanner</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('maintenance-history') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} transition-all duration-200 rounded-lg" href="/maintenance-history">
                <span class="material-symbols-outlined">history</span>
                <span class="font-label text-sm">Maintenance History</span>
            </a>
            @if(\App\Models\User::canExportReports())
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('monthly-report') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} transition-all duration-200 rounded-lg" href="/monthly-report">
                <span class="material-symbols-outlined">assessment</span>
                <span class="font-label text-sm">Reports</span>
            </a>
            @endif

            @if(in_array(\App\Models\User::activeRole(), ['technician', 'staff'], true))
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('notification-center') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} transition-all duration-200 rounded-lg" href="/notification-center">
                <span class="material-symbols-outlined">notifications</span>
                <span class="font-label text-sm">Notifications</span>
            </a>
            @endif

            @if(\App\Models\User::activeRole() === 'admin')
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('inspections') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} transition-all duration-200 rounded-lg" href="/inspections">
                <span class="material-symbols-outlined">fact_check</span>
                <span class="font-label text-sm">Inspection</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 {{ request()->is('user-management') ? 'bg-emerald-500/15 border border-emerald-500/25 text-emerald-950 font-semibold shadow-sm backdrop-blur-sm' : 'text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60' }} transition-all duration-200 rounded-lg" href="/user-management">
                <span class="material-symbols-outlined">manage_accounts</span>
                <span class="font-label text-sm">User Management</span>
            </a>
            @endif
        </nav>
        
        <div class="mt-auto pt-4 border-t border-slate-200/50 dark:border-slate-800/50">
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:text-emerald-800 dark:hover:text-emerald-200 hover:bg-white/60 transition-all duration-200 rounded-lg" href="/index">
                <span class="material-symbols-outlined">logout</span>
                <span class="font-label text-sm">Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content Wrapper (shifted right on desktop to account for fixed sidebar) -->
    <div class="ml-0 lg:ml-64 flex-1 flex flex-col min-h-screen w-full min-w-0">
        
        <!-- Standardized Top Navigation Bar -->
        <header class="h-16 glass-surface border-b border-white/60 flex items-center justify-between px-4 lg:px-8 sticky top-0 z-30 shadow-[0_4px_24px_rgba(1,45,29,0.04)]">
            <div class="flex items-center gap-3 lg:gap-6 min-w-0">
                <button type="button" id="mobileMenuBtn" onclick="openMobileSidebar()" aria-label="Open navigation" class="lg:hidden p-2 -ml-1 rounded-lg text-emerald-950 hover:bg-white/60 transition-colors shrink-0">
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <!-- Page Title -->
                <h2 class="font-headline font-semibold text-base sm:text-xl tracking-tight text-emerald-950 dark:text-emerald-50 capitalize truncate">
                    @yield('title', 'Aurotek Dashboard')
                </h2>
                
                <!-- Search Bar -->
                <div class="relative hidden lg:block">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm" data-icon="search">search</span>
                    <input class="pl-10 pr-4 py-1.5 bg-surface-container-low border-none rounded-lg text-sm w-64 focus:ring-2 focus:ring-primary/20 transition-all shadow-inner" placeholder="Search system..." type="text"/>
                </div>
            </div>
            
            <!-- Header Right Controls -->
            <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                <button onclick="window.location.href='/notification-center'" class="p-2 text-slate-500 hover:bg-emerald-50/50 dark:hover:bg-emerald-900/20 transition-colors rounded-full cursor-pointer relative">
                    <span class="material-symbols-outlined" data-icon="notifications">notifications</span>
                    @if(\Illuminate\Support\Facades\Auth::check() && in_array(strtolower(\Illuminate\Support\Facades\Auth::user()->role), ['technician', 'staff']))
                    <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-error rounded-full border-2 border-white"></span>
                    @endif
                </button>
                <button onclick="alert('User Settings Panel')" class="p-2 text-slate-500 hover:bg-emerald-50/50 dark:hover:bg-emerald-900/20 transition-colors rounded-full cursor-pointer">
                    <span class="material-symbols-outlined" data-icon="settings">settings</span>
                </button>
                
                <div class="flex items-center gap-3 ml-1 sm:ml-2 pl-2 sm:pl-4 border-l border-slate-200/50">
                    <div class="text-right hidden sm:block">
                        <p class="text-xs font-bold text-emerald-950 capitalize">{{ \Illuminate\Support\Facades\Auth::check() ? \Illuminate\Support\Facades\Auth::user()->username : 'Guest User' }}</p>
                        <p class="text-[10px] text-slate-500 capitalize">{{ \App\Models\User::activeRole() ?: 'Role' }}</p>
                    </div>
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-800 font-bold text-sm">
                        {{ \Illuminate\Support\Facades\Auth::check() ? strtoupper(substr(\Illuminate\Support\Facades\Auth::user()->username, 0, 1)) : 'U' }}
                    </div>
                </div>
            </div>
        </header>

        <!-- Main View Content -->
        <main class="flex-1 p-3 sm:p-5 lg:p-8 bg-transparent">
            @yield('content')
        </main>
    </div>

    <!-- Small script to handle the dynamic dashboard link and mobile drawer -->
    <script>
        window.openMobileSidebar = function() {
            document.getElementById('appSidebar')?.classList.remove('-translate-x-full');
            document.getElementById('mobileSidebarBackdrop')?.classList.remove('hidden');
        };

        window.closeMobileSidebar = function() {
            document.getElementById('appSidebar')?.classList.add('-translate-x-full');
            document.getElementById('mobileSidebarBackdrop')?.classList.add('hidden');
        };

        document.addEventListener('DOMContentLoaded', () => {
            const serverRole = document.querySelector('meta[name="user-role"]')?.getAttribute('content');
            const role = serverRole || localStorage.getItem('userRole') || 'admin';
            const dashboardLink = document.getElementById('dynamicDashboardLink');
            if (dashboardLink) {
                dashboardLink.href = '/' + role;
            }
            document.querySelectorAll('#appSidebar nav a').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth < 1024) {
                        window.closeMobileSidebar();
                    }
                });
            });
        });
    </script>
</body>
</html>
