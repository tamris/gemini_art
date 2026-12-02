@extends('layouts.app')

@section('title', 'Dashboard Desainer • ' . ($branch?->clean_name ?? 'Cabang'))

@section('content')
<div class="space-y-6">

    <!-- Active Design Jobs in Progress -->
    <div>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="text-base sm:text-lg font-black text-black dark:text-white flex items-center gap-2.5">
                <div class="w-7 h-7 bg-amber-300 border-[1.5px] border-black rounded-lg flex items-center justify-center text-black shadow-[1px_1px_0px_0px_#000] shrink-0">
                    <x-icon name="clock" class="w-4 h-4" />
                </div>
                <span>Antrean Desain ({{ $inProgressJobs->count() }})</span>
            </h2>
            <a href="{{ route('workdesk.index') }}" class="text-xs font-extrabold text-blue-600 dark:text-sky-400 hover:underline whitespace-nowrap">
                Buka Workdesk &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($inProgressJobs as $job)
            <div class="neo-box p-5 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] flex flex-col justify-between gap-4 hover:translate-y-[-2px] transition-transform">
                <div class="space-y-3">
                    <!-- Order Number & Status -->
                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200 dark:border-slate-800">
                        <a href="{{ route('orders.show', $job->order->id) }}" class="font-mono text-xs font-black text-slate-900 dark:text-white hover:text-blue-700 dark:hover:text-amber-400 underline">
                            {{ $job->order->order_number }}
                        </a>
                        <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full border border-black {{ $job->order->status_color_class }}">
                            {{ $job->order->status_label }}
                        </span>
                    </div>

                    <!-- Title & Customer -->
                    <div>
                        <h3 class="font-black text-base text-black dark:text-white leading-snug">
                            {{ $job->title }}
                        </h3>
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ $job->order->customer_name }}
                        </div>
                    </div>

                    <!-- Clean Readable Specs -->
                    <div class="p-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-xs space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">Ukuran</span>
                            <span class="font-bold text-slate-900 dark:text-white text-right truncate" title="{{ $job->clean_dimensions ?? '-' }}">{{ $job->clean_dimensions ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">Bahan</span>
                            <span class="font-bold text-slate-900 dark:text-white text-right truncate" title="{{ $job->material_notes ?? '-' }}">{{ $job->material_notes ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">Qty &bull; Deadline</span>
                            <span class="font-bold text-right truncate">
                                <span class="font-mono font-black text-amber-800 dark:text-amber-400">{{ $job->order->items->first()?->qty ?? 1 }} Pcs</span>
                                <span class="text-slate-400 mx-1">&bull;</span>
                                <span class="{{ $job->deadline_at && $job->deadline_at->isPast() ? 'text-rose-600 dark:text-rose-400 font-black' : 'text-slate-800 dark:text-slate-200' }}">
                                    {{ $job->deadline_at ? $job->deadline_at->format('d M, H:i') : '-' }}
                                </span>
                            </span>
                        </div>
                    </div>

                    <!-- Brief Notes -->
                    @if($job->brief_notes)
                    <div class="p-2.5 bg-amber-50 dark:bg-amber-950/20 border border-amber-300 dark:border-amber-500/30 rounded-xl text-xs">
                        <p class="text-slate-800 dark:text-slate-200 line-clamp-2 font-medium leading-relaxed">{{ $job->brief_notes }}</p>
                    </div>
                    @endif
                </div>

                <!-- Clean Single-Row Action Bar -->
                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center gap-2">
                    <button type="button" 
                            onclick="openUploadDialog('{{ $job->id }}', '{{ $job->order->order_number }}', '{{ addslashes($job->title) }}')"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl border-[1.5px] border-slate-900 dark:border-slate-700 bg-emerald-400 hover:bg-emerald-300 text-slate-950 text-xs font-black cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all">
                        <x-icon name="upload-cloud" class="w-4 h-4 shrink-0" />
                        <span>Upload Final</span>
                    </button>
                    <a href="{{ route('orders.show', $job->order->id) }}"
                       title="Lihat Rincian Tiket & Brief"
                       class="inline-flex items-center justify-center h-9 px-3 rounded-xl border-[1.5px] border-slate-800 dark:border-slate-700 bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-white text-xs font-bold shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all shrink-0">
                        Detail
                    </a>
                </div>
            </div>
            @empty
            <div class="col-span-full p-10 text-center neo-box bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
                <div class="w-11 h-11 bg-emerald-100 dark:bg-emerald-950/40 border-[1.5px] border-black dark:border-slate-700 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <x-icon name="check-circle-2" class="w-5 h-5 text-emerald-700 dark:text-emerald-400" stroke-width="2.5" />
                </div>
                <h3 class="font-black text-base text-black dark:text-white mb-1">Semua Tiket Selesai Dikerjakan</h3>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                    Tidak ada antrean desain aktif saat ini.
                </p>
            </div>
            @endforelse
        </div>
    </div>

    <!-- Ready to Print Section -->
    <div class="neo-box p-4 sm:p-5 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b-[1.5px] border-slate-200 dark:border-slate-800 mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 bg-emerald-300 border-[1.5px] border-black rounded-lg flex items-center justify-center text-black shadow-[1px_1px_0px_0px_#000] shrink-0">
                    <x-icon name="printer" class="w-4 h-4" />
                </div>
                <h2 class="font-black text-sm sm:text-base text-black dark:text-white">Siap Cetak ({{ $readyJobs->count() }})</h2>
            </div>
            <a href="{{ route('archive.index') }}" class="text-xs font-extrabold text-blue-600 dark:text-sky-400 hover:underline whitespace-nowrap">
                Arsip Cloud &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
            @forelse($readyJobs as $job)
            <a href="{{ route('orders.show', $job->order->id) }}"
               class="p-3.5 bg-slate-50 dark:bg-slate-900 hover:bg-emerald-50/70 dark:hover:bg-slate-800 border-[1.5px] border-slate-800 dark:border-slate-700 rounded-xl flex items-center justify-between gap-3 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] transition-all group">
                <div class="min-w-0">
                    <div class="font-mono text-[11px] font-black text-emerald-700 dark:text-emerald-400">
                        {{ $job->order->order_number }}
                    </div>
                    <div class="font-black text-xs text-slate-900 dark:text-white truncate mt-0.5">
                        {{ $job->title }}
                    </div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium truncate">
                        {{ $job->order->customer_name }}
                    </div>
                </div>
                <x-icon name="chevron-right" class="w-4 h-4 text-slate-400 group-hover:text-slate-900 dark:group-hover:text-white shrink-0 transition-colors" />
            </a>
            @empty
            <div class="col-span-full text-center py-6 text-xs text-slate-400 dark:text-slate-500 font-semibold">
                Belum ada tiket berstatus Siap Cetak.
            </div>
            @endforelse
        </div>
    </div>

</div>

<!-- Upload Dialog Modal for Designers (Native HTML <dialog>) -->
<dialog id="upload-dialog" closedby="any" class="p-0 bg-transparent max-w-md w-full m-auto border-none outline-none overflow-visible">
    <div class="neo-box p-6 bg-white dark:bg-[#0c1222] w-full mx-auto shadow-[4px_4px_0px_0px_#0f172a] dark:shadow-[4px_4px_0px_0px_#000000] rounded-2xl border-2 border-slate-900 dark:border-slate-700 overflow-visible">
        <div class="flex items-center justify-between pb-3 border-b-2 border-black dark:border-slate-800 mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 bg-emerald-300 border-2 border-black rounded-lg flex items-center justify-center text-black shadow-[1px_1px_0px_0px_#000]">
                    <x-icon name="upload-cloud" class="w-4 h-4" />
                </div>
                <h3 class="font-black text-base text-black dark:text-white">Upload File Cetak Final</h3>
            </div>
            <form method="dialog">
                <button class="w-8 h-8 rounded-lg border-2 border-black dark:border-slate-700 bg-rose-200 dark:bg-rose-900/40 hover:bg-rose-300 dark:hover:bg-rose-800/60 dark:text-rose-300 active:translate-x-[1px] active:translate-y-[1px] font-black text-base flex items-center justify-center cursor-pointer">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </form>
        </div>

        <div class="mb-4 p-3 bg-slate-50 dark:bg-slate-900 border-2 border-black dark:border-slate-700 rounded-xl text-xs">
            <div class="font-mono font-bold text-black dark:text-white" id="modal-order-number">-</div>
            <div class="font-bold text-slate-700 dark:text-slate-300 mt-0.5" id="modal-job-title">-</div>
        </div>

        <form id="upload-form" method="POST" action="" enctype="multipart/form-data" data-ajax-upload class="space-y-4">
            @csrf
            
            <x-upload-progress />

            <div class="upload-fields-container space-y-4">
                <div>
                    <label class="block text-xs font-black uppercase text-black dark:text-white mb-1">Tipe File Yang Diunggah</label>
                    <x-neo-select 
                        name="file_type" 
                        required 
                        value="final_print"
                        :options="[
                            'final_print' => 'File Cetak Siap Produksi (Otomatis Ubah Status ke Siap Cetak)',
                            'preview_proof' => 'Preview / Proofing ke Customer',
                            'brief_ref' => 'Referensi / Dokumen Brief Tambahan',
                        ]" 
                    />
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-black dark:text-white mb-1">Pilih File (PDF, TIFF, JPG, CDR, PSD, ZIP)</label>
                    <input type="file" name="files[]" multiple required class="neo-input text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-2 file:border-black dark:file:border-slate-700 file:bg-amber-300 dark:file:bg-amber-400 file:font-black file:text-xs file:text-slate-950 cursor-pointer">
                    <div class="selected-files-preview mt-2 hidden text-xs bg-slate-50 dark:bg-slate-900 border-2 border-black dark:border-slate-700 rounded-xl p-2.5 space-y-1.5 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#000000]"></div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold mt-1">
                        Aset otomatis tersimpan aman di cloud storage.
                    </p>
                </div>

                <div class="pt-3 border-t-2 border-black dark:border-slate-800 flex items-center justify-end gap-2">
                    <button type="button" onclick="document.getElementById('upload-dialog').close()" class="neo-btn bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-white dark:border-slate-700 text-xs py-2 px-4 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="neo-btn bg-emerald-400 hover:bg-emerald-300 dark:text-slate-950 text-xs py-2 px-4 font-black flex items-center gap-2 cursor-pointer dark:border-slate-800 dark:shadow-[2px_2px_0px_0px_#000000]">
                        <x-icon name="upload-cloud" class="w-3.5 h-3.5" />
                        <span>Unggah & Sinkronkan</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</dialog>

@push('scripts')
<script>
function openUploadDialog(jobId, orderNumber, jobTitle) {
    const form = document.getElementById('upload-form');
    if (window.resetUploadForm) window.resetUploadForm(form);
    document.getElementById('modal-order-number').innerText = orderNumber;
    document.getElementById('modal-job-title').innerText = jobTitle;
    form.action = "/workdesk/" + jobId + "/upload";
    document.getElementById('upload-dialog').showModal();
}
</script>
@endpush
@endsection
