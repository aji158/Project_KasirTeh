@php $menipis = $b->stok <= $b->stok_minimum; @endphp
<div class="bg-white rounded-2xl shadow-sm flex items-center gap-4 px-4 py-3.5">
  <div class="w-11 h-11 rounded-xl bg-green-50 flex items-center justify-center shrink-0">
    <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
    </svg>
  </div>

  <div class="flex-1 min-w-0">
    <p class="font-semibold text-gray-800 text-sm">{{ $b->nama }}</p>
    <p class="text-xs text-gray-400 mt-0.5">
      {{ rtrim(rtrim(number_format($b->stok, 2, ',', '.'), '0'), ',') }} {{ $b->satuan }}
      · Min {{ rtrim(rtrim(number_format($b->stok_minimum, 2, ',', '.'), '0'), ',') }} {{ $b->satuan }}
    </p>
  </div>

  @if($menipis)
    <span class="bg-amber-100 text-amber-600 text-xs font-semibold px-3 py-1 rounded-full shrink-0">Menipis</span>
  @else
    <span class="bg-green-100 text-green-700 text-xs font-semibold px-3 py-1 rounded-full shrink-0">Aman</span>
  @endif

  <div class="flex gap-1.5 shrink-0">
    <button @click="buka({{ $b->id }}, '{{ addslashes($b->nama) }}', {{ (float)$b->stok }}, '{{ $b->satuan }}'); aksi='kurangi'"
      class="w-9 h-9 rounded-xl border border-gray-200 text-gray-500 flex items-center justify-center hover:bg-gray-50 hover:border-gray-300 transition text-lg font-bold">−</button>
    <button @click="buka({{ $b->id }}, '{{ addslashes($b->nama) }}', {{ (float)$b->stok }}, '{{ $b->satuan }}')"
      class="w-9 h-9 rounded-xl bg-green-600 text-white flex items-center justify-center hover:bg-green-700 transition text-lg font-bold">+</button>
  </div>
</div>
