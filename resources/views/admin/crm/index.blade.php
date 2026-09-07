@extends('layouts.admin')

@section('content')
<div x-data="crmApp()" class="space-y-6" x-cloak>
    <!-- Page Title Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-100 flex items-center gap-2">
                👥 {{ __('Customer CRM 360° Profile') }}
            </h1>
            <p class="text-sm text-slate-400 mt-1">
                {{ __('Search customer profiles, view lifecycle metrics, track detailed orders, and view feedback ledger.') }}
            </p>
        </div>

        <!-- Export Dropdown -->
        <x-export-dropdown route="/admin/crm" />
    </div>

    <!-- Search Section -->
    <div class="card-glass p-6 rounded-2xl relative z-20">
        <div class="max-w-xl relative">
            <label for="search" class="block text-sm font-semibold text-slate-300 mb-2">
                {{ __('Search for customer by phone or name...') }}
            </label>
            <div class="relative">
                <input 
                    type="text" 
                    id="search" 
                    x-model="searchQuery" 
                    @input.debounce.300ms="performSearch()"
                    @keydown.escape="clearSearch()"
                    placeholder="{{ __('e.g. 0501234567, Ali Mansour, Sarah...') }}"
                    class="w-full bg-slate-900/60 border border-slate-700/60 rounded-xl py-3 ltr:pl-10 ltr:pr-4 rtl:pr-10 rtl:pl-4 text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-500 transition-all text-sm"
                />
                <!-- Search Icon -->
                <div class="absolute inset-y-0 ltr:left-0 rtl:right-0 ltr:pl-3 rtl:pr-3 flex items-center pointer-events-none text-slate-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <!-- Loading Indicator / Clear Button -->
                <div class="absolute inset-y-0 ltr:right-0 rtl:left-0 ltr:pr-3 rtl:pl-3 flex items-center gap-2">
                    <template x-if="searching">
                        <svg class="animate-spin h-5 w-5 text-amber-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <template x-if="searchQuery.length > 0 && !searching">
                        <button @click="clearSearch()" class="text-slate-400 hover:text-slate-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Suggestion Dropdown List -->
            <div 
                x-show="searchResults.length > 0" 
                @click.outside="searchResults = []"
                class="absolute left-0 right-0 mt-2 bg-slate-900 border border-slate-800 rounded-xl shadow-2xl z-50 overflow-hidden max-h-80"
                style="display: none;"
            >
                <div class="px-4 py-2 border-b border-slate-800 text-[11px] font-bold text-slate-500 uppercase tracking-wider ltr:text-left rtl:text-right">
                    {{ __('Search Results') }}
                </div>
                <div class="divide-y divide-slate-800/60 overflow-y-auto max-h-64">
                    <template x-for="customer in searchResults" :key="customer.id">
                        <button 
                            @click="selectCustomer(customer)"
                            class="w-full px-4 py-3 flex items-center justify-between text-start hover:bg-slate-800/50 transition-colors rtl:flex-row-reverse"
                        >
                            <div class="flex items-center gap-3 rtl:flex-row-reverse">
                                <!-- Initials Avatar -->
                                <div class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-xs text-amber-400">
                                    <span x-text="getInitials(customer.name)"></span>
                                </div>
                                <div class="ltr:text-left rtl:text-right">
                                    <span class="block text-sm font-semibold text-slate-200" x-text="customer.name"></span>
                                    <span class="block text-xs text-slate-400" x-text="customer.phone"></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 rtl:flex-row-reverse">
                                <span 
                                    class="text-[10px] px-2 py-0.5 rounded font-bold uppercase"
                                    :class="{
                                        'bg-amber-400/10 text-amber-400 border border-amber-500/20': customer.customer_tier === 'Gold',
                                        'bg-slate-300/10 text-slate-300 border border-slate-400/20': customer.customer_tier === 'Silver',
                                        'bg-amber-800/10 text-amber-700 border border-amber-900/20': customer.customer_tier === 'Bronze',
                                        'bg-cyan-400/10 text-cyan-400 border border-cyan-500/20': customer.customer_tier === 'Platinum'
                                    }"
                                    x-text="customer.customer_tier"
                                ></span>
                                <span class="text-xs text-slate-500 font-medium">
                                    <span class="text-amber-500 font-bold" x-text="customer.loyalty_points"></span> {{ __('pts') }}
                                </span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </div>
        
        <!-- No Results Warning -->
        <div 
            x-show="searchQuery.length >= 2 && searchResults.length === 0 && !searching"
            class="mt-3 text-xs text-slate-500"
            style="display: none;"
        >
            {{ __('No customers found matching that query.') }}
        </div>
    </div>

    <!-- All Customer Orders List (when no customer selected) -->
    <div x-show="!activeCustomer" class="space-y-4">
        <!-- Title and Stats -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-200 flex items-center gap-2">
                    🛍️ {{ __('All Customer Orders') }}
                </h2>
                <p class="text-xs text-slate-400 mt-1">
                    {{ __('Showing all recent orders in the system. Search above or click 360° to view a customer profile.') }}
                </p>
            </div>
            <div class="flex items-center gap-2 bg-slate-900/40 py-1.5 px-3 rounded-xl border border-slate-800 text-xs font-medium text-slate-300">
                <span>{{ __('Total Orders:') }}</span>
                <span class="text-amber-500 font-bold text-sm" x-text="allOrders.length"></span>
            </div>
        </div>

        <template x-if="allOrders.length === 0">
            <div class="card-glass p-12 rounded-2xl text-center flex flex-col items-center justify-center">
                <div class="w-16 h-16 rounded-full bg-slate-800/40 flex items-center justify-center text-3xl mb-4 border border-slate-800">
                    📦
                </div>
                <h3 class="text-lg font-bold text-slate-200">{{ __('No orders found') }}</h3>
                <p class="text-sm text-slate-400 max-w-md mt-2">
                    {{ __('There are no orders recorded in the system yet.') }}
                </p>
            </div>
        </template>

        <template x-for="order in allOrders" :key="order.id">
            <div class="card-glass rounded-xl overflow-hidden border border-slate-800 hover:border-slate-700/60 transition-all">
                <!-- Accordion Header -->
                <div 
                    @click="toggleOrder(order.id)"
                    class="w-full p-4 flex flex-col lg:flex-row lg:items-center justify-between text-left gap-4 hover:bg-slate-800/20 transition-colors cursor-pointer"
                >
                    <!-- Order Info -->
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-base"
                            :class="{
                                'bg-blue-500/10 text-blue-400 border border-blue-500/20': order.type === 'dine_in',
                                'bg-purple-500/10 text-purple-400 border border-purple-500/20': order.type === 'delivery',
                                'bg-orange-500/10 text-orange-400 border border-orange-500/20': order.type === 'takeaway'
                            }"
                        >
                            <span x-text="order.type === 'dine_in' ? '🍽️' : (order.type === 'delivery' ? '🚗' : '🥡')"></span>
                        </div>
                        <div class="ltr:text-left rtl:text-right">
                            <span class="block text-xs text-slate-400" x-text="formatDate(order.created_at)"></span>
                            <span class="block text-sm font-semibold text-slate-200 mt-0.5">
                                #<span x-text="order.id"></span> - 
                                <span x-text="order.type === 'dine_in' ? '{{ __('Dine-in') }}' : (order.type === 'delivery' ? '{{ __('Delivery') }}' : '{{ __('Takeaway') }}')"></span>
                            </span>
                        </div>
                    </div>

                    <!-- Customer Info Action -->
                    <div @click.stop="order.customer ? selectCustomer(order.customer) : null" class="flex items-center gap-3 bg-slate-900/40 py-2 px-3 rounded-xl border border-slate-850 min-w-[220px] cursor-pointer hover:bg-slate-800/80 hover:border-slate-700 transition-all group">
                        <div class="w-7 h-7 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-[10px] text-amber-400 group-hover:bg-slate-700 transition-colors">
                            <span x-text="getInitials(order.customer ? order.customer.name : '')"></span>
                        </div>
                        <div class="flex-grow ltr:text-left rtl:text-right">
                            <span class="block text-xs font-semibold text-slate-300 group-hover:text-amber-400 transition-colors" x-text="order.customer ? order.customer.name : 'Unknown'"></span>
                            <span class="block text-[10px] text-slate-400" x-text="order.customer ? order.customer.phone : ''"></span>
                        </div>
                        <button 
                            class="text-[10px] px-2 py-1 rounded bg-amber-500/15 text-amber-400 border border-amber-500/25 group-hover:bg-amber-500 group-hover:text-slate-950 transition-all font-bold"
                            title="{{ __('View Customer CRM Profile') }}"
                        >
                            👤 360°
                        </button>
                    </div>

                    <!-- Status -->
                    <div class="flex items-center gap-3">
                        <span 
                            class="text-[10px] px-2 py-0.5 rounded font-bold uppercase tracking-wider"
                            :class="{
                                'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25': order.status === 'completed',
                                'bg-rose-500/15 text-rose-400 border border-rose-500/25': order.status === 'cancelled',
                                'bg-amber-500/15 text-amber-400 border border-amber-500/25': order.status === 'refunded'
                            }"
                            x-text="order.status === 'completed' ? 'Completed' : (order.status === 'cancelled' ? 'Cancelled' : 'Refunded')"
                        ></span>
                        
                        <template x-if="order.payments && order.payments.length > 0">
                            <span class="text-[10px] bg-slate-800 text-slate-300 border border-slate-700/60 px-2 py-0.5 rounded font-medium uppercase" x-text="order.payments[0].payment_method"></span>
                        </template>
                    </div>

                    <!-- Price & Arrow -->
                    <div class="flex items-center justify-between lg:justify-end gap-4 ml-11 lg:ml-0">
                        <span class="text-sm font-extrabold text-slate-100" x-text="formatCurrency(order.total_amount)"></span>
                        <svg 
                            xmlns="http://www.w3.org/2000/svg" 
                            class="h-5 w-5 text-slate-500 transition-transform duration-200" 
                            :class="isOrderExpanded(order.id) ? 'transform rotate-180' : ''"
                            fill="none" 
                            viewBox="0 0 24 24" 
                            stroke="currentColor"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>

                <!-- Accordion Content -->
                <div 
                    x-show="isOrderExpanded(order.id)" 
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 max-h-0"
                    x-transition:enter-end="opacity-100 max-h-[1000px]"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 max-h-[1000px]"
                    x-transition:leave-end="opacity-0 max-h-0"
                    class="border-t border-slate-800/80 bg-slate-950/40 p-4 md:p-6 space-y-6"
                    style="display: none;"
                >
                    <!-- Context Breakdown Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b border-slate-800/60">
                        <div class="ltr:text-left rtl:text-right">
                            <h4 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">
                                {{ __('Order Details') }}
                            </h4>
                            <template x-if="order.type === 'dine_in'">
                                <div class="space-y-1.5 text-xs">
                                    <p><span class="text-slate-400">{{ __('Floor:') }}</span> <span class="font-medium text-slate-200" x-text="order.floor_name || 'N/A'"></span></p>
                                    <p><span class="text-slate-400">{{ __('Table:') }}</span> <span class="font-medium text-slate-200" x-text="order.table_number || 'N/A'"></span></p>
                                    <p><span class="text-slate-400">{{ __('Captain:') }}</span> <span class="font-medium text-slate-200" x-text="order.serving_captain || 'N/A'"></span></p>
                                </div>
                            </template>
                            <template x-if="order.type === 'delivery'">
                                <div class="space-y-1.5 text-xs">
                                    <p><span class="text-slate-400">{{ __('Driver:') }}</span> <span class="font-medium text-slate-200" x-text="order.assigned_driver || 'N/A'"></span></p>
                                    <p><span class="text-slate-400">{{ __('Delivery Time:') }}</span> <span class="font-medium text-slate-200" x-text="order.delivery_time ? formatDate(order.delivery_time) : 'N/A'"></span></p>
                                    <p><span class="text-slate-400">{{ __('Addresses:') }}</span> <span class="font-medium text-slate-200 block mt-0.5" x-text="order.delivery_address || 'N/A'"></span></p>
                                </div>
                            </template>
                            <template x-if="order.type === 'takeaway'">
                                <div class="space-y-1.5 text-xs">
                                    <p><span class="text-slate-400">{{ __('Pickup Token:') }}</span> <span class="px-2 py-0.5 rounded font-bold bg-orange-500/10 text-orange-400 border border-orange-500/20" x-text="order.pickup_token || 'N/A'"></span></p>
                                </div>
                            </template>
                        </div>
                        <div class="ltr:text-left rtl:text-right">
                            <h4 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">
                                {{ __('Payment Summary') }}
                            </h4>
                            <div class="space-y-1 text-xs">
                                <div class="flex justify-between"><span class="text-slate-400">{{ __('Base Price:') }}</span> <span class="text-slate-300" x-text="formatCurrency(order.total_amount - order.delivery_fee - order.tax_amount + parseFloat(order.discount_amount))"></span></div>
                                <div class="flex justify-between text-rose-400"><span class="text-slate-400">{{ __('Discount:') }}</span> <span x-text="'-' + formatCurrency(order.discount_amount)"></span></div>
                                <div class="flex justify-between"><span class="text-slate-400">{{ __('Taxes:') }}</span> <span class="text-slate-300" x-text="formatCurrency(order.tax_amount)"></span></div>
                                <template x-if="order.type === 'delivery'">
                                    <div class="flex justify-between"><span class="text-slate-400">{{ __('Delivery Fee:') }}</span> <span class="text-slate-300" x-text="formatCurrency(order.delivery_fee)"></span></div>
                                </template>
                                <div class="flex justify-between border-t border-slate-800 pt-1.5 font-bold text-sm text-slate-100"><span>{{ __('Total:') }}</span> <span x-text="formatCurrency(order.total_amount)"></span></div>
                            </div>
                        </div>
                    </div>

                    <!-- Special Instructions -->
                    <template x-if="order.special_instructions">
                        <div class="p-3 bg-slate-900/40 border border-slate-800/80 rounded-lg ltr:text-left rtl:text-right">
                            <h5 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Special Instructions:') }}</h5>
                            <p class="text-xs text-slate-300 mt-1 italic" x-text="order.special_instructions"></p>
                        </div>
                    </template>

                    <!-- Items List Breakdown -->
                    <div class="ltr:text-left rtl:text-right">
                        <h4 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-3">
                            {{ __('Items Breakdown') }}
                        </h4>
                        <div class="divide-y divide-slate-850 bg-slate-900/30 rounded-xl border border-slate-800/40 p-4 space-y-4">
                            <template x-for="item in order.items" :key="item.id">
                                <div class="flex justify-between items-start pt-3 first:pt-0">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-slate-200" x-text="item.name"></span>
                                            <span class="text-[10px] bg-slate-800 text-slate-400 px-1.5 py-0.5 rounded" x-text="'x' + item.quantity"></span>
                                        </div>
                                        <div class="text-[10px] text-slate-500 space-y-0.5 pl-2">
                                            <template x-if="item.size">
                                                <p><span class="text-slate-400">{{ __('Size:') }}</span> <span x-text="item.size"></span></p>
                                            </template>
                                            <template x-if="item.modifiers && item.modifiers.length > 0">
                                                <div>
                                                    <span class="text-slate-400">{{ __('Extras') }}:</span>
                                                    <ul class="list-disc list-inside pl-1 space-y-0.5">
                                                        <template x-for="mod in item.modifiers">
                                                            <li x-text="typeof mod === 'object' ? ((mod.name ? (mod.name.ar || mod.name.en || mod.name) : JSON.stringify(mod)) + ' (+' + formatCurrency(mod.price) + ')') : mod"></li>
                                                        </template>
                                                    </ul>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-200" x-text="formatCurrency(item.price * item.quantity)"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <!-- 360 Degree Customer Workspace -->
    <template x-if="activeCustomer">
        <div class="space-y-6">
            <!-- Back Button Bar -->
            <div class="flex items-center justify-between card-glass p-4 rounded-2xl border border-amber-500/30 bg-amber-500/5">
                <button 
                    @click="activeCustomer = null; searchQuery = ''" 
                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs border border-amber-500/30 transition-all flex items-center gap-2 shadow"
                >
                    ⬅️ {{ __('Back to All Orders & Customer Search') }}
                </button>

                <a 
                    :href="'/admin/crm/customers/' + activeCustomer.id" 
                    target="_blank"
                    class="text-xs text-slate-400 hover:text-amber-400 font-semibold underline flex items-center gap-1"
                >
                    <span>🔗 {{ __('Open Dedicated Profile Page') }}</span> ↗
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        
        <!-- Left Side: Profile Information & Addresses -->
        <div class="lg:col-span-1 space-y-6">
            
            <!-- Profile Card -->
            <div class="card-glass p-6 rounded-2xl relative overflow-hidden">
                <div class="absolute top-0 right-0 w-24 h-24 bg-amber-500/5 rounded-full blur-2xl"></div>
                
                <div class="flex flex-col items-center text-center">
                    <!-- Big Avatar -->
                    <div class="w-20 h-20 rounded-full bg-slate-800/80 border-2 border-amber-500/40 flex items-center justify-center font-bold text-2xl text-amber-400 mb-4 relative shadow-lg">
                        <span x-text="getInitials(activeCustomer.name)"></span>
                        <div class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-amber-500 flex items-center justify-center text-[10px] text-slate-950 font-bold border border-slate-900">
                            👑
                        </div>
                    </div>
                    
                    <h2 class="text-xl font-bold text-slate-100" x-text="activeCustomer.name"></h2>
                    <p class="text-sm text-slate-400 mt-1 flex items-center gap-1">
                        📞 <span x-text="activeCustomer.phone"></span>
                    </p>

                    <!-- Tier Badge & Loyalty Points -->
                    <div class="mt-4 flex items-center gap-3">
                        <div class="flex flex-col items-center">
                            <span class="text-[10px] text-slate-500 uppercase font-bold tracking-wider mb-1">{{ __('Customer Tier') }}</span>
                            <span 
                                class="text-xs px-3 py-1 rounded-full font-bold uppercase tracking-wide"
                                :class="{
                                    'bg-amber-400/20 text-amber-300 border border-amber-400/30 shadow-[0_0_12px_rgba(251,191,36,0.15)]': activeCustomer.customer_tier === 'Gold',
                                    'bg-slate-300/20 text-slate-100 border border-slate-400/30': activeCustomer.customer_tier === 'Silver',
                                    'bg-amber-800/20 text-amber-500 border border-amber-900/30': activeCustomer.customer_tier === 'Bronze',
                                    'bg-cyan-400/20 text-cyan-300 border border-cyan-400/30 shadow-[0_0_12px_rgba(34,211,238,0.15)]': activeCustomer.customer_tier === 'Platinum'
                                }"
                                x-text="activeCustomer.customer_tier"
                            ></span>
                        </div>
                        <div class="w-[1px] h-8 bg-slate-800"></div>
                        <div class="flex flex-col items-center">
                            <span class="text-[10px] text-slate-500 uppercase font-bold tracking-wider mb-1">{{ __('Loyalty Points') }}</span>
                            <span class="text-sm font-extrabold text-amber-400 flex items-center gap-1">
                                ⭐ <span x-text="activeCustomer.loyalty_points"></span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Addresses List Card -->
            <div class="card-glass p-6 rounded-2xl">
                <h3 class="text-sm font-bold text-slate-300 uppercase tracking-wider mb-4 border-b border-slate-800 pb-3 flex items-center gap-2">
                    📍 {{ __('Addresses') }}
                </h3>
                <div class="space-y-3">
                    <template x-if="activeCustomer.addresses && activeCustomer.addresses.length === 0">
                        <p class="text-xs text-slate-500 italic">{{ __('No registered addresses.') }}</p>
                    </template>
                    <template x-for="address in activeCustomer.addresses" :key="address.id">
                        <div class="p-3 rounded-xl bg-slate-900/50 border border-slate-800 hover:border-slate-700/60 transition-colors relative">
                            <template x-if="address.is_default">
                                                <span class="absolute top-3 right-3 text-[9px] px-1.5 py-0.5 rounded font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                                    {{ __('DEFAULT') }}
                                                </span>
                                            </template>
                            <div class="pr-12">
                                <p class="text-xs font-semibold text-slate-200" x-text="address.address_line"></p>
                                <p class="text-[11px] text-slate-400 mt-1" x-text="[address.city, address.state, address.postal_code].filter(Boolean).join(', ')"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Right Side: Interaction History (Tabs panel) -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Tabs Menu -->
            <div class="border-b border-slate-800 flex gap-2 overflow-x-auto pb-[1px]">
                <button 
                    @click="activeTab = 'profile'"
                    class="px-4 py-3 text-sm font-bold border-b-2 transition-all whitespace-nowrap"
                    :class="activeTab === 'profile' ? 'border-amber-500 text-amber-500' : 'border-transparent text-slate-400 hover:text-slate-200'"
                >
                    📈 {{ __('Profile & KPIs') }}
                </button>
                <button 
                    @click="activeTab = 'orders'"
                    class="px-4 py-3 text-sm font-bold border-b-2 transition-all whitespace-nowrap"
                    :class="activeTab === 'orders' ? 'border-amber-500 text-amber-500' : 'border-transparent text-slate-400 hover:text-slate-200'"
                >
                    🛍️ {{ __('Order History') }}
                    <span class="ml-1 text-[10px] bg-slate-800 px-1.5 py-0.5 rounded text-slate-300" x-text="activeCustomer.orders ? activeCustomer.orders.length : 0"></span>
                </button>
                <button 
                    @click="activeTab = 'feedback'"
                    class="px-4 py-3 text-sm font-bold border-b-2 transition-all whitespace-nowrap"
                    :class="activeTab === 'feedback' ? 'border-amber-500 text-amber-500' : 'border-transparent text-slate-400 hover:text-slate-200'"
                >
                    ⭐ {{ __('Feedback & Complaints') }}
                    <span class="ml-1 text-[10px] bg-slate-800 px-1.5 py-0.5 rounded text-slate-300" x-text="activeCustomer.feedbacks ? activeCustomer.feedbacks.length : 0"></span>
                </button>
            </div>

            <!-- Tab Content 1: KPIs Overview -->
            <div x-show="activeTab === 'profile'" class="space-y-6">
                <!-- KPI metrics cards grid -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <!-- Lifetime Spend -->
                    <div class="card-glass p-4 rounded-xl flex flex-col justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Lifetime Spend') }}</span>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-lg font-extrabold text-emerald-400" x-text="formatCurrency(activeCustomer.kpis.lifetime_spend)"></span>
                            <span class="text-xl">💰</span>
                        </div>
                    </div>
                    <!-- Total Orders -->
                    <div class="card-glass p-4 rounded-xl flex flex-col justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Total Orders') }}</span>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-lg font-extrabold text-cyan-400" x-text="activeCustomer.kpis.total_orders_count"></span>
                            <span class="text-xl">📦</span>
                        </div>
                    </div>
                    <!-- AOV -->
                    <div class="card-glass p-4 rounded-xl flex flex-col justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Average Order Value') }}</span>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-lg font-extrabold text-amber-400" x-text="formatCurrency(activeCustomer.kpis.average_order_value)"></span>
                            <span class="text-xl">📊</span>
                        </div>
                    </div>
                    <!-- Satisfaction Ratio -->
                    <div class="card-glass p-4 rounded-xl flex flex-col justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Satisfaction Ratio') }}</span>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-lg font-extrabold text-rose-400" x-text="activeCustomer.kpis.satisfaction_ratio + '%'"></span>
                            <span class="text-xl" x-text="activeCustomer.kpis.satisfaction_ratio >= 80 ? '😊' : '⚠️'"></span>
                        </div>
                    </div>
                </div>

                <!-- Sentiment Breakdown Bar -->
                <div class="card-glass p-6 rounded-2xl">
                    <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-4">{{ __('Interaction Sentiment Summary') }}</h3>
                    <div class="grid grid-cols-3 gap-4 text-center">
                        <div class="p-3 bg-emerald-500/5 border border-emerald-500/10 rounded-xl">
                            <div class="text-xl">⭐</div>
                            <div class="text-sm font-extrabold text-emerald-400 mt-1" x-text="activeCustomer.kpis.compliments_count"></div>
                            <div class="text-[10px] text-slate-400 mt-0.5">{{ __('Compliments') }}</div>
                        </div>
                        <div class="p-3 bg-blue-500/5 border border-blue-500/10 rounded-xl">
                            <div class="text-xl">💡</div>
                            <div class="text-sm font-extrabold text-blue-400 mt-1" x-text="activeCustomer.kpis.suggestions_count"></div>
                            <div class="text-[10px] text-slate-400 mt-0.5">{{ __('Suggestions') }}</div>
                        </div>
                        <div class="p-3 bg-rose-500/5 border border-rose-500/10 rounded-xl">
                            <div class="text-xl">⚠️</div>
                            <div class="text-sm font-extrabold text-rose-400 mt-1" x-text="activeCustomer.kpis.complaints_count"></div>
                            <div class="text-[10px] text-slate-400 mt-0.5">{{ __('Complaints') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Content 2: Order History Accordion -->
            <div x-show="activeTab === 'orders'" class="space-y-4">
                <template x-if="activeCustomer.orders && activeCustomer.orders.length === 0">
                    <div class="card-glass p-6 rounded-2xl text-center text-slate-400 italic">
                        {{ __('No orders recorded yet.') }}
                    </div>
                </template>
                <template x-for="order in activeCustomer.orders" :key="order.id">
                    <div class="card-glass rounded-xl overflow-hidden border border-slate-800 hover:border-slate-700/60 transition-all">
                        <!-- Accordion Header -->
                        <button 
                            @click="toggleOrder(order.id)"
                            class="w-full p-4 flex flex-col md:flex-row md:items-center justify-between text-left gap-4 hover:bg-slate-800/20 transition-colors"
                        >
                            <div class="flex items-center gap-3">
                                <!-- Order Type Icon -->
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-base"
                                    :class="{
                                        'bg-blue-500/10 text-blue-400 border border-blue-500/20': order.type === 'dine_in',
                                        'bg-purple-500/10 text-purple-400 border border-purple-500/20': order.type === 'delivery',
                                        'bg-orange-500/10 text-orange-400 border border-orange-500/20': order.type === 'takeaway'
                                    }"
                                >
                                    <span x-text="order.type === 'dine_in' ? '🍽️' : (order.type === 'delivery' ? '🚗' : '🥡')"></span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400" x-text="formatDate(order.created_at)"></span>
                                    <span class="block text-sm font-semibold text-slate-200 mt-0.5">
                                        #<span x-text="order.id"></span> - 
                                        <span x-text="order.type === 'dine_in' ? '{{ __('Dine-in') }}' : (order.type === 'delivery' ? '{{ __('Delivery') }}' : '{{ __('Takeaway') }}')"></span>
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Middle: Status & Payment Method -->
                            <div class="flex items-center gap-3">
                                <!-- Status Badge -->
                                <span 
                                    class="text-[10px] px-2 py-0.5 rounded font-bold uppercase tracking-wider"
                                    :class="{
                                        'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25': order.status === 'completed',
                                        'bg-rose-500/15 text-rose-400 border border-rose-500/25': order.status === 'cancelled',
                                        'bg-amber-500/15 text-amber-400 border border-amber-500/25': order.status === 'refunded'
                                    }"
                                    x-text="order.status === 'completed' ? 'Completed' : (order.status === 'cancelled' ? 'Cancelled' : 'Refunded')"
                                ></span>
                                
                                <!-- Payment Badge -->
                                <template x-if="order.payments && order.payments.length > 0">
                                    <span class="text-[10px] bg-slate-800 text-slate-300 border border-slate-700/60 px-2 py-0.5 rounded font-medium uppercase" x-text="order.payments[0].payment_method"></span>
                                </template>
                            </div>

                            <!-- Right: Price & Toggle Arrow -->
                            <div class="flex items-center justify-between md:justify-end gap-4 ml-11 md:ml-0">
                                <span class="text-sm font-extrabold text-slate-100" x-text="formatCurrency(order.total_amount)"></span>
                                <svg 
                                    xmlns="http://www.w3.org/2000/svg" 
                                    class="h-5 w-5 text-slate-500 transition-transform duration-200" 
                                    :class="isOrderExpanded(order.id) ? 'transform rotate-180' : ''"
                                    fill="none" 
                                    viewBox="0 0 24 24" 
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>

                        <!-- Accordion Content -->
                        <div 
                            x-show="isOrderExpanded(order.id)" 
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 max-h-0"
                            x-transition:enter-end="opacity-100 max-h-[1000px]"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 max-h-[1000px]"
                            x-transition:leave-end="opacity-0 max-h-0"
                            class="border-t border-slate-800/80 bg-slate-950/40 p-4 md:p-6 space-y-6"
                            style="display: none;"
                        >
                            <!-- Context Breakdown Grid -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b border-slate-800/60">
                                <div>
                                    <h4 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">
                                        {{ __('Order Details') }}
                                    </h4>
                                    <!-- Dynamic Context based on Type -->
                                    <template x-if="order.type === 'dine_in'">
                                        <div class="space-y-1.5 text-xs">
                                            <p><span class="text-slate-400">{{ __('Floor:') }}</span> <span class="font-medium text-slate-200" x-text="order.floor_name || 'N/A'"></span></p>
                                            <p><span class="text-slate-400">{{ __('Table:') }}</span> <span class="font-medium text-slate-200" x-text="order.table_number || 'N/A'"></span></p>
                                            <p><span class="text-slate-400">{{ __('Captain:') }}</span> <span class="font-medium text-slate-200" x-text="order.serving_captain || 'N/A'"></span></p>
                                        </div>
                                    </template>
                                    <template x-if="order.type === 'delivery'">
                                        <div class="space-y-1.5 text-xs">
                                            <p><span class="text-slate-400">{{ __('Driver:') }}</span> <span class="font-medium text-slate-200" x-text="order.assigned_driver || 'N/A'"></span></p>
                                            <p><span class="text-slate-400">{{ __('Delivery Time:') }}</span> <span class="font-medium text-slate-200" x-text="order.delivery_time ? formatDate(order.delivery_time) : 'N/A'"></span></p>
                                            <p><span class="text-slate-400">{{ __('Addresses:') }}</span> <span class="font-medium text-slate-200 block mt-0.5" x-text="order.delivery_address || 'N/A'"></span></p>
                                        </div>
                                    </template>
                                    <template x-if="order.type === 'takeaway'">
                                        <div class="space-y-1.5 text-xs">
                                            <p><span class="text-slate-400">{{ __('Pickup Token:') }}</span> <span class="px-2 py-0.5 rounded font-bold bg-orange-500/10 text-orange-400 border border-orange-500/20" x-text="order.pickup_token || 'N/A'"></span></p>
                                        </div>
                                    </template>
                                </div>
                                <div>
                                    <h4 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">
                                        {{ __('Payment Summary') }}
                                    </h4>
                                    <div class="space-y-1 text-xs">
                                        <div class="flex justify-between"><span class="text-slate-400">{{ __('Base Price:') }}</span> <span class="text-slate-300" x-text="formatCurrency(order.total_amount - order.delivery_fee - order.tax_amount + parseFloat(order.discount_amount))"></span></div>
                                        <div class="flex justify-between text-rose-400"><span class="text-slate-400">{{ __('Discount:') }}</span> <span x-text="'-' + formatCurrency(order.discount_amount)"></span></div>
                                        <div class="flex justify-between"><span class="text-slate-400">{{ __('Taxes:') }}</span> <span class="text-slate-300" x-text="formatCurrency(order.tax_amount)"></span></div>
                                        <template x-if="order.type === 'delivery'">
                                            <div class="flex justify-between"><span class="text-slate-400">{{ __('Delivery Fee:') }}</span> <span class="text-slate-300" x-text="formatCurrency(order.delivery_fee)"></span></div>
                                        </template>
                                        <div class="flex justify-between border-t border-slate-800 pt-1.5 font-bold text-sm text-slate-100"><span>{{ __('Total:') }}</span> <span x-text="formatCurrency(order.total_amount)"></span></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Special Instructions -->
                            <template x-if="order.special_instructions">
                                <div class="p-3 bg-slate-900/40 border border-slate-800/80 rounded-lg">
                                    <h5 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Special Instructions:') }}</h5>
                                    <p class="text-xs text-slate-300 mt-1 italic" x-text="order.special_instructions"></p>
                                </div>
                            </template>

                            <!-- Items List Breakdown -->
                            <div>
                                <h4 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-3">
                                    {{ __('Items Breakdown') }}
                                </h4>
                                <div class="divide-y divide-slate-850 bg-slate-900/30 rounded-xl border border-slate-800/40 p-4 space-y-4">
                                    <template x-for="item in order.items" :key="item.id">
                                        <div class="flex justify-between items-start pt-3 first:pt-0">
                                            <div class="space-y-1">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-xs font-bold text-slate-200" x-text="item.name"></span>
                                                    <span class="text-[10px] bg-slate-800 text-slate-400 px-1.5 py-0.5 rounded" x-text="'x' + item.quantity"></span>
                                                </div>
                                                <!-- Size & Modifiers -->
                                                <div class="text-[10px] text-slate-500 space-y-0.5 pl-2">
                                                    <template x-if="item.size">
                                                        <p><span class="text-slate-400">{{ __('Size:') }}</span> <span x-text="item.size"></span></p>
                                                    </template>
                                                    <template x-if="item.modifiers && item.modifiers.length > 0">
                                                        <div>
                                                            <span class="text-slate-400">{{ __('Extras') }}:</span>
                                                            <ul class="list-disc list-inside pl-1 space-y-0.5">
                                                                <template x-for="mod in item.modifiers">
                                                                    <li x-text="typeof mod === 'object' ? ((mod.name ? (mod.name.ar || mod.name.en || mod.name) : JSON.stringify(mod)) + ' (+' + formatCurrency(mod.price) + ')') : mod"></li>
                                                                </template>
                                                            </ul>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <span class="text-xs font-semibold text-slate-200" x-text="formatCurrency(item.price * item.quantity)"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Tab Content 3: Customer Feedback Ledger -->
            <div x-show="activeTab === 'feedback'" class="space-y-6">
                <!-- Average Rating Stars Criteria -->
                <div class="card-glass p-6 rounded-2xl">
                    <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-4">{{ __('Feedback Criteria Ratings') }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <!-- Food Quality -->
                        <div class="space-y-1">
                            <span class="text-xs text-slate-400 font-medium block">{{ __('Food Quality') }}</span>
                            <div class="flex items-center gap-1.5">
                                <span class="text-lg font-bold text-slate-200" x-text="getCriteriaAverage('rating_food_quality')"></span>
                                <div class="flex items-center gap-0.5">
                                    <template x-for="i in 5">
                                        <svg class="w-4 h-4" :class="i <= Math.round(getCriteriaAverage('rating_food_quality')) ? 'text-amber-400 fill-amber-400' : 'text-slate-600 fill-slate-800'" viewBox="0 0 24 24">
                                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                        </svg>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <!-- Service -->
                        <div class="space-y-1">
                            <span class="text-xs text-slate-400 font-medium block">{{ __('Service') }}</span>
                            <div class="flex items-center gap-1.5">
                                <span class="text-lg font-bold text-slate-200" x-text="getCriteriaAverage('rating_service')"></span>
                                <div class="flex items-center gap-0.5">
                                    <template x-for="i in 5">
                                        <svg class="w-4 h-4" :class="i <= Math.round(getCriteriaAverage('rating_service')) ? 'text-amber-400 fill-amber-400' : 'text-slate-600 fill-slate-800'" viewBox="0 0 24 24">
                                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                        </svg>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <!-- Cleanliness -->
                        <div class="space-y-1">
                            <span class="text-xs text-slate-400 font-medium block">{{ __('Cleanliness') }}</span>
                            <div class="flex items-center gap-1.5">
                                <span class="text-lg font-bold text-slate-200" x-text="getCriteriaAverage('rating_cleanliness')"></span>
                                <div class="flex items-center gap-0.5">
                                    <template x-for="i in 5">
                                        <svg class="w-4 h-4" :class="i <= Math.round(getCriteriaAverage('rating_cleanliness')) ? 'text-amber-400 fill-amber-400' : 'text-slate-600 fill-slate-800'" viewBox="0 0 24 24">
                                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                        </svg>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <!-- Atmosphere -->
                        <div class="space-y-1">
                            <span class="text-xs text-slate-400 font-medium block">{{ __('Atmosphere') }}</span>
                            <div class="flex items-center gap-1.5">
                                <span class="text-lg font-bold text-slate-200" x-text="getCriteriaAverage('rating_atmosphere')"></span>
                                <div class="flex items-center gap-0.5">
                                    <template x-for="i in 5">
                                        <svg class="w-4 h-4" :class="i <= Math.round(getCriteriaAverage('rating_atmosphere')) ? 'text-amber-400 fill-amber-400' : 'text-slate-600 fill-slate-800'" viewBox="0 0 24 24">
                                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                        </svg>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reviews list -->
                <div class="space-y-4">
                    <template x-if="activeCustomer.feedbacks && activeCustomer.feedbacks.length === 0">
                        <div class="card-glass p-6 rounded-2xl text-center text-slate-400 italic">
                            {{ __('No feedback recorded yet.') }}
                        </div>
                    </template>
                    <template x-for="feedback in activeCustomer.feedbacks" :key="feedback.id">
                        <div class="card-glass p-6 rounded-xl space-y-4 border border-slate-800">
                            <!-- Review Header -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <!-- Category Badge -->
                                    <span 
                                        class="text-[10px] px-2 py-0.5 rounded font-bold uppercase tracking-wider flex items-center gap-1"
                                        :class="{
                                            'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25': feedback.category === 'compliment',
                                            'bg-rose-500/15 text-rose-400 border border-rose-500/25': feedback.category === 'complaint',
                                            'bg-blue-500/15 text-blue-400 border border-blue-500/25': feedback.category === 'suggestion'
                                        }"
                                    >
                                        <span x-text="feedback.category === 'compliment' ? '⭐' : (feedback.category === 'suggestion' ? '💡' : '⚠️')"></span>
                                        <span x-text="feedback.category === 'compliment' ? '{{ __('Compliment') }}' : (feedback.category === 'suggestion' ? '{{ __('Suggestion') }}' : '{{ __('Complaint') }}')"></span>
                                    </span>
                                    
                                    <!-- Order ID Link -->
                                    <template x-if="feedback.order_id">
                                        <span class="text-xs text-slate-400 font-medium">
                                            {{ __('Order ID:') }} <span class="text-slate-300 font-bold" x-text="'#' + feedback.order_id"></span>
                                        </span>
                                    </template>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-xs text-slate-500" x-text="formatDate(feedback.created_at)"></span>
                                    
                                    <!-- Resolution status -->
                                    <span 
                                        class="text-[10px] px-2 py-0.5 rounded font-bold uppercase tracking-wider cursor-pointer select-none"
                                        :class="{
                                            'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25': feedback.resolution_status === 'resolved',
                                            'bg-amber-500/15 text-amber-400 border border-amber-500/25': feedback.resolution_status === 'pending',
                                            'bg-slate-700/30 text-slate-400 border border-slate-700/50': feedback.resolution_status === 'ignored'
                                        }"
                                        @click="cycleResolution(feedback)"
                                        title="{{ __('Click to toggle resolution status (Simulated)') }}"
                                        x-text="feedback.resolution_status"
                                    ></span>
                                </div>
                            </div>

                            <!-- Comment text -->
                            <p class="text-sm text-slate-300 leading-relaxed font-medium bg-slate-900/20 p-3 rounded-lg border border-slate-800/30" x-text="feedback.comment"></p>

                            <!-- Attachments -->
                            <template x-if="feedback.attachments && feedback.attachments.length > 0">
                                <div class="space-y-1.5">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Uploaded Photos') }}</span>
                                    <div class="flex flex-wrap gap-2">
                                        <template x-for="photo in feedback.attachments">
                                            <div 
                                                @click="openLightbox(photo)"
                                                class="w-16 h-16 rounded-lg overflow-hidden border border-slate-800 hover:border-amber-500/40 cursor-pointer shadow transition-all relative group"
                                            >
                                                <img :src="photo" class="w-full h-full object-cover transition-transform group-hover:scale-110 duration-200" alt="{{ __('Review attachment') }}">
                                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity">
                                                    <span class="text-xs">👁️</span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <!-- Criteria Grid details -->
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-900/30 rounded-lg p-3 border border-slate-850/60 text-xs">
                                <div><span class="text-slate-400">{{ __('Food Quality:') }}</span> <span class="font-extrabold text-amber-400 inline-flex items-center gap-0.5"><svg class="w-3.5 h-3.5 fill-amber-400" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg> <span x-text="feedback.rating_food_quality"></span></span></div>
                                <div><span class="text-slate-400">{{ __('Service:') }}</span> <span class="font-extrabold text-amber-400 inline-flex items-center gap-0.5"><svg class="w-3.5 h-3.5 fill-amber-400" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg> <span x-text="feedback.rating_service"></span></span></div>
                                <div><span class="text-slate-400">{{ __('Cleanliness:') }}</span> <span class="font-extrabold text-amber-400 inline-flex items-center gap-0.5"><svg class="w-3.5 h-3.5 fill-amber-400" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg> <span x-text="feedback.rating_cleanliness"></span></span></div>
                                <div><span class="text-slate-400">{{ __('Atmosphere:') }}</span> <span class="font-extrabold text-amber-400 inline-flex items-center gap-0.5"><svg class="w-3.5 h-3.5 fill-amber-400" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg> <span x-text="feedback.rating_atmosphere"></span></span></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>

    <!-- Image Lightbox Modal -->
    <div 
        x-show="lightboxUrl" 
        @click="lightboxUrl = null"
        class="fixed inset-0 z-50 bg-black/90 backdrop-blur-md flex items-center justify-center p-4 cursor-zoom-out"
        style="display: none;"
        x-transition:enter="transition ease-out duration-350"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
    >
        <button 
            @click="lightboxUrl = null"
            class="absolute top-6 right-6 text-slate-400 hover:text-slate-100 text-xl font-bold bg-slate-900/40 p-2 rounded-full border border-slate-800"
        >
            ✕
        </button>
        <img :src="lightboxUrl" class="max-w-full max-h-full rounded-xl shadow-2xl border border-slate-800/80" alt="{{ __('Fullscreen review attachment') }}">
    </div>
</div>

<script>
    function crmApp() {
        return {
            searchQuery: '',
            searching: false,
            searchResults: [],
            activeCustomer: null,
            activeTab: 'profile',
            expandedOrders: [],
            lightboxUrl: null,
            allOrders: @json($allOrders),

            performSearch() {
                if (this.searchQuery.length < 2) {
                    this.searchResults = [];
                    if (this.searchQuery.length === 0) {
                        this.activeCustomer = null;
                    }
                    return;
                }
                
                this.searching = true;
                
                fetch('{{ route('admin.crm.search') }}?query=' + encodeURIComponent(this.searchQuery))
                    .then(response => response.json())
                    .then(data => {
                        this.searchResults = data;
                        this.searching = false;
                    })
                    .catch(error => {
                        console.error('Error fetching search results:', error);
                        this.searching = false;
                    });
            },

            clearSearch() {
                this.searchQuery = '';
                this.searchResults = [];
                this.activeCustomer = null;
            },

            getInitials(name) {
                if (!name) return '';
                // Clean up Arabic initials or brackets if any
                let cleanName = name.replace(/\(.*?\)/g, '').trim();
                let parts = cleanName.split(' ');
                if (parts.length >= 2) {
                    return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
                }
                return cleanName.charAt(0).toUpperCase();
            },

            selectCustomer(customer) {
                if (!customer) return;

                if (!customer.kpis) {
                    this.searching = true;
                    fetch('{{ url("admin/crm/customer") }}/' + customer.id, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Network response was not ok');
                            }
                            return response.json();
                        })
                        .then(fullCustomer => {
                            this.activeCustomer = fullCustomer;
                            this.searchResults = [];
                            this.searchQuery = fullCustomer.name.replace(/\(.*?\)/g, '').trim();
                            this.activeTab = 'profile';
                            this.expandedOrders = [];
                            this.searching = false;
                        })
                        .catch(error => {
                            console.error('Error fetching customer details:', error);
                            this.searching = false;
                        });
                } else {
                    this.activeCustomer = customer;
                    this.searchResults = [];
                    this.searchQuery = customer.name.replace(/\(.*?\)/g, '').trim(); // set query to display name
                    this.activeTab = 'profile';
                    this.expandedOrders = [];
                }
            },

            toggleOrder(orderId) {
                const index = this.expandedOrders.indexOf(orderId);
                if (index > -1) {
                    this.expandedOrders.splice(index, 1);
                } else {
                    this.expandedOrders.push(orderId);
                }
            },

            isOrderExpanded(orderId) {
                return this.expandedOrders.includes(orderId);
            },

            formatDate(dateTimeString) {
                if (!dateTimeString) return 'N/A';
                const date = new Date(dateTimeString);
                return date.toLocaleString('{{ app()->getLocale() }}', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            },

            formatCurrency(amount) {
                const currency = '{{ $settings['currency'] ?? __('EGP') }}';
                const isRtl = document.documentElement.dir === 'rtl';
                let value = parseFloat(amount).toFixed(2);
                return isRtl ? `${value} ${currency}` : `${currency} ${value}`;
            },

            getCriteriaAverage(criteria) {
                if (!this.activeCustomer || !this.activeCustomer.feedbacks || this.activeCustomer.feedbacks.length === 0) {
                    return '0.0';
                }
                const sum = this.activeCustomer.feedbacks.reduce((acc, f) => acc + (f[criteria] || 0), 0);
                return (sum / this.activeCustomer.feedbacks.length).toFixed(1);
            },

            cycleResolution(feedback) {
                // Interactive simulation of toggling the feedback resolution status
                const statuses = ['pending', 'resolved', 'ignored'];
                let currentIdx = statuses.indexOf(feedback.resolution_status);
                let nextIdx = (currentIdx + 1) % statuses.length;
                feedback.resolution_status = statuses[nextIdx];
            },

            openLightbox(photoUrl) {
                this.lightboxUrl = photoUrl;
            }
        };
    }
</script>
@endsection
