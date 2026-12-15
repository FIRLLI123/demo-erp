@props([
    'model' => 'searchQuery',
    'placeholder' => 'Cari data...',
    'width' => 'w-full sm:w-72',
    'accent' => 'rose',
    'class' => '',
])

<div class="vd-search-wrap relative inline-flex items-center group {{ $width }} {{ $class }}">
    <div class="vd-search-icon absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-500 transition-colors">
        <i data-lucide="search" class="w-4 h-4"></i>
    </div>
    <input type="text"
           x-model="{{ $model }}"
           placeholder="{{ $placeholder }}"
           class="vd-search-field w-full text-xs font-semibold bg-slate-50/90 hover:bg-white focus:bg-white border-[1.5px] border-slate-300 rounded-xl pl-9 pr-8 py-2 text-slate-800 placeholder-slate-500 shadow-xs focus:outline-none transition-all">
    <button type="button"
            x-show="{{ $model }}"
            x-cloak
            @click="{{ $model }} = ''"
            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-rose-600 transition-colors cursor-pointer"
            title="Bersihkan pencarian">
        <i data-lucide="x" class="w-4 h-4"></i>
    </button>
</div>
