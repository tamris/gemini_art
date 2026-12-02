@extends('layouts.app')

@section('title', 'Workdesk Desainer & Pra-Cetak')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Workdesk Antrean Desainer</h1>
        <a href="{{ route('archive.index') }}" class="neo-btn bg-amber-200 hover:bg-amber-300 dark:bg-amber-300 dark:hover:bg-amber-400 dark:text-slate-950 text-xs py-2 px-3.5 text-slate-900 flex items-center gap-2 font-black self-start sm:self-auto shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000] dark:border-slate-800">
            <x-icon name="archive" class="w-4 h-4" />
            <span>Arsip Desain</span>
        </a>
    </div>

    <!-- Filter Bar (Instant Auto-Filter) -->
    <div class="neo-box p-3.5 sm:p-4 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] relative overflow-visible z-20">
        <form method="GET" action="{{ route('workdesk.index') }}" data-auto-submit class="grid grid-cols-1 sm:flex sm:flex-wrap sm:items-center gap-2.5 sm:gap-3">
            
            @if(Auth::user()->isOwner())
            <div class="w-full sm:w-auto sm:min-w-[190px]">
                @php
                    $workdeskBranchOpts = ['' => 'Semua Cabang'];
                    foreach($branches as $b) {
                        $workdeskBranchOpts[$b->id] = $b->code . ' - ' . $b->clean_name;
                    }
                @endphp
                <x-neo-select name="branch_id" :options="$workdeskBranchOpts" :value="request('branch_id')" />
            </div>
            @endif

            <div class="w-full sm:w-auto sm:min-w-[190px]">
                <x-neo-select 
                    name="status" 
                    :value="request('status')"
                    :options="[
                        '' => 'Semua Status Aktif',
                        'in_progress' => 'Proses Pengerjaan',
                        'revision' => 'Revisi',
                        'draft' => 'Draft / Antrean',
                        'ready_to_print' => 'Siap Cetak',
                    ]" 
                />
            </div>

            <label class="h-10 flex items-center justify-center sm:justify-start gap-2 text-xs font-bold text-slate-800 dark:text-slate-100 cursor-pointer bg-white dark:bg-[#0c1222] border-[1.5px] border-slate-300 dark:border-slate-600 rounded-xl px-3.5 shadow-[1.5px_1.5px_0px_0px_#e2e8f0] dark:shadow-[2px_2px_0px_0px_#334155] hover:border-slate-800 dark:hover:border-slate-400 transition-colors select-none">
                <input type="checkbox" name="my_jobs" value="1" {{ request('my_jobs') ? 'checked' : '' }} class="neo-checkbox">
                <span>Hanya Tiket Saya</span>
            </label>

            <a href="{{ route('workdesk.index') }}" class="h-10 neo-btn {{ request()->anyFilled(['branch_id', 'status', 'my_jobs']) ? 'bg-amber-200 hover:bg-amber-300 text-slate-900 dark:bg-amber-300 dark:text-slate-950 border-slate-800 font-black' : 'bg-slate-100 hover:bg-slate-200 text-slate-600 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 dark:border-slate-700 font-bold' }} text-xs px-3.5 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] flex items-center justify-center gap-1.5 transition-all">
                <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                <span>Reset Filter</span>
            </a>
        </form>
    </div>

    <!-- Filter Results Container (Live Smooth Replacement) -->
    <div id="filter-results-container" class="space-y-6">
        <!-- Jobs Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($jobs as $job)
        <div class="neo-box p-5 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] flex flex-col justify-between gap-4 hover:translate-y-[-2px] transition-transform {{ $job->order->work_status === 'revision' ? 'ring-2 ring-rose-500 shadow-[4px_4px_0px_0px_#f43f5e]' : '' }}">
            <div class="space-y-3">
                <!-- Top Status Bar -->
                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200 dark:border-slate-800">
                    <a href="{{ route('orders.show', $job->order->id) }}" class="font-mono text-xs font-black text-slate-900 dark:text-white hover:text-blue-700 dark:hover:text-amber-400 underline truncate">
                        {{ $job->order->order_number }}
                    </a>
                    @if($job->order->work_status === 'revision')
                        <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full border-[1.5px] border-slate-900 dark:border-rose-500/50 bg-rose-400 dark:bg-rose-500/20 text-slate-950 dark:text-rose-300 flex items-center gap-1 shrink-0">
                            <x-icon name="alert-triangle" class="w-3 h-3 text-slate-950 dark:text-rose-400" />
                            <span>Revisi #{{ $job->revision_count ?? 1 }}</span>
                        </span>
                    @else
                        <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full border border-slate-800 dark:border-slate-700 shrink-0 {{ $job->order->status_color_class }}">
                            {{ $job->order->status_label }}
                        </span>
                    @endif
                </div>

                <!-- Title & Customer -->
                <div>
                    <h3 class="font-black text-base text-slate-900 dark:text-white leading-snug">
                        {{ $job->title }}
                    </h3>
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                        {{ $job->order->customer_name }}
                        @if($job->order->customer_phone)
                            &bull; {{ $job->order->customer_phone }}
                        @endif
                    </div>
                </div>

                <!-- Unified Clean Specs & Meta Card -->
                <div class="p-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-xs space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">Dimensi</span>
                        <span class="font-bold text-slate-900 dark:text-white text-right truncate" title="{{ $job->clean_dimensions ?? '-' }}">{{ $job->clean_dimensions ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">Bahan</span>
                        <span class="font-bold text-slate-900 dark:text-white text-right truncate" title="{{ $job->material_notes ?? '-' }}">{{ $job->material_notes ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">Qty &bull; Berkas</span>
                        <span class="font-bold text-right">
                            <span class="font-mono font-black text-amber-800 dark:text-amber-400">{{ $job->order->items->first()?->qty ?? 1 }} Pcs</span>
                            <span class="text-slate-400 mx-1">&bull;</span>
                            <span class="text-slate-800 dark:text-slate-200">{{ $job->assets->count() }} File</span>
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-slate-200/80 dark:border-slate-800">
                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">Deadline</span>
                        <span class="font-black {{ $job->deadline_at && $job->deadline_at->isPast() ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }}">
                            {{ $job->deadline_at ? $job->deadline_at->format('d M, H:i') : '-' }}
                        </span>
                    </div>
                    @php
                        $effectiveDesigner = $job->designer
                            ?: ($job->order->creator && $job->order->creator->isDesigner() ? $job->order->creator : null);
                    @endphp
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">Desainer</span>
                        <span class="font-bold {{ $effectiveDesigner ? 'text-slate-800 dark:text-slate-200' : 'text-amber-700 dark:text-amber-400' }} truncate">
                            {{ $effectiveDesigner ? $effectiveDesigner->name : 'Belum Ditugaskan' }}
                        </span>
                    </div>
                </div>

                <!-- Revision Notes Snippet (Priority) -->
                @if($job->revision_notes)
                <div class="p-2.5 bg-rose-50 dark:bg-rose-950/30 border border-rose-300 dark:border-rose-900/50 rounded-xl text-xs">
                    <div class="flex items-center gap-1.5 font-black text-rose-900 dark:text-rose-300 mb-0.5 text-[10px] uppercase tracking-wide">
                        <x-icon name="alert-circle" class="w-3.5 h-3.5 text-rose-600 dark:text-rose-400 shrink-0" />
                        <span>Catatan Revisi</span>
                    </div>
                    <p class="text-rose-950 dark:text-rose-200 font-bold leading-relaxed">{{ $job->revision_notes }}</p>
                </div>
                @endif

                <!-- Brief Notes Snippet -->
                @if($job->brief_notes)
                <div class="p-2.5 bg-amber-50 dark:bg-amber-950/20 border border-amber-300 dark:border-amber-900/50 rounded-xl text-xs">
                    <p class="text-amber-950 dark:text-amber-200 line-clamp-2 font-medium leading-relaxed">{{ $job->brief_notes }}</p>
                </div>
                @endif
            </div>

            <!-- Single-Row Compact Action Bar -->
            <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center gap-2">
                <button type="button" 
                        onclick="openUploadDialog('{{ $job->id }}', '{{ $job->order->order_number }}', '{{ addslashes($job->title) }}')"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl border-[1.5px] border-slate-900 dark:border-slate-700 bg-emerald-400 hover:bg-emerald-300 text-slate-950 text-xs font-black cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all">
                    <x-icon name="upload" class="w-3.5 h-3.5 shrink-0" />
                    <span>Upload Final</span>
                </button>

                @if(!$effectiveDesigner || $effectiveDesigner->id !== Auth::id())
                <form method="POST" action="{{ route('workdesk.claim', $job->id) }}" class="shrink-0">
                    @csrf
                    <button type="submit"
                            title="Ambil alih tiket ini"
                            class="inline-flex items-center justify-center gap-1 h-9 px-3 rounded-xl border-[1.5px] border-slate-800 dark:border-slate-700 bg-sky-200 hover:bg-sky-300 dark:bg-sky-400 dark:hover:bg-sky-300 text-slate-950 text-xs font-black cursor-pointer shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all">
                        <x-icon name="user" class="w-3.5 h-3.5 shrink-0" />
                        <span>Ambil</span>
                    </button>
                </form>
                @endif

                <a href="{{ route('orders.show', $job->order->id) }}"
                   title="Lihat detail tiket & file brief"
                   class="inline-flex items-center justify-center h-9 px-3 rounded-xl border-[1.5px] border-slate-800 dark:border-slate-700 bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-white text-xs font-bold shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all shrink-0">
                    Detail
                </a>
            </div>
        </div>
        @empty
        <div class="col-span-full p-12 text-center neo-box bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
            <div class="w-12 h-12 bg-emerald-100 dark:bg-slate-800 border-[1.5px] border-slate-900 dark:border-slate-700 rounded-xl flex items-center justify-center mx-auto mb-3 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000]">
                <x-icon name="check-circle" class="w-6 h-6 text-emerald-700 dark:text-emerald-400" stroke-width="2.5" />
            </div>
            <h3 class="font-black text-lg text-slate-900 dark:text-white mb-1">Tidak Ada Antrean Desain</h3>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                Semua tiket pengerjaan selesai atau tidak sesuai filter.
            </p>
        </div>
        @endforelse
    </div>

    <div class="neo-box overflow-hidden bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000]">
        {{ $jobs->links() }}
    </div>
    </div>

</div>

<!-- Upload Dialog Modal -->
<dialog id="upload-dialog" closedby="any" class="p-0 bg-transparent max-w-md w-full m-auto border-none outline-none overflow-visible">
    <div class="neo-box p-6 bg-white dark:bg-[#0c1222] w-full mx-auto shadow-[4px_4px_0px_0px_#0f172a] dark:shadow-[4px_4px_0px_0px_#000000] rounded-2xl border-2 border-slate-900 dark:border-slate-700 overflow-visible">
        <div class="flex items-center justify-between pb-3 border-b-[1.5px] border-slate-800 dark:border-slate-800 mb-4">
            <h3 class="font-black text-base text-slate-900 dark:text-white">Upload File Cetak Final</h3>
            <form method="dialog">
                <button class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 bg-rose-200 hover:bg-rose-300 dark:bg-rose-950/40 dark:hover:bg-rose-900/60 dark:border-rose-800 dark:text-rose-400 font-black text-sm flex items-center justify-center cursor-pointer shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#000000]">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </form>
        </div>

        <div class="mb-4 p-3 bg-slate-50 dark:bg-slate-900 border-[1.5px] border-slate-800 dark:border-slate-700 rounded-xl text-xs shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000]">
            <div class="font-mono font-bold text-slate-900 dark:text-white" id="modal-order-number">-</div>
            <div class="font-bold text-slate-700 dark:text-slate-300 mt-0.5" id="modal-job-title">-</div>
        </div>

        <form id="upload-form" method="POST" action="" enctype="multipart/form-data" data-ajax-upload class="space-y-4">
            @csrf

            <x-upload-progress />

            <div class="upload-fields-container space-y-4">
                <div>
                    <label class="block text-xs font-black uppercase text-slate-900 dark:text-slate-300 mb-1">Tipe File</label>
                    <x-neo-select 
                        name="file_type" 
                        required 
                        value="final_print"
                        :options="[
                            'final_print' => 'File Cetak Siap Produksi (Otomatis Ubah Status ke Siap Cetak)',
                            'preview_proof' => 'Preview Proofing ke Pelanggan',
                            'brief_ref' => 'Referensi Brief Tambahan',
                        ]" 
                    />
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-900 dark:text-slate-300 mb-1">Pilih File (PDF, TIFF, JPG, CDR, PSD, ZIP)</label>
                    <input type="file" name="files[]" multiple required class="neo-input text-xs file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-[1.5px] file:border-slate-800 dark:file:border-slate-700 file:bg-amber-300 dark:file:bg-amber-400 file:text-xs file:font-black file:text-slate-950 cursor-pointer">
                    <div class="selected-files-preview mt-2 hidden text-xs bg-slate-50 dark:bg-slate-900 border-[1.5px] border-slate-800 dark:border-slate-700 rounded-xl p-2.5 space-y-1.5 shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#000000]"></div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-medium mt-1">
                        Aset otomatis tersimpan aman di cloud storage.
                    </p>
                </div>

                <div class="pt-3 border-t-[1.5px] border-slate-800 dark:border-slate-800 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('upload-dialog').close()" class="neo-btn bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-xs py-2 px-4 cursor-pointer font-bold text-slate-700 dark:text-slate-300 dark:border-slate-700">
                        Batal
                    </button>
                    <button type="submit" class="neo-btn bg-emerald-400 hover:bg-emerald-300 text-xs py-2 px-4 font-black text-slate-950 flex items-center gap-2 cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000]">
                        <x-icon name="upload" class="w-3.5 h-3.5" />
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
