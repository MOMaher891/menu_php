@extends('layouts.admin')

@section('content')
<div x-data="kitchenApp()" x-init="startPolling()" class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 card-glass p-5 rounded-2xl border border-slate-800">
        <div>
            <h1 class="text-xl font-extrabold text-slate-100 flex items-center gap-2">
                👨‍🍳 <span>{{ __('Kitchen Display System (KDS)') }}</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('Real-time order statuses, table numbers, items, variations, and extras for kitchen staff.') }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <!-- Audio Chime Toggle Button -->
            <button @click="soundEnabled = !soundEnabled"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all border flex items-center gap-1.5"
                    :class="soundEnabled ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-slate-800 text-slate-400 border-slate-700'">
                <span x-text="soundEnabled ? '🔔 {{ __('Audio Alerts ON') }}' : '🔕 {{ __('Audio Alerts OFF') }}'"></span>
            </button>

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-semibold animate-pulse">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                {{ __('Live Updates Active (4s)') }}
            </span>

            <button @click="fetchOrders()" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition-all border border-slate-700">
                🔄 {{ __('Refresh') }}
            </button>
        </div>
    </div>

    <!-- Active Orders Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        
        <template x-if="orders.length === 0">
            <div class="col-span-full card-glass p-12 rounded-2xl text-center text-slate-400 border border-slate-800/80">
                <div class="text-4xl mb-3">🍳</div>
                <h3 class="text-base font-bold text-slate-200">{{ __('No Active Kitchen Orders') }}</h3>
                <p class="text-xs text-slate-500 mt-1">{{ __('New orders from POS and QR Menu will automatically appear here.') }}</p>
            </div>
        </template>

        <template x-for="order in orders" :key="order.id">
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
                            <span class="text-base font-extrabold text-amber-400" x-text="'#' + order.id"></span>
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
                            <div class="bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 px-3 py-1 rounded-xl text-xs font-bold">
                                🛵 {{ __('Delivery') }}
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Items List -->
                <div class="p-4 space-y-3 flex-grow overflow-y-auto max-h-72">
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
                                class="w-full py-2.5 rounded-xl bg-blue-500 hover:bg-blue-400 text-slate-950 font-extrabold text-xs transition-all shadow-md flex items-center justify-center gap-1.5">
                            👨‍🍳 {{ __('Start Preparing') }}
                        </button>
                    </template>

                    <template x-if="order.status === 'in_kitchen'">
                        <button @click="updateOrderStatus(order.id, 'ready')"
                                class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs transition-all shadow-md flex items-center justify-center gap-1.5">
                            ✅ {{ __('Mark Ready') }}
                        </button>
                    </template>

                    <template x-if="order.status === 'ready'">
                        <button @click="updateOrderStatus(order.id, 'completed')"
                                class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs transition-all shadow-md flex items-center justify-center gap-1.5">
                            🎉 {{ __('Complete & Deliver') }}
                        </button>
                    </template>
                </div>

            </div>
        </template>

    </div>
</div>

<script>
function kitchenApp() {
    return {
        orders: @json($activeOrders),
        pollingInterval: null,
        soundEnabled: true,
        previousOrderIds: [],

        startPolling() {
            this.previousOrderIds = this.orders.map(o => o.id);
            this.pollingInterval = setInterval(() => {
                this.fetchOrders();
            }, 4000);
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
                    this.previousOrderIds = data.orders.map(o => o.id);
                }
            } catch (err) {
                console.error('Kitchen polling error:', err);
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
        }
    }
}
</script>
@endsection
