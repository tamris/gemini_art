@php
    $user = Auth::user();
    $currentVersion = (string) config('changelog.version', '1.1.0');
    $releases = config('changelog.releases', []);
    $latestRelease = $releases[0] ?? [
        'version' => $currentVersion,
        'date' => date('Y-m-d'),
        'items' => [],
    ];
    $formattedDate = '';
    if (!empty($latestRelease['date'])) {
        try {
            $formattedDate = \Carbon\Carbon::parse($latestRelease['date'])->format('d/m/Y');
        } catch (\Throwable $e) {
            $formattedDate = (string) $latestRelease['date'];
        }
    }
    $shouldAutoShow = $user
        && !empty($latestRelease['items'])
        && ($user->last_seen_version !== $currentVersion);
@endphp

@if($user && !empty($latestRelease['items']))
<!-- What's New / Release Notes Modal (Accessible Native <dialog>) -->
<dialog id="whats-new-modal"
        closedby="any"
        aria-labelledby="whats-new-title"
        data-version="{{ $currentVersion }}"
        data-auto-show="{{ $shouldAutoShow ? '1' : '0' }}"
        data-ack-url="{{ route('whats-new.acknowledge') }}"
        class="p-0 bg-transparent max-w-[440px] w-[calc(100%-2rem)] m-auto border-none outline-none overflow-visible">
    <div class="neo-box p-5 sm:p-6 bg-white dark:bg-[#11192b] w-full mx-auto shadow-[5px_5px_0px_0px_#0f172a] dark:shadow-[5px_5px_0px_0px_#000000] rounded-2xl border-2 border-slate-900 dark:border-slate-700">
        <!-- Top Icon + Heading -->
        <div class="text-center space-y-2 mb-4">
            <div class="w-12 h-12 rounded-full bg-sky-500 border-2 border-slate-900 dark:border-sky-300/40 shadow-[2px_2px_0px_0px_#0f172a] dark:shadow-[0_0_20px_rgba(14,165,233,0.35)] flex items-center justify-center mx-auto text-white">
                <x-icon name="info" class="w-6 h-6" stroke-width="2.5" />
            </div>
            <div>
                <h1 id="whats-new-title" class="font-black text-lg text-slate-900 dark:text-white tracking-tight">
                    Apa yang Baru &bull; v{{ $latestRelease['version'] }}
                </h1>
                @if($formattedDate !== '')
                    <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                        Pembaruan {{ $formattedDate }}
                    </p>
                @endif
            </div>
        </div>

        <!-- Release Items -->
        <div class="p-4 bg-slate-50 dark:bg-[#0b1220] border-[1.5px] border-slate-200 dark:border-slate-800 rounded-xl max-h-[55vh] overflow-y-auto mb-4">
            <ul class="space-y-2.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                @foreach($latestRelease['items'] as $item)
                    <li class="flex items-start gap-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-500 dark:bg-sky-400 shrink-0 mt-1.5" aria-hidden="true"></span>
                        <span>
                            <strong class="font-extrabold text-slate-900 dark:text-white">{{ $item['title'] }}:</strong>
                            {{ $item['description'] }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>

        <!-- Primary Dismiss Button -->
        <form method="dialog">
            <button type="submit"
                    value="acknowledge"
                    autofocus
                    class="w-full neo-btn bg-sky-400 hover:bg-sky-300 dark:bg-sky-500 dark:hover:bg-sky-400 text-slate-950 dark:text-white text-sm py-2.5 px-4 font-black rounded-xl cursor-pointer shadow-[2.5px_2.5px_0px_0px_#0f172a] dark:border-sky-400/50 dark:shadow-[2.5px_2.5px_0px_0px_#000000]">
                Mengerti
            </button>
        </form>
    </div>
</dialog>

<script>
(function() {
    const modal = document.getElementById('whats-new-modal');
    if (!modal) return;

    const version = modal.dataset.version || '';
    const ackUrl = modal.dataset.ackUrl || '';
    const storageKey = 'gemini_art_seen_version_{{ $user->id }}';
    let acknowledged = modal.dataset.autoShow !== '1';

    function acknowledgeVersion() {
        if (acknowledged || !ackUrl) return;
        acknowledged = true;
        try {
            localStorage.setItem(storageKey, version);
        } catch (e) {}

        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        fetch(ackUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ version }),
            credentials: 'same-origin',
            keepalive: true,
        }).catch(() => {});
    }

    modal.addEventListener('close', () => {
        modal.returnValue = '';
        acknowledgeVersion();
    });

    // Safari / fallback light-dismiss support when closedby="any" is unsupported
    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const isOutside = (e) => {
            const r = modal.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        modal.addEventListener('pointerdown', (e) => { pressedOutside = isOutside(e); });
        modal.addEventListener('pointerup', (e) => {
            if (pressedOutside && isOutside(e)) modal.close();
        });
    }

    window.openWhatsNewModal = function() {
        if (!modal.open && typeof modal.showModal === 'function') {
            modal.showModal();
        }
    };

    if (modal.dataset.autoShow === '1') {
        let alreadySeenLocally = false;
        try {
            alreadySeenLocally = localStorage.getItem(storageKey) === version;
        } catch (e) {}

        if (!alreadySeenLocally) {
            document.addEventListener('DOMContentLoaded', () => {
                // Delay slightly so page paints cleanly first
                setTimeout(() => {
                    if (!document.querySelector('dialog[open]') && typeof modal.showModal === 'function') {
                        modal.showModal();
                    }
                }, 250);
            });
        } else {
            acknowledgeVersion();
        }
    }
})();
</script>
@endif
