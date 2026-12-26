    <div class="mb-3.5 space-y-2.5 lg:sticky lg:top-0 lg:bg-halaman lg:z-10 lg:pb-2.5 lg:pt-0.5">
      {{-- Pencarian Cepat Menu --}}
      <div class="relative">
        <label for="pos-cari-menu" class="sr-only">Cari menu</label>
        <svg class="w-4 h-4 text-gray-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <input id="pos-cari-menu" x-ref="inputCari" type="search" x-model="cariMenu"
          placeholder="Cari menu cepat... (tekan /)"
          class="w-full min-h-11 pl-10 pr-11 rounded-xl border border-green-200 bg-white text-sm text-ink placeholder:text-gray-500 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none">
        <button type="button" x-show="cariMenu.trim() !== ''" x-cloak @click="cariMenu = ''; $refs.inputCari.focus()"
          aria-label="Hapus pencarian menu"
          class="absolute right-0 top-0 w-11 h-11 rounded-r-xl text-gray-500 hover:text-ink flex items-center justify-center text-lg leading-none transition focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary">&times;</button>
      </div>

      {{-- Tab Kategori --}}
      <div class="flex gap-1.5 sm:gap-2 flex-wrap">
        @foreach(['semua' => 'Semua'] + \App\Models\Menu::KATEGORI as $key => $label)
        <button type="button" @click="kategori='{{ $key }}'"
          :aria-pressed="(kategori==='{{ $key }}').toString()"
          :class="kategori==='{{ $key }}'
            ? 'bg-primary text-white border-primary shadow-xs'
            : 'bg-white text-ink border-green-200 hover:border-primary hover:bg-primary-soft'"
          class="px-3.5 min-h-11 rounded-xl border text-xs sm:text-sm font-semibold cursor-pointer transition duration-150 motion-safe:active:scale-[0.98] motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $label }}</button>
        @endforeach
      </div>
    </div>
