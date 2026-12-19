<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CLASS - Sistem Peminjaman Ruang Kelas</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        /* Komponen status yang tetap bekerja pada Tailwind CDN (tanpa pemrosesan build tambahan). */
        .tab-active { background: #ea580c; color: #fff; box-shadow: 0 4px 10px rgba(234, 88, 12, .18); }
        .badge-menunggu-dosen { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-menunggu-admin { background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }
        .badge-disetujui { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .badge-ditolak { background: #ffe4e6; color: #9f1239; border: 1px solid #fecdd3; }
        .badge-dibatalkan { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

        /* Sidebar: kontras teks tetap terjaga pada kondisi normal, hover, dan aktif. */
        .sidebar-nav-link {
            color: #475569;
            background: transparent;
            border: 1px solid transparent;
        }
        .sidebar-nav-link:hover {
            color: #9a3412;
            background: #fff7ed;
            border-color: #ffedd5;
        }
        .sidebar-nav-link:focus-visible {
            outline: 3px solid rgba(249, 115, 22, .32);
            outline-offset: 2px;
        }
        .sidebar-nav-link.is-active {
            color: #fff;
            background: #c2410c;
            border-color: #c2410c;
            box-shadow: 0 5px 12px rgba(194, 65, 12, .18);
        }
        .sidebar-nav-link.is-active:hover { color: #fff; background: #9a3412; }

        /* Panel alur persetujuan yang ringkas dan terbaca pada sidebar sempit. */
        .workflow-panel {
            background: linear-gradient(145deg, #fffaf2 0%, #fff4e5 100%);
            border: 1px solid #fed7aa;
            box-shadow: 0 8px 18px rgba(154, 52, 18, .05);
        }
        .workflow-icon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 28px; height: 28px; border-radius: 9px;
            color: #c2410c; background: #ffedd5;
        }
        .workflow-label {
            color: #9a3412; font-size: 10px; line-height: 1.2;
            font-weight: 800; letter-spacing: .08em; text-transform: uppercase;
        }
        .workflow-route { display: flex; flex-wrap: wrap; align-items: center; gap: 5px; }
        .workflow-step {
            display: inline-flex; align-items: center; justify-content: center;
            min-height: 25px; padding: 4px 8px; border-radius: 8px;
            color: #7c2d12; background: rgba(255,255,255,.88);
            border: 1px solid #fed7aa; font-size: 10px; font-weight: 700;
            white-space: nowrap;
        }
        .workflow-arrow { color: #ea580c; width: 12px; height: 12px; flex: 0 0 auto; }
        .workflow-result {
            display: inline-flex; align-items: center; gap: 4px;
            margin-top: 6px; padding: 4px 7px; border-radius: 7px;
            background: #dcfce7; color: #166534; font-size: 10px; font-weight: 800;
        }
        .workflow-subroute {
            display: flex; flex-direction: column; gap: 5px;
            padding: 8px; border: 1px solid rgba(251, 146, 60, .22);
            border-radius: 10px; background: rgba(255,255,255,.58);
        }
        .workflow-subroute-title { color: #9a3412; font-size: 10px; font-weight: 800; }
        html.dark .sidebar-nav-link { color: #cbd5e1; }
        html.dark .sidebar-nav-link:hover { color: #fed7aa; background: #334155; border-color: #475569; }
        html.dark .sidebar-nav-link.is-active,
        html.dark .sidebar-nav-link.is-active:hover { color: #fff; background: #c2410c; border-color: #ea580c; }
        html.dark .workflow-panel { background: linear-gradient(145deg, #292524 0%, #1f2937 100%); border-color: #7c2d12; }
        html.dark .workflow-panel .text-orange-950 { color: #ffedd5 !important; }
        html.dark .workflow-panel .text-orange-700 { color: #fdba74 !important; }
        html.dark .workflow-icon { color: #fed7aa; background: #7c2d12; }
        html.dark .workflow-label,
        html.dark .workflow-subroute-title { color: #fdba74; }
        html.dark .workflow-step { color: #ffedd5; background: #334155; border-color: #7c2d12; }
        html.dark .workflow-arrow { color: #fb923c; }
        html.dark .workflow-subroute { background: rgba(15, 23, 42, .45); border-color: #713f12; }
        html.dark #modal-user > div { background: #1e293b; border-color: #334155; }
        html.dark #modal-user > div > div:first-child { background: linear-gradient(110deg, #292524, #1e293b 55%, #292524); border-color: #334155; }
        html.dark #modal-user > div > form > div:last-child { background: #1e293b; border-color: #334155; }
        html.dark #modal-user .bg-sky-50\/60 { background: rgba(14, 116, 144, .16) !important; border-color: rgba(56, 189, 248, .28) !important; }
        html.dark #modal-user .bg-violet-50\/60 { background: rgba(109, 40, 217, .14) !important; border-color: rgba(167, 139, 250, .28) !important; }
        html.dark #modal-user .bg-violet-50 { background: rgba(109, 40, 217, .18) !important; }
        html.dark #modal-user .text-violet-950,
        html.dark #modal-user .text-sky-900 { color: #ede9fe !important; }
        html.dark #modal-user .text-violet-700,
        html.dark #modal-user .text-sky-700 { color: #c4b5fd !important; }
        @media print {
            body * { visibility: hidden; }
            #modal-bukti-content, #modal-bukti-content * { visibility: visible; }
            #modal-bukti-content { position: absolute; left: 0; top: 0; width: 100%; border: none; box-shadow: none; }
            .no-print { display: none !important; }
        }

        /* Dark Mode Global Overrides */
        html.dark body { background-color: #0f172a; color: #f1f5f9; }
        html.dark #login-screen { background-color: #0f172a; }
        html.dark header,
        html.dark .bg-white { background-color: #1e293b !important; color: #f1f5f9; }
        html.dark .bg-slate-50,
        html.dark .bg-slate-50\/50,
        html.dark .bg-slate-50\/60,
        html.dark .bg-slate-50\/70 { background-color: #0f172a !important; }
        html.dark .bg-slate-100 { background-color: #334155 !important; }
        html.dark .border-slate-100,
        html.dark .border-slate-200,
        html.dark .border-slate-300 { border-color: #334155 !important; }
        html.dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-slate-200 > :not([hidden]) ~ :not([hidden]) { border-color: #334155 !important; }
        html.dark .text-slate-900,
        html.dark .text-slate-800 { color: #f8fafc !important; }
        html.dark .text-slate-700,
        html.dark .text-slate-600 { color: #cbd5e1 !important; }
        html.dark .text-slate-500,
        html.dark .text-slate-400 { color: #94a3b8 !important; }
        html.dark input,
        html.dark select,
        html.dark textarea {
            background-color: #0f172a !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }
        html.dark .bg-orange-50,
        html.dark .bg-orange-50\/50,
        html.dark .bg-orange-50\/60 { background-color: rgba(234, 88, 12, 0.15) !important; }
        html.dark .border-orange-100 { border-color: rgba(234, 88, 12, 0.3) !important; }
        html.dark .text-orange-900,
        html.dark .text-orange-800 { color: #fdba74 !important; }
        html.dark .bg-rose-50\/40 { background-color: rgba(225, 29, 72, 0.12) !important; }
        html.dark .hover\:bg-slate-50:hover,
        html.dark .hover\:bg-slate-100:hover { background-color: #334155 !important; }
        html.dark #btn-role-komti.bg-white,
        html.dark #btn-role-dosen.bg-white,
        html.dark #btn-role-admin.bg-white,
        html.dark #btn-role-komti-m.bg-white,
        html.dark #btn-role-dosen-m.bg-white,
        html.dark #btn-role-admin-m.bg-white { background-color: #0f172a !important; color: #fb923c !important; }


        /* Responsive layout: phone, tablet, laptop, and wide desktop. */
        html, body { width: 100%; max-width: 100%; overflow-x: hidden; }
        #app-container { width: 100%; min-width: 0; }
        .app-shell-layout, .app-sidebar, main, main > section { min-width: 0; }
        main { width: 100%; max-width: 100%; }
        main input, main select, main textarea { min-width: 0; max-width: 100%; }
        .app-primary-nav { min-width: 0; }
        .calendar-scroll { max-width: 100%; -webkit-overflow-scrolling: touch; }
        .calendar-days-grid { min-width: 560px; }
        main .overflow-x-auto { max-width: 100%; -webkit-overflow-scrolling: touch; }
        main .overflow-x-auto > table { width: 100%; }
        #toast { max-width: min(28rem, calc(100vw - 2rem)); }

        @media (max-width: 1279px) {
            /* Sidebar berubah menjadi navigasi horizontal yang dapat digeser pada tablet/HP. */
            .app-shell-layout { flex-direction: column; }
            .app-sidebar { width: 100%; }
            .app-primary-nav {
                display: flex;
                flex-wrap: nowrap;
                align-items: center;
                gap: .375rem;
                overflow-x: auto;
                overflow-y: hidden;
                overscroll-behavior-x: contain;
                scrollbar-width: thin;
                -webkit-overflow-scrolling: touch;
                scroll-snap-type: x proximity;
            }
            .app-primary-nav > button,
            .app-primary-nav #admin-nav-group > button {
                display: inline-flex;
                flex: 0 0 auto;
                width: auto;
                min-height: 42px;
                white-space: nowrap;
                padding: .625rem .8rem;
                scroll-snap-align: start;
            }
            .app-primary-nav > :not([hidden]) ~ :not([hidden]) { margin-top: 0; }
            .app-primary-nav #admin-nav-group:not(.hidden) { display: contents; }
            .app-primary-nav #admin-nav-group > p {
                display: inline-flex;
                flex: 0 0 auto;
                align-items: center;
                align-self: stretch;
                margin: 0 .125rem 0 .25rem;
                padding: 0 .625rem;
                border-left: 1px solid #e2e8f0;
                white-space: nowrap;
            }
            .workflow-panel { display: block !important; }
        }

        @media (max-width: 767px) {
            .app-shell-layout { padding-top: .875rem; padding-bottom: 1.25rem; }
            .workflow-panel { display: none !important; }
            main > section { gap: 1rem; }
            main .overflow-x-auto > table { min-width: 640px; }
            .calendar-days-grid { min-width: 560px; }
            #kalender-days-grid > div { min-height: 4.25rem; }
            #dashboard-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            #laporan-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            #toast { left: .75rem; right: .75rem; bottom: .75rem; width: auto; max-width: none; }
        }

        @media (max-width: 639px) {
            .app-primary-nav { border-radius: 1rem; padding: .5rem; }
            .app-primary-nav > button,
            .app-primary-nav #admin-nav-group > button { font-size: .75rem; gap: .45rem; }
            .app-primary-nav #admin-nav-group > p { font-size: 9px; letter-spacing: .06em; }
            .workflow-panel { display: none !important; }
            #modal-user, #modal-lecturer-detail, #modal-tolak,
            #modal-reschedule, #modal-bukti {
                align-items: center;
                overflow-y: auto;
                padding: .5rem;
            }
            #modal-user > div,
            #modal-lecturer-detail > div {
                width: 100%;
                max-height: calc(100dvh - 1rem);
                border-radius: 1.25rem;
            }
            #modal-tolak > div,
            #modal-reschedule > div,
            #modal-bukti-content {
                width: 100%;
                max-width: 30rem;
                max-height: calc(100dvh - 1rem);
                overflow-y: auto;
                padding: 1rem;
                border-radius: 1.25rem;
            }
            #modal-reschedule .grid.grid-cols-2 { grid-template-columns: minmax(0, 1fr); }
            #modal-user > div > form > div:last-child { gap: .5rem; }
            #modal-user > div > form > div:last-child > div:last-child { width: 100%; }
            #modal-user > div > form > div:last-child button { flex: 1 1 auto; justify-content: center; }
            #modal-lecturer-detail .flex.justify-end { flex-wrap: wrap; }
            #modal-tolak .flex.justify-end,
            #modal-reschedule .flex.justify-end,
            #modal-bukti-content .flex.justify-end { flex-wrap: wrap; }
        }

        @media (max-width: 359px) {
            #dashboard-stats, #laporan-summary { grid-template-columns: minmax(0, 1fr); }
            .app-primary-nav > button,
            .app-primary-nav #admin-nav-group > button { padding-inline: .65rem; }
        }

        @media (min-width: 1280px) {
            .app-shell-layout { align-items: flex-start; }
            .app-sidebar { width: 16rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }

    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">

    <!-- LOGIN SCREEN -->
    <div id="login-screen" class="fixed inset-0 z-50 bg-slate-50 flex items-center justify-center p-4 overflow-y-auto">
        <button type="button" onclick="toggleDarkMode()" title="Ganti Tema Terang/Gelap" class="fixed top-4 right-4 p-2.5 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-orange-600 shadow-sm transition-colors">
            <i data-lucide="moon" class="w-5 h-5 dark-icon-moon"></i>
            <i data-lucide="sun" class="w-5 h-5 hidden dark-icon-sun text-amber-400"></i>
        </button>
        <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-200 p-6 sm:p-8 my-auto">
            <div class="text-center mb-8">
                <div class="w-14 h-14 bg-orange-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-orange-200 mx-auto mb-4">
                    <i data-lucide="building-2" class="w-8 h-8"></i>
                </div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">CLASS</h1>
                <p class="text-sm text-slate-500 mt-1">Classroom Listing, Availability & Scheduling System</p>
            </div>

            <form onsubmit="handleLogin(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email / NIM / NIP</label>
                    <div class="relative">
                        <i data-lucide="user" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                        <input type="text" id="login-username" required placeholder="Masukkan email atau NIM/NIP" class="w-full pl-10 pr-4 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition-all">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                        <input type="password" id="login-password" required placeholder="••••••••" class="w-full pl-10 pr-4 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition-all">
                    </div>
                </div>
                <div id="login-error" class="hidden text-xs font-medium text-rose-600 bg-rose-50 p-3 rounded-xl border border-rose-200 flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
                    <span>Username atau password salah!</span>
                </div>
                <button type="submit" class="w-full bg-orange-600 hover:bg-orange-700 text-white py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-all flex items-center justify-center gap-2">
                    <i data-lucide="log-in" class="w-4 h-4"></i> Masuk ke Sistem
                </button>
            </form>
        </div>
    </div>

    <!-- APP CONTAINER (Hidden before login) -->
    <div id="app-container" class="hidden flex-1 flex flex-col">
    <!-- Top Navigation Bar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <!-- Brand -->
                <div class="flex min-w-0 shrink-0 items-center space-x-2 sm:space-x-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 bg-orange-600 rounded-xl flex items-center justify-center text-white shadow-sm">
                        <i data-lucide="building-2" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900 leading-none tracking-tight">CLASS</h1>
                        <p class="hidden sm:block text-[11px] text-slate-500 font-medium">Classroom Listing & Scheduling</p>
                    </div>
                </div>

                <!-- Right Controls: Notification & Theme -->
                <div class="flex shrink-0 items-center gap-1 sm:space-x-3 sm:gap-0">
                    <!-- Notifikasi Bell -->
                    <button onclick="toggleNotifications()" aria-label="Notifikasi" class="relative p-1.5 sm:p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                        <i data-lucide="bell" class="w-5 h-5"></i>
                        <span id="notif-badge" class="hidden absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-rose-500 rounded-full ring-2 ring-white"></span>
                    </button>

                    <!-- Dark Mode Toggle -->
                    <button type="button" onclick="toggleDarkMode()" title="Ganti Tema Terang/Gelap" aria-label="Ganti tema" class="p-1.5 sm:p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                        <i data-lucide="moon" class="w-5 h-5 dark-icon-moon"></i>
                        <i data-lucide="sun" class="w-5 h-5 hidden dark-icon-sun text-amber-400"></i>
                    </button>

                    <!-- User Profile Info -->
                    <div class="flex items-center space-x-1.5 sm:space-x-2 pl-1.5 sm:pl-2 border-l border-slate-200">
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center font-bold text-xs" id="user-avatar">K</div>
                        <div class="hidden md:block text-left">
                            <p class="text-xs font-semibold text-slate-900 leading-tight" id="user-name">Budi Santoso</p>
                            <p class="text-[10px] text-slate-500 uppercase tracking-wider font-medium" id="user-role-label">Mahasiswa (Komti)</p>
                        </div>
                        <button onclick="logout()" title="Logout" aria-label="Keluar" class="ml-0.5 sm:ml-1 p-1.5 sm:p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors">
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="app-shell-layout flex-1 max-w-7xl w-full mx-auto px-3 sm:px-4 lg:px-8 py-4 sm:py-6 flex flex-col xl:flex-row gap-4 sm:gap-6">
        
        <!-- Sidebar Navigation -->
        <aside class="app-sidebar w-full xl:w-64 flex-shrink-0 min-w-0">
            <nav id="primary-navigation" class="app-primary-nav bg-white rounded-2xl border border-slate-200 p-2 sm:p-3 space-y-1 shadow-sm">
                <button onclick="navigate('dashboard')" id="nav-dashboard" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    <span>Dashboard</span>
                </button>
                <button onclick="navigate('mata-kuliah')" id="nav-mata-kuliah" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                    <i data-lucide="book-open-check" class="w-4 h-4"></i>
                    <span>Mata Kuliah & Jadwal</span>
                </button>
                <button onclick="navigate('ruangan')" id="nav-ruangan" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                    <i data-lucide="door-open" class="w-4 h-4"></i>
                    <span>Daftar Ruangan</span>
                </button>
                <button onclick="navigate('ajukan')" id="nav-ajukan" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                    <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                    <span>Ajukan Peminjaman</span>
                </button>
                <button onclick="navigate('pengajuan')" id="nav-pengajuan" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                    <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                    <span>Daftar Pengajuan</span>
                    <span id="sidebar-badge" class="ml-auto bg-orange-100 text-orange-700 text-xs font-bold px-2 py-0.5 rounded-full hidden">0</span>
                </button>
                <button onclick="navigate('kalender')" id="nav-kalender" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                    <i data-lucide="calendar-days" class="w-4 h-4"></i>
                    <span>Kalender Jadwal</span>
                </button>
                <button onclick="navigate('riwayat')" id="nav-riwayat" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                    <i data-lucide="history" class="w-4 h-4"></i>
                    <span>Riwayat Aktivitas</span>
                </button>

                <!-- Menu Khusus Admin -->
                <div id="admin-nav-group" class="hidden pt-3 mt-3 border-t border-slate-100 space-y-1">
                    <p class="px-3.5 pb-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Administrasi</p>
                    <button onclick="navigate('admin-users')" id="nav-admin-users" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                        <i data-lucide="users" class="w-4 h-4"></i>
                        <span>Kelola Pengguna</span>
                    </button>
                    <button onclick="navigate('admin-ruangan')" id="nav-admin-ruangan" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                        <i data-lucide="building" class="w-4 h-4"></i>
                        <span>Kelola Ruangan</span>
                    </button>
                    <button onclick="navigate('admin-mk')" id="nav-admin-mk" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                        <i data-lucide="book-open" class="w-4 h-4"></i>
                        <span>Kelola Mata Kuliah</span>
                    </button>
                    <button onclick="navigate('admin-akademik')" id="nav-admin-akademik" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                        <i data-lucide="calendar-range" class="w-4 h-4"></i>
                        <span>Pengaturan Akademik</span>
                    </button>
                    <button onclick="navigate('admin-laporan')" id="nav-admin-laporan" class="sidebar-nav-link w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all">
                        <i data-lucide="file-bar-chart" class="w-4 h-4"></i>
                        <span>Laporan Peminjaman</span>
                    </button>
                </div>
            </nav>

            <!-- Ringkasan Alur Persetujuan -->
            <section class="workflow-panel mt-4 rounded-2xl p-4 hidden xl:block" aria-label="Alur persetujuan sistem">
                <div class="flex items-center gap-2.5 mb-3">
                    <span class="workflow-icon"><i data-lucide="workflow" class="w-4 h-4"></i></span>
                    <div class="min-w-0">
                        <h4 class="text-xs font-extrabold text-orange-950 tracking-wide">ALUR SISTEM</h4>
                        <p class="text-[10px] text-orange-700/80 mt-0.5">Tahapan proses dan persetujuan</p>
                    </div>
                </div>

                <div class="space-y-3">
                    <div>
                        <p class="workflow-label mb-1.5">Peminjaman ruangan</p>
                        <div class="workflow-route" aria-label="Komti ke dosen ke admin">
                            <span class="workflow-step">Komti</span>
                            <i data-lucide="arrow-right" class="workflow-arrow"></i>
                            <span class="workflow-step">Dosen</span>
                            <i data-lucide="arrow-right" class="workflow-arrow"></i>
                            <span class="workflow-step">Admin</span>
                        </div>
                        <span class="workflow-result"><i data-lucide="check-circle-2" class="w-3 h-3"></i> Disetujui</span>
                    </div>

                    <div class="border-t border-orange-200/80 pt-3">
                        <p class="workflow-label mb-1.5">Perubahan jadwal</p>
                        <div class="space-y-2">
                            <div class="workflow-subroute">
                                <span class="workflow-subroute-title">Pengajuan mahasiswa</span>
                                <div class="workflow-route">
                                    <span class="workflow-step">Komti</span>
                                    <i data-lucide="arrow-right" class="workflow-arrow"></i>
                                    <span class="workflow-step">Dosen</span>
                                    <i data-lucide="arrow-right" class="workflow-arrow"></i>
                                    <span class="workflow-step">Admin</span>
                                </div>
                            </div>
                            <div class="workflow-subroute">
                                <span class="workflow-subroute-title">Pengajuan dosen</span>
                                <div class="workflow-route">
                                    <span class="workflow-step">Dosen</span>
                                    <i data-lucide="arrow-right" class="workflow-arrow"></i>
                                    <span class="workflow-step">Admin</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 min-w-0">
            
            <!-- VIEW: DASHBOARD -->
            <section id="view-dashboard" class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900">Dashboard CLASS</h2>
                        <p class="text-sm text-slate-500">Ringkasan ketersediaan ruang kelas dan status pengajuan terkini.</p>
                    </div>
                    <button onclick="navigate('ajukan')" id="cta-ajukan-dash" class="inline-flex items-center justify-center gap-2 bg-orange-600 hover:bg-orange-700 text-white px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-all">
                        <i data-lucide="plus" class="w-4 h-4"></i> Pinjam Ruangan
                    </button>
                </div>

                <!-- Stat Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" id="dashboard-stats">
                    <!-- Rendered via JS -->
                </div>

                <!-- Recent Requests & Quick Room Check -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-bold text-slate-900">Pengajuan Terbaru</h3>
                            <button onclick="navigate('pengajuan')" class="text-xs font-semibold text-orange-600 hover:text-orange-800">Lihat Semua →</button>
                        </div>
                        <div id="dashboard-recent-list" class="space-y-3">
                            <!-- Rendered via JS -->
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                        <h3 class="font-bold text-slate-900 mb-4 flex items-center gap-2">
                            <i data-lucide="sparkles" class="w-4 h-4 text-amber-500"></i> Ruangan Tersedia
                        </h3>
                        <div id="dashboard-rooms-mini" class="space-y-3">
                            <!-- Rendered via JS -->
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW: MATA KULIAH DAN JADWAL MAHASISWA / DOSEN -->
            <section id="view-mata-kuliah" class="hidden space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <h2 id="heading-mata-kuliah" class="text-2xl font-bold text-slate-900">Mata Kuliah & Jadwal</h2>
                        <p id="description-mata-kuliah" class="text-sm text-slate-500">Daftar mata kuliah dan jadwal perkuliahan pada semester yang dipilih.</p>
                    </div>
                    <div class="w-full sm:w-64">
                        <label for="filter-semester-mk" class="block text-xs font-semibold text-slate-600 mb-1.5">Filter Semester</label>
                        <select id="filter-semester-mk" onchange="renderMataKuliah()" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl bg-white focus:ring-2 focus:ring-orange-500 outline-none">
                            <option value="all">Semua Semester</option>
                        </select>
                    </div>
                </div>
                <div id="mata-kuliah-summary" class="grid grid-cols-1 sm:grid-cols-3 gap-3"></div>
                <div id="mata-kuliah-grid" class="grid grid-cols-1 xl:grid-cols-2 gap-5"></div>
            </section>

            <!-- VIEW: DAFTAR RUANGAN -->
            <section id="view-ruangan" class="hidden space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900">Daftar & Rekomendasi Ruangan</h2>
                        <p class="text-sm text-slate-500">Cari ruang kelas berdasarkan kapasitas dan fasilitas yang dibutuhkan.</p>
                    </div>
                </div>

                <!-- Smart Filter -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Nama / Kode</label>
                        <input type="text" id="filter-room-search" oninput="renderRuangan()" placeholder="Misal: R.301 atau Lab..." class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Min. Kapasitas (Orang)</label>
                        <input type="number" id="filter-room-cap" oninput="renderRuangan()" placeholder="Contoh: 40" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Wajib Fasilitas</label>
                        <select id="filter-room-fac" onchange="renderRuangan()" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none bg-white">
                            <option value="">Semua Fasilitas</option>
                            <option value="Proyektor">Proyektor</option>
                            <option value="AC">AC</option>
                            <option value="PC">Komputer / PC</option>
                            <option value="Sound System">Sound System</option>
                        </select>
                    </div>
                </div>

                <div id="ruangan-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <!-- Rendered via JS -->
                </div>
            </section>

            <!-- VIEW: AJUKAN PEMINJAMAN -->
            <section id="view-ajukan" class="hidden space-y-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">Ajukan Peminjaman Ruangan</h2>
                    <p class="text-sm text-slate-500">Dilengkapi deteksi bentrok jadwal otomatis & rekomendasi ruangan cerdas.</p>
                </div>

                <!-- Langkah 1 (Khusus Komti): Pilih Mata Kuliah terlebih dahulu -->
                <div id="komti-step-1" class="hidden bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
                    <div class="flex items-center gap-2 text-orange-600 font-bold text-sm">
                        <span class="w-6 h-6 rounded-full bg-orange-100 flex items-center justify-center text-xs">1</span>
                        <span>Pilih Mata Kuliah Terlebih Dahulu</span>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mata Kuliah *</label>
                        <select id="komti-select-mk" onchange="onKomtiSelectMK()" class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none bg-white">
                            <option value="">-- Pilih Mata Kuliah --</option>
                        </select>
                        <p id="komti-course-empty-hint" class="hidden mt-2 text-xs text-amber-700">Belum ada mata kuliah yang ditetapkan admin untuk periode aktif.</p>
                    </div>

                    <!-- Kartu Info Mata Kuliah -->
                    <div id="komti-mk-info" class="hidden bg-orange-50/60 border border-orange-100 rounded-2xl p-5 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                            <div>
                                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Kode Kelas</p>
                                <p id="info-kode-kelas" class="font-bold text-slate-900 mt-0.5">-</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Jadwal</p>
                                <p id="info-jadwal-mk" class="font-bold text-slate-900 mt-0.5">-</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama Dosen Pengampu</p>
                                <p id="info-dosen-mk" class="font-bold text-slate-900 mt-0.5">-</p>
                            </div>
                        </div>
                        <div class="pt-2 border-t border-orange-100 flex flex-wrap justify-end gap-2">
                            <button type="button" id="btn-komti-ajukan-awal" onclick="proceedToPengajuanForm()" class="bg-orange-600 hover:bg-orange-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-all flex items-center gap-2">
                                <i data-lucide="calendar-plus" class="w-4 h-4"></i> Ajukan Peminjaman Ruang Kelas
                            </button>
                            <button type="button" id="btn-komti-ubah-jadwal" onclick="openRescheduleFromMK()" class="hidden bg-amber-600 hover:bg-amber-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-all flex items-center gap-2">
                                <i data-lucide="calendar-sync" class="w-4 h-4"></i> Perubahan Jadwal (Mingguan)
                            </button>
                        </div>
                    </div>
                </div>

                <div id="ajukan-step-2" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Form -->
                    <form id="form-pengajuan" onsubmit="handlePengajuanSubmit(event)" class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                        <div id="btn-back-step-1" class="hidden pb-2 border-b border-slate-100">
                            <button type="button" onclick="backToKomtiStep1()" class="text-xs font-semibold text-orange-600 hover:text-orange-800 inline-flex items-center gap-1">
                                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali Pilih Mata Kuliah
                            </button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Kuliah *</label>
                                <select id="input-mk" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none bg-white"></select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Peserta *</label>
                                <input type="number" id="input-peserta" required min="1" value="30" oninput="checkConflictAndRecommend()" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Hari Masuk *</label>
                                <select id="input-hari" required onchange="checkConflictAndRecommend()" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none bg-white">
                                    <option value="Senin">Senin</option>
                                    <option value="Selasa">Selasa</option>
                                    <option value="Rabu">Rabu</option>
                                    <option value="Kamis">Kamis</option>
                                    <option value="Jumat">Jumat</option>
                                    <option value="Sabtu">Sabtu</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Mulai *</label>
                                <input type="time" id="input-mulai" required value="08:00" onchange="checkConflictAndRecommend()" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Selesai *</label>
                                <input type="time" id="input-selesai" required value="10:00" onchange="checkConflictAndRecommend()" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Ruangan *</label>
                            <select id="input-ruangan" required onchange="checkConflictAndRecommend()" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none bg-white">
                                <!-- Populated by JS -->
                            </select>
                        </div>

                        <!-- Live Conflict Alert Box -->
                        <div id="conflict-alert" class="hidden rounded-xl p-3.5 text-sm flex items-start gap-2.5"></div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Keperluan Peminjaman *</label>
                            <textarea id="input-keperluan" required rows="3" placeholder="Misal: Kelas pengganti pertemuan ke-5 / Presentasi Tugas Besar" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none"></textarea>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit" id="btn-submit-pengajuan" class="bg-orange-600 hover:bg-orange-700 text-white px-6 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-all flex items-center gap-2">
                                <i data-lucide="send" class="w-4 h-4"></i> Kirim Pengajuan
                            </button>
                        </div>
                    </form>

                    <!-- Smart Recommendation Panel -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm h-fit">
                        <h3 class="font-bold text-slate-900 mb-1 flex items-center gap-2">
                            <i data-lucide="lightbulb" class="w-4 h-4 text-amber-500"></i> Rekomendasi Cerdas
                        </h3>
                        <p class="text-xs text-slate-500 mb-4">Ruangan yang muat & tidak bentrok pada jam yang dipilih:</p>
                        <div id="rekomendasi-list" class="space-y-2.5">
                            <!-- Populated by JS -->
                        </div>
                    </div>
                </div>
            </section>

            <!-- VIEW: DAFTAR PENGAJUAN -->
            <section id="view-pengajuan" class="hidden space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900">Daftar Pengajuan Peminjaman</h2>
                        <p class="text-sm text-slate-500" id="pengajuan-subtitle">Kelola dan pantau status verifikasi ruangan.</p>
                    </div>
                    <select id="filter-status-pengajuan" onchange="renderPengajuanList()" class="px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white outline-none">
                        <option value="ALL">Semua Status</option>
                        <option value="MENUNGGU_DOSEN">Menunggu Dosen</option>
                        <option value="MENUNGGU_ADMIN">Menunggu Admin</option>
                        <option value="DISETUJUI">Disetujui</option>
                        <option value="DITOLAK">Ditolak</option>
                    </select>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase tracking-wider">
                                    <th class="py-3.5 px-4">Kode & Pemohon</th>
                                    <th class="py-3.5 px-4">Ruangan & MK</th>
                                    <th class="py-3.5 px-4">Jadwal</th>
                                    <th class="py-3.5 px-4">Status</th>
                                    <th class="py-3.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="table-pengajuan-body" class="divide-y divide-slate-200 text-sm">
                                <!-- Populated by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- VIEW: KALENDER JADWAL -->
            <section id="view-kalender" class="hidden space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900">Kalender Ketersediaan Ruangan</h2>
                        <p class="text-sm text-slate-500">Lihat ketersediaan ruang kelas per bulan dan detail jadwal pada tanggal terpilih.</p>
                    </div>
                    <div class="flex items-center gap-2 bg-white border border-slate-200 rounded-xl p-1.5 shadow-sm">
                        <button onclick="changeCalendarMonth(-1)" class="p-2 hover:bg-slate-100 rounded-lg text-slate-600 transition-colors" title="Bulan Sebelumnya">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <span id="cal-month-label" class="text-sm font-bold text-slate-900 min-w-[140px] text-center">Desember 2026</span>
                        <button onclick="changeCalendarMonth(1)" class="p-2 hover:bg-slate-100 rounded-lg text-slate-600 transition-colors" title="Bulan Berikutnya">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- Kalender Bulanan -->
                <div class="calendar-scroll bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
                    <div class="grid grid-cols-7 bg-slate-50 border-b border-slate-200 text-center text-xs font-bold text-slate-600">
                        <div class="py-3">Sen</div>
                        <div class="py-3">Sel</div>
                        <div class="py-3">Rab</div>
                        <div class="py-3">Kam</div>
                        <div class="py-3">Jum</div>
                        <div class="py-3 text-rose-600">Sab</div>
                        <div class="py-3 text-rose-600">Min</div>
                    </div>
                    <div id="kalender-days-grid" class="calendar-days-grid grid grid-cols-7 divide-x divide-y divide-slate-100">
                        <!-- Rendered via JS -->
                    </div>
                </div>

                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-rose-100 border border-rose-300 inline-block"></span> Tanggal Merah (Sabtu, Minggu & Libur Nasional)</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-orange-100 border border-orange-300 inline-block"></span> Ada Jadwal Aktif</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded ring-2 ring-orange-500 inline-block"></span> Tanggal Dipilih</span>
                </div>

                <!-- Detail Ketersediaan Ruangan pada Tanggal Terpilih -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-slate-900">Detail Ketersediaan: <span id="cal-selected-label" class="text-orange-600"></span></h3>
                        <input type="hidden" id="filter-kal-tanggal">
                    </div>
                    <div id="kalender-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <!-- Populated by JS -->
                    </div>
                </div>
            </section>

            <!-- VIEW: RIWAYAT AKTIVITAS -->
            <section id="view-riwayat" class="hidden space-y-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">Riwayat Aktivitas</h2>
                    <p class="text-sm text-slate-500">Log kronologis pengajuan, verifikasi, persetujuan, dan perubahan jadwal.</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <div id="riwayat-list" class="border-l-2 border-orange-200 pl-5 space-y-5 ml-2">
                        <!-- Rendered via JS -->
                    </div>
                </div>
            </section>

            <!-- VIEW: ADMIN - KELOLA PENGGUNA (CRUD) -->
            <section id="view-admin-users" class="hidden space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900">Kelola Pengguna & Role</h2>
                        <p class="text-sm text-slate-500">Kelola identitas mahasiswa, dosen, dan admin serta penugasan mata kuliah dosen.</p>
                    </div>
                    <button type="button" onclick="openUserModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-sm font-bold shadow-sm shadow-orange-600/20 transition">
                        <i data-lucide="user-plus" class="w-4 h-4"></i><span>Tambah Pengguna</span>
                    </button>
                </div>
                <div class="flex flex-wrap gap-2" id="admin-user-filters">
                    <button type="button" onclick="setAdminUserFilter('all')" data-user-filter="all" class="px-4 py-2 rounded-xl text-xs font-bold bg-orange-600 text-white">Semua Akun</button>
                    <button type="button" onclick="setAdminUserFilter('komti')" data-user-filter="komti" class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-slate-600 border border-slate-200">Mahasiswa</button>
                    <button type="button" onclick="setAdminUserFilter('dosen')" data-user-filter="dosen" class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-slate-600 border border-slate-200">Dosen</button>
                    <button type="button" onclick="setAdminUserFilter('admin')" data-user-filter="admin" class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-slate-600 border border-slate-200">Admin</button>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-orange-100 bg-orange-50/60 px-4 py-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-orange-600 shadow-sm"><i data-lucide="users" class="w-4 h-4"></i></span>
                        <div><p class="text-sm font-bold text-slate-800">Daftar akun pengguna</p><p class="text-xs text-slate-500">Pilih kategori untuk melihat dan mengelola akun.</p></div>
                    </div>
                    <span id="admin-user-count" class="text-xs font-bold text-orange-800 bg-white border border-orange-100 rounded-full px-3 py-1.5">0 pengguna</span>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                                    <th class="py-3 px-4">Nama</th>
                                    <th class="py-3 px-4">Identitas Akademik</th>
                                    <th class="py-3 px-4">Email</th>
                                    <th class="py-3 px-4">Role</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="table-admin-users" class="divide-y divide-slate-200"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- VIEW: ADMIN - KELOLA RUANGAN (CRUD) -->
            <section id="view-admin-ruangan" class="hidden space-y-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">Kelola Ruangan & Fasilitas</h2>
                    <p class="text-sm text-slate-500">Manajemen master data ruang kelas di lingkungan kampus.</p>
                </div>
                <form onsubmit="handleAddRuangan(event)" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Ruang *</label>
                        <input type="text" id="crud-r-kode" required placeholder="R.401" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Ruangan *</label>
                        <input type="text" id="crud-r-nama" required placeholder="Ruang Kelas 401" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Gedung & Kapasitas *</label>
                        <div class="flex gap-2">
                            <input type="text" id="crud-r-gedung" required placeholder="Gd. A" class="w-1/2 px-2 py-2 text-sm border border-slate-300 rounded-xl outline-none">
                            <input type="number" id="crud-r-kap" required min="1" placeholder="40" class="w-1/2 px-2 py-2 text-sm border border-slate-300 rounded-xl outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Fasilitas (koma) *</label>
                        <input type="text" id="crud-r-fas" required placeholder="AC, Proyektor" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div class="flex gap-2">
                        <button id="btn-save-room" type="submit" class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-xl text-sm font-semibold shadow-sm transition-all">Tambah Ruangan</button>
                        <button id="btn-cancel-room-edit" type="button" onclick="cancelEditRoom()" class="hidden bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-2 rounded-xl text-sm font-semibold">Batal</button>
                    </div>
                </form>
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                                    <th class="py-3 px-4">Kode & Nama</th>
                                    <th class="py-3 px-4">Gedung</th>
                                    <th class="py-3 px-4">Kapasitas</th>
                                    <th class="py-3 px-4">Fasilitas</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="table-admin-ruangan" class="divide-y divide-slate-200"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- VIEW: ADMIN - KELOLA MATA KULIAH (CRUD) -->
            <section id="view-admin-mk" class="hidden space-y-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">Kelola Mata Kuliah</h2>
                    <p class="text-sm text-slate-500">Tambah, ubah, dan hapus daftar mata kuliah beserta dosen pengampunya.</p>
                </div>
                <form onsubmit="handleAddMK(event)" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Kelas/MK *</label>
                        <input type="text" id="crud-mk-kode" required placeholder="IF310" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Mata Kuliah *</label>
                        <input type="text" id="crud-mk-nama" required placeholder="Kecerdasan Buatan" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Dosen Pengampu</label>
                        <input type="text" id="crud-mk-dosen" placeholder="Diatur melalui Kelola Pengguna" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Semester</label>
                        <input type="text" id="crud-mk-semester" placeholder="Mis. 5 / Ganjil 2026/2027" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div class="flex gap-2">
                        <button id="btn-save-course" type="submit" class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-xl text-sm font-semibold shadow-sm transition-all">Tambah MK</button>
                        <button id="btn-cancel-course-edit" type="button" onclick="cancelEditCourse()" class="hidden bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-2 rounded-xl text-sm font-semibold">Batal</button>
                    </div>
                </form>
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                                    <th class="py-3 px-4">Kode</th>
                                    <th class="py-3 px-4">Mata Kuliah</th>
                                    <th class="py-3 px-4">Dosen Pengampu</th>
                                    <th class="py-3 px-4">Semester</th>
                                    <th class="py-3 px-4">Jadwal Default</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="table-admin-mk" class="divide-y divide-slate-200"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- VIEW: ADMIN - PENGATURAN AKADEMIK -->
            <section id="view-admin-akademik" class="hidden space-y-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">Pengaturan Akademik</h2>
                    <p class="text-sm text-slate-500">Admin menentukan periode aktif dan daftar mata kuliah yang dimiliki setiap Komti.</p>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
                    <div class="xl:col-span-1 rounded-2xl border border-orange-100 bg-orange-50/60 p-5">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-orange-600"><i data-lucide="calendar-check" class="w-4 h-4"></i></span>
                            <div>
                                <p class="text-sm font-bold text-slate-800">Periode Akademik Aktif</p>
                                <p class="text-xs text-slate-500">Digunakan oleh seluruh akun</p>
                            </div>
                        </div>
                        <div id="academic-active-summary" class="rounded-xl border border-orange-100 bg-white p-4">
                            <p class="text-sm text-slate-500">Belum ada periode akademik aktif.</p>
                        </div>
                    </div>

                    <form id="form-academic-period" onsubmit="saveAcademicPeriod(event)" class="xl:col-span-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                        <div>
                            <h3 class="font-bold text-slate-900">Atur Semester Berjalan</h3>
                            <p class="mt-1 text-xs text-slate-500">Mengaktifkan periode baru akan menggantikan periode aktif sebelumnya. Penugasan periode lama tetap tersimpan.</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="academic-year" class="mb-1.5 block text-xs font-semibold text-slate-700">Tahun Akademik *</label>
                                <input id="academic-year" type="text" required maxlength="20" pattern="[0-9]{4}/[0-9]{4}" placeholder="2026/2027" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-orange-500">
                            </div>
                            <div>
                                <label for="academic-term" class="mb-1.5 block text-xs font-semibold text-slate-700">Semester Akademik *</label>
                                <select id="academic-term" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-orange-500">
                                    <option value="Ganjil">Ganjil</option>
                                    <option value="Genap">Genap</option>
                                </select>
                            </div>
                            <div>
                                <label for="academic-start-date" class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal Mulai</label>
                                <input id="academic-start-date" type="date" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-orange-500">
                            </div>
                            <div>
                                <label for="academic-end-date" class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal Selesai</label>
                                <input id="academic-end-date" type="date" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-orange-500">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700">
                                <i data-lucide="calendar-check" class="h-4 w-4"></i> Simpan & Aktifkan Periode
                            </button>
                        </div>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                    <div class="flex flex-col gap-1">
                        <h3 class="font-bold text-slate-900">Penugasan Mata Kuliah untuk Komti</h3>
                        <p class="text-xs text-slate-500">Pilih akun Komti, lalu tentukan mata kuliah yang menjadi daftar kelasnya pada periode aktif. Hanya mata kuliah dengan dosen pengampu aktif yang dapat dipilih.</p>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                        <div>
                            <label for="academic-komti-select" class="mb-1.5 block text-xs font-semibold text-slate-700">Akun Mahasiswa / Komti *</label>
                            <select id="academic-komti-select" onchange="onAcademicKomtiChange()" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-orange-500">
                                <option value="">Pilih akun Komti</option>
                            </select>
                        </div>
                        <div class="lg:col-span-2">
                            <label for="academic-course-search" class="mb-1.5 block text-xs font-semibold text-slate-700">Cari Mata Kuliah</label>
                            <input id="academic-course-search" type="search" oninput="filterAcademicCourseOptions()" placeholder="Cari kode atau nama mata kuliah..." class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-orange-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 xl:grid-cols-5 gap-4">
                        <div class="xl:col-span-3">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <p class="text-xs font-bold text-slate-700">Daftar Mata Kuliah</p>
                                <span id="academic-course-option-count" class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600">0 tersedia</span>
                            </div>
                            <div id="academic-course-options" class="max-h-80 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                                <p class="py-6 text-center text-xs text-slate-500">Pilih periode akademik dan akun Komti terlebih dahulu.</p>
                            </div>
                        </div>
                        <div class="xl:col-span-2 rounded-xl border border-violet-100 bg-violet-50/50 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold text-violet-950">Mata Kuliah Terpilih</p>
                                <span id="academic-selected-count" class="rounded-full bg-white px-2.5 py-1 text-[10px] font-bold text-violet-700">0 dipilih</span>
                            </div>
                            <div id="academic-selected-courses" class="mt-3 max-h-64 space-y-2 overflow-y-auto">
                                <p class="text-xs text-slate-500">Belum ada mata kuliah dipilih.</p>
                            </div>
                            <button id="btn-save-komti-courses" type="button" onclick="saveKomtiCourseAssignments()" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-violet-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-violet-700 disabled:cursor-not-allowed disabled:opacity-50">
                                <i data-lucide="save" class="h-4 w-4"></i> Simpan Penugasan Komti
                            </button>
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="font-bold text-slate-900">Ringkasan Penugasan Periode Aktif</h3>
                        <p class="mt-1 text-xs text-slate-500">Daftar mata kuliah yang telah ditetapkan admin untuk masing-masing Komti.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[620px] border-collapse text-left text-sm">
                            <thead><tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-600"><th class="px-4 py-3">Mahasiswa / Komti</th><th class="px-4 py-3">NPM</th><th class="px-4 py-3">Mata Kuliah</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
                            <tbody id="table-academic-assignments" class="divide-y divide-slate-200">
                                <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada penugasan.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- VIEW: ADMIN - LAPORAN PEMINJAMAN -->
            <section id="view-admin-laporan" class="hidden space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900">Laporan Peminjaman Ruangan</h2>
                        <p class="text-sm text-slate-500">Rekapitulasi seluruh aktivitas reservasi ruang kelas.</p>
                    </div>
                    <button onclick="window.print()" class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm inline-flex items-center gap-2 no-print">
                        <i data-lucide="printer" class="w-4 h-4"></i> Cetak Laporan
                    </button>
                </div>
                <div id="laporan-summary" class="grid grid-cols-2 lg:grid-cols-4 gap-4"></div>
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                                    <th class="py-3 px-4">Kode</th>
                                    <th class="py-3 px-4">Pemohon</th>
                                    <th class="py-3 px-4">Ruangan & MK</th>
                                    <th class="py-3 px-4">Jadwal</th>
                                    <th class="py-3 px-4">Status</th>
                                </tr>
                            </thead>
                            <tbody id="table-admin-laporan" class="divide-y divide-slate-200"></tbody>
                        </table>
                    </div>
                </div>
            </section>

        </main>
    </div>
    </div> <!-- End #app-container -->

    <!-- Notification Slide-over / Dropdown Modal -->
    <div id="notif-panel" class="hidden fixed inset-0 z-50 flex justify-end bg-slate-900/20 backdrop-blur-[1px]" onclick="if(event.target===this) toggleNotifications()">
        <div class="w-full max-w-sm bg-white h-full shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="p-4 border-b border-slate-200 flex justify-between items-center">
                <h3 class="font-bold text-slate-900 flex items-center gap-2"><i data-lucide="bell" class="w-4 h-4"></i> Notifikasi</h3>
                <button onclick="toggleNotifications()" class="p-1 text-slate-500 hover:bg-slate-100 rounded-lg"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div id="notif-list" class="flex-1 overflow-y-auto p-4 space-y-3">
                <!-- Populated by JS -->
            </div>
            <div class="p-3 border-t border-slate-200">
                <button onclick="markAllNotifRead()" class="w-full py-2 text-xs font-semibold text-orange-600 hover:bg-orange-50 rounded-xl transition-colors">Tandai Semua Dibaca</button>
            </div>
        </div>
    </div>

    <!-- Modal: Tambah / Edit Pengguna -->
    <div id="modal-user" class="hidden fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/55 backdrop-blur-sm p-3 sm:p-5" onclick="if(event.target===this) closeUserModal()">
        <div class="w-full max-w-4xl max-h-[94vh] flex flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 bg-gradient-to-r from-orange-50 via-white to-amber-50 px-5 py-4 sm:px-7">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-orange-100 text-orange-700"><i data-lucide="user-round-plus" class="w-5 h-5"></i></span>
                    <div><p class="text-[10px] font-extrabold uppercase tracking-[.18em] text-orange-700">Administrasi CLASS</p><h3 id="user-modal-title" class="mt-0.5 text-xl font-extrabold text-slate-900">Tambah Pengguna</h3><p id="user-modal-subtitle" class="mt-1 text-xs text-slate-500">Lengkapi identitas akun sebelum menyimpannya.</p></div>
                </div>
                <button type="button" onclick="closeUserModal()" aria-label="Tutup" class="rounded-xl p-2 text-slate-400 transition hover:bg-white hover:text-slate-700"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>
            <form id="form-user" onsubmit="handleAddUser(event)" class="flex min-h-0 flex-1 flex-col">
                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-7">
                    <div id="user-modal-error" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700"></div>
                    <section class="space-y-3">
                        <div class="flex items-center gap-2"><span class="h-6 w-1 rounded-full bg-orange-500"></span><h4 class="text-sm font-extrabold text-slate-800">Informasi Akun</h4><span class="text-[10px] text-slate-400">Wajib diisi kecuali jika ditandai opsional</span></div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="crud-user-name" class="mb-1.5 block text-xs font-bold text-slate-700">Nama Lengkap <span class="text-rose-500">*</span></label>
                                <input type="text" id="crud-user-name" required maxlength="255" autocomplete="name" placeholder="Masukkan nama lengkap" class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-400 focus:ring-4 focus:ring-orange-100">
                            </div>
                            <div>
                                <label for="crud-user-role" class="mb-1.5 block text-xs font-bold text-slate-700">Jenis Akun / Role <span class="text-rose-500">*</span></label>
                                <select id="crud-user-role" onchange="onUserRoleChange()" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-400 focus:ring-4 focus:ring-orange-100">
                                    <option value="komti">Mahasiswa (Komti)</option><option value="dosen">Dosen Pengampu</option><option value="admin">Admin Ruangan</option>
                                </select>
                            </div>
                            <div>
                                <label for="crud-user-email" class="mb-1.5 block text-xs font-bold text-slate-700">Email <span class="text-rose-500">*</span></label>
                                <input type="email" id="crud-user-email" required maxlength="255" autocomplete="email" placeholder="nama@kampus.ac.id" class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-400 focus:ring-4 focus:ring-orange-100">
                            </div>
                            <div id="user-student-fields" class="hidden sm:col-span-2 grid grid-cols-1 gap-4 rounded-2xl border border-sky-100 bg-sky-50/60 p-4 sm:grid-cols-2">
                                <div class="sm:col-span-2"><p class="text-xs font-extrabold text-sky-900">Identitas Mahasiswa</p><p class="mt-0.5 text-[11px] text-sky-700">NPM disimpan pada data akun mahasiswa.</p></div>
                                <div class="sm:col-span-2"><label for="crud-user-npm" class="mb-1.5 block text-xs font-bold text-slate-700">NPM <span class="text-rose-500">*</span></label><input type="text" id="crud-user-npm" maxlength="50" autocomplete="off" placeholder="Contoh: G1A023077" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none focus:border-sky-400 focus:ring-4 focus:ring-sky-100"></div>
                            </div>
                            <div id="user-lecturer-fields" class="hidden sm:col-span-2 rounded-2xl border border-violet-100 bg-violet-50/60 p-4">
                                <p class="text-xs font-extrabold text-violet-900">Identitas Dosen</p><p class="mt-0.5 text-[11px] text-violet-700">NIP/NIDN dapat diisi sebagai identitas login tambahan (opsional).</p>
                                <div class="mt-3 max-w-md"><label for="crud-user-nip" class="mb-1.5 block text-xs font-bold text-slate-700">NIP / NIDN <span class="text-slate-400 font-medium">(opsional)</span></label><input type="text" id="crud-user-nip" maxlength="50" placeholder="Masukkan NIP atau NIDN" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"></div>
                            </div>
                            <div class="sm:col-span-2 grid grid-cols-1 gap-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-2">
                                <div class="sm:col-span-2"><p class="text-xs font-extrabold text-slate-800">Keamanan Akun</p><p id="user-password-hint" class="mt-0.5 text-[11px] text-slate-500">Buat password awal minimal 8 karakter.</p></div>
                                <div><label for="crud-user-password" class="mb-1.5 block text-xs font-bold text-slate-700">Password <span id="user-password-required" class="text-rose-500">*</span></label><input type="password" id="crud-user-password" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none focus:border-orange-400 focus:ring-4 focus:ring-orange-100"></div>
                                <div><label for="crud-user-password-confirmation" class="mb-1.5 block text-xs font-bold text-slate-700">Ulangi Password <span id="user-password-confirmation-required" class="text-rose-500">*</span></label><input type="password" id="crud-user-password-confirmation" minlength="8" autocomplete="new-password" placeholder="Ketik ulang password" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none focus:border-orange-400 focus:ring-4 focus:ring-orange-100"></div>
                            </div>
                        </div>
                    </section>
                    <section id="user-course-assignment" class="hidden space-y-3 rounded-2xl border border-violet-200 bg-gradient-to-br from-violet-50/80 to-white p-4 sm:p-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"><div><div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-xl bg-violet-100 text-violet-700"><i data-lucide="book-open-check" class="h-4 w-4"></i></span><h4 class="text-sm font-extrabold text-violet-950">Mata Kuliah yang Diampu</h4></div><p class="mt-2 text-[11px] leading-relaxed text-slate-600">Cari mata kuliah melalui kolom pencarian, lalu centang pilihan. Daftar pilihan akan tampil di ringkasan sebelum disimpan.</p></div><span id="user-course-count" class="inline-flex w-fit shrink-0 items-center rounded-full border border-violet-200 bg-white px-3 py-1.5 text-[11px] font-extrabold text-violet-800">0 dipilih</span></div>
                        <div class="relative"><i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i><input type="search" id="user-course-search" oninput="filterUserCourses()" placeholder="Cari kode atau nama mata kuliah..." class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-9 pr-3 text-sm outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"></div>
                        <div id="crud-user-course-list" class="max-h-64 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-white p-2"></div>
                        <div class="rounded-xl border border-violet-100 bg-white p-3"><div class="mb-2 flex items-center justify-between gap-2"><p class="text-xs font-extrabold text-slate-800">Daftar Mata Kuliah Terpilih</p><span class="text-[10px] text-slate-400">Periksa sebelum submit</span></div><div id="user-selected-course-list" class="max-h-28 space-y-1.5 overflow-y-auto"><p class="text-xs text-slate-400">Belum ada mata kuliah dipilih.</p></div></div>
                    </section>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <p class="text-[11px] text-slate-400">Pastikan data benar sebelum menyimpan ke database.</p>
                    <div class="flex justify-end gap-2"><button type="button" onclick="closeUserModal()" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</button><button id="btn-save-user" type="submit" class="inline-flex items-center gap-2 rounded-xl bg-orange-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-700 disabled:cursor-not-allowed disabled:opacity-60"><i data-lucide="check" class="h-4 w-4"></i><span>Simpan Pengguna</span></button></div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Detail Dosen dan Mata Kuliah yang Diampu -->
    <div id="modal-lecturer-detail" class="hidden fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/55 backdrop-blur-sm p-3 sm:p-5" onclick="if(event.target===this) closeLecturerDetail()">
        <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-[.18em] text-violet-700">Administrasi CLASS</p>
                    <h3 class="mt-1 text-xl font-extrabold text-slate-900">Detail Dosen</h3>
                    <p class="mt-1 text-xs text-slate-500">Informasi akun dan daftar mata kuliah yang diampu.</p>
                </div>
                <button type="button" onclick="closeLecturerDetail()" aria-label="Tutup" class="rounded-xl p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>
            <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-5 sm:p-6">
                <div id="lecturer-detail-profile" class="rounded-2xl border border-slate-200 bg-slate-50 p-4"></div>
                <section>
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h4 class="text-sm font-extrabold text-slate-800">Mata Kuliah yang Diampu</h4>
                        <span id="lecturer-detail-course-count" class="rounded-full bg-violet-50 px-3 py-1 text-[11px] font-bold text-violet-700">0 mata kuliah</span>
                    </div>
                    <div id="lecturer-detail-courses" class="max-h-80 space-y-2 overflow-y-auto"></div>
                </section>
            </div>
            <div class="flex justify-end border-t border-slate-100 bg-white px-5 py-4 sm:px-6">
                <button type="button" onclick="closeLecturerDetail()" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Modal: Tolak Pengajuan (Alasan) -->
    <div id="modal-tolak" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[1px] p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200">
            <h3 class="text-lg font-bold text-slate-900 mb-1">Alasan Penolakan</h3>
            <p class="text-xs text-slate-500 mb-4">Wajib memberikan catatan alasan agar pemohon mengetahui penyebab penolakan.</p>
            <textarea id="input-alasan-tolak" rows="3" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-rose-500 outline-none mb-4" placeholder="Tuliskan alasan penolakan..."></textarea>
            <div class="flex justify-end gap-2">
                <button onclick="closeModal('modal-tolak')" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                <button onclick="confirmReject()" class="px-4 py-2 text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl">Tolak Pengajuan</button>
            </div>
        </div>
    </div>

    <!-- Modal: Permohonan Pergantian Jadwal (Reschedule) -->
    <div id="modal-reschedule" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[1px] p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200">
            <h3 class="text-lg font-bold text-slate-900 mb-1">Permohonan Ganti Jadwal</h3>
            <p class="text-xs text-slate-500 mb-4">Pilih perubahan jadwal rutin setiap minggu atau hanya untuk satu pertemuan tertentu.</p>
            <form onsubmit="submitReschedule(event)" class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Perubahan *</label>
                    <select id="res-tipe-perubahan" onchange="updateRescheduleScope()" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white focus:ring-2 focus:ring-orange-500 outline-none">
                        <option value="weekly">Ubah jadwal rutin (setiap minggu)</option>
                        <option value="single">Ubah satu pertemuan saja</option>
                    </select>
                </div>
                <div id="res-weekly-fields" class="hidden">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Hari Baru untuk Jadwal Rutin *</label>
                    <select id="res-hari-baru" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white focus:ring-2 focus:ring-orange-500 outline-none">
                        <option value="1">Senin</option><option value="2">Selasa</option><option value="3">Rabu</option><option value="4">Kamis</option><option value="5">Jumat</option><option value="6">Sabtu</option><option value="7">Minggu</option>
                    </select>
                    <p class="text-[11px] text-slate-500 mt-1">Perubahan berlaku untuk jadwal rutin setiap minggu setelah disetujui.</p>
                </div>
                <div id="res-single-date-fields">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Minggu yang Ingin Diubah *</label>
                    <select id="res-minggu-opsi" required onchange="onChangeRescheduleWeek()" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none bg-white">
                        <option value="0">Minggu Ini</option>
                        <option value="1">1 Minggu Ke Depan</option>
                        <option value="2">2 Minggu Ke Depan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Jadwal Default (Asal)</label>
                    <input type="date" id="res-tgl-lama" readonly class="w-full px-3 py-2 text-sm bg-slate-100 border border-slate-200 rounded-xl text-slate-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Menjadi Tanggal Baru *</label>
                    <input type="date" id="res-tgl-baru" required class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none">
                </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Mulai Baru *</label>
                        <input type="time" id="res-mulai-baru" required class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Selesai Baru *</label>
                        <input type="time" id="res-selesai-baru" required class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ruangan Baru *</label>
                    <select id="res-ruangan-baru" required class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none bg-white"></select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Pergantian *</label>
                    <textarea id="res-alasan" required rows="2" placeholder="Misal: Dosen berhalangan hadir di jadwal awal" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modal-reschedule')" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                    <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-orange-600 hover:bg-orange-700 rounded-xl">Ajukan Ganti Jadwal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Bukti Peminjaman Digital -->
    <div id="modal-bukti" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
        <div id="modal-bukti-content" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
            <div class="flex justify-between items-start border-b border-slate-200 pb-4 mb-4">
                <div>
                    <h3 class="text-xl font-bold text-orange-600">CLASS</h3>
                    <p class="text-xs text-slate-500">Bukti Resmi Peminjaman Ruang Kelas Digital</p>
                </div>
                <span class="px-3 py-1 bg-emerald-100 text-emerald-800 text-xs font-bold rounded-full border border-emerald-200">DISETUJUI</span>
            </div>
            
            <div id="bukti-details" class="space-y-3 text-sm mb-6">
                <!-- Populated by JS -->
            </div>

            <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 flex items-center justify-between mb-6">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase">Kode Verifikasi</p>
                    <p class="font-mono font-bold text-slate-900 text-lg" id="bukti-kode">-</p>
                    <p class="text-[10px] text-slate-500 mt-0.5">Tunjukkan bukti ini kepada petugas/satpam gedung.</p>
                </div>
                <!-- Mock SVG QR Code -->
                <div class="w-16 h-16 bg-white p-1.5 border border-slate-300 rounded-lg flex items-center justify-center">
                    <svg viewBox="0 0 24 24" class="w-full h-full text-slate-800" fill="currentColor">
                        <path d="M3 3h6v6H3V3zm2 2v2h2V5H5zm8-2h6v6h-6V3zm2 2v2h2V5h-2zM3 13h6v6H3v-6zm2 2v2h2v-2H5zm13-2h1v1h-1v-1zm-3 0h1v2h-1v-2zm2 2h2v1h-2v-1zm-2 2h1v2h-1v-2zm2 1h1v1h-1v-1zm2-3h1v4h-1v-4zm-4-4h1v1h-1v-1z"/>
                    </svg>
                </div>
            </div>

            <div class="flex justify-end gap-2 no-print">
                <button onclick="closeModal('modal-bukti')" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Tutup</button>
                <button onclick="window.print()" class="px-4 py-2 text-sm font-semibold text-white bg-orange-600 hover:bg-orange-700 rounded-xl flex items-center gap-1.5">
                    <i data-lucide="printer" class="w-4 h-4"></i> Cetak / Simpan PDF
                </button>
            </div>
        </div>
    </div>

    <!-- Custom Toast Notification -->
    <div id="toast" class="fixed bottom-5 right-5 z-50 transform translate-y-20 opacity-0 transition-all duration-300 bg-slate-900 text-white px-4 py-3 rounded-xl shadow-lg text-sm font-medium flex items-center gap-2">
        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-400"></i>
        <span id="toast-msg">Berhasil!</span>
    </div>

    <script>
        const todayStr = new Date().toISOString().split('T')[0];

        const users = {
            komti: { id: 1, name: 'Budi Santoso', role: 'komti', username: 'komti@kampus.ac.id', label: 'Mahasiswa (Komti)', avatar: 'B' },
            dosen: { id: 2, name: 'Dr. Hendra Wijaya', role: 'dosen', username: 'dosen@kampus.ac.id', label: 'Dosen Pengampu', avatar: 'H' },
            admin: { id: 3, name: 'Rizky Pratama', role: 'admin', username: 'admin@kampus.ac.id', label: 'Admin Ruangan', avatar: 'R' }
        };

        let ruangans = [
            { id: 1, kode: 'R.301', nama: 'Ruang Kelas 301', gedung: 'Gedung A', kapasitas: 40, fasilitas: ['Proyektor', 'AC', 'Whiteboard'] },
            { id: 2, kode: 'R.302', nama: 'Ruang Kelas 302', gedung: 'Gedung A', kapasitas: 30, fasilitas: ['Proyektor', 'AC'] },
            { id: 3, kode: 'LAB-1', nama: 'Lab Pemrograman 1', gedung: 'Gedung B', kapasitas: 35, fasilitas: ['PC', 'Proyektor', 'AC'] },
            { id: 4, kode: 'AUD-1', nama: 'Auditorium Mini', gedung: 'Gedung C', kapasitas: 100, fasilitas: ['Proyektor', 'AC', 'Sound System'] },
            { id: 5, kode: 'R.204', nama: 'Ruang Diskusi 204', gedung: 'Gedung A', kapasitas: 20, fasilitas: ['AC', 'Whiteboard'] }
        ];

        let mataKuliahs = [
            { id: 1, kode: 'IF301', nama: 'Pemrograman Berbasis Kerangka Kerja', dosen: 'Dr. Hendra Wijaya', jadwal: '' },
            { id: 2, kode: 'IF302', nama: 'Basis Data Lanjut', dosen: 'Dr. Hendra Wijaya', jadwal: '' },
            { id: 3, kode: 'IF305', nama: 'Rekayasa Perangkat Lunak', dosen: 'Ibu Rina Kartika, M.Kom', jadwal: '' }
        ];

        let pengajuans = [], notifications = [], riwayats = [], extraUsers = [];
        let activeAcademicPeriod = null, komtiAssignments = [];
        let academicSelectedCourseIds = [], academicCourseSearch = '';
        let currentRole = 'komti', currentView = 'dashboard', rejectTargetId = null, rescheduleTargetId = null;
        let calYear = new Date().getFullYear(), calMonth = new Date().getMonth();

        const hariLiburNasional = {
            '01-01': 'Tahun Baru', '03-29': 'Wafat Isa Al Masih', '05-01': 'Hari Buruh',
            '06-01': 'Hari Lahir Pancasila', '08-17': 'HUT RI', '12-25': 'Hari Natal'
        };
        const namaBulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        const namaHariMap = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];

        let authenticatedUser = null;
        let editingUserId = null, editingRoomId = null, editingCourseId = null;
        let adminUserFilter = 'all';
        let pendingCourseNavigation = null;

        window.onload = async () => {
            if (localStorage.getItem('class_alt_theme') === 'dark') {
                document.documentElement.classList.add('dark');
                updateThemeIcons(true);
            }
            document.getElementById('filter-kal-tanggal').value = todayStr;
            populateSelects();
            lucide.createIcons();
            await bootstrapSession();
        };

        function toggleDarkMode() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('class_alt_theme', isDark ? 'dark' : 'light');
            updateThemeIcons(isDark);
        }
        function updateThemeIcons(isDark) {
            document.querySelectorAll('.dark-icon-moon').forEach(el => el.classList.toggle('hidden', isDark));
            document.querySelectorAll('.dark-icon-sun').forEach(el => el.classList.toggle('hidden', !isDark));
        }

        function updateCsrfToken(token) {
            if (!token) return;
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) csrfMeta.content = token;
        }

        async function apiRequest(url, method = 'GET', payload = null) {
            const options = {
                method,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            };
            if (method !== 'GET' && method !== 'HEAD') {
                options.headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
            }
            if (payload !== null) {
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(payload);
            }

            const response = await fetch(url, options);
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const validationMessage = Object.values(data.errors || {}).flat()[0];
                throw new Error(validationMessage || data.message || `Permintaan gagal (${response.status}).`);
            }
            return data;
        }

        async function bootstrapSession() {
            try {
                const response = await fetch('/api/session', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                if (!response.ok) return;
                const data = await response.json();
                await activateAuthenticatedSession(data, false);
            } catch (error) {
                console.error('Pemulihan sesi CLASS gagal:', error);
            }
        }

        async function activateAuthenticatedSession(data, showWelcome = true) {
            authenticatedUser = data.user;
            updateCsrfToken(data.csrf_token);
            const role = data.role || data.user.role;
            await loadClassState();
            document.getElementById('login-screen').classList.add('hidden');
            document.getElementById('app-container').classList.remove('hidden');
            switchRole(role);
            navigate('dashboard');
            if (showWelcome) showToast(`Halo, ${data.user.name}!`);
        }

        async function handleLogin(e) {
            e.preventDefault();
            const identifier = document.getElementById('login-username').value.trim();
            const password = document.getElementById('login-password').value;
            const errorBox = document.getElementById('login-error');
            const errorText = errorBox.querySelector('span');
            const submitButton = e.submitter || e.target.querySelector('button[type="submit"]');
            if (submitButton) submitButton.disabled = true;

            try {
                const data = await apiRequest('/login', 'POST', { identifier, password });
                await activateAuthenticatedSession(data, true);
                errorBox.classList.add('hidden');
                document.getElementById('login-password').value = '';
            } catch (error) {
                errorText.textContent = error.message || 'Email/NIM/NIP atau password tidak sesuai.';
                errorBox.classList.remove('hidden');
                console.error('Login CLASS gagal:', error);
                lucide.createIcons();
            } finally {
                if (submitButton) submitButton.disabled = false;
            }
        }

        async function logout() {
            try {
                await apiRequest('/logout', 'POST');
                authenticatedUser = null;
                window.location.replace('/');
            } catch (error) {
                console.error('Logout CLASS gagal:', error);
                showToast(error.message || 'Logout gagal. Silakan coba kembali.');
            }
        }

        async function loadClassState() {
            const state = await apiRequest('/api/class-state');
            ruangans = state.ruangans || [];
            mataKuliahs = state.mataKuliahs || [];
            pengajuans = state.pengajuans || [];
            notifications = state.notifications || [];
            riwayats = state.riwayats || [];
            extraUsers = state.extraUsers || [];
            activeAcademicPeriod = state.academicPeriod || null;
            komtiAssignments = state.komtiAssignments || [];
            populateSelects();
            if (currentView === 'admin-users' && document.getElementById('crud-user-role').value === 'dosen') {
                const selectedCourseIds = getSelectedUserCourseIds();
                syncUserCourseAssignment(selectedCourseIds);
            }
            renderNotifications();
            updateSidebarBadge();
            return state;
        }

        // All persistent mutations now go through dedicated Laravel endpoints.
        async function refreshAfterMutation(view = currentView) {
            await loadClassState();
            refreshCurrentView();
            if (view !== currentView) navigate(view);
        }

        function switchRole(role) {
            role = authenticatedUser?.role || role;
            currentRole = role;
            const labels = { komti: 'Mahasiswa (Komti)', dosen: 'Dosen Pengampu', admin: 'Admin Ruangan' };
            const profile = authenticatedUser || users[role];
            document.getElementById('user-name').textContent = profile.name;
            document.getElementById('user-role-label').textContent = labels[role] || role;
            document.getElementById('user-avatar').textContent = (profile.name || '?').charAt(0).toUpperCase();

            const isAdmin = role === 'admin';
            document.getElementById('nav-ajukan').classList.toggle('hidden', isAdmin);
            document.getElementById('cta-ajukan-dash').classList.toggle('hidden', isAdmin);
            document.getElementById('nav-mata-kuliah').classList.toggle('hidden', isAdmin);
            document.getElementById('admin-nav-group').classList.toggle('hidden', !isAdmin);
            populateSelects();
            updateSidebarBadge();
        }

        function navigate(view) {
            currentView = view;
            const views = ['dashboard','mata-kuliah','ruangan','ajukan','pengajuan','kalender','riwayat','admin-users','admin-ruangan','admin-mk','admin-akademik','admin-laporan'];
            views.forEach(v => {
                const sec = document.getElementById(`view-${v}`);
                const nav = document.getElementById(`nav-${v}`);
                if (sec) sec.classList.toggle('hidden', v !== view);
                if (nav) {
                    // Jangan mengganti className keseluruhan: pertahankan struktur sidebar.
                    // Status aktif cukup diatur melalui satu class agar warna normal/hover konsisten.
                    nav.classList.toggle('is-active', v === view);
                    if (v === view) nav.setAttribute('aria-current', 'page');
                    else nav.removeAttribute('aria-current');
                }
            });
            refreshCurrentView();
            lucide.createIcons();
        }

        function refreshCurrentView() {
            if (currentView === 'dashboard') renderDashboard();
            if (currentView === 'mata-kuliah') renderMataKuliah();
            if (currentView === 'ruangan') renderRuangan();
            if (currentView === 'ajukan') {
                if (currentRole === 'komti') {
                    document.getElementById('komti-step-1').classList.remove('hidden');
                    document.getElementById('ajukan-step-2').classList.add('hidden');
                    document.getElementById('btn-back-step-1').classList.remove('hidden');
                    onKomtiSelectMK();
                } else {
                    document.getElementById('komti-step-1').classList.add('hidden');
                    document.getElementById('ajukan-step-2').classList.remove('hidden');
                    document.getElementById('btn-back-step-1').classList.add('hidden');
                    checkConflictAndRecommend();
                }
            }
            if (currentView === 'pengajuan') renderPengajuanList();
            if (currentView === 'kalender') renderKalender();
            if (currentView === 'riwayat') renderRiwayat();
            if (currentView === 'admin-users') renderAdminUsers();
            if (currentView === 'admin-ruangan') renderAdminRuangan();
            if (currentView === 'admin-mk') renderAdminMK();
            if (currentView === 'admin-akademik') renderAdminAcademic();
            if (currentView === 'admin-laporan') renderAdminLaporan();
            renderNotifications();
        }

        function getCoursesForCurrentUser() {
            if (currentRole === 'dosen') {
                return mataKuliahs.filter(course => Number(course.dosen_id) === Number(authenticatedUser?.id));
            }
            // Daftar Komti sudah dibatasi Laravel berdasarkan penugasan semester aktif.
            return mataKuliahs;
        }

        function populateSelects() {
            const availableCourses = getCoursesForCurrentUser();
            document.getElementById('input-mk').innerHTML = availableCourses.length
                ? availableCourses.map(m => `<option value="${m.id}">${m.kode} - ${m.nama}</option>`).join('')
                : `<option value="" selected disabled>Belum ada mata kuliah yang ditugaskan</option>`;
            document.getElementById('komti-select-mk').innerHTML = mataKuliahs.length
                ? `<option value="">-- Pilih Mata Kuliah --</option>` + mataKuliahs.map(m => `<option value="${m.id}">${m.kode} - ${m.nama}</option>`).join('')
                : `<option value="" selected disabled>Belum ada mata kuliah untuk periode aktif</option>`;
            const komtiHint = document.getElementById('komti-course-empty-hint');
            if (komtiHint) {
                komtiHint.textContent = !activeAcademicPeriod
                    ? 'Admin belum mengaktifkan periode akademik. Hubungi admin untuk pengaturan semester berjalan.'
                    : 'Belum ada mata kuliah yang ditetapkan admin untuk akun Komti pada periode aktif.';
                komtiHint.classList.toggle('hidden', currentRole !== 'komti' || mataKuliahs.length > 0);
            }
            const submitButton = document.getElementById('btn-submit-pengajuan');
            if (submitButton) submitButton.disabled = availableCourses.length === 0;
            document.getElementById('input-ruangan').innerHTML = ruangans.map(r => `<option value="${r.id}">${r.kode} - ${r.nama} (Kap: ${r.kapasitas})</option>`).join('');
        }

        function renderMataKuliah() {
            const isLecturer = currentRole === 'dosen';
            const courses = isLecturer ? getCoursesForCurrentUser() : mataKuliahs;
            document.getElementById('heading-mata-kuliah').textContent = isLecturer ? 'Mata Kuliah yang Diampu' : 'Daftar Mata Kuliah';
            document.getElementById('description-mata-kuliah').textContent = isLecturer
                ? 'Hanya mata kuliah yang ditugaskan admin kepada akun dosen ini beserta jadwal mengajarnya.'
                : `Mata kuliah kelas yang ditetapkan admin pada periode ${activeAcademicPeriod?.display_name || 'yang belum diaktifkan'}.`;

            const semesterSelect = document.getElementById('filter-semester-mk');
            const selectedSemester = semesterSelect.value || 'all';
            const semesters = [...new Set(courses.map(course => (course.semester || 'Belum ditentukan').trim()))].sort((a, b) => a.localeCompare(b, 'id'));
            semesterSelect.innerHTML = `<option value="all">Semua Semester</option>` + semesters.map(semester => `<option value="${semester}">${semester}</option>`).join('');
            semesterSelect.value = semesters.includes(selectedSemester) ? selectedSemester : 'all';

            const visibleCourses = semesterSelect.value === 'all'
                ? courses
                : courses.filter(course => (course.semester || 'Belum ditentukan').trim() === semesterSelect.value);
            const scheduledCount = visibleCourses.filter(course => (course.schedules || []).length > 0).length;
            const pendingCount = visibleCourses.filter(course => course.pending_schedule || (course.schedules || []).some(schedule => schedule.pending_change)).length;
            document.getElementById('mata-kuliah-summary').innerHTML = `
                <div class="bg-white border border-slate-200 rounded-2xl p-4"><p class="text-xs font-semibold text-slate-500">Total Mata Kuliah</p><p class="text-2xl font-extrabold text-slate-900 mt-1">${visibleCourses.length}</p></div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4"><p class="text-xs font-semibold text-slate-500">Sudah Memiliki Jadwal</p><p class="text-2xl font-extrabold text-emerald-600 mt-1">${scheduledCount}</p></div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4"><p class="text-xs font-semibold text-slate-500">Menunggu Proses</p><p class="text-2xl font-extrabold text-amber-600 mt-1">${pendingCount}</p></div>`;

            const grid = document.getElementById('mata-kuliah-grid');
            if (!visibleCourses.length) {
                grid.innerHTML = `<div class="xl:col-span-2 bg-white border border-dashed border-slate-300 rounded-2xl p-8 text-center"><i data-lucide="book-open" class="w-8 h-8 text-slate-300 mx-auto mb-3"></i><p class="font-semibold text-slate-700">${isLecturer ? 'Belum ada mata kuliah yang ditugaskan.' : 'Belum ada mata kuliah yang ditetapkan untuk kelas ini.'}</p><p class="text-sm text-slate-500 mt-1">${isLecturer ? 'Hubungi admin untuk menetapkan mata kuliah yang diampu.' : (activeAcademicPeriod ? 'Hubungi admin agar menetapkan daftar mata kuliah Komti pada periode aktif.' : 'Admin belum mengaktifkan periode akademik. Hubungi admin untuk pengaturan semester berjalan.')}</p></div>`;
                lucide.createIcons();
                return;
            }

            grid.innerHTML = visibleCourses.map(course => {
                const schedules = course.schedules || [];
                const scheduleMarkup = schedules.length
                    ? schedules.map(schedule => `
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50 border border-slate-100 rounded-xl p-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-800">${schedule.hari}, ${schedule.start_time}–${schedule.end_time}</p>
                                <p class="text-xs text-slate-500 mt-1">${schedule.room_code || '-'} · ${schedule.room_name || 'Ruangan belum tersedia'}</p>
                                ${schedule.pending_change ? `<span class="inline-flex mt-2 text-[10px] font-bold text-amber-700 bg-amber-100 px-2 py-1 rounded-full">Perubahan menunggu persetujuan</span>` : ''}
                            </div>
                            <button type="button" onclick="openCourseScheduleFlow('change', ${course.id}, ${schedule.booking_id})" ${schedule.pending_change ? 'disabled' : ''} class="shrink-0 px-3 py-2 text-xs font-bold rounded-lg ${schedule.pending_change ? 'bg-slate-200 text-slate-400 cursor-not-allowed' : 'bg-amber-50 text-amber-700 hover:bg-amber-100'}">Ubah Jadwal Mingguan</button>
                        </div>`).join('')
                    : `<div class="bg-slate-50 border border-dashed border-slate-200 rounded-xl p-4"><p class="text-sm text-slate-500">${course.pending_schedule ? 'Pengajuan jadwal sedang menunggu persetujuan.' : 'Belum ada jadwal perkuliahan yang disetujui.'}</p></div>`;
                const action = !schedules.length && !course.pending_schedule
                    ? `<button type="button" onclick="openCourseScheduleFlow('add', ${course.id})" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-orange-600 hover:bg-orange-700 text-white px-4 py-2.5 rounded-xl text-xs font-bold"><i data-lucide="calendar-plus" class="w-4 h-4"></i> Tambah Jadwal</button>`
                    : '';
                return `
                    <article class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="inline-flex text-[10px] font-extrabold tracking-wide text-orange-700 bg-orange-50 px-2.5 py-1 rounded-lg">${course.kode}</span>
                                <h3 class="font-bold text-slate-900 mt-2">${course.nama}</h3>
                                <p class="text-xs text-slate-500 mt-1">Semester ${course.semester || 'Belum ditentukan'} · Dosen: ${course.dosen || 'Belum ditentukan'}</p>
                            </div>
                            <span class="shrink-0 text-[10px] font-bold px-2.5 py-1 rounded-full ${schedules.length ? 'bg-emerald-50 text-emerald-700' : course.pending_schedule ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500'}">${schedules.length ? 'Terjadwal' : course.pending_schedule ? 'Diproses' : 'Belum ada jadwal'}</span>
                        </div>
                        <div class="space-y-2">${scheduleMarkup}</div>
                        ${action ? `<div class="pt-1">${action}</div>` : ''}
                    </article>`;
            }).join('');
            lucide.createIcons();
        }

        function openCourseScheduleFlow(mode, courseId, bookingId = null) {
            const course = mataKuliahs.find(item => Number(item.id) === Number(courseId));
            if (!course) return showToast('Mata kuliah tidak ditemukan.');
            pendingCourseNavigation = { mode, courseId: Number(courseId), bookingId: bookingId ? Number(bookingId) : null };
            navigate('ajukan');

            if (currentRole === 'komti') {
                document.getElementById('komti-select-mk').value = String(course.id);
                onKomtiSelectMK();
                if (mode === 'add') {
                    proceedToPengajuanForm();
                } else if (bookingId) {
                    openRescheduleModal(bookingId);
                }
            } else if (currentRole === 'dosen') {
                document.getElementById('input-mk').value = String(course.id);
                document.getElementById('ajukan-step-2').classList.remove('hidden');
                if (mode === 'change' && bookingId) openRescheduleModal(bookingId);
                if (mode === 'add') checkConflictAndRecommend();
            }
            document.getElementById('view-ajukan').scrollIntoView({ behavior: 'smooth', block: 'start' });
            pendingCourseNavigation = null;
        }


        function onKomtiSelectMK() {
            const mkId = document.getElementById('komti-select-mk').value;
            const info = document.getElementById('komti-mk-info');
            if (!mkId) return info.classList.add('hidden');
            const mk = mataKuliahs.find(m => m.id == mkId);
            if (!mk) return info.classList.add('hidden');
            const hasApproved = (mk.schedules || []).length > 0;
            const isPending = !!mk.pending_schedule || (mk.schedules || []).some(schedule => schedule.pending_change);
            document.getElementById('info-kode-kelas').textContent = mk.kode;
            document.getElementById('info-jadwal-mk').textContent = mk.jadwal || (isPending ? 'Menunggu persetujuan' : 'Belum ada jadwal');
            document.getElementById('info-dosen-mk').textContent = mk.dosen || '-';
            document.getElementById('btn-komti-ajukan-awal').classList.toggle('hidden', hasApproved || isPending);
            document.getElementById('btn-komti-ubah-jadwal').classList.toggle('hidden', !hasApproved || isPending);
            info.classList.remove('hidden');
            lucide.createIcons();
        }

        function proceedToPengajuanForm() {
            document.getElementById('input-mk').value = document.getElementById('komti-select-mk').value;
            document.getElementById('komti-step-1').classList.add('hidden');
            document.getElementById('ajukan-step-2').classList.remove('hidden');
            checkConflictAndRecommend();
        }
        function backToKomtiStep1() {
            document.getElementById('ajukan-step-2').classList.add('hidden');
            document.getElementById('komti-step-1').classList.remove('hidden');
        }
        function openRescheduleFromMK() {
            const course = mataKuliahs.find(item => Number(item.id) === Number(document.getElementById('komti-select-mk').value));
            const schedule = course?.schedules?.find(item => !item.pending_change);
            if (schedule) openRescheduleModal(schedule.booking_id);
        }

        function isConflict(rId, hari, mulai, selesai) {
            const personalConflict = pengajuans.find(p => p.ruangan_id == rId && p.hari === hari && p.status === 'DISETUJUI' && (mulai < p.jam_selesai && selesai > p.jam_mulai));
            if (personalConflict) return personalConflict;

            // Also check shared approved course schedules, including schedules created by another role.
            for (const course of mataKuliahs) {
                const scheduleConflict = (course.schedules || []).find(schedule =>
                    Number(schedule.room_id) === Number(rId)
                    && schedule.hari === hari
                    && mulai < schedule.end_time
                    && selesai > schedule.start_time
                );
                if (scheduleConflict) return { ...scheduleConflict, jam_mulai: scheduleConflict.start_time, jam_selesai: scheduleConflict.end_time };
            }
            return null;
        }

        function checkConflictAndRecommend() {
            const rId = document.getElementById('input-ruangan').value;
            const hari = document.getElementById('input-hari').value;
            const mulai = document.getElementById('input-mulai').value;
            const selesai = document.getElementById('input-selesai').value;
            const peserta = parseInt(document.getElementById('input-peserta').value) || 0;
            const alertBox = document.getElementById('conflict-alert');
            const btn = document.getElementById('btn-submit-pengajuan');

            if (mulai >= selesai) {
                alertBox.className = 'rounded-2xl p-3.5 text-sm flex items-start gap-2.5 bg-amber-50 text-amber-800 border border-amber-200';
                alertBox.innerHTML = `<i data-lucide="alert-triangle" class="w-4 h-4 mt-0.5"></i><span>Jam selesai harus lebih besar dari jam mulai.</span>`;
                alertBox.classList.remove('hidden');
                btn.disabled = true; btn.classList.add('opacity-50');
            } else {
                const c = isConflict(rId, hari, mulai, selesai);
                if (c) {
                    alertBox.className = 'rounded-2xl p-3.5 text-sm flex items-start gap-2.5 bg-rose-50 text-rose-800 border border-rose-200';
                    alertBox.innerHTML = `<i data-lucide="x-circle" class="w-4 h-4 mt-0.5"></i><span><strong>Bentrok!</strong> Ruangan dipakai hari ${hari} jam ${c.jam_mulai}-${c.jam_selesai}.</span>`;
                    btn.disabled = true; btn.classList.add('opacity-50');
                } else {
                    alertBox.className = 'rounded-2xl p-3.5 text-sm flex items-start gap-2.5 bg-emerald-50 text-emerald-800 border border-emerald-200';
                    alertBox.innerHTML = `<i data-lucide="check-circle-2" class="w-4 h-4 mt-0.5"></i><span><strong>Tersedia!</strong> Tidak ada bentrok jadwal.</span>`;
                    btn.disabled = false; btn.classList.remove('opacity-50');
                }
                alertBox.classList.remove('hidden');
            }

            const recs = ruangans.filter(r => r.kapasitas >= peserta && !isConflict(r.id, hari, mulai, selesai)).sort((a,b) => a.kapasitas - b.kapasitas);
            document.getElementById('rekomendasi-list').innerHTML = recs.length === 0
                ? `<p class="text-xs text-rose-600 bg-rose-50 p-3 rounded-2xl">Tidak ada ruangan tersedia.</p>`
                : recs.map(r => `
                    <div onclick="document.getElementById('input-ruangan').value='${r.id}'; checkConflictAndRecommend();" class="p-3.5 rounded-2xl border cursor-pointer transition-all ${r.id == rId ? 'border-orange-500 bg-orange-50/50' : 'border-slate-200 hover:border-orange-400'}">
                        <div class="flex justify-between items-center"><span class="font-extrabold text-sm">${r.kode}</span><span class="text-[10px] font-bold bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full">Kosong</span></div>
                        <p class="text-xs text-slate-500 mt-0.5">${r.nama} • ${r.kapasitas} org</p>
                    </div>
                `).join('');
            lucide.createIcons();
        }

        function renderDashboard() {
            const stats = [
                ['Total Ruangan', ruangans.length, 'bg-orange-50 text-orange-700 border-orange-100'],
                ['Menunggu Dosen', pengajuans.filter(p => p.status === 'MENUNGGU_DOSEN').length, 'bg-amber-50 text-amber-700 border-amber-100'],
                ['Menunggu Admin', pengajuans.filter(p => p.status === 'MENUNGGU_ADMIN').length, 'bg-sky-50 text-sky-700 border-sky-100'],
                ['Disetujui', pengajuans.filter(p => p.status === 'DISETUJUI').length, 'bg-emerald-50 text-emerald-700 border-emerald-100']
            ];
            document.getElementById('dashboard-stats').innerHTML = stats.map(([l, v, c]) => `
                <div class="surface bg-white p-5 rounded-3xl border border-slate-200 shadow-sm">
                    <span class="inline-block text-[11px] font-bold uppercase px-2.5 py-1 rounded-full border ${c}">${l}</span>
                    <p class="text-3xl font-extrabold text-slate-900 mt-3">${v}</p>
                </div>
            `).join('');

            const recent = [...pengajuans].reverse().slice(0, 4);
            document.getElementById('dashboard-recent-list').innerHTML = recent.length === 0
                ? `<p class="text-sm text-slate-500 text-center py-8">Belum ada pengajuan peminjaman.</p>`
                : recent.map(p => {
                    const r = ruangans.find(x => x.id == p.ruangan_id);
                    const mk = mataKuliahs.find(x => x.id == p.mk_id);
                    const roomLabel = r ? r.kode : (p.ruangan_kode || '-');
                    const courseLabel = mk ? mk.nama : (p.mk_nama || p.mk_kode || '-');
                    return `<div class="surface-muted bg-slate-50 p-4 rounded-2xl border border-slate-100 flex items-center justify-between gap-3">
                        <div><p class="font-bold text-sm text-slate-900">${roomLabel} • ${courseLabel}</p><p class="text-xs text-slate-500">${p.tanggal} (${p.jam_mulai}-${p.jam_selesai}) • ${p.pemohon}</p></div>
                        ${getStatusBadge(p.status)}
                    </div>`;
                }).join('');

            document.getElementById('dashboard-rooms-mini').innerHTML = ruangans.slice(0, 4).map(r => `
                <div class="surface-muted bg-slate-50 p-3.5 rounded-2xl border border-slate-100 flex items-center justify-between">
                    <div><p class="text-xs font-extrabold text-slate-900">${r.kode} - ${r.nama}</p><p class="text-[11px] text-slate-500">${r.gedung} • ${r.kapasitas} kursi</p></div>
                    <span class="text-[10px] font-bold bg-orange-100 text-orange-800 px-2 py-0.5 rounded-full">Siap</span>
                </div>
            `).join('');
        }

        function renderRuangan() {
            const s = (document.getElementById('filter-room-search').value || '').toLowerCase();
            const cap = parseInt(document.getElementById('filter-room-cap').value) || 0;
            const fac = document.getElementById('filter-room-fac').value;
            const list = ruangans.filter(r => (!s || r.kode.toLowerCase().includes(s) || r.nama.toLowerCase().includes(s) || r.gedung.toLowerCase().includes(s)) && r.kapasitas >= cap && (!fac || r.fasilitas.includes(fac)));
            document.getElementById('ruangan-grid').innerHTML = list.length === 0
                ? `<div class="col-span-full surface bg-white p-10 rounded-3xl text-center text-sm text-slate-500">Ruangan tidak ditemukan.</div>`
                : list.map(r => `
                    <div class="surface bg-white rounded-3xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between hover:border-orange-400 transition-all">
                        <div>
                            <div class="flex justify-between items-start mb-3">
                                <span class="text-xs font-extrabold bg-orange-50 text-orange-700 px-3 py-1 rounded-xl">${r.kode}</span>
                                <span class="text-[11px] font-bold bg-emerald-100 text-emerald-700 px-2.5 py-0.5 rounded-full">Tersedia</span>
                            </div>
                            <h3 class="font-extrabold text-slate-900">${r.nama}</h3>
                            <p class="text-xs text-slate-500 mb-3">${r.gedung} • Kapasitas ${r.kapasitas} orang</p>
                            <div class="flex flex-wrap gap-1.5">${r.fasilitas.map(f => `<span class="text-[11px] surface-muted bg-slate-100 text-slate-600 px-2 py-0.5 rounded-lg">${f}</span>`).join('')}</div>
                        </div>
                        <button onclick="document.getElementById('input-ruangan').value='${r.id}'; navigate('ajukan');" class="mt-4 w-full py-2.5 rounded-2xl bg-orange-50 hover:bg-orange-100 text-orange-800 text-xs font-bold transition-colors">Pinjam Ruangan</button>
                    </div>
                `).join('');
        }

        function renderPengajuanList() {
            const f = document.getElementById('filter-status-pengajuan').value;
            const rows = [...pengajuans].reverse().filter(p => f === 'ALL' ? true : (f === 'DITOLAK' ? p.status.startsWith('DITOLAK') : p.status === f));
            const tbody = document.getElementById('table-pengajuan-body');
            if (rows.length === 0) return tbody.innerHTML = `<tr><td colspan="5" class="py-10 text-center text-slate-500 text-sm">Belum ada pengajuan.</td></tr>`;
            tbody.innerHTML = rows.map(p => {
                const r = ruangans.find(x => x.id == p.ruangan_id);
                const mk = mataKuliahs.find(x => x.id == p.mk_id);
                const roomLabel = r ? r.kode : (p.ruangan_kode || '-');
                const courseLabel = mk ? mk.nama : (p.mk_nama || p.mk_kode || '-');
                return `<tr class="hover:bg-slate-50/70">
                    <td class="py-3.5 px-5"><p class="font-extrabold text-slate-900">${p.kode_booking}</p><p class="text-xs text-slate-500">${p.pemohon}</p></td>
                    <td class="py-3.5 px-5"><p class="font-bold">${roomLabel}</p><p class="text-xs text-slate-500">${courseLabel}</p></td>
                    <td class="py-3.5 px-5"><p class="font-medium">${p.tanggal}</p><p class="text-xs text-slate-500">${p.jam_mulai}-${p.jam_selesai}</p></td>
                    <td class="py-3.5 px-5">${getStatusBadge(p.status)}${p.alasan_tolak ? `<p class="text-[11px] text-rose-600 mt-1">${p.alasan_tolak}</p>` : ''}</td>
                    <td class="py-3.5 px-5 text-right"><div class="flex flex-wrap justify-end gap-1.5">${renderActionButtons(p)}</div></td>
                </tr>`;
            }).join('');
            lucide.createIcons();
        }

        function renderActionButtons(p) {
            let b = '';
            if ((currentRole === 'dosen' && p.status === 'MENUNGGU_DOSEN') || (currentRole === 'admin' && p.status === 'MENUNGGU_ADMIN')) {
                b += `<button onclick="approveRequest(${p.id})" class="px-2.5 py-1.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl">Setujui</button>`;
                b += `<button onclick="openRejectModal(${p.id})" class="px-2.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl">Tolak</button>`;
            }
            if (p.status === 'DISETUJUI') {
                b += `<button onclick="showBukti(${p.id})" class="px-2.5 py-1.5 bg-orange-50 text-orange-700 text-xs font-bold rounded-xl">Bukti</button>`;
                if (currentRole !== 'admin') b += `<button onclick="openRescheduleModal(${p.id})" class="px-2.5 py-1.5 bg-slate-100 text-slate-700 text-xs font-bold rounded-xl">Ganti</button>`;
            }
            if (currentRole === 'komti' && p.status.startsWith('MENUNGGU')) {
                b += `<button onclick="cancelRequest(${p.id})" class="px-2.5 py-1.5 bg-rose-50 text-rose-600 text-xs font-bold rounded-xl">Batal</button>`;
            }
            return b || `<span class="text-xs text-slate-400">-</span>`;
        }

        function changeCalendarMonth(d) {
            calMonth += d;
            if (calMonth < 0) { calMonth = 11; calYear--; }
            if (calMonth > 11) { calMonth = 0; calYear++; }
            renderKalender();
        }

        function renderKalender() {
            const sel = document.getElementById('filter-kal-tanggal').value || todayStr;
            document.getElementById('cal-month-label').textContent = `${namaBulan[calMonth]} ${calYear}`;
            const first = new Date(calYear, calMonth, 1);
            const days = new Date(calYear, calMonth + 1, 0).getDate();
            const offset = (first.getDay() + 6) % 7;
            let html = '';
            for (let i = 0; i < offset; i++) html += `<div class="min-h-[72px] bg-slate-50/40"></div>`;
            for (let d = 1; d <= days; d++) {
                const mm = String(calMonth + 1).padStart(2,'0'), dd = String(d).padStart(2,'0');
                const ds = `${calYear}-${mm}-${dd}`;
                const obj = new Date(calYear, calMonth, d);
                const isHol = obj.getDay() === 0 || obj.getDay() === 6 || !!hariLiburNasional[`${mm}-${dd}`];
                const cnt = pengajuans.filter(p => p.status === 'DISETUJUI' && (p.tanggal === ds || p.hari === namaHariMap[obj.getDay()])).length;
                html += `<button type="button" onclick="document.getElementById('filter-kal-tanggal').value='${ds}'; renderKalender();" class="min-h-[72px] p-2 text-left flex flex-col justify-between hover:bg-orange-50/50 ${isHol ? 'bg-rose-50/30' : ''} ${ds === sel ? 'ring-2 ring-inset ring-orange-500 bg-orange-50/60' : ''}">
                    <span class="text-xs font-extrabold ${ds === todayStr ? 'bg-orange-600 text-white px-1.5 py-0.5 rounded-lg' : (isHol ? 'text-rose-600' : '')}">${d}</span>
                    ${cnt ? `<span class="text-[10px] font-bold bg-orange-100 text-orange-800 px-1.5 py-0.5 rounded-full w-fit">${cnt} aktif</span>` : ''}
                </button>`;
            }
            document.getElementById('kalender-days-grid').innerHTML = html;
            const sObj = new Date(sel + 'T00:00:00');
            const sDay = namaHariMap[sObj.getDay()];
            document.getElementById('cal-selected-label').textContent = `${sDay}, ${sel}`;
            const aktif = pengajuans.filter(p => p.status === 'DISETUJUI' && (p.tanggal === sel || p.hari === sDay));
            document.getElementById('kalender-grid').innerHTML = ruangans.map(r => {
                const j = aktif.filter(x => x.ruangan_id == r.id);
                return `<div class="surface bg-white rounded-2xl border border-slate-200 p-4">
                    <h4 class="font-bold text-sm mb-2">${r.kode} - ${r.nama}</h4>     
            ${j.length === 0 ? `<p class="text-xs text-emerald-700 bg-emerald-50 p-2 rounded-xl text-center">Kosong</p>` : j.map(x => {
                const mk = mataKuliahs.find(m => m.id == x.mk_id);
                const namaMK = mk ? mk.nama : (x.mk_nama || 'Mata Kuliah');
                return `<p class="text-xs bg-orange-50 text-orange-800 p-2 rounded-xl mb-1 font-semibold">
                    ${x.jam_mulai}-${x.jam_selesai} • ${namaMK}
                </p>`;
            }).join('')}
                </div>`;
            }).join('');
        }

        async function handlePengajuanSubmit(e) {
            e.preventDefault();
            const hari = document.getElementById('input-hari').value;
            const dayNumber = { Senin: 1, Selasa: 2, Rabu: 3, Kamis: 4, Jumat: 5, Sabtu: 6, Minggu: 7 }[hari];
            const button = document.getElementById('btn-submit-pengajuan');
            button.disabled = true;
            try {
                await apiRequest('/api/bookings', 'POST', {
                    room_id: Number(document.getElementById('input-ruangan').value),
                    course_id: Number(document.getElementById('input-mk').value),
                    booking_type: 'weekly',
                    day_of_week: dayNumber,
                    start_time: document.getElementById('input-mulai').value,
                    end_time: document.getElementById('input-selesai').value,
                    participant_count: Number(document.getElementById('input-peserta').value) || 0,
                    purpose: document.getElementById('input-keperluan').value.trim()
                });
                await loadClassState();
                e.target.reset();
                document.getElementById('input-mulai').value = '08:00';
                document.getElementById('input-selesai').value = '09:00';
                document.getElementById('input-peserta').value = '30';
                navigate('pengajuan');
                showToast('Pengajuan berhasil disimpan ke database!');
            } catch (error) {
                showToast(error.message || 'Pengajuan gagal disimpan.');
            } finally {
                button.disabled = false;
            }
        }

        async function approveRequest(id) {
            try {
                await apiRequest(`/api/bookings/${id}/decision`, 'PATCH', { action: 'approve' });
                await loadClassState();
                updateSidebarBadge();
                refreshCurrentView();
                showToast(currentRole === 'dosen' ? 'Verifikasi dosen berhasil disimpan.' : 'Peminjaman berhasil disetujui.');
            } catch (error) {
                showToast(error.message || 'Persetujuan gagal disimpan.');
            }
        }

        async function cancelRequest(id) {
            try {
                await apiRequest(`/api/bookings/${id}/decision`, 'PATCH', { action: 'cancel' });
                await loadClassState();
                updateSidebarBadge();
                refreshCurrentView();
                showToast('Pengajuan berhasil dibatalkan.');
            } catch (error) {
                showToast(error.message || 'Pembatalan gagal disimpan.');
            }
        }

        function openRejectModal(id) {
            rejectTargetId = id;
            document.getElementById('input-alasan-tolak').value = '';
            document.getElementById('modal-tolak').classList.remove('hidden');
        }

        async function confirmReject() {
            const reason = document.getElementById('input-alasan-tolak').value.trim();
            if (!reason) return showToast('Alasan wajib diisi!');
            try {
                await apiRequest(`/api/bookings/${rejectTargetId}/decision`, 'PATCH', { action: 'reject', reason });
                closeModal('modal-tolak');
                await loadClassState();
                updateSidebarBadge();
                refreshCurrentView();
                showToast('Keputusan penolakan berhasil disimpan.');
            } catch (error) {
                showToast(error.message || 'Penolakan gagal disimpan.');
            }
        }

        function getDateForDayOffset(dayName, weekOffset) {
            const dayNumbers = { Minggu: 0, Senin: 1, Selasa: 2, Rabu: 3, Kamis: 4, Jumat: 5, Sabtu: 6 };
            const date = new Date();
            const difference = (dayNumbers[dayName] ?? 1) - date.getDay() + weekOffset * 7;
            date.setDate(date.getDate() + difference);
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        function onChangeRescheduleWeek() {
            const booking = findBookingForSchedule(rescheduleTargetId);
            if (!booking) return;
            const date = getDateForDayOffset(booking.hari, Number(document.getElementById('res-minggu-opsi').value) || 0);
            document.getElementById('res-tgl-lama').value = date;
            document.getElementById('res-tgl-baru').value = date;
        }

        function findBookingForSchedule(id) {
            const personalBooking = pengajuans.find(item => Number(item.id) === Number(id));
            if (personalBooking) return personalBooking;
            for (const course of mataKuliahs) {
                const schedule = (course.schedules || []).find(item => Number(item.booking_id) === Number(id));
                if (schedule) return {
                    id: schedule.booking_id,
                    mk_id: course.id,
                    hari: schedule.hari,
                    day_of_week: schedule.day_of_week,
                    jam_mulai: schedule.start_time,
                    jam_selesai: schedule.end_time,
                    ruangan_id: schedule.room_id,
                    booking_type: 'weekly',
                };
            }
            return null;
        }

        function updateRescheduleScope() {
            const weekly = document.getElementById('res-tipe-perubahan').value === 'weekly';
            document.getElementById('res-weekly-fields').classList.toggle('hidden', !weekly);
            document.getElementById('res-single-date-fields').classList.toggle('hidden', weekly);
            document.getElementById('res-hari-baru').required = weekly;
            document.getElementById('res-tgl-baru').required = !weekly;
        }

        function openRescheduleModal(id) {
            const booking = findBookingForSchedule(id);
            if (!booking) return showToast('Data jadwal tidak ditemukan.');
            rescheduleTargetId = Number(id);
            const scope = booking.booking_type === 'weekly' ? 'weekly' : 'single';
            document.getElementById('res-tipe-perubahan').value = scope;
            document.getElementById('res-hari-baru').value = String(booking.day_of_week || ({ Senin:1, Selasa:2, Rabu:3, Kamis:4, Jumat:5, Sabtu:6, Minggu:7 }[booking.hari] || 1));
            document.getElementById('res-minggu-opsi').value = '0';
            onChangeRescheduleWeek();
            document.getElementById('res-mulai-baru').value = booking.jam_mulai;
            document.getElementById('res-selesai-baru').value = booking.jam_selesai;
            document.getElementById('res-ruangan-baru').innerHTML = ruangans.map(room =>
                `<option value="${room.id}" ${room.id == booking.ruangan_id ? 'selected' : ''}>${room.kode} - ${room.nama}</option>`
            ).join('');
            document.getElementById('res-alasan').value = '';
            updateRescheduleScope();
            document.getElementById('modal-reschedule').classList.remove('hidden');
        }

        async function submitReschedule(e) {
            e.preventDefault();
            const scope = document.getElementById('res-tipe-perubahan').value;
            const payload = {
                change_scope: scope,
                new_start_time: document.getElementById('res-mulai-baru').value,
                new_end_time: document.getElementById('res-selesai-baru').value,
                new_room_id: Number(document.getElementById('res-ruangan-baru').value),
                reason: document.getElementById('res-alasan').value.trim()
            };
            if (scope === 'weekly') payload.new_day_of_week = Number(document.getElementById('res-hari-baru').value);
            else payload.new_date = document.getElementById('res-tgl-baru').value;
            try {
                await apiRequest(`/api/bookings/${rescheduleTargetId}/reschedule`, 'POST', payload);
                closeModal('modal-reschedule');
                e.target.reset();
                await loadClassState();
                updateSidebarBadge();
                refreshCurrentView();
                showToast('Permohonan perubahan jadwal berhasil disimpan.');
            } catch (error) {
                showToast(error.message || 'Permohonan perubahan jadwal gagal disimpan.');
            }
        }

        function showBukti(id) {
            const booking = pengajuans.find(item => item.id === id);
            if (!booking) return;
            const room = ruangans.find(item => item.id == booking.ruangan_id);
            const course = mataKuliahs.find(item => item.id == booking.mk_id);
            document.getElementById('bukti-kode').textContent = booking.kode_booking;
            document.getElementById('bukti-details').innerHTML = `
                <div class="grid grid-cols-2 gap-y-2 border-b border-slate-100 pb-3">
                    <span class="text-slate-500">Pemohon</span><span class="font-bold text-right">${booking.pemohon}</span>
                    <span class="text-slate-500">Ruangan</span><span class="font-bold text-right">${room ? `${room.kode} - ${room.nama}` : `${booking.ruangan_kode || '-'} - ${booking.ruangan_nama || '-'}`}</span>
                    <span class="text-slate-500">Mata Kuliah</span><span class="font-bold text-right">${course ? course.nama : (booking.mk_nama || booking.mk_kode || '-')}</span>
                </div>
                <div class="grid grid-cols-2 gap-y-2 pt-1">
                    <span class="text-slate-500">Jadwal</span><span class="font-bold text-right">${booking.tanggal} (${booking.jam_mulai}-${booking.jam_selesai})</span>
                    <span class="text-slate-500">Peserta</span><span class="font-bold text-right">${booking.peserta} org</span>
                </div>`;
            document.getElementById('modal-bukti').classList.remove('hidden');
        }

        function renderRiwayat() {
            document.getElementById('riwayat-list').innerHTML = riwayats.length === 0
                ? `<p class="text-sm text-slate-500">Belum ada aktivitas.</p>`
                : [...riwayats].reverse().map(item => `
                    <div class="relative">
                        <span class="absolute -left-[27px] top-1 w-3 h-3 rounded-full bg-teal-500 ring-4 ring-white"></span>
                        <p class="text-xs font-bold text-teal-700">${item.aksi} • ${item.time || '-'}</p>
                        <p class="text-sm">${item.desc || '-'}</p>
                    </div>`).join('');
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, character => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            })[character]);
        }

        function setAdminUserFilter(filter) {
            adminUserFilter = filter;
            document.querySelectorAll('[data-user-filter]').forEach(button => {
                const active = button.dataset.userFilter === filter;
                button.className = active
                    ? 'px-4 py-2 rounded-xl text-xs font-bold bg-orange-600 text-white shadow-sm'
                    : 'px-4 py-2 rounded-xl text-xs font-bold bg-white text-slate-600 border border-slate-200 hover:bg-slate-50';
            });
            renderAdminUsers();
        }

        function renderAdminUsers() {
            const filteredUsers = adminUserFilter === 'all' ? extraUsers : extraUsers.filter(user => user.role === adminUserFilter);
            const count = document.getElementById('admin-user-count');
            if (count) count.textContent = `${filteredUsers.length} pengguna`;
            document.getElementById('table-admin-users').innerHTML = filteredUsers.length === 0
                ? `<tr><td colspan="5" class="py-8 text-center text-slate-500"><div class="flex flex-col items-center gap-2"><i data-lucide="users" class="h-7 w-7 text-slate-300"></i><span>Belum ada pengguna pada kategori ini.</span></div></td></tr>`
                : filteredUsers.map(user => {
                    const identity = user.role === 'komti'
                        ? `<span class="font-semibold text-slate-700">NPM: ${escapeHtml(user.student_number || '-')}</span>`
                        : user.role === 'dosen'
                            ? `<span class="font-semibold text-slate-700">NIP/NIDN: ${escapeHtml(user.employee_number || '-')}</span>`
                            : `<span class="text-slate-400">—</span>`;
                    return `
                    <tr class="transition hover:bg-slate-50/80">
                        <td class="py-3 px-4"><div class="font-bold text-slate-800">${escapeHtml(user.name)}</div><div class="mt-0.5 text-[10px] text-slate-400">ID #${user.id}</div></td>
                        <td class="py-3 px-4 text-xs">${identity}</td>
                        <td class="py-3 px-4 text-slate-600">${escapeHtml(user.username)}</td>
                        <td class="py-3 px-4"><span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-extrabold uppercase ${user.role === 'dosen' ? 'bg-violet-100 text-violet-700' : user.role === 'komti' ? 'bg-sky-100 text-sky-700' : 'bg-orange-100 text-orange-700'}">${user.role === 'komti' ? 'Mahasiswa' : user.role}</span></td>
                        <td class="py-3 px-4 text-right whitespace-nowrap">${user.role === 'dosen' ? `<button onclick="showLecturerDetail(${user.id})" class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-violet-700 transition hover:bg-violet-50">Detail</button>` : ''}<button onclick="editUser(${user.id})" class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-orange-700 transition hover:bg-orange-50">Edit</button>${user.is_default || user.id === authenticatedUser?.id ? '' : `<button onclick="deleteUser(${user.id})" class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-rose-600 transition hover:bg-rose-50">Nonaktifkan</button>`}</td>
                    </tr>`;
                }).join('');
            if (window.lucide) lucide.createIcons();
        }

        function showLecturerDetail(id) {
            const lecturer = extraUsers.find(user => Number(user.id) === Number(id) && user.role === 'dosen');
            if (!lecturer) return;

            const assignedCourseIds = (lecturer.course_ids || []).map(Number);
            const assignedCourses = mataKuliahs.filter(course =>
                assignedCourseIds.includes(Number(course.id)) || Number(course.dosen_id) === Number(lecturer.id)
            );

            document.getElementById('lecturer-detail-profile').innerHTML = `
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Nama Dosen</p>
                        <p class="mt-1 text-sm font-bold text-slate-900">${escapeHtml(lecturer.name || '-')}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Email</p>
                        <p class="mt-1 break-all text-sm font-medium text-slate-700">${escapeHtml(lecturer.username || lecturer.email || '-')}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">NIP / NIDN</p>
                        <p class="mt-1 text-sm font-medium text-slate-700">${escapeHtml(lecturer.employee_number || '-')}</p>
                    </div>
                </div>
            `;

            document.getElementById('lecturer-detail-course-count').textContent = `${assignedCourses.length} mata kuliah`;
            document.getElementById('lecturer-detail-courses').innerHTML = assignedCourses.length
                ? assignedCourses.map(course => `
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-violet-700">${escapeHtml(course.kode || '-')}</span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600">Semester ${escapeHtml(course.semester || '-')}</span>
                        </div>
                        <p class="mt-2 text-sm font-semibold text-slate-800">${escapeHtml(course.nama || '-')}</p>
                    </div>
                `).join('')
                : `<div class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center"><i data-lucide="book-open" class="mx-auto h-7 w-7 text-slate-300"></i><p class="mt-2 text-sm font-medium text-slate-600">Dosen ini belum memiliki mata kuliah yang diampu.</p></div>`;

            document.getElementById('modal-lecturer-detail').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (window.lucide) lucide.createIcons();
        }

        function closeLecturerDetail() {
            document.getElementById('modal-lecturer-detail').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function openUserModal() {
            editingUserId = null;
            userCourseSearch = '';
            selectedUserCourseIds = [];
            document.getElementById('form-user').reset();
            document.getElementById('crud-user-role').value = ['komti', 'dosen', 'admin'].includes(adminUserFilter) ? adminUserFilter : 'komti';
            document.getElementById('user-modal-title').textContent = 'Tambah Pengguna';
            document.getElementById('user-modal-subtitle').textContent = 'Lengkapi seluruh data akun baru sebelum menyimpannya.';
            document.getElementById('btn-save-user').querySelector('span').textContent = 'Simpan Pengguna';
            document.getElementById('user-password-hint').textContent = 'Buat password awal minimal 8 karakter.';
            document.getElementById('crud-user-password').required = true;
            document.getElementById('crud-user-password-confirmation').required = true;
            document.getElementById('user-password-required').classList.remove('hidden');
            document.getElementById('user-password-confirmation-required').classList.remove('hidden');
            document.getElementById('user-modal-error').classList.add('hidden');
            onUserRoleChange([]);
            document.getElementById('modal-user').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            document.getElementById('crud-user-name').focus();
            if (window.lucide) lucide.createIcons();
        }

        function closeUserModal() {
            const modal = document.getElementById('modal-user');
            if (modal) modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            editingUserId = null;
            userCourseSearch = '';
            selectedUserCourseIds = [];
            const form = document.getElementById('form-user');
            if (form) form.reset();
            const error = document.getElementById('user-modal-error');
            if (error) error.classList.add('hidden');
        }

        function onUserRoleChange(selectedCourseIds = null) {
            const role = document.getElementById('crud-user-role').value;
            const studentFields = document.getElementById('user-student-fields');
            const lecturerFields = document.getElementById('user-lecturer-fields');
            const courseAssignment = document.getElementById('user-course-assignment');
            const npm = document.getElementById('crud-user-npm');
            const employeeNumber = document.getElementById('crud-user-nip');
            studentFields.classList.toggle('hidden', role !== 'komti');
            lecturerFields.classList.toggle('hidden', role !== 'dosen');
            courseAssignment.classList.toggle('hidden', role !== 'dosen');
            npm.required = role === 'komti';
            employeeNumber.required = false;
            if (role === 'dosen') syncUserCourseAssignment(selectedCourseIds);
            else {
                document.getElementById('crud-user-course-list').innerHTML = '';
                document.getElementById('user-selected-course-list').innerHTML = '<p class="text-xs text-slate-400">Penugasan mata kuliah hanya tersedia untuk akun dosen.</p>';
                document.getElementById('user-course-count').textContent = '0 dipilih';
            }
        }

        let userCourseSearch = '';
        let selectedUserCourseIds = [];

        function getSelectedUserCourseIds() {
            return document.getElementById('crud-user-role').value === 'dosen' ? [...selectedUserCourseIds] : [];
        }

        function captureVisibleCourseSelections() {
            const visibleCheckboxes = [...document.querySelectorAll('input[name="user_course_ids"]')];
            const visibleIds = visibleCheckboxes.map(input => Number(input.value));
            const checkedVisibleIds = visibleCheckboxes.filter(input => input.checked).map(input => Number(input.value));
            selectedUserCourseIds = selectedUserCourseIds.filter(id => !visibleIds.includes(Number(id)));
            selectedUserCourseIds = [...new Set([...selectedUserCourseIds, ...checkedVisibleIds])];
        }

        function syncUserCourseAssignment(selectedIds = null) {
            if (selectedIds !== null) selectedUserCourseIds = selectedIds.map(Number);
            else captureVisibleCourseSelections();
            renderUserCourseOptions(selectedUserCourseIds);
            renderSelectedUserCourses(selectedUserCourseIds);
        }

        function filterUserCourses() {
            captureVisibleCourseSelections();
            userCourseSearch = document.getElementById('user-course-search').value.trim().toLowerCase();
            renderUserCourseOptions(selectedUserCourseIds);
            renderSelectedUserCourses(selectedUserCourseIds);
        }

        function renderUserCourseOptions(selectedIds = []) {
            const list = document.getElementById('crud-user-course-list');
            const selected = selectedIds.map(Number);
            const visibleCourses = [...mataKuliahs].filter(course => `${course.kode} ${course.nama} ${course.semester || ''}`.toLowerCase().includes(userCourseSearch));
            list.innerHTML = visibleCourses.length
                ? visibleCourses.map(course => {
                    const assignedToOther = course.dosen_id && Number(course.dosen_id) !== Number(editingUserId);
                    const checked = selected.includes(Number(course.id));
                    return `<label class="flex cursor-pointer items-start gap-3 rounded-xl border ${checked ? 'border-violet-300 bg-violet-50' : 'border-slate-200 bg-white'} ${assignedToOther ? 'cursor-not-allowed opacity-55' : 'hover:border-violet-200 hover:bg-violet-50/50'} p-3 transition">
                        <input type="checkbox" name="user_course_ids" value="${course.id}" ${checked ? 'checked' : ''} ${assignedToOther ? 'disabled' : ''} onchange="onUserCourseSelectionChange()" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                        <span class="min-w-0 flex-1"><span class="flex flex-wrap items-center gap-2"><span class="text-xs font-extrabold text-slate-800">${escapeHtml(course.kode)}</span><span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold text-slate-500">Semester ${course.semester || '-'}</span>${checked ? '<span class="text-[9px] font-extrabold text-violet-700">Dipilih</span>' : ''}</span><span class="mt-1 block text-xs leading-relaxed text-slate-600">${escapeHtml(course.nama)}</span>${assignedToOther ? '<span class="mt-1 block text-[10px] font-semibold text-rose-600">Sudah ditugaskan kepada dosen lain</span>' : ''}</span>
                    </label>`;
                }).join('')
                : `<div class="py-8 text-center"><i data-lucide="search-x" class="mx-auto h-6 w-6 text-slate-300"></i><p class="mt-2 text-xs text-slate-500">Mata kuliah tidak ditemukan.</p></div>`;
            if (window.lucide) lucide.createIcons();
        }

        function renderSelectedUserCourses(selectedIds = getSelectedUserCourseIds()) {
            const selected = mataKuliahs.filter(course => selectedIds.map(Number).includes(Number(course.id)));
            document.getElementById('user-course-count').textContent = `${selected.length} dipilih`;
            document.getElementById('user-selected-course-list').innerHTML = selected.length
                ? selected.map(course => `<div class="flex items-start gap-2 rounded-lg bg-violet-50 px-2.5 py-2"><i data-lucide="check-circle-2" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-violet-600"></i><span class="text-[11px] leading-relaxed text-violet-950"><strong>${escapeHtml(course.kode)}</strong> — ${escapeHtml(course.nama)}<span class="ml-1 text-violet-600">(Semester ${course.semester || '-'})</span></span></div>`).join('')
                : '<p class="text-xs text-slate-400">Belum ada mata kuliah dipilih.</p>';
            if (window.lucide) lucide.createIcons();
        }

        function onUserCourseSelectionChange() {
            captureVisibleCourseSelections();
            const selected = getSelectedUserCourseIds();
            // Update visual choice without rebuilding the scroll list, preserving its scroll position.
            renderSelectedUserCourses(selected);
            document.querySelectorAll('input[name="user_course_ids"]').forEach(input => {
                const label = input.closest('label');
                if (!label) return;
                label.classList.toggle('border-violet-300', input.checked);
                label.classList.toggle('bg-violet-50', input.checked);
                label.classList.toggle('border-slate-200', !input.checked);
                label.classList.toggle('bg-white', !input.checked);
            });
        }

        function editUser(id) {
            const user = extraUsers.find(item => Number(item.id) === Number(id));
            if (!user) return;
            editingUserId = user.id;
            userCourseSearch = '';
            selectedUserCourseIds = (user.course_ids || []).map(Number);
            document.getElementById('form-user').reset();
            document.getElementById('crud-user-name').value = user.name || '';
            document.getElementById('crud-user-email').value = user.username || '';
            document.getElementById('crud-user-role').value = user.role || 'komti';
            document.getElementById('crud-user-npm').value = user.student_number || '';
            document.getElementById('crud-user-nip').value = user.employee_number || '';
            document.getElementById('crud-user-password').value = '';
            document.getElementById('crud-user-password-confirmation').value = '';
            document.getElementById('crud-user-password').required = false;
            document.getElementById('crud-user-password-confirmation').required = false;
            document.getElementById('user-password-required').classList.add('hidden');
            document.getElementById('user-password-confirmation-required').classList.add('hidden');
            document.getElementById('user-password-hint').textContent = 'Kosongkan kedua kolom password jika tidak ingin mengubah password akun.';
            document.getElementById('user-modal-title').textContent = 'Edit Data Pengguna';
            document.getElementById('user-modal-subtitle').textContent = `Perbarui informasi akun ${user.name}.`;
            document.getElementById('btn-save-user').querySelector('span').textContent = 'Simpan Perubahan';
            document.getElementById('user-modal-error').classList.add('hidden');
            document.getElementById('user-course-search').value = '';
            onUserRoleChange(user.course_ids || []);
            document.getElementById('modal-user').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            document.getElementById('crud-user-name').focus();
            if (window.lucide) lucide.createIcons();
        }

        function cancelEditUser() { closeUserModal(); }

        async function handleAddUser(e) {
            e.preventDefault();
            const form = document.getElementById('form-user');
            if (!form.reportValidity()) return;
            const button = document.getElementById('btn-save-user');
            const errorBox = document.getElementById('user-modal-error');
            errorBox.classList.add('hidden');
            button.disabled = true;
            const role = document.getElementById('crud-user-role').value;
            const password = document.getElementById('crud-user-password').value;
            const passwordConfirmation = document.getElementById('crud-user-password-confirmation').value;
            if (password && password !== passwordConfirmation) {
                errorBox.textContent = 'Konfirmasi password tidak sama.';
                errorBox.classList.remove('hidden');
                button.disabled = false;
                return;
            }
            try {
                const payload = {
                    name: document.getElementById('crud-user-name').value.trim(),
                    email: document.getElementById('crud-user-email').value.trim(),
                    role,
                    student_number: role === 'komti' ? document.getElementById('crud-user-npm').value.trim() : null,
                    employee_number: role === 'dosen' ? document.getElementById('crud-user-nip').value.trim() : null,
                    course_ids: getSelectedUserCourseIds()
                };
                if (!editingUserId || password) {
                    payload.password = password;
                    payload.password_confirmation = passwordConfirmation;
                }
                const wasEditing = editingUserId !== null;
                const result = wasEditing
                    ? await apiRequest(`/api/users/${editingUserId}`, 'PUT', payload)
                    : await apiRequest('/api/users', 'POST', payload);
                if (wasEditing && authenticatedUser?.id === result.user?.id) {
                    authenticatedUser = { ...authenticatedUser, ...result.user };
                    switchRole(authenticatedUser.role);
                }
                closeUserModal();
                await loadClassState();
                renderAdminUsers();
                showToast(wasEditing ? 'Perubahan pengguna berhasil disimpan.' : 'Pengguna baru berhasil ditambahkan.');
            } catch (error) {
                errorBox.textContent = error.message || 'Pengguna gagal disimpan. Periksa kembali data yang dimasukkan.';
                errorBox.classList.remove('hidden');
            } finally {
                button.disabled = false;
            }
        }

        async function deleteUser(id) {
            if (!confirm('Nonaktifkan akun pengguna ini?')) return;
            try {
                await apiRequest(`/api/users/${id}`, 'DELETE');
                await loadClassState();
                renderAdminUsers();
                showToast('Akun pengguna berhasil dinonaktifkan.');
            } catch (error) {
                showToast(error.message || 'Akun pengguna gagal dinonaktifkan.');
            }
        }

        function renderAdminRuangan() {
            document.getElementById('table-admin-ruangan').innerHTML = ruangans.map(room => `
                <tr>
                    <td class="py-3 px-5 font-bold">${room.kode} - ${room.nama}</td>
                    <td class="py-3 px-5">${room.gedung || '-'}</td>
                    <td class="py-3 px-5">${room.kapasitas}</td>
                    <td class="py-3 px-5 text-xs">${(room.fasilitas || []).join(', ')}</td>
                    <td class="py-3 px-5 text-right whitespace-nowrap">
                        <button onclick="editRoom(${room.id})" class="text-xs text-orange-600 font-bold mr-3">Edit</button>
                        <button onclick="deleteRoom(${room.id})" class="text-xs text-rose-600 font-bold">Hapus</button>
                    </td>
                </tr>`).join('');
        }

        function editRoom(id) {
            const room = ruangans.find(item => Number(item.id) === Number(id));
            if (!room) return;
            editingRoomId = room.id;
            document.getElementById('crud-r-kode').value = room.kode || '';
            document.getElementById('crud-r-nama').value = room.nama || '';
            document.getElementById('crud-r-gedung').value = room.gedung || '';
            document.getElementById('crud-r-kap').value = room.kapasitas || '';
            document.getElementById('crud-r-fas').value = (room.fasilitas || []).join(', ');
            document.getElementById('btn-save-room').textContent = 'Simpan Perubahan';
            document.getElementById('btn-cancel-room-edit').classList.remove('hidden');
            document.getElementById('crud-r-kode').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function cancelEditRoom() {
            editingRoomId = null;
            document.getElementById('crud-r-kode').form.reset();
            document.getElementById('btn-save-room').textContent = 'Tambah Ruangan';
            document.getElementById('btn-cancel-room-edit').classList.add('hidden');
        }

        async function handleAddRuangan(e) {
            e.preventDefault();
            try {
                const payload = {
                    kode: document.getElementById('crud-r-kode').value.trim(),
                    nama: document.getElementById('crud-r-nama').value.trim(),
                    gedung: document.getElementById('crud-r-gedung').value.trim(),
                    kapasitas: Number(document.getElementById('crud-r-kap').value),
                    fasilitas: document.getElementById('crud-r-fas').value.split(',').map(value => value.trim()).filter(Boolean)
                };
                const wasEditing = editingRoomId !== null;
                if (wasEditing) await apiRequest(`/api/rooms/${editingRoomId}`, 'PUT', payload);
                else await apiRequest('/api/rooms', 'POST', payload);
                cancelEditRoom();
                await loadClassState();
                renderAdminRuangan();
                showToast(wasEditing ? 'Perubahan ruangan berhasil disimpan.' : 'Ruangan berhasil disimpan ke database.');
            } catch (error) {
                showToast(error.message || 'Ruangan gagal disimpan.');
            }
        }

        async function deleteRoom(id) {
            if (!confirm('Hapus ruangan ini? Riwayat peminjaman tetap dipertahankan.')) return;
            try {
                await apiRequest(`/api/rooms/${id}`, 'DELETE');
                await loadClassState();
                renderAdminRuangan();
                showToast('Ruangan berhasil dihapus.');
            } catch (error) {
                showToast(error.message || 'Ruangan gagal dihapus.');
            }
        }

        function renderAdminMK() {
            document.getElementById('table-admin-mk').innerHTML = mataKuliahs.map(course => `
                <tr>
                    <td class="py-3 px-5 font-bold">${course.kode}</td>
                    <td class="py-3 px-5">${course.nama}</td>
                    <td class="py-3 px-5">${course.dosen || '-'}</td>
                    <td class="py-3 px-5 text-xs">${course.semester || '-'}</td>
                    <td class="py-3 px-5 text-xs">${course.jadwal || '-'}</td>
                    <td class="py-3 px-5 text-right whitespace-nowrap">
                        <button onclick="editCourse(${course.id})" class="text-xs text-orange-600 font-bold mr-3">Edit</button>
                        <button onclick="deleteCourse(${course.id})" class="text-xs text-rose-600 font-bold">Hapus</button>
                    </td>
                </tr>`).join('');
        }

        function editCourse(id) {
            const course = mataKuliahs.find(item => Number(item.id) === Number(id));
            if (!course) return;
            editingCourseId = course.id;
            document.getElementById('crud-mk-kode').value = course.kode || '';
            document.getElementById('crud-mk-nama').value = course.nama || '';
            document.getElementById('crud-mk-dosen').value = course.dosen || '';
            document.getElementById('crud-mk-semester').value = course.semester || '';
            document.getElementById('btn-save-course').textContent = 'Simpan Perubahan';
            document.getElementById('btn-cancel-course-edit').classList.remove('hidden');
            document.getElementById('crud-mk-kode').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function cancelEditCourse() {
            editingCourseId = null;
            document.getElementById('crud-mk-kode').form.reset();
            document.getElementById('btn-save-course').textContent = 'Tambah MK';
            document.getElementById('btn-cancel-course-edit').classList.add('hidden');
        }

        async function handleAddMK(e) {
            e.preventDefault();
            try {
                const payload = {
                    kode: document.getElementById('crud-mk-kode').value.trim(),
                    nama: document.getElementById('crud-mk-nama').value.trim(),
                    dosen: document.getElementById('crud-mk-dosen').value.trim(),
                    semester: document.getElementById('crud-mk-semester').value.trim()
                };
                const wasEditing = editingCourseId !== null;
                if (wasEditing) await apiRequest(`/api/courses/${editingCourseId}`, 'PUT', payload);
                else await apiRequest('/api/courses', 'POST', payload);
                cancelEditCourse();
                await loadClassState();
                renderAdminMK();
                showToast(wasEditing ? 'Perubahan mata kuliah berhasil disimpan.' : 'Mata kuliah berhasil disimpan ke database.');
            } catch (error) {
                showToast(error.message || 'Mata kuliah gagal disimpan.');
            }
        }

        async function deleteCourse(id) {
            if (!confirm('Hapus mata kuliah ini? Riwayat peminjaman tetap dipertahankan.')) return;
            try {
                await apiRequest(`/api/courses/${id}`, 'DELETE');
                await loadClassState();
                renderAdminMK();
                showToast('Mata kuliah berhasil dihapus.');
            } catch (error) {
                showToast(error.message || 'Mata kuliah gagal dihapus.');
            }
        }

        function renderAdminAcademic() {
            const activeSummary = document.getElementById('academic-active-summary');
            if (activeAcademicPeriod) {
                activeSummary.innerHTML = `
                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-emerald-700">Aktif</span>
                    <p class="mt-2 text-lg font-extrabold text-slate-900">${escapeHtml(activeAcademicPeriod.display_name)}</p>
                    <p class="mt-1 text-xs text-slate-500">${activeAcademicPeriod.start_date ? `Mulai ${escapeHtml(activeAcademicPeriod.start_date)}` : 'Tanggal mulai belum ditentukan'}${activeAcademicPeriod.end_date ? ` · Selesai ${escapeHtml(activeAcademicPeriod.end_date)}` : ''}</p>
                `;
                document.getElementById('academic-year').value = activeAcademicPeriod.academic_year || '';
                document.getElementById('academic-term').value = activeAcademicPeriod.term || 'Ganjil';
                document.getElementById('academic-start-date').value = activeAcademicPeriod.start_date || '';
                document.getElementById('academic-end-date').value = activeAcademicPeriod.end_date || '';
            } else {
                activeSummary.innerHTML = `<p class="text-sm font-semibold text-amber-700">Belum ada periode akademik aktif.</p><p class="mt-1 text-xs text-slate-500">Aktifkan tahun akademik dan semester agar penugasan Komti dapat diatur.</p>`;
                document.getElementById('academic-year').value = '';
                document.getElementById('academic-start-date').value = '';
                document.getElementById('academic-end-date').value = '';
            }

            const komtiSelect = document.getElementById('academic-komti-select');
            const currentKomtiId = komtiSelect.value;
            const komtiUsers = extraUsers.filter(user => user.role === 'komti');
            komtiSelect.innerHTML = `<option value="">Pilih akun Komti</option>` + komtiUsers.map(user =>
                `<option value="${user.id}">${escapeHtml(user.name)}${user.student_number ? ` · ${escapeHtml(user.student_number)}` : ''}</option>`
            ).join('');
            if (komtiUsers.some(user => String(user.id) === currentKomtiId)) {
                komtiSelect.value = currentKomtiId;
            } else if (komtiUsers.length) {
                komtiSelect.value = String(komtiUsers[0].id);
            }

            const saveButton = document.getElementById('btn-save-komti-courses');
            saveButton.disabled = !activeAcademicPeriod || !komtiUsers.length;
            onAcademicKomtiChange();
            renderKomtiAssignmentsTable();
            if (window.lucide) lucide.createIcons();
        }

        function onAcademicKomtiChange() {
            const komtiId = Number(document.getElementById('academic-komti-select').value);
            const existing = komtiAssignments.find(item => Number(item.komti_id) === komtiId);
            academicSelectedCourseIds = existing ? (existing.course_ids || []).map(Number) : [];
            academicCourseSearch = document.getElementById('academic-course-search')?.value.trim().toLowerCase() || '';
            renderAcademicCourseOptions();
            renderAcademicSelectedCourses();
        }

        function captureAcademicCourseSelections() {
            const inputs = [...document.querySelectorAll('input[name="academic_course_ids"]')];
            const visibleIds = inputs.map(input => Number(input.value));
            const checkedIds = inputs.filter(input => input.checked).map(input => Number(input.value));
            academicSelectedCourseIds = academicSelectedCourseIds.filter(id => !visibleIds.includes(Number(id)));
            academicSelectedCourseIds = [...new Set([...academicSelectedCourseIds, ...checkedIds])];
        }

        function filterAcademicCourseOptions() {
            captureAcademicCourseSelections();
            academicCourseSearch = document.getElementById('academic-course-search').value.trim().toLowerCase();
            renderAcademicCourseOptions();
            renderAcademicSelectedCourses();
        }

        function renderAcademicCourseOptions() {
            const list = document.getElementById('academic-course-options');
            const query = academicCourseSearch || '';
            const courses = mataKuliahs.filter(course =>
                `${course.kode} ${course.nama} ${course.semester || ''} ${course.dosen || ''}`.toLowerCase().includes(query)
            );
            document.getElementById('academic-course-option-count').textContent = `${courses.length} ditampilkan`;
            if (!activeAcademicPeriod) {
                list.innerHTML = `<p class="py-6 text-center text-xs text-amber-700">Aktifkan periode akademik terlebih dahulu.</p>`;
                return;
            }
            if (!document.getElementById('academic-komti-select').value) {
                list.innerHTML = `<p class="py-6 text-center text-xs text-slate-500">Pilih akun Komti terlebih dahulu.</p>`;
                return;
            }
            list.innerHTML = courses.length ? courses.map(course => {
                const selected = academicSelectedCourseIds.includes(Number(course.id));
                const hasLecturer = Number(course.dosen_id) > 0;
                return `<label class="flex ${hasLecturer ? 'cursor-pointer' : 'cursor-not-allowed opacity-60'} items-start gap-3 rounded-xl border ${selected ? 'border-violet-300 bg-violet-50' : 'border-slate-200 bg-white'} p-3 transition ${hasLecturer ? 'hover:border-violet-200 hover:bg-violet-50/50' : ''}">
                    <input type="checkbox" name="academic_course_ids" value="${course.id}" ${selected ? 'checked' : ''} ${hasLecturer ? '' : 'disabled'} onchange="onAcademicCourseSelectionChange()" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2"><span class="text-xs font-extrabold text-slate-800">${escapeHtml(course.kode)}</span><span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold text-slate-500">Semester ${escapeHtml(course.semester || '-')}</span>${selected ? '<span class="text-[9px] font-extrabold text-violet-700">Dipilih</span>' : ''}</span>
                        <span class="mt-1 block text-xs leading-relaxed text-slate-700">${escapeHtml(course.nama)}</span>
                        <span class="mt-1 block text-[10px] ${hasLecturer ? 'text-slate-500' : 'font-semibold text-rose-600'}">${hasLecturer ? `Dosen: ${escapeHtml(course.dosen || '-')}` : 'Belum memiliki dosen pengampu aktif — tidak dapat ditugaskan'}</span>
                    </span>
                </label>`;
            }).join('') : `<p class="py-8 text-center text-xs text-slate-500">Mata kuliah tidak ditemukan.</p>`;
            if (window.lucide) lucide.createIcons();
        }

        function onAcademicCourseSelectionChange() {
            captureAcademicCourseSelections();
            const selected = academicSelectedCourseIds.map(Number);
            document.querySelectorAll('input[name="academic_course_ids"]').forEach(input => {
                const checked = selected.includes(Number(input.value));
                input.checked = checked;
                const label = input.closest('label');
                if (label) {
                    label.classList.toggle('border-violet-300', checked);
                    label.classList.toggle('bg-violet-50', checked);
                }
            });
            renderAcademicSelectedCourses();
        }

        function renderAcademicSelectedCourses() {
            const selected = mataKuliahs.filter(course => academicSelectedCourseIds.includes(Number(course.id)));
            document.getElementById('academic-selected-count').textContent = `${selected.length} dipilih`;
            document.getElementById('academic-selected-courses').innerHTML = selected.length
                ? selected.map(course => `<div class="flex items-start gap-2 rounded-lg bg-white px-2.5 py-2"><i data-lucide="check-circle-2" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-violet-600"></i><span class="text-[11px] leading-relaxed text-violet-950"><strong>${escapeHtml(course.kode)}</strong> — ${escapeHtml(course.nama)}<span class="ml-1 text-violet-600">(Semester ${escapeHtml(course.semester || '-')})</span></span></div>`).join('')
                : `<p class="text-xs text-slate-500">Belum ada mata kuliah dipilih.</p>`;
            const saveButton = document.getElementById('btn-save-komti-courses');
            saveButton.disabled = !activeAcademicPeriod || !document.getElementById('academic-komti-select').value;
            if (window.lucide) lucide.createIcons();
        }

        function renderKomtiAssignmentsTable() {
            const tbody = document.getElementById('table-academic-assignments');
            if (!activeAcademicPeriod) {
                tbody.innerHTML = `<tr><td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">Aktifkan periode akademik untuk melihat penugasan.</td></tr>`;
                return;
            }
            tbody.innerHTML = komtiAssignments.length ? komtiAssignments.map(item => `
                <tr>
                    <td class="px-4 py-3"><p class="font-bold text-slate-800">${escapeHtml(item.komti_name)}</p><p class="mt-0.5 text-[10px] text-slate-400">ID akun #${item.komti_id}</p></td>
                    <td class="px-4 py-3 text-xs text-slate-600">${escapeHtml(item.student_number || '-')}</td>
                    <td class="px-4 py-3"><div class="flex max-w-xl flex-wrap gap-1.5">${(item.courses || []).length ? item.courses.map(course => `<span class="rounded-lg bg-violet-50 px-2 py-1 text-[10px] font-semibold text-violet-700" title="${escapeHtml(course.name)}">${escapeHtml(course.code)}</span>`).join('') : '<span class="text-xs text-slate-400">Belum ada mata kuliah</span>'}</div><p class="mt-1 text-[10px] text-slate-400">${(item.courses || []).length} mata kuliah</p></td>
                    <td class="px-4 py-3 text-right"><button type="button" onclick="selectAcademicKomti(${item.komti_id})" class="rounded-lg px-3 py-1.5 text-xs font-bold text-orange-700 transition hover:bg-orange-50">Atur</button></td>
                </tr>
            `).join('') : `<tr><td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada akun Komti aktif.</td></tr>`;
        }

        function selectAcademicKomti(komtiId) {
            document.getElementById('academic-komti-select').value = String(komtiId);
            onAcademicKomtiChange();
            document.getElementById('academic-komti-select').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        async function saveAcademicPeriod(event) {
            event.preventDefault();
            const button = event.submitter;
            if (button) button.disabled = true;
            try {
                await apiRequest('/api/academic-periods/active', 'PUT', {
                    academic_year: document.getElementById('academic-year').value.trim(),
                    term: document.getElementById('academic-term').value,
                    start_date: document.getElementById('academic-start-date').value || null,
                    end_date: document.getElementById('academic-end-date').value || null
                });
                await loadClassState();
                renderAdminAcademic();
                showToast('Periode akademik berhasil diaktifkan.');
            } catch (error) {
                showToast(error.message || 'Periode akademik gagal disimpan.');
            } finally {
                if (button) button.disabled = false;
            }
        }

        async function saveKomtiCourseAssignments() {
            const komtiId = Number(document.getElementById('academic-komti-select').value);
            if (!komtiId) return showToast('Pilih akun Komti terlebih dahulu.');
            if (!activeAcademicPeriod) return showToast('Aktifkan periode akademik terlebih dahulu.');
            const button = document.getElementById('btn-save-komti-courses');
            button.disabled = true;
            try {
                await apiRequest('/api/academic-periods/assignments', 'PUT', {
                    komti_id: komtiId,
                    course_ids: academicSelectedCourseIds.map(Number)
                });
                await loadClassState();
                renderAdminAcademic();
                showToast('Penugasan mata kuliah Komti berhasil disimpan.');
            } catch (error) {
                showToast(error.message || 'Penugasan mata kuliah gagal disimpan.');
            } finally {
                button.disabled = false;
            }
        }

        function renderAdminLaporan() {
            document.getElementById('laporan-summary').innerHTML = `
                <div class="surface bg-white p-4 rounded-2xl border"><p class="text-xs text-slate-500 font-bold">Total</p><p class="text-2xl font-extrabold">${pengajuans.length}</p></div>
                <div class="surface bg-white p-4 rounded-2xl border"><p class="text-xs text-emerald-700 font-bold">Disetujui</p><p class="text-2xl font-extrabold">${pengajuans.filter(p=>p.status==='DISETUJUI').length}</p></div>
                <div class="surface bg-white p-4 rounded-2xl border"><p class="text-xs text-amber-700 font-bold">Menunggu</p><p class="text-2xl font-extrabold">${pengajuans.filter(p=>p.status.startsWith('MENUNGGU')).length}</p></div>
                <div class="surface bg-white p-4 rounded-2xl border"><p class="text-xs text-rose-700 font-bold">Ditolak/Batal</p><p class="text-2xl font-extrabold">${pengajuans.filter(p=>p.status.startsWith('DITOLAK')||p.status==='DIBATALKAN').length}</p></div>`;
            document.getElementById('table-admin-laporan').innerHTML = pengajuans.length === 0 ? `<tr><td colspan="5" class="py-8 text-center text-slate-500 text-sm">Belum ada data.</td></tr>` : pengajuans.map(p => {
                const r = ruangans.find(x=>x.id==p.ruangan_id), mk = mataKuliahs.find(x=>x.id==p.mk_id);
                const roomLabel = r ? r.kode : (p.ruangan_kode || '-');
                const courseLabel = mk ? mk.nama : (p.mk_nama || p.mk_kode || '-');
                return `<tr><td class="py-3 px-5 font-bold">${p.kode_booking}</td><td class="py-3 px-5">${p.pemohon}</td><td class="py-3 px-5">${roomLabel} • ${courseLabel}</td><td class="py-3 px-5">${p.tanggal} (${p.jam_mulai}-${p.jam_selesai})</td><td class="py-3 px-5">${getStatusBadge(p.status)}</td></tr>`;
            }).join('');
        }

        function getStatusBadge(s) {
            const m = {
                'MENUNGGU_DOSEN': ['Menunggu Dosen','bg-amber-100 text-amber-800'],
                'MENUNGGU_ADMIN': ['Menunggu Admin','bg-sky-100 text-sky-800'],
                'DISETUJUI': ['Disetujui','bg-emerald-100 text-emerald-800'],
                'DITOLAK_DOSEN': ['Ditolak Dosen','bg-rose-100 text-rose-800'],
                'DITOLAK_ADMIN': ['Ditolak Admin','bg-rose-100 text-rose-800'],
                'DIBATALKAN': ['Dibatalkan','bg-slate-200 text-slate-600']
            };
            const [l, c] = m[s] || [s,'bg-slate-100 text-slate-600'];
            return `<span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-bold ${c}">${l}</span>`;
        }
        function updateSidebarBadge() {
            const b = document.getElementById('sidebar-badge');
            const c = currentRole === 'dosen' ? pengajuans.filter(p=>p.status==='MENUNGGU_DOSEN').length : (currentRole === 'admin' ? pengajuans.filter(p=>p.status==='MENUNGGU_ADMIN').length : 0);
            b.textContent = c; b.classList.toggle('hidden', c === 0);
        }
        function renderNotifications() {
            document.getElementById('notif-badge').classList.toggle('hidden', !notifications.some(n => !n.read));
            document.getElementById('notif-list').innerHTML = notifications.length === 0 ? `<p class="text-xs text-slate-500 text-center py-8">Belum ada notifikasi.</p>` : notifications.map(n => `<div class="p-3 rounded-2xl border ${n.read?'border-slate-100':'border-teal-200 bg-teal-50/50'}"><p class="text-xs font-bold">${n.title}</p><p class="text-xs text-slate-600 mt-0.5">${n.msg}</p></div>`).join('');
        }
        function toggleNotifications() { document.getElementById('notif-panel').classList.toggle('hidden'); }
        async function markAllNotifRead() {
            try {
                await apiRequest('/api/notifications/read-all', 'POST');
                notifications.forEach(notification => notification.read = true);
                renderNotifications();
            } catch (error) {
                showToast(error.message || 'Status notifikasi gagal diperbarui.');
            }
        }
        function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
        function showToast(msg) {
            const t = document.getElementById('toast'); document.getElementById('toast-msg').textContent = msg;
            t.classList.remove('translate-y-20','opacity-0'); setTimeout(() => t.classList.add('translate-y-20','opacity-0'), 2800);
        }
    </script>
</body>
</html>
