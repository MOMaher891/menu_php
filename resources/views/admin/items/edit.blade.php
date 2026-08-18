@extends('layouts.admin')

@section('content')
<div class="space-y-6 max-w-2xl" x-data="{
    options: {{ json_encode($item->options ?? ['sizes' => [['name' => ['en' => 'Standard', 'ar' => 'عادي'], 'price' => 0]], 'extras' => []]) }},
    addSize() {
        this.options.sizes.push({ name: { en: '', ar: '' }, price: 0 });
    },
    removeSize(index) {
        this.options.sizes.splice(index, 1);
    },
    addExtra() {
        if (!this.options.extras) this.options.extras = [];
        this.options.extras.push({ name: { en: '', ar: '' }, price: 0 });
    },
    removeExtra(index) {
        this.options.extras.splice(index, 1);
    }
}">

    <!-- Header Section -->
    <div>
        <h1 class="text-2xl font-bold text-slate-100">{{ __('Edit Menu Item') }}</h1>
        <p class="text-sm text-slate-400 mt-1">{{ __('Update item details, price, photo, size parameters, or customize extras') }}</p>
    </div>

    <!-- Form Section -->
    <div class="card-glass p-6 rounded-2xl shadow-xl">
        <form action="{{ route('admin.items.update', $item->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Hidden Options field -->
            <input type="hidden" name="options" :value="JSON.stringify(options)">

            <!-- Category Selection -->
            <div>
                <label for="category_id" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Category') }} *</label>
                <div x-data="searchSelect({
                    value: '{{ old('category_id', $item->category_id) }}',
                    placeholder: '{{ __('Select Category') }}',
                    options: [
                        @foreach($categories as $category)
                            { value: '{{ $category->id }}', label: '{{ addslashes($category->translated_name) }}' },
                        @endforeach
                    ]
                })" @click.away="open = false" class="relative" x-cloak>
                    <!-- Hidden input to submit with form -->
                    <input type="hidden" name="category_id" :value="value" required>
                    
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
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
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

            <!-- Bilingual Name Fields -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="name_ar" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Arabic Name') }} *</label>
                    <input 
                        type="text" 
                        name="name[ar]" 
                        id="name_ar" 
                        required 
                        value="{{ old('name.ar', $item->name['ar'] ?? '') }}"
                        placeholder="مثال: برجر دجاج كريسبي" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                    >
                </div>
                <div>
                    <label for="name_en" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('English Name') }} *</label>
                    <input 
                        type="text" 
                        name="name[en]" 
                        id="name_en" 
                        required 
                        value="{{ old('name.en', $item->name['en'] ?? '') }}"
                        placeholder="{{ __('e.g. Crispy Chicken Burger') }}" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                    >
                </div>
            </div>

            <!-- Bilingual Description Fields -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="description_ar" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Arabic Description') }}</label>
                    <textarea 
                        name="description[ar]" 
                        id="description_ar" 
                        rows="3"
                        placeholder="تفاصيل المكونات والنكهات..."
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all resize-none"
                    >{{ old('description.ar', $item->description['ar'] ?? '') }}</textarea>
                </div>
                <div>
                    <label for="description_en" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('English Description') }}</label>
                    <textarea 
                        name="description[en]" 
                        id="description_en" 
                        rows="3"
                        placeholder="{{ __('Details of ingredients, toppings, allergy info...') }}"
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all resize-none"
                    >{{ old('description.en', $item->description['en'] ?? '') }}</textarea>
                </div>
            </div>

            <!-- Price and Image Section -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="price" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Base Price (ج.م)') }} *</label>
                    <input 
                        type="number" 
                        name="price" 
                        id="price" 
                        required 
                        step="0.01" 
                        min="0"
                        value="{{ old('price', $item->price) }}"
                        placeholder="0.00" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Dish Image') }}</label>
                    @if($item->image)
                        <div class="mb-3 w-28 h-28 bg-slate-800 rounded-xl overflow-hidden border border-slate-700/80 shadow">
                            <img src="{{ asset('storage/' . $item->image) }}" class="w-full h-full object-cover" alt="{{ __('Item Image') }}">
                        </div>
                    @endif
                    <input 
                        type="file" 
                        name="image" 
                        id="image" 
                        accept="image/*"
                        class="block w-full text-xs text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-800 file:text-amber-400 hover:file:bg-slate-700 cursor-pointer"
                    >
                    <p class="text-[10px] text-slate-500 mt-1">{{ __('Leave empty if you don\'t want to change the image. Max size: 2MB') }}</p>
                </div>
            </div>

            <!-- Dynamic Options Builder Section -->
            <div class="border-t border-slate-800/80 pt-6 space-y-6">
                <h3 class="text-sm font-bold text-slate-200">{{ __('Item Customization Builder') }}</h3>
                
                <!-- Sizes Customization -->
                <div class="space-y-3 bg-slate-900/40 p-4 rounded-xl border border-slate-800">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-300">{{ __('Sizes Configuration') }}</span>
                        <button type="button" @click="addSize()" class="px-2.5 py-1 text-[10px] bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold rounded-lg border border-slate-700 transition-all">
                            ➕ {{ __('Add Size') }}
                        </button>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(size, index) in options.sizes" :key="index">
                            <div class="flex flex-wrap md:flex-nowrap items-center gap-2 pb-2.5 border-b border-slate-800/60 last:border-0">
                                <input type="text" x-model="size.name.ar" placeholder="مثال: كبير" required class="flex-1 min-w-[100px] px-3 py-1.5 bg-slate-950 border border-slate-800 rounded-lg text-xs text-slate-100 placeholder-slate-600 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                <input type="text" x-model="size.name.en" placeholder="{{ __('e.g. Large') }}" required class="flex-1 min-w-[100px] px-3 py-1.5 bg-slate-950 border border-slate-800 rounded-lg text-xs text-slate-100 placeholder-slate-600 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                <div class="flex items-center gap-1.5">
                                    <input type="number" x-model.number="size.price" step="0.01" min="0" placeholder="{{ __('Price offset') }}" required class="w-20 px-3 py-1.5 bg-slate-950 border border-slate-800 rounded-lg text-xs text-slate-100 focus:outline-none font-mono">
                                    <span class="text-xs text-slate-500 font-semibold">ج.م</span>
                                </div>
                                <button type="button" @click="removeSize(index)" class="p-1.5 rounded-lg text-rose-400 hover:bg-rose-500/10 transition-all">
                                    🗑️
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Extras Customization -->
                <div class="space-y-3 bg-slate-900/40 p-4 rounded-xl border border-slate-800">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-300">{{ __('Extras / Add-ons') }}</span>
                        <button type="button" @click="addExtra()" class="px-2.5 py-1 text-[10px] bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold rounded-lg border border-slate-700 transition-all">
                            ➕ {{ __('Add Extra') }}
                        </button>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(extra, index) in options.extras" :key="index">
                            <div class="flex flex-wrap md:flex-nowrap items-center gap-2 pb-2.5 border-b border-slate-800/60 last:border-0">
                                <input type="text" x-model="extra.name.ar" placeholder="مثال: جبنة إضافية" required class="flex-1 min-w-[100px] px-3 py-1.5 bg-slate-950 border border-slate-800 rounded-lg text-xs text-slate-100 placeholder-slate-600 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                <input type="text" x-model="extra.name.en" placeholder="{{ __('e.g. Extra Cheese') }}" required class="flex-1 min-w-[100px] px-3 py-1.5 bg-slate-950 border border-slate-800 rounded-lg text-xs text-slate-100 placeholder-slate-600 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                <div class="flex items-center gap-1.5">
                                    <input type="number" x-model.number="extra.price" step="0.01" min="0" placeholder="{{ __('Extra cost') }}" required class="w-20 px-3 py-1.5 bg-slate-950 border border-slate-800 rounded-lg text-xs text-slate-100 focus:outline-none font-mono">
                                    <span class="text-xs text-slate-500 font-semibold">ج.م</span>
                                </div>
                                <button type="button" @click="removeExtra(index)" class="p-1.5 rounded-lg text-rose-400 hover:bg-rose-500/10 transition-all">
                                    🗑️
                                </button>
                            </div>
                        </template>
                        <template x-if="!options.extras || options.extras.length === 0">
                            <p class="text-[10px] text-slate-500 italic text-center py-2">{{ __('No extras configured yet. Optional.') }}</p>
                        </template>
                    </div>
                </div>

            </div>

            <!-- Availability Toggle -->
            <div class="flex items-center gap-2">
                <input 
                    type="checkbox" 
                    name="is_available" 
                    id="is_available" 
                    value="1" 
                    {{ old('is_available', $item->is_available) ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-slate-700 text-amber-500 focus:ring-amber-500/30 bg-slate-900 focus:outline-none"
                >
                <label for="is_available" class="text-xs font-semibold text-slate-300 cursor-pointer">{{ __('Make available immediately') }}</label>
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
                    href="{{ route('admin.items.index') }}" 
                    class="px-6 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold text-xs transition-all"
                >
                    {{ __('Cancel') }}
                </a>
            </div>
        </form>
    </div>

</div>
@endsection
