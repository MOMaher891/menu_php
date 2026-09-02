@extends('layouts.admin')

@section('content')
<div x-data="{ 
    activeTab: 'profile', 
    expandedOrders: [], 
    receiptData: null, 
    loadingReceipt: null, 
    async fetchAndPrint(orderId) { 
        this.loadingReceipt = orderId; 
        try { 
            let res = await fetch(`/admin/orders/${orderId}/receipt-data`); 
            let data = await res.json(); 
            if (data.success && data.receipt) { 
                this.receiptData = data.receipt; 
                this.$nextTick(() => {
                    setTimeout(() => {
                        const el = document.getElementById('receipt-print-area');
                        if (el && window.printThermalReceipt) {
                            window.printThermalReceipt(el.innerHTML);
                        } else {
                            window.print();
                        }
                    }, 150);
                });
            } 
        } catch(e) { 
            console.error('Failed to print receipt:', e); 
        } finally { 
            this.loadingReceipt = null; 
        } 
    } 
}" class="space-y-6">
    <!-- Header with Back Button -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.crm.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700 transition-all flex items-center gap-1.5">
                    ⬅️ {{ __('Back to All Orders') }}
                </a>
                <h1 class="text-2xl font-bold text-slate-100 flex items-center gap-2">
                    👤 {{ __('Customer 360° Profile') }}
                </h1>
            </div>
            <p class="text-sm text-slate-400 mt-1">
                {{ __('Full 360° metrics, detailed itemized order ledger, and review feedback history.') }}
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Side: Customer Profile & Addresses Card -->
        <div class="lg:col-span-1 space-y-6">
            <div class="card-glass p-6 rounded-2xl relative overflow-hidden">
                <div class="flex flex-col items-center text-center">
                    <!-- Avatar -->
                    <div class="w-20 h-20 rounded-full bg-slate-800 border-2 border-amber-500/40 flex items-center justify-center font-bold text-2xl text-amber-400 mb-4 relative shadow-lg">
                        <span>{{ strtoupper(substr($customer->name, 0, 2)) }}</span>
                        <div class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-amber-500 flex items-center justify-center text-[10px] text-slate-950 font-bold border border-slate-900">
                            👑
                        </div>
                    </div>
                    
                    <h2 class="text-xl font-bold text-slate-100">{{ $customer->name }}</h2>
                    <p class="text-sm text-slate-400 mt-1 flex items-center gap-1">
                        📞 <span>{{ $customer->phone }}</span>
                    </p>

                    <div class="mt-4 flex items-center gap-4 border-t border-slate-800 pt-4 w-full justify-center">
                        <div class="flex flex-col items-center">
                            <span class="text-[10px] text-slate-500 uppercase font-bold tracking-wider mb-1">{{ __('Tier') }}</span>
                            <span class="text-xs px-3 py-1 rounded-full font-bold uppercase tracking-wide bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                {{ $customer->customer_tier ?? 'Gold' }}
                            </span>
                        </div>
                        <div class="w-[1px] h-8 bg-slate-800"></div>
                        <div class="flex flex-col items-center">
                            <span class="text-[10px] text-slate-500 uppercase font-bold tracking-wider mb-1">{{ __('Loyalty Points') }}</span>
                            <span class="text-sm font-extrabold text-amber-400 flex items-center gap-1">
                                ⭐ {{ $customer->loyalty_points ?? 0 }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Addresses List Card -->
            <div class="card-glass p-6 rounded-2xl">
                <h3 class="text-sm font-bold text-slate-300 uppercase tracking-wider mb-4 border-b border-slate-800 pb-3 flex items-center gap-2">
                    📍 {{ __('Registered Addresses') }}
                </h3>
                <div class="space-y-3">
                    @forelse($customer->addresses as $address)
                        <div class="p-3 rounded-xl bg-slate-900/50 border border-slate-800 relative">
                            @if($address->is_default)
                                <span class="absolute top-3 right-3 text-[9px] px-1.5 py-0.5 rounded font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">{{ __('DEFAULT') }}</span>
                            @endif
                            <p class="text-xs font-semibold text-slate-200">{{ $address->address_line }}</p>
                            <p class="text-[11px] text-slate-400 mt-1">{{ implode(', ', array_filter([$address->city, $address->state, $address->postal_code])) }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 italic">{{ __('No registered addresses.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Side: KPIs, Orders Ledger, Feedback -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Navigation Tabs -->
            <div class="border-b border-slate-800 flex gap-2">
                <button @click="activeTab = 'profile'" :class="activeTab === 'profile' ? 'border-amber-500 text-amber-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 font-bold text-sm border-b-2 transition-all">
                    📈 {{ __('Profile & KPIs') }}
                </button>
                <button @click="activeTab = 'orders'" :class="activeTab === 'orders' ? 'border-amber-500 text-amber-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 font-bold text-sm border-b-2 transition-all">
                    🛍️ {{ __('Order History') }} ({{ $customer->orders->count() }})
                </button>
                <button @click="activeTab = 'feedback'" :class="activeTab === 'feedback' ? 'border-amber-500 text-amber-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 font-bold text-sm border-b-2 transition-all">
                    ⭐ {{ __('Feedback & Complaints') }} ({{ $customer->feedbacks->count() }})
                </button>
            </div>

            <!-- Tab 1: KPIs Overview -->
            <div x-show="activeTab === 'profile'" class="space-y-6">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div class="card-glass p-4 rounded-xl flex flex-col justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Total Spent') }}</span>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-lg font-extrabold text-emerald-400">${{ number_format($customer->kpis['lifetime_spend'], 2) }}</span>
                            <span class="text-xl">💰</span>
                        </div>
                    </div>

                    <div class="card-glass p-4 rounded-xl flex flex-col justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Total Orders') }}</span>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-lg font-extrabold text-cyan-400">{{ $customer->kpis['total_orders_count'] }}</span>
                            <span class="text-xl">🛍️</span>
                        </div>
                    </div>

                    <div class="card-glass p-4 rounded-xl flex flex-col justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Average Order Value') }}</span>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-lg font-extrabold text-amber-400">${{ number_format($customer->kpis['average_order_value'], 2) }}</span>
                            <span class="text-xl">📊</span>
                        </div>
                    </div>

                    <div class="card-glass p-4 rounded-xl flex flex-col justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Satisfaction Index') }}</span>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-lg font-extrabold text-rose-400">{{ $customer->kpis['satisfaction_ratio'] }}%</span>
                            <span class="text-xl">⭐</span>
                        </div>
                    </div>
                </div>

                <!-- Sentiment Summary -->
                <div class="card-glass p-6 rounded-2xl">
                    <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-4">{{ __('Interaction Sentiment Summary') }}</h3>
                    <div class="grid grid-cols-3 gap-4 text-center">
                        <div class="p-3 bg-emerald-500/5 border border-emerald-500/10 rounded-xl">
                            <div class="text-xl">⭐</div>
                            <div class="text-sm font-extrabold text-emerald-400 mt-1">{{ $customer->kpis['compliments_count'] }}</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">{{ __('Compliments') }}</div>
                        </div>
                        <div class="p-3 bg-blue-500/5 border border-blue-500/10 rounded-xl">
                            <div class="text-xl">💡</div>
                            <div class="text-sm font-extrabold text-blue-400 mt-1">{{ $customer->kpis['suggestions_count'] }}</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">{{ __('Suggestions') }}</div>
                        </div>
                        <div class="p-3 bg-rose-500/5 border border-rose-500/10 rounded-xl">
                            <div class="text-xl">⚠️</div>
                            <div class="text-sm font-extrabold text-rose-400 mt-1">{{ $customer->kpis['complaints_count'] }}</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">{{ __('Complaints') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Detailed Order History Ledger -->
            <div x-show="activeTab === 'orders'" class="space-y-4" style="display: none;">
                @forelse($customer->orders as $order)
                    <div class="card-glass rounded-xl overflow-hidden border border-slate-800 p-4 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-800/80 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="text-xl">
                                    {{ $order->type === 'dine_in' ? '🍽️' : ($order->type === 'delivery' ? '🛵' : '🥡') }}
                                </span>
                                <div>
                                    <span class="block text-xs text-slate-400 font-mono">{{ $order->created_at->format('Y-m-d H:i') }}</span>
                                    <span class="block text-sm font-bold text-slate-100">
                                        {{ __('Order') }} #{{ $order->id }} - {{ __($order->type === 'dine_in' ? 'Dine-in' : ($order->type === 'delivery' ? 'Delivery' : 'Takeaway')) }}
                                        @if($order->table_number) ({{ __('Table') }} {{ $order->table_number }}) @endif
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase
                                    {{ $order->status === 'completed' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($order->status === 'cancelled' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30') }}">
                                    {{ __($order->status) }}
                                </span>
                                <span class="text-base font-extrabold text-slate-100">{{ number_format($order->total_amount, 2) }} {{ __('EGP') }}</span>
                                <button 
                                    @click="fetchAndPrint({{ $order->id }})" 
                                    :disabled="loadingReceipt === {{ $order->id }}"
                                    class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-slate-200 font-bold text-xs border border-slate-700 transition-all flex items-center gap-1 cursor-pointer"
                                    title="{{ __('Print 80mm Thermal Receipt') }}"
                                >
                                    <span>🖨️</span>
                                    <span x-show="loadingReceipt !== {{ $order->id }}">{{ __('Print') }}</span>
                                    <span x-show="loadingReceipt === {{ $order->id }}">...</span>
                                </button>
                                <a 
                                    href="{{ route('admin.orders.show', $order) }}" 
                                    class="px-2.5 py-1 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700 transition-all"
                                    title="{{ __('View Order Details') }}"
                                >
                                    👁️
                                </a>
                            </div>
                        </div>

                        <!-- Itemized Food List -->
                        <div class="space-y-2 text-xs bg-slate-900/40 p-3 rounded-xl border border-slate-800/50">
                            @foreach($order->items as $item)
                                <div class="flex justify-between items-center">
                                    <div class="space-y-0.5">
                                        <span class="font-bold text-slate-200">{{ $item->name }}</span>
                                        <span class="text-[10px] text-slate-400 px-1.5 py-0.5 rounded bg-slate-800">x{{ $item->quantity }}</span>
                                        @if($item->size)
                                            <span class="text-[10px] text-blue-400">({{ $item->size }})</span>
                                        @endif
                                    </div>
                                    <span class="font-mono text-slate-200">${{ number_format($item->total, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="card-glass p-8 rounded-2xl text-center text-slate-400 italic">
                        {{ __('No order history available for this customer.') }}
                    </div>
                @endforelse
            </div>

            <!-- Tab 3: Feedback & Complaints Tab -->
            <div x-show="activeTab === 'feedback'" class="space-y-4" style="display: none;">
                @forelse($customer->feedbacks as $fb)
                    <div class="card-glass p-4 rounded-xl space-y-3 border border-slate-800">
                        <div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                {{ $fb->category === 'compliment' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($fb->category === 'complaint' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-blue-500/20 text-blue-400 border border-blue-500/30') }}">
                                {{ $fb->category }}
                            </span>
                            <span class="text-xs text-slate-500 font-mono">{{ $fb->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        <p class="text-xs text-slate-300 bg-slate-900/50 p-3 rounded-lg border border-slate-800/50 italic font-medium">"{{ $fb->comment }}"</p>
                    </div>
                @empty
                    <div class="card-glass p-8 rounded-2xl text-center text-slate-400 italic">
                        {{ __('No feedback recorded for this customer.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    @php unset($order); @endphp
    <!-- Reusable Thermal Receipt Template for Browser Print -->
    <div style="display: none;" class="no-print">
        @include('components.thermal-receipt', ['order' => null, 'id' => 'receipt-print-area'])
    </div>
</div>

@endsection
