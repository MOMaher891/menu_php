@props([
    'route' => null,
    'params' => [],
    'tab' => null,
    'align' => 'right',
    'label' => null
])

@php
    $currentQueryParams = request()->query();
    if ($tab) {
        $currentQueryParams['tab'] = $tab;
    }
    if (!empty($params) && is_array($params)) {
        $currentQueryParams = array_merge($currentQueryParams, $params);
    }
    
    $baseUrl = $route ? $route : request()->url();
    
    $excelUrl = $baseUrl . '?' . http_build_query(array_merge($currentQueryParams, ['export' => 'excel']));
    $pdfUrl   = $baseUrl . '?' . http_build_query(array_merge($currentQueryParams, ['export' => 'pdf']));
    $csvUrl   = $baseUrl . '?' . http_build_query(array_merge($currentQueryParams, ['export' => 'csv']));
@endphp

<div x-data="{ open: false }" class="relative inline-block text-start print:hidden">
    <button @click="open = !open" 
            type="button"
            class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs border border-amber-500/30 transition-all flex items-center gap-2 shadow-md hover:shadow-amber-500/10 active:scale-95">
        <span>📥</span>
        <span>{{ $label ?? __('Export') }}</span>
        <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>

    <div x-show="open" 
         @click.outside="open = false" 
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         class="absolute {{ $align === 'left' ? 'left-0' : 'right-0' }} rtl:left-0 rtl:right-auto mt-2 w-48 rounded-xl bg-slate-900 border border-slate-700 shadow-2xl z-50 py-1.5 divide-y divide-slate-800/80"
         style="display: none;">
        
        <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
            {{ __('Export Options') }}
        </div>
        
        <div class="py-1 space-y-0.5">
            <a href="{{ $excelUrl }}" 
               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-emerald-400 hover:bg-emerald-500/10 rounded-lg mx-1 transition-colors">
                <span class="text-sm">📊</span>
                <span>{{ __('Excel (.xlsx)') }}</span>
            </a>
            
            <a href="{{ $pdfUrl }}" 
               target="_blank" 
               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-rose-400 hover:bg-rose-500/10 rounded-lg mx-1 transition-colors">
                <span class="text-sm">📄</span>
                <span>{{ __('PDF Document') }}</span>
            </a>
            
            <a href="{{ $csvUrl }}" 
               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-blue-400 hover:bg-blue-500/10 rounded-lg mx-1 transition-colors">
                <span class="text-sm">📝</span>
                <span>{{ __('CSV File') }}</span>
            </a>
        </div>

        <div class="pt-1">
            <button type="button" 
                    @click="open = false; window.print()" 
                    class="w-full text-start flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-amber-400 hover:bg-amber-500/10 rounded-lg mx-1 transition-colors">
                <span class="text-sm">🖨️</span>
                <span>{{ __('Print Table') }}</span>
            </button>
        </div>
    </div>
</div>
