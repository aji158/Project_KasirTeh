    {{-- Grid Menu --}}
    <div class="grid grid-cols-[repeat(auto-fill,minmax(170px,1fr))] gap-6">
      @foreach($menu as $m)
      <div x-show="kategori==='semua'||kategori==='{{ $m->kategori }}'"
        class="bg-white rounded-2xl shadow-sm overflow-hidden relative {{ !$m->tersedia ? 'opacity-65' : 'cursor-pointer' }}"
        @if($m->tersedia)
        role="button" tabindex="0"
        @click="tambah({{ $m->id }}, @js($m->nama), {{ $m->harga }})"
        @keydown.enter="tambah({{ $m->id }}, @js($m->nama), {{ $m->harga }})"
        :class="jumlahDi({{ $m->id }}) ? 'ring-2 ring-primary' : ''"
        @endif>
        <span x-show="jumlahDi({{ $m->id }}) > 0" x-cloak
          class="absolute top-2 left-2 z-10 min-w-[22px] h-[22px] px-1.5 rounded-full bg-primary text-white text-xs font-bold flex items-center justify-center tabular-nums"
          x-text="jumlahDi({{ $m->id }})"></span>
        @if($m->terlaris && $m->tersedia)
        <span class="absolute top-2 right-2 z-10 bg-amber-400 text-ink text-xs font-bold px-2 py-0.5 rounded-full">Terlaris</span>
        @endif
        @if(!$m->tersedia)
        <span class="absolute top-2 right-2 z-10 bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">Habis</span>
        @endif
        <div class="{{ $m->tersedia ? 'bg-green-50' : 'bg-gray-100' }} h-36 mx-2 mt-2 rounded-xl overflow-hidden flex items-center justify-center">
          @if($m->gambar)
          <img src="{{ asset('storage/'.$m->gambar) }}" class="w-full h-full object-cover">
          @else
          <div class="w-12 h-12 rounded-full {{ $m->tersedia ? 'bg-green-200' : 'bg-gray-200' }} flex items-center justify-center">
            <svg class="w-7 h-7 {{ $m->tersedia ? 'text-green-500' : 'text-gray-400' }}" fill="currentColor" viewBox="0 0 24 24"><path d="M18.5 3H6C4.9 3 4 3.9 4 5v2c0 1.1.9 2 2 2h12.5c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 10H6c-1.1 0-2 .9-2 2v2c0 1.1.9 2 2 2h12.5c1.1 0 2-.9 2-2v-2c0-1.1-.9-2-2-2z"/></svg>
          </div>
          @endif
        </div>
        <div class="p-3">
          <p class="font-semibold text-sm text-gray-800 leading-tight">{{ $m->nama }}</p>
          <p class="text-xs text-gray-400 uppercase mt-0.5">{{ $m->kategori }}</p>
          <div class="flex items-center justify-between mt-2">
            <span class="text-green-600 font-bold text-sm">Rp{{ number_format($m->harga,0,',','.') }}</span>
            @if($m->tersedia)
            <span class="w-11 h-11 rounded-full bg-primary text-white flex items-center justify-center text-xl font-bold">+</span>
            @else
            <button disabled class="w-11 h-11 rounded-full bg-gray-200 text-gray-400 flex items-center justify-center text-xl font-bold cursor-not-allowed">+</button>
            @endif
          </div>
        </div>
      </div>
      @endforeach
    </div>
