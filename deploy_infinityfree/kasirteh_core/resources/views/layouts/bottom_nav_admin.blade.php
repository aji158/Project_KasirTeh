@php
$nav = [
    ['route' => 'admin.laporan',   'label' => 'Laporan',   'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
    ['route' => 'admin.menu',      'label' => 'Menu',      'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
    ['route' => 'admin.stok',      'label' => 'Stok',      'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
    ['route' => 'admin.transaksi', 'label' => 'Transaksi', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01'],
    ['route' => 'admin.akun',      'label' => 'Akun',      'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
];
@endphp

@foreach ($nav as $item)
    @php
        $aktif = request()->routeIs($item['route'])
            || ($item['route'] === 'admin.akun' && request()->routeIs('admin.member'));
    @endphp
    <a href="{{ route($item['route']) }}"
        class="flex-1 flex flex-col items-center justify-center py-2 gap-1 text-xs font-medium transition
               {{ $aktif ? 'text-green-600' : 'text-gray-400 hover:text-gray-600' }}">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
        </svg>
        <span>{{ $item['label'] }}</span>
        @if ($aktif)
            <span class="w-5 h-0.5 bg-green-600 rounded-full mt-0.5"></span>
        @endif
    </a>
@endforeach
