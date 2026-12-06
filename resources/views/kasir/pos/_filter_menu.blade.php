    <div class="flex gap-2 mb-4 flex-wrap lg:sticky lg:top-0 lg:bg-gray-100 lg:z-10 lg:pb-2">
      @foreach(['semua'=>'Semua','ES TEH'=>'Es Teh','KLETIKAN'=>'Kletikan','SUSU'=>'Susu','SNACK'=>'Snack'] as $key=>$label)
      <button @click="kategori='{{ $key }}'"
        :class="kategori==='{{ $key }}' ? 'bg-green-600 text-white' : 'bg-white text-gray-600 border border-gray-300'"
        class="px-4 h-11 rounded-full text-sm font-medium transition">{{ $label }}</button>
      @endforeach
    </div>
