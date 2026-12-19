    <div class="flex gap-2 mb-4 flex-wrap lg:sticky lg:top-0 lg:bg-halaman lg:z-10 lg:pb-2">
      @foreach(['semua'=>'Semua','ES TEH'=>'Es Teh','KLETIKAN'=>'Kletikan','SUSU'=>'Susu','SNACK'=>'Snack'] as $key=>$label)
      <button type="button" @click="kategori='{{ $key }}'"
        :aria-pressed="(kategori==='{{ $key }}').toString()"
        :class="kategori==='{{ $key }}'
          ? 'bg-primary text-white border-primary shadow-xs'
          : 'bg-white text-ink border-green-200 hover:border-primary hover:bg-primary-soft/60'"
        class="px-4 h-11 rounded-full border text-sm font-semibold cursor-pointer transition duration-150 motion-safe:active:scale-[0.98] motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $label }}</button>
      @endforeach
    </div>
