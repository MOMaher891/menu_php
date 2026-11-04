@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    <!-- Header with Back & Print Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-800">
        <div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.orders.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700 transition-all flex items-center gap-1.5 cursor-pointer">
                    ⬅️ {{ __('Back to All Orders') }}
                </a>
                <h1 class="text-2xl font-extrabold text-slate-100 flex items-center gap-2">
                    <span>🛍️</span> <span>{{ __('Order') }} #{{ $order->id }}</span>
                    @if($order->pickup_token)
                        <span class="text-sm font-mono px-2.5 py-0.5 rounded-lg bg-amber-500/20 text-amber-400 border border-amber-500/30">
                            {{ $order->pickup_token }}
                        </span>
                    @endif
                </h1>
            </div>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('Placed on') }} {{ $order->created_at->format('Y-m-d H:i:s') }} ({{ $order->created_at->diffForHumans() }})
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <!-- 80mm Thermal Receipt Print Trigger -->
            <button 
                onclick="window.print()" 
                class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2 cursor-pointer active:scale-95"
            >
                <span>🖨️</span> <span>{{ __('Print Thermal Receipt (80mm)') }}</span>
            </button>
        </div>
    </div>

    <!-- Top Status Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Status -->
        <div class="card-glass p-4 rounded-2xl border border-slate-800 space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Status') }}</span>
            <div class="text-sm font-extrabold">
                @if($order->status === 'completed')
                    <span class="text-emerald-400">✅ {{ __('Completed') }}</span>
                @elseif($order->status === 'cancelled')
                    <span class="text-rose-400">❌ {{ __('Cancelled') }}</span>
                @elseif($order->status === 'refunded')
                    <span class="text-purple-400">↩️ {{ __('Refunded') }}</span>
                @elseif($order->status === 'pending')
                    <span class="text-amber-400">⏳ {{ __('Pending') }}</span>
                @elseif($order->status === 'in_kitchen' || $order->status === 'preparing')
                    <span class="text-blue-400">🍳 {{ __('In Kitchen') }}</span>
                @elseif($order->status === 'ready')
                    <span class="text-teal-400">🔔 {{ __('Ready') }}</span>
                @else
                    <span class="text-amber-400">⏳ {{ __($order->status) }}</span>
                @endif
            </div>
        </div>

        <!-- Order Type -->
        <div class="card-glass p-4 rounded-2xl border border-slate-800 space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Order Type') }}</span>
            <div class="text-sm font-extrabold text-slate-100 flex items-center gap-1.5">
                @if($order->type === 'dine_in')
                    <span>🍽️ {{ __('Dine-in') }}</span>
                    @if($order->table_number) <span class="text-amber-400 font-mono">({{ __('Table') }} {{ $order->table_number }})</span> @endif
                @elseif($order->type === 'delivery')
                    <span>🛵 {{ __('Delivery') }}</span>
                @else
                    <span>🥡 {{ __('Takeaway') }}</span>
                @endif
            </div>
        </div>

        <!-- Grand Total -->
        <div class="card-glass p-4 rounded-2xl border border-slate-800 space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Grand Total') }}</span>
            <div class="text-lg font-mono font-black text-amber-400">
                {{ number_format($order->total_amount, 2) }} {{ __('EGP') }}
            </div>
        </div>

        <!-- Serving Captain / Cashier -->
        <div class="card-glass p-4 rounded-2xl border border-slate-800 space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Cashier / Captain') }}</span>
            <div class="text-sm font-bold text-slate-200">
                👤 {{ $order->serving_captain ?? 'POS Terminal' }}
            </div>
        </div>
    </div>

    <!-- Content Columns -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left: Itemized Order Ledger (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="card-glass rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
                <div class="px-5 py-4 border-b border-slate-800 bg-slate-900/50 flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-slate-100 flex items-center gap-2">
                        <span>🍔</span> <span>{{ __('Order Items Ledger') }}</span>
                    </h2>
                    <span class="text-xs text-slate-400 font-mono">{{ $order->items->count() }} {{ __('unique item(s)') }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-start text-xs">
                        <thead>
                            <tr class="border-b border-slate-800/80 bg-slate-900/30 text-slate-400 uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-4 text-start font-bold">{{ __('Item') }}</th>
                                <th class="py-3 px-4 text-center font-bold">{{ __('Qty') }}</th>
                                <th class="py-3 px-4 text-end font-bold">{{ __('Unit Price') }}</th>
                                <th class="py-3 px-4 text-end font-bold">{{ __('Line Total') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60 text-slate-200">
                            @foreach($order->items as $item)
                                <tr class="hover:bg-slate-800/30 transition-colors">
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-slate-100 text-sm">{{ $item->name }}</div>
                                        @if(!empty($item->size))
                                            <div class="text-[10px] text-amber-300 font-medium mt-0.5">
                                                📏 {{ __('Size:') }} <span class="font-bold">{{ $item->size }}</span>
                                            </div>
                                        @endif
                                        @php
                                            $formattedItemMods = [];
                                            if (!empty($item->modifiers)) {
                                                $rawMods = is_array($item->modifiers) ? $item->modifiers : (json_decode($item->modifiers, true) ?? [$item->modifiers]);
                                                if (is_array($rawMods)) {
                                                    foreach ($rawMods as $m) {
                                                        if (is_string($m) || is_numeric($m)) {
                                                            $formattedItemMods[] = (string) $m;
                                                        } elseif (is_array($m)) {
                                                            $formattedItemMods[] = $m['name'] ?? ($m['label'] ?? ($m['name_ar'] ?? ($m['name_en'] ?? '')));
                                                        } elseif (is_object($m)) {
                                                            $formattedItemMods[] = $m->name ?? ($m->label ?? '');
                                                        }
                                                    }
                                                }
                                            }
                                            $formattedItemMods = array_filter($formattedItemMods);
                                        @endphp
                                        @if(!empty($formattedItemMods))
                                            <div class="text-[10px] text-emerald-400 font-medium mt-0.5 flex flex-wrap gap-1">
                                                <span>➕ {{ __('Extras:') }}</span>
                                                <span>{{ implode(', ', $formattedItemMods) }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-mono font-bold text-slate-100">
                                        x{{ $item->quantity }}
                                    </td>
                                    <td class="py-3.5 px-4 text-end font-mono text-slate-300">
                                        {{ number_format((float)$item->price, 2) }} {{ __('EGP') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-end font-mono font-extrabold text-amber-400">
                                        {{ number_format((float)$item->price * (int)$item->quantity, 2) }} {{ __('EGP') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Financial Breakdown Section -->
                <div class="p-5 border-t border-slate-800 bg-slate-950/40 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-400">
                        <span>{{ __('Subtotal:') }}</span>
                        <span class="font-mono">{{ number_format((float)$order->total_amount - (float)$order->tax_amount + (float)$order->discount_amount - (float)$order->delivery_fee, 2) }} {{ __('EGP') }}</span>
                    </div>
                    @if((float)$order->tax_amount > 0)
                        <div class="flex justify-between text-slate-400">
                            <span>{{ __('Tax / VAT:') }}</span>
                            <span class="font-mono">{{ number_format((float)$order->tax_amount, 2) }} {{ __('EGP') }}</span>
                        </div>
                    @endif
                    @if((float)$order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-400">
                            <span>{{ __('Discount:') }}</span>
                            <span class="font-mono">-{{ number_format((float)$order->discount_amount, 2) }} {{ __('EGP') }}</span>
                        </div>
                    @endif
                    @if((float)$order->delivery_fee > 0)
                        <div class="flex justify-between text-slate-400">
                            <span>{{ __('Delivery Fee:') }}</span>
                            <span class="font-mono">{{ number_format((float)$order->delivery_fee, 2) }} {{ __('EGP') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-base font-extrabold text-slate-100 pt-2 border-t border-slate-800">
                        <span>{{ __('Grand Total:') }}</span>
                        <span class="font-mono text-amber-400">{{ number_format((float)$order->total_amount, 2) }} {{ __('EGP') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Context & Payment Card (1 Col) -->
        <div class="space-y-6">
            <!-- Customer Card -->
            <div class="card-glass p-5 rounded-2xl border border-slate-800 space-y-3">
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider border-b border-slate-800 pb-2.5 flex items-center gap-1.5">
                    <span>👤</span> <span>{{ __('Customer Information') }}</span>
                </h3>
                @if($order->customer)
                    <div class="space-y-1.5 text-xs">
                        <div class="font-bold text-slate-100 text-sm">{{ $order->customer->name }}</div>
                        <div class="text-slate-400 font-mono flex items-center gap-1">📞 {{ $order->customer->phone }}</div>
                        @if($order->delivery_address)
                            <div class="text-slate-300 mt-2 p-2.5 rounded-xl bg-slate-900/60 border border-slate-800">
                                <span class="text-[10px] text-slate-500 font-bold block uppercase">{{ __('Delivery Address') }}</span>
                                <span class="mt-0.5 block">{{ $order->delivery_address }}</span>
                            </div>
                        @endif
                        @if($order->estimated_delivery_time)
                            <div class="text-slate-300 mt-2 p-2.5 rounded-xl bg-slate-900/60 border border-slate-800">
                                <span class="text-[10px] text-slate-500 font-bold block uppercase">{{ __('Estimated Delivery Time') }}</span>
                                <span class="mt-0.5 block font-bold text-amber-400">⏱️ {{ $order->estimated_delivery_time }}</span>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="text-xs text-slate-500 italic">{{ __('Walk-in Guest / No customer profile linked') }}</div>
                @endif
            </div>

            <!-- Payment Details Card -->
            <div class="card-glass p-5 rounded-2xl border border-slate-800 space-y-3">
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider border-b border-slate-800 pb-2.5 flex items-center gap-1.5">
                    <span>💳</span> <span>{{ __('Payment & Settlement') }}</span>
                </h3>
                @forelse($order->payments as $payment)
                    <div class="p-3 rounded-xl bg-slate-900/60 border border-slate-800 space-y-1 text-xs">
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-slate-200">{{ $payment->payment_method }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">{{ $payment->status }}</span>
                        </div>
                        <div class="flex justify-between items-center text-slate-400 text-[11px]">
                            <span>{{ __('Amount Paid:') }}</span>
                            <span class="font-mono font-bold text-slate-100">{{ number_format($payment->amount, 2) }} {{ __('EGP') }}</span>
                        </div>
                        @if($payment->transaction_id)
                            <div class="text-[10px] text-slate-500 font-mono">TX: {{ $payment->transaction_id }}</div>
                        @endif
                    </div>
                @empty
                    <div class="text-xs text-slate-500 italic">{{ __('No payment records found.') }}</div>
                @endforelse
            </div>

            <!-- Technical & Offline Reference -->
            <div class="card-glass p-5 rounded-2xl border border-slate-800 space-y-2 text-xs">
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider border-b border-slate-800 pb-2 flex items-center gap-1.5">
                    <span>⚙️</span> <span>{{ __('System Audit Data') }}</span>
                </h3>
                <div class="text-[11px] text-slate-400 space-y-1">
                    @if($order->client_uuid)
                        <div><span class="text-slate-500">UUID:</span> <span class="font-mono text-slate-300 text-[10px]">{{ $order->client_uuid }}</span></div>
                    @endif
                    @if($order->shift_id)
                        <div><span class="text-slate-500">{{ __('Shift:') }}</span> <span class="font-mono text-amber-400">#{{ $order->shift_id }}</span></div>
                    @endif
                    @if($order->special_instructions)
                        <div class="mt-2 p-2 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-300">
                            <span class="font-bold block text-[10px]">{{ __('Instructions:') }}</span>
                            {{ $order->special_instructions }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

    </div>

</div>

<!-- Reusable Thermal Receipt Template for Browser Print -->
@include('components.thermal-receipt', [
    'order' => $order,
    'settings' => $settings,
    'id' => 'receipt-print-area'
])
@endsection
