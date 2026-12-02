@extends('layouts.app')

@section('title', 'Dashboard Kasir - ' . ($branch->name ?? 'Cabang'))

@section('content')
<div class="space-y-8">

    <!-- Top Branch Status Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-4 sm:p-6 bg-emerald-200 dark:bg-emerald-950/40 border-2 border-black dark:border-slate-700 rounded-2xl shadow-[4px_4px_0px_0px_#000] dark:shadow-[4px_4px_0px_0px_#000000]">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="w-3 h-3 rounded-full bg-emerald-600"></span>
                <span class="text-xs font-black uppercase tracking-wider text-emerald-900 dark:text-emerald-300">
                    Front Office & Kasir {{ $branch->code ?? '' }}
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl md:text-3xl font-black text-black dark:text-white">{{ $branch->name ?? 'Cabang' }}</h1>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5 sm:gap-3 w-full md:w-auto">
            <a href="{{ route('orders.create-design') }}" class="neo-btn bg-sky-400 hover:bg-sky-300 text-black dark:text-slate-950 text-xs py-2.5 px-4 flex items-center justify-center gap-2 dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                <x-icon name="plus" class="w-4 h-4" stroke-width="2.5" />
                <span>Order Desain Baru</span>
            </a>
            <a href="{{ route('pos.index') }}" class="neo-btn bg-amber-300 hover:bg-amber-400 text-black dark:text-slate-950 text-xs py-2.5 px-4 flex items-center justify-center gap-2 dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                <x-icon name="shopping-cart" class="w-4 h-4" />
                <span>Kasir Ritel POS (FC/ATK)</span>
            </a>
        </div>
    </div>

    <!-- 4 Key Cashier Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        
        <!-- Saldo Kas Fisik Laci Cabang -->
        <div class="p-3.5 sm:p-5 bg-amber-100 dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 rounded-xl shadow-[4px_4px_0px_0px_#000] dark:shadow-[4px_4px_0px_0px_#000000]">
            <div class="text-[10px] sm:text-xs font-black uppercase text-slate-700 dark:text-amber-400 mb-1 flex items-center justify-between gap-1">
                <span class="leading-tight">Saldo Kas Laci Cabang</span>
                <x-icon name="wallet" class="w-4 h-4 shrink-0 text-slate-900 dark:text-amber-400" />
            </div>
            <div class="text-lg sm:text-2xl font-black text-black dark:text-white tracking-tight tabular-nums">
                Rp {{ number_format($cashBalance, 0, ',', '.') }}
            </div>
            <div class="mt-2 text-[10px] sm:text-[11px] font-bold text-slate-700 dark:text-slate-400">
                Fisik kas laci saat ini
            </div>
        </div>

        <!-- Omset Masuk Hari Ini -->
        <div class="p-3.5 sm:p-5 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 rounded-xl shadow-[4px_4px_0px_0px_#000] dark:shadow-[4px_4px_0px_0px_#000000]">
            <div class="text-[10px] sm:text-xs font-black uppercase text-slate-500 dark:text-slate-400 mb-1 flex items-center justify-between gap-1">
                <span class="leading-tight">Omset Masuk Hari Ini</span>
                <x-icon name="trending-up" class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
            </div>
            <div class="text-lg sm:text-2xl font-black text-emerald-700 dark:text-emerald-400 tracking-tight tabular-nums">
                Rp {{ number_format($todayTurnover, 0, ',', '.') }}
            </div>
            <div class="mt-2 text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400">
                Total pembayaran hari ini
            </div>
        </div>

        <!-- Order Siap Diambil / Pelunasan -->
        <div class="p-3.5 sm:p-5 bg-emerald-100 dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 rounded-xl shadow-[4px_4px_0px_0px_#000] dark:shadow-[4px_4px_0px_0px_#000000]">
            <div class="text-[10px] sm:text-xs font-black uppercase text-slate-700 dark:text-emerald-400 mb-1 flex items-center justify-between gap-1">
                <span class="leading-tight">Siap Diambil / Pelunasan</span>
                <x-icon name="check-circle-2" class="w-4 h-4 shrink-0 text-emerald-800 dark:text-emerald-400" />
            </div>
            <div class="text-lg sm:text-2xl font-black text-black dark:text-white tracking-tight">
                {{ $readyOrders->count() }} Pesanan
            </div>
            <div class="mt-2 text-[10px] sm:text-[11px] font-bold text-emerald-800 dark:text-emerald-400">
                File cetak selesai pengerjaan
            </div>
        </div>

        <!-- Antrean Desain Sedang Dikerjakan -->
        <div class="p-3.5 sm:p-5 bg-sky-100 dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 rounded-xl shadow-[4px_4px_0px_0px_#000] dark:shadow-[4px_4px_0px_0px_#000000]">
            <div class="text-[10px] sm:text-xs font-black uppercase text-slate-700 dark:text-sky-400 mb-1 flex items-center justify-between gap-1">
                <span class="leading-tight">Antrean Desain Cabang</span>
                <x-icon name="clock" class="w-4 h-4 shrink-0 text-blue-800 dark:text-sky-400" />
            </div>
            <div class="text-lg sm:text-2xl font-black text-black dark:text-white tracking-tight">
                {{ $inProgressOrders->count() }} Tiket
            </div>
            <div class="mt-2 text-[10px] sm:text-[11px] font-bold text-blue-800 dark:text-sky-400">
                Di workdesk desainer
            </div>
        </div>

    </div>

    <!-- Urgent Section: Pesanan Siap Cetak & Menunggu Pelunasan (SOP 4) -->
    <div class="neo-box p-4 sm:p-6 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3.5 sm:pb-4 border-b-2 border-black dark:border-slate-800 mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 bg-emerald-400 border-2 border-black rounded-lg flex items-center justify-center text-black shadow-[1px_1px_0px_0px_#000] shrink-0">
                    <x-icon name="check-check" class="w-4 h-4" stroke-width="2.5" />
                </div>
                <h2 class="font-black text-sm sm:text-base text-black dark:text-white">Antrean Siap Serah Terima & Pelunasan Pelanggan</h2>
            </div>
            <span class="text-[11px] sm:text-xs font-bold text-slate-500 dark:text-slate-400">
                SOP Tahap 4: Customer ambil pesanan & kasir catat pelunasan
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($readyOrders as $ord)
            <div class="p-4 bg-emerald-50 dark:bg-slate-900 border-2 border-black dark:border-slate-700 rounded-xl shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="font-mono text-xs font-bold bg-white dark:bg-slate-800 border border-black dark:border-slate-700 text-black dark:text-white px-1.5 py-0.5 rounded">
                            {{ $ord->order_number }}
                        </span>
                        <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full border border-black {{ $ord->payment_status_badge_class }}">
                            {{ $ord->payment_status_label }}
                        </span>
                    </div>

                    <h3 class="font-black text-base text-black dark:text-white mb-1">
                        {{ $ord->customer_name }}
                    </h3>
                    <div class="text-xs text-slate-600 dark:text-slate-400 font-semibold mb-2">
                        {{ $ord->designJob->title ?? 'Order Cetak' }}
                    </div>

                    <div class="p-2.5 bg-white dark:bg-slate-950/60 border-2 border-black dark:border-slate-700 rounded-lg mb-3 space-y-1 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Total Biaya:</span>
                            <span class="font-bold text-black dark:text-white">Rp {{ number_format($ord->total_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Sudah Masuk (DP):</span>
                            <span class="font-bold text-emerald-700 dark:text-emerald-400">Rp {{ number_format($ord->paid_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 dark:border-slate-800 pt-1">
                            <span class="font-bold text-rose-700 dark:text-rose-400">Sisa Tagihan:</span>
                            <span class="font-black text-rose-700 dark:text-rose-400">Rp {{ number_format($ord->remaining_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2 border-t border-black/20 dark:border-slate-800">
                    <a href="{{ route('orders.show', $ord->id) }}" class="flex-1 neo-btn bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-white dark:border-slate-700 text-xs py-2 text-center">
                        Detail Order
                    </a>
                    @if($ord->remaining_amount > 0)
                    <a href="{{ route('orders.show', $ord->id) }}#settle" class="flex-1 neo-btn bg-emerald-400 hover:bg-emerald-300 dark:text-slate-950 text-xs py-2 text-center font-black">
                        Pelunasan →
                    </a>
                    @else
                    <form method="POST" action="{{ route('orders.status', $ord->id) }}" class="flex-1">
                        @csrf
                        <input type="hidden" name="work_status" value="completed">
                        <button type="submit" class="w-full neo-btn bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-white dark:border-slate-700 text-xs py-2 cursor-pointer">
                            Serah Terima
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @empty
            <div class="col-span-full p-8 text-center border-2 border-dashed border-slate-300 dark:border-slate-800 rounded-xl text-xs font-semibold text-slate-400 dark:text-slate-500">
                Tidak ada pesanan siap cetak yang menunggu pelunasan saat ini.
            </div>
            @endforelse
        </div>
    </div>

    <!-- Split: In-progress Design Orders & Today's Cash Movement Log -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- Left: Orders Sedang Dikerjakan Desainer (6 cols) -->
        <div class="lg:col-span-6 neo-box p-4 sm:p-6 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3.5 sm:pb-4 border-b-2 border-black dark:border-slate-800 mb-4">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-7 h-7 bg-blue-300 border-2 border-black rounded-lg flex items-center justify-center text-black shadow-[1px_1px_0px_0px_#000] shrink-0">
                        <x-icon name="layers" class="w-4 h-4" />
                    </div>
                    <h2 class="font-black text-sm sm:text-base text-black dark:text-white">Antrean Pengerjaan Desain Cabang</h2>
                </div>
                <a href="{{ route('workdesk.index') }}" class="text-xs font-extrabold text-blue-600 dark:text-sky-400 hover:underline whitespace-nowrap">
                    Buka Workdesk →
                </a>
            </div>

            <div class="space-y-3">
                @forelse($inProgressOrders as $ord)
                <div class="p-3 bg-slate-50 dark:bg-slate-900 border-2 border-black dark:border-slate-700 rounded-xl flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono text-xs font-bold text-black dark:text-white">{{ $ord->order_number }}</span>
                            <span class="text-[10px] font-black uppercase px-2 py-0.2 rounded-full border border-black {{ $ord->status_color_class }}">
                                {{ $ord->status_label }}
                            </span>
                        </div>
                        <div class="font-extrabold text-xs text-black dark:text-white mt-1 truncate">
                            {{ $ord->customer_name }} - {{ $ord->designJob->title ?? 'Desain Kustom' }}
                        </div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">
                            Deadline: {{ $ord->designJob && $ord->designJob->deadline_at ? $ord->designJob->deadline_at->format('d M H:i') : '-' }}
                        </div>
                    </div>
                    <a href="{{ route('orders.show', $ord->id) }}" class="neo-btn bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-white dark:border-slate-700 text-xs py-1.5 px-3 whitespace-nowrap shrink-0">
                        Lihat
                    </a>
                </div>
                @empty
                <div class="p-6 text-center text-xs font-semibold text-slate-400 dark:text-slate-500">
                    Tidak ada antrean pengerjaan desain saat ini.
                </div>
                @endforelse
            </div>
        </div>

        <!-- Right: Today's Cash Movement Log (6 cols) -->
        <div class="lg:col-span-6 neo-box p-4 sm:p-6 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3.5 sm:pb-4 border-b-2 border-black dark:border-slate-800 mb-4">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-7 h-7 bg-purple-300 border-2 border-black rounded-lg flex items-center justify-center text-black shadow-[1px_1px_0px_0px_#000] shrink-0">
                        <x-icon name="wallet" class="w-4 h-4" />
                    </div>
                    <h2 class="font-black text-sm sm:text-base text-black dark:text-white">Mutasi Kas Cabang Hari Ini</h2>
                </div>
                <a href="{{ route('cash.index') }}" class="text-xs font-extrabold text-blue-600 dark:text-sky-400 hover:underline whitespace-nowrap">
                    Buku Kas Lengkap →
                </a>
            </div>

            <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                @forelse($todayMovements as $mv)
                <div class="p-2.5 bg-slate-50 dark:bg-slate-900 border-2 border-black dark:border-slate-700 rounded-xl flex items-center justify-between gap-3 text-xs">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-[10px] font-black uppercase px-1.5 py-0.2 rounded border border-black {{ $mv->category_badge_class }}">
                                {{ $mv->category_label }}
                            </span>
                            <span class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                via {{ $mv->payment_method }}
                            </span>
                        </div>
                        <div class="text-xs font-semibold text-slate-800 dark:text-slate-200 mt-1 truncate">
                            {{ $mv->notes ?? '-' }}
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="font-black text-sm tabular-nums whitespace-nowrap {{ $mv->type === 'in' ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                            {{ $mv->type === 'in' ? '+' : '-' }} Rp {{ number_format($mv->amount, 0, ',', '.') }}
                        </div>
                        <div class="text-[10px] text-slate-400 dark:text-slate-500 font-medium">
                            {{ $mv->created_at->format('H:i') }}
                        </div>
                    </div>
                </div>
                @empty
                <div class="p-6 text-center text-xs font-semibold text-slate-400 dark:text-slate-500">
                    Belum ada transaksi kas cabang hari ini.
                </div>
                @endforelse
            </div>
        </div>

    </div>

</div>
@endsection
