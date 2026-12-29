@props([
    'model' => 'searchQuery',
    'placeholder' => 'Cari data...',
    'width' => 'w-full sm:w-80',
    'accent' => 'rose',
    'class' => '',
])

<div x-data="{ draft: '' }"
     x-init="draft = String({{ $model }} ?? ''); $watch('{{ $model }}', val => { if (String(val ?? '') !== String(draft ?? '')) draft = String(val ?? ''); })"
     class="inline-flex items-center gap-1.5 {{ $width }} {{ $class }}">
    <div class="vd-search-wrap relative inline-flex items-center group flex-1 min-w-0">
        <div class="vd-search-icon absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600 transition-colors">
            <i data-lucide="search" class="w-4 h-4"></i>
        </div>
        <input type="text"
               x-model="draft"
               @keydown.enter.prevent="{{ $model }} = draft.trim()"
               placeholder="{{ $placeholder }}"
               class="vd-search-field w-full text-xs font-semibold bg-white border-[1.5px] border-slate-500 rounded-xl pl-9 pr-8 py-2 text-slate-900 placeholder-slate-500 shadow-xs focus:outline-none transition-all">
        <button type="button"
                x-show="draft || {{ $model }}"
                x-cloak
                @click="draft = ''; {{ $model }} = ''"
                class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-500 hover:text-rose-600 transition-colors cursor-pointer"
                title="Bersihkan pencarian">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>
    <button type="button"
            @click="{{ $model }} = draft.trim()"
            class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer shrink-0">
        Cari
    </button>
</div>
