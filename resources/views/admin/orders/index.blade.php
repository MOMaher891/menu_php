@extends('layouts.admin')

@section('content')
<div x-data="ordersIndexApp()" class="space-y-6">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-100 flex items-center gap-2">
                <span>🛍️</span> <span>{{ __('Orders Management & Receipts') }}</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                {{ __('Browse historical orders, view itemized details, and re-print 80mm thermal receipts.') }}
            </p>
        </div>
        <div class="flex items-center gap-3">
            <x-export-dropdown route="/admin/orders" />
            <a href="{{ route('admin.pos.index') }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2">
                <span>⚡</span> <span>{{ __('New POS Order') }}</span>
            </a>
        </div>
    </div>

    <!-- Filters Bar -->
    <form method="GET" action="{{ route('admin.orders.index') }}" class="card-glass p-4 rounded-2xl border border-slate-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <!-- Search Input -->
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-400 mb-1">{{ __('Search Order / Customer / Token') }}</label>
            <input 
                type="text" 
                name="search" 
                value="{{ request('search') }}" 
                placeholder="{{ __('Order #, Token, Phone, Name, Table...') }}" 
                class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-500"
            >
        </div>

        <!-- Shift Filter -->
        <div>
            <label class="block text-[11px] font-semibold text-slate-400 mb-1">{{ __('Shift') }}</label>
            <select name="shift_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-100 focus:outline-none focus:border-amber-500">
                <option value="">-- {{ __('All Shifts') }} --</option>
                @if(isset($shifts))
                    @foreach($shifts as $sh)
                        <option value="{{ $sh->id }}" {{ request('shift_id') == $sh->id ? 'selected' : '' }}>
                            ⏱️ #{{ $sh->id }} ({{ $sh->user ? $sh->user->name : 'N/A' }}) - {{ $sh->status === 'open' ? '🟢 ' . __('Active') : '🔒 ' . __('Closed') }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>

        <!-- Type Filter -->
        <div>
            <label class="block text-[11px] font-semibold text-slate-400 mb-1">{{ __('Order Type') }}</label>
            <select name="type" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-100 focus:outline-none focus:border-amber-500">
                <option value="">-- {{ __('All Types') }} --</option>
                <option value="dine_in" {{ request('type') === 'dine_in' ? 'selected' : '' }}>🍽️ {{ __('Dine-in') }}</option>
                <option value="takeaway" {{ request('type') === 'takeaway' ? 'selected' : '' }}>🥡 {{ __('Takeaway') }}</option>
                <option value="delivery" {{ request('type') === 'delivery' ? 'selected' : '' }}>🛵 {{ __('Delivery') }}</option>
            </select>
        </div>

        <!-- Status Filter -->
        <div>
            <label class="block text-[11px] font-semibold text-slate-400 mb-1">{{ __('Status') }}</label>
            <select name="status" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-100 focus:outline-none focus:border-amber-500">
                <option value="">-- {{ __('All Statuses') }} --</option>
                <option value="in_kitchen" {{ request('status') === 'in_kitchen' ? 'selected' : '' }}>⏳ {{ __('In Kitchen') }}</option>
                <option value="ready" {{ request('status') === 'ready' ? 'selected' : '' }}>🔔 {{ __('Ready') }}</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>✅ {{ __('Completed') }}</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>❌ {{ __('Cancelled') }}</option>
                <option value="refunded" {{ request('status') === 'refunded' ? 'selected' : '' }}>↩️ {{ __('Refunded') }}</option>
            </select>
        </div>

        <!-- Filter Actions -->
        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span>🔍</span> <span>{{ __('Filter') }}</span>
            </button>
            <a href="{{ route('admin.orders.index') }}" class="py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-400 hover:text-slate-200 text-xs border border-slate-800 transition-all cursor-pointer">
                {{ __('Reset') }}
            </a>
        </div>
    </form>

    <!-- Orders Table -->
    <div class="card-glass rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead>
                    <tr class="border-b border-slate-800/80 bg-slate-900/60 text-slate-400 uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4 text-start font-bold">{{ __('Order ID') }}</th>
                        <th class="py-3 px-4 text-start font-bold">{{ __('Date & Time') }}</th>
                        <th class="py-3 px-4 text-start font-bold">{{ __('Customer / Table') }}</th>
                        <th class="py-3 px-4 text-start font-bold">{{ __('Type') }}</th>
                        <th class="py-3 px-4 text-center font-bold">{{ __('Items') }}</th>
                        <th class="py-3 px-4 text-end font-bold">{{ __('Total Amount') }}</th>
                        <th class="py-3 px-4 text-center font-bold">{{ __('Payment') }}</th>
                        <th class="py-3 px-4 text-center font-bold">{{ __('Status') }}</th>
                        <th class="py-3 px-4 text-center font-bold">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 text-slate-200">
                    @forelse($orders as $order)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <!-- Order ID & Token & Shift info -->
                            <td class="py-3.5 px-4 font-mono">
                                <div class="font-extrabold text-amber-400 text-sm">#{{ $order->order_number ?: $order->id }}</div>
                                @if($order->order_number && $order->order_number != $order->id)
                                    <div class="text-[9px] text-slate-500 font-mono">ID: #{{ $order->id }}</div>
                                @endif
                                @if($order->pickup_token)
                                    <div class="text-[10px] text-slate-400 font-semibold mt-0.5">{{ $order->pickup_token }}</div>
                                @endif
                                @if($order->client_uuid)
                                    <div class="text-[9px] text-slate-500 truncate max-w-[110px]" title="{{ $order->client_uuid }}">
                                        UUID: {{ substr($order->client_uuid, 0, 8) }}...
                                    </div>
                                @endif

                                <!-- Shift & Cashier Badge -->
                                <div class="mt-1.5">
                                    @if($order->shift)
                                        <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-cyan-500/10 border border-cyan-500/20 text-cyan-300 text-[10px] font-sans font-medium" title="{{ __('Shift Owner:') }} {{ $order->shift->user ? $order->shift->user->name : 'N/A' }}">
                                            <span>⏱️ {{ __('Shift') }} #{{ $order->shift->id }}</span>
                                            @if($order->shift->user)
                                                <span class="text-slate-400 font-normal">({{ $order->shift->user->name }})</span>
                                            @endif
                                        </div>
                                    @elseif(!empty($order->serving_captain) && $order->serving_captain !== 'Cashier')
                                        <div class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] text-slate-400 font-sans bg-slate-800/60 border border-slate-700/50">
                                            <span>👤</span> <span>{{ $order->serving_captain }}</span>
                                        </div>
                                    @else
                                        <div class="inline-flex items-center gap-1 text-[10px] text-slate-500 font-sans italic">
                                            <span>🌐</span> <span>{{ __('Online Order') }}</span>
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <!-- Date & Time -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="text-slate-200 font-medium">{{ $order->created_at->format('Y-m-d') }}</div>
                                <div class="text-[10px] text-slate-500 font-mono">{{ $order->created_at->format('H:i A') }}</div>
                            </td>

                            <!-- Customer / Table -->
                            <td class="py-3.5 px-4">
                                @if($order->customer)
                                    <div class="font-bold text-slate-100 flex items-center gap-1.5">
                                        <span>👤</span> <span>{{ $order->customer->name }}</span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $order->customer->phone }}</div>
                                @else
                                    <span class="text-slate-500 italic">{{ __('Walk-in Customer') }}</span>
                                @endif

                                @if($order->type === 'dine_in' && $order->table_number)
                                    <div class="text-[10px] text-amber-400/90 font-semibold mt-0.5">
                                        🍽️ {{ __('Table') }} {{ $order->table_number }}
                                    </div>
                                @endif
                            </td>

                            <!-- Type -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($order->type === 'dine_in')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-500/15 border border-blue-500/30 text-blue-300 font-bold text-[11px]">
                                        🍽️ {{ __('Dine-in') }}
                                    </span>
                                @elseif($order->type === 'delivery')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 font-bold text-[11px]">
                                        🛵 {{ __('Delivery') }}
                                    </span>
                                    @if($order->estimated_delivery_time)
                                        <div class="text-[10px] text-amber-400 font-medium mt-0.5">⏱️ {{ $order->estimated_delivery_time }}</div>
                                    @endif
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-500/30 text-amber-300 font-bold text-[11px]">
                                        🥡 {{ __('Takeaway') }}
                                    </span>
                                @endif
                            </td>

                            <!-- Items count -->
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 font-mono font-bold text-[11px]">
                                    {{ $order->items->sum('quantity') }} {{ __('items') }}
                                </span>
                            </td>

                            <!-- Total Amount -->
                            <td class="py-3.5 px-4 text-end font-mono font-extrabold text-amber-400 text-sm whitespace-nowrap">
                                {{ number_format($order->total_amount, 2) }} {{ __('EGP') }}
                            </td>

                            <!-- Payment Method -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-md bg-slate-800/80 border border-slate-700 text-slate-300 font-semibold text-[10px]">
                                    {{ $order->payments->first()->payment_method ?? 'Cash' }}
                                </span>
                            </td>

                            <!-- Status -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($order->status === 'completed')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                        {{ __('Completed') }}
                                    </span>
                                @elseif($order->status === 'cancelled')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30">
                                        {{ __('Cancelled') }}
                                    </span>
                                @elseif($order->status === 'refunded')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-purple-500/20 text-purple-400 border border-purple-500/30">
                                        {{ __('Refunded') }}
                                    </span>
                                @elseif($order->status === 'pending')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                        {{ __('Pending') }}
                                    </span>
                                @elseif($order->status === 'in_kitchen' || $order->status === 'preparing')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-500/20 text-blue-400 border border-blue-500/30">
                                        {{ __('In Kitchen') }}
                                    </span>
                                @elseif($order->status === 'ready')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-teal-500/20 text-teal-400 border border-teal-500/30">
                                        {{ __('Ready') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                        {{ __($order->status) }}
                                    </span>
                                @endif
                            </td>

                            <!-- Action Buttons -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <!-- Print Customer Thermal Receipt Button -->
                                    <button 
                                        @click="fetchAndPrint({{ $order->id }}, 'customer')" 
                                        :disabled="loadingReceipt === {{ $order->id }}"
                                        class="px-2 py-1.5 rounded-lg bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-slate-200 font-bold text-xs border border-slate-700 transition-all flex items-center gap-1 cursor-pointer active:scale-95"
                                        title="{{ __('Print Invoice') }}"
                                    >
                                        <span>🖨️</span>
                                        <span x-show="loadingReceipt !== {{ $order->id }}">{{ __('Print') }}</span>
                                        <span x-show="loadingReceipt === {{ $order->id }}">...</span>
                                    </button>

                                    <!-- Print Kitchen Ticket Button -->
                                    <button 
                                        @click="fetchAndPrint({{ $order->id }}, 'kitchen')" 
                                        :disabled="loadingReceipt === {{ $order->id }}"
                                        class="px-2 py-1.5 rounded-lg bg-slate-800 hover:bg-amber-600 hover:text-white text-amber-400 font-bold text-xs border border-slate-700 transition-all flex items-center gap-1 cursor-pointer active:scale-95"
                                        title="{{ __('Print Kitchen Ticket') }}"
                                    >
                                        <span>👨‍🍳</span>
                                        <span>{{ __('Kitchen') }}</span>
                                    </button>

                                    <!-- View Details Button -->
                                    <a 
                                        href="{{ route('admin.orders.show', $order) }}" 
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700 transition-all flex items-center gap-1"
                                        title="{{ __('View Order Details') }}"
                                    >
                                        <span>👁️</span> <span>{{ __('View') }}</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-500 italic">
                                <div class="text-3xl mb-2">🛍️</div>
                                <div class="text-sm font-semibold">{{ __('No orders found matching your criteria.') }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="p-4 border-t border-slate-800 bg-slate-900/40">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

    @php unset($order); @endphp
    <!-- Reusable Dynamic Thermal Receipt & Kitchen Ticket Templates (Hidden on screen, used by iframe printer) -->
    <div style="display: none;" class="no-print">
        @include('components.thermal-receipt', ['order' => null, 'settings' => $settings, 'id' => 'receipt-print-area'])
        @include('components.kitchen-ticket', ['order' => null, 'settings' => $settings, 'id' => 'kitchen-ticket-print-area'])
    </div>

</div>

<script>
function ordersIndexApp() {
    return {
        receiptData: null,
        kitchenTicketData: null,
        loadingReceipt: null,
        taxRate: {{ (float) ($settings['tax_rate'] ?? 15) }},

        async fetchAndPrint(orderId, type = 'customer') {
            this.loadingReceipt = orderId;
            try {
                let response = await fetch(`/admin/orders/${orderId}/receipt-data`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                let data = await response.json();
                if (data.success && data.receipt) {
                    this.receiptData = data.receipt;
                    this.kitchenTicketData = data.receipt;
                    this.$nextTick(() => {
                        setTimeout(() => {
                            if (type === 'kitchen') {
                                const el = document.getElementById('kitchen-ticket-print-area');
                                if (el && window.printKitchenTicket) {
                                    window.printKitchenTicket(el.innerHTML);
                                } else if (el && window.printThermalReceipt) {
                                    window.printThermalReceipt(el.innerHTML);
                                } else {
                                    window.print();
                                }
                            } else {
                                const el = document.getElementById('receipt-print-area');
                                if (el && window.printThermalReceipt) {
                                    window.printThermalReceipt(el.innerHTML);
                                } else {
                                    window.print();
                                }
                            }
                        }, 150);
                    });
                } else {
                    alert('⚠️ Error loading receipt data.');
                }
            } catch (err) {
                console.error('Failed to fetch receipt data:', err);
                alert('⚠️ Failed to load receipt data: ' + err.message);
            } finally {
                this.loadingReceipt = null;
            }
        }
    };
}
</script>
@endsection
