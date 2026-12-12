@extends('layouts.app')
@section('judul', 'Laporan · 3 Berkah Esteh')
@section('konten')
<div class="p-4 max-w-6xl mx-auto">
  <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
    <h1 class="text-xl font-bold text-gray-800">Laporan</h1>
    <div class="flex gap-2 flex-wrap">
      @foreach(['harian'=>'Hari Ini','mingguan'=>'7 Hari','bulanan'=>'30 Hari'] as $k=>$l)
      <a href="?period={{ $k }}"
        class="px-4 py-1.5 rounded-full text-sm font-medium transition {{ $period===$k ? 'bg-green-600 text-white' : 'bg-white border border-gray-300 text-gray-600' }}">{{ $l }}</a>
      @endforeach
      <a href="{{ route('admin.laporan.export', ['period'=>$period]) }}"
        class="px-4 py-1.5 rounded-full text-sm font-medium bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 transition">↓ CSV</a>
    </div>
  </div>

  {{-- KPI --}}
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
    @foreach([
      ['label'=>'Omzet','value'=>'Rp'.number_format($omzet,0,',','.'),'color'=>'text-green-600'],
      ['label'=>'Transaksi','value'=>$jumlah_trx,'color'=>'text-gray-800'],
      ['label'=>'Item Terjual','value'=>$item_terjual,'color'=>'text-gray-800'],
      ['label'=>'Rata-rata','value'=>'Rp'.number_format($rata_rata,0,',','.'),'color'=>'text-gray-800'],
    ] as $k)
    <div class="bg-white rounded-2xl shadow-sm px-5 py-4">
      <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ $k['label'] }}</p>
      <p class="text-2xl font-bold {{ $k['color'] }}">{{ $k['value'] }}</p>
    </div>
    @endforeach
  </div>

  <div class="grid lg:grid-cols-3 gap-4 mb-4">
    {{-- Bar chart --}}
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm p-5">
      <h2 class="font-semibold text-gray-700 mb-4 text-sm">{{ $judul_chart }}</h2>
      @php
        $maxBar = max(1, (int) $chart->max('total'));
        $n      = $chart->count();
        $slot   = 1000 / $n;
        $step   = max(1, (int) ceil($n / 7));
      @endphp
      <svg viewBox="0 0 1000 100" preserveAspectRatio="none" class="w-full h-32" role="img" aria-label="{{ $judul_chart }}">
        <line x1="0" y1="99.5" x2="1000" y2="99.5" class="stroke-gray-200" stroke-width="1" vector-effect="non-scaling-stroke"/>
        @foreach($chart as $i => $c)
          @php
            $tinggi = $c['total'] > 0 ? max(2, round($c['total'] / $maxBar * 100, 2)) : 1.5;
          @endphp
          <rect x="{{ round($i * $slot + $slot * 0.15, 2) }}" y="{{ round(100 - $tinggi, 2) }}"
            width="{{ round($slot * 0.7, 2) }}" height="{{ $tinggi }}"
            class="{{ $c['total'] > 0 ? 'fill-green-500' : 'fill-gray-200' }}">
            <title>{{ $c['label'] }}: Rp{{ number_format($c['total'], 0, ',', '.') }}</title>
          </rect>
        @endforeach
      </svg>
      <div class="flex justify-between mt-2 text-xs text-gray-400">
        @foreach($chart as $i => $c)
          @if($i % $step === 0 || $i === $n - 1)
            <span>{{ $c['label'] }}</span>
          @endif
        @endforeach
      </div>
    </div>

    {{-- Metode bayar --}}
    <div class="bg-white rounded-2xl shadow-sm p-5">
      <h2 class="font-semibold text-gray-700 mb-4 text-sm">Metode Pembayaran</h2>
      <div class="space-y-3">
        @foreach(['tunai'=>'Tunai','qris'=>'QRIS'] as $k=>$l)
        @php $pct = $metode_persen[$k] ?? 0; $jml = $metode_jumlah[$k] ?? 0; @endphp
        <div>
          <div class="flex justify-between text-sm mb-1">
            <span class="text-gray-600">{{ $l }}</span>
            <span class="font-semibold text-gray-800">{{ $pct }}% · {{ $jml }} trx</span>
          </div>
          <svg viewBox="0 0 100 4" preserveAspectRatio="none" class="w-full h-2" aria-hidden="true">
            <rect width="100" height="4" class="fill-gray-100"/>
            <rect width="{{ $pct }}" height="4" class="fill-green-500"/>
          </svg>
        </div>
        @endforeach
      </div>
    </div>
  </div>

  {{-- Menu terlaris --}}
  <div class="bg-white rounded-2xl shadow-sm p-5">
    <h2 class="font-semibold text-gray-700 mb-3 text-sm">Menu Terlaris</h2>
    @if($terlaris->isEmpty())
      <p class="text-sm text-gray-400 text-center py-6">Belum ada data transaksi.</p>
    @else
    <table class="w-full text-sm">
      <thead><tr class="border-b border-gray-100">
        <th class="text-left py-2 text-xs font-semibold text-gray-400 uppercase">Menu</th>
        <th class="text-right py-2 text-xs font-semibold text-gray-400 uppercase">Terjual</th>
      </tr></thead>
      <tbody>
        @foreach($terlaris as $i=>$t)
        <tr class="border-b border-gray-50">
          <td class="py-2.5 text-gray-800">{{ $i+1 }}. {{ $t->nama_menu }}</td>
          <td class="py-2.5 text-right font-semibold text-green-600">{{ $t->total_qty }} pcs</td>
        </tr>
        @endforeach
      </tbody>
    </table>
    @endif
  </div>
</div>
@endsection
@section('bottom_nav')
  @include('layouts.bottom_nav_admin')
@endsection
