@php
    $prefUser = Auth::user();
    $isOwner = $prefUser?->isOwner() ?? false;
    $currentHidden = $prefUser ? $prefUser->hiddenSidebarMenus() : [];
    $compactHidden = $prefUser ? $prefUser->compactSidebarPresetHidden() : [];

    $toggleableMenus = array_values(array_filter([
        ['key' => 'orders', 'label' => $isOwner ? 'Semua Order' : 'Order Cabang'],
        ['key' => 'create_design', 'label' => 'Order Desain'],
        ['key' => 'pos', 'label' => 'Kasir POS'],
        ['key' => 'workdesk', 'label' => 'Workdesk'],
        ['key' => 'cash', 'label' => 'Buku Kas'],
        $isOwner ? ['key' => 'reports_finance', 'label' => 'Lap. Keuangan'] : null,
        ['key' => 'archive', 'label' => 'Arsip Cloud'],
        $isOwner ? ['key' => 'branches', 'label' => 'Kelola Cabang'] : null,
        $isOwner ? ['key' => 'users', 'label' => 'Kelola Staf'] : null,
    ]));

    $totalMenusCount = count($toggleableMenus) + 1; // +1 for Dashboard (always visible)
    $visibleCount = $totalMenusCount - count(array_intersect($currentHidden, array_column($toggleableMenus, 'key')));
@endphp

@if($prefUser)
<dialog id="sidebar-settings-modal"
        closedby="any"
        class="p-0 bg-transparent max-w-sm w-full m-auto border-none outline-none overflow-visible">
    <div class="neo-box p-4 sm:p-5 bg-white dark:bg-[#0c1222] w-full mx-auto shadow-[4px_4px_0px_0px_#0f172a] dark:shadow-[4px_4px_0px_0px_#000000] rounded-2xl border-2 border-slate-900 dark:border-slate-700 space-y-3.5">

        <!-- Minimal Header -->
        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2 min-w-0">
                <h3 class="font-black text-sm sm:text-base text-slate-900 dark:text-white leading-tight">Atur Menu</h3>
                <span id="sidebar-pref-counter" class="text-[11px] font-bold text-slate-500 dark:text-slate-400 tabular-nums">
                    {{ $visibleCount }}/{{ $totalMenusCount }}
                </span>
            </div>
            <button type="button"
                    onclick="cancelSidebarSettingsModal()"
                    aria-label="Tutup"
                    class="w-7 h-7 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-100 hover:bg-rose-200 dark:bg-slate-800 dark:hover:bg-rose-950/60 text-slate-700 dark:text-slate-300 flex items-center justify-center cursor-pointer transition-colors shrink-0">
                <x-icon name="x" class="w-3.5 h-3.5" stroke-width="2.5" />
            </button>
        </div>

        <!-- Segmented Preset Tabs (Active State Synced) -->
        <div class="p-1 rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 grid grid-cols-2 gap-1">
            <button type="button"
                    id="sidebar-preset-compact-btn"
                    onclick="applySidebarPreset('compact')"
                    class="h-8 rounded-lg border text-xs cursor-pointer transition-all">
                Mode Ringkas
            </button>
            <button type="button"
                    id="sidebar-preset-all-btn"
                    onclick="applySidebarPreset('all')"
                    class="h-8 rounded-lg border text-xs cursor-pointer transition-all">
                Tampilkan Semua
            </button>
        </div>

        <!-- Compact 2-Column Toggle Chips -->
        <div class="grid grid-cols-2 gap-2">
            @foreach($toggleableMenus as $item)
            @php
                $isVisible = !in_array($item['key'], $currentHidden, true);
            @endphp
            <label class="cursor-pointer select-none">
                <input type="checkbox"
                       data-sidebar-pref-toggle="{{ $item['key'] }}"
                       {{ $isVisible ? 'checked' : '' }}
                       onchange="previewSidebarPreferencesFromModal()"
                       class="sr-only peer">
                <div class="h-9 px-2.5 rounded-xl border-[1.5px] border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 peer-checked:border-emerald-600 dark:peer-checked:border-emerald-500/70 peer-checked:bg-emerald-50 dark:peer-checked:bg-emerald-950/40 peer-checked:text-slate-900 dark:peer-checked:text-emerald-200 flex items-center justify-between gap-1.5 text-xs font-bold transition-all">
                    <span class="truncate">{{ $item['label'] }}</span>
                    <span class="w-4 h-4 rounded-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 peer-checked:border-emerald-600 flex items-center justify-center shrink-0" data-chip-dot>
                        <span class="w-2 h-2 rounded-full bg-emerald-500 transition-opacity {{ $isVisible ? 'opacity-100' : 'opacity-0' }}" data-chip-inner></span>
                    </span>
                </div>
            </label>
            @endforeach
        </div>

        <!-- Error message -->
        <div id="sidebar-pref-error" class="hidden p-2 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-500 text-[11px] font-bold text-rose-800 dark:text-rose-300"></div>

        <!-- Compact Footer -->
        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
            <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500">
                Dashboard selalu aktif
            </span>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button"
                        onclick="cancelSidebarSettingsModal()"
                        class="h-8 px-3 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer transition-colors">
                    Batal
                </button>
                <button type="button"
                        id="sidebar-pref-save-btn"
                        onclick="saveSidebarPreferences()"
                        class="h-8 px-3.5 rounded-lg border-[1.5px] border-slate-900 dark:border-slate-700 bg-emerald-400 hover:bg-emerald-300 disabled:opacity-50 text-slate-950 text-xs font-black inline-flex items-center gap-1 cursor-pointer shadow-[1.5px_1.5px_0px_0px_#0f172a] dark:shadow-[1.5px_1.5px_0px_0px_#000000] active:translate-x-[1px] active:translate-y-[1px] active:shadow-none transition-all">
                    <x-icon name="check" class="w-3.5 h-3.5 stroke-[2.5]" />
                    <span>Simpan</span>
                </button>
            </div>
        </div>
    </div>
</dialog>

<script>
(function () {
    const SAVE_URL = @json(route('preferences.sidebar.update'));
    const COMPACT_HIDDEN = @json($compactHidden);
    const TOTAL_MENUS = {{ $totalMenusCount }};
    let committedHidden = @json($currentHidden);

    function applyHiddenKeysToSidebar(hiddenKeys) {
        const hiddenSet = new Set(hiddenKeys);
        document.querySelectorAll('#main-sidebar [data-sidebar-menu-key]').forEach((el) => {
            const key = el.getAttribute('data-sidebar-menu-key');
            if (key === 'dashboard') return;
            el.classList.toggle('hidden', hiddenSet.has(key));
        });

        document.querySelectorAll('#main-sidebar [data-sidebar-group]').forEach((groupEl) => {
            const items = Array.from(groupEl.querySelectorAll('[data-sidebar-menu-key]'));
            const anyVisible = items.some((item) => !item.classList.contains('hidden'));
            groupEl.classList.toggle('hidden', !anyVisible);
        });
    }

    function syncChipIndicators() {
        document.querySelectorAll('#sidebar-settings-modal input[data-sidebar-pref-toggle]').forEach((cb) => {
            const inner = cb.closest('label')?.querySelector('[data-chip-inner]');
            if (inner) {
                inner.classList.toggle('opacity-100', cb.checked);
                inner.classList.toggle('opacity-0', !cb.checked);
            }
        });
    }

    function getDraftHiddenFromModal() {
        const hidden = [];
        document.querySelectorAll('#sidebar-settings-modal input[data-sidebar-pref-toggle]').forEach((cb) => {
            if (!cb.checked) {
                hidden.push(cb.getAttribute('data-sidebar-pref-toggle'));
            }
        });
        return hidden;
    }

    const ACTIVE_TAB_CLS = ['bg-amber-300', 'text-slate-950', 'border-slate-900', 'dark:border-slate-700', 'font-black', 'shadow-[1px_1px_0px_0px_#0f172a]'];
    const INACTIVE_TAB_CLS = ['bg-transparent', 'border-transparent', 'text-slate-600', 'dark:text-slate-400', 'hover:text-slate-900', 'dark:hover:text-white', 'font-bold'];

    function arraysEqualSorted(a, b) {
        if (a.length !== b.length) return false;
        const sa = [...a].sort();
        const sb = [...b].sort();
        return sa.every((v, i) => v === sb[i]);
    }

    function setTabState(btn, isActive) {
        if (!btn) return;
        btn.classList.remove(...ACTIVE_TAB_CLS, ...INACTIVE_TAB_CLS);
        btn.classList.add(...(isActive ? ACTIVE_TAB_CLS : INACTIVE_TAB_CLS));
        btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    }

    function syncPresetActiveState(hiddenKeys) {
        const isAll = hiddenKeys.length === 0;
        const isCompact = arraysEqualSorted(hiddenKeys, COMPACT_HIDDEN);
        setTabState(document.getElementById('sidebar-preset-compact-btn'), isCompact);
        setTabState(document.getElementById('sidebar-preset-all-btn'), isAll);
    }

    function syncModalCheckboxes(hiddenKeys) {
        const hiddenSet = new Set(hiddenKeys);
        document.querySelectorAll('#sidebar-settings-modal input[data-sidebar-pref-toggle]').forEach((cb) => {
            const key = cb.getAttribute('data-sidebar-pref-toggle');
            cb.checked = !hiddenSet.has(key);
        });
        syncChipIndicators();
        syncPresetActiveState(hiddenKeys);
        updateCounter(hiddenKeys);
    }

    function updateCounter(hiddenKeys) {
        const counter = document.getElementById('sidebar-pref-counter');
        if (!counter) return;
        const visibleCount = Math.max(1, TOTAL_MENUS - hiddenKeys.length);
        counter.textContent = `${visibleCount}/${TOTAL_MENUS}`;
    }

    window.openSidebarSettingsModal = function () {
        const modal = document.getElementById('sidebar-settings-modal');
        if (!modal) return;
        const errEl = document.getElementById('sidebar-pref-error');
        if (errEl) errEl.classList.add('hidden');
        syncModalCheckboxes(committedHidden);
        modal.showModal();
    };

    window.cancelSidebarSettingsModal = function () {
        const modal = document.getElementById('sidebar-settings-modal');
        applyHiddenKeysToSidebar(committedHidden);
        if (modal && modal.open) modal.close();
    };

    window.previewSidebarPreferencesFromModal = function () {
        const draftHidden = getDraftHiddenFromModal();
        syncChipIndicators();
        syncPresetActiveState(draftHidden);
        applyHiddenKeysToSidebar(draftHidden);
        updateCounter(draftHidden);
    };

    window.applySidebarPreset = function (mode) {
        const nextHidden = mode === 'compact' ? [...COMPACT_HIDDEN] : [];
        syncModalCheckboxes(nextHidden);
        applyHiddenKeysToSidebar(nextHidden);
    };

    window.saveSidebarPreferences = async function () {
        const saveBtn = document.getElementById('sidebar-pref-save-btn');
        const errEl = document.getElementById('sidebar-pref-error');
        const modal = document.getElementById('sidebar-settings-modal');
        const draftHidden = getDraftHiddenFromModal();
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        if (errEl) errEl.classList.add('hidden');
        if (saveBtn) saveBtn.disabled = true;

        try {
            const res = await fetch(SAVE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ hidden: draftHidden }),
            });

            if (!res.ok) {
                throw new Error('Gagal menyimpan pengaturan menu.');
            }

            const data = await res.json();
            committedHidden = Array.isArray(data.hidden) ? data.hidden : draftHidden;
            applyHiddenKeysToSidebar(committedHidden);

            if (modal && modal.open) modal.close();
        } catch (err) {
            if (errEl) {
                errEl.textContent = err.message || 'Gagal menyimpan pengaturan menu.';
                errEl.classList.remove('hidden');
            }
        } finally {
            if (saveBtn) saveBtn.disabled = false;
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('sidebar-settings-modal');
        if (modal) {
            modal.addEventListener('cancel', () => applyHiddenKeysToSidebar(committedHidden));
            modal.addEventListener('close', () => applyHiddenKeysToSidebar(committedHidden));
        }
    });
})();
</script>
@endif
