@extends('layouts.customer')

@section('content')
<div x-data="{
    searchQuery: '{{ request('search') }}',
    activeCategory: '{{ request('category', '') }}',
    isDrawerOpen: false,
    selectedItem: null,
    selectedSizePrice: 0,
    selectedExtras: [],
    selectedExtrasPrice: 0,
    basePrice: 0,
    loading: false,

    init() {
        this.$watch('searchQuery', () => this.fetchItems());
        this.$watch('activeCategory', () => this.fetchItems());
    },

    async fetchItems() {
        this.loading = true;
        let params = new URLSearchParams();
        if (this.searchQuery) params.append('search', this.searchQuery);
        if (this.activeCategory) params.append('category', this.activeCategory);
        params.append('ajax', '1');
        
        try {
            let response = await fetch(`{{ route('menu.index') }}?${params.toString()}`);
            if (response.ok) {
                let html = await response.text();
                document.getElementById('items-grid').innerHTML = html;
                
                // Update URL without page reload
                let urlParams = new URLSearchParams();
                if (this.searchQuery) urlParams.append('search', this.searchQuery);
                if (this.activeCategory) urlParams.append('category', this.activeCategory);
                let newUrl = '{{ route('menu.index') }}' + (urlParams.toString() ? '?' + urlParams.toString() : '');
                history.pushState(null, '', newUrl);
            }
        } catch (error) {
            console.error('Error fetching menu items:', error);
        } finally {
            this.loading = false;
        }
    },
    
    openDrawer(item) {
        this.selectedItem = item;
        this.basePrice = parseFloat(item.final_price);
        this.selectedSizePrice = 0;
        this.selectedExtras = [];
        this.selectedExtrasPrice = 0;
        this.isDrawerOpen = true;
        
        // Default to first size if available
        if (item.options && item.options.sizes && item.options.sizes.length > 0) {
            this.selectedSizePrice = parseFloat(item.options.sizes[0].price);
        }
    },
    
    toggleExtra(extra) {
        let index = this.selectedExtras.findIndex(e => e.name.en === extra.name.en);
        if (index > -1) {
            this.selectedExtras.splice(index, 1);
            this.selectedExtrasPrice -= parseFloat(extra.price);
        } else {
            this.selectedExtras.push(extra);
            this.selectedExtrasPrice += parseFloat(extra.price);
        }
    },
    
    get totalPrice() {
        return (this.basePrice + this.selectedSizePrice + this.selectedExtrasPrice).toFixed(2);
    }
}">

    <!-- Search Section -->
    <div class="mb-5">
        <form action="{{ route('menu.index') }}" method="GET" class="relative" @submit.prevent>
            <input 
                type="text" 
                x-model.debounce.300ms="searchQuery" 
                placeholder="{{ __('Search delicious food...') }}"
                class="w-full pl-10 pr-4 py-3 bg-slate-800/80 border border-slate-700/80 rounded-2xl text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all shadow-inner"
            >
            <div class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <button type="button" x-show="searchQuery" @click="searchQuery = ''" class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-slate-200" x-cloak>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </form>
    </div>

    <!-- Category Sliding Tabs -->
    <div class="mb-6 -mx-4 px-4 overflow-x-auto scrollbar-none flex gap-2.5 pb-2">
        <a 
            href="{{ route('menu.index', request()->only('search')) }}"
            @click.prevent="activeCategory = ''"
            class="whitespace-nowrap px-4 py-2 rounded-xl text-xs font-semibold transition-all shadow-md flex-shrink-0"
            :class="activeCategory === '' ? 'bg-gradient-to-r from-primary-500 to-amber-500 text-slate-900 font-bold' : 'bg-slate-800/60 hover:bg-slate-800 text-slate-300'"
        >
            🍽️ {{ __('All Items') }}
        </a>
        @foreach($categories as $cat)
            <a 
                href="{{ route('menu.index', array_merge(request()->only('search'), ['category' => $cat->id])) }}"
                @click.prevent="activeCategory = '{{ $cat->id }}'"
                class="whitespace-nowrap px-4 py-2 rounded-xl text-xs font-semibold transition-all shadow-md flex-shrink-0 flex items-center gap-1.5"
                :class="activeCategory == '{{ $cat->id }}' ? 'bg-gradient-to-r from-primary-500 to-amber-500 text-slate-900 font-bold' : 'bg-slate-800/60 hover:bg-slate-800 text-slate-300'"
            >
                @if($cat->image)
                    <img src="{{ asset('storage/' . $cat->image) }}" class="w-4 h-4 rounded-full object-cover" alt="">
                @else
                    <span>📂</span>
                @endif
                {{ $cat->translated_name }}
            </a>
        @endforeach
    </div>

    <!-- Items Grid Section -->
    <div class="relative min-h-[200px]">
        <!-- Loading Overlay -->
        <div x-show="loading" class="absolute inset-0 bg-slate-950/20 backdrop-blur-[1px] flex items-center justify-center z-10 transition-opacity" x-cloak>
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-amber-500"></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" :class="loading ? 'opacity-40 pointer-events-none' : ''" id="items-grid">
            @include('customer.partials.items_grid')
        </div>
    </div>

    <!-- Alpine Details Sliding Drawer -->
    <div 
        x-show="isDrawerOpen" 
        class="fixed inset-0 z-50 overflow-hidden" 
        x-cloak
        style="display: none;"
    >
        <!-- Overlay -->
        <div 
            x-show="isDrawerOpen"
            x-transition:enter="transition ease-in-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in-out duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="isDrawerOpen = false"
            class="absolute inset-0 bg-black/75 backdrop-blur-sm"
        ></div>

        <!-- Drawer Content -->
        <div class="absolute bottom-0 inset-x-0 max-w-md mx-auto z-50">
            <div 
                x-show="isDrawerOpen"
                x-transition:enter="transition ease-out duration-300 transform"
                x-transition:enter-start="translate-y-full"
                x-transition:enter-end="translate-y-0"
                x-transition:leave="transition ease-in duration-300 transform"
                x-transition:leave-start="translate-y-0"
                x-transition:leave-end="translate-y-full"
                class="glass-premium rounded-t-3xl overflow-hidden max-h-[85vh] flex flex-col pb-6 text-slate-200"
            >
                <!-- Drag Handle -->
                <div class="h-1.5 w-12 bg-slate-700/80 rounded-full mx-auto my-3 cursor-pointer" @click="isDrawerOpen = false"></div>

                <div class="overflow-y-auto px-6 space-y-5 pb-20">
                    <!-- Drawer Header & Image -->
                    <div class="relative w-full h-56 rounded-2xl overflow-hidden bg-slate-800 shadow-md">
                        <template x-if="selectedItem && selectedItem.image">
                            <img :src="selectedItem.image" :alt="selectedItem.translated_name" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!selectedItem || !selectedItem.image">
                            <div class="w-full h-full bg-gradient-to-tr from-slate-800 to-slate-700 flex items-center justify-center text-slate-500 font-semibold text-lg">
                                🍔 YUMMY FOOD
                            </div>
                        </template>
                        
                        <!-- Close button inside image -->
                        <button @click="isDrawerOpen = false" class="absolute top-3 right-3 w-8 h-8 rounded-full bg-slate-900/60 backdrop-blur-md text-white flex items-center justify-center hover:bg-slate-900">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Details -->
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-xl font-bold text-slate-50" x-text="selectedItem ? selectedItem.translated_name : ''"></h2>
                            <template x-if="selectedItem && selectedItem.has_discount">
                                <span class="bg-amber-400 text-slate-950 font-extrabold text-[10px] px-2.5 py-1 rounded-full uppercase tracking-wider shadow">
                                    <span x-text="selectedItem.discount_percentage ? selectedItem.discount_percentage + '% {{ app()->getLocale() == 'ar' ? 'خصم' : 'OFF' }}' : '{{ __('OFFER') }}'"></span>
                                </span>
                            </template>
                        </div>
                        <p class="text-sm text-slate-400 leading-relaxed font-light mt-2" x-text="selectedItem ? selectedItem.translated_description : ''"></p>
                    </div>

                    <!-- Options: Sizes (Dynamic Option Selector) -->
                    <template x-if="selectedItem && selectedItem.options && selectedItem.options.sizes && selectedItem.options.sizes.length > 0">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-300 border-b border-slate-800 pb-2 mb-3">{{ __('Select Size') }}</h3>
                            <div class="grid grid-cols-2 gap-3">
                                <template x-for="(size, index) in selectedItem.options.sizes" :key="index">
                                    <label 
                                        class="relative flex flex-col p-3 rounded-xl border border-slate-700/80 bg-slate-800/30 cursor-pointer hover:bg-slate-800/70 hover:border-amber-500/50 transition-all text-center"
                                        :class="selectedSizePrice === parseFloat(size.price) ? 'border-amber-500 bg-amber-500/10 text-amber-400' : ''"
                                    >
                                        <input 
                                            type="radio" 
                                            name="size_options" 
                                            :value="parseFloat(size.price)" 
                                            :checked="index === 0"
                                            @change="selectedSizePrice = parseFloat(size.price)" 
                                            class="sr-only"
                                        >
                                        <span class="text-xs font-semibold" x-text="size.name['{{ app()->getLocale() }}'] || size.name['en']"></span>
                                        <span class="text-xs text-amber-500/90 font-bold mt-1" x-text="'+' + parseFloat(size.price).toFixed(2) + ' ج.م'"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Options: Extras -->
                    <template x-if="selectedItem && selectedItem.options && selectedItem.options.extras && selectedItem.options.extras.length > 0">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-300 border-b border-slate-800 pb-2 mb-3">{{ __('Add Extras') }}</h3>
                            <div class="space-y-2">
                                <template x-for="(extra, index) in selectedItem.options.extras" :key="index">
                                    <div 
                                        @click="toggleExtra(extra)"
                                        class="flex items-center justify-between p-3 rounded-xl border border-slate-700/80 bg-slate-800/30 hover:bg-slate-800/60 cursor-pointer transition-all"
                                        :class="selectedExtras.some(e => e.name.en === extra.name.en) ? 'border-amber-500 bg-amber-500/10 text-amber-400' : ''"
                                    >
                                        <div class="flex items-center gap-2">
                                            <div class="w-4 h-4 rounded border border-slate-600 flex items-center justify-center bg-slate-800" :class="selectedExtras.some(e => e.name.en === extra.name.en) ? 'bg-amber-400 border-amber-400 text-slate-900' : ''">
                                                <svg x-show="selectedExtras.some(e => e.name.en === extra.name.en)" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                            <span class="text-xs" x-text="extra.name['{{ app()->getLocale() }}'] || extra.name['en']"></span>
                                        </div>
                                        <span class="text-xs text-amber-500/90 font-bold" x-text="'+' + parseFloat(extra.price).toFixed(2) + ' ج.م'"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Footer Summary Price -->
                <div class="absolute bottom-0 inset-x-0 glass border-t border-slate-800 px-6 py-4 flex items-center justify-between shadow-2xl rounded-t-xl z-50">
                    <div>
                        <p class="text-[10px] text-slate-400 uppercase tracking-wider">{{ __('Total Price') }}</p>
                        <p class="text-lg font-extrabold text-amber-400"><span x-text="totalPrice"></span> ج.م</p>
                    </div>
                    <button @click="isDrawerOpen = false" class="px-6 py-3 rounded-xl bg-gradient-to-r from-primary-500 to-amber-500 text-slate-900 font-bold text-xs shadow-lg hover:shadow-primary-500/20 active:scale-95 transition-all">
                        {{ __('Add to Order') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
