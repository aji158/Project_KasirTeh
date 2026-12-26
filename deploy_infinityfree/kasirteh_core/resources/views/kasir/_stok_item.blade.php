@php
  $habis = $b->stok <= 0;
  $menipis = !$habis && $b->stok <= $b->stok_minimum;
  $stokFmt = rtrim(rtrim(number_format($b->stok, 2, ',', '.'), '0'), ',');
  $minFmt = rtrim(rtrim(number_format($b->stok_minimum, 2, ',', '.'), '0'), ',');
@endphp
<div class="bg-white border rounded-2xl shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 {{ $habis ? 'border-red-300' : ($menipis ? 'border-amber-400' : 'border-green-200/80') }}">
  <div class="flex items-center gap-3.5 min-w-0 flex-1">
    <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 {{ $habis ? 'bg-red-50 border border-red-200' : ($menipis ? 'bg-amber-50 border border-amber-400/60' : 'bg-primary-soft border border-green-200') }}" aria-hidden="true">
      <svg class="w-6 h-6 {{ $habis ? 'text-bahaya' : ($menipis ? 'text-ink' : 'text-primary') }}" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
      </svg>
    </div>

    <div class="min-w-0 flex-1">
      <div class="flex items-center gap-2 flex-wrap">
        <p class="font-bold text-ink text-sm leading-tight truncate">{{ $b->nama }}</p>
        @if($habis)
          <span class="bg-red-50 text-bahaya border border-red-200 text-xs font-semibold px-2.5 py-0.5 rounded-md shrink-0">Habis</span>
        @elseif($menipis)
          <span class="bg-aksen/25 text-ink border border-amber-400/70 text-xs font-semibold px-2.5 py-0.5 rounded-md shrink-0">Menipis</span>
        @else
          <span class="bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-0.5 rounded-md shrink-0">Aman</span>
        @endif
      </div>
      <p class="text-xs text-gray-600 mt-1 tabular-nums">
        Sisa <strong class="{{ $habis ? 'text-bahaya' : 'text-ink' }}">{{ $stokFmt }} {{ $b->satuan }}</strong>
        · Minimum {{ $minFmt }} {{ $b->satuan }}
      </p>
    </div>
  </div>

  <div class="flex items-center justify-end gap-2 shrink-0">
    <button type="button"
      @click="buka({{ $b->id }}, @js($b->nama), {{ (float)$b->stok }}, @js($b->satuan)); aksi='kurangi'"
      aria-label="Kurangi stok {{ $b->nama }}"
      class="w-11 h-11 rounded-xl border border-gray-300 bg-white text-ink flex items-center justify-center hover:bg-gray-50 hover:border-gray-400 transition text-lg font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">−</button>
    <button type="button"
      @click="buka({{ $b->id }}, @js($b->nama), {{ (float)$b->stok }}, @js($b->satuan))"
      aria-label="Tambah stok {{ $b->nama }}"
      class="w-11 h-11 rounded-xl bg-primary text-white flex items-center justify-center hover:bg-primary-hover transition text-lg font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">+</button>
  </div>
</div>
