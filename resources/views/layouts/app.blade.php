<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=2">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <title>@yield('title', 'Sistem Manajemen Percetakan') - Gemini Art</title>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme');
            const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const isDark = savedTheme === 'dark' || (!savedTheme && systemPrefersDark);
            if (isDark) {
                document.documentElement.classList.add('dark');
                document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', 'light');
            }
            if (localStorage.getItem('sidebar_collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed', 'sidebar-no-anim');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] dark:bg-[#0b0f19] text-slate-900 dark:text-slate-100 font-sans min-h-dvh flex antialiased selection:bg-amber-300 selection:text-black transition-colors duration-150">

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div id="sidebar-backdrop" 
         onclick="toggleSidebar()" 
         class="fixed inset-0 bg-black/50 z-40 lg:hidden hidden backdrop-blur-xs transition-opacity"></div>

    <!-- Left Sidebar (Soft Neo-Brutalism) -->
    <aside id="main-sidebar" 
           class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] h-dvh overflow-y-auto bg-white dark:bg-[#0c1222] border-r-[1.5px] border-slate-800 dark:border-slate-800 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-in-out">
        
        <!-- Top: Brand Header -->
        <div data-sidebar-brand class="h-20 px-5 border-b-[1.5px] border-slate-800 dark:border-slate-800 bg-white dark:bg-[#0c1222] flex items-center justify-between shrink-0">
            <a href="{{ route('dashboard') }}" title="Gemini Art — Dashboard" class="flex items-center gap-3 group text-decoration-none">
                <div class="w-11 h-11 bg-amber-200 border-[1.5px] border-slate-800 dark:border-slate-500 rounded-xl shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] flex items-center justify-center font-black text-xl group-hover:translate-x-[1px] group-hover:translate-y-[1px] transition-transform text-slate-900 shrink-0">
                    GA
                </div>
                <div data-sidebar-text>
                    <div class="flex items-center gap-1.5">
                        <span class="font-black text-lg tracking-tight text-slate-900 dark:text-white">GEMINI ART</span>
                    </div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Studio & Percetakan
                    </p>
                </div>
            </a>

            <!-- Mobile Close Button -->
            <button type="button" 
                    onclick="toggleSidebar()" 
                    class="lg:hidden p-1.5 rounded-lg border-[1.5px] border-slate-800 bg-rose-200 hover:bg-rose-300 font-black text-sm cursor-pointer shadow-[1px_1px_0px_0px_#0f172a]">
                <x-icon name="x" class="w-4 h-4 text-black" stroke-width="2.5" />
            </button>
        </div>

        <!-- Middle: Navigation Menus -->
        @php
            $navUser = Auth::user();
            if (request()->routeIs('orders.index') && isset($orders) && method_exists($orders, 'total')) {
                $sidebarOrderCount = $orders->total();
            } else {
                $sidebarOrderCount = $navUser->isOwner()
                    ? \App\Models\Order::count()
                    : \App\Models\Order::where('branch_id', $navUser->branch_id)->count();
            }
            $sidebarOrderLabel = $navUser->isOwner() ? 'Semua Order' : 'Order Cabang';

            $visOrders = $navUser->isSidebarMenuVisible('orders');
            $visCreateDesign = $navUser->isSidebarMenuVisible('create_design');
            $visPos = $navUser->isSidebarMenuVisible('pos');
            $visWorkdesk = $navUser->isSidebarMenuVisible('workdesk');
            $visCash = $navUser->isSidebarMenuVisible('cash');
            $visFinance = $navUser->isOwner() && $navUser->isSidebarMenuVisible('reports_finance');
            $visArchive = $navUser->isSidebarMenuVisible('archive');
            $visBranches = $navUser->isOwner() && $navUser->isSidebarMenuVisible('branches');
            $visUsers = $navUser->isOwner() && $navUser->isSidebarMenuVisible('users');

            $showGroupOps = $visCreateDesign || $visPos || $visWorkdesk;
            $showGroupFinance = $visCash || $visFinance || $visArchive;
            $showGroupAdmin = $visBranches || $visUsers;
        @endphp
        <div data-sidebar-nav class="flex-1 overflow-y-auto p-4 space-y-6">
            
            <!-- Group 1: Ringkasan & Order -->
            <div data-sidebar-group="main" class="space-y-1.5">
                <div data-sidebar-group-title class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    Menu Utama
                </div>

                <!-- Dashboard -->
                <a href="{{ route('dashboard') }}" 
                   data-sidebar-link
                   data-sidebar-menu-key="dashboard"
                   title="Dashboard"
                   class="group flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-black border-[1.5px] transition-all {{ request()->routeIs('dashboard') ? 'bg-amber-300 border-slate-800 dark:border-slate-500 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-slate-900' : 'border-transparent text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                    <div class="w-7 h-7 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-900 shrink-0 transition-transform group-hover:scale-105 {{ request()->routeIs('dashboard') ? 'bg-white keep-white dark:border-slate-500 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#334155]' : 'bg-amber-100 dark:bg-slate-800 dark:text-slate-400 group-hover:dark:text-amber-400 group-hover:dark:border-amber-400/50' }}">
                        <x-icon name="layout-dashboard" class="w-4 h-4" />
                    </div>
                    <span data-sidebar-text>Dashboard</span>
                </a>

                <!-- Semua Order / Order Cabang -->
                <a href="{{ route('orders.index') }}" 
                   data-sidebar-link
                   data-sidebar-menu-key="orders"
                   title="{{ $sidebarOrderLabel }} ({{ $sidebarOrderCount }})"
                   class="{{ $visOrders ? '' : 'hidden' }} group flex items-center justify-between px-3 py-2 rounded-xl text-xs font-black border-[1.5px] transition-all {{ request()->routeIs('orders.index') || request()->routeIs('orders.show') ? 'bg-amber-300 border-slate-800 dark:border-slate-500 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-slate-900' : 'border-transparent text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <div class="w-7 h-7 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-900 shrink-0 transition-transform group-hover:scale-105 {{ request()->routeIs('orders.index') || request()->routeIs('orders.show') ? 'bg-white keep-white dark:border-slate-500 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#334155]' : 'bg-amber-100 dark:bg-slate-800 dark:text-slate-400 group-hover:dark:text-amber-400 group-hover:dark:border-amber-400/50' }}">
                            <x-icon name="clipboard-list" class="w-4 h-4" />
                        </div>
                        <span data-sidebar-text>{{ $sidebarOrderLabel }}</span>
                    </div>
                    <span data-sidebar-badge data-live-sync="sidebar-orders-count" class="text-[10px] font-extrabold bg-white dark:bg-slate-800 border border-slate-400 dark:border-slate-500 px-1.5 py-0.2 rounded shadow-[1px_1px_0px_0px_#e2e8f0] dark:shadow-[1px_1px_0px_0px_#334155] text-slate-900 dark:text-slate-200 tabular-nums">
                        {{ $sidebarOrderCount }}
                    </span>
                </a>
            </div>

            <!-- Group 2: Operasional Kasir & Workdesk -->
            <div data-sidebar-group="ops" class="{{ $showGroupOps ? '' : 'hidden' }} space-y-1.5">
                <div data-sidebar-group-title class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    Operasional & Kasir
                </div>

                <!-- Order Desain Baru -->
                <a href="{{ route('orders.create-design') }}" 
                   data-sidebar-link
                   data-sidebar-menu-key="create_design"
                   title="Order Desain Baru"
                   class="{{ $visCreateDesign ? '' : 'hidden' }} group flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-black border-[1.5px] transition-all {{ request()->routeIs('orders.create-design') ? 'bg-sky-300 border-slate-800 dark:border-slate-500 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-slate-900' : 'border-transparent text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                    <div class="w-7 h-7 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-900 shrink-0 transition-transform group-hover:scale-105 {{ request()->routeIs('orders.create-design') ? 'bg-white keep-white dark:border-slate-500 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#334155]' : 'bg-sky-200 dark:bg-slate-800 dark:text-slate-400 group-hover:dark:text-sky-400 group-hover:dark:border-sky-400/50' }}">
                        <x-icon name="palette" class="w-4 h-4" />
                    </div>
                    <span data-sidebar-text>Order Desain Baru</span>
                </a>

                <!-- Kasir POS Ritel -->
                <a href="{{ route('pos.index') }}" 
                   data-sidebar-link
                   data-sidebar-menu-key="pos"
                   title="Kasir POS"
                   class="{{ $visPos ? '' : 'hidden' }} group flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-black border-[1.5px] transition-all {{ request()->routeIs('pos.*') ? 'bg-emerald-300 border-slate-800 dark:border-slate-500 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-slate-900' : 'border-transparent text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                    <div class="w-7 h-7 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-900 shrink-0 transition-transform group-hover:scale-105 {{ request()->routeIs('pos.*') ? 'bg-white keep-white dark:border-slate-500 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#334155]' : 'bg-emerald-200 dark:bg-slate-800 dark:text-slate-400 group-hover:dark:text-emerald-400 group-hover:dark:border-emerald-400/50' }}">
                        <x-icon name="shopping-cart" class="w-4 h-4" />
                    </div>
                    <span data-sidebar-text>Kasir POS</span>
                </a>

                <!-- Workdesk Desainer -->
                <a href="{{ route('workdesk.index') }}" 
                   data-sidebar-link
                   data-sidebar-menu-key="workdesk"
                   title="Workdesk Desainer"
                   class="{{ $visWorkdesk ? '' : 'hidden' }} group flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-black border-[1.5px] transition-all {{ request()->routeIs('workdesk.*') ? 'bg-blue-300 border-slate-800 dark:border-slate-500 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-slate-900' : 'border-transparent text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                    <div class="w-7 h-7 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-900 shrink-0 transition-transform group-hover:scale-105 {{ request()->routeIs('workdesk.*') ? 'bg-white keep-white dark:border-slate-500 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#334155]' : 'bg-blue-200 dark:bg-slate-800 dark:text-slate-400 group-hover:dark:text-blue-400 group-hover:dark:border-blue-400/50' }}">
                        <x-icon name="layers" class="w-4 h-4" />
                    </div>
                    <span data-sidebar-text>Workdesk Desainer</span>
                </a>
            </div>

            <!-- Group 3: Finansial & Arsip Cloud -->
            <div data-sidebar-group="finance" class="{{ $showGroupFinance ? '' : 'hidden' }} space-y-1.5">
                <div data-sidebar-group-title class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    Keuangan & Arsip
                </div>

                <!-- Buku Kas & Mutasi -->
                <a href="{{ route('cash.index') }}" 
                   data-sidebar-link
                   data-sidebar-menu-key="cash"
                   title="Buku Kas & Mutasi"
                   class="{{ $visCash ? '' : 'hidden' }} group flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-black border-[1.5px] transition-all {{ request()->routeIs('cash.*') ? 'bg-purple-300 border-slate-800 dark:border-slate-500 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-slate-900' : 'border-transparent text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                    <div class="w-7 h-7 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-900 shrink-0 transition-transform group-hover:scale-105 {{ request()->routeIs('cash.*') ? 'bg-white keep-white dark:border-slate-500 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#334155]' : 'bg-purple-200 dark:bg-slate-800 dark:text-slate-400 group-hover:dark:text-purple-400 group-hover:dark:border-purple-400/50' }}">
                        <x-icon name="wallet" class="w-4 h-4" />
                    </div>
                    <span data-sidebar-text>Buku Kas & Mutasi</span>
                </a>

                <!-- Laporan Keuangan (Khusus Owner) -->
                @if($navUser->isOwner())
                <a href="{{ route('reports.finance') }}" 
                   data-sidebar-link
                   data-sidebar-menu-key="reports_finance"
                   title="Laporan Keuangan"
                   class="{{ $visFinance ? '' : 'hidden' }} group flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-black border-[1.5px] transition-all {{ request()->routeIs('reports.finance*') ? 'bg-emerald-300 border-slate-800 dark:border-slate-500 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-slate-900' : 'border-transparent text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                    <div class="w-7 h-7 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-900 shrink-0 transition-transform group-hover:scale-105 {{ request()->routeIs('reports.finance*') ? 'bg-white keep-white dark:border-slate-500 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#334155]' : 'bg-emerald-200 dark:bg-slate-800 dark:text-slate-400 group-hover:dark:text-emerald-400 group-hover:dark:border-emerald-400/50' }}">
                        <x-icon name="bar-chart-3" class="w-4 h-4" />
                    </div>
                    <span data-sidebar-text>Laporan Keuangan</span>
                </a>
                @endif

                <!-- Arsip Cloud (S3/R2) -->
                <a href="{{ route('archive.index') }}" 
                   data-sidebar-link
                   data-sidebar-menu-key="archive"
                   title="Arsip Cloud"
                   class="{{ $visArchive ? '' : 'hidden' }} group flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-black border-[1.5px] transition-all {{ request()->routeIs('archive.*') ? 'bg-yellow-200 border-slate-800 dark:border-slate-500 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-slate-900' : 'border-transparent text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                    <div class="w-7 h-7 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-900 shrink-0 transition-transform group-hover:scale-105 {{ request()->routeIs('archive.*') ? 'bg-white keep-white dark:border-slate-500 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#334155]' : 'bg-amber-200 dark:bg-slate-800 dark:text-slate-400 group-hover:dark:text-amber-400 group-hover:dark:border-amber-400/50' }}">
                        <x-icon name="archive" class="w-4 h-4" />
                    </div>
                    <span data-sidebar-text>Arsip Cloud</span>
                </a>
            </div>

            <!-- Group 4: Administrasi & Cabang (Khusus Owner) -->
            @if($navUser->isOwner())
            <div data-sidebar-group="admin" class="{{ $showGroupAdmin ? '' : 'hidden' }} space-y-1.5 pt-1">
                <div data-sidebar-group-title class="px-3 text-[10px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    Administrasi & Cabang
                </div>

                <!-- Kelola Cabang -->
                <a href="{{ route('branches.index') }}" 
                   data-sidebar-link
                   data-sidebar-menu-key="branches"
                   title="Kelola Cabang"
                   class="{{ $visBranches ? '' : 'hidden' }} group flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-black border-[1.5px] transition-all {{ request()->routeIs('branches.*') ? 'bg-rose-300 border-slate-800 dark:border-slate-500 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-slate-900' : 'border-transparent text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                    <div class="w-7 h-7 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-900 shrink-0 transition-transform group-hover:scale-105 {{ request()->routeIs('branches.*') ? 'bg-white keep-white dark:border-slate-500 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#334155]' : 'bg-rose-200 dark:bg-slate-800 dark:text-slate-400 group-hover:dark:text-rose-400 group-hover:dark:border-rose-400/50' }}">
                        <x-icon name="building-2" class="w-4 h-4" />
                    </div>
                    <span data-sidebar-text>Kelola Cabang</span>
                </a>

                <!-- Kelola Staf / Karyawan -->
                <a href="{{ route('users.index') }}" 
                   data-sidebar-link
                   data-sidebar-menu-key="users"
                   title="Kelola Staf"
                   class="{{ $visUsers ? '' : 'hidden' }} group flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-black border-[1.5px] transition-all {{ request()->routeIs('users.*') ? 'bg-indigo-300 border-slate-800 dark:border-slate-500 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-slate-900' : 'border-transparent text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                    <div class="w-7 h-7 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-900 shrink-0 transition-transform group-hover:scale-105 {{ request()->routeIs('users.*') ? 'bg-white keep-white dark:border-slate-500 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#334155]' : 'bg-indigo-200 dark:bg-slate-800 dark:text-slate-400 group-hover:dark:text-indigo-400 group-hover:dark:border-indigo-400/50' }}">
                        <x-icon name="users" class="w-4 h-4" />
                    </div>
                    <span data-sidebar-text>Kelola Staf</span>
                </a>
            </div>
            @endif

        </div>

        <!-- Bottom: Realtime Branch Drawer Widget & User Account Card -->
        <div data-sidebar-footer class="p-4 border-t-[1.5px] border-slate-800 dark:border-slate-800 bg-slate-50 dark:bg-[#0c1222] space-y-3 shrink-0">
            
            <!-- Realtime Branch Drawer Widget -->
            @php
                $user = Auth::user();
                $isOwner = $user->isOwner();
                if ($isOwner) {
                    $activeBalance = \App\Models\CashMovement::drawerBalance();
                    $branchLabel = "PUSAT (SEMUA CABANG)";
                } else {
                    $activeBalance = $user->branch ? $user->branch->activeCashBalance() : 0;
                    $branchLabel = $user->branch ? ($user->branch->code . ' - ' . $user->branch->name) : 'CABANG';
                }
            @endphp
            <div data-sidebar-cash-card
                 title="Saldo Kas Laci ({{ $branchLabel }}): Rp {{ number_format($activeBalance, 0, ',', '.') }}"
                 class="p-3 bg-white dark:bg-[#0c1222] border-[1.5px] border-slate-800 dark:border-slate-500 rounded-xl shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] text-xs">
                <div data-sidebar-cash-expanded>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-[9px] font-black uppercase text-slate-500 dark:text-slate-400 truncate max-w-[130px]">
                            {{ $branchLabel }}
                        </span>
                        <span class="w-2 h-2 rounded-full {{ $isOwner ? 'bg-purple-600' : 'bg-emerald-500' }}"></span>
                    </div>
                    <div class="text-[10px] text-slate-600 dark:text-slate-400 font-bold flex items-center gap-1.5">
                        <x-icon name="coins" class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" />
                        Saldo Kas Laci:
                    </div>
                    <div class="text-sm font-black text-slate-900 dark:text-white">
                        Rp {{ number_format($activeBalance, 0, ',', '.') }}
                    </div>
                </div>
                <div data-sidebar-cash-mini class="hidden relative items-center justify-center">
                    <x-icon name="coins" class="w-4 h-4 text-amber-600 dark:text-amber-400" />
                    <span class="absolute -top-1 -right-1 w-2 h-2 rounded-full {{ $isOwner ? 'bg-purple-500' : 'bg-emerald-500' }}"></span>
                </div>
            </div>

            <!-- User Info Pill & Quick Switch / Logout -->
            <div data-sidebar-user-card class="p-2.5 bg-white dark:bg-[#0c1222] border-[1.5px] border-slate-800 dark:border-slate-500 rounded-xl shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#334155] flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <div title="{{ $user->name }} ({{ ucfirst($user->role) }})" class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-500 bg-amber-200 flex items-center justify-center font-black text-xs shrink-0 text-slate-900">
                        {{ substr($user->name, 0, 2) }}
                    </div>
                    <div data-sidebar-text class="min-w-0">
                        <div class="text-xs font-black text-slate-900 dark:text-white truncate leading-tight">{{ $user->name }}</div>
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">{{ $user->role }}</div>
                    </div>
                </div>

                <div data-sidebar-user-actions class="flex items-center gap-1.5 shrink-0">
                    <!-- Sidebar Menu Settings Trigger -->
                    <button type="button"
                            onclick="openSidebarSettingsModal()"
                            title="Atur Menu Sidebar"
                            aria-label="Atur Menu Sidebar"
                            class="p-1.5 bg-slate-100 hover:bg-amber-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:border-slate-500 dark:text-slate-300 border border-slate-800 rounded-lg text-slate-800 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#334155] active:translate-x-[1px] active:translate-y-[1px] cursor-pointer transition-colors">
                        <x-icon name="settings" class="w-3.5 h-3.5" />
                    </button>

                    <!-- Logout button (opens confirmation modal) -->
                    <button type="button" 
                            onclick="document.getElementById('logout-confirm-modal').showModal()"
                            title="Keluar"
                            aria-label="Keluar dari akun"
                            class="p-1.5 bg-rose-200 hover:bg-rose-300 dark:bg-rose-500/20 dark:hover:bg-rose-500/30 dark:border-slate-500 dark:text-rose-300 border border-slate-800 rounded-lg text-slate-900 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#334155] active:translate-x-[1px] active:translate-y-[1px] cursor-pointer transition-colors">
                        <x-icon name="log-out" class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>

        </div>

    </aside>

    <!-- Main Content Wrapper (Shifted right by w-72 on desktop; expands to 100% when sidebar collapsed) -->
    <div id="main-content-wrapper" class="flex-1 lg:pl-72 flex flex-col min-h-screen min-w-0 transition-[padding] duration-200 ease-in-out">
        
        <!-- Top Minimal Utility Bar -->
        <header class="h-16 sm:h-20 bg-white dark:bg-[#0c1222] border-b-[1.5px] border-slate-800 dark:border-slate-800 sticky top-0 z-30 px-3.5 sm:px-6 lg:px-8 flex items-center justify-between transition-colors duration-150">
            
            <!-- Left: Universal Sidebar Toggle (Mobile Drawer & Desktop Collapse) + Page Title -->
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <button type="button" 
                        id="sidebar-toggle-btn"
                        onclick="toggleSidebar()" 
                        aria-label="Tampilkan / Sembunyikan Menu"
                        aria-controls="main-sidebar"
                        aria-expanded="true"
                        title="Tampilkan / Sembunyikan Sidebar (Ctrl+B)"
                        class="p-2 rounded-xl border-[1.5px] border-slate-800 dark:border-slate-500 bg-amber-300 hover:bg-amber-400 lg:bg-slate-100 lg:hover:bg-amber-200 dark:lg:bg-slate-800 dark:lg:hover:bg-slate-700 active:translate-x-[1px] active:translate-y-[1px] shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#334155] cursor-pointer shrink-0 transition-colors">
                    <x-icon name="menu" class="w-4 h-4 sm:w-5 sm:h-5 text-slate-900 dark:lg:text-slate-200" stroke-width="2.5" />
                </button>

                <div class="min-w-0">
                    <h2 class="font-black text-xs sm:text-base text-slate-900 dark:text-white tracking-tight truncate">
                        @yield('title', 'Gemini Art')
                    </h2>
                </div>
            </div>

            <!-- Right: Theme Switcher & Indonesian Date -->
            <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                <!-- Theme Toggle Switcher -->
                <button type="button" 
                        id="theme-toggle-btn"
                        onclick="toggleTheme()"
                        aria-label="Toggle Dark/Light Mode"
                        class="inline-flex items-center gap-1.5 text-xs font-black px-2.5 sm:px-3 py-1.5 rounded-xl border-[1.5px] border-slate-800 bg-amber-200 hover:bg-amber-300 text-slate-900 dark:bg-slate-800 dark:border-slate-500 dark:text-amber-400 dark:hover:bg-slate-700 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#334155] cursor-pointer transition-all active:translate-x-[1px] active:translate-y-[1px]">
                    <span class="dark:hidden flex items-center gap-1.5">
                        <x-icon name="moon" class="w-3.5 h-3.5 text-slate-800" stroke-width="2.5" />
                        <!-- <span class="hidden sm:inline">GELAP</span> -->
                    </span>
                    <span class="hidden dark:flex items-center gap-1.5">
                        <x-icon name="sun" class="w-3.5 h-3.5 text-amber-400" stroke-width="2.5" />
                        <!-- <span class="hidden sm:inline text-amber-300">TERANG</span> -->
                    </span>
                </button>

                <!-- Date Capsule (Hidden on small mobile screens to prevent overflow) -->
                <span class="hidden md:inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800/80 border-[1.5px] border-slate-700 dark:border-slate-500 px-3 py-1.5 rounded-xl shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#334155]">
                    <x-icon name="calendar" class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" />
                    <span>{{ \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM Y') }}</span>
                </span>
            </div>

        </header>

        <!-- Main Workspace Area (Full-Width Fluid Responsive) -->
        <main class="flex-1 w-full px-3.5 sm:px-6 lg:px-8 py-4 sm:py-6">

            <!-- Flash Notifications (Auto-dismiss with pause on hover) -->
            @if(session('success'))
            <div data-flash-alert data-auto-dismiss="4000" role="status" class="relative overflow-hidden mb-4 p-3 bg-emerald-100 border-[1.5px] border-slate-900 rounded-xl shadow-[2px_2px_0px_0px_#0f172a] flex items-center justify-between gap-3 transition-all duration-300">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-7 h-7 rounded-lg bg-emerald-400 border border-slate-900 shadow-[1px_1px_0px_0px_#0f172a] flex items-center justify-center text-slate-950 shrink-0">
                        <x-icon name="check-circle-2" class="w-4 h-4" stroke-width="2.5" />
                    </div>
                    <p class="font-extrabold text-xs sm:text-sm text-slate-900 leading-snug">{{ session('success') }}</p>
                </div>
                <button type="button" onclick="dismissFlashAlert(this.closest('[data-flash-alert]'))" aria-label="Tutup notifikasi" class="w-6 h-6 shrink-0 rounded-md border border-slate-900 bg-white hover:bg-slate-100 font-black text-xs text-slate-700 flex items-center justify-center cursor-pointer shadow-[1px_1px_0px_0px_#0f172a] active:translate-x-[0.5px] active:translate-y-[0.5px]">✕</button>
                <div data-flash-progress class="absolute bottom-0 left-0 h-0.5 bg-emerald-600/70 w-full origin-left"></div>
            </div>
            @endif

            @if(session('info'))
            <div data-flash-alert data-auto-dismiss="4500" role="status" class="relative overflow-hidden mb-4 p-3 bg-sky-100 border-[1.5px] border-slate-900 rounded-xl shadow-[2px_2px_0px_0px_#0f172a] flex items-center justify-between gap-3 transition-all duration-300">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-7 h-7 rounded-lg bg-sky-300 border border-slate-900 shadow-[1px_1px_0px_0px_#0f172a] flex items-center justify-center text-slate-950 shrink-0">
                        <x-icon name="info" class="w-4 h-4" stroke-width="2.5" />
                    </div>
                    <p class="font-extrabold text-xs sm:text-sm text-slate-900 leading-snug">{{ session('info') }}</p>
                </div>
                <button type="button" onclick="dismissFlashAlert(this.closest('[data-flash-alert]'))" aria-label="Tutup notifikasi" class="w-6 h-6 shrink-0 rounded-md border border-slate-900 bg-white hover:bg-slate-100 font-black text-xs text-slate-700 flex items-center justify-center cursor-pointer shadow-[1px_1px_0px_0px_#0f172a] active:translate-x-[0.5px] active:translate-y-[0.5px]">✕</button>
                <div data-flash-progress class="absolute bottom-0 left-0 h-0.5 bg-sky-600/70 w-full origin-left"></div>
            </div>
            @endif

            @if(session('error') || $errors->any())
            <div data-flash-alert data-auto-dismiss="7000" role="alert" class="relative overflow-hidden mb-4 p-3.5 bg-rose-100 border-[1.5px] border-slate-900 rounded-xl shadow-[2px_2px_0px_0px_#0f172a] transition-all duration-300">
                <div class="flex items-center justify-between gap-3 {{ $errors->any() ? 'mb-2' : '' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-7 h-7 rounded-lg bg-rose-400 border border-slate-900 shadow-[1px_1px_0px_0px_#0f172a] flex items-center justify-center text-white shrink-0">
                            <x-icon name="alert-triangle" class="w-4 h-4 text-white" stroke-width="2.5" />
                        </div>
                        <p class="font-black text-xs sm:text-sm text-slate-900 leading-snug">{{ session('error') ?? 'Terjadi kesalahan pada input data:' }}</p>
                    </div>
                    <button type="button" onclick="dismissFlashAlert(this.closest('[data-flash-alert]'))" aria-label="Tutup notifikasi" class="w-6 h-6 shrink-0 rounded-md border border-slate-900 bg-white hover:bg-slate-100 font-black text-xs text-slate-700 flex items-center justify-center cursor-pointer shadow-[1px_1px_0px_0px_#0f172a] active:translate-x-[0.5px] active:translate-y-[0.5px]">✕</button>
                </div>
                @if($errors->any())
                <ul class="list-disc list-inside text-xs font-bold text-rose-950 pl-9 space-y-1">
                    @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                    @endforeach
                </ul>
                @endif
                <div data-flash-progress class="absolute bottom-0 left-0 h-0.5 bg-rose-600/70 w-full origin-left"></div>
            </div>
            @endif

            <!-- Content Slot -->
            @yield('content')

        </main>

        <!-- Minimal Footer -->
        <footer class="bg-white dark:bg-[#0c1222] border-t-[1.5px] border-slate-800 dark:border-slate-800 py-3.5 mt-auto transition-colors duration-150">
            <div class="w-full px-4 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-1 text-xs font-semibold text-slate-500 dark:text-slate-400 text-center sm:text-left">
                <div>
                    <strong class="text-slate-700 dark:text-slate-200">Gemini Art Multi-Cabang</strong> &bull; ERP Percetakan & Studio Desain
                </div>
                <div class="flex items-center gap-2 text-[11px] text-slate-400 dark:text-slate-500">
                    <button type="button"
                            onclick="window.openWhatsNewModal && window.openWhatsNewModal()"
                            title="Lihat catatan pembaruan"
                            class="font-mono font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:underline underline-offset-4 cursor-pointer transition-colors">
                        v{{ config('changelog.version', '1.1.0') }}
                    </button>
                    <span aria-hidden="true">&bull;</span>
                    <span>&copy; {{ date('Y') }} Gemini Art. Hak cipta dilindungi.</span>
                </div>
            </div>
        </footer>

    </div>

    @if(app()->environment(['local', 'testing']))
    <!-- Quick Role Switcher Modal (Local/Testing Only) -->
    <dialog id="quick-switch-modal" closedby="any" class="p-0 bg-transparent max-w-md w-full m-auto border-none outline-none overflow-visible">
        <div class="neo-box p-6 bg-white dark:bg-[#0c1222] w-full mx-auto shadow-[4px_4px_0px_0px_#0f172a] dark:shadow-[4px_4px_0px_0px_#000000] rounded-2xl border-2 border-slate-900 dark:border-slate-700 overflow-visible">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 bg-amber-300 border-[1.5px] border-slate-800 shadow-[1px_1px_0px_0px_#0f172a] rounded-lg flex items-center justify-center text-slate-900">
                        <x-icon name="refresh-cw" class="w-4 h-4" />
                    </div>
                    <h3 class="font-extrabold text-lg text-slate-900 dark:text-white">Beralih Akun (Role Switcher)</h3>
                </div>
                <form method="dialog">
                    <button class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 shadow-[1.5px_1.5px_0px_0px_#0f172a] bg-rose-100 dark:bg-rose-900/40 hover:bg-rose-200 dark:hover:bg-rose-800/60 font-bold text-slate-700 dark:text-rose-300 text-base flex items-center justify-center cursor-pointer">
                        ✕
                    </button>
                </form>
            </div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-4">Pilih peran akun untuk menguji alur kasir cabang, workdesk desainer, atau command center owner:</p>
            
            <div class="space-y-2.5">
                @php
                    $allUsers = \App\Models\User::with('branch')->get();
                @endphp
                @foreach($allUsers as $u)
                <form method="POST" action="{{ route('quick-login') }}">
                    @csrf
                    <input type="hidden" name="user_id" value="{{ $u->id }}">
                    <button type="submit" 
                            class="w-full text-left p-3 rounded-xl border-[1.5px] border-slate-800 dark:border-slate-700 {{ $u->id === Auth::id() ? 'bg-amber-100/90 dark:bg-amber-400/20 shadow-[2.5px_2.5px_0px_0px_#0f172a] dark:shadow-[2.5px_2.5px_0px_0px_#000000]' : 'bg-slate-50 dark:bg-slate-900/80 hover:bg-amber-50 dark:hover:bg-slate-800 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000]' }} active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all flex items-center justify-between cursor-pointer">
                        <div>
                            <div class="font-extrabold text-sm text-slate-900 dark:text-white flex items-center gap-2">
                                {{ $u->name }}
                                @if($u->id === Auth::id())
                                    <span class="text-[10px] bg-emerald-400 border-[1.5px] border-slate-800 px-1.5 py-0.2 rounded font-black uppercase shadow-[1px_1px_0px_0px_#0f172a] text-slate-950">Aktif</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                                {{ $u->branch ? $u->branch->name : 'Multi-Cabang (Pusat)' }}
                            </div>
                        </div>
                        <span class="text-xs font-bold uppercase px-2 py-1 rounded-md border-[1.5px] border-slate-800 shadow-[1px_1px_0px_0px_#0f172a] {{ $u->role === 'owner' ? 'bg-purple-200 text-purple-900' : ($u->role === 'cashier' ? 'bg-emerald-200 text-emerald-900' : 'bg-blue-200 text-blue-900') }}">
                            {{ $u->role }}
                        </span>
                    </button>
                </form>
                @endforeach
            </div>

            <div class="mt-5 pt-3 border-t border-slate-200 dark:border-slate-800 text-right">
                <form method="dialog">
                    <button type="submit" class="neo-btn bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 text-xs py-2 px-4 cursor-pointer">Tutup</button>
                </form>
            </div>
        </div>
    </dialog>
    @endif

    <!-- Global Vendor Dispatch Modal -->
    <x-vendor-dispatch-modal />

    <!-- Global Delete Asset Confirmation Modal -->
    <x-delete-asset-modal />

    <!-- Global What's New / Release Notes Modal -->
    <x-whats-new-modal />

    <!-- Global Sidebar Menu Preferences Modal -->
    <x-sidebar-settings-modal />

    <!-- Global Logout Confirmation Modal -->
    <dialog id="logout-confirm-modal" closedby="any" class="p-0 bg-transparent max-w-sm w-full m-auto border-none outline-none overflow-visible">
        <div class="neo-box p-5 bg-white dark:bg-[#0c1222] w-full mx-auto shadow-[4px_4px_0px_0px_#0f172a] dark:shadow-[4px_4px_0px_0px_#000000] rounded-2xl border-2 border-slate-900 dark:border-slate-700 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-950/50 border-[1.5px] border-rose-500/70 flex items-center justify-center text-rose-700 dark:text-rose-400 shrink-0">
                    <x-icon name="log-out" class="w-5 h-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="font-black text-base text-slate-900 dark:text-white leading-tight">Keluar dari Akun?</h3>
                    <p class="text-xs font-medium text-slate-600 dark:text-slate-400 mt-1 leading-relaxed">
                        Anda sedang masuk sebagai <strong class="text-slate-900 dark:text-slate-200">{{ Auth::user()->name }}</strong>. Yakin ingin mengakhiri sesi sekarang?
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button"
                        onclick="document.getElementById('logout-confirm-modal').close()"
                        class="h-9 rounded-xl border-[1.5px] border-slate-300 dark:border-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold cursor-pointer transition-colors">
                    Batal
                </button>
                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <button type="submit"
                            class="w-full h-9 rounded-xl border-[1.5px] border-slate-900 dark:border-rose-500/70 bg-rose-400 hover:bg-rose-500 dark:bg-rose-600 dark:hover:bg-rose-500 text-slate-950 dark:text-white text-xs font-black inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all">
                        <x-icon name="log-out" class="w-3.5 h-3.5" />
                        <span>Ya, Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </dialog>

    <!-- Global File Preview Modal (Soft Neo-Brutalism Lightbox) -->
    <dialog id="file-preview-modal" closedby="any" class="p-0 bg-transparent max-w-4xl w-full m-auto border-none outline-none overflow-visible">
        <div class="neo-box p-4 sm:p-5 bg-white dark:bg-[#0c1222] w-full mx-auto shadow-[6px_6px_0px_0px_#0f172a] dark:shadow-[6px_6px_0px_0px_#000000] rounded-2xl border-2 border-slate-900 dark:border-slate-700 overflow-hidden flex flex-col max-h-[88dvh] sm:max-h-[90vh]">
            
            <!-- Modal Header -->
            <div class="flex flex-wrap sm:flex-nowrap items-center justify-between pb-3 sm:pb-3.5 border-b-2 border-slate-900 dark:border-slate-800 gap-2.5 sm:gap-3 shrink-0">
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
                    <span id="preview-badge" class="text-[10px] font-black uppercase px-2 py-0.5 rounded border border-slate-900 bg-amber-200 shrink-0 text-slate-900">
                        File Arsip
                    </span>
                    <div class="min-w-0">
                        <h3 id="preview-filename" class="font-black font-mono text-xs sm:text-base text-slate-900 dark:text-white truncate">
                            filename.ext
                        </h3>
                        <span id="preview-filesize" class="text-[11px] sm:text-xs font-mono text-slate-500 dark:text-slate-400 font-bold block mt-0.5">
                            0 KB
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <!-- Open in new tab button -->
                    <a id="preview-tab-btn" href="#" target="_blank" title="Buka di Tab Baru" class="neo-btn bg-sky-100 hover:bg-sky-200 text-slate-900 text-xs py-1.5 px-2.5 sm:px-3 flex items-center gap-1.5 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000]">
                        <x-icon name="external-link" class="w-3.5 h-3.5" />
                        <span class="hidden sm:inline">Tab Baru</span>
                    </a>

                    <!-- Direct Download button -->
                    <a id="preview-download-btn" href="#" title="Download Berkas" class="neo-btn bg-amber-300 hover:bg-amber-400 text-slate-900 text-xs py-1.5 px-2.5 sm:px-3 flex items-center gap-1.5 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000]">
                        <x-icon name="download" class="w-3.5 h-3.5" />
                        <span class="hidden sm:inline">Download</span>
                    </a>

                    <!-- Close button -->
                    <button type="button" onclick="closeFilePreview()" aria-label="Tutup" class="w-8 h-8 rounded-lg border-2 border-slate-900 bg-rose-200 hover:bg-rose-300 font-black text-sm flex items-center justify-center cursor-pointer shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none text-slate-900">
                        ✕
                    </button>
                </div>
            </div>

            <!-- Modal Body (Preview Content Area) -->
            <div class="flex-1 overflow-auto p-4 bg-slate-950/5 dark:bg-slate-950/40 flex items-center justify-center min-h-[350px] relative">
                
                <!-- Loading State (High-Contrast SVG Spinner for Light & Dark Mode) -->
                <div id="preview-loader" class="flex flex-col items-center justify-center p-8 space-y-3.5 text-center" role="status" aria-live="polite">
                    <div class="relative w-14 h-14 flex items-center justify-center">
                        <svg class="w-14 h-14 animate-spin" viewBox="0 0 56 56" fill="none" aria-hidden="true">
                            <circle cx="28" cy="28" r="23" stroke-width="4.5" class="stroke-slate-200 dark:stroke-slate-700/80" />
                            <path d="M28 5 A23 23 0 0 1 51 28" stroke-width="4.5" stroke-linecap="round" class="stroke-amber-400" />
                            <path d="M51 28 A23 23 0 0 1 44.26 44.26" stroke-width="4.5" stroke-linecap="round" class="stroke-slate-900 dark:stroke-sky-400" />
                        </svg>
                        <x-icon name="cloud" class="w-5 h-5 text-slate-800 dark:text-amber-300 absolute" />
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs font-black text-slate-900 dark:text-white tracking-wide">Mengunduh Pratinjau dari Cloud Storage...</p>
                        <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 font-mono" id="preview-loader-filename">Memuat berkas...</p>
                    </div>
                </div>

                <!-- Error State -->
                <div id="preview-container-error" class="hidden text-center p-8 max-w-md mx-auto space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-rose-100 dark:bg-rose-950/60 border-2 border-slate-900 dark:border-rose-500/60 flex items-center justify-center mx-auto shadow-[2.5px_2.5px_0px_0px_#0f172a]">
                        <x-icon name="alert-triangle" class="w-7 h-7 text-rose-600 dark:text-rose-400" />
                    </div>
                    <div>
                        <h4 class="font-black text-base text-slate-900 dark:text-white">Gagal Memuat Pratinjau</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                            Terjadi kendala saat memuat berkas langsung di browser. Anda tetap dapat membukanya melalui tombol tab baru atau download langsung.
                        </p>
                    </div>
                    <div class="flex items-center justify-center gap-2 pt-1">
                        <a id="preview-error-tab-btn" href="#" target="_blank" class="neo-btn bg-sky-200 hover:bg-sky-300 text-xs py-2 px-3.5 font-bold text-slate-900">
                            Buka di Tab Baru
                        </a>
                        <a id="preview-error-download-btn" href="#" class="neo-btn bg-amber-300 hover:bg-amber-400 text-xs py-2 px-3.5 font-black text-slate-900">
                            Download File
                        </a>
                    </div>
                </div>

                <!-- Image Viewer -->
                <div id="preview-container-img" class="hidden w-full h-full flex items-center justify-center">
                    <img id="preview-img-element" src="" alt="Pratinjau File" class="max-h-[65vh] max-w-full object-contain rounded-xl border-2 border-slate-900 shadow-[3px_3px_0px_0px_#0f172a] bg-white transition-opacity duration-300 opacity-0">
                </div>

                <!-- PDF Viewer -->
                <div id="preview-container-pdf" class="hidden w-full h-full">
                    <iframe id="preview-pdf-element" src="" class="w-full h-[65vh] rounded-xl border-2 border-slate-900 bg-white"></iframe>
                </div>

                <!-- Non-previewable / Vector / RAW File Fallback -->
                <div id="preview-container-fallback" class="hidden text-center p-8 max-w-md mx-auto space-y-3">
                    <div class="w-16 h-16 rounded-2xl bg-amber-100 dark:bg-amber-950/60 border-2 border-slate-900 dark:border-amber-400/60 flex items-center justify-center mx-auto shadow-[2.5px_2.5px_0px_0px_#0f172a]">
                        <x-icon name="file" class="w-8 h-8 text-amber-800 dark:text-amber-300" />
                    </div>
                    <div>
                        <h4 class="font-black text-base text-slate-900 dark:text-white">Format File Khusus Produksi</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                            Format berkas ini (<span id="preview-fallback-ext" class="font-mono font-bold uppercase text-slate-900 dark:text-amber-300">FILE</span>) adalah file mentah percetakan. Gunakan tombol download di atas untuk membukanya pada software CorelDRAW, Photoshop, atau Illustrator.
                        </p>
                    </div>
                    <a id="preview-fallback-download" href="#" class="inline-flex neo-btn bg-emerald-300 hover:bg-emerald-400 text-xs py-2 px-4 font-black text-slate-950 gap-2">
                        <x-icon name="download" class="w-4 h-4" />
                        <span>Download Berkas Ini</span>
                    </a>
                </div>
            </div>

        </div>
    </dialog>

    <!-- Universal Sidebar Toggle Script (Mobile Drawer + Desktop Collapse) & Global File Preview Scripts -->
    <script>
    function toggleSidebar() {
        const isDesktop = window.matchMedia('(min-width: 1024px)').matches;
        const sidebar = document.getElementById('main-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const toggleBtn = document.getElementById('sidebar-toggle-btn');

        if (isDesktop) {
            document.documentElement.classList.remove('sidebar-no-anim');
            const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebar_collapsed', collapsed ? '1' : '0');
            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            return;
        }

        const isOpen = !sidebar.classList.contains('-translate-x-full');

        if (isOpen) {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
        } else {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Re-enable smooth animations after initial zero-FOUC paint
        requestAnimationFrame(() => {
            document.documentElement.classList.remove('sidebar-no-anim');
        });

        const toggleBtn = document.getElementById('sidebar-toggle-btn');
        if (toggleBtn && window.matchMedia('(min-width: 1024px)').matches) {
            const collapsed = document.documentElement.classList.contains('sidebar-collapsed');
            toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        }
    });

    // Keyboard shortcut Ctrl+B / Cmd+B to toggle sidebar on Desktop
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'b') {
            const tag = (e.target?.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable) {
                return;
            }
            if (window.matchMedia('(min-width: 1024px)').matches) {
                e.preventDefault();
                toggleSidebar();
            }
        }
    });

    function openFilePreview(url, fileName, fileSize, badgeText, fileKind, downloadUrl) {
        const modal = document.getElementById('file-preview-modal');
        if (!modal) return;

        document.getElementById('preview-filename').textContent = fileName;
        document.getElementById('preview-filesize').textContent = fileSize;
        document.getElementById('preview-badge').textContent = badgeText;
        document.getElementById('preview-tab-btn').href = url;
        document.getElementById('preview-download-btn').href = downloadUrl;
        document.getElementById('preview-fallback-download').href = downloadUrl;

        const errorTabBtn = document.getElementById('preview-error-tab-btn');
        const errorDownloadBtn = document.getElementById('preview-error-download-btn');
        if (errorTabBtn) errorTabBtn.href = url;
        if (errorDownloadBtn) errorDownloadBtn.href = downloadUrl;

        const loader = document.getElementById('preview-loader');
        const loaderFilename = document.getElementById('preview-loader-filename');
        if (loaderFilename) loaderFilename.textContent = fileName + ' (' + fileSize + ')';

        const imgContainer = document.getElementById('preview-container-img');
        const pdfContainer = document.getElementById('preview-container-pdf');
        const fallbackContainer = document.getElementById('preview-container-fallback');
        const errorContainer = document.getElementById('preview-container-error');
        const imgEl = document.getElementById('preview-img-element');
        const pdfEl = document.getElementById('preview-pdf-element');

        // Reset display states
        loader.classList.remove('hidden');
        imgContainer.classList.add('hidden');
        pdfContainer.classList.add('hidden');
        fallbackContainer.classList.add('hidden');
        if (errorContainer) errorContainer.classList.add('hidden');

        if (fileKind === 'image') {
            imgEl.classList.add('opacity-0');
            imgEl.classList.remove('opacity-100');

            imgEl.onload = function() {
                loader.classList.add('hidden');
                imgContainer.classList.remove('hidden');
                setTimeout(() => {
                    imgEl.classList.remove('opacity-0');
                    imgEl.classList.add('opacity-100');
                }, 50);
            };

            imgEl.onerror = function() {
                loader.classList.add('hidden');
                if (errorContainer) errorContainer.classList.remove('hidden');
            };

            imgEl.src = url;
        } else if (fileKind === 'pdf') {
            pdfEl.onload = function() {
                loader.classList.add('hidden');
                pdfContainer.classList.remove('hidden');
            };
            pdfEl.onerror = function() {
                loader.classList.add('hidden');
                if (errorContainer) errorContainer.classList.remove('hidden');
            };
            pdfEl.src = url;
        } else {
            loader.classList.add('hidden');
            const ext = fileName.split('.').pop() || 'FILE';
            document.getElementById('preview-fallback-ext').textContent = ext;
            fallbackContainer.classList.remove('hidden');
        }

        modal.showModal();
    }

    function closeFilePreview() {
        const modal = document.getElementById('file-preview-modal');
        if (!modal) return;
        modal.close();
        const imgEl = document.getElementById('preview-img-element');
        const pdfEl = document.getElementById('preview-pdf-element');
        if (imgEl) {
            imgEl.onload = null;
            imgEl.onerror = null;
            imgEl.src = '';
            imgEl.classList.add('opacity-0');
        }
        if (pdfEl) {
            pdfEl.onload = null;
            pdfEl.onerror = null;
            pdfEl.src = '';
        }
    }

    window.openFilePreview = openFilePreview;
    window.closeFilePreview = closeFilePreview;

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('file-preview-modal');
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    closeFilePreview();
                }
            });
            modal.addEventListener('cancel', () => {
                closeFilePreview();
            });
        }

        initAjaxUploads();
    });

    function formatBytes(bytes) {
        if (!bytes || bytes === 0) return '0 KB';
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
        return (bytes / 1024).toFixed(1) + ' KB';
    }

    function updateSelectedFilesPreview(input) {
        const form = input.closest('form');
        if (!form) return;
        const previewBox = form.querySelector('.selected-files-preview');
        if (!previewBox) return;

        if (!input.files || input.files.length === 0) {
            previewBox.innerHTML = '';
            previewBox.classList.add('hidden');
            return;
        }

        const files = Array.from(input.files);
        const totalSize = files.reduce((acc, f) => acc + f.size, 0);

        let html = `
            <div class="flex items-center justify-between gap-2 font-black text-slate-900 dark:text-slate-100 pb-1.5 border-b border-slate-200 dark:border-slate-700">
                <span class="flex items-center gap-1.5 min-w-0">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                    <span class="truncate">${files.length} Berkas Dipilih</span>
                </span>
                <span class="font-mono text-[11px] text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 px-1.5 py-0.5 rounded border border-slate-200 dark:border-slate-700 shrink-0 tabular-nums">Total: ${formatBytes(totalSize)}</span>
            </div>
            <ul class="space-y-1 max-h-36 overflow-y-auto pr-1">
        `;

        files.forEach((f, idx) => {
            html += `
                <li class="flex items-center justify-between gap-2 text-[11px] text-slate-700 dark:text-slate-200 font-mono py-0.5">
                    <span class="truncate min-w-0 flex-1" title="${f.name}">${idx + 1}. ${f.name}</span>
                    <span class="text-slate-500 dark:text-slate-400 shrink-0 tabular-nums">${formatBytes(f.size)}</span>
                </li>
            `;
        });

        html += `</ul>`;
        previewBox.innerHTML = html;
        previewBox.classList.remove('hidden');
    }

    function resetUploadForm(form) {
        if (!form) return;
        const fieldsContainer = form.querySelector('.upload-fields-container');
        const progressContainer = form.querySelector('.upload-progress-container');
        const barEl = form.querySelector('.upload-progress-bar');
        const percentEl = form.querySelector('.upload-progress-percent');
        const bytesEl = form.querySelector('.upload-progress-bytes');
        const errorContainer = form.querySelector('.upload-progress-error');
        const statusEl = form.querySelector('.upload-progress-status');
        const previewBox = form.querySelector('.selected-files-preview');
        const fileInput = form.querySelector('input[type="file"]');

        if (fileInput) fileInput.value = '';
        if (previewBox) {
            previewBox.innerHTML = '';
            previewBox.classList.add('hidden');
        }
        if (fieldsContainer) fieldsContainer.classList.remove('hidden');
        if (progressContainer) progressContainer.classList.add('hidden');
        if (errorContainer) errorContainer.classList.add('hidden');
        if (barEl) barEl.style.width = '0%';
        if (percentEl) percentEl.innerText = '0%';
        if (bytesEl) bytesEl.innerText = '0 KB / 0 KB';
        if (statusEl) {
            statusEl.innerHTML = `
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                <span>Mengunggah file ke server...</span>
            `;
        }
    }
    window.resetUploadForm = resetUploadForm;

    @php
        $parseIniSize = function ($val) {
            $val = trim((string) $val);
            if ($val === '' || $val === '0' || $val === '-1') return 0;
            $last = strtolower($val[strlen($val) - 1]);
            $num = (int) $val;
            return match ($last) {
                'g' => $num * 1073741824,
                'm' => $num * 1048576,
                'k' => $num * 1024,
                default => $num,
            };
        };
        $postMaxBytes = $parseIniSize(ini_get('post_max_size'));
        $uploadMaxBytes = $parseIniSize(ini_get('upload_max_filesize'));
        $serverLimit = ($postMaxBytes > 0 && $uploadMaxBytes > 0)
            ? min($postMaxBytes, $uploadMaxBytes)
            : max($postMaxBytes, $uploadMaxBytes);
        $ajaxUploadChunkBytes = $serverLimit > 0
            ? max(262144, min(1048576, (int) floor($serverLimit * 0.65)))
            : 1048576;
    @endphp
    window.__ajaxUploadChunkBytes = {{ $ajaxUploadChunkBytes }};

    function parseAjaxXhrError(xhr) {
        let errMsg = 'Terjadi kesalahan saat mengunggah (HTTP ' + xhr.status + ').';
        try {
            const res = JSON.parse(xhr.responseText);
            if (res.message) errMsg = res.message;
            if (res.errors) errMsg = Object.values(res.errors).flat().join(', ');
        } catch (e) {}
        return errMsg;
    }

    function generateChunkUploadId() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID().replace(/-/g, '');
        }
        return Date.now().toString(36) + Math.random().toString(36).slice(2, 10);
    }

    function sendUploadXhr(url, formData, csrfToken, onProgress) {
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            if (onProgress) {
                xhr.upload.addEventListener('progress', onProgress);
            }
            xhr.addEventListener('load', () => {
                if (xhr.status >= 200 && xhr.status < 300) {
                    resolve(xhr);
                } else {
                    const err = new Error(parseAjaxXhrError(xhr));
                    err.status = xhr.status;
                    reject(err);
                }
            });
            xhr.addEventListener('error', () => {
                const err = new Error('Koneksi internet terputus atau gagal menghubungi server storage.');
                err.isNetworkError = true;
                reject(err);
            });
            xhr.open('POST', url);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('Accept', 'application/json');
            if (csrfToken) {
                xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
            }
            xhr.send(formData);
        });
    }

    async function runChunkedUpload({ form, files, chunkBytes, csrfToken, onProgressBytes, onAssembling }) {
        const baseFields = [];
        const rawFormData = new FormData(form);
        for (const [key, value] of rawFormData.entries()) {
            if (!(value instanceof File)) {
                baseFields.push([key, value]);
            }
        }

        let completedBytes = 0;

        for (let fileIdx = 0; fileIdx < files.length; fileIdx++) {
            const file = files[fileIdx];
            const uploadId = generateChunkUploadId();
            const totalChunks = Math.max(1, Math.ceil(file.size / chunkBytes));
            const isLastFile = (fileIdx === files.length - 1);

            for (let chunkIdx = 0; chunkIdx < totalChunks; chunkIdx++) {
                const start = chunkIdx * chunkBytes;
                const end = Math.min(file.size, start + chunkBytes);
                const blob = file.slice(start, end);
                const isLastChunkOfBatch = isLastFile && (chunkIdx === totalChunks - 1);

                const fd = new FormData();
                baseFields.forEach(([k, v]) => fd.append(k, v));
                fd.append('chunk_upload', '1');
                fd.append('upload_id', uploadId);
                fd.append('chunk_index', String(chunkIdx));
                fd.append('total_chunks', String(totalChunks));
                fd.append('original_name', file.name);
                fd.append('file_size', String(file.size));
                fd.append('is_last_file_in_batch', isLastChunkOfBatch ? '1' : '0');
                fd.append('uploaded_files_count', String(files.length));
                fd.append('chunk', blob, 'chunk.part');

                let attempt = 0;
                const maxAttempts = 3;
                while (true) {
                    attempt++;
                    try {
                        await sendUploadXhr(form.action, fd, csrfToken, (event) => {
                            if (event.lengthComputable && event.total > 0) {
                                const ratio = Math.min(1, event.loaded / event.total);
                                const currentLoaded = Math.round(blob.size * ratio);
                                onProgressBytes(completedBytes + currentLoaded);
                                if (isLastChunkOfBatch && ratio >= 1 && onAssembling) {
                                    onAssembling();
                                }
                            }
                        });
                        break;
                    } catch (err) {
                        const retryable = err.isNetworkError || (err.status >= 500 && err.status < 600);
                        if (retryable && attempt < maxAttempts) {
                            await new Promise(r => setTimeout(r, 1000 * attempt));
                            continue;
                        }
                        throw err;
                    }
                }

                completedBytes += blob.size;
                onProgressBytes(completedBytes);
            }
        }
    }

    function initAjaxUploads() {
        if (window.__ajaxUploadDelegated) return;
        window.__ajaxUploadDelegated = true;

        document.addEventListener('change', function(e) {
            const input = e.target.closest('form[data-ajax-upload] input[type="file"]');
            if (input) {
                updateSelectedFilesPreview(input);
            }
        });

        document.addEventListener('submit', async function(e) {
            const form = e.target.closest('form[data-ajax-upload]');
            if (!form) return;

            const fileInput = form.querySelector('input[type="file"]');
            if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                return; // Let browser trigger native required validation
            }

            e.preventDefault();

            const files = Array.from(fileInput.files);
            const totalBytes = files.reduce((acc, f) => acc + f.size, 0);
            const totalFormatted = formatBytes(totalBytes);
            const modal = form.closest('dialog');
            const closeBtns = modal ? modal.querySelectorAll('form[method="dialog"] button, button[onclick*="close"]') : [];
            const fieldsContainer = form.querySelector('.upload-fields-container') || form;
            const progressContainer = form.querySelector('.upload-progress-container');

            if (!progressContainer) {
                form.submit();
                return;
            }

            closeBtns.forEach(btn => btn.style.pointerEvents = 'none');

            fieldsContainer.classList.add('hidden');
            progressContainer.classList.remove('hidden');

            const fileNameEl = progressContainer.querySelector('.upload-progress-filename');
            const percentEl = progressContainer.querySelector('.upload-progress-percent');
            const bytesEl = progressContainer.querySelector('.upload-progress-bytes');
            const barEl = progressContainer.querySelector('.upload-progress-bar');
            const statusEl = progressContainer.querySelector('.upload-progress-status');
            const errorContainer = progressContainer.querySelector('.upload-progress-error');
            const errorMsgEl = progressContainer.querySelector('.upload-progress-error-msg');
            const retryBtn = progressContainer.querySelector('.upload-progress-retry-btn');

            if (errorContainer) errorContainer.classList.add('hidden');
            if (fileNameEl) {
                if (files.length === 1) {
                    fileNameEl.innerText = files[0].name;
                } else {
                    fileNameEl.innerText = `${files.length} Berkas Dipilih (${files[0].name}, dkk)`;
                }
            }

            if (bytesEl) bytesEl.innerText = `0 KB / ${totalFormatted}`;
            if (percentEl) percentEl.innerText = '0%';
            if (barEl) barEl.style.width = '0%';

            function updateProgressUI(loadedBytes) {
                const clamped = Math.min(totalBytes, Math.max(0, loadedBytes));
                const percent = totalBytes > 0 ? Math.min(100, Math.round((clamped / totalBytes) * 100)) : 100;
                if (barEl) barEl.style.width = percent + '%';
                if (percentEl) percentEl.innerText = percent + '%';
                if (bytesEl) bytesEl.innerText = `${formatBytes(clamped)} / ${totalFormatted}`;
            }

            function setAssemblingStatus() {
                if (statusEl) {
                    statusEl.innerHTML = `
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                        <span>Menyimpan berkas & memperbarui tiket...</span>
                    `;
                }
            }

            function showError(msg) {
                closeBtns.forEach(btn => btn.style.pointerEvents = 'auto');
                if (errorContainer && errorMsgEl) {
                    errorMsgEl.innerText = msg;
                    errorContainer.classList.remove('hidden');
                }
                if (statusEl) {
                    statusEl.innerHTML = `
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        <span class="text-rose-900 dark:text-rose-400 font-bold">Proses terhenti karena kesalahan.</span>
                    `;
                }
                if (retryBtn) {
                    retryBtn.onclick = () => {
                        resetUploadForm(form);
                    };
                }
            }

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrfMeta ? csrfMeta.content : null;
            const chunkBytes = window.__ajaxUploadChunkBytes || 1048576;

            try {
                if (totalBytes > chunkBytes) {
                    await runChunkedUpload({
                        form,
                        files,
                        chunkBytes,
                        csrfToken,
                        onProgressBytes: updateProgressUI,
                        onAssembling: setAssemblingStatus,
                    });
                } else {
                    await sendUploadXhr(form.action, new FormData(form), csrfToken, (event) => {
                        if (event.lengthComputable && event.total > 0) {
                            const ratio = Math.min(1, event.loaded / event.total);
                            updateProgressUI(Math.round(totalBytes * ratio));
                            if (ratio >= 1) setAssemblingStatus();
                        }
                    });
                }

                if (modal) {
                    modal.close();
                }
                window.location.reload();
            } catch (err) {
                showError(err.message || 'Terjadi kesalahan saat mengunggah berkas.');
            }
        });

        // Auto reset when dialog closes
        document.querySelectorAll('dialog').forEach(modal => {
            modal.addEventListener('close', () => {
                const form = modal.querySelector('form[data-ajax-upload]');
                if (form) resetUploadForm(form);
            });
        });
    }
    window.initAjaxUploads = initAjaxUploads;
    </script>

    <script>
        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', isDark ? 'dark' : 'light');
        }

        function dismissFlashAlert(el) {
            if (!el || el.dataset.dismissed === '1') return;
            el.dataset.dismissed = '1';
            el.style.maxHeight = el.offsetHeight + 'px';
            el.style.opacity = '0';
            el.style.transform = 'translateY(-4px)';
            setTimeout(() => {
                el.style.maxHeight = '0px';
                el.style.marginBottom = '0px';
                el.style.paddingTop = '0px';
                el.style.paddingBottom = '0px';
                el.style.borderWidth = '0px';
            }, 180);
            setTimeout(() => el.remove(), 420);
        }
        window.dismissFlashAlert = dismissFlashAlert;

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-flash-alert][data-auto-dismiss]').forEach((alertEl) => {
                const duration = parseInt(alertEl.dataset.autoDismiss || '4000', 10);
                if (!duration || duration <= 0) return;

                const bar = alertEl.querySelector('[data-flash-progress]');
                let remaining = duration;
                let startedAt = Date.now();
                let timerId = null;

                const startCountdown = () => {
                    startedAt = Date.now();
                    if (bar) {
                        const startScale = Math.max(0, remaining / duration);
                        bar.style.transition = 'none';
                        bar.style.transform = `scaleX(${startScale})`;
                        requestAnimationFrame(() => {
                            bar.style.transition = `transform ${remaining}ms linear`;
                            bar.style.transform = 'scaleX(0)';
                        });
                    }
                    timerId = setTimeout(() => dismissFlashAlert(alertEl), remaining);
                };

                const pauseCountdown = () => {
                    if (!timerId) return;
                    clearTimeout(timerId);
                    timerId = null;
                    remaining = Math.max(400, remaining - (Date.now() - startedAt));
                    if (bar) {
                        const currentScale = Math.max(0, remaining / duration);
                        bar.style.transition = 'none';
                        bar.style.transform = `scaleX(${currentScale})`;
                    }
                };

                alertEl.addEventListener('mouseenter', pauseCountdown);
                alertEl.addEventListener('mouseleave', () => {
                    if (alertEl.dataset.dismissed !== '1') startCountdown();
                });

                startCountdown();
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
