@extends('layouts.admin')
@section('judul', 'Dashboard Laporan | 3 Berkah Esteh')
@section('judul_topbar', 'Operasional · Dashboard Laporan')
@section('konten')
@php
  $warnaBanding = [
    'naik'  => 'bg-primary-soft text-primary',
    'turun' => 'bg-red-50 text-bahaya',
    'baru'  => 'bg-gray-100 text-gray-600',
    'sama'  => 'bg-gray-100 text-gray-600',
  ];
  $ribu = fn ($v) => $v >= 1000 ? round($v / 1000).'rb' : (string) $v;
  $angka = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
  $step = max(1, (int) ceil($chart->count() / 7));
  $donutC = 251.33;
  $donutTunai = round(($metode_persen['tunai'] ?? 0) / 100 * $donutC, 2);
  $donutQris = round(($metode_persen['qris'] ?? 0) / 100 * $donutC, 2);
@endphp

<script>
  function uraikanTip(teks) {
    const bagian = teks.split(' · ');
    const baris = bagian.slice(1).map((b) => {
      if (b.startsWith('rata Rp')) return ['Rata-rata', b.slice(5)];
      if (b.startsWith('Rp')) return ['Omzet', b];
      if (b.endsWith(' trx')) return ['Transaksi', b.slice(0, -4)];
      if (b.endsWith(' pcs')) return ['Pcs', b.slice(0, -4)];
      if (b.includes('dari total item')) return ['Porsi', b.split(' ')[0]];
      if (b.endsWith('%')) return ['Persen', b];
      return ['', b];
    });
    return { judul: bagian[0], baris };
  }

  function tooltipKartu() {
    return {
      terbuka: false,
      judul: '',
      baris: [],
      gaya: '',
      tampilkan(e) {
        const el = e.currentTarget;
        const uraian = uraikanTip(el.dataset.tip);
        this.judul = uraian.judul;
        this.baris = uraian.baris;
        this.terbuka = true;
        this.$nextTick(() => this.posisikan(el));
      },
      sembunyikan() { this.terbuka = false; },
      posisikan(el) {
        const tip = this.$refs.tip;
        const r = el.getBoundingClientRect();
        const w = tip.offsetWidth;
        const h = tip.offsetHeight;
        let kiri = r.left + r.width / 2 - w / 2;
        kiri = Math.max(8, Math.min(kiri, window.innerWidth - w - 8));
        let atas = r.top - h - 8;
        if (atas < 8) atas = r.bottom + 8;
        atas = Math.min(atas, window.innerHeight - h - 8);
        this.gaya = 'left:' + Math.round(kiri) + 'px; top:' + Math.round(atas) + 'px;';
      },
    };
  }
</script>

<div class="max-w-7xl mx-auto px-4 lg:px-6 py-5 sm:py-6 space-y-5">
  {{-- Header & Filter Periode --}}
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-ink">Dashboard Laporan</h1>
      <p class="text-sm text-gray-600 mt-0.5">Ringkasan omzet, metode pembayaran, produk terlaris, stok, dan loyalitas.</p>
    </div>

    <div class="flex gap-2 flex-wrap">
      @foreach(['harian'=>'Hari Ini','mingguan'=>'7 Hari','bulanan'=>'30 Hari'] as $k=>$l)
        <a href="?period={{ $k }}"
          class="px-4 min-h-11 inline-flex items-center justify-center rounded-xl text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $period===$k
            ? 'bg-primary text-white'
            : 'bg-white border border-gray-300 text-ink hover:bg-gray-50' }}">
          {{ $l }}
        </a>
      @endforeach
      <a href="{{ route('admin.laporan.export', ['period'=>$period]) }}"
        class="px-4 min-h-11 inline-flex items-center justify-center rounded-xl text-sm font-semibold bg-white border border-gray-300 text-ink hover:bg-gray-50 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
        Unduh CSV
      </a>
    </div>
  </div>

  {{-- Ringkasan otomatis --}}
  <div class="px-4 py-3 bg-primary-soft border border-green-200 text-ink text-sm rounded-2xl">
    {{ $ringkasan }}
  </div>

  {{-- 4 Kartu KPI --}}
  <section aria-label="Ringkasan KPI" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">
    <div class="bg-primary text-white rounded-2xl shadow-sm px-5 py-4 h-full flex flex-col">
      <p class="text-sm text-green-100">Omzet</p>
      <p class="mt-1 text-2xl sm:text-3xl font-bold tabular-nums">Rp{{ number_format($kpi['omzet'], 0, ',', '.') }}</p>
      <div class="mt-auto pt-3">
        <span class="inline-block bg-aksen text-ink text-xs font-bold px-2.5 py-1 rounded-md">{{ $banding['omzet']['teks'] }}</span>
      </div>
    </div>

    @foreach([
      ['label'=>'Transaksi','value'=>number_format($kpi['jumlah'], 0, ',', '.'),'banding'=>$banding['jumlah']],
      ['label'=>'Item terjual','value'=>number_format($kpi['item'], 0, ',', '.'),'banding'=>$banding['item']],
      ['label'=>'Rata-rata','value'=>'Rp'.number_format($kpi['rata'], 0, ',', '.'),'banding'=>$banding['rata']],
    ] as $k)
      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs px-5 py-4 h-full flex flex-col">
        <p class="text-sm text-gray-600">{{ $k['label'] }}</p>
        <p class="mt-1 text-2xl sm:text-3xl font-bold text-ink tabular-nums">{{ $k['value'] }}</p>
        <div class="mt-auto pt-3">
          <span class="inline-block text-xs font-semibold px-2.5 py-1 rounded-md {{ $warnaBanding[$k['banding']['arah']] }}">{{ $k['banding']['teks'] }}</span>
        </div>
      </div>
    @endforeach
  </section>

  {{-- Grafik Omzet + Metode Bayar & Jam Ramai --}}
  <section aria-label="Grafik dan analitik transaksi" class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch">
    {{-- Grafik omzet --}}
    <div class="xl:col-span-8 bg-white border border-gray-200 rounded-2xl shadow-xs p-5 flex flex-col relative" x-data="tooltipKartu()" @keydown.escape.window="sembunyikan()" @click.outside="sembunyikan()" @scroll.window.capture="sembunyikan()" @resize.window="sembunyikan()">
      <div class="flex items-center justify-between gap-2 flex-wrap mb-4">
        <h2 class="font-bold text-ink text-base">{{ $judul_chart }}</h2>
        @if($chart_idx_max !== null)
          <span class="bg-aksen text-ink text-xs font-bold px-2.5 py-1 rounded-md whitespace-nowrap tabular-nums">
            Tertinggi Rp{{ number_format($chart_max, 0, ',', '.') }}
          </span>
        @endif
      </div>

      <div class="flex gap-2.5 flex-1">
        <div class="flex flex-col justify-between h-44 text-xs text-gray-500 shrink-0 text-right tabular-nums">
          <span>{{ $ribu($chart_max) }}</span>
          <span>{{ $ribu((int) round($chart_max / 2)) }}</span>
          <span>0</span>
        </div>
        <div class="flex-1 min-w-0">
          <div class="relative h-44">
            <div class="absolute inset-x-0 top-0 border-t border-gray-100"></div>
            <div class="absolute inset-x-0 top-1/2 border-t border-gray-100"></div>
            <div class="absolute inset-x-0 bottom-0 border-t border-gray-200"></div>
            <div class="absolute inset-0 flex items-end gap-1">
              @foreach($chart as $i => $c)
                @php
                  $tinggi = $c['total'] > 0 ? max(3, round($c['total'] / max(1, $chart_max) * 100)) : 2;
                  $warna = $i === $chart_idx_max ? 'bg-primary' : ($c['total'] > 0 ? 'bg-green-200' : 'bg-gray-200');
                @endphp
                <div class="flex-1 h-full flex items-end">
                  <div class="w-full rounded-t-md {{ $warna }} hover:brightness-90 cursor-pointer transition" style="height: {{ $tinggi }}%"
                    tabindex="0" data-tip="{{ $c['tooltip'] }}" aria-label="{{ $c['tooltip'] }}"
                    @mouseenter="tampilkan($event)" @mouseleave="sembunyikan()"
                    @focus="tampilkan($event)" @blur="sembunyikan()"
                    @click="tampilkan($event)"></div>
                </div>
              @endforeach
            </div>
          </div>
          <div class="flex justify-between mt-2 text-xs text-gray-500 tabular-nums">
            @foreach($chart as $i => $c)
              @if($i % $step === 0 || $i === $chart->count() - 1)
                <span>{{ $c['label'] }}</span>
              @endif
            @endforeach
          </div>
        </div>
      </div>

      <p class="text-xs text-gray-600 mt-4 pt-3 border-t border-gray-100">{{ $chart_catatan }}</p>

      <div x-ref="tip" x-show="terbuka" x-cloak :style="gaya"
        class="fixed z-50 w-max max-w-56 bg-ink text-white text-xs rounded-lg px-3 py-2 shadow-lg pointer-events-none">
        <p class="font-semibold" x-text="judul"></p>
        <template x-for="(b, i) in baris" :key="i">
          <div class="flex gap-4 tabular-nums" :class="b[0] ? 'justify-between' : 'justify-end text-gray-300'">
            <span class="text-gray-300" x-show="b[0]" x-text="b[0]"></span>
            <span class="font-medium" x-text="b[1]"></span>
          </div>
        </template>
      </div>
    </div>

    {{-- Kolom Kanan: Metode Bayar + Jam Ramai --}}
    <div class="xl:col-span-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-1 gap-4">
      {{-- Metode bayar --}}
      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs p-5 flex flex-col relative" x-data="tooltipKartu()" @keydown.escape.window="sembunyikan()" @click.outside="sembunyikan()" @scroll.window.capture="sembunyikan()" @resize.window="sembunyikan()">
        <h2 class="font-bold text-ink mb-4 text-base">Metode bayar</h2>
        <div class="flex items-center gap-4 flex-wrap">
          <div class="relative w-28 h-28 shrink-0">
            <svg viewBox="0 0 100 100" class="w-28 h-28" role="img" aria-label="Metode pembayaran">
              <circle cx="50" cy="50" r="40" fill="none" stroke-width="16" class="stroke-gray-100"/>
              @if($donutTunai > 0)
                <circle cx="50" cy="50" r="40" fill="none" stroke-width="16"
                  stroke-dasharray="{{ $donutTunai }} {{ $donutC }}" transform="rotate(-90 50 50)" class="stroke-primary hover:brightness-90 cursor-pointer transition"
                  tabindex="0" data-tip="{{ $metode_tooltip['tunai'] }}" aria-label="{{ $metode_tooltip['tunai'] }}"
                  @mouseenter="tampilkan($event)" @mouseleave="sembunyikan()" @focus="tampilkan($event)" @blur="sembunyikan()" @click="tampilkan($event)"/>
              @endif
              @if($donutQris > 0)
                <circle cx="50" cy="50" r="40" fill="none" stroke-width="16"
                  stroke-dasharray="{{ $donutQris }} {{ $donutC }}" stroke-dashoffset="{{ -$donutTunai }}"
                  transform="rotate(-90 50 50)" class="stroke-aksen hover:brightness-90 cursor-pointer transition"
                  tabindex="0" data-tip="{{ $metode_tooltip['qris'] }}" aria-label="{{ $metode_tooltip['qris'] }}"
                  @mouseenter="tampilkan($event)" @mouseleave="sembunyikan()" @focus="tampilkan($event)" @blur="sembunyikan()" @click="tampilkan($event)"/>
              @endif
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
              <span class="text-xl font-bold text-ink tabular-nums">{{ $kpi['jumlah'] }}</span>
              <span class="text-xs text-gray-500">trx</span>
            </div>
          </div>

          <div class="space-y-2 text-sm">
            <div class="flex items-center gap-2">
              <span class="w-3 h-3 rounded-sm bg-primary shrink-0" aria-hidden="true"></span>
              <span class="text-ink tabular-nums">Tunai <strong>{{ $metode_persen['tunai'] }}%</strong> ({{ $metode_jumlah['tunai'] ?? 0 }} trx)</span>
            </div>
            <div class="flex items-center gap-2">
              <span class="w-3 h-3 rounded-sm bg-aksen shrink-0" aria-hidden="true"></span>
              <span class="text-ink tabular-nums">QRIS <strong>{{ $metode_persen['qris'] }}%</strong> ({{ $metode_jumlah['qris'] ?? 0 }} trx)</span>
            </div>
          </div>
        </div>

        <div x-ref="tip" x-show="terbuka" x-cloak :style="gaya"
          class="fixed z-50 w-max max-w-56 bg-ink text-white text-xs rounded-lg px-3 py-2 shadow-lg pointer-events-none">
          <p class="font-semibold" x-text="judul"></p>
          <template x-for="(b, i) in baris" :key="i">
            <div class="flex gap-4 tabular-nums" :class="b[0] ? 'justify-between' : 'justify-end text-gray-300'">
              <span class="text-gray-300" x-show="b[0]" x-text="b[0]"></span>
              <span class="font-medium" x-text="b[1]"></span>
            </div>
          </template>
        </div>
      </div>

      {{-- Jam ramai --}}
      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs p-5 flex flex-col relative" x-data="tooltipKartu()" @keydown.escape.window="sembunyikan()" @click.outside="sembunyikan()" @scroll.window.capture="sembunyikan()" @resize.window="sembunyikan()">
        <div class="flex items-center justify-between gap-2 mb-3">
          <h2 class="font-bold text-ink text-base">Jam ramai</h2>
          @if($jam_tersibuk !== null)
            <span class="bg-aksen text-ink text-xs font-bold px-2.5 py-0.5 rounded-md tabular-nums">
              {{ sprintf('%02d.00', $jam_tersibuk) }} - {{ sprintf('%02d.00', $jam_tersibuk + 1) }}
            </span>
          @endif
        </div>

        @if($jam->isEmpty())
          <p class="text-sm text-gray-600 py-4">Belum ada data transaksi.</p>
        @else
          <div class="flex items-end gap-1 h-20">
            @foreach($jam as $j)
              <div class="flex-1 h-full flex items-end">
                <div class="w-full rounded-t-md {{ $j['label'] === sprintf('%02d', $jam_tersibuk) ? 'bg-primary' : 'bg-green-200' }} hover:brightness-90 cursor-pointer transition"
                  style="height: {{ max(4, round($j['jumlah'] / max(1, $jam_max) * 100)) }}%"
                  tabindex="0" data-tip="{{ $j['tooltip'] }}" aria-label="{{ $j['tooltip'] }}"
                  @mouseenter="tampilkan($event)" @mouseleave="sembunyikan()"
                  @focus="tampilkan($event)" @blur="sembunyikan()"
                  @click="tampilkan($event)"></div>
              </div>
            @endforeach
          </div>
          <div class="flex gap-1 mt-2 text-xs text-gray-500 tabular-nums">
            @foreach($jam as $j)
              <span class="flex-1 text-center">{{ $j['label'] }}</span>
            @endforeach
          </div>
        @endif

        <div x-ref="tip" x-show="terbuka" x-cloak :style="gaya"
          class="fixed z-50 w-max max-w-56 bg-ink text-white text-xs rounded-lg px-3 py-2 shadow-lg pointer-events-none">
          <p class="font-semibold" x-text="judul"></p>
          <template x-for="(b, i) in baris" :key="i">
            <div class="flex gap-4 tabular-nums" :class="b[0] ? 'justify-between' : 'justify-end text-gray-300'">
              <span class="text-gray-300" x-show="b[0]" x-text="b[0]"></span>
              <span class="font-medium" x-text="b[1]"></span>
            </div>
          </template>
        </div>
      </div>
    </div>
  </section>

  {{-- Baris Bawah: 5 Menu Terlaris, Stok Menipis, Pemakaian Promo & Aktivitas Member --}}
  <section aria-label="Detail operasional dan loyalitas" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 items-stretch">
    {{-- 5 Menu terlaris --}}
    <div class="bg-white border border-gray-200 rounded-2xl shadow-xs p-5 flex flex-col relative" x-data="tooltipKartu()" @keydown.escape.window="sembunyikan()" @click.outside="sembunyikan()" @scroll.window.capture="sembunyikan()" @resize.window="sembunyikan()">
      <div class="flex items-center justify-between gap-2 mb-4">
        <h2 class="font-bold text-ink text-base">5 Menu terlaris</h2>
        <a href="{{ route('admin.menu') }}" class="text-xs font-semibold text-primary hover:underline">Kelola menu</a>
      </div>

      @if($terlaris->isEmpty())
        <p class="text-sm text-gray-600 py-4">Belum ada data transaksi.</p>
      @else
        <div class="space-y-3">
          @foreach($terlaris as $t)
            <div class="flex items-center gap-3 text-sm hover:brightness-95 cursor-pointer transition rounded-md"
              tabindex="0" data-tip="{{ $t->tooltip }}" aria-label="{{ $t->tooltip }}"
              @mouseenter="tampilkan($event)" @mouseleave="sembunyikan()"
              @focus="tampilkan($event)" @blur="sembunyikan()"
              @click="tampilkan($event)">
              <span class="w-28 shrink-0 truncate text-ink font-medium">{{ $t->nama_menu }}</span>
              <div class="flex-1 h-2.5 bg-primary-soft rounded-full overflow-hidden">
                <div class="h-full bg-primary rounded-full" style="width: {{ round($t->total_qty / max(1, $terlaris_max) * 100) }}%"></div>
              </div>
              <span class="w-8 text-right font-bold text-ink tabular-nums">{{ $t->total_qty }}</span>
            </div>
          @endforeach
        </div>
      @endif

      <div x-ref="tip" x-show="terbuka" x-cloak :style="gaya"
        class="fixed z-50 w-max max-w-56 bg-ink text-white text-xs rounded-lg px-3 py-2 shadow-lg pointer-events-none">
        <p class="font-semibold" x-text="judul"></p>
        <template x-for="(b, i) in baris" :key="i">
          <div class="flex gap-4 tabular-nums" :class="b[0] ? 'justify-between' : 'justify-end text-gray-300'">
            <span class="text-gray-300" x-show="b[0]" x-text="b[0]"></span>
            <span class="font-medium" x-text="b[1]"></span>
          </div>
        </template>
      </div>
    </div>

    {{-- Stok menipis --}}
    <div class="bg-white border border-gray-200 rounded-2xl shadow-xs p-5 flex flex-col">
      <div class="flex items-center justify-between gap-2 mb-3">
        <h2 class="font-bold text-ink text-base">Stok menipis</h2>
        <a href="{{ route('admin.stok') }}" class="text-xs font-semibold text-primary hover:underline">Kelola stok</a>
      </div>

      @forelse($stok_menipis as $b)
        <div class="flex items-center justify-between gap-2 py-2 border-b border-gray-100 last:border-b-0 text-sm">
          <span class="text-ink font-medium truncate">{{ $b->nama }}</span>
          <span class="bg-amber-100 text-ink text-xs font-semibold px-2.5 py-0.5 rounded-md whitespace-nowrap tabular-nums">
            {{ $angka($b->stok) }} {{ $b->satuan }}, min {{ $angka($b->stok_minimum) }}
          </span>
        </div>
      @empty
        <p class="text-sm text-gray-600 py-4">Semua stok aman.</p>
      @endforelse
    </div>

    {{-- Pemakaian Promo & Aktivitas Member --}}
    <div class="md:col-span-2 xl:col-span-1 bg-white border border-gray-200 rounded-2xl shadow-xs p-5 flex flex-col justify-between gap-4">
      <div>
        <div class="flex items-center justify-between gap-2 mb-2">
          <h2 class="font-bold text-ink text-base">Pemakaian promo</h2>
          <a href="{{ route('admin.promo') }}" class="text-xs font-semibold text-primary hover:underline">Kelola promo</a>
        </div>
        <p class="text-sm text-gray-700 leading-relaxed tabular-nums">
          <span class="font-bold text-ink">{{ $promo_jumlah }}</span> dari
          <span class="font-bold text-ink">{{ $kpi['jumlah'] }}</span> transaksi memakai promo,
          total potongan <span class="font-bold text-ink">Rp{{ number_format($promo_diskon, 0, ',', '.') }}</span>.
        </p>
      </div>

      <div class="pt-4 border-t border-gray-200">
        <div class="flex items-center justify-between gap-2 mb-2">
          <h2 class="font-bold text-ink text-base">Aktivitas member</h2>
          <a href="{{ route('admin.member') }}" class="text-xs font-semibold text-primary hover:underline">Kelola member</a>
        </div>
        <dl class="space-y-1.5 text-sm">
          <div class="flex items-center justify-between gap-2">
            <dt class="text-gray-600">Transaksi member</dt>
            <dd class="font-bold text-ink tabular-nums">{{ number_format($member_transaksi, 0, ',', '.') }} trx</dd>
          </div>
          <div class="flex items-center justify-between gap-2">
            <dt class="text-gray-600">Poin masuk periode</dt>
            <dd class="font-bold text-primary tabular-nums">+{{ number_format($member_poin_masuk, 0, ',', '.') }} poin</dd>
          </div>
          <div class="flex items-center justify-between gap-2">
            <dt class="text-gray-600">Total member aktif</dt>
            <dd class="font-bold text-ink tabular-nums">{{ number_format($member_aktif_total, 0, ',', '.') }} member</dd>
          </div>
        </dl>
      </div>
    </div>
  </section>
</div>
@endsection
