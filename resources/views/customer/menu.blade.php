@extends('layouts.customer')

@section('body_attrs')
x-data="customerMenuApp()"
@endsection

    @section('content')
    <div class="space-y-6">

        @php
        $googleReviewLink = '';
        if (!empty($settings['google_place_id'])) {
        $cleanId = $settings['google_place_id'];
        if (\Illuminate\Support\Str::startsWith($cleanId, ['http://', 'https://'])) {
        $googleReviewLink = $cleanId;
        } else {
        $googleReviewLink = 'https://search.google.com/local/writereview?placeid=' . urlencode($cleanId);
        }
        }
        @endphp

        @if(!empty($googleReviewLink))
        <!-- Google Review CTA -->
        <div class="mb-5">
            <a href="{{ $googleReviewLink }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-3 w-full py-4 rounded-2xl bg-gradient-to-r from-slate-800 to-slate-900 border border-slate-700/80 shadow-lg hover:border-amber-500/50 hover:shadow-amber-500/10 transition-all group" dir="rtl">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-amber-400 group-hover:scale-110 transition-transform" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                </svg>
                <span class="text-sm font-bold text-slate-200">قيّمنا بـ 5 نجوم على جوجل</span>
            </a>
        </div>
        @endif

        <!-- Search Section -->
        <div class="mb-5">
            <form action="{{ route('menu.index') }}" method="GET" class="relative" @submit.prevent>
                <input
                    type="text"
                    x-model.debounce.300ms="searchQuery"
                    placeholder="{{ __('Search delicious food...') }}"
                    class="w-full pl-10 pr-4 py-3 bg-slate-800/80 border border-slate-700/80 rounded-2xl text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all shadow-inner">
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
                :class="activeCategory === '' ? 'bg-gradient-to-r from-primary-500 to-amber-500 text-slate-900 font-bold' : 'bg-slate-800/60 hover:bg-slate-800 text-slate-300'">
                🍽️ {{ __('All Items') }}
            </a>
            @foreach($categories as $cat)
            <a
                href="{{ route('menu.index', array_merge(request()->only('search'), ['category' => $cat->id])) }}"
                @click.prevent="activeCategory = '{{ $cat->id }}'"
                class="whitespace-nowrap px-4 py-2 rounded-xl text-xs font-semibold transition-all shadow-md flex-shrink-0 flex items-center gap-1.5"
                :class="activeCategory == '{{ $cat->id }}' ? 'bg-gradient-to-r from-primary-500 to-amber-500 text-slate-900 font-bold' : 'bg-slate-800/60 hover:bg-slate-800 text-slate-300'">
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
        <div class="relative min-h-[200px] pb-24">
            <!-- Loading Overlay -->
            <div x-show="loading" class="absolute inset-0 bg-slate-950/20 backdrop-blur-[1px] flex items-center justify-center z-10 transition-opacity" x-cloak>
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-amber-500"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" :class="loading ? 'opacity-40 pointer-events-none' : ''" id="items-grid">
                @include('customer.partials.items_grid')
            </div>
        </div>



        <!-- Item Customization Sliding Drawer -->
        <div
            x-show="isDrawerOpen"
            class="fixed inset-0 z-50 overflow-hidden"
            x-cloak
            style="display: none;">
            <div
                x-show="isDrawerOpen"
                @click="isDrawerOpen = false"
                class="absolute inset-0 bg-black/75 backdrop-blur-sm"></div>

            <div class="absolute bottom-0 inset-x-0 max-w-md mx-auto z-50">
                <div
                    x-show="isDrawerOpen"
                    class="glass-premium rounded-t-3xl overflow-hidden max-h-[85vh] flex flex-col pb-6 text-slate-200">
                    <div class="h-1.5 w-12 bg-slate-700/80 rounded-full mx-auto my-3 cursor-pointer" @click="isDrawerOpen = false"></div>

                    <div class="flex-1 min-h-0 overflow-y-auto px-6 space-y-5 pb-20">
                        <div class="relative w-full h-56 rounded-2xl overflow-hidden bg-slate-800 shadow-md">
                            <template x-if="selectedItem && selectedItem.image">
                                <img :src="selectedItem.image" :alt="selectedItem.translated_name" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!selectedItem || !selectedItem.image">
                                <div class="w-full h-full bg-gradient-to-tr from-slate-800 to-slate-700 flex items-center justify-center text-slate-500 font-semibold text-lg">
                                    🍔 {{ __('YUMMY FOOD') }}
                                </div>
                            </template>
                            <button @click="isDrawerOpen = false" class="absolute top-3 right-3 w-8 h-8 rounded-full bg-slate-900/60 backdrop-blur-md text-white flex items-center justify-center hover:bg-slate-900">
                                ✕
                            </button>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-xl font-bold text-slate-50" x-text="selectedItem ? selectedItem.translated_name : ''"></h2>
                            </div>
                            <p class="text-sm text-slate-400 leading-relaxed font-light mt-2" x-text="selectedItem ? selectedItem.translated_description : ''"></p>
                        </div>

                        <!-- Sizes -->
                        <template x-if="selectedItem && selectedItem.options && selectedItem.options.sizes && selectedItem.options.sizes.length > 0">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-300 border-b border-slate-800 pb-2 mb-3">{{ __('Select Size') }}</h3>
                                <div class="grid grid-cols-2 gap-3">
                                    <template x-for="(size, index) in selectedItem.options.sizes" :key="index">
                                        <label
                                            class="relative flex flex-col p-3 rounded-xl border border-slate-700/80 bg-slate-800/30 cursor-pointer hover:bg-slate-800/70 hover:border-amber-500/50 transition-all text-center"
                                            :class="selectedSizePrice === parseFloat(size.price) ? 'border-amber-500 bg-amber-500/10 text-amber-400' : ''">
                                            <input
                                                type="radio"
                                                name="size_options"
                                                :value="parseFloat(size.price)"
                                                :checked="index === 0"
                                                @change="selectedSize = size; selectedSizePrice = parseFloat(size.price)"
                                                class="sr-only">
                                            <span class="text-xs font-semibold" x-text="size.name['{{ app()->getLocale() }}'] || size.name['en'] || size.name"></span>
                                            <span class="text-xs text-amber-500/90 font-bold mt-1" x-text="'+' + parseFloat(size.price).toFixed(2) + ' {{ __('EGP') }}'"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- Extras -->
                        <template x-if="selectedItem && selectedItem.options && selectedItem.options.extras && selectedItem.options.extras.length > 0">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-300 border-b border-slate-800 pb-2 mb-3">{{ __('Add Extras') }}</h3>
                                <div class="space-y-2">
                                    <template x-for="(extra, index) in selectedItem.options.extras" :key="index">
                                        <div
                                            @click="toggleExtra(extra)"
                                            class="flex items-center justify-between p-3 rounded-xl border border-slate-700/80 bg-slate-800/30 hover:bg-slate-800/60 cursor-pointer transition-all"
                                            :class="selectedExtras.some(e => (e.name.en || e.name) === (extra.name.en || extra.name)) ? 'border-amber-500 bg-amber-500/10 text-amber-400' : ''">
                                            <div class="flex items-center gap-3">
                                                <!-- Custom Premium Checkbox -->
                                                <div class="w-4.5 h-4.5 rounded-lg border flex items-center justify-center transition-all duration-200"
                                                    :class="selectedExtras.some(e => (e.name.en || e.name) === (extra.name.en || extra.name)) ? 'bg-amber-500 border-amber-500 text-slate-950 shadow-md shadow-amber-500/20' : 'border-slate-600 bg-slate-900/50'">
                                                    <svg x-show="selectedExtras.some(e => (e.name.en || e.name) === (extra.name.en || extra.name))" xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 font-bold" viewBox="0 0 20 20" fill="currentColor" x-cloak>
                                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                                    </svg>
                                                </div>
                                                <span class="text-xs font-semibold" x-text="extra.name['{{ app()->getLocale() }}'] || extra.name['en'] || extra.name"></span>
                                            </div>
                                            <span class="text-xs text-amber-500/90 font-bold" x-text="'+' + parseFloat(extra.price).toFixed(2) + ' {{ __('EGP') }}'"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="absolute bottom-0 inset-x-0 glass border-t border-slate-800 px-6 py-4 flex items-center justify-between shadow-2xl rounded-t-xl z-50">
                        <div>
                            <p class="text-[10px] text-slate-400 uppercase tracking-wider">{{ __('Total Price') }}</p>
                            <p class="text-lg font-extrabold text-amber-400"><span x-text="totalPrice + ' {{ __('EGP') }}'"></span></p>
                        </div>
                        <button @click="addItemToCart()" class="px-6 py-3 rounded-xl bg-gradient-to-r from-primary-500 to-amber-500 text-slate-900 font-bold text-xs shadow-lg hover:shadow-primary-500/20 active:scale-95 transition-all">
                            ⚡ {{ __('Add to Order') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Checkout & Order Drawer -->
        <div x-show="checkoutDrawerOpen" class="fixed inset-0 z-50 overflow-hidden" style="display: none;" x-cloak>
            <div @click="checkoutDrawerOpen = false" class="absolute inset-0 bg-black/80 backdrop-blur-sm"></div>

            <div class="absolute bottom-0 inset-x-0 max-w-md mx-auto z-50">
                <div class="glass-premium rounded-t-3xl p-6 text-slate-200 max-h-[90vh] flex flex-col space-y-4">

                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-2">
                            🛒 <span>{{ __('Review Cart & Checkout') }}</span>
                        </h3>
                        <button @click="checkoutDrawerOpen = false" class="text-slate-400 hover:text-slate-100 font-bold text-lg">✕</button>
                    </div>

                    <!-- Order Type Tabs -->
                    <div class="grid grid-cols-3 gap-2 bg-slate-900/90 p-1.5 rounded-xl border border-slate-800 text-xs font-bold">
                        <button @click="orderType = 'dine_in'" :class="orderType === 'dine_in' ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-400'" class="py-2 rounded-lg text-center transition-all">🍽️ {{ __('Dine-in') }}</button>
                        <button @click="orderType = 'takeaway'" :class="orderType === 'takeaway' ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-400'" class="py-2 rounded-lg text-center transition-all">🥡 {{ __('Takeaway') }}</button>
                        <button @click="orderType = 'delivery'" :class="orderType === 'delivery' ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-400'" class="py-2 rounded-lg text-center transition-all">🛵 {{ __('Delivery') }}</button>
                    </div>

                    <!-- Inputs by Type -->
                    <div class="space-y-3">
                        <!-- Customer Information -->
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Customer Name') }} <span class="text-rose-500">*</span></label>
                                <input type="text" x-model="customerName" placeholder="{{ __('Your Name') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Phone Number') }} <span class="text-rose-500">*</span></label>
                                <input type="tel" x-model="customerPhone" placeholder="{{ __('Your Phone') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-100">
                            </div>
                        </div>

                        <template x-if="orderType === 'dine_in'">
                            <div>
                                <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Table Number') }}</label>
                                @if(!empty($tableNumber))
                                <div class="w-full bg-slate-900/50 border border-slate-800/80 rounded-xl px-3 py-2.5 text-xs text-amber-400 font-bold flex items-center justify-between animate-pulse">
                                    <span>🍽️ {{ __('Table') }} #{{ $tableNumber }}</span>
                                    <span class="text-[10px] text-slate-500 font-normal">({{ __('QR Code Scanned') }})</span>
                                </div>
                                @else
                                <select x-model="tableNumber" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-100">
                                    <option value="">-- {{ __('Choose Table') }} --</option>
                                    @foreach($tables as $t)
                                    <option value="{{ $t->table_number }}">{{ __('Table') }} {{ $t->table_number }} ({{ $t->floor ? $t->floor->name : '' }})</option>
                                    @endforeach
                                </select>
                                @endif
                            </div>
                        </template>

                        <template x-if="orderType === 'delivery'">
                            <div class="space-y-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Delivery Address') }} *</label>
                                    <input type="text" x-model="deliveryAddress" placeholder="{{ __('Street, Building, Apartment...') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-100 focus:outline-none focus:border-amber-500">
                                </div>
                                <div class="p-2.5 rounded-xl bg-cyan-950/30 border border-cyan-800/40 text-xs flex items-center justify-between">
                                    <span class="text-cyan-300 flex items-center gap-1.5 font-semibold">
                                        <span>🛵</span>
                                        <span>{{ __('Delivery Fee:') }}</span>
                                    </span>
                                    <span class="text-amber-300 font-bold text-[11.5px] bg-amber-500/10 px-2.5 py-1 rounded-lg border border-amber-500/20">
                                        {{ __('Determined by restaurant') }}
                                    </span>
                                </div>
                            </div>
                        </template>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Order Notes (e.g. "الرجاء عدم وضع كاتشب")') }}</label>
                            <input type="text" x-model="specialInstructions" placeholder="{{ __('Special instructions for kitchen...') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-100">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Payment Method') }}</label>
                            <div class="grid grid-cols-3 gap-2 text-xs font-bold">
                                <button @click="paymentMethod = 'cash'" :class="paymentMethod === 'cash' ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500' : 'bg-slate-900 text-slate-400 border-slate-800'" class="py-2 border rounded-xl">💵 {{ __('Cash') }}</button>
                                <button @click="paymentMethod = 'card'" :class="paymentMethod === 'card' ? 'bg-blue-500/20 text-blue-400 border-blue-500' : 'bg-slate-900 text-slate-400 border-slate-800'" class="py-2 border rounded-xl">💳 {{ __('Card POS') }}</button>
                                <button @click="paymentMethod = 'online'" :class="paymentMethod === 'online' ? 'bg-purple-500/20 text-purple-400 border-purple-500' : 'bg-slate-900 text-slate-400 border-slate-800'" class="py-2 border rounded-xl">🌐 {{ __('Online') }}</button>
                            </div>
                        </div>
                    </div>

                    <!-- Items Cart Summary -->
                    <div class="flex-grow overflow-y-auto max-h-48 divide-y divide-slate-800/80 bg-slate-950/60 p-3 rounded-2xl border border-slate-800 space-y-2">
                        <template x-for="(item, index) in cart" :key="index">
                            <div class="pt-2 first:pt-0 flex items-center justify-between">
                                <div>
                                    <span class="font-bold text-xs text-slate-100" x-text="item.name"></span>
                                    <span class="block text-[10px] text-amber-400 font-mono" x-text="item.price.toFixed(2) + ' {{ __('EGP') }}'"></span>
                                    <template x-if="item.size"><span class="text-[10px] text-amber-300 block" x-text="'📏 {{ __('Size') }}: ' + item.size"></span></template>
                                    <template x-if="item.modifiers && item.modifiers.length > 0"><span class="text-[10px] text-emerald-400 block" x-text="'➕ {{ __('Extras') }}: ' + item.modifiers.join(', ')"></span></template>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button @click="updateCartQty(index, -1)" class="w-6 h-6 rounded bg-slate-800 text-slate-300 flex items-center justify-center text-xs font-bold">-</button>
                                    <span class="text-xs font-bold text-slate-100 w-4 text-center" x-text="item.quantity"></span>
                                    <button @click="updateCartQty(index, 1)" class="w-6 h-6 rounded bg-slate-800 text-slate-300 flex items-center justify-center text-xs font-bold">+</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Footer Checkout Action -->
                    <div class="pt-3 border-t border-slate-800 space-y-2.5">
                        <div class="space-y-1 text-xs">
                            <div class="flex justify-between text-slate-400">
                                <span>{{ __('Subtotal:') }}</span>
                                <span class="font-mono text-slate-200" x-text="getCartSubtotal().toFixed(2) + ' {{ __('EGP') }}'"></span>
                            </div>
                            <template x-if="getCartTax() > 0">
                                <div class="flex justify-between text-slate-400">
                                    <span>{{ __('Tax / VAT:') }}</span>
                                    <span class="font-mono text-slate-200" x-text="getCartTax().toFixed(2) + ' {{ __('EGP') }}'"></span>
                                </div>
                            </template>
                            <template x-if="orderType === 'delivery'">
                                <div class="flex justify-between items-center text-slate-300">
                                    <span class="flex items-center gap-1 text-cyan-400 font-medium">
                                        <span>🛵</span>
                                        <span>{{ __('Delivery Fee:') }}</span>
                                    </span>
                                    <template x-if="getDeliveryFee() > 0">
                                        <span class="font-mono font-bold text-amber-400" x-text="getDeliveryFee().toFixed(2) + ' {{ __('EGP') }}'"></span>
                                    </template>
                                    <template x-if="getDeliveryFee() <= 0">
                                        <span class="text-[11px] text-amber-300 font-bold bg-amber-500/10 px-2 py-0.5 rounded-lg border border-amber-500/20">{{ __('Determined by restaurant') }}</span>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <div class="pt-2 border-t border-slate-800 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] text-slate-400 block">{{ __('Total Amount:') }}</span>
                                <span class="text-lg font-extrabold text-amber-400 font-mono" x-text="getCartTotal().toFixed(2) + ' {{ __('EGP') }}'"></span>
                            </div>

                            <button
                                @click="submitCustomerOrder()"
                                :disabled="cart.length === 0 || submittingOrder"
                                class="px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-50 text-slate-950 font-extrabold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2 cursor-pointer">
                                <span x-show="!submittingOrder">⚡ {{ __('Send Order to Kitchen') }}</span>
                                <span x-show="submittingOrder">⏳ {{ __('Submitting...') }}</span>
                            </button>
                        </div>
                    </div>

                </div>
    </div>
</div>

<script>
function customerMenuApp() {
    return {
        searchQuery: '{{ request('search') }}',
        activeCategory: '{{ request('category', '') }}',
        isDrawerOpen: false,
        checkoutDrawerOpen: false,
        selectedItem: null,
        selectedSize: null,
        selectedSizePrice: 0,
        selectedExtras: [],
        selectedExtrasPrice: 0,
        basePrice: 0,
        loading: false,

        // Cart & Checkout State
        cart: [],
        orderType: '{{ !empty($tableNumber) ? 'dine_in' : 'dine_in' }}',
        tableNumber: '{{ $tableNumber ?? '' }}',
        deliveryAddress: '',
        specialInstructions: '',
        paymentMethod: 'cash',
        submittingOrder: false,
        customerName: localStorage.getItem('customer_name') || '',
        customerPhone: localStorage.getItem('customer_phone') || '',
        taxRate: {{ (float) ($settings['tax_rate'] ?? 15) }},
        defaultDeliveryFee: {{ (float) ($settings['delivery_fee'] ?? 0) }},

        init() {
            this.$watch('searchQuery', () => this.fetchItems());
            this.$watch('activeCategory', () => this.fetchItems());

            // Prevent body scroll when drawers are open
            this.$watch('isDrawerOpen', value => {
                if (value) {
                    document.body.classList.add('overflow-hidden');
                } else if (!this.checkoutDrawerOpen) {
                    document.body.classList.remove('overflow-hidden');
                }
            });

            this.$watch('checkoutDrawerOpen', value => {
                if (value) {
                    document.body.classList.add('overflow-hidden');
                } else if (!this.isDrawerOpen) {
                    document.body.classList.remove('overflow-hidden');
                }
            });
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
            this.selectedSize = null;
            this.selectedSizePrice = 0;
            this.selectedExtras = [];
            this.selectedExtrasPrice = 0;
            this.isDrawerOpen = true;

            if (item.options && item.options.sizes && item.options.sizes.length > 0) {
                this.selectedSize = item.options.sizes[0];
                this.selectedSizePrice = parseFloat(item.options.sizes[0].price);
            }
        },

        toggleExtra(extra) {
            let index = this.selectedExtras.findIndex(e => (e.name.en || e.name) === (extra.name.en || extra.name));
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
        },

        addItemToCart() {
            if (!this.selectedItem) return;
            let itemPrice = parseFloat(this.totalPrice);
            let sizeName = this.selectedSize ? (this.selectedSize.name['{{ app()->getLocale() }}'] || this.selectedSize.name['en'] || this.selectedSize.name) : null;
            let extrasList = this.selectedExtras.map(e => (e.name['{{ app()->getLocale() }}'] || e.name['en'] || e.name));
            let itemName = this.selectedItem.translated_name || this.selectedItem.name;

            this.cart.push({
                item_id: this.selectedItem.id,
                name: itemName,
                price: itemPrice,
                quantity: 1,
                size: sizeName,
                modifiers: extrasList
            });

            this.isDrawerOpen = false;
        },

        updateCartQty(index, change) {
            this.cart[index].quantity += change;
            if (this.cart[index].quantity <= 0) {
                this.cart.splice(index, 1);
            }
        },

        getCartSubtotal() {
            return this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        },

        getCartTax() {
            return this.getCartSubtotal() * (this.taxRate / 100);
        },

        getDeliveryFee() {
            return (this.orderType === 'delivery') ? (parseFloat(this.defaultDeliveryFee) || 0) : 0;
        },

        getCartTotal() {
            return this.getCartSubtotal() + this.getCartTax() + this.getDeliveryFee();
        },

        async submitCustomerOrder() {
            if (this.cart.length === 0) return;
            this.submittingOrder = true;

            if (!this.customerName.trim()) {
                alert('⚠️ ' + '{{ __('Please enter your name') }}');
                this.submittingOrder = false;
                return;
            }
            if (!this.customerPhone.trim()) {
                alert('⚠️ ' + '{{ __('Please enter your phone number') }}');
                this.submittingOrder = false;
                return;
            }
            if (this.orderType === 'delivery' && !this.deliveryAddress.trim()) {
                alert('⚠️ ' + '{{ __('Please enter delivery address') }}');
                this.submittingOrder = false;
                return;
            }

            try {
                let tokenEl = document.querySelector('meta[name="csrf-token"]');
                let csrfToken = tokenEl ? tokenEl.getAttribute('content') : '{{ csrf_token() }}';

                let res = await fetch('{{ route('menu.order.submit') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        type: this.orderType,
                        table_number: this.tableNumber || null,
                        delivery_address: this.deliveryAddress || null,
                        special_instructions: this.specialInstructions || null,
                        payment_method: this.paymentMethod,
                        customer_name: this.customerName,
                        customer_phone: this.customerPhone,
                        items: this.cart
                    })
                });

                let data = await res.json();
                if (data.success && data.redirect_url) {
                    localStorage.setItem('customer_name', this.customerName);
                    localStorage.setItem('customer_phone', this.customerPhone);
                    this.cart = [];
                    window.location.href = data.redirect_url;
                } else {
                    alert('⚠️ ' + '{{ __('Error:') }} ' + (data.message || '{{ __('Could not submit order') }}'));
                }
            } catch (err) {
                alert('⚠️ ' + '{{ __('Server connection error') }}');
            } finally {
                this.submittingOrder = false;
            }
        }
    };
}
</script>
@endsection