@extends('layouts.admin')

@section('content')
<div x-data="posApp()" class="h-[calc(100vh-6rem)] flex flex-col md:flex-row gap-4 overflow-hidden" x-cloak>

    <!-- Left Main: Menu & Items Touch Interface -->
    <div class="flex-grow flex flex-col min-w-0 card-glass rounded-2xl border border-slate-800 p-4 space-y-4">
        
        <!-- Category Filter Carousel/Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-slate-800 scrollbar-none">
            <button 
                @click="selectedCategory = null"
                class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap"
                :class="selectedCategory === null ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-slate-900 text-slate-300 hover:bg-slate-800'"
            >
                🌟 {{ __('All Items') }}
            </button>
            <template x-for="cat in categories" :key="cat.id">
                <button 
                    @click="selectedCategory = cat.id"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap"
                    :class="selectedCategory === cat.id ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-slate-900 text-slate-300 hover:bg-slate-800'"
                    x-text="getCatName(cat)"
                ></button>
            </template>
        </div>

        <!-- Search Bar -->
        <div class="relative">
            <input 
                type="text" 
                x-model="searchQuery"
                placeholder="{{ __('Search items...') }}"
                class="w-full bg-slate-900/80 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-500"
            >
        </div>

        <!-- Touchscreen Item Grid -->
        <div class="flex-grow overflow-y-auto grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 pr-1 content-start">
            <template x-for="item in filteredItems()" :key="item.id">
                <button 
                    @click="handleItemClick(item)"
                    class="group p-3 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-amber-500/50 hover:bg-slate-800/60 transition-all flex flex-col justify-between text-start relative overflow-hidden active:scale-95"
                >
                    <template x-if="item.image">
                        <img :src="'/storage/' + item.image" class="w-full h-24 object-cover rounded-xl mb-2 group-hover:scale-105 transition-transform" alt="{{ __('Item') }}">
                    </template>
                    <template x-if="!item.image">
                        <div class="w-full h-24 rounded-xl bg-slate-800/50 flex items-center justify-center text-2xl mb-2">🍔</div>
                    </template>

                    <div>
                        <span class="block font-bold text-sm text-slate-100 line-clamp-1 mb-1" x-text="getItemName(item)"></span>
                        <div class="flex items-center justify-between mt-1">
                            <div class="flex items-center gap-1">
                                <template x-if="item.has_discount">
                                    <span class="text-[10px] line-through text-slate-500 font-mono" x-text="parseFloat(item.price).toFixed(2)"></span>
                                </template>
                                <span class="text-xs font-bold text-amber-400 font-mono" x-text="(item.final_price ? parseFloat(item.final_price) : parseFloat(item.price)).toFixed(2) + ' {{ __('EGP') }}'"></span>
                            </div>
                            <template x-if="hasOptions(item)">
                                <span class="text-[10px] px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 font-bold border border-amber-500/30">
                                    {{ __('Options') }} ✨
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="mt-3 flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-300 group-hover:text-amber-400 transition-colors">+ {{ __('Add') }}</span>
                        <span class="text-sm">🛒</span>
                    </div>
                </button>
            </template>
        </div>
    </div>

    <!-- Right Sidebar: Cart & POS Checkout -->
    <div class="w-full md:w-96 flex flex-col card-glass rounded-2xl border border-slate-800 p-4 space-y-4">
        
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
        <div class="flex-grow overflow-y-auto divide-y divide-slate-800/60 bg-slate-950/40 rounded-xl border border-slate-800 p-3 space-y-2">
            <template x-if="cart.length === 0">
                <div class="h-full flex flex-col items-center justify-center text-slate-500 text-xs py-8">
                    <span>🛒</span>
                    <span class="mt-1">{{ __('Cart is empty') }}</span>
                </div>
            </template>

            <template x-for="(item, index) in cart" :key="index">
                <div class="py-2 first:pt-0">
                    <div class="flex items-center justify-between">
                        <div class="space-y-0.5">
                            <span class="block font-bold text-xs text-slate-100" x-text="item.name"></span>
                            <span class="block text-[10px] text-amber-400 font-mono" x-text="item.price.toFixed(2) + ' {{ __('EGP') }}'"></span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button @click="updateQty(index, -1)" class="w-6 h-6 rounded bg-slate-800 text-slate-300 flex items-center justify-center text-xs font-bold hover:bg-slate-700">-</button>
                            <span class="text-xs font-bold text-slate-100 w-4 text-center" x-text="item.quantity"></span>
                            <button @click="updateQty(index, 1)" class="w-6 h-6 rounded bg-slate-800 text-slate-300 flex items-center justify-center text-xs font-bold hover:bg-slate-700">+</button>
                        </div>
                    </div>

                    <!-- Size details -->
                    <template x-if="item.size">
                        <div class="text-[10px] text-amber-300 mt-0.5 font-medium">
                            📏 {{ __('Size') }}: <span x-text="item.size"></span>
                        </div>
                    </template>

                    <!-- Extras details -->
                    <template x-if="item.modifiers && item.modifiers.length > 0">
                        <div class="text-[10px] text-emerald-400 mt-0.5 font-medium flex flex-wrap gap-1">
                            <span>➕ {{ __('Extras') }}:</span>
                            <template x-for="mod in item.modifiers">
                                <span class="bg-slate-800 px-1 rounded text-[9px] text-slate-200 border border-slate-700" x-text="getOptionLabel(mod)"></span>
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
                <div class="flex justify-between text-slate-400"><span>{{ __('Tax (15%):') }}</span> <span x-text="getTax().toFixed(2) + ' {{ __('EGP') }}'"></span></div>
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
    <div x-show="optionsModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-lg p-6 rounded-2xl border border-slate-700 shadow-2xl space-y-4 relative" @click.outside="optionsModal = false">
            
            <div class="flex items-start justify-between border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-100" x-text="modalItem ? getItemName(modalItem) : ''"></h3>
                    <p class="text-xs text-amber-400 font-mono mt-0.5" x-text="'{{ __('Base Price:') }} ' + (modalItem ? (modalItem.final_price ? parseFloat(modalItem.final_price) : parseFloat(modalItem.price)).toFixed(2) : '0.00') + ' {{ __('EGP') }}'"></p>
                </div>
                <button @click="optionsModal = false" class="text-slate-400 hover:text-slate-100 text-lg font-bold">✕</button>
            </div>

            <!-- Sizes Selection -->
            <template x-if="modalItem && modalItem.options && modalItem.options.sizes && modalItem.options.sizes.length > 0">
                <div class="space-y-2">
                    <h4 class="text-xs font-bold text-slate-300 uppercase tracking-wider">📏 {{ __('Select Size') }}</h4>
                    <div class="grid grid-cols-2 gap-2">
                        <template x-for="(sz, idx) in modalItem.options.sizes" :key="idx">
                            <button 
                                type="button"
                                @click="selectedSize = sz"
                                class="p-3 rounded-xl border text-start transition-all flex flex-col justify-between"
                                :class="selectedSize === sz ? 'bg-amber-500/20 border-amber-500 text-amber-300' : 'bg-slate-900/60 border-slate-800 text-slate-300 hover:border-slate-700'"
                            >
                                <span class="text-xs font-bold" x-text="getOptionLabel(sz)"></span>
                                <span class="text-[11px] text-amber-400 font-mono mt-1" x-text="'+' + parseFloat(sz.price).toFixed(2) + ' {{ __('EGP') }}'"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Extras Selection -->
            <template x-if="modalItem && modalItem.options && modalItem.options.extras && modalItem.options.extras.length > 0">
                <div class="space-y-2">
                    <h4 class="text-xs font-bold text-slate-300 uppercase tracking-wider">➕ {{ __('Select Extras & Addons') }}</h4>
                    <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                        <template x-for="(ex, idx) in modalItem.options.extras" :key="idx">
                            <div 
                                @click="toggleExtra(ex)"
                                class="p-3 rounded-xl border cursor-pointer transition-all flex items-center justify-between"
                                :class="isExtraSelected(ex) ? 'bg-emerald-500/20 border-emerald-500 text-emerald-300' : 'bg-slate-900/60 border-slate-800 text-slate-300 hover:border-slate-700'"
                            >
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" :checked="isExtraSelected(ex)" class="rounded border-slate-700 text-emerald-500 focus:ring-0">
                                    <span class="text-xs font-semibold" x-text="getOptionLabel(ex)"></span>
                                </div>
                                <span class="text-xs font-bold text-emerald-400 font-mono" x-text="'+' + parseFloat(ex.price).toFixed(2) + ' {{ __('EGP') }}'"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Total price preview & Add button -->
            <div class="pt-3 border-t border-slate-800 flex items-center justify-between">
                <div>
                    <span class="text-xs text-slate-400 block">{{ __('Calculated Price:') }}</span>
                    <span class="text-base font-extrabold text-amber-400 font-mono" x-text="calculateModalTotalPrice().toFixed(2) + ' {{ __('EGP') }}'"></span>
                </div>
                
                <div class="flex gap-2">
                    <button @click="optionsModal = false" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold">
                        {{ __('Cancel') }}
                    </button>
                    <button @click="confirmAddCustomizedItem()" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold shadow-lg shadow-amber-500/20">
                        ⚡ {{ __('Add to Cart') }}
                    </button>
                </div>
            </div>

        </div>
    </div>

</div>

<script>
function posApp() {
    return {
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
            return this.getSubtotal() * 0.15;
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
