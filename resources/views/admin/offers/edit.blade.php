@extends('layouts.admin')

@section('content')
<div class="space-y-6 max-w-xl" x-data="{
    basePrice: 0,
    discountPercentage: '{{ old('discount_percentage', $offer->discount_percentage) }}',
    discountedPrice: '{{ old('discounted_price', $offer->discounted_price) }}',
    items: [
        @foreach($items as $item)
            { id: '{{ $item->id }}', price: {{ $item->price }} },
        @endforeach
    ],
    updateBasePrice(itemId) {
        let item = this.items.find(i => i.id == itemId);
        this.basePrice = item ? parseFloat(item.price) : 0;
    },
    calculateFromPercentage() {
        if (!this.basePrice) return;
        let pct = parseFloat(this.discountPercentage);
        if (!isNaN(pct) && pct > 0 && pct <= 100) {
            this.discountedPrice = (this.basePrice * (1 - pct / 100)).toFixed(2);
        } else {
            this.discountedPrice = '';
        }
    },
    calculateFromPrice() {
        if (!this.basePrice) return;
        let prc = parseFloat(this.discountedPrice);
        if (!isNaN(prc) && prc >= 0 && prc <= this.basePrice) {
            this.discountPercentage = Math.round(((this.basePrice - prc) / this.basePrice) * 100);
        } else {
            this.discountPercentage = '';
        }
    },
    init() {
        let initialItemId = '{{ old('item_id', $offer->item_id) }}';
        if (initialItemId) {
            this.updateBasePrice(initialItemId);
        }
    }
}"
@change="if ($event.target.name === 'item_id') { updateBasePrice($event.target.value); calculateFromPercentage(); }">

    <!-- Header Section -->
    <div>
        <h1 class="text-2xl font-bold text-slate-100">{{ __('Edit Promotional Offer') }}</h1>
        <p class="text-sm text-slate-400 mt-1">{{ __('Update title, discount rate, scheduled timeframe or active status') }}</p>
    </div>

    <!-- Form Section -->
    <div class="card-glass p-6 rounded-2xl shadow-xl">
        <form action="{{ route('admin.offers.update', $offer->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Select Menu Item -->
            <div>
                <label for="item_id" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Select Menu Item') }} *</label>
                <div x-data="searchSelect({
                    value: '{{ old('item_id', $offer->item_id) }}',
                    placeholder: '{{ __('Select Item') }}',
                    options: [
                        @foreach($items as $item)
                            { value: '{{ $item->id }}', label: '{{ addslashes($item->translated_name) }} ({{ number_format($item->price, 2) }} ج.م)' },
                        @endforeach
                    ]
                })" @click.away="open = false" class="relative" x-cloak>
                    <!-- Hidden input to submit with form -->
                    <input type="hidden" name="item_id" :value="value" required>
                    
                    <!-- Select Button -->
                    <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all text-start">
                        <span x-text="selectedLabel() || placeholder" class="truncate"></span>
                        <svg class="w-4 h-4 text-slate-400 transform transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <!-- Dropdown Menu -->
                    <div x-show="open" x-transition:enter="transition ease-out duration-100" x-transition:enter-start="transform opacity-0 scale-95" x-transition:enter-end="transform opacity-100 scale-100" x-transition:leave="transition ease-in duration-75" x-transition:leave-start="transform opacity-100 scale-100" x-transition:leave-end="transform opacity-0 scale-95" class="absolute left-0 right-0 z-50 mt-1.5 bg-slate-900 border border-slate-700 rounded-xl shadow-2xl overflow-hidden max-h-60 flex flex-col">
                        <!-- Search Input -->
                        <div class="p-2 border-b border-slate-800 bg-slate-950/40 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2500/svg" class="h-4 w-4 text-slate-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input type="text" x-model="search" placeholder="{{ __('Search...') }}" class="w-full px-2 py-1.5 bg-slate-800 border border-slate-700 rounded-lg text-slate-100 placeholder-slate-500 text-xs focus:outline-none focus:ring-1 focus:ring-amber-500/50">
                        </div>
                        <!-- Options List -->
                        <div class="overflow-y-auto flex-1 py-1">
                            <template x-for="option in filteredOptions()" :key="option.value">
                                <button type="button" @click="select(option)" class="w-full text-start px-4 py-2 text-sm text-slate-300 hover:bg-amber-500 hover:text-slate-900 transition-colors flex items-center justify-between" :class="value == option.value ? 'bg-slate-800/80 text-amber-400 font-semibold border-l-2 border-amber-500' : ''">
                                    <span x-text="option.label"></span>
                                    <svg x-show="value == option.value" class="w-4 h-4 text-amber-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </button>
                            </template>
                            <div x-show="filteredOptions().length === 0" class="px-4 py-3 text-xs text-slate-500 text-center">
                                {{ __('No options found') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bilingual Offer Titles -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="title_ar" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Arabic Title') }} *</label>
                    <input 
                        type="text" 
                        name="title[ar]" 
                        id="title_ar" 
                        required 
                        value="{{ old('title.ar', $offer->title['ar'] ?? '') }}"
                        placeholder="مثال: عرض الغداء" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                    >
                </div>
                <div>
                    <label for="title_en" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('English Title') }} *</label>
                    <input 
                        type="text" 
                        name="title[en]" 
                        id="title_en" 
                        required 
                        value="{{ old('title.en', $offer->title['en'] ?? '') }}"
                        placeholder="{{ __('e.g. Lunch Special') }}" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                    >
                </div>
            </div>

            <!-- Discount logic fields (Choice of flat price or percentage) -->
            <div class="space-y-4 bg-slate-900/40 p-4 rounded-xl border border-slate-800">
                <span class="text-xs font-bold text-slate-300">{{ __('Discount Definition') }} *</span>
                <p class="text-[10px] text-slate-500">{{ __('Please specify either a percentage or a direct discounted flat price.') }}</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="discount_percentage" class="block text-xs font-semibold text-slate-400 mb-1.5">{{ __('Discount Percentage (%)') }}</label>
                        <input 
                            type="number" 
                            name="discount_percentage" 
                            id="discount_percentage" 
                            min="1" 
                            max="99"
                            x-model="discountPercentage"
                            @input="calculateFromPercentage()"
                            placeholder="e.g. 15" 
                            class="w-full px-4 py-2 bg-slate-950 border border-slate-805 rounded-lg text-slate-100 placeholder-slate-600 focus:outline-none focus:ring-1 focus:ring-amber-500 text-sm"
                        >
                    </div>
                    <div>
                        <label for="discounted_price" class="block text-xs font-semibold text-slate-400 mb-1.5">{{ __('Direct Discounted Price (ج.م)') }}</label>
                        <input 
                            type="number" 
                            name="discounted_price" 
                            id="discounted_price" 
                            step="0.01" 
                            min="0"
                            x-model="discountedPrice"
                            @input="calculateFromPrice()"
                            placeholder="e.g. 10.00" 
                            class="w-full px-4 py-2 bg-slate-950 border border-slate-805 rounded-lg text-slate-100 placeholder-slate-600 focus:outline-none focus:ring-1 focus:ring-amber-500 text-sm font-mono"
                        >
                    </div>
                </div>
            </div>

            <!-- Date Pickers (Start and End Date) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="start_date" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Start Date & Time') }} *</label>
                    <input 
                        type="datetime-local" 
                        name="start_date" 
                        id="start_date" 
                        required 
                        value="{{ old('start_date', $offer->start_date->format('Y-m-d\TH:i')) }}"
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all font-sans"
                    >
                </div>
                <div>
                    <label for="end_date" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('End Date & Time') }} *</label>
                    <input 
                        type="datetime-local" 
                        name="end_date" 
                        id="end_date" 
                        required 
                        value="{{ old('end_date', $offer->end_date->format('Y-m-d\TH:i')) }}"
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all font-sans"
                    >
                </div>
            </div>

            <!-- Active Checkbox Toggle -->
            <div class="flex items-center gap-2">
                <input 
                    type="checkbox" 
                    name="is_active" 
                    id="is_active" 
                    value="1" 
                    {{ old('is_active', $offer->is_active) ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-slate-700 text-amber-500 focus:ring-amber-500/30 bg-slate-900 focus:outline-none"
                >
                <label for="is_active" class="text-xs font-semibold text-slate-300 cursor-pointer">{{ __('Activate Promotion (Schedule instantly)') }}</label>
            </div>

            <!-- Buttons -->
            <div class="flex items-center gap-3 pt-4 border-t border-slate-800/80">
                <button 
                    type="submit" 
                    class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-lg transition-all"
                >
                    {{ __('Save Changes') }}
                </button>
                <a 
                    href="{{ route('admin.offers.index') }}" 
                    class="px-6 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold text-xs transition-all"
                >
                    {{ __('Cancel') }}
                </a>
            </div>
        </form>
    </div>

</div>
@endsection
