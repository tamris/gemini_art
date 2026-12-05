@extends('layouts.app')

@section('title', 'Daftar Order & Transaksi')

@section('content')
<div class="space-y-4">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-black text-black dark:text-white tracking-tight">
            @if(Auth::user()->isOwner())
                Manajemen Order & Antrean Tiket
            @else
                Daftar Order & Antrean &bull; {{ Auth::user()->branch?->clean_name }}
            @endif
        </h1>
        <div class="grid grid-cols-2 sm:flex sm:flex-nowrap items-center gap-2 w-full sm:w-auto shrink-0">
            <a href="{{ route('orders.create-design') }}" class="neo-btn bg-sky-400 hover:bg-sky-300 dark:text-slate-950 text-xs py-2 px-3.5 text-black font-black flex items-center justify-center gap-1.5 whitespace-nowrap dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                <x-icon name="plus" class="w-4 h-4 shrink-0" stroke-width="2.5" />
                <span>Order Desain Baru</span>
            </a>
            <a href="{{ route('pos.index') }}" class="neo-btn bg-amber-300 hover:bg-amber-400 dark:text-slate-950 text-xs py-2 px-3.5 text-black font-black flex items-center justify-center gap-1.5 whitespace-nowrap dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                <x-icon name="shopping-cart" class="w-4 h-4 shrink-0" />
                <span>Kasir POS</span>
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    @php
        $activePeriod = $orderSummary['period'] ?? request('period', '');
        $hasActiveFilters = request()->anyFilled(['search', 'branch_id', 'work_status', 'payment_status', 'cost_status', 'order_type', 'period', 'date_from', 'date_to']);
    @endphp
    <div class="neo-box p-3.5 bg-white dark:bg-[#0c1222] relative overflow-visible z-20 border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
        <form method="GET" action="{{ route('orders.index') }}" data-auto-submit class="grid grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3 items-end">

            <!-- Search -->
            <div class="col-span-2 {{ Auth::user()->isOwner() ? 'lg:col-span-3' : 'lg:col-span-4' }}">
                <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Cari Order / Customer</label>
                <div class="flex items-center h-10 rounded-xl border-[1.5px] border-slate-300 dark:border-slate-700 shadow-[1.5px_1.5px_0px_0px_#e2e8f0] dark:shadow-[1.5px_1.5px_0px_0px_#000000] focus-within:border-slate-800 dark:focus-within:border-amber-400 focus-within:shadow-[2.5px_2.5px_0px_0px_#0f172a] dark:focus-within:shadow-[2.5px_2.5px_0px_0px_#000000] bg-white dark:bg-slate-900 transition-all overflow-hidden">
                    <button type="submit" aria-label="Cari" class="h-full pl-3 pr-2 text-slate-400 hover:text-slate-800 dark:hover:text-white flex items-center justify-center shrink-0 cursor-pointer transition-colors">
                        <x-icon name="search" class="w-3.5 h-3.5" />
                    </button>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="No. Order, nama, WA..."
                           autocomplete="off"
                           title="Ketik untuk mencari langsung otomatis"
                           class="w-full h-full pr-2 text-xs font-bold text-slate-800 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500 outline-none bg-transparent">
                    <button type="button"
                            data-clear-search
                            title="Hapus pencarian"
                            class="{{ request('search') ? '' : 'hidden' }} h-full pr-3 pl-1 text-slate-400 hover:text-rose-500 dark:hover:text-rose-400 flex items-center justify-center shrink-0 cursor-pointer transition-colors">
                        <x-icon name="x" class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>

            <!-- Period Filter -->
            <div class="col-span-1 lg:col-span-2">
                <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Periode</label>
                <x-neo-select
                    name="period"
                    :value="$activePeriod"
                    onchange="toggleOrdersCustomDates(this.value)"
                    :options="[
                        '' => 'Semua Waktu',
                        'today' => 'Hari Ini',
                        'this_week' => 'Minggu Ini',
                        'last_week' => 'Minggu Lalu',
                        'this_month' => 'Bulan Ini',
                        'last_month' => 'Bulan Lalu',
                        'custom' => 'Pilih Tanggal...',
                    ]"
                />
            </div>

            <!-- Branch Filter (Owner Only) -->
            @if(Auth::user()->isOwner())
            <div class="col-span-1 lg:col-span-2">
                <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Cabang</label>
                @php
                    $branchOptions = ['' => 'Semua Cabang'];
                    foreach($branches as $b) {
                        $branchOptions[$b->id] = $b->code . ' - ' . $b->name;
                    }
                @endphp
                <x-neo-select name="branch_id" :options="$branchOptions" :value="request('branch_id')" />
            </div>
            @endif

            <!-- Work Status Filter -->
            <div class="col-span-1 lg:col-span-2">
                <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Status Kerja</label>
                <x-neo-select
                    name="work_status"
                    :value="request('work_status')"
                    :options="[
                        '' => 'Semua Status',
                        'draft' => 'Draft / Antrean',
                        'in_progress' => 'Proses Pengerjaan',
                        'revision' => 'Revisi',
                        'ready_to_print' => 'Siap Cetak',
                        'completed' => 'Selesai / Diambil',
                        'canceled' => 'Dibatalkan',
                    ]"
                />
            </div>

            <!-- Payment Status Filter -->
            <div class="col-span-1 lg:col-span-2">
                <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Pembayaran</label>
                <x-neo-select
                    name="payment_status"
                    :value="request('payment_status')"
                    :options="[
                        '' => 'Semua',
                        'paid' => 'Lunas',
                        'partial_dp' => 'DP (Sebagian)',
                        'unpaid' => 'Belum Bayar',
                    ]"
                />
            </div>

            <!-- Reset Action -->
            <div class="{{ Auth::user()->isOwner() ? 'col-span-2 lg:col-span-1' : 'col-span-1 lg:col-span-2' }}" data-live-sync="orders-reset-btn">
                <a href="{{ route('orders.index') }}"
                   title="Reset semua filter"
                   class="w-full h-10 neo-btn {{ $hasActiveFilters ? 'bg-amber-200 hover:bg-amber-300 text-slate-900 dark:bg-amber-300 dark:text-slate-950 border-slate-800 font-black' : 'bg-slate-100 hover:bg-slate-200 text-slate-600 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 dark:border-slate-700 font-bold' }} text-xs px-2.5 flex items-center justify-center gap-1.5 whitespace-nowrap shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] transition-all">
                    <x-icon name="rotate-ccw" class="w-3.5 h-3.5 shrink-0" />
                    <span class="{{ Auth::user()->isOwner() ? 'lg:hidden xl:inline' : '' }}">Reset</span>
                </a>
            </div>

            <!-- Custom Date Range Row (Bespoke Soft Neo-Datepicker — ONLY visible when period === 'custom') -->
            @php
                $customDateFrom = $activePeriod === 'custom' ? ($orderSummary['date_from'] ?? request('date_from')) : '';
                $customDateTo = $activePeriod === 'custom' ? ($orderSummary['date_to'] ?? request('date_to')) : '';
            @endphp
            <div id="orders-custom-date-container" class="{{ $activePeriod === 'custom' ? '' : 'hidden' }} col-span-2 lg:col-span-12 pt-2.5 border-t border-slate-200/80 dark:border-slate-800">
                <div class="grid grid-cols-2 sm:flex sm:items-end gap-2.5 sm:gap-3">
                    <!-- Dari Tanggal -->
                    <div class="relative sm:w-44" data-neo-datepicker-container data-mode="date" data-placeholder="Dari Tanggal...">
                        <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Dari Tanggal</label>
                        <input type="hidden" id="orders_date_from" name="date_from" value="{{ $customDateFrom }}">

                        <button type="button"
                                data-datepicker-toggle
                                class="w-full flex items-center justify-between bg-white dark:bg-slate-900 border-[1.5px] border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-200 shadow-[1.5px_1.5px_0px_0px_#e2e8f0] dark:shadow-[1.5px_1.5px_0px_0px_#000000] hover:border-slate-800 dark:hover:border-slate-600 focus:outline-none cursor-pointer text-left h-10 transition-all">
                            <span data-datepicker-text class="truncate {{ $customDateFrom ? 'text-slate-900 dark:text-white font-extrabold' : 'text-slate-400 dark:text-slate-500 font-medium' }}">
                                {{ $customDateFrom ? date('d/m/Y', strtotime($customDateFrom)) : 'Dari Tanggal...' }}
                            </span>
                            <x-icon name="calendar" class="w-3.5 h-3.5 text-slate-500 shrink-0 stroke-[2.5]" />
                        </button>

                        <!-- Popover -->
                        <div data-datepicker-popover class="hidden absolute top-[calc(100%+6px)] left-0 z-50 bg-white dark:bg-[#0c1222] border-2 border-slate-900 dark:border-slate-700 rounded-2xl shadow-[4px_4px_0px_0px_#0f172a] dark:shadow-[4px_4px_0px_0px_#000000] overflow-hidden select-none w-[235px]">
                            <div class="h-10 px-3 bg-amber-300 border-b-2 border-slate-900 dark:border-slate-700 flex items-center justify-between shrink-0">
                                <button type="button" data-cal-prev class="w-6 h-6 rounded-md bg-white dark:bg-slate-800 border-[1.5px] border-slate-900 dark:border-slate-700 shadow-[1px_1px_0px_0px_#0f172a] hover:bg-slate-50 flex items-center justify-center cursor-pointer active:translate-x-[0.5px] active:translate-y-[0.5px]">
                                    <x-icon name="chevron-left" class="w-3.5 h-3.5 text-slate-900 dark:text-white stroke-[2.5]" />
                                </button>
                                <div class="font-black text-xs text-slate-950 uppercase tracking-wider flex items-center gap-1.5">
                                    <span data-cal-month>Desember</span>
                                    <span data-cal-year>2026</span>
                                </div>
                                <button type="button" data-cal-next class="w-6 h-6 rounded-md bg-white dark:bg-slate-800 border-[1.5px] border-slate-900 dark:border-slate-700 shadow-[1px_1px_0px_0px_#0f172a] hover:bg-slate-50 flex items-center justify-center cursor-pointer active:translate-x-[0.5px] active:translate-y-[0.5px]">
                                    <x-icon name="chevron-right" class="w-3.5 h-3.5 text-slate-900 dark:text-white stroke-[2.5]" />
                                </button>
                            </div>
                            <div class="h-6 grid grid-cols-7 text-center items-center px-2 bg-slate-100 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-[10px] font-black uppercase text-slate-600 dark:text-slate-400 shrink-0">
                                <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                            </div>
                            <div class="h-[204px] p-2 bg-white dark:bg-[#0c1222] shrink-0">
                                <div data-cal-days class="grid grid-cols-7 gap-1"></div>
                            </div>
                            <div class="h-10 flex items-center justify-between px-3 border-t-2 border-slate-900 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs font-bold shrink-0">
                                <button type="button" data-cal-reset class="text-xs font-black text-rose-600 dark:text-rose-400 hover:text-rose-800 hover:underline cursor-pointer">
                                    Hapus
                                </button>
                                <button type="button" data-cal-today class="text-xs font-black text-slate-800 dark:text-slate-300 hover:text-slate-950 hover:underline cursor-pointer">
                                    Hari ini
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Sampai Tanggal -->
                    <div class="relative sm:w-44" data-neo-datepicker-container data-mode="date" data-placeholder="Sampai Tanggal...">
                        <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Sampai Tanggal</label>
                        <input type="hidden" id="orders_date_to" name="date_to" value="{{ $customDateTo }}">

                        <button type="button"
                                data-datepicker-toggle
                                class="w-full flex items-center justify-between bg-white dark:bg-slate-900 border-[1.5px] border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-200 shadow-[1.5px_1.5px_0px_0px_#e2e8f0] dark:shadow-[1.5px_1.5px_0px_0px_#000000] hover:border-slate-800 dark:hover:border-slate-600 focus:outline-none cursor-pointer text-left h-10 transition-all">
                            <span data-datepicker-text class="truncate {{ $customDateTo ? 'text-slate-900 dark:text-white font-extrabold' : 'text-slate-400 dark:text-slate-500 font-medium' }}">
                                {{ $customDateTo ? date('d/m/Y', strtotime($customDateTo)) : 'Sampai Tanggal...' }}
                            </span>
                            <x-icon name="calendar" class="w-3.5 h-3.5 text-slate-500 shrink-0 stroke-[2.5]" />
                        </button>

                        <!-- Popover (right-aligned on small phone so it never clips off-screen) -->
                        <div data-datepicker-popover class="hidden absolute top-[calc(100%+6px)] right-0 sm:right-auto sm:left-0 z-50 bg-white dark:bg-[#0c1222] border-2 border-slate-900 dark:border-slate-700 rounded-2xl shadow-[4px_4px_0px_0px_#0f172a] dark:shadow-[4px_4px_0px_0px_#000000] overflow-hidden select-none w-[235px]">
                            <div class="h-10 px-3 bg-amber-300 border-b-2 border-slate-900 dark:border-slate-700 flex items-center justify-between shrink-0">
                                <button type="button" data-cal-prev class="w-6 h-6 rounded-md bg-white dark:bg-slate-800 border-[1.5px] border-slate-900 dark:border-slate-700 shadow-[1px_1px_0px_0px_#0f172a] hover:bg-slate-50 flex items-center justify-center cursor-pointer active:translate-x-[0.5px] active:translate-y-[0.5px]">
                                    <x-icon name="chevron-left" class="w-3.5 h-3.5 text-slate-900 dark:text-white stroke-[2.5]" />
                                </button>
                                <div class="font-black text-xs text-slate-950 uppercase tracking-wider flex items-center gap-1.5">
                                    <span data-cal-month>Desember</span>
                                    <span data-cal-year>2026</span>
                                </div>
                                <button type="button" data-cal-next class="w-6 h-6 rounded-md bg-white dark:bg-slate-800 border-[1.5px] border-slate-900 dark:border-slate-700 shadow-[1px_1px_0px_0px_#0f172a] hover:bg-slate-50 flex items-center justify-center cursor-pointer active:translate-x-[0.5px] active:translate-y-[0.5px]">
                                    <x-icon name="chevron-right" class="w-3.5 h-3.5 text-slate-900 dark:text-white stroke-[2.5]" />
                                </button>
                            </div>
                            <div class="h-6 grid grid-cols-7 text-center items-center px-2 bg-slate-100 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-[10px] font-black uppercase text-slate-600 dark:text-slate-400 shrink-0">
                                <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                            </div>
                            <div class="h-[204px] p-2 bg-white dark:bg-[#0c1222] shrink-0">
                                <div data-cal-days class="grid grid-cols-7 gap-1"></div>
                            </div>
                            <div class="h-10 flex items-center justify-between px-3 border-t-2 border-slate-900 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs font-bold shrink-0">
                                <button type="button" data-cal-reset class="text-xs font-black text-rose-600 dark:text-rose-400 hover:text-rose-800 hover:underline cursor-pointer">
                                    Hapus
                                </button>
                                <button type="button" data-cal-today class="text-xs font-black text-slate-800 dark:text-slate-300 hover:text-slate-950 hover:underline cursor-pointer">
                                    Hari ini
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </form>
    </div>

    <!-- Bulk Action Bar (Appears when >= 1 order is selected) -->
    <div id="orders-bulk-bar"
         class="hidden sticky top-3 z-30 rounded-2xl px-4 py-3 bg-amber-50 dark:bg-[#111a2e] border-2 border-slate-900 dark:border-amber-400/70 shadow-[3px_3px_0px_0px_#0f172a] dark:shadow-[3px_3px_0px_0px_#334155]">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs">
                    <span id="bulk-selected-count" class="px-2.5 py-0.5 rounded-lg border-[1.5px] border-slate-900 dark:border-amber-400 bg-amber-300 dark:bg-amber-400 text-slate-950 font-black whitespace-nowrap">
                        0 order dipilih
                    </span>
                    <div class="font-semibold text-slate-700 dark:text-slate-200 tabular-nums whitespace-nowrap">
                        Total: <strong id="bulk-selected-total" class="font-black text-slate-950 dark:text-white">Rp 0</strong>
                        <span class="mx-1.5 text-slate-400">&bull;</span>
                        Sisa: <strong id="bulk-selected-remaining" class="font-black text-rose-700 dark:text-rose-400">Rp 0</strong>
                    </div>
                </div>
                <p id="bulk-mixed-customer-warn" class="hidden text-[11px] font-semibold text-amber-800 dark:text-amber-300/90 flex items-center gap-1">
                    <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                    <span>Invoice gabungan hanya aktif untuk order dari customer yang sama.</span>
                </p>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:flex-nowrap items-center gap-2 w-full lg:w-auto shrink-0">
                <button type="button"
                        id="btn-bulk-invoice"
                        onclick="submitBulkInvoice()"
                        class="neo-btn bg-emerald-400 hover:bg-emerald-300 disabled:opacity-45 disabled:shadow-none disabled:cursor-not-allowed text-slate-950 text-xs py-1.5 px-3 font-black flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                    <x-icon name="file-text" class="w-3.5 h-3.5 shrink-0" />
                    <span>Invoice Gabungan</span>
                </button>

                <button type="button"
                        id="btn-bulk-settle"
                        onclick="openBatchSettleModal()"
                        class="neo-btn bg-sky-300 hover:bg-sky-400 disabled:opacity-45 disabled:shadow-none disabled:cursor-not-allowed text-slate-950 text-xs py-1.5 px-3 font-black flex items-center justify-center gap-1.5 whitespace-nowrap tabular-nums cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                    <x-icon name="check-circle" class="w-3.5 h-3.5 shrink-0" />
                    <span id="btn-bulk-settle-label">Lunasi</span>
                </button>

                <button type="button"
                        onclick="clearOrderSelection()"
                        title="Batalkan semua pilihan"
                        class="col-span-2 sm:col-span-1 neo-btn bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs py-1.5 px-2.5 font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:border-slate-700 dark:shadow-[1.5px_1.5px_0px_0px_#000000]">
                    <x-icon name="x" class="w-3.5 h-3.5 shrink-0" />
                    <span>Batal</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Filter Results Container (Live Smooth Replacement) -->
    <div id="filter-results-container">
        <!-- Orders Table (Desktop/Tablet) & Card List (Mobile) -->
        <div class="neo-box bg-white dark:bg-[#0c1222] overflow-hidden border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
            <!-- Mobile Card View (< md) -->
            <div class="md:hidden">
                @if($orders->count() > 0)
                <div class="px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                    <label class="inline-flex items-center gap-2 text-[11px] font-black uppercase tracking-wider text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                        <input type="checkbox"
                               data-select-all-orders
                               aria-label="Pilih semua order di halaman ini"
                               class="neo-checkbox">
                        <span>Pilih Semua</span>
                    </label>
                    <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 tabular-nums">
                        {{ $orders->count() }} order
                    </span>
                </div>
                @endif

                <div class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($orders as $order)
                    @php
                        $orderTitle = $order->order_type === 'design_printing'
                            ? ($order->designJob->title ?? 'Desain Kustom')
                            : 'Transaksi Kasir POS Ritel';
                    @endphp
                    <div class="p-3.5 space-y-2.5 hover:bg-amber-50/40 dark:hover:bg-slate-800/30 transition-colors">
                        <!-- Row 1: Checkbox + Order No + Branch/Type (Left) | Date (Right) -->
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                @if(!$order->isCanceled())
                                <input type="checkbox"
                                       data-order-checkbox
                                       value="{{ $order->id }}"
                                       data-order-number="{{ $order->order_number }}"
                                       data-customer-name="{{ $order->customer_name }}"
                                       data-title="{{ $orderTitle }}"
                                       data-total="{{ (float) $order->total_amount }}"
                                       data-remaining="{{ (float) $order->remaining_amount }}"
                                       aria-label="Pilih order {{ $order->order_number }}"
                                       class="neo-checkbox shrink-0">
                                @else
                                <span class="inline-block w-4 text-center text-slate-300 dark:text-slate-700 shrink-0" title="Order dibatalkan">&mdash;</span>
                                @endif
                                <a href="{{ route('orders.show', $order->id) }}" class="font-mono font-black text-xs text-slate-900 dark:text-white underline decoration-slate-400 underline-offset-2 whitespace-nowrap hover:text-blue-700 dark:hover:text-amber-400 truncate">
                                    {{ $order->order_number }}
                                </a>
                                @if(Auth::user()->isOwner())
                                <span class="px-1.5 py-0.5 rounded border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 font-bold text-[9px] uppercase shrink-0">
                                    {{ $order->branch?->code ?? '-' }}
                                </span>
                                @endif
                            </div>
                            <span class="text-[10px] text-slate-500 dark:text-slate-400 font-semibold tabular-nums whitespace-nowrap shrink-0">
                                {{ $order->created_at->translatedFormat('d M, H:i') }}
                            </span>
                        </div>

                        <!-- Row 2: Customer, Title & Status Pills (Full Width) -->
                        <div class="space-y-1.5">
                            <div>
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="font-extrabold text-sm text-slate-950 dark:text-white leading-snug truncate">
                                        {{ $order->customer_name }}
                                    </span>
                                    <span class="px-1.5 py-0.2 rounded border border-slate-900/60 dark:border-slate-700 text-[9px] font-black uppercase tracking-wide shrink-0 {{ $order->order_type === 'design_printing' ? 'bg-sky-100 text-sky-900 dark:bg-sky-950/60 dark:text-sky-300' : 'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-300' }}">
                                        {{ $order->order_type === 'design_printing' ? 'Desain' : 'POS' }}
                                    </span>
                                </div>
                                <div class="text-xs text-slate-600 dark:text-slate-300 font-semibold leading-snug line-clamp-1 mt-0.5">
                                    {{ $orderTitle }}
                                </div>
                                @if($order->customer_phone)
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium tabular-nums mt-0.5">
                                    WA: {{ $order->customer_phone }}
                                </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-full border border-slate-900 text-[10px] font-black {{ $order->status_color_class }}">
                                    {{ $order->status_label }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full border border-slate-900 text-[10px] font-black {{ $order->payment_status_badge_class }}">
                                    {{ $order->payment_status_label }}
                                </span>
                                <x-email-dispatch-badge :state="$order->email_dispatch_state" variant="inline" short />
                            </div>
                        </div>

                        <!-- Row 3: Price (Left) & Uniform Height Action Buttons (Right) -->
                        <div class="pt-2.5 border-t border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-2">
                            <div class="tabular-nums min-w-0">
                                <div class="font-extrabold text-sm text-slate-950 dark:text-white leading-tight">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </div>
                                @if($order->remaining_amount > 0)
                                    <div class="text-[11px] font-bold text-rose-600 dark:text-rose-400 mt-0.5">
                                        Sisa: Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}
                                    </div>
                                @else
                                    <div class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 inline-flex items-center gap-0.5 mt-0.5">
                                        <x-icon name="check" class="w-3 h-3 text-emerald-600 dark:text-emerald-400" stroke-width="2.5" />
                                        <span>Lunas</span>
                                    </div>
                                @endif
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="{{ route('orders.show', $order->id) }}"
                                   class="h-8 px-2.5 rounded-lg border-[1.5px] border-slate-900 dark:border-slate-700 bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-900 dark:text-white text-[11px] font-black inline-flex items-center justify-center gap-1.5 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all">
                                    <x-icon name="eye" class="w-3.5 h-3.5 shrink-0" />
                                    <span>Detail</span>
                                </a>
                                <a href="{{ route('orders.receipt', $order->id) }}"
                                   target="_blank"
                                   title="Cetak Struk Kasir Thermal"
                                   aria-label="Cetak Struk"
                                   class="w-8 h-8 rounded-lg border-[1.5px] border-slate-900 dark:border-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none flex items-center justify-center transition-all cursor-pointer">
                                    <x-icon name="printer" class="w-3.5 h-3.5" />
                                </a>
                                <a href="{{ route('orders.invoice', $order->id) }}"
                                   target="_blank"
                                   title="Cetak Invoice Formal A4"
                                   aria-label="Cetak Invoice"
                                   class="w-8 h-8 rounded-lg border-[1.5px] border-slate-900 dark:border-slate-700 bg-amber-300 hover:bg-amber-400 text-slate-950 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none flex items-center justify-center transition-all cursor-pointer">
                                    <x-icon name="file-text" class="w-3.5 h-3.5" />
                                </a>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="py-12 px-4 text-center text-xs text-slate-400 dark:text-slate-500 font-semibold">
                        Tidak ditemukan order yang sesuai dengan kriteria filter.
                    </div>
                    @endforelse
                </div>
            </div>

            <!-- Tablet & Desktop Table (>= md) -->
            <div tabindex="0" role="region" aria-label="Daftar order dan transaksi" class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 text-[11px] font-black uppercase tracking-wider">
                            <th scope="col" class="py-3 pl-4 pr-2 w-10 text-center">
                                <input type="checkbox"
                                       id="select-all-orders"
                                       data-select-all-orders
                                       aria-label="Pilih semua order di halaman ini"
                                       title="Pilih semua order di halaman ini"
                                       class="neo-checkbox">
                            </th>
                            <th scope="col" class="py-3 px-3 whitespace-nowrap">No. Order</th>
                            @if(Auth::user()->isOwner())
                            <th scope="col" class="py-3 px-3 whitespace-nowrap">Cabang</th>
                            @endif
                            <th scope="col" class="py-3 px-3 whitespace-nowrap">Customer &amp; Rincian</th>
                            <th scope="col" class="py-3 px-3 whitespace-nowrap">Status Kerja</th>
                            <th scope="col" class="py-3 px-3 whitespace-nowrap">Pembayaran</th>
                            <th scope="col" class="py-3 px-3 text-right whitespace-nowrap">Tagihan</th>
                            <th scope="col" class="py-3 pl-3 pr-4 text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800">
                        @forelse($orders as $order)
                        @php
                            $orderTitle = $order->order_type === 'design_printing'
                                ? ($order->designJob->title ?? 'Desain Kustom')
                                : 'Transaksi Kasir POS Ritel';
                        @endphp
                        <tr class="hover:bg-amber-50/40 dark:hover:bg-slate-800/40 transition-colors">
                            <!-- Multi-select Checkbox -->
                            <td class="py-3 pl-4 pr-2 text-center align-middle">
                                @if(!$order->isCanceled())
                                <input type="checkbox"
                                       data-order-checkbox
                                       value="{{ $order->id }}"
                                       data-order-number="{{ $order->order_number }}"
                                       data-customer-name="{{ $order->customer_name }}"
                                       data-title="{{ $orderTitle }}"
                                       data-total="{{ (float) $order->total_amount }}"
                                       data-remaining="{{ (float) $order->remaining_amount }}"
                                       aria-label="Pilih order {{ $order->order_number }}"
                                       class="neo-checkbox">
                                @else
                                <span class="text-slate-300 dark:text-slate-700" title="Order dibatalkan">&mdash;</span>
                                @endif
                            </td>

                            <!-- Order Number & Date -->
                            <td class="py-3 px-3 whitespace-nowrap align-middle">
                                <a href="{{ route('orders.show', $order->id) }}" class="font-mono font-bold text-slate-900 dark:text-white underline decoration-slate-400 underline-offset-2 hover:text-blue-700 dark:hover:text-amber-400">
                                    {{ $order->order_number }}
                                </a>
                                <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400 font-medium tabular-nums">
                                    {{ $order->created_at->format('d M Y, H:i') }}
                                </div>
                            </td>

                            <!-- Branch (Khusus Owner) -->
                            @if(Auth::user()->isOwner())
                            <td class="py-3 px-3 whitespace-nowrap align-middle">
                                <span class="px-2 py-0.5 rounded border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 font-bold text-[10px] uppercase">
                                    {{ $order->branch?->code ?? '-' }}
                                </span>
                            </td>
                            @endif

                            <!-- Customer & Title -->
                            <td class="py-3 px-3 align-middle max-w-[300px]">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-extrabold text-[13px] text-slate-950 dark:text-white leading-snug">{{ $order->customer_name }}</span>
                                    <span class="px-1.5 py-0.2 rounded border border-slate-900/70 dark:border-slate-700 text-[9px] font-black uppercase tracking-wide {{ $order->order_type === 'design_printing' ? 'bg-sky-100 text-sky-900 dark:bg-sky-950/60 dark:text-sky-300' : 'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-300' }}">
                                        {{ $order->order_type === 'design_printing' ? 'Desain' : 'POS' }}
                                    </span>
                                </div>
                                <div class="text-xs text-slate-700 dark:text-slate-300 font-semibold mt-0.5 truncate" title="{{ $orderTitle }}">
                                    {{ $orderTitle }}
                                </div>
                                @if($order->customer_phone)
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400 font-medium mt-0.5 tabular-nums">
                                        WA: {{ $order->customer_phone }}
                                    </div>
                                @endif
                            </td>

                            <!-- Work Status -->
                            <td class="py-3 px-3 whitespace-nowrap align-middle">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="px-2.5 py-0.5 rounded-full border border-slate-900 text-[10px] font-black {{ $order->status_color_class }}">
                                        {{ $order->status_label }}
                                    </span>
                                    <x-email-dispatch-badge :state="$order->email_dispatch_state" variant="inline" short />
                                </div>
                            </td>

                            <!-- Payment Status -->
                            <td class="py-3 px-3 whitespace-nowrap align-middle">
                                <span class="px-2.5 py-0.5 rounded-full border border-slate-900 text-[10px] font-black {{ $order->payment_status_badge_class }}">
                                    {{ $order->payment_status_label }}
                                </span>
                            </td>

                            <!-- Total & Remaining -->
                            <td class="py-3 px-3 text-right whitespace-nowrap align-middle tabular-nums">
                                <div class="font-extrabold text-[13px] text-slate-950 dark:text-white">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </div>
                                @if($order->remaining_amount > 0)
                                    <div class="text-[11px] font-bold text-rose-600 dark:text-rose-400">
                                        Sisa: Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}
                                    </div>
                                @else
                                    <div class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 inline-flex items-center justify-end gap-0.5">
                                        <x-icon name="check" class="w-3 h-3 text-emerald-600 dark:text-emerald-400" stroke-width="2.5" />
                                        <span>Lunas</span>
                                    </div>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="py-3 pl-3 pr-4 text-center whitespace-nowrap align-middle">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('orders.show', $order->id) }}"
                                       title="Lihat Detail Order"
                                       aria-label="Detail Order"
                                       class="w-7 h-7 rounded-lg border-[1.5px] border-slate-900 dark:border-slate-700 bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-900 dark:text-white shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#000000] flex items-center justify-center transition-all cursor-pointer">
                                        <x-icon name="eye" class="w-3.5 h-3.5" />
                                    </a>
                                    <a href="{{ route('orders.receipt', $order->id) }}"
                                       target="_blank"
                                       title="Cetak Struk Kasir Thermal"
                                       aria-label="Cetak Struk"
                                       class="w-7 h-7 rounded-lg border-[1.5px] border-slate-900 dark:border-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#000000] flex items-center justify-center transition-all cursor-pointer">
                                        <x-icon name="printer" class="w-3.5 h-3.5" />
                                    </a>
                                    <a href="{{ route('orders.invoice', $order->id) }}"
                                       target="_blank"
                                       title="Cetak Invoice Formal A4"
                                       aria-label="Cetak Invoice"
                                       class="w-7 h-7 rounded-lg border-[1.5px] border-slate-900 dark:border-slate-700 bg-amber-300 hover:bg-amber-400 text-slate-950 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#000000] flex items-center justify-center transition-all cursor-pointer">
                                        <x-icon name="file-text" class="w-3.5 h-3.5" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ Auth::user()->isOwner() ? '8' : '7' }}" class="py-12 text-center text-slate-400 dark:text-slate-500 font-semibold">
                                Tidak ditemukan order yang sesuai dengan kriteria filter.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination & Counter Footer -->
            {{ $orders->links() }}
        </div>
    </div>

</div>

<!-- Hidden Form for Consolidated Invoice (Opens in New Tab) -->
<form id="bulk-invoice-form" method="GET" action="{{ route('orders.batch.invoice') }}" target="_blank" class="hidden"></form>

<!-- Modal Pelunasan Gabungan -->
<dialog id="batch-settle-modal" closedby="any" class="p-0 bg-transparent max-w-lg w-full m-auto border-none outline-none overflow-visible">
    <div class="neo-box p-6 bg-white dark:bg-[#0c1222] w-full mx-auto shadow-[4px_4px_0px_0px_#0f172a] dark:shadow-[4px_4px_0px_0px_#000000] rounded-2xl border-2 border-slate-900 dark:border-slate-700 overflow-visible">
        <div class="flex items-center justify-between pb-3 border-b-2 border-black dark:border-slate-800 mb-4">
            <div>
                <h3 class="font-black text-base text-black dark:text-white">Pelunasan Gabungan (Sekaligus)</h3>
                <p id="batch-settle-subtitle" class="text-xs font-semibold text-slate-500 dark:text-slate-400 mt-0.5"></p>
            </div>
            <form method="dialog">
                <button type="submit" class="w-8 h-8 rounded-lg border-2 border-black dark:border-slate-700 bg-rose-200 hover:bg-rose-300 dark:bg-rose-500/20 dark:hover:bg-rose-500/30 dark:text-rose-300 text-black font-black text-base flex items-center justify-center cursor-pointer">
                    ✕
                </button>
            </form>
        </div>

        <form id="batch-settle-form" method="POST" action="{{ route('orders.batch.settle') }}" class="space-y-4">
            @csrf
            <div id="batch-settle-hidden-ids"></div>

            <!-- List of Unpaid Orders to be Settled -->
            <div class="p-3 bg-slate-50 dark:bg-slate-900 border-[1.5px] border-slate-800 dark:border-slate-700 rounded-xl space-y-2 max-h-44 overflow-y-auto">
                <div class="text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 tracking-wider">
                    Rincian Order yang Dilunasi
                </div>
                <div id="batch-settle-list" class="space-y-1.5 text-xs"></div>
            </div>

            <div class="p-3 bg-emerald-50 dark:bg-emerald-950/30 border-[1.5px] border-emerald-700 dark:border-emerald-700 rounded-xl flex items-center justify-between text-xs">
                <span class="font-black text-emerald-950 dark:text-emerald-200 uppercase">Total Pembayaran Diterima</span>
                <span id="batch-settle-grand-total" class="text-base font-black text-emerald-800 dark:text-emerald-300">Rp 0</span>
            </div>

            <div>
                <label class="block text-[11px] font-black uppercase text-slate-900 dark:text-white mb-1">Metode Pelunasan</label>
                <x-neo-select
                    name="payment_method"
                    required
                    value="transfer"
                    :options="[
                        'cash' => 'Tunai (Cash Laci)',
                        'qris' => 'QRIS Statis/Dinamis',
                        'transfer' => 'Transfer Bank',
                    ]"
                />
            </div>

            <div>
                <label for="batch_settle_notes" class="block text-[11px] font-black uppercase text-slate-900 dark:text-white mb-1">Catatan Tambahan (Opsional)</label>
                <input type="text"
                       id="batch_settle_notes"
                       name="notes"
                       placeholder="Misal: Transfer gabungan bendahara BPBD via BRI"
                       class="neo-input text-xs py-2 w-full">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button"
                        onclick="document.getElementById('batch-settle-modal').close()"
                        class="neo-btn bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs py-2 px-4 font-bold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="neo-btn bg-emerald-400 hover:bg-emerald-300 text-slate-950 text-xs py-2 px-4 font-black flex items-center gap-1.5 cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                    <x-icon name="check" class="w-4 h-4 stroke-[2.5]" />
                    <span>Konfirmasi Pelunasan</span>
                </button>
            </div>
        </form>
    </div>
</dialog>

@push('scripts')
<script>
(function() {
    function formatRp(amount) {
        return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
    }

    function getOrderCheckboxes() {
        return Array.from(document.querySelectorAll('input[data-order-checkbox]'));
    }

    function getUniqueOrderCount() {
        return new Set(getOrderCheckboxes().map(cb => cb.value)).size;
    }

    function getSelectedOrders() {
        const unique = new Map();
        getOrderCheckboxes().forEach(cb => {
            if (cb.checked && !unique.has(cb.value)) {
                unique.set(cb.value, {
                    id: cb.value,
                    orderNumber: cb.dataset.orderNumber || '',
                    customerName: cb.dataset.customerName || '',
                    title: cb.dataset.title || '',
                    total: parseFloat(cb.dataset.total || '0'),
                    remaining: parseFloat(cb.dataset.remaining || '0'),
                });
            }
        });
        return Array.from(unique.values());
    }

    function syncBulkToolbar() {
        const bar = document.getElementById('orders-bulk-bar');
        if (!bar) return;

        const totalUnique = getUniqueOrderCount();
        const selected = getSelectedOrders();
        const selectAllInputs = document.querySelectorAll('input[data-select-all-orders]');

        selectAllInputs.forEach(selectAll => {
            selectAll.checked = totalUnique > 0 && selected.length === totalUnique;
            selectAll.indeterminate = selected.length > 0 && selected.length < totalUnique;
        });

        if (selected.length === 0) {
            bar.classList.add('hidden');
            return;
        }

        bar.classList.remove('hidden');

        const totalAmount = selected.reduce((sum, item) => sum + item.total, 0);
        const totalRemaining = selected.reduce((sum, item) => sum + item.remaining, 0);
        const unpaidCount = selected.filter(item => item.remaining > 0).length;
        const distinctCustomers = new Set(selected.map(item => item.customerName.trim().toLowerCase()));
        const isMixedCustomer = distinctCustomers.size > 1;

        document.getElementById('bulk-selected-count').textContent = `${selected.length} order dipilih`;
        document.getElementById('bulk-selected-total').textContent = formatRp(totalAmount);
        document.getElementById('bulk-selected-remaining').textContent = formatRp(totalRemaining);

        const warnEl = document.getElementById('bulk-mixed-customer-warn');
        const invoiceBtn = document.getElementById('btn-bulk-invoice');
        if (warnEl) warnEl.classList.toggle('hidden', !isMixedCustomer);
        if (invoiceBtn) {
            invoiceBtn.disabled = isMixedCustomer;
            invoiceBtn.title = isMixedCustomer
                ? 'Pilih order dari customer yang sama untuk mencetak invoice gabungan'
                : 'Cetak 1 Invoice A4 Gabungan untuk order yang dipilih';
        }

        const settleBtn = document.getElementById('btn-bulk-settle');
        const settleLabel = document.getElementById('btn-bulk-settle-label');
        if (settleBtn) {
            settleBtn.disabled = unpaidCount === 0;
            settleBtn.title = unpaidCount === 0
                ? 'Semua order yang dipilih sudah lunas'
                : `Lunasi ${unpaidCount} order belum lunas sekaligus`;
        }
        if (settleLabel) {
            settleLabel.textContent = unpaidCount > 0
                ? `Lunasi (${formatRp(totalRemaining)})`
                : 'Sudah Lunas';
        }
    }

    window.clearOrderSelection = function() {
        getOrderCheckboxes().forEach(cb => { cb.checked = false; });
        syncBulkToolbar();
    };

    window.submitBulkInvoice = function() {
        const selected = getSelectedOrders();
        if (selected.length === 0) return;

        const form = document.getElementById('bulk-invoice-form');
        if (!form) return;
        form.innerHTML = '';
        selected.forEach(item => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'order_ids[]';
            input.value = item.id;
            form.appendChild(input);
        });
        form.submit();
    };

    window.openBatchSettleModal = function() {
        const unpaid = getSelectedOrders().filter(item => item.remaining > 0);
        if (unpaid.length === 0) return;

        const hiddenWrap = document.getElementById('batch-settle-hidden-ids');
        const listWrap = document.getElementById('batch-settle-list');
        const subtitle = document.getElementById('batch-settle-subtitle');
        const grandTotalEl = document.getElementById('batch-settle-grand-total');
        const modal = document.getElementById('batch-settle-modal');

        hiddenWrap.innerHTML = '';
        listWrap.innerHTML = '';

        let totalRemaining = 0;
        unpaid.forEach(item => {
            totalRemaining += item.remaining;

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'order_ids[]';
            hidden.value = item.id;
            hiddenWrap.appendChild(hidden);

            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 py-1 border-b last:border-b-0 border-slate-200 dark:border-slate-800';

            const left = document.createElement('div');
            left.className = 'min-w-0';
            const numEl = document.createElement('span');
            numEl.className = 'font-mono font-black text-slate-900 dark:text-white';
            numEl.textContent = item.orderNumber;
            const descEl = document.createElement('span');
            descEl.className = 'text-slate-600 dark:text-slate-400 ml-1.5 font-semibold';
            descEl.textContent = `${item.customerName} — ${item.title}`;
            left.appendChild(numEl);
            left.appendChild(descEl);

            const right = document.createElement('span');
            right.className = 'font-black text-rose-700 dark:text-rose-400 shrink-0';
            right.textContent = formatRp(item.remaining);

            row.appendChild(left);
            row.appendChild(right);
            listWrap.appendChild(row);
        });

        subtitle.textContent = `${unpaid.length} order belum lunas akan ditandai Lunas & Selesai.`;
        grandTotalEl.textContent = formatRp(totalRemaining);

        if (modal && typeof modal.showModal === 'function') {
            modal.showModal();
        }
    };

    // Event delegation so checkboxes keep working across mobile/desktop & live-filter DOM replacement
    document.addEventListener('change', (e) => {
        if (e.target.matches('input[data-select-all-orders]')) {
            const checked = e.target.checked;
            getOrderCheckboxes().forEach(cb => { cb.checked = checked; });
            document.querySelectorAll('input[data-select-all-orders]').forEach(sa => { sa.checked = checked; });
            syncBulkToolbar();
            return;
        }
        if (e.target.matches('input[data-order-checkbox]')) {
            const orderId = e.target.value;
            const checked = e.target.checked;
            getOrderCheckboxes().forEach(cb => {
                if (cb.value === orderId) cb.checked = checked;
            });
            syncBulkToolbar();
        }
    });

    // Reset toolbar cleanly whenever live filter swaps table HTML
    const resultsContainer = document.getElementById('filter-results-container');
    if (resultsContainer && typeof MutationObserver !== 'undefined') {
        const observer = new MutationObserver(() => syncBulkToolbar());
        observer.observe(resultsContainer, { childList: true });
    }

    function syncOrdersDatePickerVisual(inputEl, isoDate) {
        if (!inputEl) return;
        inputEl.value = isoDate || '';
        const wrap = inputEl.closest('[data-neo-datepicker-container]');
        const textEl = wrap?.querySelector('[data-datepicker-text]');
        if (!textEl) return;
        const placeholder = wrap.dataset.placeholder || 'Pilih Tanggal...';
        if (isoDate && /^\d{4}-\d{2}-\d{2}$/.test(isoDate)) {
            const [y, m, d] = isoDate.split('-');
            textEl.textContent = `${d}/${m}/${y}`;
            textEl.classList.remove('text-slate-400', 'dark:text-slate-500', 'font-medium');
            textEl.classList.add('text-slate-900', 'dark:text-white', 'font-extrabold');
        } else {
            textEl.textContent = placeholder;
            textEl.classList.remove('text-slate-900', 'dark:text-white', 'font-extrabold');
            textEl.classList.add('text-slate-400', 'dark:text-slate-500', 'font-medium');
        }
    }

    window.toggleOrdersCustomDates = function(value) {
        const container = document.getElementById('orders-custom-date-container');
        if (!container) return;

        const fromInput = document.getElementById('orders_date_from');
        const toInput = document.getElementById('orders_date_to');

        if (value === 'custom') {
            container.classList.remove('hidden');
            if (fromInput && !fromInput.value) {
                syncOrdersDatePickerVisual(fromInput, @json($orderSummary['date_from'] ?? now('Asia/Jakarta')->startOfMonth()->format('Y-m-d')));
            }
            if (toInput && !toInput.value) {
                syncOrdersDatePickerVisual(toInput, @json($orderSummary['date_to'] ?? now('Asia/Jakarta')->format('Y-m-d')));
            }
            if (window.refreshNeoDatePicker) {
                window.refreshNeoDatePicker();
            }
        } else {
            container.classList.add('hidden');
            syncOrdersDatePickerVisual(fromInput, '');
            syncOrdersDatePickerVisual(toInput, '');
        }
    };
})();
</script>
@endpush
@endsection
