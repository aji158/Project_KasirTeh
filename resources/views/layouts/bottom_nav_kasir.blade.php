@php
$nav = [
    ['route' => 'kasir.pos',      'label' => 'Kasir',   'icon' => 'M3 3h18v13H3zM8 21h8M12 16v5'],
    ['route' => 'kasir.menu',     'label' => 'Menu',    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
    ['route' => 'kasir.stok',     'label' => 'Stok',    'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
    ['route' => 'kasir.riwayat',  'label' => 'Riwayat', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01'],
    ['route' => 'kasir.akun',     'label' => 'Akun',    'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
];

$aktifIdx = 0;
foreach ($nav as $i => $item) {
    if (request()->routeIs($item['route'])) {
        $aktifIdx = $i;
        break;
    }
}
@endphp

<div
    x-data="{
        aktif: {{ $aktifIdx }},
        posIdx: {{ $aktifIdx }},
        siapTransisi: false,
        popAktif: false,
        init() {
            const kurangGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const dukungViewTransition = typeof CSS !== 'undefined' && CSS.supports && CSS.supports('view-transition-name', 'test');
            let sebelumnya = null;
            try {
                const raw = sessionStorage.getItem('kasir_nav_prev');
                if (raw !== null) {
                    const n = parseInt(raw, 10);
                    if (!Number.isNaN(n) && n >= 0 && n < {{ count($nav) }}) {
                        sebelumnya = n;
                    }
                }
                sessionStorage.setItem('kasir_nav_prev', String(this.aktif));
            } catch (e) {}

            if (!kurangGerak && sebelumnya !== null && sebelumnya !== this.aktif) {
                if (dukungViewTransition) {
                    this.popAktif = true;
                } else {
                    this.posIdx = sebelumnya;
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            this.siapTransisi = true;
                            this.posIdx = this.aktif;
                            this.popAktif = true;
                        });
                    });
                }
            } else {
                this.siapTransisi = !kurangGerak;
            }
        },
        pilihTab(idx) {
            try {
                sessionStorage.setItem('kasir_nav_prev', String(this.aktif));
            } catch (e) {}
            if (typeof CSS === 'undefined' || !CSS.supports || !CSS.supports('view-transition-name', 'test')) {
                this.siapTransisi = true;
                this.aktif = idx;
                this.posIdx = idx;
                this.popAktif = true;
            }
        }
    }"
    class="relative w-full max-w-5xl mx-auto grid grid-cols-5"
>
    {{-- Sliding Highlight & Fixed-Width Amber Indicator --}}
    <div
        aria-hidden="true"
        :class="siapTransisi ? 'nav-kasir-slide' : ''"
        :style="`transform: translateX(${posIdx * 100}%)`"
        style="transform: translateX({{ $aktifIdx * 100 }}%)"
        class="kasir-vt-indicator pointer-events-none absolute inset-y-0 left-0 w-1/5 flex flex-col items-center md:px-1.5 md:pb-1.5"
    >
        <span class="w-12 md:w-16 h-1 bg-aksen rounded-b-full shrink-0 z-10"></span>
        <span class="w-full flex-1 bg-primary-soft/85 md:rounded-b-xl md:mt-0.5"></span>
    </div>

    @foreach ($nav as $idx => $item)
        @php $aktif = $idx === $aktifIdx; @endphp
        <a href="{{ route($item['route']) }}"
            @click="pilihTab({{ $idx }})"
            @if ($aktif) aria-current="page" @endif
            :class="aktif === {{ $idx }} ? 'text-green-700 font-bold' : 'text-gray-600 hover:text-ink hover:bg-primary-soft/45 font-medium'"
            class="group nav-kasir-item relative z-10 min-h-[60px] md:min-h-[64px] flex flex-col md:flex-row items-center justify-center py-1.5 md:py-2 px-1 md:px-3 md:mx-1.5 md:my-1 gap-0.5 md:gap-2.5 text-xs md:text-sm md:rounded-xl active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary {{ $aktif ? 'text-green-700 font-bold' : 'text-gray-600 hover:text-ink hover:bg-primary-soft/45 font-medium' }}">
            <svg
                :class="aktif === {{ $idx }} ? (popAktif ? 'nav-kasir-icon-pop text-green-700' : '-translate-y-0.5 text-green-700') : 'translate-y-0 group-hover:scale-105'"
                class="nav-kasir-icon w-5 h-5 md:w-6 md:h-6 shrink-0 {{ $aktif ? '-translate-y-0.5 text-green-700' : 'group-hover:scale-105' }}"
                fill="none"
                stroke="currentColor"
                stroke-width="{{ $aktif ? '2.2' : '1.8' }}"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
            </svg>
            <span class="truncate">{{ $item['label'] }}</span>
        </a>
    @endforeach
</div>
