@extends('layouts.app')

@section('title', 'Arsip Desain Cloud')

@section('content')
@php
    $isTrashView = ($view ?? 'active') === 'trash';

    $formatBytes = function (int $bytes): string {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return number_format($bytes / 1024, 2) . ' KB';
    };

    $fmtTotal = $formatBytes((int) $totalBytes);
    $fmtTrash = $formatBytes((int) $trashBytes);

    $activeTabUrl = route('archive.index', array_filter([
        'branch_id' => request('branch_id'),
        'file_type' => request('file_type'),
        'search' => request('search'),
    ]));

    $trashTabUrl = route('archive.index', array_filter([
        'view' => 'trash',
        'branch_id' => request('branch_id'),
        'file_type' => request('file_type'),
        'search' => request('search'),
    ]));

    $resetUrl = $isTrashView
        ? route('archive.index', ['view' => 'trash'])
        : route('archive.index');
@endphp

<div class="space-y-4">

    <!-- Header Section: Title (Left) & Active/Trash Switcher + Cloud Storage (Right, Matching h-10) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
            @if(Auth::user()->isOwner())
                Arsip Desain Cloud
            @else
                Arsip Desain &bull; {{ Auth::user()->branch?->clean_name }}
            @endif
        </h1>

        <div class="flex flex-wrap items-center justify-between sm:justify-start gap-2 sm:gap-2.5 w-full sm:w-auto self-start sm:self-auto shrink-0">
            <!-- Active vs Trash Segmented Switcher -->
            <div class="inline-flex items-center h-10 p-1 gap-1 bg-white dark:bg-[#0c1222] border-[1.5px] border-slate-900 dark:border-slate-700 rounded-xl shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000]">
                <a href="{{ $activeTabUrl }}"
                   class="h-full inline-flex items-center gap-1.5 px-2.5 sm:px-3.5 rounded-lg text-xs font-black transition-all {{ !$isTrashView ? 'bg-amber-300 text-slate-950 border border-slate-900 shadow-[1px_1px_0px_0px_#0f172a]' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                    <x-icon name="archive" class="w-3.5 h-3.5 shrink-0" />
                    <span>Arsip Aktif</span>
                </a>

                <a href="{{ $trashTabUrl }}"
                   class="h-full inline-flex items-center gap-1.5 px-2.5 sm:px-3.5 rounded-lg text-xs font-black transition-all {{ $isTrashView ? 'bg-rose-300 dark:bg-rose-500/30 text-slate-950 dark:text-rose-200 border border-slate-900 dark:border-rose-500/60 shadow-[1px_1px_0px_0px_#0f172a]' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                    <x-icon name="trash2" class="w-3.5 h-3.5 shrink-0" />
                    <span>Sampah</span>
                    @if($trashCount > 0)
                        <span class="px-1.5 py-0.2 rounded font-mono text-[10px] {{ $isTrashView ? 'bg-white/90 text-rose-900 dark:bg-rose-950 dark:text-rose-200' : 'bg-rose-100 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300' }}">
                            {{ $trashCount }}
                        </span>
                    @endif
                </a>
            </div>

            <!-- Cloud Storage Capsule (Exact same h-10 height & styling) -->
            <div title="Total ruang terpakai di Cloud Storage"
                 class="inline-flex items-center h-10 gap-1.5 sm:gap-2 px-3 sm:px-3.5 bg-amber-100/80 dark:bg-amber-950/40 border-[1.5px] border-slate-900 dark:border-slate-700 rounded-xl shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000] text-xs shrink-0">
                <x-icon name="hard-drive" class="w-3.5 h-3.5 text-amber-800 dark:text-amber-400 shrink-0" />
                <span class="font-black text-amber-950 dark:text-white font-mono">{{ $fmtTotal }}</span>
            </div>
        </div>
    </div>

    @if($isTrashView && $trashCount > 0)
        <div class="rounded-2xl px-3.5 sm:px-4 py-3 bg-rose-50/90 dark:bg-rose-950/30 border-[1.5px] border-rose-700/60 dark:border-rose-700/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 text-xs text-rose-950 dark:text-rose-200">
            <div class="flex items-center justify-between sm:justify-start gap-2 min-w-0">
                <span class="inline-flex items-center gap-2 font-black">
                    <x-icon name="trash2" class="w-4 h-4 shrink-0 text-rose-700 dark:text-rose-400" />
                    <span>{{ $trashCount }} Berkas di Sampah</span>
                </span>
                <span class="px-2 py-0.5 rounded-md bg-white/80 dark:bg-rose-950/80 border border-rose-300 dark:border-rose-700/70 font-mono text-[11px] font-black text-rose-800 dark:text-rose-200 shrink-0">
                    {{ $fmtTrash }}
                </span>
            </div>

            <div class="grid {{ Auth::user()->isOwner() ? 'grid-cols-2' : 'grid-cols-1' }} sm:flex sm:items-center gap-2 w-full sm:w-auto shrink-0">
                <form method="POST" action="{{ route('archive.restore-all', array_filter(['branch_id' => request('branch_id')])) }}" class="w-full sm:w-auto">
                    @csrf
                    <button type="submit"
                            title="Pulihkan semua berkas di Sampah"
                            class="w-full sm:w-auto neo-btn bg-emerald-300 hover:bg-emerald-400 text-slate-950 text-xs py-2 sm:py-1.5 px-3 font-black inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:border-slate-700 dark:shadow-[2px_2px_0px_0px_#000000]">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5 shrink-0" />
                        <span>Pulihkan Semua</span>
                    </button>
                </form>

                @if(Auth::user()->isOwner())
                    <button type="button"
                            onclick="openDeleteAssetModal({
                                mode: 'empty_trash',
                                action: '{{ route('archive.empty-trash', array_filter(['branch_id' => request('branch_id')])) }}',
                                fileName: '{{ $trashCount }} berkas di Sampah{{ request('branch_id') ? ' (cabang terpilih)' : '' }}',
                                fileSize: '{{ $fmtTrash }} akan dibebaskan'
                            })"
                            class="w-full sm:w-auto neo-btn bg-rose-400 hover:bg-rose-500 dark:bg-rose-600 dark:hover:bg-rose-500 text-slate-950 dark:text-white text-xs py-2 sm:py-1.5 px-3 font-black inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer shadow-[2px_2px_0px_0px_#0f172a] dark:border-slate-700 dark:shadow-[2px_2px_0px_0px_#000000]">
                        <x-icon name="trash2" class="w-3.5 h-3.5 shrink-0" />
                        <span>Kosongkan Sampah</span>
                    </button>
                @endif
            </div>
        </div>
    @endif

    <!-- Filter Card (Instant Auto-Filter) -->
    <div class="neo-box p-3.5 bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] relative overflow-visible z-20">
        <form method="GET" action="{{ route('archive.index') }}" data-auto-submit class="grid grid-cols-12 md:flex md:flex-row md:items-end gap-2.5 items-end">
            @if($isTrashView)
                <input type="hidden" name="view" value="trash">
            @endif

            <div class="col-span-12 md:flex-1 min-w-0">
                <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Cari File / Order</label>
                <div class="flex items-center h-10 rounded-xl border-[1.5px] border-slate-300 dark:border-slate-700 shadow-[1.5px_1.5px_0px_0px_#e2e8f0] dark:shadow-[1.5px_1.5px_0px_0px_#000000] focus-within:border-slate-800 dark:focus-within:border-amber-400 focus-within:shadow-[2.5px_2.5px_0px_0px_#0f172a] bg-white dark:bg-slate-900 transition-all overflow-hidden">
                    <button type="submit" aria-label="Cari" class="h-full pl-3 pr-2 text-slate-400 dark:text-slate-500 hover:text-slate-800 dark:hover:text-amber-400 flex items-center justify-center shrink-0 cursor-pointer transition-colors">
                        <x-icon name="search" class="w-3.5 h-3.5" />
                    </button>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Nama file, No. Order, Customer..."
                           autocomplete="off"
                           class="w-full h-full pr-2 text-xs font-bold text-slate-800 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500 outline-none bg-transparent">
                    <button type="button"
                            data-clear-search
                            title="Hapus pencarian"
                            class="{{ request('search') ? '' : 'hidden' }} h-full pr-3 pl-1 text-slate-400 hover:text-rose-500 dark:hover:text-rose-400 flex items-center justify-center shrink-0 cursor-pointer transition-colors">
                        <x-icon name="x" class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>

            @if(Auth::user()->isOwner())
            <div class="col-span-6 md:w-44 shrink-0">
                <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Cabang</label>
                @php
                    $archiveBranchOpts = ['' => 'Semua Cabang'];
                    foreach($branches as $b) {
                        $archiveBranchOpts[$b->id] = $b->code . ' - ' . $b->name;
                    }
                @endphp
                <x-neo-select name="branch_id" :options="$archiveBranchOpts" :value="request('branch_id')" />
            </div>
            @endif

            <div class="{{ Auth::user()->isOwner() ? 'col-span-6' : 'col-span-8' }} md:w-52 shrink-0">
                <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1 tracking-wider">Tipe File</label>
                <x-neo-select
                    name="file_type"
                    :value="request('file_type')"
                    :options="[
                        '' => 'Semua Tipe File',
                        'final_print' => 'File Cetak Final (Print Ready)',
                        'preview_proof' => 'Preview / Proofing',
                        'brief_ref' => 'Referensi Brief',
                    ]"
                />
            </div>

            <div class="{{ Auth::user()->isOwner() ? 'col-span-12' : 'col-span-4' }} md:w-auto shrink-0">
                <a href="{{ $resetUrl }}" class="w-full md:w-auto h-10 neo-btn {{ request()->anyFilled(['search', 'branch_id', 'file_type']) ? 'bg-amber-200 dark:bg-amber-300 dark:text-slate-950 hover:bg-amber-300 text-slate-900 border-slate-800 font-black' : 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 text-slate-600 font-bold dark:border-slate-700' }} text-xs px-3 sm:px-4 whitespace-nowrap shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] flex items-center justify-center gap-1.5 transition-all">
                    <x-icon name="rotate-ccw" class="w-3.5 h-3.5 shrink-0" />
                    <span>Reset</span>
                </a>
            </div>

        </form>
    </div>

    <!-- Filter Results Container (Live Smooth Replacement) -->
    <div id="filter-results-container" class="space-y-6">
        <!-- Assets Gallery / Card Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($assets as $asset)
        <div class="neo-box p-4 bg-white dark:bg-[#0c1222] border-2 {{ $isTrashView ? 'border-rose-900/70 dark:border-rose-800/70' : 'border-black dark:border-slate-700' }} shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000] flex flex-col justify-between hover:translate-y-[-2px] transition-transform">
            <div>
                <!-- Top Badge & Size -->
                <div class="flex items-center justify-between pb-2.5 border-b-[1.5px] border-slate-200 dark:border-slate-800 mb-3">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 text-[10px] font-black uppercase shadow-[1px_1px_0px_0px_#0f172a] dark:shadow-[1px_1px_0px_0px_#000000] {{ $asset->file_type === 'final_print' ? 'bg-emerald-300 text-slate-950' : ($asset->file_type === 'preview_proof' ? 'bg-sky-200 text-slate-950' : 'bg-amber-200 text-slate-950') }}">
                        @if($asset->file_type === 'final_print')
                            <x-icon name="printer" class="w-3 h-3 text-slate-950" />
                        @elseif($asset->file_type === 'preview_proof')
                            <x-icon name="eye" class="w-3 h-3 text-slate-950" />
                        @else
                            <x-icon name="file-text" class="w-3 h-3 text-slate-950" />
                        @endif
                        <span>{{ $asset->file_type_badge }}</span>
                    </span>
                    <span class="text-xs font-bold text-slate-600 dark:text-slate-300 font-mono bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700">
                        {{ $asset->formatted_size }}
                    </span>
                </div>

                <!-- File Name -->
                <h3 class="font-mono font-bold text-xs text-slate-900 dark:text-white break-all line-clamp-2 leading-relaxed mb-3" title="{{ $asset->file_name }}">
                    {{ $asset->file_name }}
                </h3>

                <!-- Compact Metadata -->
                <div class="p-3 bg-slate-50/80 dark:bg-slate-900/90 border-[1.5px] border-slate-200 dark:border-slate-800 rounded-xl text-xs space-y-1.5 mb-3">
                    <div class="flex items-center justify-between gap-2">
                        <a href="{{ route('orders.show', $asset->designJob->order_id ?? 0) }}" class="font-mono font-black text-blue-700 dark:text-sky-400 underline hover:text-blue-900 dark:hover:text-amber-400 truncate">
                            {{ $asset->designJob->order->order_number ?? '-' }}
                        </a>
                        @if(Auth::user()->isOwner() && $asset->designJob?->order?->branch)
                        <span class="px-1.5 py-0.5 rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-[10px] font-black text-slate-700 dark:text-slate-300 shrink-0">
                            {{ $asset->designJob->order->branch->clean_name }}
                        </span>
                        @endif
                    </div>
                    <div class="font-bold text-slate-900 dark:text-white truncate">
                        {{ $asset->designJob->order->customer_name ?? '-' }}
                    </div>
                    @if($isTrashView)
                        <div class="text-[11px] text-rose-700 dark:text-rose-400 font-semibold pt-1 border-t border-slate-200/70 dark:border-slate-800">
                            Dihapus {{ $asset->deletedBy?->name ? 'oleh ' . $asset->deletedBy->name : '' }} &bull; {{ $asset->deleted_at?->format('d M Y, H:i') }}
                        </div>
                    @else
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium pt-1 border-t border-slate-200/70 dark:border-slate-800">
                            {{ $asset->uploader->name ?? '-' }} &bull; {{ $asset->created_at->format('d M Y, H:i') }}
                        </div>
                    @endif
                </div>

            </div>

            <!-- Single-Row Compact Action Bar -->
            <div class="pt-3 border-t-[1.5px] border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                @if($isTrashView)
                    @if($asset->designJob?->order && !$asset->designJob->order->isLocked())
                        <form method="POST" action="{{ route('archive.restore', $asset->id) }}" class="flex-1">
                            @csrf
                            <button type="submit"
                                    title="Pulihkan Berkas ke Arsip Aktif"
                                    class="w-full inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 bg-emerald-300 hover:bg-emerald-400 text-slate-950 text-xs font-black shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none cursor-pointer transition-all">
                                <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                                <span>Pulihkan</span>
                            </button>
                        </form>
                    @else
                        <span title="Order terkunci (selesai/dibatalkan). Buka kembali tiket untuk memulihkan berkas."
                              class="flex-1 inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[11px] font-bold">
                            <x-icon name="lock" class="w-3.5 h-3.5" />
                            <span>Order Terkunci</span>
                        </span>
                    @endif

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                onclick="openFilePreview('{{ route('archive.preview', $asset->id) }}', '{{ addslashes($asset->file_name) }}', '{{ $asset->formatted_size }}', '{{ $asset->file_type_badge }}', '{{ str_ends_with(strtolower($asset->file_name), '.pdf') ? 'pdf' : ($asset->is_image ? 'image' : 'other') }}', '{{ route('archive.download', $asset->id) }}')"
                                title="Pratinjau File"
                                aria-label="Pratinjau"
                                class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 bg-sky-200 hover:bg-sky-300 dark:bg-sky-500/20 dark:hover:bg-sky-500/30 text-slate-900 dark:text-sky-300 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none flex items-center justify-center cursor-pointer transition-all">
                            <x-icon name="eye" class="w-3.5 h-3.5" />
                        </button>

                        @if(Auth::user()->isOwner())
                            <button type="button"
                                    onclick="openDeleteAssetModal({
                                        mode: 'permanent',
                                        action: '{{ route('archive.force-destroy', $asset->id) }}',
                                        fileName: '{{ addslashes($asset->file_name) }}',
                                        fileSize: '{{ $asset->formatted_size }}'
                                    })"
                                    title="Hapus Permanen dari Cloud"
                                    aria-label="Hapus Permanen"
                                    class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 dark:border-rose-700 bg-rose-400 hover:bg-rose-500 dark:bg-rose-600 dark:hover:bg-rose-500 text-slate-950 dark:text-white shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none flex items-center justify-center cursor-pointer transition-all">
                                <x-icon name="trash2" class="w-3.5 h-3.5" />
                            </button>
                        @endif
                    </div>
                @else
                    <a href="{{ route('archive.download', $asset->id) }}"
                       title="Download File"
                       class="flex-1 inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 bg-emerald-300 hover:bg-emerald-400 text-slate-950 text-xs font-black shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all">
                        <x-icon name="download" class="w-3.5 h-3.5" />
                        <span>Download</span>
                    </a>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                onclick="openFilePreview('{{ route('archive.preview', $asset->id) }}', '{{ addslashes($asset->file_name) }}', '{{ $asset->formatted_size }}', '{{ $asset->file_type_badge }}', '{{ str_ends_with(strtolower($asset->file_name), '.pdf') ? 'pdf' : ($asset->is_image ? 'image' : 'other') }}', '{{ route('archive.download', $asset->id) }}')"
                                title="Pratinjau File"
                                aria-label="Pratinjau"
                                class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 bg-sky-200 hover:bg-sky-300 dark:bg-sky-500/20 dark:hover:bg-sky-500/30 text-slate-900 dark:text-sky-300 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none flex items-center justify-center cursor-pointer transition-all">
                            <x-icon name="eye" class="w-3.5 h-3.5" />
                        </button>

                        @if($asset->designJob?->order && !$asset->designJob->order->isLocked())
                        @php
                            $archiveOrder = $asset->designJob->order;
                            $archiveFinalCount = $asset->designJob->assets->where('file_type', 'final_print')->count();
                            $archiveWillRevert = $asset->file_type === 'final_print'
                                && $archiveOrder->work_status === 'ready_to_print'
                                && $archiveFinalCount <= 1;
                        @endphp
                        <button type="button"
                                onclick="openDeleteAssetModal({
                                    mode: 'trash',
                                    action: '{{ route('archive.destroy', $asset->id) }}',
                                    fileName: '{{ addslashes($asset->file_name) }}',
                                    fileSize: '{{ $asset->formatted_size }}',
                                    willRevertStatus: {{ $archiveWillRevert ? 'true' : 'false' }}
                                })"
                                title="Pindahkan ke Sampah"
                                aria-label="Pindahkan ke Sampah"
                                class="w-8 h-8 rounded-lg border-[1.5px] border-slate-800 dark:border-slate-700 bg-amber-200 hover:bg-amber-300 dark:bg-amber-500/20 dark:hover:bg-amber-500/30 text-amber-950 dark:text-amber-300 shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none flex items-center justify-center cursor-pointer transition-all">
                            <x-icon name="trash2" class="w-3.5 h-3.5" />
                        </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        @empty
        <div class="col-span-full p-12 text-center neo-box bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[3px_3px_0px_0px_#000] dark:shadow-[3px_3px_0px_0px_#000000]">
            <div class="w-12 h-12 {{ $isTrashView ? 'bg-rose-100 dark:bg-rose-950/40' : 'bg-amber-100 dark:bg-amber-950/40' }} border-[1.5px] border-slate-900 dark:border-slate-700 rounded-xl flex items-center justify-center mx-auto mb-3 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000]">
                <x-icon name="{{ $isTrashView ? 'trash2' : 'file' }}" class="w-6 h-6 {{ $isTrashView ? 'text-rose-700 dark:text-rose-400' : 'text-amber-800 dark:text-amber-400' }}" />
            </div>
            @if($isTrashView)
                <h3 class="font-black text-lg text-slate-900 dark:text-white mb-1">Sampah Arsip Kosong</h3>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                    Berkas yang dipindahkan ke Sampah akan muncul di sini sebelum dihapus permanen.
                </p>
            @else
                <h3 class="font-black text-lg text-slate-900 dark:text-white mb-1">Belum Ada File Desain di Arsip</h3>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                    File siap cetak yang diunggah desainer dari workdesk akan otomatis tampil di sini.
                </p>
            @endif
        </div>
        @endforelse
    </div>

    <div class="neo-box overflow-hidden bg-white dark:bg-[#0c1222] border-2 border-black dark:border-slate-700 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[2px_2px_0px_0px_#000000]">
        {{ $assets->links() }}
    </div>
    </div>

</div>
@endsection
