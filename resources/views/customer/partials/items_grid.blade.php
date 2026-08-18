@forelse($items as $item)
    <div 
        @click="openDrawer({
            id: {{ $item->id }},
            name: {{ json_encode($item->name) }},
            translated_name: {{ json_encode($item->translated_name) }},
            description: {{ json_encode($item->description) }},
            translated_description: {{ json_encode($item->translated_description) }},
            price: {{ $item->price }},
            final_price: {{ $item->final_price }},
            has_discount: {{ $item->has_discount ? 'true' : 'false' }},
            discount_percentage: {{ $item->active_offer->discount_percentage ?? 'null' }},
            image: '{{ $item->image ? asset('storage/' . $item->image) : '' }}',
            options: {{ json_encode($item->options) }}
        })"
        class="glass hover:bg-slate-800/50 p-3 rounded-2xl cursor-pointer transition-all flex gap-3.5 items-center relative overflow-hidden group shadow-lg"
    >
        <!-- Image Section -->
        <div class="w-24 h-24 rounded-xl bg-slate-800 overflow-hidden flex-shrink-0 relative">
            @if($item->image)
                <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->translated_name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            @else
                <!-- Premium Fallback Gradient Placeholder -->
                <div class="w-full h-full bg-gradient-to-tr from-slate-800 to-slate-700 flex items-center justify-center text-slate-500 font-semibold text-xs">
                    🍔 {{ __('YUM') }}
                </div>
            @endif
            
            @if($item->has_discount && $item->active_offer && $item->active_offer->discount_percentage)
                <div class="absolute top-1 left-1 bg-rose-500 text-[10px] font-bold text-white px-2 py-0.5 rounded-full shadow" dir="ltr">
                    -{{ $item->active_offer->discount_percentage }}%
                </div>
            @endif
        </div>

        <!-- Content Details -->
        <div class="flex-grow flex flex-col justify-between h-24 py-1 min-w-0">
            <div>
                <h3 class="text-sm font-bold text-slate-100 truncate group-hover:text-amber-400 transition-colors">{{ $item->translated_name }}</h3>
                <p class="text-xs text-slate-400 line-clamp-2 mt-1 leading-relaxed font-light">{{ $item->translated_description }}</p>
            </div>

            <!-- Price Block -->
            <div class="flex items-baseline gap-2">
                @if($item->has_discount)
                    <span class="text-md font-extrabold text-amber-400">{{ $item->final_price }} {{ __('EGP') }}</span>
                    <span class="text-xs text-slate-500 line-through">{{ $item->price }} {{ __('EGP') }}</span>
                @else
                    <span class="text-md font-extrabold text-slate-200">{{ $item->price }} {{ __('EGP') }}</span>
                @endif
            </div>
        </div>

        <!-- Add Button / Badge -->
        <div class="flex-shrink-0 flex flex-col items-center justify-center pr-1">
            <button class="w-8 h-8 rounded-full bg-slate-800 hover:bg-amber-400 group-hover:bg-amber-400 text-slate-400 group-hover:text-slate-900 transition-all flex items-center justify-center shadow">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
            </button>
        </div>
    </div>
@empty
    <div class="text-center py-10 text-slate-500 col-span-full">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-slate-600 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
        </svg>
        <p class="text-sm font-semibold">{{ __('No dishes found.') }}</p>
        <p class="text-xs text-slate-600 mt-1">{{ __('Try searching for something else') }}</p>
    </div>
@endforelse
