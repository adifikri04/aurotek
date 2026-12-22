<!-- Role-Based Login Hub -->
<!DOCTYPE html>

<html class="light" lang="en">

<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Login | Aurora Maintenance System</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}?v=3" />
  <link rel="shortcut icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}?v=3" />
  <!-- Fonts -->
  <link href="{{ asset('assets/css/style.css') }}?v=2" rel="stylesheet"/>
  <!-- Material Symbols -->
  <link
    href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
    rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script src="assets/js/main.js?v=2" defer></script>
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
        },
      },
    }
  </script>
</head>

<body
  class="bg-slate-950 text-on-surface font-body min-h-dvh overflow-y-auto lg:h-dvh lg:overflow-hidden flex flex-col items-center justify-center relative">
  <!-- Full-Screen Dimmed Facility Background -->
  <div class="fixed inset-0 -z-10 overflow-hidden">
    <img src="{{ asset('assets/images/login-bg.jpg') }}" alt="Facility Background" class="w-full h-full object-cover brightness-50 blur-[6px] scale-105" />
    <div class="absolute inset-0 bg-emerald-950/35"></div>
  </div>
  <!-- Login Container -->
  <main class="w-full max-w-[440px] px-5 py-3">
    <!-- Logo/Title Anchor -->
    <div class="text-center mb-4 flex flex-col items-center">
      <img src="{{ asset('assets/images/logo.png') }}" alt="Aurora Logo"
        class="h-24 w-auto object-contain mb-2 drop-shadow-md" />
      <h1 class="font-headline font-extrabold text-xl md:text-2xl tracking-tighter text-white drop-shadow-sm mb-1">
        Aurora Maintenance Management System
      </h1>
      <p class="font-body text-slate-200 text-xs md:text-sm tracking-normal drop-shadow-sm">
        Professional management for your digital ecosystem
      </p>
    </div>
    <!-- Form Shell -->
    <div class="glass-card ambient-shadow rounded-2xl p-5 md:p-6">
      <form id="loginForm" class="space-y-4">
        <!-- Role Selection -->
        <div class="space-y-1">
          <label class="block font-label text-xs uppercase tracking-widest font-bold text-on-surface-variant ml-1">
            Select Access Role
          </label>
          <div class="grid grid-cols-3 gap-3">
            <!-- Admin Role -->
            <label class="role-card cursor-pointer relative group">
              <input class="hidden" name="role" required="" type="radio" value="admin" />
              <div
                class="flex flex-col items-center justify-center p-2.5 rounded-xl border-2 border-surface-container-high bg-surface-container-low transition-all duration-200 hover:border-primary/30">
                <span class="material-symbols-outlined text-outline text-2xl role-icon transition-colors"
                  data-icon="admin_panel_settings">admin_panel_settings</span>
                <span class="text-[10px] font-bold uppercase tracking-wider mt-1.5 text-on-surface-variant">Admin</span>
              </div>
            </label>
            <!-- Staff Role -->
            <label class="role-card cursor-pointer relative group">
              <input checked="" class="hidden" name="role" required="" type="radio" value="staff" />
              <div
                class="flex flex-col items-center justify-center p-2.5 rounded-xl border-2 border-surface-container-high bg-surface-container-low transition-all duration-200 hover:border-primary/30">
                <span class="material-symbols-outlined text-outline text-2xl role-icon transition-colors"
                  data-icon="badge">badge</span>
                <span class="text-[10px] font-bold uppercase tracking-wider mt-1.5 text-on-surface-variant">Staff</span>
              </div>
            </label>
            <!-- Technician Role -->
            <label class="role-card cursor-pointer relative group">
              <input class="hidden" name="role" required="" type="radio" value="technician" />
              <div
                class="flex flex-col items-center justify-center p-2.5 rounded-xl border-2 border-surface-container-high bg-surface-container-low transition-all duration-200 hover:border-primary/30">
                <span class="material-symbols-outlined text-outline text-2xl role-icon transition-colors"
                  data-icon="engineering">engineering</span>
                <span class="text-[10px] font-bold uppercase tracking-wider mt-1.5 text-on-surface-variant">Technic</span>
              </div>
            </label>
          </div>
        </div>
        <!-- Credentials Section -->
        <div class="space-y-3">
          <!-- Email Field -->
          <div class="space-y-1">
            <label class="block font-label text-xs uppercase tracking-widest font-semibold text-on-surface-variant ml-1"
              for="email">
              Professional Email
            </label>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline text-xl"
                data-icon="mail">mail</span>
              <input
                class="w-full pl-12 pr-4 py-2.5 bg-surface-container-high border-none rounded-sm focus:ring-0 focus:bg-surface-container-lowest transition-all duration-300 text-on-surface font-body placeholder:text-outline/60 focus:outline focus:outline-2 focus:outline-primary/20"
                id="email" name="email" placeholder="name@aurorasystem.com" required="" type="email"
                value="demo@aurorasystem.com" />
              <div class="absolute bottom-0 left-0 w-full h-[2px] bg-outline-variant/20"></div>
            </div>
          </div>
          <!-- Password Field -->
          <div class="space-y-1">
            <div class="flex justify-between items-center px-1">
              <label class="block font-label text-xs uppercase tracking-widest font-semibold text-on-surface-variant"
                for="password">
                Password
              </label>
              <a class="text-xs font-semibold text-secondary hover:text-primary transition-colors" href="#">
                Forgot Access?
              </a>
            </div>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline text-xl"
                data-icon="lock">lock</span>
              <input
                class="w-full pl-12 pr-4 py-2.5 bg-surface-container-high border-none rounded-sm focus:ring-0 focus:bg-surface-container-lowest transition-all duration-300 text-on-surface font-body placeholder:text-outline/60 focus:outline focus:outline-2 focus:outline-primary/20"
                id="password" name="password" placeholder="••••••••" required="" type="password" value="password123" />
              <div class="absolute bottom-0 left-0 w-full h-[2px] bg-outline-variant/20"></div>
            </div>
          </div>
        </div>
        <!-- Remember Me -->
        <div class="flex items-center gap-3 px-1">
          <input
            class="w-4 h-4 rounded-lg border-outline-variant text-primary focus:ring-primary/20 bg-surface-container-high"
            id="remember" name="remember" type="checkbox" />
          <label class="text-sm font-medium text-on-surface-variant" for="remember">
            Keep me logged in for 30 days
          </label>
        </div>
        <!-- Action -->
        <div class="pt-1">
          <button
            class="w-full aurora-gradient text-on-primary font-headline font-bold py-3 rounded-md shadow-md hover:opacity-90 active:scale-[0.98] transition-all flex items-center justify-center gap-2"
            type="submit">
            <span>Access Dashboard</span>
            <span class="material-symbols-outlined text-xl" data-icon="arrow_forward">arrow_forward</span>
          </button>
        </div>
      </form>


      <!-- Bottom Note -->
      <div class="mt-4 text-center border-t border-outline-variant/20 pt-3">
        <p class="text-xs text-on-surface-variant font-medium">
          New personnel? <a class="text-primary font-bold hover:underline" href="#">Request an account</a>
        </p>
      </div>
    </div>
    <!-- Footer Decoration/Info -->
    <div class="mt-4 text-center space-y-1.5">
      <div class="flex items-center justify-center gap-6">
        <div class="h-[1px] w-12 bg-white/30"></div>
        <div class="flex items-center gap-2 text-white/75">
          <span class="material-symbols-outlined text-lg" data-icon="verified_user">verified_user</span>
          <span class="text-[10px] font-bold uppercase tracking-widest">Secure Environment</span>
        </div>
        <div class="h-[1px] w-12 bg-white/30"></div>
      </div>
      <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-[11px] text-slate-200/80 font-medium">
        <a class="hover:text-white transition-colors" href="#">System Status</a>
        <a class="hover:text-white transition-colors" href="#">Privacy Guide</a>
        <a class="hover:text-white transition-colors" href="#">Terms of Service</a>
      </div>
    </div>
  </main>
  <!-- Maintenance Pulse (Signature Component) -->
  <div class="fixed bottom-4 left-4 hidden sm:flex items-center gap-3 glass-card px-4 py-2 rounded-full ambient-shadow">
    <div class="relative w-2 h-2">
      <div class="absolute inset-0 bg-primary-fixed rounded-full animate-ping opacity-75"></div>
      <div class="relative w-2 h-2 bg-primary-fixed rounded-full"></div>
    </div>
    <span class="text-[10px] font-bold uppercase tracking-tighter text-on-surface-variant">System Latency: 12ms</span>
  </div>
</body>

</html>