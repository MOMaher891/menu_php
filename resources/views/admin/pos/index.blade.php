@extends('layouts.admin')

@section('content')
<div x-data="posApp()" class="min-h-[calc(100vh-4.5rem)] lg:h-[calc(100vh-6rem)] flex flex-col lg:flex-row gap-3 lg:gap-4 lg:overflow-hidden pb-4 lg:pb-0" x-cloak>

    <!-- Mobile Navigation Switcher (Menu vs Cart) -->
    <div class="lg:hidden flex items-center bg-slate-900/80 p-1.5 rounded-xl border border-slate-800 text-xs font-bold shrink-0 shadow-sm">
        <button 
            @click="mobileTab = 'menu'" 
            class="flex-1 py-2.5 rounded-lg transition-all text-center flex items-center justify-center gap-2 cursor-pointer"
            :class="mobileTab === 'menu' ? 'bg-amber-500 text-slate-950 shadow-md font-extrabold' : 'text-slate-400 hover:text-slate-200'"
        >
            <span>🍔 {{ __('Menu & Items') }}</span>
        </button>
        <button 
            @click="mobileTab = 'cart'" 
            class="flex-1 py-2.5 rounded-lg transition-all text-center flex items-center justify-center gap-2 cursor-pointer relative"
            :class="mobileTab === 'cart' ? 'bg-amber-500 text-slate-950 shadow-md font-extrabold' : 'text-slate-400 hover:text-slate-200'"
        >
            <span>🛒 {{ __('Cart & Checkout') }}</span>
            <span x-show="cart.length > 0" 
                class="px-2 py-0.5 rounded-full bg-rose-500 text-white font-extrabold text-[10px] flex items-center justify-center border border-slate-900 shadow animate-pulse"
                x-text="cart.reduce((sum, item) => sum + item.quantity, 0)"
                x-cloak
            ></span>
        </button>
    </div>

    <!-- Left Main: Menu & Items Touch Interface -->
    <div :class="mobileTab === 'menu' ? 'flex' : 'hidden lg:flex'" class="flex-grow flex-col min-w-0 card-glass rounded-2xl border border-slate-800 p-3 sm:p-4 space-y-3 sm:space-y-4 overflow-hidden h-[calc(100vh-9.5rem)] lg:h-full">
        
        <!-- Category Filter Carousel/Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2 pt-1 border-b border-slate-800 scrollbar-none shrink-0">
            <button 
                @click="selectedCategory = null"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap"
                :class="selectedCategory === null ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-slate-900 text-slate-300 hover:bg-slate-800'"
            >
                🌟 {{ __('All Items') }}
            </button>
            <template x-for="cat in categories" :key="cat.id">
                <button 
                    @click="selectedCategory = cat.id"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap"
                    :class="selectedCategory === cat.id ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-slate-900 text-slate-300 hover:bg-slate-800'"
                    x-text="getCatName(cat)"
                ></button>
            </template>
        </div>

        <!-- Search Bar -->
        <div class="relative shrink-0">
            <input 
                type="text" 
                x-model="searchQuery"
                placeholder="{{ __('Search items...') }}"
                class="w-full bg-slate-900/80 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-500"
            >
        </div>

        <!-- Touchscreen Item Grid -->
        <div class="flex-grow overflow-y-auto grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-3 p-1 content-start">
            <template x-for="item in filteredItems()" :key="item.id">
                <div 
                    @click="handleItemClick(item)"
                    class="cursor-pointer group p-2.5 sm:p-3 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-amber-500/50 hover:bg-slate-800/60 transition-all flex flex-col justify-between text-start relative active:scale-95"
                >
                    <!-- Image & Discount Badge Overlay -->
                    <div class="relative w-full h-20 sm:h-24 mb-2 overflow-hidden rounded-xl bg-slate-800/50 shrink-0">
                        <template x-if="item.image">
                            <img :src="'/storage/' + item.image" class="w-full h-full object-cover group-hover:scale-105 transition-transform" alt="{{ __('Item') }}">
                        </template>
                        <template x-if="!item.image">
                            <div class="w-full h-full flex items-center justify-center text-xl sm:text-2xl">🍔</div>
                        </template>

                        <!-- Compact Discount Badge -->
                        <template x-if="item.has_discount">
                            <span class="absolute top-1.5 ltr:left-1.5 rtl:right-1.5 px-1.5 py-0.5 rounded-md bg-rose-600 text-white text-[10px] font-extrabold shadow-md z-10 w-fit whitespace-nowrap" dir="ltr" x-text="'-' + Math.round(((parseFloat(item.price) - parseFloat(item.final_price)) / parseFloat(item.price)) * 100) + '%'">
                            </span>
                        </template>
                    </div>

                    <!-- Item Details -->
                    <div class="w-full space-y-1 my-1">
                        <span class="block font-bold text-xs sm:text-sm text-slate-100 line-clamp-1" x-text="getItemName(item)"></span>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <template x-if="item.has_discount">
                                <span class="text-[10px] line-through text-slate-500 font-mono" x-text="parseFloat(item.price).toFixed(2)"></span>
                            </template>
                            <span class="text-xs font-extrabold text-amber-400 font-mono" x-text="(item.final_price ? parseFloat(item.final_price) : parseFloat(item.price)).toFixed(2) + ' {{ __('EGP') }}'"></span>
                        </div>
                    </div>

                    <!-- Footer Action -->
                    <div class="w-full mt-2 pt-1.5 border-t border-slate-800/60 flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-300 group-hover:text-amber-400 transition-colors" x-text="hasOptions(item) ? '+ {{ __('Options') }} ✨' : '+ {{ __('Add') }}'"></span>
                        <span class="text-sm">🛒</span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Right Sidebar: Cart & POS Checkout -->
    <div id="pos-cart-section" :class="mobileTab === 'cart' ? 'flex' : 'hidden lg:flex'" class="w-full lg:w-80 xl:w-96 flex-col card-glass rounded-2xl border border-slate-800 p-3 sm:p-4 space-y-3 sm:space-y-4 shrink-0 overflow-y-auto max-h-[calc(100vh-9.5rem)] lg:max-h-none lg:overflow-visible">
        
        <!-- Order Type Selection -->
        <div class="grid grid-cols-3 gap-2 bg-slate-900/80 p-1.5 rounded-xl border border-slate-800 text-xs font-bold">
            <button @click="orderType = 'dine_in'" :class="orderType === 'dine_in' ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-400 hover:text-slate-200'" class="py-2 rounded-lg transition-all text-center">
                🍽️ {{ __('Dine-in') }}
            </button>
            <button @click="orderType = 'takeaway'" :class="orderType === 'takeaway' ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-400 hover:text-slate-200'" class="py-2 rounded-lg transition-all text-center">
                🥡 {{ __('Takeaway') }}
            </button>
            <button @click="orderType = 'delivery'" :class="orderType === 'delivery' ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-400 hover:text-slate-200'" class="py-2 rounded-lg transition-all text-center">
                🛵 {{ __('Delivery') }}
            </button>
        </div>

        <!-- Conditional Context: Table / Customer -->
        <div class="space-y-2 text-xs">
            <!-- Customer Search (Always Visible) -->
            <div class="space-y-2">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-400 mb-1">{{ __('Customer Phone (Optional)') }}</label>
                    <input type="text" x-model="customerPhoneInput" @input="searchCustomer" placeholder="{{ __('Search or add phone...') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-500">
                </div>
                
                <template x-if="customerPhoneInput && !customerFound">
                    <div class="mt-2 animate-fade-in">
                        <label class="block text-[11px] font-semibold text-amber-400 mb-1">✨ {{ __('New Customer Name') }}</label>
                        <input type="text" x-model="customerNameInput" placeholder="{{ __('Enter customer name...') }}" class="w-full bg-slate-900 border border-amber-500/50 rounded-xl px-3 py-2 text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-500 shadow-[0_0_10px_rgba(245,158,11,0.1)]">
                    </div>
                </template>
                
                <template x-if="customerFound">
                    <div class="mt-2 p-2 bg-emerald-500/10 border border-emerald-500/20 rounded-xl flex items-center gap-2 animate-fade-in">
                        <div class="w-8 h-8 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 text-lg">👤</div>
                        <div>
                            <span class="text-xs text-emerald-400 font-bold block" x-text="customerFound.name"></span>
                            <span class="text-[10px] text-slate-400 block">{{ __('Existing Customer') }}</span>
                        </div>
                    </div>
                </template>
            </div>

            <template x-if="orderType === 'dine_in'">
                <div class="mt-2">
                    <label class="block text-[11px] font-semibold text-slate-400 mb-1">{{ __('Select Dining Table') }}</label>
                    <select x-model="selectedTableId" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-slate-100">
                        <option value="">-- {{ __('Choose Table') }} --</option>
                        @foreach($floors as $fl)
                            <optgroup label="{{ $fl->name }}">
                                @foreach($fl->tables as $t)
                                    <option value="{{ $t->id }}">{{ __('Table') }} {{ $t->table_number }} ({{ $t->status }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
            </template>

            <template x-if="orderType === 'delivery'">
                <div class="mt-2">
                    <label class="block text-[11px] font-semibold text-slate-400 mb-1">{{ __('Delivery Address') }}</label>
                    <input type="text" x-model="deliveryAddress" placeholder="{{ __('Delivery Address...') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-slate-100 placeholder-slate-500">
                </div>
            </template>
        </div>

        <!-- Special Instructions / Notes -->
        <div>
            <input type="text" x-model="orderNotes" placeholder="{{ __('Order notes / Captain instructions...') }}" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-1.5 text-xs text-slate-200 placeholder-slate-500 focus:outline-none focus:border-amber-500">
        </div>

        <!-- Cart Items List -->
        <div class="min-h-[160px] max-h-[260px] lg:max-h-none lg:flex-grow overflow-y-auto divide-y divide-slate-800/60 bg-slate-950/40 rounded-2xl border border-slate-800 p-3 space-y-2 shrink-0 lg:shrink">
            <template x-if="cart.length === 0">
                <div class="h-full min-h-[130px] flex flex-col items-center justify-center text-slate-500 text-xs py-6">
                    <span class="text-2xl">🛒</span>
                    <span class="mt-1 font-semibold">{{ __('Cart is empty') }}</span>
                </div>
            </template>

            <template x-for="(item, index) in cart" :key="index">
                <div class="py-2.5 first:pt-0">
                    <div class="flex items-center justify-between">
                        <div class="space-y-0.5">
                            <span class="block font-bold text-xs text-slate-100" x-text="item.name"></span>
                            <span class="block text-xs text-amber-400 font-mono font-bold" x-text="item.price.toFixed(2) + ' {{ __('EGP') }}'"></span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button @click="updateQty(index, -1)" class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-slate-200 flex items-center justify-center text-xs font-extrabold transition-colors cursor-pointer active:scale-95">-</button>
                            <span class="text-xs font-extrabold text-amber-400 w-5 text-center font-mono" x-text="item.quantity"></span>
                            <button @click="updateQty(index, 1)" class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-slate-200 flex items-center justify-center text-xs font-extrabold transition-colors cursor-pointer active:scale-95">+</button>
                        </div>
                    </div>

                    <!-- Size details -->
                    <template x-if="item.size">
                        <div class="text-[10px] text-amber-300 mt-1 font-medium bg-amber-500/10 px-2 py-0.5 rounded-md inline-block border border-amber-500/20">
                            📏 {{ __('Size') }}: <span class="font-bold" x-text="item.size"></span>
                        </div>
                    </template>

                    <!-- Extras details -->
                    <template x-if="item.modifiers && item.modifiers.length > 0">
                        <div class="text-[10px] text-emerald-400 mt-1 font-medium flex flex-wrap items-center gap-1">
                            <span>➕ {{ __('Extras') }}:</span>
                            <template x-for="mod in item.modifiers">
                                <span class="bg-slate-800 px-1.5 py-0.5 rounded-md text-[10px] text-slate-200 border border-slate-700 font-semibold" x-text="getOptionLabel(mod)"></span>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <!-- Summary & Payment -->
        <div class="space-y-3 pt-2 border-t border-slate-800">
            <div class="space-y-1 text-xs">
                <div class="flex justify-between text-slate-400"><span>{{ __('Subtotal:') }}</span> <span x-text="getSubtotal().toFixed(2) + ' {{ __('EGP') }}'"></span></div>
                <div class="flex justify-between text-slate-400"><span>{{ __('Tax') }} (<span x-text="taxRate"></span>%):</span> <span x-text="getTax().toFixed(2) + ' {{ __('EGP') }}'"></span></div>
                <div class="flex justify-between font-extrabold text-base text-slate-100 pt-1 border-t border-slate-800">
                    <span>{{ __('Total:') }}</span>
                    <span class="text-amber-400" x-text="getTotal().toFixed(2) + ' {{ __('EGP') }}'"></span>
                </div>
            </div>

            <!-- Payment Method Buttons -->
            <div class="grid grid-cols-2 gap-2 text-[10px] font-bold">
                <button @click="paymentMethod = 'Cash'" :class="paymentMethod === 'Cash' ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/40' : 'bg-slate-900 text-slate-400 border-slate-800'" class="py-2 border rounded-xl transition-all">💵 {{ __('Cash') }}</button>
                <button @click="paymentMethod = 'Visa/Mastercard'" :class="paymentMethod === 'Visa/Mastercard' ? 'bg-blue-500/20 text-blue-400 border-blue-500/40' : 'bg-slate-900 text-slate-400 border-slate-800'" class="py-2 border rounded-xl transition-all">💳 {{ __('Visa/Mastercard') }}</button>
                <button @click="paymentMethod = 'Paymob'" :class="paymentMethod === 'Paymob' ? 'bg-indigo-500/20 text-indigo-400 border-indigo-500/40' : 'bg-slate-900 text-slate-400 border-slate-800'" class="py-2 border rounded-xl transition-all">💳 {{ __('Paymob') }}</button>
                <button @click="paymentMethod = 'Fawry'" :class="paymentMethod === 'Fawry' ? 'bg-amber-500/20 text-amber-400 border-amber-500/40' : 'bg-slate-900 text-slate-400 border-slate-800'" class="py-2 border rounded-xl transition-all">🧾 {{ __('Fawry') }}</button>
                <button @click="paymentMethod = 'Vodafone Cash/E-Wallets'" :class="paymentMethod === 'Vodafone Cash/E-Wallets' ? 'bg-red-500/20 text-red-400 border-red-500/40' : 'bg-slate-900 text-slate-400 border-slate-800'" class="py-2 border rounded-xl transition-all">📱 {{ __('Vodafone Cash') }}</button>
                <button @click="paymentMethod = 'InstaPay'" :class="paymentMethod === 'InstaPay' ? 'bg-violet-500/20 text-violet-400 border-violet-500/40' : 'bg-slate-900 text-slate-400 border-slate-800'" class="py-2 border rounded-xl transition-all">⚡ {{ __('InstaPay') }}</button>
            </div>

            <!-- Submit Button -->
            <button 
                @click="submitPosOrder()" 
                :disabled="cart.length === 0 || submitting"
                class="w-full py-3 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-50 text-slate-950 font-extrabold text-sm shadow-lg shadow-amber-500/20 transition-all flex items-center justify-center gap-2"
            >
                <span x-show="!submitting">⚡ {{ __('Place Order & Send to Kitchen') }}</span>
                <span x-show="submitting">⏳ {{ __('Submitting...') }}</span>
            </button>
        </div>
    </div>

    <!-- Options & Extras Customization Modal -->
    <div x-show="optionsModal" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/80 backdrop-blur-md" style="display: none;">
        <div class="card-glass w-full max-w-md p-5 rounded-3xl border border-slate-700/80 shadow-2xl space-y-4 relative max-h-[90vh] overflow-y-auto" @click.outside="optionsModal = false">
            
            <!-- Header -->
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-base sm:text-lg font-extrabold text-slate-100" x-text="modalItem ? getItemName(modalItem) : ''"></h3>
                    <p class="text-xs text-amber-400/90 font-semibold mt-0.5" x-text="'{{ __('Base Price:') }} ' + (modalItem ? (modalItem.final_price ? parseFloat(modalItem.final_price) : parseFloat(modalItem.price)).toFixed(2) : '0.00') + ' {{ __('EGP') }}'"></p>
                </div>
                <button @click="optionsModal = false" class="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-slate-100 flex items-center justify-center text-xs font-bold transition-colors">✕</button>
            </div>

            <!-- Sizes Selection -->
            <template x-if="modalItem && modalItem.options && modalItem.options.sizes && modalItem.options.sizes.length > 0">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-1.5">
                            <span>📏</span> <span>{{ __('Select Size') }}</span>
                        </h4>
                        <span class="text-[10px] text-amber-400 bg-amber-500/10 px-2 py-0.5 rounded-full border border-amber-500/20 font-semibold">{{ __('Required') }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <template x-for="(sz, idx) in modalItem.options.sizes" :key="idx">
                            <button 
                                type="button"
                                @click="selectedSize = sz"
                                class="p-3 rounded-2xl border text-start transition-all flex items-center justify-between cursor-pointer"
                                :class="selectedSize === sz ? 'bg-amber-500/15 border-amber-500 text-amber-300 shadow-md ring-1 ring-amber-500/30' : 'bg-slate-900/60 border-slate-800 text-slate-300 hover:border-slate-700'"
                            >
                                <span class="text-xs font-bold" x-text="getOptionLabel(sz)"></span>
                                <span class="text-[11px] font-mono font-semibold" :class="selectedSize === sz ? 'text-amber-300' : 'text-slate-400'" x-text="parseFloat(sz.price) > 0 ? ('+' + parseFloat(sz.price).toFixed(2) + ' {{ __('EGP') }}') : '{{ __('Basic') }}'"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Extras Selection -->
            <template x-if="modalItem && modalItem.options && modalItem.options.extras && modalItem.options.extras.length > 0">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-1.5">
                            <span>➕</span> <span>{{ __('Select Extras & Addons') }}</span>
                        </h4>
                        <span class="text-[10px] text-slate-400 bg-slate-800 px-2 py-0.5 rounded-full border border-slate-700 font-semibold">{{ __('Optional') }}</span>
                    </div>
                    <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                        <template x-for="(ex, idx) in modalItem.options.extras" :key="idx">
                            <div 
                                @click="toggleExtra(ex)"
                                class="p-3 rounded-2xl border cursor-pointer transition-all flex items-center justify-between"
                                :class="isExtraSelected(ex) ? 'bg-emerald-500/15 border-emerald-500 text-emerald-300 ring-1 ring-emerald-500/30' : 'bg-slate-900/60 border-slate-800 text-slate-300 hover:border-slate-700'"
                            >
                                <div class="flex items-center gap-3">
                                    <div class="w-5 h-5 rounded-lg border flex items-center justify-center transition-all"
                                         :class="isExtraSelected(ex) ? 'bg-emerald-500 border-emerald-500 text-slate-950' : 'border-slate-700 bg-slate-800'">
                                        <span x-show="isExtraSelected(ex)" class="text-xs font-extrabold">✓</span>
                                    </div>
                                    <span class="text-xs font-bold" x-text="getOptionLabel(ex)"></span>
                                </div>
                                <span class="text-xs font-extrabold font-mono" :class="isExtraSelected(ex) ? 'text-emerald-400' : 'text-slate-400'" x-text="'+' + parseFloat(ex.price).toFixed(2) + ' {{ __('EGP') }}'"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Footer Primary Action -->
            <div class="pt-3 border-t border-slate-800 space-y-2">
                <button 
                    @click="confirmAddCustomizedItem()" 
                    class="w-full py-3.5 px-5 rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-sm shadow-xl shadow-amber-500/20 transition-all flex items-center justify-between cursor-pointer active:scale-98"
                >
                    <div class="flex items-center gap-2">
                        <span>⚡</span>
                        <span>{{ __('Add to Cart') }}</span>
                    </div>
                    <span class="font-mono text-xs font-black bg-slate-950/20 px-3 py-1 rounded-xl" x-text="calculateModalTotalPrice().toFixed(2) + ' {{ __('EGP') }}'"></span>
                </button>
                <button @click="optionsModal = false" class="w-full py-2 text-center text-xs font-semibold text-slate-400 hover:text-slate-200 transition-colors">
                    {{ __('Cancel') }}
                </button>
            </div>

        </div>
    </div>

</div>

<script>
function posApp() {
    return {
        mobileTab: 'menu',
        categories: @json($categories),
        allItems: @json($allActiveItems),
        customers: @json($customers),
        selectedCategory: null,
        searchQuery: '',
        cart: [],
        orderType: 'dine_in',
        selectedTableId: '',
        selectedCustomerId: '',
        customerPhoneInput: '',
        customerNameInput: '',
        customerFound: null,
        deliveryAddress: '',
        orderNotes: '',
        paymentMethod: 'Cash',
        submitting: false,
        taxRate: {{ (float) ($settings['tax_rate'] ?? 15) }},

        searchCustomer() {
            if (!this.customerPhoneInput || !this.customerPhoneInput.trim()) {
                this.customerFound = null;
                this.selectedCustomerId = '';
                return;
            }
            this.customerFound = this.customers.find(c => c.phone === this.customerPhoneInput.trim());
            if (this.customerFound) {
                this.selectedCustomerId = this.customerFound.id;
            } else {
                this.selectedCustomerId = '';
            }
        },

        // Options Modal State
        optionsModal: false,
        modalItem: null,
        selectedSize: null,
        selectedExtras: [],

        getItemName(item) {
            if (!item) return '';
            if (item.translated_name) return item.translated_name;
            if (typeof item.name === 'object' && item.name !== null) {
                return item.name.ar || item.name.en || '';
            }
            return item.name || '';
        },

        getCatName(cat) {
            if (!cat) return '';
            if (cat.translated_name) return cat.translated_name;
            if (typeof cat.name === 'object' && cat.name !== null) {
                return cat.name.ar || cat.name.en || '';
            }
            return cat.name || '';
        },

        getOptionLabel(opt) {
            if (!opt) return '';
            if (typeof opt === 'string') return opt;
            if (opt.name) {
                if (typeof opt.name === 'object') {
                    return opt.name.ar || opt.name.en || '';
                }
                return opt.name;
            }
            return '';
        },

        hasOptions(item) {
            if (!item || !item.options) return false;
            let hasSizes = Array.isArray(item.options.sizes) && item.options.sizes.length > 0;
            let hasExtras = Array.isArray(item.options.extras) && item.options.extras.length > 0;
            return hasSizes || hasExtras;
        },

        handleItemClick(item) {
            if (this.hasOptions(item)) {
                this.openOptionsModal(item);
            } else {
                this.addToCart(item);
            }
        },

        openOptionsModal(item) {
            this.modalItem = item;
            this.selectedSize = (item.options && item.options.sizes && item.options.sizes.length > 0) ? item.options.sizes[0] : null;
            this.selectedExtras = [];
            this.optionsModal = true;
        },

        toggleExtra(extra) {
            let label = this.getOptionLabel(extra);
            let idx = this.selectedExtras.findIndex(e => this.getOptionLabel(e) === label);
            if (idx > -1) {
                this.selectedExtras.splice(idx, 1);
            } else {
                this.selectedExtras.push(extra);
            }
        },

        isExtraSelected(extra) {
            let label = this.getOptionLabel(extra);
            return this.selectedExtras.some(e => this.getOptionLabel(e) === label);
        },

        calculateModalTotalPrice() {
            if (!this.modalItem) return 0;
            let basePrice = parseFloat(this.modalItem.final_price || this.modalItem.price);
            let sizePrice = this.selectedSize ? parseFloat(this.selectedSize.price) : 0;
            let extrasTotal = this.selectedExtras.reduce((sum, e) => sum + parseFloat(e.price || 0), 0);
            return basePrice + sizePrice + extrasTotal;
        },

        confirmAddCustomizedItem() {
            let price = this.calculateModalTotalPrice();
            let sizeName = this.selectedSize ? this.getOptionLabel(this.selectedSize) : null;
            let modifiers = this.selectedExtras.map(e => this.getOptionLabel(e));

            this.cart.push({
                item_id: this.modalItem.id,
                name: this.getItemName(this.modalItem),
                price: price,
                quantity: 1,
                size: sizeName,
                modifiers: modifiers
            });

            this.optionsModal = false;
        },

        filteredItems() {
            return this.allItems.filter(item => {
                let catMatch = this.selectedCategory === null || item.category_id === this.selectedCategory;
                let itemName = this.getItemName(item);
                let searchMatch = !this.searchQuery || itemName.toLowerCase().includes(this.searchQuery.toLowerCase());
                return catMatch && searchMatch;
            });
        },

        addToCart(item) {
            let existing = this.cart.find(c => c.item_id === item.id && !c.size && (!c.modifiers || c.modifiers.length === 0));
            if (existing) {
                existing.quantity++;
            } else {
                this.cart.push({
                    item_id: item.id,
                    name: this.getItemName(item),
                    price: parseFloat(item.final_price || item.price),
                    quantity: 1,
                    size: null,
                    modifiers: []
                });
            }
        },

        updateQty(index, change) {
            this.cart[index].quantity += change;
            if (this.cart[index].quantity <= 0) {
                this.cart.splice(index, 1);
            }
        },

        getSubtotal() {
            return this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        },

        getTax() {
            return this.getSubtotal() * (this.taxRate / 100);
        },

        getTotal() {
            return this.getSubtotal() + this.getTax();
        },

        async submitPosOrder() {
            if (this.cart.length === 0) return;
            this.submitting = true;

            try {
                let res = await fetch('{{ route('admin.pos.order') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        type: this.orderType,
                        customer_id: this.selectedCustomerId || null,
                        customer_phone: this.customerPhoneInput || null,
                        customer_name: this.customerNameInput || null,
                        table_id: this.selectedTableId || null,
                        delivery_address: this.deliveryAddress || null,
                        special_instructions: this.orderNotes || null,
                        payment_method: this.paymentMethod,
                        tax_amount: this.getTax(),
                        items: this.cart
                    })
                });

                let data = await res.json();
                if (data.success) {
                    alert('✅ ' + data.message);
                    this.cart = [];
                    this.selectedTableId = '';
                    this.deliveryAddress = '';
                    this.orderNotes = '';
                    this.customerPhoneInput = '';
                    this.customerNameInput = '';
                    this.customerFound = null;
                    this.selectedCustomerId = '';
                    
                    if (data.customer && !this.customers.find(c => c.id === data.customer.id)) {
                        this.customers.push(data.customer);
                    }
                } else {
                    alert('⚠️ Error: ' + (data.message || 'Could not complete order'));
                }
            } catch (err) {
                alert('⚠️ Server connection error');
            } finally {
                this.submitting = false;
            }
        }
    }
}
</script>
@endsection
