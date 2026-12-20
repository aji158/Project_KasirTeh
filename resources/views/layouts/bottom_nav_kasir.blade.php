@php
$nav = [
    ['route' => 'kasir.pos',      'label' => 'Kasir',   'icon' => 'M3 3h18v13H3zM8 21h8M12 16v5'],
    ['route' => 'kasir.menu',     'label' => 'Menu',    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
    ['route' => 'kasir.stok',     'label' => 'Stok',    'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
    ['route' => 'kasir.riwayat',  'label' => 'Riwayat', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01'],
    ['route' => 'kasir.akun',     'label' => 'Akun',    'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
];
@endphp

@foreach ($nav as $item)
    @php $aktif = request()->routeIs($item['route']); @endphp
    <a href="{{ route($item['route']) }}"
        @if ($aktif) aria-current="page" @endif
        class="relative flex-1 min-h-[56px] flex flex-col items-center justify-center py-1.5 gap-0.5 text-xs transition focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary
               {{ $aktif ? 'text-primary font-bold bg-primary-soft/70' : 'text-gray-600 hover:text-ink hover:bg-gray-50 font-medium' }}">
        @if ($aktif)
            <span class="absolute top-0 inset-x-4 sm:inset-x-8 h-1 bg-aksen rounded-b-full" aria-hidden="true"></span>
        @endif
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="{{ $aktif ? '2.1' : '1.8' }}" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
        </svg>
        <span class="truncate">{{ $item['label'] }}</span>
    </a>
@endforeach
