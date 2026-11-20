@extends('layouts.admin')

@section('content')
<style>
    .custom-kds-scrollbar::-webkit-scrollbar {
        width: 5px;
    }
    .custom-kds-scrollbar::-webkit-scrollbar-track {
        background: rgba(15, 23, 42, 0.4);
        border-radius: 9999px;
        margin: 4px 0;
    }
    .custom-kds-scrollbar::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.3);
        border-radius: 9999px;
    }
    .custom-kds-scrollbar::-webkit-scrollbar-thumb:hover {
        background: rgba(245, 158, 11, 0.6);
    }
    .custom-kds-scrollbar {
        scrollbar-width: thin;
        scrollbar-color: rgba(148, 163, 184, 0.3) rgba(15, 23, 42, 0.4);
    }
</style>
<div x-data="kitchenApp()" x-init="startPolling()" class="space-y-6">

    <!-- Notification Toast -->
    <div x-show="toastMessage" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         class="fixed bottom-6 end-6 z-50 px-5 py-3 rounded-2xl shadow-2xl flex items-center gap-3 border text-sm font-bold backdrop-blur-md"
         :class="toastType === 'success' ? 'bg-emerald-950/90 border-emerald-500/50 text-emerald-300' : 'bg-rose-950/90 border-rose-500/50 text-rose-300'"
         style="display: none;">
        <span x-text="toastType === 'success' ? '✅' : '⚠️'"></span>
        <span x-text="toastMessage"></span>
    </div>

    <!-- Header Section -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 card-glass p-5 rounded-2xl border border-slate-800">
        <div>
            <h1 class="text-xl font-extrabold text-slate-100 flex items-center gap-2">
                👨‍🍳 <span>{{ __('Kitchen Display System (KDS)') }}</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('Real-time order statuses, table numbers, items, variations, and extras for kitchen staff.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <!-- Search Orders Input (Search by Order #, Table, Token, or Item) -->
            <div class="relative w-full sm:w-72">
                <input type="text"
                       x-model="orderSearchQuery"
                       placeholder="{{ __('Search orders by #, table, token, or item...') }}"
                       class="w-full bg-slate-900 border border-slate-700 focus:border-amber-500 rounded-xl px-3 py-2 text-xs text-slate-100 placeholder-slate-400 focus:outline-none transition-all ltr:pl-8 rtl:pr-8">
                <span class="absolute start-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs">🔍</span>
                <button x-show="orderSearchQuery" 
                        @click="orderSearchQuery = ''" 
                        type="button"
                        class="absolute end-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-200 text-xs cursor-pointer">
                    ✕
                </button>
            </div>

            <!-- Audio Chime Toggle Button -->
            <button @click="soundEnabled = !soundEnabled"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all border flex items-center gap-1.5 cursor-pointer"
                    :class="soundEnabled ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-slate-800 text-slate-400 border-slate-700'">
                <span x-text="soundEnabled ? '🔔 {{ __('Audio Alerts ON') }}' : '🔕 {{ __('Audio Alerts OFF') }}'"></span>
            </button>

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-semibold animate-pulse">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                {{ __('Live Updates Active (4s)') }}
            </span>

            <button @click="fetchOrders()" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition-all border border-slate-700 cursor-pointer">
                🔄 {{ __('Refresh') }}
            </button>
        </div>
    </div>

    <!-- Active Orders Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-4">
        
        <template x-if="filteredOrders.length === 0">
            <div class="col-span-full card-glass p-12 rounded-2xl text-center text-slate-400 border border-slate-800/80">
                <div class="text-4xl mb-3">🍳</div>
                <h3 class="text-base font-bold text-slate-200" x-text="orderSearchQuery ? '{{ __('No orders match your search') }}' : '{{ __('No Active Kitchen Orders') }}'"></h3>
                <p class="text-xs text-slate-500 mt-1" x-text="orderSearchQuery ? '{{ __('Try searching with another order number, table, or item name.') }}' : '{{ __('New orders from POS and QR Menu will automatically appear here.') }}'"></p>
                <template x-if="orderSearchQuery">
                    <button @click="orderSearchQuery = ''" class="mt-3 px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 border border-slate-700 text-xs font-bold cursor-pointer">
                        ✕ {{ __('Clear Search') }}
                    </button>
                </template>
            </div>
        </template>

        <template x-for="order in filteredOrders" :key="order.id">
            <div class="card-glass rounded-2xl border flex flex-col justify-between overflow-hidden transition-all shadow-lg"
                 :class="{
                    'border-amber-500/40 bg-amber-500/5': order.status === 'pending',
                    'border-blue-500/40 bg-blue-500/5': order.status === 'in_kitchen',
                    'border-emerald-500/40 bg-emerald-500/5': order.status === 'ready'
                 }">
                
                <!-- Order Card Header -->
                <div class="p-4 border-b border-slate-800/80 flex items-center justify-between bg-slate-900/60">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-base font-extrabold text-amber-400" x-text="'#' + (order.order_number || order.id)"></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                  :class="{
                                      'bg-amber-400/20 text-amber-300 border border-amber-400/30': order.status === 'pending',
                                      'bg-blue-400/20 text-blue-300 border border-blue-400/30': order.status === 'in_kitchen',
                                      'bg-emerald-400/20 text-emerald-300 border border-emerald-400/30': order.status === 'ready'
                                  }"
                                  x-text="getStatusLabel(order.status)">
                            </span>
                        </div>
                        <span class="block text-[11px] text-slate-400 mt-0.5" x-text="formatTime(order.created_at)"></span>
                    </div>

                    <!-- Type Badge (Dine In / Takeaway / Delivery) -->
                    <div class="text-end">
                        <template x-if="order.type === 'dine_in'">
                            <div class="bg-amber-500/20 text-amber-300 border border-amber-500/30 px-3 py-1 rounded-xl text-xs font-bold">
                                🍽️ <span x-text="order.table_number ? '{{ __('Table') }} ' + order.table_number : '{{ __('Dine-in') }}'"></span>
                                <span class="block text-[9px] font-normal text-slate-300" x-text="order.floor_name ? order.floor_name : ''"></span>
                            </div>
                        </template>

                        <template x-if="order.type === 'takeaway'">
                            <div class="bg-purple-500/20 text-purple-300 border border-purple-500/30 px-3 py-1 rounded-xl text-xs font-bold">
                                🥡 <span x-text="order.pickup_token ? order.pickup_token : '{{ __('Takeaway') }}'"></span>
                            </div>
                        </template>

                        <template x-if="order.type === 'delivery'">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <div class="bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 px-3 py-1 rounded-xl text-xs font-bold">
                                    🛵 {{ __('Delivery') }}
                                </div>
                                <template x-if="order.estimated_delivery_time">
                                    <div class="bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2 py-0.5 rounded-lg text-[11px] font-bold">
                                        ⏱️ <span x-text="order.estimated_delivery_time"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Staff Quick Action Toolbar: Print, Edit & Delete -->
                <div class="px-3 py-1.5 bg-slate-950/60 border-b border-slate-800/80 flex items-center justify-between gap-1.5 min-w-0">
                    <span class="text-[11px] text-slate-400 font-medium flex items-center gap-1 shrink-0">
                        <span>📦</span>
                        <span class="font-extrabold text-slate-200" x-text="order.items ? order.items.length : 0"></span>
                        <span>{{ __('items') }}</span>
                    </span>
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button"
                                @click="printReceipt(order.id)"
                                :disabled="printingOrderId === order.id"
                                class="px-2 py-0.5 rounded-lg bg-blue-500/15 hover:bg-blue-500/25 text-blue-300 border border-blue-500/30 hover:border-blue-500/50 text-[10.5px] font-bold transition-all flex items-center gap-1 cursor-pointer active:scale-95 shadow-sm disabled:opacity-50 shrink-0"
                                title="{{ __('Print Thermal Receipt') }}">
                            <span x-show="printingOrderId !== order.id">🖨️</span>
                            <span x-show="printingOrderId === order.id" class="animate-spin text-[10px]">⏳</span>
                            <span>{{ __('Print') }}</span>
                        </button>
                        <button type="button"
                                @click="openEditModal(order)"
                                class="px-2 py-0.5 rounded-lg bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 border border-amber-500/30 hover:border-amber-500/50 text-[10.5px] font-bold transition-all flex items-center gap-1 cursor-pointer active:scale-95 shadow-sm shrink-0"
                                title="{{ __('Edit Order') }}">
                            <span>✏️</span>
                            <span>{{ __('Edit') }}</span>
                        </button>
                        <button type="button"
                                @click="openDeleteModal(order)"
                                class="px-2 py-0.5 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 border border-rose-500/30 hover:border-rose-500/50 text-[10.5px] font-bold transition-all flex items-center gap-1 cursor-pointer active:scale-95 shadow-sm shrink-0"
                                title="{{ __('Delete or Cancel Order') }}">
                            <span>🗑️</span>
                            <span>{{ __('Delete') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Delivery Info Banner for Delivery Orders -->
                <template x-if="order.type === 'delivery'">
                    <div class="px-3.5 py-2.5 bg-cyan-950/40 border-b border-cyan-800/40 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-300 font-semibold flex items-center gap-1 truncate">
                                <span>👤</span>
                                <span x-text="order.customer ? order.customer.name : '{{ __('Customer') }}'"></span>
                            </span>
                            <template x-if="order.customer && order.customer.phone">
                                <a :href="'tel:' + order.customer.phone" class="font-mono text-cyan-400 hover:text-cyan-300 flex items-center gap-1 shrink-0" dir="ltr">
                                    <span>📞</span>
                                    <span x-text="order.customer.phone"></span>
                                </a>
                            </template>
                        </div>
                        <template x-if="order.delivery_address">
                            <div class="text-[11px] text-slate-300 flex items-start gap-1 leading-snug">
                                <span class="shrink-0 text-cyan-400">📍</span>
                                <span class="break-words" x-text="order.delivery_address"></span>
                            </div>
                        </template>
                        <div class="flex items-center justify-between pt-1 border-t border-cyan-900/50 text-[11px]">
                            <span class="text-slate-400 font-medium flex items-center gap-1">
                                <span>🛵</span>
                                <span>{{ __('Delivery Fee:') }}</span>
                            </span>
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono font-bold text-amber-400" x-text="parseFloat(order.delivery_fee || 0).toFixed(2) + ' {{ __('EGP') }}'"></span>
                                <button type="button" 
                                        @click="openQuickDeliveryFeeModal(order)" 
                                        class="px-2 py-0.5 rounded-lg bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-300 text-[10px] font-bold border border-cyan-500/30 cursor-pointer transition-all flex items-center gap-1">
                                    <span>✏️</span>
                                    <span>{{ __('Edit Fee') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Items List -->
                <div class="p-4 space-y-3 flex-grow overflow-y-auto max-h-72 custom-kds-scrollbar">
                    <template x-for="item in order.items" :key="item.id">
                        <div class="pb-2 border-b border-slate-800/60 last:border-0 last:pb-0">
                            <div class="flex items-start justify-between">
                                <span class="font-bold text-xs text-slate-100 flex items-center gap-1.5">
                                    <span class="w-5 h-5 rounded-md bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center text-[11px] font-extrabold" x-text="item.quantity + 'x'"></span>
                                    <span x-text="item.name"></span>
                                </span>
                            </div>

                            <!-- Size Option -->
                            <template x-if="item.size">
                                <div class="text-[11px] text-amber-300/90 font-medium ltr:ml-6 rtl:mr-6 mt-0.5">
                                    📏 {{ __('Size:') }} <span x-text="item.size"></span>
                                </div>
                            </template>

                            <!-- Item Description (Shown BEFORE Extras) -->
                            <template x-if="getItemDescription(item)">
                                <div class="text-[11px] text-slate-300 font-medium ltr:ml-6 rtl:mr-6 mt-1 bg-slate-900/60 p-1.5 rounded-lg border border-slate-800/80 flex items-start gap-1">
                                    <span class="text-amber-400 font-bold shrink-0">📄</span>
                                    <span class="leading-tight text-slate-300" x-text="getItemDescription(item)"></span>
                                </div>
                            </template>

                            <!-- Extras / Modifiers -->
                            <template x-if="item.modifiers && item.modifiers.length > 0">
                                <div class="text-[11px] text-emerald-300/90 ltr:ml-6 rtl:mr-6 mt-0.5 space-y-0.5">
                                    <span>➕ {{ __('Extras:') }}</span>
                                    <div class="flex flex-wrap gap-1 mt-0.5">
                                        <template x-for="mod in item.modifiers">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-800 text-[10px] text-slate-200 border border-slate-700" x-text="typeof mod === 'object' ? (mod.name ? (mod.name.ar || mod.name.en || mod.name) : JSON.stringify(mod)) : mod"></span>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- Order Special Instructions -->
                    <template x-if="order.special_instructions">
                        <div class="mt-2 p-2 rounded-xl bg-amber-500/10 border border-amber-500/30 text-[11px] text-amber-200">
                            📝 <strong>{{ __('Note:') }}</strong> <span x-text="order.special_instructions"></span>
                        </div>
                    </template>
                </div>

                <!-- Footer Status Actions -->
                <div class="p-3 bg-slate-900/90 border-t border-slate-800 flex items-center gap-2">
                    <template x-if="order.status === 'pending'">
                        <button @click="updateOrderStatus(order.id, 'in_kitchen')"
                                class="w-full py-2.5 rounded-xl bg-blue-500 hover:bg-blue-400 text-slate-950 font-extrabold text-xs transition-all shadow-md flex items-center justify-center gap-1.5 cursor-pointer active:scale-95">
                            👨‍🍳 {{ __('Start Preparing') }}
                        </button>
                    </template>

                    <template x-if="order.status === 'in_kitchen'">
                        <button @click="updateOrderStatus(order.id, 'ready')"
                                class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs transition-all shadow-md flex items-center justify-center gap-1.5 cursor-pointer active:scale-95">
                            ✅ {{ __('Mark Ready') }}
                        </button>
                    </template>

                    <template x-if="order.status === 'ready'">
                        <button @click="updateOrderStatus(order.id, 'completed')"
                                class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs transition-all shadow-md flex items-center justify-center gap-1.5 cursor-pointer active:scale-95">
                            🎉 {{ __('Complete & Deliver') }}
                        </button>
                    </template>
                </div>

            </div>
        </template>

    </div>

    <!-- Edit Order Modal -->
    <div x-show="editModalOpen" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
         style="display: none;">
        <div @click.away="editModalOpen = false" 
             class="bg-slate-900 border border-slate-700/80 rounded-2xl w-full max-w-2xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
            
            <!-- Modal Header -->
            <div class="p-5 border-b border-slate-800 flex items-center justify-between bg-slate-950/60">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">✏️</span>
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-100 flex items-center gap-2">
                            <span>{{ __('Edit Order') }}</span>
                            <span class="text-amber-400 font-mono" x-text="'#' + (editingOrder ? editingOrder.id : '')"></span>
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ __('Modify items, quantities, table, and kitchen instructions') }}</p>
                    </div>
                </div>
                <button @click="editModalOpen = false" class="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-slate-100 flex items-center justify-center text-xs font-bold transition-all cursor-pointer">✕</button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="p-5 space-y-5 overflow-y-auto flex-grow">

                <!-- Previous Data Summary Card (Always Visible & Pre-loaded) -->
                <div class="p-3.5 rounded-xl bg-slate-950/80 border border-amber-500/30 flex flex-col gap-2.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-2">
                        <span class="font-extrabold text-amber-400 flex items-center gap-1.5">
                            <span>📋</span> <span>{{ __('Previous Data:') }}</span>
                        </span>
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="text-slate-400">{{ __('Type:') }} <strong class="text-white" x-text="getTypeLabel(editingOrder ? editingOrder.type : '')"></strong></span>
                            <span class="text-slate-400">{{ __('Table:') }} <strong :class="editingOrder && editingOrder.table_number ? 'text-amber-300' : 'text-slate-500'" x-text="(editingOrder && editingOrder.table_number) ? editingOrder.table_number : '{{ __('None') }}'"></strong></span>
                            <template x-if="editingOrder && editingOrder.pickup_token">
                                <span class="text-slate-400">{{ __('Token:') }} <strong class="text-purple-300" x-text="editingOrder.pickup_token"></strong></span>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-start gap-1.5 text-xs">
                        <span class="text-amber-400 font-bold shrink-0">📝 {{ __('Saved Note:') }}</span>
                        <span class="font-medium" :class="editingOrder && editingOrder.special_instructions ? 'text-slate-200' : 'text-slate-500'" x-text="(editingOrder && editingOrder.special_instructions) ? editingOrder.special_instructions : '{{ __('None') }}'"></span>
                    </div>
                </div>

                <!-- Order Type & Destination -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-slate-950/40 border border-slate-800/80">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5">{{ __('Order Type') }}</label>
                        <select x-model="editForm.type" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                            <option value="dine_in">🍽️ {{ __('Dine-in (Table)') }}</option>
                            <option value="takeaway">🥡 {{ __('Takeaway') }}</option>
                            <option value="delivery">🛵 {{ __('Delivery') }}</option>
                        </select>
                    </div>

                    <div x-show="editForm.type === 'dine_in'">
                        <label class="block text-xs font-bold text-slate-300 mb-1.5 flex items-center justify-between">
                            <span>{{ __('Table') }}</span>
                            <template x-if="editingOrder && editingOrder.table_number">
                                <span class="text-[10px] text-amber-400 bg-amber-500/10 px-2 py-0.5 rounded-full border border-amber-500/20">
                                    {{ __('Current Table:') }} <strong x-text="editingOrder.table_number"></strong>
                                </span>
                            </template>
                        </label>
                        <div class="flex items-center gap-2">
                            <select x-model="editForm.table_number" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                                <option value="">-- {{ __('Select Table') }} --</option>
                                <template x-if="editForm.table_number && !tables.some(t => String(t.table_number) === String(editForm.table_number))">
                                    <option :value="editForm.table_number" selected x-text="'{{ __('Table') }} ' + editForm.table_number + ' ({{ __('Current') }})'"></option>
                                </template>
                                @foreach($tables as $t)
                                    <option value="{{ $t->table_number }}">{{ __('Table') }} {{ $t->table_number }}{{ $t->floor ? ' (' . $t->floor->name . ')' : '' }}</option>
                                @endforeach
                            </select>
                            <input type="text" 
                                   x-model="editForm.table_number" 
                                   placeholder="{{ __('Or type table #') }}" 
                                   class="w-32 bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                        </div>
                    </div>

                    <div x-show="editForm.type === 'takeaway'">
                        <label class="block text-xs font-bold text-slate-300 mb-1.5">{{ __('Pickup Token') }}</label>
                        <input type="text" x-model="editForm.pickup_token" placeholder="TK-123" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                    </div>

                    <div x-show="editForm.type === 'delivery'" class="col-span-1 sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t border-slate-800/80">
                        <div>
                            <label class="block text-xs font-bold text-amber-400 mb-1.5 flex items-center gap-1">
                                <span>🛵</span>
                                <span>{{ __('Delivery Fee (EGP)') }}</span>
                            </label>
                            <input type="number" 
                                   step="0.5" 
                                   min="0" 
                                   x-model.number="editForm.delivery_fee" 
                                   placeholder="0.00" 
                                   class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-100 font-mono font-bold focus:outline-none focus:border-amber-500">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-300 mb-1.5 flex items-center gap-1">
                                <span>📍</span>
                                <span>{{ __('Delivery Address') }}</span>
                            </label>
                            <input type="text" 
                                   x-model="editForm.delivery_address" 
                                   placeholder="{{ __('Street, building, apt...') }}" 
                                   class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                        </div>
                        <div class="col-span-1 sm:col-span-3">
                            <label class="block text-xs font-bold text-slate-300 mb-1.5 flex items-center gap-1">
                                <span>⏱️</span>
                                <span>{{ __('Estimated Delivery Time') }}</span>
                            </label>
                            <div class="flex items-center gap-2">
                                <input type="text" 
                                       x-model="editForm.estimated_delivery_time" 
                                       placeholder="{{ __('e.g. 45 mins') }}" 
                                       class="flex-grow bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                                <button type="button" @click="editForm.estimated_delivery_time = '30 دقيقة'" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition-colors cursor-pointer">30 د</button>
                                <button type="button" @click="editForm.estimated_delivery_time = '45 دقيقة'" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition-colors cursor-pointer">45 د</button>
                                <button type="button" @click="editForm.estimated_delivery_time = '60 دقيقة'" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition-colors cursor-pointer">60 د</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Items Section -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-xs font-extrabold text-slate-200 uppercase tracking-wider flex items-center gap-1.5">
                            <span>🍔</span> <span>{{ __('Order Items') }}</span>
                        </h4>
                        <span class="text-xs text-amber-400 font-bold" x-text="editForm.items.length + ' {{ __('items') }}'"></span>
                    </div>

                    <!-- Current Items List in Form -->
                    <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                        <template x-for="(item, idx) in editForm.items" :key="idx">
                            <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800 flex items-center justify-between gap-3">
                                <div class="flex-grow min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-xs text-slate-100 truncate" x-text="item.name"></span>
                                        <template x-if="item.size">
                                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 border border-amber-500/30" x-text="item.size"></span>
                                        </template>
                                    </div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        <span x-text="parseFloat(item.price).toFixed(2) + ' {{ __('EGP') }}'"></span>
                                        <span class="mx-1">×</span>
                                        <span class="text-amber-300 font-semibold" x-text="(parseFloat(item.price) * parseInt(item.quantity)).toFixed(2) + ' {{ __('EGP') }}'"></span>
                                    </div>
                                </div>

                                <!-- Quantity controls & Remove button -->
                                <div class="flex items-center gap-2 shrink-0">
                                    <div class="flex items-center border border-slate-700 rounded-lg bg-slate-800 overflow-hidden">
                                        <button type="button" @click="decreaseItemQty(idx)" class="w-7 h-7 flex items-center justify-center hover:bg-slate-700 text-slate-300 font-bold text-xs transition-colors cursor-pointer">-</button>
                                        <span class="w-8 text-center text-xs font-bold text-slate-100" x-text="item.quantity"></span>
                                        <button type="button" @click="increaseItemQty(idx)" class="w-7 h-7 flex items-center justify-center hover:bg-slate-700 text-slate-300 font-bold text-xs transition-colors cursor-pointer">+</button>
                                    </div>

                                    <button type="button" @click="removeItemFromEdit(idx)" class="w-7 h-7 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 flex items-center justify-center text-xs transition-all cursor-pointer" title="{{ __('Remove Item') }}">
                                        🗑️
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Add New Item to Order Section with Searchable Combobox -->
                <div class="p-3.5 rounded-xl bg-slate-950/40 border border-slate-800/80 space-y-3" x-data="{ dropdownOpen: false }">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-400 flex items-center gap-1.5">
                            <span>➕</span> <span>{{ __('Add Item to Order') }}</span>
                        </span>

                        <template x-if="selectedMenuItem">
                            <span class="text-[11px] text-amber-300 font-semibold flex items-center gap-1.5 bg-amber-500/10 px-2.5 py-0.5 rounded-full border border-amber-500/20">
                                <span>{{ __('Selected:') }}</span>
                                <strong class="text-slate-100" x-text="selectedMenuItem.name"></strong>
                                <button type="button" 
                                        @click="clearSelectedNewItem()" 
                                        class="text-rose-400 hover:text-rose-300 font-bold ml-1 text-xs cursor-pointer"
                                        title="{{ __('Change Item') }}">✕</button>
                            </span>
                        </template>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                        <!-- Searchable Item Selector -->
                        <div class="sm:col-span-6 relative" @click.away="dropdownOpen = false">
                            <div class="relative">
                                <input type="text"
                                       x-model="itemSearchQuery"
                                       @focus="dropdownOpen = true"
                                       @input="dropdownOpen = true"
                                       :placeholder="selectedMenuItem ? selectedMenuItem.name : '🔍 {{ __('Search item by name...') }}'"
                                       class="w-full bg-slate-800 border border-slate-700 focus:border-amber-500 rounded-xl px-3 py-2 text-xs text-slate-100 placeholder-slate-400 focus:outline-none transition-all ltr:pr-8 rtl:pl-8">
                                <button type="button" 
                                        @click="dropdownOpen = !dropdownOpen" 
                                        class="absolute end-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-200 text-xs cursor-pointer">
                                    ▼
                                </button>
                            </div>

                            <!-- Search Filtered Dropdown List -->
                            <div x-show="dropdownOpen"
                                 x-transition
                                 class="absolute z-20 start-0 end-0 mt-1 max-h-52 overflow-y-auto bg-slate-900 border border-slate-700 rounded-xl shadow-2xl divide-y divide-slate-800"
                                 style="display: none;">
                                
                                <template x-for="menuItem in filteredAvailableItems(itemSearchQuery)" :key="menuItem.id">
                                    <div @click="selectItemFromSearch(menuItem); dropdownOpen = false; itemSearchQuery = '';"
                                         class="p-2.5 hover:bg-amber-500/15 cursor-pointer transition-colors flex items-center justify-between text-xs"
                                         :class="selectedNewItemId == menuItem.id ? 'bg-amber-500/20 text-amber-300 font-bold' : 'text-slate-200'">
                                        <span x-text="menuItem.name"></span>
                                        <span class="text-amber-400 font-semibold" x-text="parseFloat(menuItem.price).toFixed(2) + ' {{ __('EGP') }}'"></span>
                                    </div>
                                </template>

                                <div x-show="filteredAvailableItems(itemSearchQuery).length === 0" class="p-3 text-center text-xs text-slate-500">
                                    {{ __('No items match your search') }}
                                </div>
                            </div>
                        </div>

                        <!-- Sizes Selector (if item has sizes) -->
                        <div class="sm:col-span-3" x-show="selectedMenuItem && selectedMenuItem.options && selectedMenuItem.options.sizes && selectedMenuItem.options.sizes.length > 0">
                            <select x-model="selectedNewItemSize" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                                <template x-for="(sz, sidx) in (selectedMenuItem && selectedMenuItem.options ? selectedMenuItem.options.sizes : [])" :key="sidx">
                                    <option :value="typeof sz === 'object' ? (sz.name ? (sz.name.ar || sz.name.en || sz.name) : (sz.label || '')) : sz" x-text="typeof sz === 'object' ? (sz.name ? (sz.name.ar || sz.name.en || sz.name) : (sz.label || '')) + (sz.price > 0 ? ' (+' + sz.price + ')' : '') : sz"></option>
                                </template>
                            </select>
                        </div>

                        <div :class="(selectedMenuItem && selectedMenuItem.options && selectedMenuItem.options.sizes && selectedMenuItem.options.sizes.length > 0) ? 'sm:col-span-3' : 'sm:col-span-6'">
                            <button type="button" @click="addNewItemToOrder()" :disabled="!selectedNewItemId" class="w-full py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-40 disabled:cursor-not-allowed text-slate-950 font-extrabold text-xs transition-all flex items-center justify-center gap-1 cursor-pointer">
                                <span>➕</span> <span>{{ __('Add to Order') }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Special Instructions / Notes -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold text-slate-300 flex items-center gap-1">
                            <span>📝</span> <span>{{ __('Kitchen Notes / Special Instructions') }}</span>
                        </label>
                        <template x-if="editingOrder && editingOrder.special_instructions">
                            <span class="text-[10px] text-amber-400 bg-amber-500/10 px-2 py-0.5 rounded-full border border-amber-500/20 flex items-center gap-1">
                                <span>📌 {{ __('Previous Note:') }}</span>
                                <span class="text-white max-w-xs truncate" x-text="editingOrder.special_instructions"></span>
                            </span>
                        </template>
                    </div>
                    <textarea x-model="editForm.special_instructions" 
                              rows="2" 
                              placeholder="{{ __('e.g., No onion, extra spicy, urgent...') }}" 
                              class="w-full bg-slate-800 border border-slate-700 rounded-xl p-3 text-xs text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-500"></textarea>
                </div>

                <!-- Total Preview -->
                <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800 flex items-center justify-between text-xs">
                    <span class="text-slate-400 font-semibold">{{ __('Total Estimate:') }}</span>
                    <span class="text-base font-extrabold text-amber-400" x-text="calculateEditTotal() + ' {{ __('EGP') }}'"></span>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-4 bg-slate-950/90 border-t border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <button type="button" 
                        @click="printReceipt(editForm.id)" 
                        :disabled="printingOrderId === editForm.id" 
                        class="px-4 py-2 rounded-xl bg-blue-500/20 hover:bg-blue-500/30 text-blue-300 border border-blue-500/40 font-bold text-xs transition-all flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                        title="{{ __('Print Thermal Receipt (80mm)') }}">
                    <span x-show="printingOrderId !== editForm.id">🖨️</span>
                    <span x-show="printingOrderId === editForm.id" class="animate-spin text-xs">⏳</span>
                    <span>{{ __('Print Thermal Receipt') }}</span>
                </button>

                <div class="flex items-center gap-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition-all cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="button" @click="submitOrderEdit()" :disabled="savingEdit || editForm.items.length === 0" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-50 text-slate-950 font-extrabold text-xs transition-all shadow-lg shadow-amber-500/20 flex items-center gap-2 cursor-pointer">
                        <span x-show="savingEdit" class="animate-spin text-xs">⏳</span>
                        <span>💾 {{ __('Save Changes') }}</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- Delete / Cancel Order Confirmation Modal -->
    <div x-show="deleteModalOpen" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
         style="display: none;">
        <div @click.away="deleteModalOpen = false" 
             class="bg-slate-900 border border-slate-700/80 rounded-2xl w-full max-w-md p-6 shadow-2xl space-y-4">
            
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-2xl bg-rose-500/20 text-rose-400 border border-rose-500/30 flex items-center justify-center text-lg shrink-0">
                    🗑️
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-2">
                        <span>{{ __('Delete or Cancel Order') }}</span>
                        <span class="text-rose-400 font-mono" x-text="'#' + (deletingOrder ? deletingOrder.id : '')"></span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ __('Choose whether to cancel this order (sets table free and keeps history) or permanently delete it.') }}
                    </p>
                </div>
            </div>

            <template x-if="deletingOrder && deletingOrder.type === 'dine_in' && deletingOrder.table_number">
                <div class="p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs flex items-center gap-2">
                    <span>🍽️</span>
                    <span>{{ __('Table') }} <strong x-text="deletingOrder.table_number"></strong> {{ __('will be set back to available automatically.') }}</span>
                </div>
            </template>

            <div class="pt-2 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-end gap-2">
                <button type="button" @click="deleteModalOpen = false" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition-all cursor-pointer">
                    {{ __('Back') }}
                </button>
                <button type="button" @click="executeOrderDelete(false)" :disabled="deletingInProgress" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 font-bold text-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <span>🚫</span> <span>{{ __('Cancel Order') }}</span>
                </button>
                <button type="button" @click="executeOrderDelete(true)" :disabled="deletingInProgress" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-extrabold text-xs transition-all shadow-lg shadow-rose-600/30 flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <span x-show="deletingInProgress" class="animate-spin text-xs">⏳</span>
                    <span>🗑️</span> <span>{{ __('Permanent Delete') }}</span>
                </button>
            </div>

        </div>
    </div>

    <!-- Quick Delivery Fee & Details Modal -->
    <div x-show="quickDeliveryModalOpen" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
         style="display: none;">
        <div @click.away="quickDeliveryModalOpen = false" 
             class="bg-slate-900 border border-slate-700/80 rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-cyan-500/20 text-cyan-400 border border-cyan-500/30 flex items-center justify-center text-sm font-bold">🛵</span>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-100 flex items-center gap-1.5">
                            <span>{{ __('Update Delivery Details') }}</span>
                            <span class="text-amber-400 font-mono" x-text="'#' + (quickDeliveryOrder ? quickDeliveryOrder.id : '')"></span>
                        </h3>
                        <p class="text-[11px] text-slate-400" x-text="quickDeliveryOrder && quickDeliveryOrder.customer ? (quickDeliveryOrder.customer.name + ' (' + (quickDeliveryOrder.customer.phone || '') + ')') : ''"></p>
                    </div>
                </div>
                <button @click="quickDeliveryModalOpen = false" class="text-slate-400 hover:text-slate-200 text-sm font-bold">✕</button>
            </div>

            <!-- Modal Inputs -->
            <div class="space-y-3.5 text-xs">
                <div>
                    <label class="block text-xs font-bold text-amber-400 mb-1.5 flex items-center justify-between">
                        <span>🛵 {{ __('Delivery Fee (EGP)') }} *</span>
                        <span class="text-[10px] text-slate-400 font-normal">{{ __('Will be added to customer invoice') }}</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="number" 
                               step="0.5" 
                               min="0" 
                               x-model.number="quickDeliveryForm.delivery_fee" 
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-100 font-mono font-bold focus:outline-none focus:border-amber-500">
                        <button type="button" @click="quickDeliveryForm.delivery_fee = 15" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold border border-slate-700 text-xs cursor-pointer">15</button>
                        <button type="button" @click="quickDeliveryForm.delivery_fee = 20" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold border border-slate-700 text-xs cursor-pointer">20</button>
                        <button type="button" @click="quickDeliveryForm.delivery_fee = 25" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold border border-slate-700 text-xs cursor-pointer">25</button>
                        <button type="button" @click="quickDeliveryForm.delivery_fee = 30" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold border border-slate-700 text-xs cursor-pointer">30</button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5 flex items-center gap-1">
                        <span>📍</span>
                        <span>{{ __('Delivery Address') }}</span>
                    </label>
                    <input type="text" 
                           x-model="quickDeliveryForm.delivery_address" 
                           placeholder="{{ __('Street, building, apartment, floor...') }}" 
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5 flex items-center gap-1">
                        <span>⏱️</span>
                        <span>{{ __('Estimated Delivery Time') }}</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="text" 
                               x-model="quickDeliveryForm.estimated_delivery_time" 
                               placeholder="{{ __('e.g. 45 mins') }}" 
                               class="flex-grow bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                        <button type="button" @click="quickDeliveryForm.estimated_delivery_time = '30 دقيقة'" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition-colors cursor-pointer">30 د</button>
                        <button type="button" @click="quickDeliveryForm.estimated_delivery_time = '45 دقيقة'" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition-colors cursor-pointer">45 د</button>
                        <button type="button" @click="quickDeliveryForm.estimated_delivery_time = '60 دقيقة'" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition-colors cursor-pointer">60 د</button>
                    </div>
                </div>

                <!-- Total Amount Recalculation Preview -->
                <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800 flex items-center justify-between">
                    <div>
                        <span class="text-slate-400 block text-[11px]">{{ __('New Total with Delivery:') }}</span>
                        <span class="text-xs text-slate-500 font-mono" x-text="'({{ __('Old Total:') }} ' + (quickDeliveryOrder ? parseFloat(quickDeliveryOrder.total_amount).toFixed(2) : '0') + ' {{ __('EGP') }})'"></span>
                    </div>
                    <span class="text-base font-extrabold text-amber-400 font-mono" x-text="calculateQuickDeliveryTotal() + ' {{ __('EGP') }}'"></span>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="pt-3 border-t border-slate-800 flex items-center justify-end gap-2">
                <button type="button" @click="quickDeliveryModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition-all cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="button" 
                        @click="submitQuickDeliveryFee()" 
                        :disabled="savingDeliveryFee" 
                        class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-50 text-slate-950 font-extrabold text-xs transition-all shadow-lg shadow-amber-500/20 flex items-center gap-1.5 cursor-pointer">
                    <span x-show="savingDeliveryFee" class="animate-spin text-xs">⏳</span>
                    <span>💾 {{ __('Save & Update Order') }}</span>
                </button>
            </div>

        </div>
    </div>

    @php unset($order); @endphp
    <!-- Reusable Dynamic Thermal Receipt & Kitchen Ticket Templates (Hidden on screen, used by iframe thermal printer) -->
    <div style="display: none;" class="no-print">
        @include('components.thermal-receipt', ['order' => null, 'settings' => $settings, 'id' => 'kitchen-receipt-print-area'])
        @include('components.kitchen-ticket', ['order' => null, 'settings' => $settings, 'id' => 'kitchen-ticket-print-area'])
    </div>

</div>

<script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
<script>
function kitchenApp() {
    return {
        orders: @json($activeOrders),
        availableItems: @json($availableItems),
        tables: @json($tables),
        pollingInterval: null,
        pusher: null,
        soundEnabled: true,
        previousOrderIds: [],

        // Search Queries
        orderSearchQuery: '',
        itemSearchQuery: '',

        // Receipt Printing State
        receiptData: null,
        kitchenTicketData: null,
        printingOrderId: null,

        // Edit Modal State
        editModalOpen: false,
        editingOrder: null,
        savingEdit: false,
        selectedNewItemId: '',
        selectedNewItemSize: '',
        selectedMenuItem: null,
        editForm: {
            id: null,
            type: 'dine_in',
            table_number: '',
            pickup_token: '',
            delivery_fee: 0,
            delivery_address: '',
            estimated_delivery_time: '',
            special_instructions: '',
            items: []
        },

        // Quick Delivery Fee Modal State
        quickDeliveryModalOpen: false,
        quickDeliveryOrder: null,
        savingDeliveryFee: false,
        quickDeliveryForm: {
            delivery_fee: 0,
            delivery_address: '',
            estimated_delivery_time: ''
        },

        // Delete Modal State
        deleteModalOpen: false,
        deletingOrder: null,
        deletingInProgress: false,

        // Notification / Toast
        toastMessage: '',
        toastType: 'success',
        toastTimer: null,

        showToast(msg, type = 'success') {
            this.toastMessage = msg;
            this.toastType = type;
            if (this.toastTimer) clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => {
                this.toastMessage = '';
            }, 4000);
        },

        getTypeLabel(type) {
            const types = {
                'dine_in': '{{ __('Dine-in (Table)') }}',
                'takeaway': '{{ __('Takeaway') }}',
                'delivery': '{{ __('Delivery') }}'
            };
            return types[type] || type || '{{ __('None') }}';
        },

        get filteredOrders() {
            if (!this.orderSearchQuery || !this.orderSearchQuery.trim()) {
                return this.orders;
            }
            const q = this.orderSearchQuery.trim().toLowerCase();
            return this.orders.filter(o => {
                const idMatch = ('#' + o.id).toLowerCase().includes(q) || String(o.id).includes(q);
                const tableMatch = o.table_number && String(o.table_number).toLowerCase().includes(q);
                const tokenMatch = o.pickup_token && String(o.pickup_token).toLowerCase().includes(q);
                const noteMatch = o.special_instructions && o.special_instructions.toLowerCase().includes(q);
                const itemMatch = o.items && o.items.some(i => i.name && i.name.toLowerCase().includes(q));
                return idMatch || tableMatch || tokenMatch || noteMatch || itemMatch;
            });
        },

        filteredAvailableItems(query) {
            if (!query || !query.trim()) {
                return this.availableItems;
            }
            const q = query.trim().toLowerCase();
            return this.availableItems.filter(i => {
                const nameMatch = i.name && i.name.toLowerCase().includes(q);
                const priceMatch = String(i.price).includes(q);
                return nameMatch || priceMatch;
            });
        },

        selectItemFromSearch(menuItem) {
            this.selectedNewItemId = menuItem.id;
            this.onSelectNewItem();
        },

        clearSelectedNewItem() {
            this.selectedNewItemId = '';
            this.selectedMenuItem = null;
            this.selectedNewItemSize = '';
            this.itemSearchQuery = '';
        },

        startPolling() {
            this.previousOrderIds = this.orders.map(o => o.id);
            this.initPusher();
            // Slow fallback interval (45s) for reliability while Pusher handles real-time instantly
            this.pollingInterval = setInterval(() => {
                if (!this.editModalOpen && !this.deleteModalOpen && !this.quickDeliveryModalOpen) {
                    this.fetchOrders();
                }
            }, 45000);
        },

        initPusher() {
            try {
                if (typeof Pusher === 'undefined') return;
                const pusherKey = '{{ config('broadcasting.connections.pusher.key') }}';
                const pusherCluster = '{{ config('broadcasting.connections.pusher.options.cluster') }}';
                if (!pusherKey) return;

                Pusher.logToConsole = true;
                this.pusher = new Pusher(pusherKey, {
                    cluster: pusherCluster,
                    forceTLS: true
                });

                const channel = this.pusher.subscribe('kitchen-orders');
                channel.bind('OrderUpdated', (data) => {
                    if (!this.editModalOpen && !this.deleteModalOpen && !this.quickDeliveryModalOpen) {
                        this.fetchOrders();
                    }
                });
            } catch (err) {
                console.error('Kitchen Pusher error:', err);
            }
        },

        playChimeSound() {
            if (!this.soundEnabled) return;
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
                osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.15); // A5
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.5);
            } catch (e) {
                console.error('Audio chime error:', e);
            }
        },

        async fetchOrders() {
            try {
                let res = await fetch('{{ route('admin.kitchen.index') }}', {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                let data = await res.json();
                if (data.success) {
                    let newOrderFound = data.orders.some(o => !this.previousOrderIds.includes(o.id));
                    if (newOrderFound && this.previousOrderIds.length > 0) {
                        this.playChimeSound();
                    }
                    this.orders = data.orders;
                    if (data.available_items) {
                        this.availableItems = data.available_items;
                    }
                    if (data.tables) {
                        this.tables = data.tables;
                    }
                    this.previousOrderIds = data.orders.map(o => o.id);
                }
            } catch (err) {
                console.error('Kitchen polling error:', err);
            }
        },

        openEditModal(order) {
            this.editingOrder = order;
            this.selectedNewItemId = '';
            this.selectedNewItemSize = '';
            this.selectedMenuItem = null;
            this.itemSearchQuery = '';
            this.editForm = {
                id: order.id,
                type: order.type ? String(order.type) : 'dine_in',
                table_number: (order.table_number !== null && order.table_number !== undefined) ? String(order.table_number) : '',
                pickup_token: (order.pickup_token !== null && order.pickup_token !== undefined) ? String(order.pickup_token) : '',
                delivery_fee: (order.delivery_fee !== null && order.delivery_fee !== undefined) ? (parseFloat(order.delivery_fee) || 0) : 0,
                delivery_address: order.delivery_address || '',
                estimated_delivery_time: order.estimated_delivery_time || '',
                special_instructions: (order.special_instructions !== null && order.special_instructions !== undefined) ? String(order.special_instructions) : '',
                items: (order.items || []).map(i => ({
                    id: i.id,
                    item_id: i.item_id,
                    name: i.name,
                    price: parseFloat(i.price),
                    quantity: parseInt(i.quantity) || 1,
                    size: i.size || '',
                    modifiers: i.modifiers || []
                }))
            };
            this.editModalOpen = true;
        },

        openDeleteModal(order) {
            this.deletingOrder = order;
            this.deleteModalOpen = true;
        },

        onSelectNewItem() {
            this.selectedMenuItem = this.availableItems.find(i => i.id == this.selectedNewItemId) || null;
            if (this.selectedMenuItem && this.selectedMenuItem.options && this.selectedMenuItem.options.sizes && this.selectedMenuItem.options.sizes.length > 0) {
                let firstSz = this.selectedMenuItem.options.sizes[0];
                this.selectedNewItemSize = typeof firstSz === 'object' ? (firstSz.name ? (firstSz.name.ar || firstSz.name.en || firstSz.name) : (firstSz.label || '')) : firstSz;
            } else {
                this.selectedNewItemSize = '';
            }
        },

        addNewItemToOrder() {
            if (!this.selectedMenuItem) return;
            let price = parseFloat(this.selectedMenuItem.price);
            let size = this.selectedNewItemSize;

            if (size && this.selectedMenuItem.options && this.selectedMenuItem.options.sizes) {
                let foundSz = this.selectedMenuItem.options.sizes.find(s => {
                    let sName = typeof s === 'object' ? (s.name ? (s.name.ar || s.name.en || s.name) : (s.label || '')) : s;
                    return sName === size;
                });
                if (foundSz && typeof foundSz === 'object' && foundSz.price) {
                    price += parseFloat(foundSz.price);
                }
            }

            this.editForm.items.push({
                id: null,
                item_id: this.selectedMenuItem.id,
                name: this.selectedMenuItem.name,
                price: price,
                quantity: 1,
                size: size,
                modifiers: []
            });

            this.selectedNewItemId = '';
            this.selectedMenuItem = null;
            this.selectedNewItemSize = '';
            this.itemSearchQuery = '';
        },

        removeItemFromEdit(idx) {
            if (this.editForm.items.length <= 1) {
                alert('{{ __('Order must contain at least one item. If you wish to cancel the order, please use the Delete button.') }}');
                return;
            }
            this.editForm.items.splice(idx, 1);
        },

        increaseItemQty(idx) {
            this.editForm.items[idx].quantity++;
        },

        decreaseItemQty(idx) {
            if (this.editForm.items[idx].quantity > 1) {
                this.editForm.items[idx].quantity--;
            }
        },

        calculateEditTotal() {
            let total = 0;
            for (let it of this.editForm.items) {
                total += (parseFloat(it.price) || 0) * (parseInt(it.quantity) || 1);
            }
            let deliveryFee = (this.editForm.type === 'delivery') ? (parseFloat(this.editForm.delivery_fee) || 0) : 0;
            return (total + deliveryFee).toFixed(2);
        },

        openQuickDeliveryFeeModal(order) {
            this.quickDeliveryOrder = order;
            this.quickDeliveryForm = {
                delivery_fee: (order.delivery_fee !== null && order.delivery_fee !== undefined) ? (parseFloat(order.delivery_fee) || 0) : 0,
                delivery_address: order.delivery_address || '',
                estimated_delivery_time: order.estimated_delivery_time || ''
            };
            this.quickDeliveryModalOpen = true;
        },

        calculateQuickDeliveryTotal() {
            if (!this.quickDeliveryOrder) return '0.00';
            let oldDelivery = parseFloat(this.quickDeliveryOrder.delivery_fee) || 0;
            let currentTotal = parseFloat(this.quickDeliveryOrder.total_amount) || 0;
            let newDelivery = parseFloat(this.quickDeliveryForm.delivery_fee) || 0;
            let diff = newDelivery - oldDelivery;
            return Math.max(0, currentTotal + diff).toFixed(2);
        },

        async submitQuickDeliveryFee() {
            if (!this.quickDeliveryOrder) return;
            this.savingDeliveryFee = true;
            try {
                let res = await fetch(`/admin/kitchen/orders/${this.quickDeliveryOrder.id}/delivery-fee`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.quickDeliveryForm)
                });
                let data = await res.json();
                if (data.success && data.order) {
                    let idx = this.orders.findIndex(o => o.id === data.order.id);
                    if (idx !== -1) {
                        this.orders[idx] = data.order;
                    }
                    this.quickDeliveryModalOpen = false;
                    this.showToast(data.message || '{{ __('Delivery fee updated successfully.') }}', 'success');
                    await this.fetchOrders();
                } else {
                    alert(data.message || '{{ __('Failed to update delivery fee.') }}');
                }
            } catch (err) {
                console.error('Update delivery error:', err);
                alert('{{ __('Server connection error.') }}');
            } finally {
                this.savingDeliveryFee = false;
            }
        },

        async submitOrderEdit() {
            if (!this.editForm.items || this.editForm.items.length === 0) {
                alert('{{ __('Please add at least one item to the order.') }}');
                return;
            }
            this.savingEdit = true;
            try {
                let res = await fetch(`/admin/kitchen/orders/${this.editForm.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.editForm)
                });
                let data = await res.json();
                if (data.success) {
                    this.editModalOpen = false;
                    this.showToast(data.message || '{{ __('Order updated successfully.') }}', 'success');
                    await this.fetchOrders();
                } else {
                    alert(data.message || 'Error updating order');
                }
            } catch (err) {
                console.error(err);
                alert('Connection error');
            } finally {
                this.savingEdit = false;
            }
        },

        async executeOrderDelete(permanent = false) {
            if (!this.deletingOrder) return;
            this.deletingInProgress = true;
            try {
                let res = await fetch(`/admin/kitchen/orders/${this.deletingOrder.id}?permanent=${permanent ? 1 : 0}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                let data = await res.json();
                if (data.success) {
                    this.deleteModalOpen = false;
                    this.showToast(data.message || '{{ __('Order deleted successfully.') }}', 'success');
                    this.orders = this.orders.filter(o => o.id !== this.deletingOrder.id);
                    this.deletingOrder = null;
                    await this.fetchOrders();
                } else {
                    alert(data.message || 'Error processing request');
                }
            } catch (err) {
                console.error(err);
                alert('Connection error');
            } finally {
                this.deletingInProgress = false;
            }
        },

        async updateOrderStatus(orderId, status) {
            try {
                let res = await fetch(`/admin/kitchen/orders/${orderId}/status`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ status: status })
                });
                let data = await res.json();
                if (data.success) {
                    this.showToast(data.message || '{{ __('Order status updated!') }}', 'success');
                    this.fetchOrders();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (err) {
                alert('Connection error');
            }
        },

        getStatusLabel(status) {
            const labels = {
                'pending': '{{ __('New Order') }}',
                'in_kitchen': '{{ __('In Kitchen') }}',
                'ready': '{{ __('Ready') }}',
                'completed': '{{ __('Completed') }}'
            };
            return labels[status] || status;
        },

        formatTime(dateStr) {
            if (!dateStr) return '';
            let d = new Date(dateStr);
            return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        },

        getItemDescription(item) {
            if (item.translated_description) return item.translated_description;
            if (item.item && item.item.translated_description) return item.item.translated_description;
            if (item.item && item.item.description) {
                if (typeof item.item.description === 'string') return item.item.description;
                if (typeof item.item.description === 'object') {
                    const locale = '{{ app()->getLocale() }}';
                    return item.item.description[locale] || item.item.description['ar'] || item.item.description['en'] || '';
                }
            }
            return '';
        },

        async printReceipt(orderId) {
            if (!orderId) return;
            this.printingOrderId = orderId;
            try {
                let res = await fetch(`/admin/kitchen/orders/${orderId}/receipt-data`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                let data = await res.json();
                if (data.success && data.receipt) {
                    this.receiptData = data.receipt;
                    this.kitchenTicketData = data.receipt;
                    this.showToast('{{ __('Printing kitchen ticket...') }}', 'success');
                    this.$nextTick(() => {
                        setTimeout(() => {
                            const el = document.getElementById('kitchen-ticket-print-area') || document.getElementById('kitchen-receipt-print-area');
                            if (el && window.printKitchenTicket) {
                                window.printKitchenTicket(el.innerHTML);
                            } else if (el && window.printThermalReceipt) {
                                window.printThermalReceipt(el.innerHTML);
                            } else {
                                window.print();
                            }
                        }, 150);
                    });
                } else {
                    alert('Error fetching receipt data');
                }
            } catch (err) {
                console.error('Print error:', err);
                alert('Connection error');
            } finally {
                this.printingOrderId = null;
            }
        }
    }
}
</script>
@endsection
