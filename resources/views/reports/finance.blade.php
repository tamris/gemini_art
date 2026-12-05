@extends('layouts.app')

@section('title', 'Laporan Keuangan & Analisis Laba Rugi')

@section('content')
<style>
    .finance-print-doc {
        display: none;
    }

    @media print {
        html,
        body,
        html.dark,
        html.dark body,
        #main-content-wrapper,
        #main-content,
        main,
        .print-container,
        #filter-results-container {
            display: block !important;
            background: #ffffff !important;
            background-color: #ffffff !important;
            color: #0f172a !important;
            margin: 0 !important;
            padding: 0 !important;
            padding-left: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            min-height: auto !important;
            overflow: visible !important;
            box-shadow: none !important;
            color-scheme: light !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .no-print,
        .finance-screen-only,
        aside,
        header,
        footer,
        #sidebar-backdrop,
        dialog {
            display: none !important;
        }

        .finance-print-doc {
            display: block !important;
            background: #ffffff !important;
            color: #0f172a !important;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif !important;
            font-size: 10px !important;
            line-height: 1.45 !important;
        }

        .finance-print-doc * {
            box-shadow: none !important;
            text-shadow: none !important;
        }

        .fpd-header {
            display: flex !important;
            justify-content: space-between !important;
            align-items: flex-start !important;
            padding-bottom: 10px !important;
            margin-bottom: 14px !important;
            border-bottom: 2px solid #0f172a !important;
        }

        .fpd-brand {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
        }

        .fpd-logo {
            width: 34px !important;
            height: 34px !important;
            border-radius: 5px !important;
            background: #0f172a !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            font-size: 13px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            letter-spacing: 0.5px !important;
        }

        .fpd-kpi-grid {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 8px !important;
            margin-bottom: 14px !important;
        }

        .fpd-kpi-box {
            border: 1px solid #cbd5e1 !important;
            border-radius: 4px !important;
            padding: 8px 10px !important;
            background: #f8fafc !important;
        }

        .fpd-section {
            margin-bottom: 14px !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        .fpd-section-allow-break {
            margin-bottom: 14px !important;
        }

        .fpd-section-title {
            font-size: 10px !important;
            font-weight: 800 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.6px !important;
            color: #0f172a !important;
            margin-bottom: 5px !important;
            padding-bottom: 3px !important;
            border-bottom: 1px solid #cbd5e1 !important;
        }

        .fpd-table {
            width: 100% !important;
            border-collapse: collapse !important;
            font-size: 9.5px !important;
            background: #ffffff !important;
        }

        .fpd-table th {
            background: #f1f5f9 !important;
            color: #0f172a !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            font-size: 8.5px !important;
            letter-spacing: 0.4px !important;
            padding: 6px 8px !important;
            border-top: 1px solid #94a3b8 !important;
            border-bottom: 1px solid #94a3b8 !important;
            text-align: left !important;
        }

        .fpd-table td {
            padding: 5px 8px !important;
            border-bottom: 1px solid #e2e8f0 !important;
            color: #1e293b !important;
            vertical-align: middle !important;
        }

        .fpd-table tr.fpd-group td {
            background: #f8fafc !important;
            font-weight: 700 !important;
            color: #0f172a !important;
            font-size: 9px !important;
            letter-spacing: 0.3px !important;
            padding-top: 6px !important;
            padding-bottom: 6px !important;
        }

        .fpd-table tr.fpd-subtotal td {
            background: #f1f5f9 !important;
            font-weight: 700 !important;
            color: #0f172a !important;
            border-top: 1px solid #94a3b8 !important;
            border-bottom: 1px solid #94a3b8 !important;
        }

        .fpd-table tr.fpd-total-profit td {
            background: #ecfdf5 !important;
            color: #065f46 !important;
            font-weight: 800 !important;
            font-size: 10px !important;
            border-top: 1.5px solid #0f172a !important;
            border-bottom: 2px solid #0f172a !important;
            padding-top: 7px !important;
            padding-bottom: 7px !important;
        }

        .fpd-table tr.fpd-total-loss td {
            background: #fff1f2 !important;
            color: #9f1239 !important;
            font-weight: 800 !important;
            font-size: 10px !important;
            border-top: 1.5px solid #0f172a !important;
            border-bottom: 2px solid #0f172a !important;
            padding-top: 7px !important;
            padding-bottom: 7px !important;
        }

        .fpd-num {
            text-align: right !important;
            font-variant-numeric: tabular-nums !important;
            white-space: nowrap !important;
        }

        .fpd-center {
            text-align: center !important;
        }

        .fpd-green {
            color: #047857 !important;
            font-weight: 700 !important;
        }

        .fpd-red {
            color: #be123c !important;
            font-weight: 700 !important;
        }

        .fpd-muted {
            color: #64748b !important;
        }

        .fpd-footer {
            margin-top: 16px !important;
            padding-top: 8px !important;
            border-top: 1px solid #cbd5e1 !important;
            display: flex !important;
            justify-content: space-between !important;
            font-size: 8.5px !important;
            color: #64748b !important;
        }

        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }
    }
</style>

<div class="print-container space-y-6">

    <!-- Header Section (Screen Only) -->
    <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">Laporan Keuangan & Laba Rugi</h1>

        <div class="grid grid-cols-2 sm:flex sm:flex-nowrap items-center gap-2 w-full sm:w-auto shrink-0">
            <div data-live-sync="finance-export-btn" class="w-full sm:w-auto">
                <a href="{{ route('reports.finance.export-excel', request()->query()) }}"
                   title="Unduh Laporan Keuangan dalam format Excel (.xlsx)"
                   class="w-full sm:w-auto neo-btn bg-emerald-400 hover:bg-emerald-300 dark:bg-emerald-400 dark:hover:bg-emerald-300 dark:border-slate-800 text-xs py-2 px-3 sm:px-3.5 font-black text-slate-950 flex items-center justify-center gap-1.5 cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000] whitespace-nowrap">
                    <x-icon name="file-spreadsheet" class="w-4 h-4 text-slate-950 shrink-0" />
                    <span>Unduh Excel</span>
                </a>
            </div>
            <button onclick="window.print()" 
                    title="Cetak atau simpan sebagai PDF"
                    class="w-full sm:w-auto neo-btn bg-slate-900 hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 dark:border-slate-700 text-xs py-2 px-3 sm:px-4 font-black text-white flex items-center justify-center gap-1.5 cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000] whitespace-nowrap">
                <x-icon name="printer" class="w-4 h-4 text-amber-300 shrink-0" />
                <span>Cetak / PDF</span>
            </button>
        </div>
    </div>

    <!-- Filter Bar (Screen Only - Auto Instant Filter) -->
    <div class="no-print neo-box p-3.5 sm:p-4 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] relative overflow-visible z-20">
        <form method="GET" action="{{ route('reports.finance') }}" data-auto-submit class="grid grid-cols-2 sm:flex sm:flex-wrap items-end gap-2.5 sm:gap-3">
            
            <!-- Filter Cabang (Owner Only) -->
            @if(Auth::user()->isOwner())
            <div class="col-span-1 sm:w-56">
                <label class="block text-[10px] sm:text-[11px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Cabang</label>
                @php
                    $finBranchOpts = ['' => 'Semua Cabang'];
                    foreach($branches as $b) {
                        $finBranchOpts[$b->id] = $b->code . ' - ' . $b->name;
                    }
                @endphp
                <x-neo-select name="branch_id" :options="$finBranchOpts" :value="$branchId" />
            </div>
            @endif

            <!-- Filter Periode Cepat -->
            <div class="{{ Auth::user()->isOwner() ? 'col-span-1' : 'col-span-2' }} sm:w-52">
                <label class="block text-[10px] sm:text-[11px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Rentang Waktu</label>
                <x-neo-select 
                    name="period" 
                    id="period-selector"
                    onchange="toggleCustomDates(this.value);"
                    :value="$period"
                    :options="[
                        'this_month' => 'Bulan Ini',
                        'last_month' => 'Bulan Lalu',
                        'today' => 'Hari Ini',
                        'this_week' => 'Minggu Ini',
                        'this_year' => 'Tahun Ini',
                        'custom' => 'Pilih Tanggal...',
                    ]" 
                />
            </div>

            <!-- Custom Date Range Pickers (Bespoke Soft Neo-Datepicker) -->
            <div id="custom-date-container" class="{{ $period === 'custom' ? '' : 'hidden' }} col-span-2 sm:w-auto">
                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-end gap-2.5 sm:gap-3">
                
                <!-- Dari Tanggal -->
                <div class="relative sm:w-40" data-neo-datepicker-container data-mode="date" data-placeholder="Dari Tanggal...">
                    <label class="block text-[10px] sm:text-[11px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Dari</label>
                    <input type="hidden" name="date_from" value="{{ request('date_from', $startDate->format('Y-m-d')) }}">

                    <button type="button" 
                            data-datepicker-toggle
                            class="w-full flex items-center justify-between bg-white dark:bg-slate-900 border-[1.5px] border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-200 shadow-[1.5px_1.5px_0px_0px_#e2e8f0] dark:shadow-[1.5px_1.5px_0px_0px_#000000] hover:border-slate-800 dark:hover:border-slate-600 focus:outline-none cursor-pointer text-left h-[40px] transition-all">
                        <span data-datepicker-text class="truncate {{ request('date_from') ? 'text-slate-900 dark:text-white font-extrabold' : 'text-slate-400 dark:text-slate-500 font-medium' }}">
                            {{ request('date_from') ? date('d/m/Y', strtotime(request('date_from'))) : 'Dari Tanggal...' }}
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
                                <span data-cal-month>Oktober</span>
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
                <div class="relative sm:w-40" data-neo-datepicker-container data-mode="date" data-placeholder="Sampai Tanggal...">
                    <label class="block text-[10px] sm:text-[11px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Sampai</label>
                    <input type="hidden" name="date_to" value="{{ request('date_to', $endDate->format('Y-m-d')) }}">

                    <button type="button" 
                            data-datepicker-toggle
                            class="w-full flex items-center justify-between bg-white dark:bg-slate-900 border-[1.5px] border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 dark:text-slate-200 shadow-[1.5px_1.5px_0px_0px_#e2e8f0] dark:shadow-[1.5px_1.5px_0px_0px_#000000] hover:border-slate-800 dark:hover:border-slate-600 focus:outline-none cursor-pointer text-left h-[40px] transition-all">
                        <span data-datepicker-text class="truncate {{ request('date_to') ? 'text-slate-900 dark:text-white font-extrabold' : 'text-slate-400 dark:text-slate-500 font-medium' }}">
                            {{ request('date_to') ? date('d/m/Y', strtotime(request('date_to'))) : 'Sampai Tanggal...' }}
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
                                <span data-cal-month>Oktober</span>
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

            <!-- Mobile Footer Bar (Date Range left + Compact Reset right) | Unwraps seamlessly on sm+ -->
            <div class="col-span-2 flex items-center justify-between gap-2 pt-2.5 border-t border-slate-200/80 dark:border-slate-800 sm:contents">
                <!-- Reset Button (Compact) -->
                <div class="order-2 sm:order-none shrink-0">
                    <a href="{{ route('reports.finance') }}" 
                       title="Reset Filter ke Default" 
                       class="neo-btn {{ request()->anyFilled(['branch_id', 'date_from', 'date_to']) || (request('period') && request('period') !== 'this_month') ? 'bg-amber-200 dark:bg-amber-300 dark:text-slate-950 hover:bg-amber-300 text-slate-900 border-slate-800 font-black' : 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 text-slate-600 font-bold dark:border-slate-700' }} text-xs py-1.5 sm:py-2 px-3 sm:px-3.5 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] flex items-center justify-center gap-1.5 transition-all h-9 sm:h-[40px]">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        <span>Reset</span>
                    </a>
                </div>

                <div class="order-1 sm:order-none sm:ml-auto inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-500 dark:text-slate-400 sm:h-[40px] tabular-nums">
                    <x-icon name="calendar" class="w-3.5 h-3.5 shrink-0" />
                    <span data-live-sync="finance-period-range">{{ $startDate->translatedFormat('d M Y') }} &ndash; {{ $endDate->translatedFormat('d M Y') }}</span>
                </div>
            </div>

        </form>
    </div>

    <!-- Live Filter Results Container (Smooth Seamless Replacement) -->
    <div id="filter-results-container" class="space-y-6">

        <!-- ================================================================ -->
        <!-- DEDICATED CORPORATE PRINT / PDF LAYOUT (PURE LIGHT, NO BRUTALISM) -->
        <!-- ================================================================ -->
        <div class="finance-print-doc">
            <!-- Formal Document Header -->
            <div class="fpd-header">
                <div class="fpd-brand">
                    <div class="fpd-logo">GA</div>
                    <div>
                        <div style="font-size:14px; font-weight:800; color:#0f172a; letter-spacing:-0.2px;">GEMINI ART</div>
                        <div style="font-size:9px; color:#475569;">Studio Desain &amp; Percetakan Multi-Cabang</div>
                    </div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:12px; font-weight:800; color:#0f172a; letter-spacing:0.3px;">LAPORAN KEUANGAN &amp; LABA RUGI</div>
                    <div style="font-size:9px; color:#334155; margin-top:2px;">
                        Periode: <strong>{{ $periodLabel }}</strong> ({{ $startDate->translatedFormat('d M Y') }} &ndash; {{ $endDate->translatedFormat('d M Y') }})
                    </div>
                    <div style="font-size:9px; color:#334155;">
                        Cabang: <strong>{{ $selectedBranch ? ($selectedBranch->code . ' - ' . $selectedBranch->name) : 'Konsolidasi Seluruh Cabang' }}</strong>
                        &nbsp;&bull;&nbsp;
                        Dicetak: {{ now('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB
                    </div>
                </div>
            </div>

            <!-- 4-Column Executive KPI Strip -->
            <div class="fpd-kpi-grid">
                <div class="fpd-kpi-box">
                    <div style="font-size:8px; font-weight:700; text-transform:uppercase; color:#64748b;">Total Omzet Penjualan</div>
                    <div style="font-size:12.5px; font-weight:800; color:#0f172a; margin-top:2px; font-variant-numeric:tabular-nums;">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
                    <div style="font-size:8px; color:#64748b; margin-top:2px;">{{ $totalOrdersInPeriod }} order terbayar</div>
                </div>
                <div class="fpd-kpi-box">
                    <div style="font-size:8px; font-weight:700; text-transform:uppercase; color:#64748b;">Laba Kotor (Gross)</div>
                    <div style="font-size:12.5px; font-weight:800; color:#0f172a; margin-top:2px; font-variant-numeric:tabular-nums;">Rp {{ number_format($grossProfit, 0, ',', '.') }}</div>
                    <div style="font-size:8px; color:#64748b; margin-top:2px;">Margin {{ $grossProfitMargin }}% &bull; HPP Rp {{ number_format($totalCogs, 0, ',', '.') }}</div>
                </div>
                <div class="fpd-kpi-box">
                    <div style="font-size:8px; font-weight:700; text-transform:uppercase; color:#64748b;">Biaya Operasional</div>
                    <div style="font-size:12.5px; font-weight:800; color:#be123c; margin-top:2px; font-variant-numeric:tabular-nums;">Rp {{ number_format($totalOperatingExpense, 0, ',', '.') }}</div>
                    <div style="font-size:8px; color:#64748b; margin-top:2px;">Petty cash, refund &amp; lainnya</div>
                </div>
                <div class="fpd-kpi-box" style="background:{{ $netRealProfit >= 0 ? '#ecfdf5' : '#fff1f2' }} !important; border-color:{{ $netRealProfit >= 0 ? '#a7f3d0' : '#fecdd3' }} !important;">
                    <div style="font-size:8px; font-weight:700; text-transform:uppercase; color:{{ $netRealProfit >= 0 ? '#065f46' : '#9f1239' }};">Laba Bersih Riil</div>
                    <div style="font-size:12.5px; font-weight:800; color:{{ $netRealProfit >= 0 ? '#065f46' : '#9f1239' }}; margin-top:2px; font-variant-numeric:tabular-nums;">
                        {{ $netRealProfit < 0 ? '-' : '' }}Rp {{ number_format(abs($netRealProfit), 0, ',', '.') }}
                    </div>
                    <div style="font-size:8px; color:{{ $netRealProfit >= 0 ? '#047857' : '#be123c' }}; margin-top:2px;">Margin Bersih {{ $netRealProfitMargin }}%</div>
                </div>
            </div>

            <!-- Section 1: Profit & Loss Table -->
            <div class="fpd-section">
                <div class="fpd-section-title">1. Laporan Laba Rugi &amp; Arus Kas</div>
                <table class="fpd-table">
                    <thead>
                        <tr>
                            <th style="width:52%;">Uraian</th>
                            <th class="fpd-num" style="width:22%;">Nominal (Rp)</th>
                            <th class="fpd-num" style="width:12%;">Rasio</th>
                            <th style="width:14%;">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="fpd-group"><td colspan="4">A. Pendapatan Usaha (Omzet Penjualan)</td></tr>
                        <tr>
                            <td style="padding-left:18px !important;">Pendapatan Order Desain &amp; Cetak (DP + Pelunasan)</td>
                            <td class="fpd-num">Rp {{ number_format($orderRevenue, 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">{{ $totalRevenue > 0 ? number_format(($orderRevenue / $totalRevenue) * 100, 1) . '%' : '0.0%' }}</td>
                            <td class="fpd-muted">Tiket desain</td>
                        </tr>
                        <tr>
                            <td style="padding-left:18px !important;">Pendapatan Kasir Ritel (POS)</td>
                            <td class="fpd-num">Rp {{ number_format($retailPosRevenue, 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">{{ $totalRevenue > 0 ? number_format(($retailPosRevenue / $totalRevenue) * 100, 1) . '%' : '0.0%' }}</td>
                            <td class="fpd-muted">Penjualan POS</td>
                        </tr>
                        <tr class="fpd-subtotal">
                            <td>Total Omzet Penjualan</td>
                            <td class="fpd-num">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</td>
                            <td class="fpd-num">100.0%</td>
                            <td class="fpd-muted">Bruto</td>
                        </tr>

                        <tr class="fpd-group"><td colspan="4">B. Harga Pokok Penjualan (HPP / Modal Vendor)</td></tr>
                        <tr>
                            <td style="padding-left:18px !important;">HPP Proporsional (Biaya Modal Produksi / Vendor)</td>
                            <td class="fpd-num">Rp {{ number_format($totalCogs, 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">{{ $totalRevenue > 0 ? number_format(($totalCogs / $totalRevenue) * 100, 1) . '%' : '0.0%' }}</td>
                            <td class="fpd-muted">{{ $incompleteCostOrdersCount > 0 ? $incompleteCostOrdersCount . ' blm diisi' : 'Lengkap' }}</td>
                        </tr>
                        <tr class="fpd-subtotal">
                            <td>Laba Kotor (Gross Profit)</td>
                            <td class="fpd-num">Rp {{ number_format($grossProfit, 0, ',', '.') }}</td>
                            <td class="fpd-num">{{ $grossProfitMargin }}%</td>
                            <td class="fpd-muted">Omzet - HPP</td>
                        </tr>

                        <tr class="fpd-group"><td colspan="4">C. Biaya Operasional &amp; Pengeluaran</td></tr>
                        <tr>
                            <td style="padding-left:18px !important;">Pengeluaran Operasional / Petty Cash</td>
                            <td class="fpd-num">Rp {{ number_format($operationalExpense, 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">{{ $totalRevenue > 0 ? number_format(($operationalExpense / $totalRevenue) * 100, 1) . '%' : '0.0%' }}</td>
                            <td class="fpd-muted">Operasional</td>
                        </tr>
                        <tr>
                            <td style="padding-left:18px !important;">Pengembalian Dana Pelanggan (Refund)</td>
                            <td class="fpd-num">Rp {{ number_format($refundExpense, 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">{{ $totalRevenue > 0 ? number_format(($refundExpense / $totalRevenue) * 100, 1) . '%' : '0.0%' }}</td>
                            <td class="fpd-muted">Batal / refund</td>
                        </tr>
                        <tr>
                            <td style="padding-left:18px !important;">Pengeluaran Lain-Lain</td>
                            <td class="fpd-num">Rp {{ number_format($otherExpense, 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">{{ $totalRevenue > 0 ? number_format(($otherExpense / $totalRevenue) * 100, 1) . '%' : '0.0%' }}</td>
                            <td class="fpd-muted">Lain-lain</td>
                        </tr>
                        <tr class="fpd-subtotal">
                            <td>Total Biaya Operasional</td>
                            <td class="fpd-num fpd-red">Rp {{ number_format($totalOperatingExpense, 0, ',', '.') }}</td>
                            <td class="fpd-num">{{ $totalRevenue > 0 ? number_format(($totalOperatingExpense / $totalRevenue) * 100, 1) . '%' : '0.0%' }}</td>
                            <td class="fpd-muted">Total beban</td>
                        </tr>

                        <tr class="{{ $netRealProfit >= 0 ? 'fpd-total-profit' : 'fpd-total-loss' }}">
                            <td>LABA BERSIH RIIL (NET PROFIT)</td>
                            <td class="fpd-num">{{ $netRealProfit < 0 ? '-' : '' }}Rp {{ number_format(abs($netRealProfit), 0, ',', '.') }}</td>
                            <td class="fpd-num">{{ $netRealProfitMargin }}%</td>
                            <td>{{ $netRealProfit >= 0 ? 'Surplus' : 'Defisit' }}</td>
                        </tr>

                        <tr class="fpd-group"><td colspan="4">D. Ringkasan Arus Kas &amp; Piutang Berjalan</td></tr>
                        <tr>
                            <td style="padding-left:18px !important;">Pemasukan Non-Penjualan (Modal Awal / Lain-Lain)</td>
                            <td class="fpd-num">Rp {{ number_format($otherIncome, 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">-</td>
                            <td class="fpd-muted">Non-omzet</td>
                        </tr>
                        <tr>
                            <td style="padding-left:18px !important;">Total Kas Masuk / Total Kas Keluar</td>
                            <td class="fpd-num">Rp {{ number_format($totalCashIn, 0, ',', '.') }} / Rp {{ number_format($totalCashOut, 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">-</td>
                            <td class="fpd-muted">Mutasi kas</td>
                        </tr>
                        <tr>
                            <td style="padding-left:18px !important;">Arus Kas Bersih (Net Cash Flow)</td>
                            <td class="fpd-num {{ $netCashFlow >= 0 ? 'fpd-green' : 'fpd-red' }}">{{ $netCashFlow < 0 ? '-' : '' }}Rp {{ number_format(abs($netCashFlow), 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">-</td>
                            <td class="fpd-muted">Masuk - Keluar</td>
                        </tr>
                        <tr>
                            <td style="padding-left:18px !important;">Total Piutang Pelanggan Berjalan</td>
                            <td class="fpd-num {{ $totalReceivables > 0 ? 'fpd-red' : 'fpd-green' }}">Rp {{ number_format($totalReceivables, 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">{{ $unpaidOrdersCount }} order</td>
                            <td class="fpd-muted">Belum lunas</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Section 2: Payment Channels -->
            <div class="fpd-section">
                <div class="fpd-section-title">2. Komposisi Metode Pembayaran Omzet</div>
                <table class="fpd-table">
                    <thead>
                        <tr>
                            <th style="width:52%;">Metode Pembayaran</th>
                            <th class="fpd-num" style="width:28%;">Nominal (Rp)</th>
                            <th class="fpd-num" style="width:20%;">Proporsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($paymentSplit as $split)
                        <tr>
                            <td>{{ $split['label'] }}</td>
                            <td class="fpd-num">Rp {{ number_format($split['amount'], 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-muted">{{ number_format($split['percentage'], 1) }}%</td>
                        </tr>
                        @endforeach
                        <tr class="fpd-subtotal">
                            <td>Total Penerimaan Omzet</td>
                            <td class="fpd-num">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</td>
                            <td class="fpd-num">100.0%</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Section 3: Multi-Branch Comparison (Consolidation Only) -->
            @if(!$branchId && count($branchComparison) > 0)
            <div class="fpd-section">
                <div class="fpd-section-title">3. Perbandingan Performa Antar Cabang</div>
                <table class="fpd-table">
                    <thead>
                        <tr>
                            <th>Cabang</th>
                            <th class="fpd-num">Omzet</th>
                            <th class="fpd-num">HPP</th>
                            <th class="fpd-num">Biaya Ops</th>
                            <th class="fpd-num">Laba Bersih</th>
                            <th class="fpd-num">Saldo Laci</th>
                            <th class="fpd-num">Piutang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($branchComparison as $bComp)
                        <tr>
                            <td><strong>{{ $bComp['branch']->code }}</strong> &ndash; {{ $bComp['branch']->name }}</td>
                            <td class="fpd-num">Rp {{ number_format($bComp['revenue'], 0, ',', '.') }}</td>
                            <td class="fpd-num">Rp {{ number_format($bComp['cogs'], 0, ',', '.') }}</td>
                            <td class="fpd-num">Rp {{ number_format($bComp['expense'], 0, ',', '.') }}</td>
                            <td class="fpd-num {{ $bComp['profit'] >= 0 ? 'fpd-green' : 'fpd-red' }}">{{ $bComp['profit'] < 0 ? '-' : '' }}Rp {{ number_format(abs($bComp['profit']), 0, ',', '.') }}</td>
                            <td class="fpd-num">Rp {{ number_format($bComp['cash_balance'], 0, ',', '.') }}</td>
                            <td class="fpd-num {{ $bComp['receivables'] > 0 ? 'fpd-red' : 'fpd-muted' }}">Rp {{ number_format($bComp['receivables'], 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            <!-- Section 4: Outstanding Receivables -->
            @if($topUnpaidOrders->count() > 0)
            <div class="fpd-section-allow-break">
                <div class="fpd-section-title">{{ !$branchId && count($branchComparison) > 0 ? '4' : '3' }}. Daftar Piutang Pelanggan Terbesar ({{ $unpaidOrdersCount }} Order Belum Lunas)</div>
                <table class="fpd-table">
                    <thead>
                        <tr>
                            <th>No. Order</th>
                            <th>Customer</th>
                            <th>Cabang</th>
                            <th class="fpd-num">Total Tagihan</th>
                            <th class="fpd-num">Sudah Bayar</th>
                            <th class="fpd-num">Sisa Piutang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topUnpaidOrders as $unpaid)
                        <tr>
                            <td><strong>{{ $unpaid->order_number }}</strong></td>
                            <td>{{ $unpaid->customer_name }}</td>
                            <td>{{ $unpaid->branch?->code ?? '-' }}</td>
                            <td class="fpd-num">Rp {{ number_format($unpaid->total_amount, 0, ',', '.') }}</td>
                            <td class="fpd-num">Rp {{ number_format($unpaid->paid_amount, 0, ',', '.') }}</td>
                            <td class="fpd-num fpd-red">Rp {{ number_format($unpaid->remaining_amount, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            <!-- Clean Minimal Footer (No Signature Block) -->
            <div class="fpd-footer">
                <span>Gemini Art Multi-Cabang &bull; Dokumen Laporan Keuangan Internal</span>
                <span>Dicetak oleh {{ Auth::user()->name }} &bull; {{ now('Asia/Jakarta')->translatedFormat('d/m/Y H:i') }} WIB</span>
            </div>
        </div>

        <!-- ================================================================ -->
        <!-- INTERACTIVE SCREEN UI (HIDDEN ON PRINT / PDF)                    -->
        <!-- ================================================================ -->
        <div class="finance-screen-only space-y-6">

        <!-- Executive KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            
            <!-- Total Pendapatan Operasional (Omset) -->
            <div class="p-3.5 sm:p-4 bg-emerald-100 dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 rounded-2xl shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] print-card flex flex-col justify-between">
                <div>
                    <div class="text-[10px] sm:text-xs font-black uppercase text-slate-800 dark:text-emerald-400 mb-1 flex items-center justify-between">
                        <span class="truncate uppercase">Total Omset Usaha</span>
                        <div class="w-6 h-6 rounded-lg bg-emerald-300 dark:bg-emerald-500/20 border border-black dark:border-emerald-500/50 flex items-center justify-center shrink-0">
                            <x-icon name="trending-up" class="w-3.5 h-3.5 text-slate-950 dark:text-emerald-300" />
                        </div>
                    </div>
                    <div class="text-base sm:text-2xl font-black text-slate-950 dark:text-white tracking-tight leading-tight">
                        Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                    </div>
                </div>
                <div class="mt-2 text-[10px] sm:text-xs font-bold text-slate-700 dark:text-emerald-400 truncate">
                    Cetak: Rp {{ number_format($orderRevenue, 0, ',', '.') }} &bull; POS: Rp {{ number_format($retailPosRevenue, 0, ',', '.') }}
                </div>
            </div>

            <!-- Total Beban Operasional -->
            <div class="p-3.5 sm:p-4 bg-rose-100 dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 rounded-2xl shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] print-card flex flex-col justify-between">
                <div>
                    <div class="text-[10px] sm:text-xs font-black uppercase text-slate-800 dark:text-rose-400 mb-1 flex items-center justify-between">
                        <span class="truncate uppercase">Total Beban Operasional</span>
                        <div class="w-6 h-6 rounded-lg bg-rose-300 dark:bg-rose-500/20 border border-black dark:border-rose-500/50 flex items-center justify-center shrink-0">
                            <x-icon name="trending-down" class="w-3.5 h-3.5 text-slate-950 dark:text-rose-300" />
                        </div>
                    </div>
                    <div class="text-base sm:text-2xl font-black text-rose-950 dark:text-white tracking-tight leading-tight">
                        Rp {{ number_format($totalOperatingExpense, 0, ',', '.') }}
                    </div>
                </div>
                <div class="mt-2 text-[10px] sm:text-xs font-bold text-rose-800 dark:text-rose-400 truncate">
                    Petty cash, belanja toko, & refund
                </div>
            </div>

            <!-- Laba Bersih -->
            <div class="p-3.5 sm:p-4 bg-cyan-100 dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 rounded-2xl shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] print-card flex flex-col justify-between">
                <div>
                    <div class="text-[10px] sm:text-xs font-black uppercase text-slate-800 dark:text-cyan-400 mb-1 flex items-center justify-between gap-2">
                        <span class="truncate uppercase">Laba Bersih</span>
                        <span class="px-2 py-0.5 rounded-full border border-black dark:border-slate-700 text-[9px] font-black shrink-0 bg-cyan-300 text-cyan-950 dark:bg-cyan-950/60 dark:text-cyan-300 uppercase">
                            MARGIN {{ round($profitMargin) }}%
                        </span>
                    </div>
                    <div class="text-base sm:text-2xl font-black text-cyan-950 dark:text-white tracking-tight leading-tight">
                        {{ $netOperatingProfit >= 0 ? '+' : '' }} Rp {{ number_format($netOperatingProfit, 0, ',', '.') }}
                    </div>
                </div>
                <div class="mt-2 text-[10px] sm:text-xs font-bold {{ $incompleteCostOrdersCount > 0 ? 'text-amber-800 dark:text-amber-300' : 'text-slate-700 dark:text-slate-400' }} truncate">
                    @if($incompleteCostOrdersCount > 0)
                        Estimasi &bull; {{ $incompleteCostOrdersCount }} order belum isi HPP
                    @else
                        Omset dikurangi HPP & operasional
                    @endif
                </div>
            </div>

            <!-- Piutang Pelanggan (Outstanding) -->
            <div class="p-3.5 sm:p-4 bg-amber-100 dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 rounded-2xl shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] print-card flex flex-col justify-between">
                <div>
                    <div class="text-[10px] sm:text-xs font-black uppercase text-slate-800 dark:text-amber-400 mb-1 flex items-center justify-between">
                        <span class="truncate uppercase">Piutang Tertahan</span>
                        <div class="w-6 h-6 rounded-lg bg-amber-300 dark:bg-amber-500/20 border border-black dark:border-amber-500/50 flex items-center justify-center shrink-0">
                            <x-icon name="clock" class="w-3.5 h-3.5 text-slate-950 dark:text-amber-300" />
                        </div>
                    </div>
                    <div class="text-base sm:text-2xl font-black text-amber-950 dark:text-white tracking-tight leading-tight">
                        Rp {{ number_format($totalReceivables, 0, ',', '.') }}
                    </div>
                </div>
                <div class="mt-2 text-[10px] sm:text-xs font-bold text-amber-800 dark:text-amber-400 truncate">
                    Dari {{ $unpaidOrdersCount }} pesanan belum lunas / DP
                </div>
            </div>

        </div>

    <!-- 2 Column Financial Breakdown: P&L vs Payment Split -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- Left: Laporan Laba Rugi Detail (7 cols) -->
        <div class="lg:col-span-7 neo-box p-4 sm:p-6 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] space-y-5 print-card">
            
            <div class="flex items-center justify-between pb-3 border-b-2 border-slate-900 dark:border-slate-800">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 bg-amber-300 flex items-center justify-center font-black text-slate-900">
                        <x-icon name="file-text" class="w-4 h-4" />
                    </div>
                    <h2 class="text-base font-black text-slate-900 dark:text-white">Rincian Laba & Rugi (P&L)</h2>
                </div>
            </div>

            <!-- Revenue Section -->
            <div class="space-y-2 text-xs">
                <div class="font-black text-emerald-800 dark:text-emerald-400 uppercase text-[11px] tracking-wider">
                    1. Pendapatan Operasional
                </div>

                <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 space-y-2">
                    <div class="flex justify-between items-center text-slate-700 dark:text-slate-300">
                        <span class="font-bold flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Omset Order Desain & Cetak
                        </span>
                        <span class="font-black text-slate-900 dark:text-white">Rp {{ number_format($orderRevenue, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-slate-700 dark:text-slate-300">
                        <span class="font-bold flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-cyan-500"></span>
                            Omset Kasir Ritel POS
                        </span>
                        <span class="font-black text-slate-900 dark:text-white">Rp {{ number_format($retailPosRevenue, 0, ',', '.') }}</span>
                    </div>
                    @if($otherIncome > 0)
                    <div class="flex justify-between items-center text-slate-500 dark:text-slate-400 text-[11px]">
                        <span>Pemasukan Lainnya / Modal Kas Awal</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Rp {{ number_format($otherIncome, 0, ',', '.') }}</span>
                    </div>
                    @endif
                </div>

                <div class="flex justify-between items-center px-3 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-700 font-black text-emerald-950 dark:text-emerald-300">
                    <span>TOTAL OMSET</span>
                    <span class="text-sm">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Cost of Goods Sold (COGS / HPP) Section -->
            <div class="space-y-2 text-xs pt-2">
                <div class="font-black text-amber-800 dark:text-amber-400 uppercase text-[11px] tracking-wider">
                    2. Biaya Pokok Penjualan (HPP / Modal)
                </div>

                <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 space-y-2">
                    <div class="flex justify-between items-center text-slate-700 dark:text-slate-300">
                        <span class="font-bold flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            Modal Vendor & Bahan Cetak
                        </span>
                        <span class="font-black text-amber-700 dark:text-amber-400">Rp {{ number_format($totalCogs, 0, ',', '.') }}</span>
                    </div>
                    @if($incompleteCostOrdersCount > 0)
                    <div class="p-2 rounded-lg bg-amber-100/70 dark:bg-amber-950/40 border border-amber-300/80 dark:border-amber-700 text-[11px] text-amber-900 dark:text-amber-300 font-semibold flex flex-wrap items-center justify-between gap-2">
                        <span class="flex items-center gap-1.5">
                            <x-icon name="alert-triangle" class="w-3.5 h-3.5 shrink-0 text-amber-700 dark:text-amber-400" />
                            <span><strong>{{ $incompleteCostOrdersCount }} pesanan</strong> di periode ini belum diisi HPP/modalnya.</span>
                        </span>
                        <a href="{{ route('orders.index', ['cost_status' => 'missing']) }}" class="font-black underline text-amber-950 dark:text-amber-200 hover:text-amber-700 shrink-0">
                            Lengkapi HPP &rarr;
                        </a>
                    </div>
                    @endif
                </div>

                <!-- Subtotal Laba Kotor (Gross Profit) -->
                <div class="flex justify-between items-center px-3 py-2 rounded-xl bg-teal-50 dark:bg-teal-950/40 border border-teal-300 dark:border-teal-700 font-black text-teal-950 dark:text-teal-300">
                    <span>LABA KOTOR ({{ $grossProfitMargin }}%)</span>
                    <span class="text-sm">Rp {{ number_format($grossProfit, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Expense Section -->
            <div class="space-y-2 text-xs pt-2">
                <div class="font-black text-rose-800 dark:text-rose-400 uppercase text-[11px] tracking-wider">
                    3. Beban Operasional
                </div>

                <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 space-y-2 tabular-nums">
                    <div class="flex justify-between items-center gap-3 text-slate-700 dark:text-slate-300">
                        <span class="font-bold flex items-center gap-1.5 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                            <span>Operasional Toko (Petty Cash, Listrik, Bahan)</span>
                        </span>
                        <span class="font-black text-rose-700 dark:text-rose-400 shrink-0 whitespace-nowrap">Rp {{ number_format($operationalExpense, 0, ',', '.') }}</span>
                    </div>
                    @if($refundExpense > 0)
                    <div class="flex justify-between items-center gap-3 text-slate-700 dark:text-slate-300">
                        <span class="font-bold flex items-center gap-1.5 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                            <span>Refund DP Order</span>
                        </span>
                        <span class="font-black text-rose-700 dark:text-rose-400 shrink-0 whitespace-nowrap">Rp {{ number_format($refundExpense, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    @if($otherExpense > 0)
                    <div class="flex justify-between items-center gap-3 text-slate-500 dark:text-slate-400 text-[11px]">
                        <span>Kas Keluar Lainnya</span>
                        <span class="font-semibold text-rose-700 dark:text-rose-400 shrink-0 whitespace-nowrap">Rp {{ number_format($otherExpense, 0, ',', '.') }}</span>
                    </div>
                    @endif
                </div>

                <div class="flex justify-between items-center gap-3 px-3 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-700 font-black text-rose-950 dark:text-rose-300 tabular-nums">
                    <span>TOTAL BEBAN OPERASIONAL</span>
                    <span class="text-sm shrink-0 whitespace-nowrap">- Rp {{ number_format($totalOperatingExpense, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Net Calculation Summary Box -->
            <div class="pt-2 border-t-2 border-slate-900 dark:border-slate-800">
                <div class="p-3.5 sm:p-4 rounded-xl border-2 border-black dark:border-slate-700 {{ $netRealProfit >= 0 ? 'bg-cyan-100 dark:bg-cyan-950/40' : 'bg-rose-100 dark:bg-rose-950/40' }} shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] flex justify-between items-center gap-3">
                    <div class="min-w-0">
                        <span class="text-[10px] font-black uppercase tracking-wider block text-slate-700 dark:text-slate-300">LABA KOTOR &minus; BEBAN OPERASIONAL</span>
                        <span class="text-sm font-black text-slate-900 dark:text-white">
                            {{ $netRealProfit >= 0 ? 'LABA BERSIH RIIL' : 'RUGI OPERASIONAL' }}
                        </span>
                    </div>
                    <div class="text-lg sm:text-xl font-black shrink-0 whitespace-nowrap tabular-nums {{ $netRealProfit >= 0 ? 'text-emerald-950 dark:text-emerald-400' : 'text-rose-950 dark:text-rose-400' }}">
                        {{ $netRealProfit >= 0 ? '+' : '' }} Rp {{ number_format($netRealProfit, 0, ',', '.') }}
                    </div>
                </div>
            </div>

        </div>

        <!-- Right: Payment Method Breakdown (5 cols) -->
        <div class="lg:col-span-5">
            
            <!-- Saluran Pembayaran Card -->
            <div class="neo-box p-4 sm:p-6 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] space-y-4 print-card">
                <div class="flex items-center justify-between pb-3 border-b-2 border-slate-900 dark:border-slate-800">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 bg-sky-300 flex items-center justify-center font-black text-slate-900">
                            <x-icon name="credit-card" class="w-4 h-4" />
                        </div>
                        <h2 class="text-base font-black text-slate-900 dark:text-white">Saluran Pembayaran</h2>
                    </div>
                </div>

                <div class="space-y-3 text-xs">
                    @foreach($paymentSplit as $key => $split)
                    <div class="p-3 rounded-xl border-[1.5px] border-slate-800 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 space-y-2">
                        <div class="flex justify-between items-center font-bold gap-2">
                            <span class="text-slate-800 dark:text-slate-200 flex items-center gap-2">
                                @if($key === 'cash')
                                    <x-icon name="coins" class="w-4 h-4 text-amber-600 dark:text-amber-400" />
                                @elseif($key === 'qris')
                                    <x-icon name="qr-code" class="w-4 h-4 text-cyan-600 dark:text-cyan-400" />
                                @else
                                    <x-icon name="credit-card" class="w-4 h-4 text-purple-600 dark:text-purple-400" />
                                @endif
                                <span>{{ $split['label'] }}</span>
                            </span>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="font-black text-slate-950 dark:text-white">
                                    Rp {{ number_format($split['amount'], 0, ',', '.') }}
                                </span>
                                <span class="text-[10px] font-black text-slate-500 dark:text-slate-400">
                                    {{ $split['percentage'] }}%
                                </span>
                            </div>
                        </div>

                        <!-- Progress Bar Percentage -->
                        <div class="w-full bg-slate-200 dark:bg-slate-800 h-2 rounded-full overflow-hidden border border-slate-400 dark:border-slate-700">
                            <div class="h-full {{ $key === 'cash' ? 'bg-amber-400' : ($key === 'qris' ? 'bg-cyan-500' : 'bg-purple-500') }}" 
                                 style="width: {{ $split['percentage'] }}%"></div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

        </div>

    </div>

    <!-- Multi-Branch Comparison Table (Shown if consolidating all branches / Owner) -->
    @if(!$branchId && count($branchComparison) > 0)
    <div class="neo-box p-4 sm:p-6 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] space-y-4 print-card">
        <div class="flex items-center justify-between pb-3 border-b-2 border-slate-900 dark:border-slate-800">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 bg-purple-300 flex items-center justify-center font-black text-slate-900">
                    <x-icon name="building-2" class="w-4 h-4" />
                </div>
                <h2 class="text-base font-black text-slate-900 dark:text-white">Performa Finansial Antar Cabang</h2>
            </div>
        </div>

        <!-- Mobile Card View (< md) -->
        <div class="md:hidden print:hidden space-y-3">
            @foreach($branchComparison as $comp)
            <div class="p-3.5 rounded-xl border-[1.5px] border-slate-800 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 space-y-2.5">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800">
                    <div class="font-black text-slate-900 dark:text-white text-sm flex items-center gap-2 min-w-0">
                        <span class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-800 border border-slate-400 dark:border-slate-700 font-mono text-[10px] text-slate-900 dark:text-slate-200 shrink-0">
                            {{ $comp['branch']->code }}
                        </span>
                        <span class="truncate">{{ $comp['branch']->clean_name }}</span>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="block text-[9px] font-black uppercase text-slate-500 dark:text-slate-400">Laba Bersih</span>
                        <span class="font-black text-xs tabular-nums whitespace-nowrap {{ $comp['profit'] >= 0 ? 'text-cyan-900 dark:text-cyan-400' : 'text-rose-900 dark:text-rose-400' }}">
                            {{ $comp['profit'] >= 0 ? '+' : '' }} Rp {{ number_format($comp['profit'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 text-[11px] tabular-nums">
                    <div>
                        <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 block">Omset</span>
                        <span class="font-black text-emerald-800 dark:text-emerald-400">Rp {{ number_format($comp['revenue'], 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 block">HPP / Modal</span>
                        <span class="font-bold text-amber-800 dark:text-amber-400">Rp {{ number_format($comp['cogs'], 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 block">Beban</span>
                        <span class="font-bold text-rose-800 dark:text-rose-400">Rp {{ number_format($comp['expense'], 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 block">Saldo Kas Laci</span>
                        <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format($comp['cash_balance'], 0, ',', '.') }}</span>
                    </div>
                    <div class="col-span-2 pt-1.5 border-t border-slate-200/80 dark:border-slate-800 flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Piutang Aktif</span>
                        <span class="font-bold text-amber-900 dark:text-amber-400">Rp {{ number_format($comp['receivables'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Tablet, Desktop & Print Table (>= md) -->
        <div class="hidden md:block print:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100 dark:bg-slate-900 border-b-2 border-slate-900 dark:border-slate-800 font-black text-slate-800 dark:text-slate-200 uppercase text-[11px]">
                        <th class="py-3 px-4 whitespace-nowrap">Cabang</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Omset</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">HPP / Modal</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Beban</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Laba Bersih</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Saldo Kas Laci</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Piutang Aktif</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800 font-medium tabular-nums">
                    @foreach($branchComparison as $comp)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="font-black text-slate-900 dark:text-white text-sm flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-800 border border-slate-400 dark:border-slate-700 font-mono text-[10px] text-slate-900 dark:text-slate-200">
                                    {{ $comp['branch']->code }}
                                </span>
                                <span>{{ $comp['branch']->clean_name }}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-right font-black text-emerald-800 dark:text-emerald-400 whitespace-nowrap">
                            Rp {{ number_format($comp['revenue'], 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-4 text-right font-bold text-amber-800 dark:text-amber-400 whitespace-nowrap">
                            Rp {{ number_format($comp['cogs'], 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-4 text-right font-bold text-rose-800 dark:text-rose-400 whitespace-nowrap">
                            Rp {{ number_format($comp['expense'], 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-4 text-right font-black whitespace-nowrap {{ $comp['profit'] >= 0 ? 'text-cyan-900 dark:text-cyan-400' : 'text-rose-900 dark:text-rose-400' }}">
                            {{ $comp['profit'] >= 0 ? '+' : '' }} Rp {{ number_format($comp['profit'], 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-4 text-right font-bold text-slate-900 dark:text-white whitespace-nowrap">
                            Rp {{ number_format($comp['cash_balance'], 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-4 text-right font-bold text-amber-900 dark:text-amber-400 whitespace-nowrap">
                            Rp {{ number_format($comp['receivables'], 0, ',', '.') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Top Outstanding Receivables (Daftar Piutang yang Perlu Ditagih) -->
    <div class="neo-box p-4 sm:p-6 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] space-y-4 print-card">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b-2 border-slate-900 dark:border-slate-800">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 bg-amber-300 flex items-center justify-center font-black text-slate-900 shrink-0">
                    <x-icon name="alert-circle" class="w-4 h-4" />
                </div>
                <h2 class="text-sm sm:text-base font-black text-slate-900 dark:text-white">Tagihan & Piutang Belum Lunas</h2>
            </div>
            <span class="text-[11px] font-black px-2.5 py-0.5 rounded-full border border-slate-900 dark:border-slate-700 bg-amber-100 dark:bg-amber-950/50 text-amber-950 dark:text-amber-300 whitespace-nowrap tabular-nums">
                Total Piutang: Rp {{ number_format($totalReceivables, 0, ',', '.') }}
            </span>
        </div>

        @if($topUnpaidOrders->count() > 0)
        <!-- Mobile Card View (< md) -->
        <div class="md:hidden print:hidden space-y-3">
            @foreach($topUnpaidOrders as $unpaid)
            <div class="p-3.5 rounded-xl border-[1.5px] border-slate-800 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-black text-sm text-slate-900 dark:text-white leading-snug">{{ $unpaid->customer_name }}</div>
                        <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                            <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $unpaid->order_number }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-200/80 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-[9px] font-bold text-slate-900 dark:text-slate-200">
                                {{ $unpaid->branch->code }}
                            </span>
                        </div>
                        @if($unpaid->customer_phone)
                        <div class="text-[11px] text-slate-600 dark:text-slate-400 font-semibold mt-0.5">{{ $unpaid->customer_phone }}</div>
                        @endif
                    </div>
                    <div class="text-right shrink-0">
                        <span class="block text-[9px] font-black uppercase text-rose-700/80 dark:text-rose-400/80">Sisa Tagihan</span>
                        <span class="font-black text-sm text-rose-700 dark:text-rose-400 tabular-nums whitespace-nowrap">
                            Rp {{ number_format($unpaid->remaining_amount, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-200 dark:border-slate-800">
                    <div class="font-bold text-xs text-slate-900 dark:text-white leading-snug">
                        {{ $unpaid->designJob ? $unpaid->designJob->title : 'Pesanan Ritel POS' }}
                    </div>
                    <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mt-0.5">
                        Status: {{ $unpaid->status_label }}
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                    <div class="text-[11px] tabular-nums space-y-0.5">
                        <div class="text-slate-600 dark:text-slate-400">
                            Total: <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format($unpaid->total_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="text-slate-600 dark:text-slate-400">
                            Dibayar: <span class="font-bold text-emerald-700 dark:text-emerald-400">Rp {{ number_format($unpaid->paid_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="no-print flex items-center gap-1.5 shrink-0">
                        <a href="{{ route('orders.show', $unpaid->id) }}"
                           class="h-8 px-2.5 rounded-lg border border-slate-800 dark:border-slate-700 bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-900 dark:text-white text-[11px] font-black inline-flex items-center justify-center gap-1.5 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all">
                            <x-icon name="eye" class="w-3.5 h-3.5 shrink-0" />
                            <span>Detail</span>
                        </a>
                        <a href="{{ route('orders.invoice', $unpaid->id) }}"
                           target="_blank"
                           title="Cetak Invoice Formal A4"
                           aria-label="Cetak Invoice"
                           class="w-8 h-8 rounded-lg border border-slate-800 dark:border-slate-700 bg-amber-300 hover:bg-amber-400 text-slate-950 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] flex items-center justify-center transition-all cursor-pointer">
                            <x-icon name="file-text" class="w-3.5 h-3.5 text-slate-950" />
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Tablet, Desktop & Print Table (>= md) -->
        <div class="hidden md:block print:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100 dark:bg-slate-900 border-b-2 border-slate-900 dark:border-slate-800 font-black text-slate-800 dark:text-slate-200 uppercase text-[11px]">
                        <th class="py-3 px-4 min-w-[175px] whitespace-nowrap">No. Order & Customer</th>
                        <th class="py-3 px-4 whitespace-nowrap">Cabang</th>
                        <th class="py-3 px-4 min-w-[170px]">Pesanan</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Total Biaya</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Telah Dibayar</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Sisa Tagihan</th>
                        <th class="no-print py-3 px-4 text-center whitespace-nowrap">Aksi / Tagih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800 font-medium">
                    @foreach($topUnpaidOrders as $unpaid)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                        <td class="py-3 px-4 min-w-[175px]">
                            <div class="font-black text-slate-900 dark:text-white">{{ $unpaid->customer_name }}</div>
                            <div class="text-[10px] font-mono whitespace-nowrap text-slate-500 dark:text-slate-400">{{ $unpaid->order_number }}</div>
                            @if($unpaid->customer_phone)
                            <div class="text-[10px] text-slate-600 dark:text-slate-400 font-semibold whitespace-nowrap">{{ $unpaid->customer_phone }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-[10px] font-bold text-slate-900 dark:text-slate-200">
                                {{ $unpaid->branch->code }}
                            </span>
                        </td>
                        <td class="py-3 px-4">
                            <span class="font-bold text-slate-900 dark:text-white block truncate max-w-[200px]">
                                {{ $unpaid->designJob ? $unpaid->designJob->title : 'Pesanan Ritel POS' }}
                            </span>
                            <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                Status: {{ $unpaid->status_label }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right font-bold text-slate-800 dark:text-white whitespace-nowrap tabular-nums">
                            Rp {{ number_format($unpaid->total_amount, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-right font-bold text-emerald-700 dark:text-emerald-400 whitespace-nowrap tabular-nums">
                            Rp {{ number_format($unpaid->paid_amount, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-right font-black text-rose-700 dark:text-rose-400 whitespace-nowrap tabular-nums">
                            Rp {{ number_format($unpaid->remaining_amount, 0, ',', '.') }}
                        </td>
                        <td class="no-print py-3 px-4 text-center">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('orders.show', $unpaid->id) }}" 
                                   title="Lihat Detail Order"
                                   aria-label="Detail Order"
                                   class="w-7 h-7 rounded-lg border border-slate-800 dark:border-slate-700 bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-900 dark:text-white shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#000000] flex items-center justify-center transition-all cursor-pointer">
                                    <x-icon name="eye" class="w-3.5 h-3.5" />
                                </a>
                                <a href="{{ route('orders.invoice', $unpaid->id) }}" 
                                   target="_blank"
                                   title="Cetak Invoice Formal A4"
                                   aria-label="Cetak Invoice"
                                   class="w-7 h-7 rounded-lg border border-slate-800 dark:border-slate-700 bg-amber-300 hover:bg-amber-400 text-slate-950 dark:text-slate-950 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#000000] flex items-center justify-center transition-all cursor-pointer">
                                    <x-icon name="file-text" class="w-3.5 h-3.5 text-slate-950" />
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="py-8 text-center text-slate-400 dark:text-slate-500 font-semibold text-xs">
            Tidak ada tagihan atau piutang yang tertahan untuk kriteria saat ini. Semua pesanan telah lunas!
        </div>
        @endif
    </div>

        </div> <!-- Close finance-screen-only -->

    </div> <!-- Close filter-results-container -->

</div>

<script>
    function toggleCustomDates(value) {
        const container = document.getElementById('custom-date-container');
        if (!container) return;
        if (value === 'custom') {
            container.classList.remove('hidden');
            if (window.refreshNeoDatePicker) {
                window.refreshNeoDatePicker();
            }
        } else {
            container.classList.add('hidden');
            const fromInput = container.querySelector('input[name="date_from"]');
            const toInput = container.querySelector('input[name="date_to"]');
            if (fromInput) fromInput.value = '';
            if (toInput) toInput.value = '';
        }
    }
</script>
@endsection

