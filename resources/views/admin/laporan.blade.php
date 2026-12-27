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
  $angka = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
  $donutC = 251.33;
  $donutTunai = round(($metode_persen['tunai'] ?? 0) / 100 * $donutC, 2);
  $donutQris = round(($metode_persen['qris'] ?? 0) / 100 * $donutC, 2);
  $labelPembanding = match ($period) {
    'mingguan' => 'vs 7 hr lalu',
    'bulanan' => 'vs 30 hr lalu',
    default => 'vs kemarin',
  };
  $satuanRata = $period === 'harian' ? '/jam' : '/hari';
  $labelRataGaris = $period === 'harian' ? 'Rata-rata per Jam' : 'Rata-rata Harian';
  $labelAktif = $period === 'harian' ? 'Jam aktif' : 'Hari aktif';
  $satuanAktif = $period === 'harian' ? 'jam' : 'hari';

  $kasirAktifTrx = $kinerja_kasir->where('jumlah_lunas', '>', 0)->count();
  $totalTunaiKasir = (int) $kinerja_kasir->sum('tunai');
  $totalQrisKasir = (int) $kinerja_kasir->sum('qris');
  $totalBatalKasir = (int) $kinerja_kasir->sum('jumlah_batal');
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

  function grafikOmzet(data, yMaxHarian, idxMax, rataPeriode, period) {
    const W = 720;
    const H = 196;

    function batasAtas(maks) {
      if (maks <= 0) return 100000;
      const mentah = (maks * 1.22) / 5;
      const pangkat = Math.pow(10, Math.floor(Math.log10(mentah)));
      const norm = mentah / pangkat;
      const k = norm <= 1 ? 1 : norm <= 2 ? 2 : norm <= 2.5 ? 2.5 : norm <= 4 ? 4 : norm <= 5 ? 5 : norm <= 8 ? 8 : 10;
      return Math.round(k * pangkat * 5);
    }

    function fmtSingkat(v) {
      if (v >= 1000000) return String(Math.round(v / 100000) / 10).replace('.', ',') + 'jt';
      if (v >= 1000) return Math.round(v / 1000) + 'rb';
      return String(v);
    }

    function fmtRp(v) {
      return 'Rp' + Number(v || 0).toLocaleString('id-ID');
    }

    // Interpolasi kubik monoton (Fritsch-Carlson) agar kurva mulus dan tidak pernah turun di bawah 0
    function buatPathKurva(pts) {
      if (!pts.length) return '';
      if (pts.length === 1) return `M ${pts[0].x} ${pts[0].y}`;
      const n = pts.length;
      const d = [];
      const m = new Array(n).fill(0);
      for (let i = 0; i < n - 1; i++) {
        const dx = pts[i + 1].x - pts[i].x;
        d.push(dx ? (pts[i + 1].y - pts[i].y) / dx : 0);
      }
      m[0] = d[0];
      m[n - 1] = d[n - 2];
      for (let i = 1; i < n - 1; i++) {
        m[i] = d[i - 1] * d[i] <= 0 ? 0 : (d[i - 1] + d[i]) / 2;
      }
      for (let i = 0; i < n - 1; i++) {
        if (d[i] === 0) {
          m[i] = 0;
          m[i + 1] = 0;
        } else {
          const a = m[i] / d[i];
          const b = m[i + 1] / d[i];
          const h = Math.hypot(a, b);
          if (h > 3) {
            const t = 3 / h;
            m[i] = t * a * d[i];
            m[i + 1] = t * b * d[i];
          }
        }
      }
      let path = `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;
      for (let i = 0; i < n - 1; i++) {
        const dx = (pts[i + 1].x - pts[i].x) / 3;
        const c1x = pts[i].x + dx;
        const c1y = Math.min(H, Math.max(0, pts[i].y + m[i] * dx));
        const c2x = pts[i + 1].x - dx;
        const c2y = Math.min(H, Math.max(0, pts[i + 1].y - m[i + 1] * dx));
        path += ` C ${c1x.toFixed(1)} ${c1y.toFixed(1)}, ${c2x.toFixed(1)} ${c2y.toFixed(1)}, ${pts[i + 1].x.toFixed(1)} ${pts[i + 1].y.toFixed(1)}`;
      }
      return path;
    }

    let jalan = 0;
    const seriAkumulasi = data.map((item) => {
      jalan += item.total;
      return { ...item, akumulasi: jalan };
    });
    const yMaxAkumulasi = batasAtas(jalan);

    return {
      mode: 'area',
      period,
      data,
      seriAkumulasi,
      idxMax,
      aktifIdx: idxMax,
      kalenderIdx: idxMax,
      rataPeriode,
      lebarKecil: window.innerWidth < 520,
      W, H,

      init() {
        window.addEventListener('resize', () => {
          this.lebarKecil = window.innerWidth < 520;
        });
      },

      fmtRp,
      fmtSingkat,

      labelJudulTitik(p) {
        if (!p) return '';
        return p.hari ? `${p.hari}, ${p.label}` : p.label;
      },
      yMaxAktif() {
        return this.mode === 'akumulasi' ? yMaxAkumulasi : yMaxHarian;
      },
      ticksY() {
        const maks = this.yMaxAktif();
        return [5, 4, 3, 2, 1, 0].map((k) => {
          const nilai = Math.round((maks * k) / 5);
          return { nilai, label: fmtSingkat(nilai), persenAtas: ((5 - k) / 5) * 100 };
        });
      },
      titik() {
        const maks = Math.max(1, this.yMaxAktif());
        const src = this.mode === 'akumulasi' ? this.seriAkumulasi : this.data;
        const n = src.length;
        return src.map((d, i) => {
          const nilai = this.mode === 'akumulasi' ? d.akumulasi : d.total;
          const persenX = n > 1 ? (i / (n - 1)) * 100 : 50;
          const persenY = 100 - (nilai / maks) * 100;
          const x = (persenX / 100) * W;
          const y = (persenY / 100) * H;
          return { ...d, i, nilai, persenX, persenY, x, y };
        });
      },
      garisPath() {
        return buatPathKurva(this.titik());
      },
      areaPath() {
        const pts = this.titik();
        if (!pts.length) return '';
        return `${buatPathKurva(pts)} L ${pts[pts.length - 1].x.toFixed(1)} ${H} L ${pts[0].x.toFixed(1)} ${H} Z`;
      },
      persenYRata() {
        const maks = Math.max(1, yMaxHarian);
        return Math.max(4, Math.min(96, 100 - (rataPeriode / maks) * 100));
      },
      labelX() {
        const pts = this.titik();
        const n = pts.length;
        if (this.lebarKecil) {
          const langkah = n <= 7 ? 2 : (n === 24 ? 6 : 7);
          const jarakMinAkhir = Math.max(2, Math.ceil(langkah / 2));
          return pts.filter((p) => (p.i % langkah === 0 && (n - 1 - p.i) >= jarakMinAkhir) || p.i === n - 1);
        }
        if (n <= 7) return pts;
        const langkah = n === 24 ? 4 : 5;
        const jarakMinAkhir = Math.max(2, Math.ceil(langkah / 2));
        return pts.filter((p) => (p.i % langkah === 0 && (n - 1 - p.i) >= jarakMinAkhir) || p.i === n - 1);
      },
      titikAktif() {
        const pts = this.titik();
        if (this.aktifIdx === null || !pts[this.aktifIdx]) return null;
        return pts[this.aktifIdx];
      },
      geserKursor(e) {
        const rect = e.currentTarget.getBoundingClientRect();
        if (!rect.width || !this.data.length) return;
        const rasio = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
        this.aktifIdx = Math.round(rasio * (this.data.length - 1));
      },
      keluarKursor() {
        this.aktifIdx = this.mode === 'akumulasi' ? this.data.length - 1 : this.idxMax;
      },
      gayaTooltip() {
        const p = this.titikAktif();
        if (!p) return 'display:none';
        const batasTepi = this.lebarKecil ? 32 : 20;
        if (p.persenX < batasTepi) {
          return `left:0%; top:${p.persenY.toFixed(2)}%; transform:translate(0, calc(-100% - 12px));`;
        }
        if (p.persenX > 100 - batasTepi) {
          return `left:100%; top:${p.persenY.toFixed(2)}%; transform:translate(-100%, calc(-100% - 12px));`;
        }
        return `left:${p.persenX.toFixed(2)}%; top:${p.persenY.toFixed(2)}%; transform:translate(-50%, calc(-100% - 12px));`;
      },
      kelasIntensitas(total) {
        if (!total) return 'bg-gray-50 border-gray-200 text-gray-500';
        const maks = Math.max(1, this.idxMax !== null ? this.data[this.idxMax].total : 1);
        const rasio = total / maks;
        if (rasio >= 0.75) return 'bg-primary border-primary text-white';
        if (rasio >= 0.4) return 'bg-green-200 border-green-300 text-ink';
        return 'bg-primary-soft border-green-200 text-ink';
      },
    };
  }
</script>

<div class="max-w-7xl mx-auto px-4 lg:px-6 py-3.5 sm:py-4 space-y-3.5">
  {{-- Header, Tab & Filter Periode --}}
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
    <div class="flex items-center justify-between lg:justify-start gap-3 flex-wrap">
      <div>
        <h1 class="text-lg sm:text-xl font-bold text-ink">Dashboard Laporan</h1>
        <p class="text-xs sm:text-sm text-gray-600">
          {{ $tab === 'kasir' ? 'Pantau omzet, setoran tunai vs QRIS, dan aktivitas tiap kasir.' : 'Ringkasan omzet, metode pembayaran, produk terlaris, stok, dan loyalitas.' }}
        </p>
      </div>
    </div>

    <div class="flex gap-2 flex-wrap items-center">
      @foreach(['harian'=>'Hari Ini','mingguan'=>'7 Hari','bulanan'=>'30 Hari'] as $k=>$l)
        <a href="{{ route('admin.laporan', array_filter(['period' => $k, 'tab' => $tab === 'kasir' ? 'kasir' : null])) }}"
          class="px-3.5 min-h-11 inline-flex items-center justify-center rounded-xl text-xs sm:text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $period===$k
            ? 'bg-primary text-white'
            : 'bg-white border border-gray-300 text-ink hover:bg-gray-50' }}">
          {{ $l }}
        </a>
      @endforeach
      <a href="{{ route('admin.laporan.export', ['period'=>$period]) }}"
        class="px-3.5 min-h-11 inline-flex items-center justify-center rounded-xl text-xs sm:text-sm font-semibold bg-white border border-gray-300 text-ink hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
        Unduh CSV
      </a>
    </div>
  </div>

  {{-- Sub-tab Laporan: Ringkasan Kedai | Kinerja Kasir --}}
  <div class="flex items-center justify-between gap-3 flex-wrap">
    <div class="inline-flex gap-2" role="tablist" aria-label="Bagian laporan">
      <a href="{{ route('admin.laporan', ['period' => $period]) }}"
        role="tab" aria-selected="{{ $tab === 'ringkasan' ? 'true' : 'false' }}"
        class="min-h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $tab === 'ringkasan'
          ? 'bg-primary text-white'
          : 'bg-white border border-gray-200 text-ink hover:bg-gray-50' }}">
        Ringkasan Kedai
      </a>
      <a href="{{ route('admin.laporan', ['period' => $period, 'tab' => 'kasir']) }}"
        role="tab" aria-selected="{{ $tab === 'kasir' ? 'true' : 'false' }}"
        class="min-h-11 px-4 inline-flex items-center gap-2 rounded-xl text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $tab === 'kasir'
          ? 'bg-primary text-white'
          : 'bg-white border border-gray-200 text-ink hover:bg-gray-50' }}">
        <span>Kinerja Kasir</span>
        <span class="text-xs px-1.5 py-0.5 rounded-md tabular-nums {{ $tab === 'kasir' ? 'bg-white/20 text-white' : 'bg-primary-soft text-primary' }}">
          {{ $kinerja_kasir->count() }}
        </span>
      </a>
    </div>

    @if($tab === 'ringkasan')
      <p class="flex-1 min-w-[260px] px-3.5 py-2 bg-primary-soft border border-green-200 text-ink text-xs sm:text-sm rounded-xl">
        {{ $ringkasan }}
      </p>
    @endif
  </div>

  @if($tab === 'kasir')
    {{-- ===== TAB 2: KINERJA KASIR ===== --}}
    <section aria-label="Ringkasan setoran dan aktivitas kasir" class="grid grid-cols-2 xl:grid-cols-4 gap-3 items-stretch">
      <div class="bg-primary text-white rounded-2xl shadow-xs px-4 py-3 flex flex-col justify-between gap-1.5">
        <div class="flex items-center justify-between gap-2">
          <p class="text-xs font-medium text-green-100">Total Setoran Tunai</p>
          <span class="bg-aksen text-ink text-[11px] font-bold px-2 py-0.5 rounded-md whitespace-nowrap">Laci Kas</span>
        </div>
        <p class="text-xl sm:text-2xl font-bold tabular-nums leading-tight">Rp{{ number_format($totalTunaiKasir, 0, ',', '.') }}</p>
      </div>

      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs px-4 py-3 flex flex-col justify-between gap-1.5">
        <p class="text-xs font-medium text-gray-600">Total Pembayaran QRIS</p>
        <p class="text-xl sm:text-2xl font-bold text-ink tabular-nums leading-tight">Rp{{ number_format($totalQrisKasir, 0, ',', '.') }}</p>
      </div>

      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs px-4 py-3 flex flex-col justify-between gap-1.5">
        <p class="text-xs font-medium text-gray-600">Kasir Bertransaksi</p>
        <p class="text-xl sm:text-2xl font-bold text-ink tabular-nums leading-tight">
          {{ $kasirAktifTrx }} <span class="text-sm font-medium text-gray-500">/ {{ $kinerja_kasir->count() }} akun</span>
        </p>
      </div>

      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs px-4 py-3 flex flex-col justify-between gap-1.5">
        <p class="text-xs font-medium text-gray-600">Transaksi Batal</p>
        <p class="text-xl sm:text-2xl font-bold tabular-nums leading-tight {{ $totalBatalKasir > 0 ? 'text-bahaya' : 'text-ink' }}">
          {{ number_format($totalBatalKasir, 0, ',', '.') }} trx
        </p>
      </div>
    </section>

    <section aria-label="Perbandingan kinerja tiap kasir" class="bg-white border border-gray-200 rounded-2xl shadow-xs overflow-hidden">
      <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between flex-wrap gap-2">
        <div>
          <h2 class="font-bold text-ink text-base">Rekap Per Kasir ({{ $chart_rentang }})</h2>
          <p class="text-xs text-gray-600 mt-0.5">Gunakan kolom Tunai untuk mencocokkan setoran uang laci, lalu klik Lihat Transaksi untuk rincian nota.</p>
        </div>
      </div>

      @if($kinerja_kasir->isEmpty())
        <p class="text-sm text-gray-600 text-center py-12">Belum ada akun kasir terdaftar.</p>
      @else
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-gray-100 bg-gray-50/70">
                <th class="text-left px-5 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Kasir</th>
                <th class="text-right px-3 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Trx Lunas</th>
                <th class="text-right px-3 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Tunai (Laci)</th>
                <th class="text-right px-3 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap hidden sm:table-cell">QRIS</th>
                <th class="text-right px-3 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Total Omzet</th>
                <th class="text-right px-3 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap hidden md:table-cell">Rata-rata</th>
                <th class="text-center px-3 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap hidden lg:table-cell">Member / Batal</th>
                <th class="text-center px-4 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              @foreach($kinerja_kasir as $k)
                <tr class="hover:bg-primary-soft/40 transition">
                  <td class="px-5 py-3.5">
                    <div class="flex items-center gap-3">
                      <span class="w-9 h-9 rounded-full bg-primary-soft border border-green-200 text-primary font-bold text-xs flex items-center justify-center shrink-0" aria-hidden="true">
                        {{ strtoupper(substr($k['nama'], 0, 1)) }}
                      </span>
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                          <p class="font-bold text-ink truncate">{{ $k['nama'] }}</p>
                          @if($k['peran'] === 'admin')
                            <span class="bg-gray-100 text-gray-700 text-[11px] font-semibold px-2 py-0.5 rounded-md">Admin</span>
                          @endif
                          @if(! $k['aktif'])
                            <span class="bg-red-50 text-bahaya border border-red-200 text-[11px] font-semibold px-2 py-0.5 rounded-md">Nonaktif</span>
                          @endif
                        </div>
                        <p class="text-xs text-gray-600 tabular-nums mt-0.5">
                          @if($k['waktu_pertama'])
                            {{ $period === 'harian' ? 'Aktif '.$k['waktu_pertama'].' - '.$k['waktu_terakhir'] : '@'.$k['username'] }}
                          @else
                            Belum ada transaksi
                          @endif
                        </p>
                      </div>
                    </div>
                  </td>
                  <td class="px-3 py-3.5 text-right tabular-nums whitespace-nowrap">
                    <p class="font-bold text-ink">{{ number_format($k['jumlah_lunas'], 0, ',', '.') }} trx</p>
                    <p class="text-xs text-gray-600">{{ number_format($k['item'], 0, ',', '.') }} item</p>
                  </td>
                  <td class="px-3 py-3.5 text-right font-bold text-primary tabular-nums whitespace-nowrap">
                    Rp{{ number_format($k['tunai'], 0, ',', '.') }}
                  </td>
                  <td class="px-3 py-3.5 text-right text-ink tabular-nums whitespace-nowrap hidden sm:table-cell">
                    Rp{{ number_format($k['qris'], 0, ',', '.') }}
                  </td>
                  <td class="px-3 py-3.5 text-right font-bold text-ink tabular-nums whitespace-nowrap">
                    Rp{{ number_format($k['omzet'], 0, ',', '.') }}
                  </td>
                  <td class="px-3 py-3.5 text-right text-gray-700 tabular-nums whitespace-nowrap hidden md:table-cell">
                    Rp{{ number_format($k['rata'], 0, ',', '.') }}
                  </td>
                  <td class="px-3 py-3.5 text-center whitespace-nowrap hidden lg:table-cell tabular-nums">
                    <span class="inline-flex items-center bg-primary-soft text-primary text-xs font-semibold px-2 py-0.5 rounded-md">
                      {{ $k['trx_member'] }} member
                    </span>
                    @if($k['jumlah_batal'] > 0)
                      <span class="inline-flex items-center bg-red-50 text-bahaya border border-red-200 text-xs font-semibold px-2 py-0.5 rounded-md ml-1">
                        {{ $k['jumlah_batal'] }} batal
                      </span>
                    @else
                      <span class="text-xs text-gray-500 ml-1">0 batal</span>
                    @endif
                  </td>
                  <td class="px-4 py-3.5 text-center whitespace-nowrap">
                    <a href="{{ route('admin.transaksi', ['kasir_id' => $k['id'], 'tanggal_dari' => $rentang_tanggal_filter['dari'], 'tanggal_sampai' => $rentang_tanggal_filter['sampai']]) }}"
                      class="min-h-11 px-3.5 inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-primary-soft hover:border-green-300 text-xs font-semibold text-ink transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                      Lihat Transaksi
                    </a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>
  @else
    {{-- ===== TAB 1: RINGKASAN KEDAI ===== --}}
    {{-- 4 Kartu KPI (kompak agar grafik tampil penuh dalam 1 layar) --}}
    <section aria-label="Ringkasan KPI" class="grid grid-cols-2 xl:grid-cols-4 gap-3 items-stretch">
      <div class="bg-primary text-white rounded-2xl shadow-xs px-4 py-3 h-full flex flex-col justify-between gap-1.5">
        <div class="flex items-center justify-between gap-2">
          <p class="text-xs font-medium text-green-100">Omzet</p>
          <span class="inline-block bg-aksen text-ink text-[11px] font-bold px-2 py-0.5 rounded-md whitespace-nowrap">{{ $banding['omzet']['teks'] }}</span>
        </div>
        <p class="text-xl sm:text-2xl font-bold tabular-nums leading-tight">Rp{{ number_format($kpi['omzet'], 0, ',', '.') }}</p>
      </div>

      @foreach([
        ['label'=>'Transaksi','value'=>number_format($kpi['jumlah'], 0, ',', '.'),'banding'=>$banding['jumlah']],
        ['label'=>'Item terjual','value'=>number_format($kpi['item'], 0, ',', '.'),'banding'=>$banding['item']],
        ['label'=>'Rata-rata','value'=>'Rp'.number_format($kpi['rata'], 0, ',', '.'),'banding'=>$banding['rata']],
      ] as $k)
        <div class="bg-white border border-gray-200 rounded-2xl shadow-xs px-4 py-3 h-full flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-medium text-gray-600">{{ $k['label'] }}</p>
            <span class="inline-block text-[11px] font-semibold px-2 py-0.5 rounded-md whitespace-nowrap {{ $warnaBanding[$k['banding']['arah']] }}">{{ $k['banding']['teks'] }}</span>
          </div>
          <p class="text-xl sm:text-2xl font-bold text-ink tabular-nums leading-tight">{{ $k['value'] }}</p>
        </div>
      @endforeach
    </section>

    {{-- Grafik Omzet (Seragam untuk Hari Ini, 7 Hari, & 30 Hari) + Metode Bayar & Jam Ramai --}}
    <section aria-label="Grafik dan analitik transaksi" class="grid grid-cols-1 xl:grid-cols-12 gap-3.5 items-stretch">
      <div
        class="xl:col-span-8 bg-white border border-gray-200 rounded-2xl shadow-xs p-4 sm:p-5 flex flex-col"
        x-data="grafikOmzet(@js($chart->values()), {{ $chart_y_max }}, {{ $chart_idx_max === null ? 'null' : $chart_idx_max }}, {{ $chart_rata }}, '{{ $period }}')"
      >
        {{-- Header Grafik --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-gray-100">
          <div>
            <h2 class="font-bold text-ink text-base">{{ $judul_chart }}</h2>
            <p class="text-xs text-gray-600 mt-0.5 flex items-center flex-wrap gap-x-1.5 gap-y-0.5 tabular-nums">
              <span>{{ $chart_rentang }}</span>
              <span aria-hidden="true">·</span>
              <span>Total Omzet: <strong class="text-ink">Rp{{ number_format($kpi['omzet'], 0, ',', '.') }}</strong></span>
              <span aria-hidden="true">·</span>
              <span class="font-semibold {{ $banding['omzet']['arah'] === 'turun' ? 'text-bahaya' : 'text-primary' }}">
                {{ $banding['omzet']['teks'] }} {{ $labelPembanding }}
              </span>
            </p>
          </div>

          {{-- Mode Switcher Fungsional --}}
          <div class="inline-flex p-0.5 rounded-xl border border-gray-200 bg-gray-50 self-start" role="group" aria-label="Tampilan grafik omzet">
            <button
              type="button"
              @click="mode = 'area'; aktifIdx = idxMax"
              :aria-pressed="(mode === 'area').toString()"
              :class="mode === 'area' ? 'bg-primary text-white shadow-xs' : 'text-gray-700 hover:text-ink'"
              class="min-h-11 px-3 rounded-lg inline-flex items-center gap-1.5 text-xs font-semibold motion-safe:active:scale-[0.98] transition whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            >
              <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 17l5-6 4 3 7-8"/>
              </svg>
              <span>Area Chart</span>
            </button>

            @if($period !== 'harian')
              <button
                type="button"
                @click="mode = 'kalender'"
                :aria-pressed="(mode === 'kalender').toString()"
                :class="mode === 'kalender' ? 'bg-primary text-white shadow-xs' : 'text-gray-700 hover:text-ink'"
                class="min-h-11 px-3 rounded-lg inline-flex items-center gap-1.5 text-xs font-semibold motion-safe:active:scale-[0.98] transition whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
              >
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>Kalender</span>
              </button>
            @endif

            <button
              type="button"
              @click="mode = 'akumulasi'; aktifIdx = data.length - 1"
              :aria-pressed="(mode === 'akumulasi').toString()"
              :class="mode === 'akumulasi' ? 'bg-primary text-white shadow-xs' : 'text-gray-700 hover:text-ink'"
              class="min-h-11 px-3 rounded-lg inline-flex items-center gap-1.5 text-xs font-semibold motion-safe:active:scale-[0.98] transition whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            >
              <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 18l5-4 4-2 7-6"/>
              </svg>
              <span>Akumulasi</span>
            </button>
          </div>
        </div>

        {{-- Badge Ringkasan Tertinggi & Rata-rata --}}
        <div class="flex items-center justify-end gap-2 flex-wrap mt-3 mb-1">
          @if($chart_idx_max !== null)
            <span class="inline-flex items-center gap-1.5 bg-amber-400/20 border border-amber-400/50 text-ink text-xs font-bold px-2.5 py-1 rounded-lg tabular-nums">
              <span class="w-2 h-2 rounded-full bg-aksen shrink-0" aria-hidden="true"></span>
              Tertinggi: Rp{{ number_format($chart_max, 0, ',', '.') }}
            </span>
          @endif
          <span class="inline-flex items-center gap-1.5 bg-primary-soft border border-green-200 text-primary text-xs font-bold px-2.5 py-1 rounded-lg tabular-nums">
            Rata-rata: Rp{{ number_format($chart_rata, 0, ',', '.') }}{{ $satuanRata }}
          </span>
        </div>

        {{-- Mode Area Chart & Akumulasi --}}
        <div
          x-show="mode === 'area' || mode === 'akumulasi'"
          x-transition:enter="transition ease-out duration-180"
          x-transition:enter-start="opacity-0"
          x-transition:enter-end="opacity-100"
          class="w-full pt-9 pb-1 overflow-hidden"
        >
          <div class="flex gap-2.5 pr-1">
            {{-- Sumbu Y (HTML) --}}
            <div class="relative w-11 h-48 shrink-0 text-[11px] text-gray-500 tabular-nums select-none">
              <template x-for="t in ticksY()" :key="t.nilai">
                <span
                  class="absolute right-0 -translate-y-1/2 leading-none"
                  :style="`top:${t.persenAtas}%`"
                  x-text="t.label"
                ></span>
              </template>
            </div>

            {{-- Area Plot Interaktif + Sumbu X --}}
            <div class="flex-1 min-w-0">
              <div
                class="relative h-48 select-none cursor-crosshair"
                @mousemove="geserKursor($event)"
                @mouseleave="keluarKursor()"
              >
                {{-- Garis Grid Horizontal --}}
                <template x-for="t in ticksY()" :key="'g-'+t.nilai">
                  <div
                    class="absolute inset-x-0 pointer-events-none"
                    :class="t.nilai === 0 ? 'border-t border-gray-300' : 'border-t border-gray-100'"
                    :style="`top:${t.persenAtas}%`"
                  ></div>
                </template>

                {{-- Garis Putus-putus Rata-rata --}}
                <template x-if="mode === 'area' && rataPeriode > 0">
                  <div
                    class="absolute inset-x-0 border-t border-dashed border-green-300 pointer-events-none z-10"
                    :style="`top:${persenYRata()}%`"
                  >
                    <span
                      class="inline-block -translate-y-[calc(100%+4px)] ml-1.5 px-2 py-0.5 rounded-md bg-primary-soft border border-green-200 text-green-800 text-[11px] font-semibold tabular-nums"
                      x-text="`{{ $labelRataGaris }}: ${fmtRp(rataPeriode)}`"
                    ></span>
                  </div>
                </template>

                {{-- Garis Panduan Vertikal saat Hover --}}
                <template x-if="titikAktif()">
                  <div
                    class="absolute inset-y-0 w-px border-l border-dashed border-primary/40 pointer-events-none z-10 transition-all duration-75"
                    :style="`left:${titikAktif().persenX}%`"
                  ></div>
                </template>

                {{-- Kurva SVG Mulus + Area Gradasi (viewBox statis agar tidak diubah lowercase oleh HTML/Alpine) --}}
                <div class="absolute inset-0 overflow-hidden pointer-events-none">
                  <svg
                    viewBox="0 0 720 196"
                    preserveAspectRatio="none"
                    class="w-full h-full block"
                    role="img"
                    aria-label="{{ $judul_chart }}"
                  >
                    <defs>
                      <linearGradient id="omzetAreaGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#2E6B41" stop-opacity="0.28"/>
                        <stop offset="100%" stop-color="#2E6B41" stop-opacity="0.02"/>
                      </linearGradient>
                    </defs>
                    <path :d="areaPath()" fill="url(#omzetAreaGrad)"/>
                    <path :d="garisPath()" fill="none" stroke="#2E6B41" stroke-width="2.4" vector-effect="non-scaling-stroke" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </div>

                {{-- Titik Data Interaktif --}}
                <template x-for="p in titik()" :key="'dot-'+p.i">
                  <button
                    type="button"
                    @mouseenter="aktifIdx = p.i"
                    @focus="aktifIdx = p.i"
                    @click="aktifIdx = p.i"
                    :aria-label="`${labelJudulTitik(p)}: ${fmtRp(p.nilai)}, ${p.jumlah} transaksi`"
                    :style="`left:${p.persenX}%; top:${p.persenY}%;`"
                    class="absolute -translate-x-1/2 -translate-y-1/2 z-20 rounded-full transition-transform duration-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    :class="aktifIdx === p.i
                      ? 'w-3.5 h-3.5 bg-primary ring-4 ring-primary/20 border-2 border-white scale-110'
                      : 'w-2 h-2 bg-green-700 border border-white hover:scale-125'"
                  ></button>
                </template>

                {{-- Tooltip Mengambang (terklem rapi dalam batas area plot) --}}
                <template x-if="titikAktif()">
                  <div
                    :style="gayaTooltip()"
                    class="absolute z-30 pointer-events-none transition-all duration-100 max-w-full"
                  >
                    <div class="bg-ink text-white text-[11px] sm:text-xs font-semibold px-2.5 sm:px-3 py-1.5 rounded-lg shadow-md whitespace-nowrap tabular-nums">
                      <span x-text="`${labelJudulTitik(titikAktif())} · ${fmtRp(titikAktif().nilai)}`"></span>
                      <span x-show="mode === 'area' && titikAktif().jumlah > 0" class="text-green-200 font-normal" x-text="` (${titikAktif().jumlah} trx)`"></span>
                      <span x-show="mode === 'area' && titikAktif().i === idxMax && idxMax !== null" class="text-aksen"> · Tertinggi</span>
                      <span x-show="mode === 'akumulasi'" class="text-green-200 font-normal"> · Akumulasi</span>
                    </div>
                  </div>
                </template>
              </div>

              {{-- Label Tanggal / Jam Sumbu X --}}
              <div class="relative h-5 mt-2 text-[11px] text-gray-500 tabular-nums select-none">
                <template x-for="(lx, idx) in labelX()" :key="'x-'+lx.i">
                  <span
                    class="absolute top-0 whitespace-nowrap"
                    :class="idx === 0 ? 'translate-x-0' : (idx === labelX().length - 1 ? '-translate-x-full' : '-translate-x-1/2')"
                    :style="`left:${lx.persenX}%`"
                    x-text="lx.label"
                  ></span>
                </template>
              </div>
            </div>
          </div>
        </div>

        {{-- Mode Kalender (7 Hari & 30 Hari) --}}
        @if($period !== 'harian')
          <div
            x-show="mode === 'kalender'"
            x-cloak
            x-transition:enter="transition ease-out duration-180"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            class="my-2 space-y-2.5"
          >
            <div class="grid gap-1.5 {{ $period === 'mingguan' ? 'grid-cols-2 sm:grid-cols-7' : 'grid-cols-5 sm:grid-cols-6 md:grid-cols-10' }}">
              <template x-for="(d, idx) in data" :key="idx">
                <button
                  type="button"
                  @click="kalenderIdx = idx"
                  :class="[kelasIntensitas(d.total), kalenderIdx === idx ? 'ring-2 ring-offset-1 ring-ink' : '']"
                  class="min-h-12 p-1.5 rounded-xl border text-left motion-safe:active:scale-95 transition flex flex-col justify-between focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                >
                  <span class="text-[11px] font-semibold tabular-nums opacity-85" x-text="d.label"></span>
                  <span class="text-xs font-bold tabular-nums truncate" x-text="d.total > 0 ? fmtSingkat(d.total) : '0'"></span>
                </button>
              </template>
            </div>
            <template x-if="kalenderIdx !== null && data[kalenderIdx]">
              <div class="px-3.5 py-2 rounded-xl bg-primary-soft border border-green-200 text-xs text-ink flex items-center justify-between flex-wrap gap-2 tabular-nums">
                <span class="font-bold" x-text="labelJudulTitik(data[kalenderIdx])"></span>
                <span>
                  Omzet: <strong x-text="fmtRp(data[kalenderIdx].total)"></strong>
                  · <strong x-text="`${data[kalenderIdx].jumlah} pesanan`"></strong>
                </span>
              </div>
            </template>
          </div>
        @endif

        {{-- Footer Statistik Asli --}}
        <div class="mt-auto pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-gray-600 tabular-nums">
          <p class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-primary shrink-0" aria-hidden="true"></span>
            <span class="text-ink font-medium">{{ $chart_catatan }}</span>
          </p>
          <p class="flex items-center gap-2 flex-wrap">
            <span>{{ $labelAktif }}: <strong class="text-ink">{{ $chart_hari_aktif }} {{ $satuanAktif }}</strong></span>
            <span aria-hidden="true">·</span>
            <span>Transaksi: <strong class="text-ink">{{ number_format($kpi['jumlah'], 0, ',', '.') }} pesanan</strong></span>
          </p>
        </div>
      </div>

      {{-- Kolom Kanan: Metode Bayar + Jam Ramai --}}
      <div class="xl:col-span-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-1 gap-3.5">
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
            x-transition:enter="transition ease-out duration-120"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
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
            @php
              $jumlahJam = $jam->count();
              $langkahJam = $jumlahJam > 14 ? 3 : ($jumlahJam > 8 ? 2 : 1);
            @endphp
            <div class="flex items-end gap-0.5 sm:gap-1 h-20 overflow-hidden">
              @foreach($jam as $j)
                <div class="flex-1 min-w-0 h-full flex items-end">
                  <div class="w-full rounded-t-md {{ $j['label'] === sprintf('%02d', $jam_tersibuk) ? 'bg-primary' : 'bg-green-200' }} hover:brightness-90 cursor-pointer transition"
                    style="height: {{ max(4, round($j['jumlah'] / max(1, $jam_max) * 100)) }}%"
                    tabindex="0" data-tip="{{ $j['tooltip'] }}" aria-label="{{ $j['tooltip'] }}"
                    @mouseenter="tampilkan($event)" @mouseleave="sembunyikan()"
                    @focus="tampilkan($event)" @blur="sembunyikan()"
                    @click="tampilkan($event)"></div>
                </div>
              @endforeach
            </div>
            <div class="flex gap-0.5 sm:gap-1 mt-2 text-[10px] sm:text-[11px] text-gray-500 tabular-nums overflow-hidden">
              @foreach($jam as $j)
                @php
                  $tampilLabelJam = $langkahJam === 1
                    || $loop->first
                    || $loop->last
                    || ($loop->index % $langkahJam === 0 && ($jumlahJam - 1 - $loop->index) >= $langkahJam);
                @endphp
                <span class="flex-1 min-w-0 text-center leading-none whitespace-nowrap">{{ $tampilLabelJam ? $j['label'] : '' }}</span>
              @endforeach
            </div>
          @endif

          <div x-ref="tip" x-show="terbuka" x-cloak :style="gaya"
            x-transition:enter="transition ease-out duration-120"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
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
    <section aria-label="Detail operasional dan loyalitas" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5 items-stretch">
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
          x-transition:enter="transition ease-out duration-120"
          x-transition:enter-start="opacity-0 scale-95"
          x-transition:enter-end="opacity-100 scale-100"
          x-transition:leave="transition ease-in duration-100"
          x-transition:leave-start="opacity-100 scale-100"
          x-transition:leave-end="opacity-0 scale-95"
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
            <span class="bg-aksen/25 border border-amber-400/60 text-ink text-xs font-semibold px-2.5 py-0.5 rounded-md whitespace-nowrap tabular-nums">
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
              <dt class="text-gray-600">Poin ditukar periode</dt>
              <dd class="font-bold text-bahaya tabular-nums">
                -{{ number_format($member_poin_keluar, 0, ',', '.') }} poin
                @if ($member_diskon_poin > 0)
                  <span class="text-xs font-medium text-gray-600">(Rp{{ number_format($member_diskon_poin, 0, ',', '.') }})</span>
                @endif
              </dd>
            </div>
            <div class="flex items-center justify-between gap-2">
              <dt class="text-gray-600">Total member aktif</dt>
              <dd class="font-bold text-ink tabular-nums">{{ number_format($member_aktif_total, 0, ',', '.') }} member</dd>
            </div>
          </dl>
        </div>
      </div>
    </section>
  @endif
</div>
@endsection
