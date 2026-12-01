@extends('layouts.app')

@section('title', 'Daftar Order & Transaksi')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-black dark:text-white">
                @if(Auth::user()->isOwner())
                    Manajemen Order & Antrean Tiket
                @else
                    Daftar Order & Antrean &bull; {{ Auth::user()->branch?->clean_name }}
                @endif
            </h1>
        </div>
        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 sm:gap-3">
            <a href="{{ route('orders.create-design') }}" class="neo-btn bg-sky-400 hover:bg-sky-300 dark:text-slate-950 text-xs py-2 px-3.5 text-black font-black flex items-center gap-2 dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                <x-icon name="plus" class="w-4 h-4" stroke-width="2.5" />
                <span>Order Desain Baru</span>
            </a>
            <a href="{{ route('pos.index') }}" class="neo-btn bg-amber-300 hover:bg-amber-400 dark:text-slate-950 text-xs py-2 px-3.5 text-black font-black flex items-center gap-2 dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                <x-icon name="shopping-cart" class="w-4 h-4" />
                <span>Kasir POS Ritel</span>
            </a>
        </div>
    </div>

    <!-- Filter Card (Soft Neo-Brutalism Instant Filter) -->
    <div class="neo-box p-4 bg-white dark:bg-[#0c1222] relative overflow-visible z-20 border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
        <form method="GET" action="{{ route('orders.index') }}" data-auto-submit class="grid grid-cols-1 sm:grid-cols-2 {{ Auth::user()->isOwner() ? 'lg:grid-cols-5' : 'lg:grid-cols-4' }} gap-3 items-end">
            
            <!-- Search -->
            <div>
                <label class="block text-[11px] font-black uppercase text-slate-800 dark:text-slate-300 mb-1 tracking-wider">Cari Order / Customer</label>
                <div class="flex items-center h-10 rounded-xl border-[1.5px] border-slate-300 dark:border-slate-700 shadow-[1.5px_1.5px_0px_0px_#e2e8f0] dark:shadow-[1.5px_1.5px_0px_0px_#000000] focus-within:border-slate-800 dark:focus-within:border-amber-400 focus-within:shadow-[2.5px_2.5px_0px_0px_#0f172a] dark:focus-within:shadow-[2.5px_2.5px_0px_0px_#000000] bg-white dark:bg-slate-900 transition-all overflow-hidden">
                    <button type="submit" aria-label="Cari" class="h-full pl-3 pr-2 text-slate-400 hover:text-slate-800 dark:hover:text-white flex items-center justify-center shrink-0 cursor-pointer transition-colors">
                        <x-icon name="search" class="w-3.5 h-3.5" />
                    </button>
                    <input type="text" 
                           name="search" 
                           value="{{ request('search') }}" 
                           placeholder="No. Order, nama, HP..."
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

            <!-- Branch Filter (for owner) -->
            @if(Auth::user()->isOwner())
            <div>
                <label class="block text-[11px] font-black uppercase text-slate-800 dark:text-slate-300 mb-1 tracking-wider">Cabang</label>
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
            <div>
                <label class="block text-[11px] font-black uppercase text-slate-800 dark:text-slate-300 mb-1 tracking-wider">Status Kerja</label>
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
            <div>
                <label class="block text-[11px] font-black uppercase text-slate-800 dark:text-slate-300 mb-1 tracking-wider">Status Bayar</label>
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
            <div>
                <a href="{{ route('orders.index') }}" 
                   title="Reset semua filter"
                   class="w-full h-10 neo-btn {{ request()->anyFilled(['search', 'branch_id', 'work_status', 'payment_status']) ? 'bg-amber-200 hover:bg-amber-300 text-slate-900 dark:bg-amber-300 dark:text-slate-950 border-slate-800 font-black' : 'bg-slate-100 hover:bg-slate-200 text-slate-600 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 dark:border-slate-700 font-bold' }} text-xs px-3 flex items-center justify-center gap-1.5 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] transition-all">
                    <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                    <span>Reset Filter</span>
                </a>
            </div>

        </form>
    </div>

    <!-- Bulk Action Bar (Appears when >= 1 order is selected) -->
    <div id="orders-bulk-bar"
         class="hidden sticky top-3 z-30 neo-box p-3.5 bg-amber-100 dark:bg-[#111a2e] border-2 border-black dark:border-amber-400/70 shadow-[4px_4px_0px_0px_#000] dark:shadow-[4px_4px_0px_0px_#000000]">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                <span id="bulk-selected-count" class="px-2.5 py-1 rounded-lg border-[1.5px] border-black dark:border-amber-400 bg-amber-300 dark:bg-amber-400 text-black font-black">
                    0 order dipilih
                </span>
                <div class="font-bold text-slate-900 dark:text-slate-100">
                    Total: <strong id="bulk-selected-total" class="font-black">Rp 0</strong>
                    <span class="mx-1 text-slate-400">&bull;</span>
                    Sisa Tagihan: <strong id="bulk-selected-remaining" class="font-black text-rose-700 dark:text-rose-400">Rp 0</strong>
                </div>
                <span id="bulk-mixed-customer-warn" class="hidden text-[11px] font-bold text-amber-900 dark:text-amber-300">
                    (Invoice gabungan hanya untuk customer yang sama)
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        id="btn-bulk-invoice"
                        onclick="submitBulkInvoice()"
                        class="neo-btn bg-emerald-400 hover:bg-emerald-300 disabled:opacity-50 disabled:cursor-not-allowed text-slate-950 text-xs py-1.5 px-3 font-black flex items-center gap-1.5 cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                    <x-icon name="file-text" class="w-3.5 h-3.5" />
                    <span>Invoice Gabungan</span>
                </button>

                <button type="button"
                        id="btn-bulk-settle"
                        onclick="openBatchSettleModal()"
                        class="neo-btn bg-sky-300 hover:bg-sky-400 disabled:opacity-50 disabled:cursor-not-allowed text-slate-950 text-xs py-1.5 px-3 font-black flex items-center gap-1.5 cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                    <x-icon name="check-circle" class="w-3.5 h-3.5" />
                    <span id="btn-bulk-settle-label">Lunasi Sekaligus</span>
                </button>

                <button type="button"
                        onclick="clearOrderSelection()"
                        class="neo-btn bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs py-1.5 px-3 font-bold cursor-pointer shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:border-slate-700 dark:shadow-[1.5px_1.5px_0px_0px_#000000]">
                    Batal
                </button>
            </div>
        </div>
    </div>

    <!-- Filter Results Container (Live Smooth Replacement) -->
    <div id="filter-results-container">
        <!-- Orders Table (Soft Neo-Brutalism) -->
        <div class="neo-box bg-white dark:bg-[#0c1222] overflow-hidden border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 font-black uppercase tracking-wider">
                        <th class="py-3 pl-4 pr-2 w-10 text-center">
                            <input type="checkbox"
                                   id="select-all-orders"
                                   data-select-all-orders
                                   aria-label="Pilih semua order di halaman ini"
                                   title="Pilih semua order di halaman ini"
                                   class="neo-checkbox">
                        </th>
                        <th class="py-3 px-4">No. Order</th>
                        @if(Auth::user()->isOwner())
                        <th class="py-3 px-4">Cabang</th>
                        @endif
                        <th class="py-3 px-4">Customer & Rincian</th>
                        <th class="py-3 px-4">Tipe</th>
                        <th class="py-3 px-4">Status Kerja</th>
                        <th class="py-3 px-4">Status Bayar</th>
                        <th class="py-3 px-4 text-right">Tagihan & Sisa</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/20 dark:divide-slate-800">
                    @forelse($orders as $order)
                    <tr class="hover:bg-amber-50/40 dark:hover:bg-slate-800/40 transition-colors">
                        <!-- Multi-select Checkbox -->
                        <td class="py-3.5 pl-4 pr-2 text-center align-middle">
                            @if(!$order->isCanceled())
                            <input type="checkbox"
                                   data-order-checkbox
                                   value="{{ $order->id }}"
                                   data-order-number="{{ $order->order_number }}"
                                   data-customer-name="{{ $order->customer_name }}"
                                   data-title="{{ $order->order_type === 'design_printing' ? ($order->designJob->title ?? 'Desain Kustom') : 'Kasir POS Ritel' }}"
                                   data-total="{{ (float) $order->total_amount }}"
                                   data-remaining="{{ (float) $order->remaining_amount }}"
                                   aria-label="Pilih order {{ $order->order_number }}"
                                   class="neo-checkbox">
                            @else
                            <span class="text-slate-300 dark:text-slate-700" title="Order dibatalkan">&mdash;</span>
                            @endif
                        </td>
                        
                        <!-- Order Number & Date -->
                        <td class="py-3.5 px-4 font-mono font-bold text-black dark:text-white whitespace-nowrap">
                            <a href="{{ route('orders.show', $order->id) }}" class="underline hover:text-blue-700 dark:hover:text-amber-400">
                                {{ $order->order_number }}
                            </a>
                            <div class="text-[10px] text-slate-500 dark:text-slate-400 font-sans font-normal mt-0.5">
                                {{ $order->created_at->format('d M Y H:i') }}
                            </div>
                        </td>

                        <!-- Branch (Khusus Owner) -->
                        @if(Auth::user()->isOwner())
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded border border-black dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-slate-200 font-bold text-[10px]">
                                {{ $order->branch->code }}
                            </span>
                        </td>
                        @endif

                        <!-- Customer & Title -->
                        <td class="py-3.5 px-4">
                            <div class="font-extrabold text-sm text-black dark:text-white">{{ $order->customer_name }}</div>
                            @if($order->customer_phone)
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">WA: {{ $order->customer_phone }}</div>
                            @endif
                            <div class="text-xs text-slate-700 dark:text-slate-300 font-semibold mt-0.5 truncate max-w-xs">
                                {{ $order->order_type === 'design_printing' ? ($order->designJob->title ?? 'Desain Kustom') : 'Transaksi Kasir POS Ritel' }}
                            </div>
                        </td>

                        <!-- Type -->
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded border border-black text-[10px] font-black {{ $order->order_type === 'design_printing' ? 'bg-sky-200 text-slate-950' : 'bg-amber-200 text-slate-950' }}">
                                {{ $order->order_type === 'design_printing' ? 'DESAIN/PRINT' : 'RITEL POS' }}
                            </span>
                        </td>

                        <!-- Work Status -->
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex flex-col items-start gap-1.5">
                                <span class="px-2.5 py-1 rounded-full border border-black text-[10px] font-black {{ $order->status_color_class }}">
                                    {{ $order->status_label }}
                                </span>
                                <x-email-dispatch-badge :state="$order->email_dispatch_state" variant="inline" short />
                            </div>
                        </td>

                        <!-- Payment Status -->
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full border border-black text-[10px] font-black {{ $order->payment_status_badge_class }}">
                                {{ $order->payment_status_label }}
                            </span>
                        </td>

                        <!-- Total & Remaining -->
                        <td class="py-3.5 px-4 text-right whitespace-nowrap font-sans">
                            <div class="font-extrabold text-black dark:text-white">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </div>
                            @if($order->remaining_amount > 0)
                                <div class="text-[11px] font-bold text-rose-600 dark:text-rose-400">
                                    Sisa: Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}
                                </div>
                            @else
                                <div class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 flex items-center justify-end gap-1">
                                    <x-icon name="check" class="w-3 h-3 text-emerald-600 dark:text-emerald-400" stroke-width="2.5" />
                                    <span>Lunas</span>
                                </div>
                            @endif
                        </td>

                        <!-- Actions -->
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('orders.show', $order->id) }}" 
                                   title="Lihat Detail Order"
                                   aria-label="Detail Order"
                                   class="w-7 h-7 rounded-lg border-[1.5px] border-black dark:border-slate-700 bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-black dark:text-white shadow-[1px_1px_0px_0px_#000] dark:shadow-[1px_1px_0px_0px_#000000] flex items-center justify-center transition-all cursor-pointer">
                                    <x-icon name="eye" class="w-3.5 h-3.5" />
                                </a>
                                <a href="{{ route('orders.receipt', $order->id) }}" 
                                   target="_blank"
                                   title="Cetak Struk Kasir Thermal"
                                   aria-label="Cetak Struk"
                                   class="w-7 h-7 rounded-lg border-[1.5px] border-black dark:border-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-black dark:text-white shadow-[1px_1px_0px_0px_#000] dark:shadow-[1px_1px_0px_0px_#000000] flex items-center justify-center transition-all cursor-pointer">
                                    <x-icon name="printer" class="w-3.5 h-3.5 text-slate-700 dark:text-slate-300" />
                                </a>
                                <a href="{{ route('orders.invoice', $order->id) }}" 
                                   target="_blank"
                                   title="Cetak Invoice Formal A4"
                                   aria-label="Cetak Invoice"
                                   class="w-7 h-7 rounded-lg border-[1.5px] border-black dark:border-slate-700 bg-amber-300 hover:bg-amber-400 text-black dark:text-slate-950 shadow-[1px_1px_0px_0px_#000] dark:shadow-[1px_1px_0px_0px_#000000] flex items-center justify-center transition-all cursor-pointer">
                                    <x-icon name="file-text" class="w-3.5 h-3.5 text-slate-950" />
                                </a>
                            </div>
                        </td>

                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ Auth::user()->isOwner() ? '9' : '8' }}" class="py-12 text-center text-slate-400 dark:text-slate-500 font-semibold">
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

    function getSelectedOrders() {
        return getOrderCheckboxes()
            .filter(cb => cb.checked)
            .map(cb => ({
                id: cb.value,
                orderNumber: cb.dataset.orderNumber || '',
                customerName: cb.dataset.customerName || '',
                title: cb.dataset.title || '',
                total: parseFloat(cb.dataset.total || '0'),
                remaining: parseFloat(cb.dataset.remaining || '0'),
            }));
    }

    function syncBulkToolbar() {
        const bar = document.getElementById('orders-bulk-bar');
        if (!bar) return;

        const allCbs = getOrderCheckboxes();
        const selected = getSelectedOrders();
        const selectAll = document.querySelector('input[data-select-all-orders]');

        if (selectAll) {
            selectAll.checked = allCbs.length > 0 && selected.length === allCbs.length;
            selectAll.indeterminate = selected.length > 0 && selected.length < allCbs.length;
        }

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
                ? `Lunasi Sekaligus (${formatRp(totalRemaining)})`
                : 'Sudah Lunas Semua';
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

    // Event delegation so checkboxes keep working after live-filter DOM replacement
    document.addEventListener('change', (e) => {
        if (e.target.matches('input[data-select-all-orders]')) {
            const checked = e.target.checked;
            getOrderCheckboxes().forEach(cb => { cb.checked = checked; });
            syncBulkToolbar();
            return;
        }
        if (e.target.matches('input[data-order-checkbox]')) {
            syncBulkToolbar();
        }
    });

    // Reset toolbar cleanly whenever live filter swaps table HTML
    const resultsContainer = document.getElementById('filter-results-container');
    if (resultsContainer && typeof MutationObserver !== 'undefined') {
        const observer = new MutationObserver(() => syncBulkToolbar());
        observer.observe(resultsContainer, { childList: true });
    }
})();
</script>
@endpush
@endsection
