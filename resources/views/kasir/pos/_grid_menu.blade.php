    {{-- Grid Menu --}}
    <div class="grid grid-cols-[repeat(auto-fill,minmax(170px,1fr))] gap-5">
      @foreach($menu as $m)
      <div x-show="kategori==='semua'||kategori==='{{ $m->kategori }}'"
        class="group rounded-2xl border overflow-hidden relative flex flex-col transition duration-150 ease-out motion-reduce:transition-none {{ !$m->tersedia
          ? 'bg-white border-gray-200 opacity-65'
          : 'cursor-pointer shadow-xs hover:shadow-md motion-safe:active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary' }}"
        @if($m->tersedia)
        role="button" tabindex="0"
        @click="tambah({{ $m->id }}, @js($m->nama), {{ $m->harga }})"
        @keydown.enter="tambah({{ $m->id }}, @js($m->nama), {{ $m->harga }})"
        :class="jumlahDi({{ $m->id }}) > 0
          ? 'bg-primary-soft/70 border-primary ring-2 ring-primary/80'
          : 'bg-white border-green-200/90 hover:border-green-400'"
        @endif>
        <span x-show="jumlahDi({{ $m->id }}) > 0" x-cloak
          class="absolute top-2 left-2 z-10 min-w-[24px] h-[24px] px-1.5 rounded-full bg-primary text-white text-xs font-bold flex items-center justify-center tabular-nums shadow-xs"
          x-text="jumlahDi({{ $m->id }})"></span>
        @if($m->terlaris && $m->tersedia)
        <span class="absolute top-2 right-2 z-10 bg-aksen text-ink text-xs font-bold px-2 py-0.5 rounded-full">Terlaris</span>
        @endif
        @if(!$m->tersedia)
        <span class="absolute top-2 right-2 z-10 bg-bahaya text-white text-xs font-bold px-2 py-0.5 rounded-full">Habis</span>
        @endif
        <div class="{{ $m->tersedia ? 'bg-primary-soft border border-green-100' : 'bg-gray-100 border border-gray-200' }} h-36 mx-2 mt-2 rounded-xl overflow-hidden flex items-center justify-center shrink-0">
          @if($m->gambar)
          <img src="{{ asset('storage/'.$m->gambar) }}" alt="{{ $m->nama }}" loading="lazy"
            class="w-full h-full object-cover {{ $m->tersedia ? 'transition-transform duration-200 ease-out motion-safe:group-hover:scale-[1.03] motion-reduce:transition-none' : '' }}">
          @else
          <div class="w-12 h-12 rounded-full {{ $m->tersedia ? 'bg-green-200 transition-transform duration-200 ease-out motion-safe:group-hover:scale-[1.05] motion-reduce:transition-none' : 'bg-gray-200' }} flex items-center justify-center" aria-hidden="true">
            <svg class="w-7 h-7 {{ $m->tersedia ? 'text-primary' : 'text-gray-400' }}" fill="currentColor" viewBox="0 0 24 24"><path d="M18.5 3H6C4.9 3 4 3.9 4 5v2c0 1.1.9 2 2 2h12.5c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 10H6c-1.1 0-2 .9-2 2v2c0 1.1.9 2 2 2h12.5c1.1 0 2-.9 2-2v-2c0-1.1-.9-2-2-2z"/></svg>
          </div>
          @endif
        </div>
        <div class="p-3 flex-1 flex flex-col justify-between gap-2">
          <div>
            <p class="font-semibold text-sm text-ink leading-tight">{{ $m->nama }}</p>
            <p class="text-xs font-medium text-green-700 uppercase mt-0.5">{{ $m->kategori }}</p>
            <p class="text-primary font-bold text-sm mt-1.5 tabular-nums">Rp{{ number_format($m->harga,0,',','.') }}</p>
          </div>
          <div class="flex items-center justify-end gap-2 pt-1">
            @if($m->tersedia)
            <button type="button"
              x-show="jumlahDi({{ $m->id }}) > 0"
              x-cloak
              @click.stop="kurang({{ $m->id }})"
              @keydown.enter.stop
              @keydown.space.stop
              :aria-label="jumlahDi({{ $m->id }}) === 1 ? 'Hapus ' + @js($m->nama) + ' dari keranjang' : 'Kurangi jumlah ' + @js($m->nama)"
              :class="jumlahDi({{ $m->id }}) === 1
                ? 'border-red-200 text-bahaya hover:bg-red-50'
                : 'border-green-300 text-ink hover:bg-green-100'"
              class="w-11 h-11 rounded-full bg-white border flex items-center justify-center cursor-pointer transition duration-150 motion-safe:active:scale-[0.95] motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary shrink-0">
              <svg x-show="jumlahDi({{ $m->id }}) > 1" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M5 12h14"/></svg>
              <svg x-show="jumlahDi({{ $m->id }}) === 1" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
            <span x-show="jumlahDi({{ $m->id }}) > 0" x-cloak
              class="min-w-6 text-center text-sm font-bold text-ink tabular-nums"
              x-text="jumlahDi({{ $m->id }})"></span>
            <span aria-hidden="true"
              class="w-11 h-11 rounded-full bg-primary group-hover:bg-primary-hover text-white flex items-center justify-center text-xl font-bold transition duration-150 motion-reduce:transition-none shrink-0">+</span>
            @else
            <button type="button" disabled aria-label="Menu habis"
              class="w-11 h-11 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center text-xl font-bold cursor-not-allowed">+</button>
            @endif
          </div>
        </div>
      </div>
      @endforeach
    </div>
