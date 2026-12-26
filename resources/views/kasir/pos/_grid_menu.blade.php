    {{-- Grid Menu per Kategori --}}
    @php
      $kelompokMenu = \App\Models\Menu::kelompokkan($menu);
    @endphp
    <div class="space-y-5 pb-2">
      @foreach($kelompokMenu as $grup)
      @php
        $namaDalamGrup = $grup['items']->pluck('nama')->values()->all();
      @endphp
      <section x-show="(kategori==='semua'||kategori==='{{ $grup['kode'] }}') && grupCocok(@js($namaDalamGrup))">
        <div class="flex items-center gap-3 mb-3">
          <span class="flex-1 h-px bg-green-300/90" aria-hidden="true"></span>
          <h2 class="text-xs font-bold uppercase tracking-wider text-green-800 whitespace-nowrap">
            {{ $grup['label'] }}
            <span class="font-medium text-green-700/80 normal-case tracking-normal">({{ $grup['items']->count() }})</span>
          </h2>
          <span class="flex-1 h-px bg-green-300/90" aria-hidden="true"></span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-[repeat(auto-fill,minmax(175px,1fr))] gap-3 sm:gap-4">
          @foreach($grup['items'] as $m)
          <div x-show="cocokCari(@js($m->nama))"
            class="group rounded-2xl border overflow-hidden relative flex flex-col transition duration-150 ease-out motion-reduce:transition-none {{ !$m->tersedia
          ? 'bg-white border-gray-200 opacity-65'
          : 'cursor-pointer shadow-xs hover:shadow-md motion-safe:active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary' }}"
        @if($m->tersedia)
        role="button" tabindex="0"
        @click="tambah({{ $m->id }}, @js($m->nama), {{ $m->harga }})"
        @keydown.enter="tambah({{ $m->id }}, @js($m->nama), {{ $m->harga }})"
        :class="jumlahDi({{ $m->id }}) > 0
          ? 'bg-primary-soft border-primary ring-2 ring-primary/70'
          : 'bg-white border-green-200/80 hover:border-green-400'"
        @endif>
        <span x-show="jumlahDi({{ $m->id }}) > 0" x-cloak
          class="absolute top-2.5 left-2.5 z-10 min-w-[26px] h-[26px] px-1.5 rounded-full bg-primary text-white text-xs font-bold flex items-center justify-center tabular-nums shadow-xs ring-2 ring-white"
          x-text="jumlahDi({{ $m->id }})"></span>
        @if($m->terlaris && $m->tersedia)
        <span class="absolute top-2.5 right-2.5 z-10 bg-aksen text-ink text-[11px] font-bold px-2 py-0.5 rounded-md shadow-xs">Terlaris</span>
        @endif
        @if(!$m->tersedia)
        <span class="absolute top-2.5 right-2.5 z-10 bg-bahaya text-white text-[11px] font-bold px-2 py-0.5 rounded-md">Habis</span>
        @endif
        <div class="{{ $m->tersedia ? 'bg-primary-soft border border-green-100' : 'bg-gray-100 border border-gray-200' }} h-28 sm:h-34 mx-2 mt-2 rounded-xl overflow-hidden flex items-center justify-center shrink-0">
          @if($m->gambar)
          <img src="{{ asset('storage/'.$m->gambar) }}" alt="{{ $m->nama }}" loading="lazy" width="240" height="160"
            class="w-full h-full object-cover object-[50%_68%] {{ $m->tersedia ? 'transition-transform duration-200 ease-out motion-safe:group-hover:scale-[1.03] motion-reduce:transition-none' : '' }}">
          @else
          <div class="w-12 h-12 rounded-full {{ $m->tersedia ? 'bg-green-200/90 transition-transform duration-200 ease-out motion-safe:group-hover:scale-[1.05] motion-reduce:transition-none' : 'bg-gray-200' }} flex items-center justify-center" aria-hidden="true">
            @if(in_array($m->kategori, ['SNACK', 'KLETIKAN'], true))
            <svg class="w-6 h-6 {{ $m->tersedia ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l-1 12a2 2 0 01-2 2H9a2 2 0 01-2-2L6 7zm3-3h6l1 3H8l1-3zm1 7h4m-4 4h4"/>
            </svg>
            @else
            <svg class="w-6 h-6 {{ $m->tersedia ? 'text-primary' : 'text-gray-500' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10l-1 11a2 2 0 01-2 2H10a2 2 0 01-2-2L7 7zm2-4h6m-3 0v4"/>
            </svg>
            @endif
          </div>
          @endif
        </div>
        <div class="p-3 flex-1 flex flex-col justify-between gap-2">
          <div>
            <p class="font-bold text-sm text-ink leading-snug line-clamp-2">{{ $m->nama }}</p>
            <p class="text-primary font-extrabold text-sm sm:text-base mt-1 tabular-nums">Rp{{ number_format($m->harga,0,',','.') }}</p>
          </div>
          <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-green-100/80">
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
              class="w-11 h-11 rounded-xl bg-white border flex items-center justify-center cursor-pointer transition duration-150 motion-safe:active:scale-[0.95] motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary shrink-0">
              <svg x-show="jumlahDi({{ $m->id }}) > 1" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M5 12h14"/></svg>
              <svg x-show="jumlahDi({{ $m->id }}) === 1" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
            <span x-show="jumlahDi({{ $m->id }}) > 0" x-cloak
              class="min-w-6 text-center text-sm font-bold text-ink tabular-nums"
              x-text="jumlahDi({{ $m->id }})"></span>
            <span aria-hidden="true"
              class="w-11 h-11 rounded-xl bg-primary group-hover:bg-primary-hover text-white flex items-center justify-center text-xl font-bold transition duration-150 motion-reduce:transition-none shrink-0">+</span>
            @else
            <button type="button" disabled aria-label="Menu habis"
              class="w-11 h-11 rounded-xl bg-gray-200 text-gray-500 flex items-center justify-center text-xl font-bold cursor-not-allowed">+</button>
            @endif
          </div>
        </div>
          </div>
          @endforeach
        </div>
      </section>
      @endforeach

      <div x-show="cariMenu.trim() !== '' && jumlahHasilCari() === 0" x-cloak
        class="bg-white border border-green-200 rounded-2xl p-8 text-center">
        <p class="text-sm font-bold text-ink">Menu tidak ditemukan</p>
        <p class="text-xs text-gray-600 mt-1" x-text="`Tidak ada menu yang cocok dengan kata kunci &quot;${cariMenu.trim()}&quot;.`"></p>
        <button type="button" @click="cariMenu = ''; kategori = 'semua'"
          class="mt-3.5 min-h-11 px-4 rounded-xl bg-primary-soft border border-green-300 hover:bg-green-100 text-ink text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          Reset Pencarian
        </button>
      </div>
    </div>
