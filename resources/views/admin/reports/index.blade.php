@extends('layouts.admin')

@section('content')
<div x-data="reportsApp()" class="space-y-6">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-100 flex items-center gap-2">
                📊 {{ __('Financial Reports & Accounting') }}
                <span class="text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20 px-2.5 py-1 rounded-full uppercase tracking-wider">
                    {{ __('Reports Center') }}
                </span>
            </h1>
            <p class="text-sm text-slate-400 mt-1">
                {{ __('View sales collections, manage order refunds/voids, log waste losses, and inspect supplier ledger aging & P&L statements.') }}
            </p>
        </div>

        <!-- Date Range Filter Form & Export Toolbar -->
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-end gap-2 bg-slate-900/60 p-3 rounded-xl border border-slate-800">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">{{ __('Date Range') }}</label>
                    <select name="date_filter" x-model="dateFilter" class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-1.5 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                        <option value="today">{{ __('Today') }}</option>
                        <option value="this_month">{{ __('This Month') }}</option>
                        <option value="this_year">{{ __('This Year') }}</option>
                        <option value="custom">{{ __('Custom Range') }}</option>
                    </select>
                </div>

                <div x-show="dateFilter === 'custom'" class="flex items-center gap-2" style="display: none;">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">{{ __('From') }}</label>
                        <input type="date" name="start_date" value="{{ request('start_date') }}" class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-1.5 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">{{ __('To') }}</label>
                        <input type="date" name="end_date" value="{{ request('end_date') }}" class="bg-slate-950 border border-slate-700 rounded-lg px-3 py-1.5 text-xs text-slate-200 focus:outline-none focus:border-amber-500">
                    </div>
                </div>

                <button type="submit" class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow transition-all">
                    🔍 {{ __('Apply Filter') }}
                </button>
            </form>

            <!-- Export Dropdown -->
            <div x-data="{ open: false }" class="relative inline-block text-start print:hidden">
                <button @click="open = !open" type="button" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs border border-amber-500/30 transition-all flex items-center gap-2 shadow-lg">
                    📥 <span>{{ __('Export') }}</span>
                    <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>

                <div x-show="open" @click.outside="open = false" x-transition class="absolute right-0 rtl:left-0 rtl:right-auto mt-2 w-48 rounded-xl bg-slate-900 border border-slate-700 shadow-2xl z-50 py-2 divide-y divide-slate-800" style="display: none;">
                    <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Export Options') }}</div>
                    <div class="py-1">
                        <button type="button" @click="exportData('excel'); open = false" class="w-full text-start flex items-center gap-2 px-4 py-2 text-xs font-semibold text-emerald-400 hover:bg-emerald-500/10 transition-colors">
                            📊 <span>{{ __('Excel (.xlsx)') }}</span>
                        </button>
                        <button type="button" @click="exportData('pdf'); open = false" class="w-full text-start flex items-center gap-2 px-4 py-2 text-xs font-semibold text-rose-400 hover:bg-rose-500/10 transition-colors">
                            📄 <span>{{ __('PDF Document') }}</span>
                        </button>
                        <button type="button" @click="exportData('csv'); open = false" class="w-full text-start flex items-center gap-2 px-4 py-2 text-xs font-semibold text-blue-400 hover:bg-blue-500/10 transition-colors">
                            📝 <span>{{ __('CSV File') }}</span>
                        </button>
                    </div>
                    <div class="pt-1">
                        <button type="button" @click="open = false; window.print()" class="w-full text-start flex items-center gap-2 px-4 py-2 text-xs font-semibold text-amber-400 hover:bg-amber-500/10 transition-colors">
                            🖨️ <span>{{ __('Print Table') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Feedback Alerts -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs font-semibold">
            ✅ {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs font-semibold">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    <!-- Tabs List -->
    <div class="flex overflow-x-auto gap-2 border-b border-slate-800 pb-1 scrollbar-none">
        <button @click="activeTab = 'sales'" :class="activeTab === 'sales' ? 'border-amber-500 text-amber-400 font-bold' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 text-xs border-b-2 transition-all whitespace-nowrap">
            💰 {{ __('Sales & Payment Methods') }}
        </button>
        <button @click="activeTab = 'refunds_voids'" :class="activeTab === 'refunds_voids' ? 'border-amber-500 text-amber-400 font-bold' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 text-xs border-b-2 transition-all whitespace-nowrap">
            ↩️ {{ __('Refunds & Voids') }}
        </button>
        <button @click="activeTab = 'waste'" :class="activeTab === 'waste' ? 'border-amber-500 text-amber-400 font-bold' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 text-xs border-b-2 transition-all whitespace-nowrap">
            🍂 {{ __('Waste & Spoilage') }}
        </button>
        <button @click="activeTab = 'suppliers'" :class="activeTab === 'suppliers' ? 'border-amber-500 text-amber-400 font-bold' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 text-xs border-b-2 transition-all whitespace-nowrap">
            🚚 {{ __('Supplier Ledgers') }}
        </button>
        <button @click="activeTab = 'expenses'" :class="activeTab === 'expenses' ? 'border-amber-500 text-amber-400 font-bold' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 text-xs border-b-2 transition-all whitespace-nowrap">
            💸 {{ __('Operational Expenses') }}
        </button>
        <button @click="activeTab = 'pl'" :class="activeTab === 'pl' ? 'border-amber-500 text-amber-400 font-bold' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 text-xs border-b-2 transition-all whitespace-nowrap">
            📈 {{ __('Profit & Loss (P&L)') }}
        </button>
        <button @click="activeTab = 'shifts'" :class="activeTab === 'shifts' ? 'border-amber-500 text-amber-400 font-bold' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 text-xs border-b-2 transition-all whitespace-nowrap">
            💵 {{ __('Shifts Cash Variance') }}
        </button>
    </div>

    <!-- TAB Content Area -->
    <div class="space-y-6">

        <!-- 1. SALES & PAYMENT METHODS TAB -->
        <div x-show="activeTab === 'sales'" class="space-y-4">
            <div class="card-glass p-5 rounded-2xl border border-slate-800">
                <h3 class="text-sm font-bold text-slate-200 mb-4">💳 {{ __('Collections Breakdown by Payment Method / Gateway') }}</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-xs text-slate-300">
                        <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                            <tr>
                                <th class="px-6 py-4 text-start">{{ __('Payment Method') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Transaction Count') }}</th>
                                <th class="px-6 py-4 text-end">{{ __('Total Collected') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @php $totalCollected = 0; @endphp
                            @forelse($paymentBreakdown as $pay)
                                @php $totalCollected += $pay->total; @endphp
                                <tr class="hover:bg-slate-800/30 transition-colors">
                                    <td class="px-6 py-4 font-bold text-slate-200">
                                        @if(in_array($pay->payment_method, ['cash', 'Cash']))
                                            💵 {{ __('Cash') }}
                                        @elseif(in_array($pay->payment_method, ['card', 'Visa/Mastercard']))
                                            💳 {{ __('Visa/Mastercard') }}
                                        @elseif($pay->payment_method === 'Paymob')
                                            💳 {{ __('Paymob Gateway') }}
                                        @elseif($pay->payment_method === 'Fawry')
                                            🧾 {{ __('Fawry Collection') }}
                                        @elseif(in_array($pay->payment_method, ['wallet', 'Vodafone Cash/E-Wallets']))
                                            📱 {{ __('Vodafone Cash / E-Wallets') }}
                                        @elseif($pay->payment_method === 'InstaPay')
                                            ⚡ {{ __('InstaPay Transfer') }}
                                        @else
                                            ⚙️ {{ $pay->payment_method }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-slate-300 font-mono">{{ $pay->count }}</td>
                                    <td class="px-6 py-4 text-end font-mono text-emerald-400 font-bold">{{ __('EGP') }} {{ number_format($pay->total, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No collections data for this period.') }}</td>
                                </tr>
                            @endforelse
                            @if($totalCollected > 0)
                                <tr class="bg-slate-900/50 font-bold border-t border-slate-700">
                                    <td class="px-6 py-4 text-slate-100 uppercase">{{ __('Total Collections') }}</td>
                                    <td class="px-6 py-4 text-slate-300 font-mono">{{ $paymentBreakdown->sum('count') }}</td>
                                    <td class="px-6 py-4 text-end font-mono text-amber-400 font-extrabold text-sm">{{ __('EGP') }} {{ number_format($totalCollected, 2) }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 2. REFUNDS & VOIDS TAB -->
        <div x-show="activeTab === 'refunds_voids'" class="space-y-6" style="display: none;">
            <!-- Actions Section -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Refund Form -->
                <div class="card-glass p-5 rounded-2xl border border-slate-800">
                    <h3 class="text-sm font-bold text-slate-200 mb-4">↩️ {{ __('Issue Order Item Refund') }}</h3>
                    <form action="{{ route('admin.reports.refund') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Select Completed Order') }}</label>
                            <select name="order_id" x-model="selectedOrderForRefund" @change="updateRefundItems()" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-200">
                                <option value="">-- {{ __('Choose Order') }} --</option>
                                @foreach($completedOrdersForSelect as $ord)
                                    <option value="{{ $ord->id }}">{{ __('Order') }} #{{ $ord->id }} ({{ $ord->created_at->format('Y-m-d H:i') }}) - {{ __('EGP') }} {{ number_format($ord->total_amount, 2) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Select Item to Return (Optional - Leave blank for full order)') }}</label>
                            <select name="order_item_id" x-model="selectedItemForRefund" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-200">
                                <option value="">-- {{ __('Refund Whole Order') }} --</option>
                                <template x-for="item in refundItemsList" :key="item.id">
                                    <option :value="item.id" x-text="item.name + ' (' + item.quantity + 'x @ ' + '{{ __('EGP') }}' + ' ' + item.price + ')'"></option>
                                </template>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Returned Quantity') }}</label>
                                <input type="number" name="quantity" min="1" value="1" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Refund Payment Method') }}</label>
                                <select name="payment_method" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200">
                                    <option value="Cash">💵 {{ __('Cash') }}</option>
                                    <option value="Card">💳 {{ __('Card') }}</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Refund Reason') }}</label>
                            <input type="text" name="reason" placeholder="{{ __('Mandatory return reason...') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200">
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow transition-all">
                            ↩️ {{ __('Process Refund') }}
                        </button>
                    </form>
                </div>

                <!-- Void Form -->
                <div class="card-glass p-5 rounded-2xl border border-slate-800">
                    <h3 class="text-sm font-bold text-slate-200 mb-4">🚫 {{ __('Void / Cancel Item or Order') }}</h3>
                    <form action="{{ route('admin.reports.void') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Select Order') }}</label>
                            <select name="order_id" x-model="selectedOrderForVoid" @change="updateVoidItems()" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-200">
                                <option value="">-- {{ __('Choose Order') }} --</option>
                                @foreach($completedOrdersForSelect as $ord)
                                    <option value="{{ $ord->id }}">{{ __('Order') }} #{{ $ord->id }} ({{ $ord->created_at->format('Y-m-d H:i') }}) - {{ __('EGP') }} {{ number_format($ord->total_amount, 2) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Select Specific Item (Optional - Leave blank to cancel entire order)') }}</label>
                            <select name="order_item_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-200">
                                <option value="">-- {{ __('Cancel Whole Order') }} --</option>
                                <template x-for="item in voidItemsList" :key="item.id">
                                    <option :value="item.id" x-text="item.name + ' (' + item.quantity + 'x)'"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Mandatory Cancellation Reason') }}</label>
                            <input type="text" name="reason" placeholder="{{ __('Why is this order/item being cancelled?') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200">
                        </div>

                        <div class="p-3 bg-rose-500/10 border border-rose-500/20 rounded-xl space-y-2">
                            <label class="block text-[11px] font-bold text-rose-400 uppercase">🛡️ {{ __('Manager Security PIN Override') }}</label>
                            <input type="password" name="manager_pin" maxlength="6" placeholder="{{ __('Enter PIN...') }}" required class="w-full bg-slate-950 border border-rose-500/30 rounded-lg px-3 py-2 text-xs text-slate-100 text-center font-mono focus:outline-none focus:border-rose-500">
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs shadow transition-all">
                            🚫 {{ __('Authorize & Log Cancel / Void') }}
                        </button>
                    </form>
                </div>
            </div>

            <!-- Refunds Log -->
            <div class="card-glass p-5 rounded-2xl border border-slate-800">
                <h3 class="text-sm font-bold text-slate-200 mb-4">↩️ {{ __('Refunds Transaction History') }}</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-xs text-slate-300">
                        <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                            <tr>
                                <th class="px-6 py-4 text-start">{{ __('Refund ID') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Order ID') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Returned Item') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Reason') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Payment Method') }}</th>
                                <th class="px-6 py-4 text-end">{{ __('Refunded Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse($refunds as $ref)
                                <tr class="hover:bg-slate-800/30 transition-colors">
                                    <td class="px-6 py-4 font-mono font-bold text-slate-400">#{{ $ref->id }}</td>
                                    <td class="px-6 py-4 font-bold text-amber-400">{{ __('Order') }} #{{ $ref->order_id }}</td>
                                    <td class="px-6 py-4">
                                        @if($ref->orderItem)
                                            <span class="font-semibold text-slate-200 block">{{ $ref->orderItem->name }}</span>
                                            <span class="text-[10px] text-slate-400">{{ __('Qty:') }} {{ $ref->quantity }}</span>
                                        @else
                                            <span class="text-rose-400 font-bold uppercase text-[10px]">{{ __('Entire Order') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 italic text-slate-400">"{{ $ref->reason }}"</td>
                                    <td class="px-6 py-4 text-slate-300 font-semibold">{{ __($ref->payment_method) }}</td>
                                    <td class="px-6 py-4 text-end font-mono text-rose-400 font-bold">{{ __('EGP') }} {{ number_format($ref->refund_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No refunds logged for this period.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Cancellations Log -->
            <div class="card-glass p-5 rounded-2xl border border-slate-800">
                <h3 class="text-sm font-bold text-slate-200 mb-4">🚫 {{ __('Void & Cancellation Authorization Log') }}</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-xs text-slate-300">
                        <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                            <tr>
                                <th class="px-6 py-4 text-start">{{ __('Void ID') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Cancelled Item / Order') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Reason') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Staff ID') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Approved By (Manager)') }}</th>
                                <th class="px-6 py-4 text-end">{{ __('Date & Time') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse($cancellations as $can)
                                <tr class="hover:bg-slate-800/30 transition-colors">
                                    <td class="px-6 py-4 font-mono font-bold text-slate-400">#{{ $can->id }}</td>
                                    <td class="px-6 py-4 font-bold text-slate-200">
                                        {{ strpos($can->item_name, 'Order #') === 0 ? __('Order') . ' #' . filter_var($can->item_name, FILTER_SANITIZE_NUMBER_INT) . ' (' . __('Entire') . ')' : __($can->item_name) }} ({{ $can->quantity }}x)
                                    </td>
                                    <td class="px-6 py-4 italic text-slate-400">"{{ $can->reason }}"</td>
                                    <td class="px-6 py-4 text-slate-300">{{ $can->user->name ?? 'Staff' }}</td>
                                    <td class="px-6 py-4 text-emerald-400 font-semibold">🔑 {{ $can->approver->name ?? 'Manager' }}</td>
                                    <td class="px-6 py-4 text-end text-slate-500 font-mono">{{ $can->created_at->format('Y-m-d H:i') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No voids logged for this period.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 3. WASTE & SPOILAGE TAB -->
        <div x-show="activeTab === 'waste'" class="space-y-6" style="display: none;">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Log Waste Form -->
                <div class="md:col-span-1 card-glass p-5 rounded-2xl border border-slate-800 h-fit">
                    <h3 class="text-sm font-bold text-slate-200 mb-4">🍂 {{ __('Log Inventory Damage / Spoilage') }}</h3>
                    <form action="{{ route('admin.reports.waste') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Select Ingredient / Raw Material') }}</label>
                            <select name="raw_material_id" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-200">
                                <option value="">-- {{ __('Choose Ingredient') }} --</option>
                                @foreach($rawMaterials as $mat)
                                    <option value="{{ $mat->id }}">{{ $mat->name }} ({{ $mat->unit }}) - {{ __('cost:') }} {{ __('EGP') }} {{ $mat->cost_price }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Wasted Quantity') }}</label>
                                <input type="number" step="0.001" name="quantity" placeholder="0.00" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Reason') }}</label>
                                <select name="reason" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200">
                                    <option value="Expired">{{ __('Expired') }}</option>
                                    <option value="Burned">{{ __('Burned') }}</option>
                                    <option value="Dropped">{{ __('Dropped') }}</option>
                                    <option value="Preparation Waste">{{ __('Preparation Waste') }}</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Additional Notes') }}</label>
                            <textarea name="notes" rows="2" placeholder="{{ __('e.g. dropped whole tray') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200"></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow transition-all">
                            🍂 {{ __('Record Spoilage Loss') }}
                        </button>
                    </form>
                </div>

                <!-- Waste Spoilage History -->
                <div class="md:col-span-2 card-glass p-5 rounded-2xl border border-slate-800">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-sm font-bold text-slate-200">🍂 {{ __('Waste & Spoilage Log') }}</h3>
                        <span class="px-3 py-1 rounded bg-rose-500/10 border border-rose-500/20 text-rose-400 font-bold text-xs">
                            {{ __('Total Financial Loss:') }} {{ __('EGP') }} {{ number_format($totalWasteLoss, 2) }}
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-xs text-slate-300">
                            <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="px-6 py-4 text-start">{{ __('Material') }}</th>
                                    <th class="px-6 py-4 text-start">{{ __('Quantity Wasted') }}</th>
                                    <th class="px-6 py-4 text-start">{{ __('Reason') }}</th>
                                    <th class="px-6 py-4 text-start">{{ __('Logged By') }}</th>
                                    <th class="px-6 py-4 text-end">{{ __('Financial Loss') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60">
                                @forelse($wastes as $wst)
                                    <tr class="hover:bg-slate-800/30 transition-colors">
                                        <td class="px-6 py-4 font-semibold text-slate-100">{{ $wst->rawMaterial->name ?? 'Deleted Material' }}</td>
                                        <td class="px-6 py-4 text-slate-300 font-mono">{{ $wst->quantity }} {{ $wst->rawMaterial->unit ?? '' }}</td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                                {{ $wst->reason === 'Expired' ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : ($wst->reason === 'Burned' ? 'bg-orange-500/20 text-orange-400 border border-orange-500/30' : ($wst->reason === 'Dropped' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-purple-500/20 text-purple-400 border border-purple-500/30')) }}">
                                                {{ __($wst->reason) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-slate-400">{{ $wst->user->name ?? 'System' }}</td>
                                        <td class="px-6 py-4 text-end font-mono text-rose-400 font-bold">{{ __('EGP') }} {{ number_format($wst->loss_amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No waste logged for this period.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. SUPPLIER LEDGERS TAB -->
        <div x-show="activeTab === 'suppliers'" class="space-y-6" style="display: none;">
            <div class="card-glass p-5 rounded-2xl border border-slate-800">
                <h3 class="text-sm font-bold text-slate-200 mb-4">🚚 {{ __('Supplier Invoice Aging & Payables Ledger') }}</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-xs text-slate-300">
                        <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                            <tr>
                                <th class="px-6 py-4 text-start">{{ __('Supplier') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Total Invoices') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Total Invoiced Value') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Paid to Date') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Current Debt Balance') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Overdue Debt') }}</th>
                                <th class="px-6 py-4 text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse($supplierLedgers as $led)
                                <tr class="hover:bg-slate-800/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <span class="font-bold text-slate-100 text-sm block">{{ $led['supplier']->name }}</span>
                                        <span class="text-slate-400 text-[11px] block">{{ $led['supplier']->company_name }}</span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-slate-300">{{ $led['total_invoices'] }} {{ __('Invoices') }}</td>
                                    <td class="px-6 py-4 font-mono">{{ number_format($led['total_amount'], 2) }} {{ __('EGP') }}</td>
                                    <td class="px-6 py-4 text-emerald-400 font-mono">{{ number_format($led['total_paid'], 2) }} {{ __('EGP') }}</td>
                                    <td class="px-6 py-4 font-extrabold text-sm font-mono {{ $led['debt_balance'] > 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                                        {{ number_format($led['debt_balance'], 2) }} {{ __('EGP') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($led['overdue_debt'] > 0)
                                            <span class="block font-bold text-rose-400 font-mono">{{ number_format($led['overdue_debt'], 2) }} {{ __('EGP') }}</span>
                                            <span class="block text-[10px] text-rose-500 font-semibold">🚨 {{ $led['overdue_count'] }} {{ __('Overdue Invoices') }}</span>
                                        @else
                                            <span class="text-emerald-400 font-semibold">{{ __('None') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <button @click="showStatement({{ $led['supplier']->id }})" class="px-3 py-1.5 rounded-lg bg-amber-500/10 text-amber-400 border border-amber-500/20 hover:bg-amber-500 hover:text-slate-950 font-bold text-[11px] transition-all">
                                            📄 {{ __('View Statement') }}
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No suppliers found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 5. OPERATIONAL EXPENSES TAB -->
        <div x-show="activeTab === 'expenses'" class="space-y-6" style="display: none;">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Manage Categories -->
                <div class="md:col-span-1 card-glass p-5 rounded-2xl border border-slate-800 space-y-4">
                    <h3 class="text-sm font-bold text-slate-200">🌿 {{ __('Add Custom Expense Category') }}</h3>
                    <form action="{{ route('admin.reports.expenses.categories.store') }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">{{ __('Category Name') }}</label>
                            <input type="text" name="name" required placeholder="{{ __('e.g. Delivery, Advertising') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200">
                        </div>
                        <button type="submit" class="w-full py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow transition-all">
                            ➕ {{ __('Add Category') }}
                        </button>
                    </form>

                    <div class="border-t border-slate-800 pt-3">
                        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">{{ __('Active Categories') }}</label>
                        <div class="space-y-1.5 max-h-56 overflow-y-auto pr-1">
                            @foreach($expenseCategories as $cat)
                                <div class="flex items-center justify-between p-2 rounded bg-slate-900/60 border border-slate-800 text-[11px]">
                                    <span class="font-semibold text-slate-200">{{ __($cat->name) }}</span>
                                    @if($cat->is_predefined)
                                        <span class="text-[9px] px-1 bg-slate-800 text-slate-500 rounded font-mono">{{ __('System') }}</span>
                                    @else
                                        <form action="{{ route('admin.reports.expenses.categories.destroy', $cat->id) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('Delete this custom category?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-400 hover:text-rose-300 font-bold">🗑️</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Expenses Breakdown chart table -->
                <div class="md:col-span-2 card-glass p-5 rounded-2xl border border-slate-800">
                    <h3 class="text-sm font-bold text-slate-200 mb-4">💸 {{ __('Expenses Grouped by Category') }}</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-xs text-slate-300">
                            <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="px-6 py-4 text-start">{{ __('Expense Category') }}</th>
                                    <th class="px-6 py-4 text-end">{{ __('Total Spent') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60">
                                @php $totalExpensesAmount = 0; @endphp
                                @forelse($expenseBreakdown as $catName => $amount)
                                    @php $totalExpensesAmount += $amount; @endphp
                                    <tr class="hover:bg-slate-800/30 transition-colors">
                                        <td class="px-6 py-4 font-bold text-slate-200">{{ __($catName) }}</td>
                                        <td class="px-6 py-4 text-end font-mono text-rose-400 font-bold">{{ __('EGP') }} {{ number_format($amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No operational expenses logged for this period.') }}</td>
                                    </tr>
                                @endforelse
                                @if($totalExpensesAmount > 0)
                                    <tr class="bg-slate-900/50 font-bold border-t border-slate-700">
                                        <td class="px-6 py-4 text-slate-100 uppercase">{{ __('Total Expenses') }}</td>
                                        <td class="px-6 py-4 text-end font-mono text-amber-400 font-extrabold text-sm">{{ __('EGP') }} {{ number_format($totalExpensesAmount, 2) }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. PROFIT & LOSS (P&L) TAB -->
        <div x-show="activeTab === 'pl'" class="space-y-6" style="display: none;">
            <div class="card-glass p-6 rounded-2xl border border-slate-800 max-w-3xl mx-auto">
                <div class="border-b border-slate-800 pb-4 text-center">
                    <h2 class="text-xl font-bold bg-gradient-to-r from-amber-400 to-amber-200 bg-clip-text text-transparent uppercase">{{ __('Statement of Profit or Loss') }}</h2>
                    <p class="text-xs text-slate-400 mt-1 font-mono">
                        {{ __('Reporting Period:') }} {{ $startDate->format('Y-m-d') }} {{ __('to') }} {{ $endDate->format('Y-m-d') }}
                    </p>
                </div>

                <div class="space-y-4 py-6 text-sm">
                    <!-- Gross Revenue -->
                    <div class="flex justify-between items-center border-b border-slate-800/60 pb-2">
                        <span class="font-bold text-slate-100">1. {{ __('Gross Sales (F&B Subtotal)') }} <span class="text-xs font-normal text-slate-400">(إجمالي المبيعات)</span></span>
                        <span class="font-mono text-slate-200">{{ __('EGP') }} {{ number_format($pl['gross_sales'], 2) }}</span>
                    </div>

                    <!-- Deductions -->
                    <div class="flex justify-between items-center text-slate-300 pl-4 border-b border-slate-800/40 pb-2">
                        <span>{{ __('Less: Discounts issued') }} <span class="text-xs text-slate-500">(الخصومات)</span></span>
                        <span class="font-mono text-rose-400">({{ number_format($pl['discounts'], 2) }})</span>
                    </div>
                    <div class="flex justify-between items-center text-slate-300 pl-4 border-b border-slate-800/40 pb-2">
                        <span>{{ __('Less: Order refunds') }} <span class="text-xs text-slate-500">(المرتجعات)</span></span>
                        <span class="font-mono text-rose-400">({{ number_format($pl['refunds'], 2) }})</span>
                    </div>

                    <!-- Net Sales -->
                    <div class="flex justify-between items-center bg-slate-900/40 p-2.5 rounded-lg border border-slate-800 font-extrabold text-slate-100">
                        <span>2. {{ __('Net Sales Revenue') }} <span class="text-xs font-normal text-slate-400">(صافي المبيعات)</span></span>
                        <span class="font-mono text-emerald-400">{{ __('EGP') }} {{ number_format($pl['net_sales'], 2) }}</span>
                    </div>

                    <!-- COGS -->
                    <div class="flex justify-between items-center border-b border-slate-800/60 pb-2 pt-2">
                        <span class="font-bold text-slate-100">3. {{ __('Less: Cost of Goods Sold (COGS)') }} <span class="text-xs font-normal text-slate-400">(تكلفة الخامات والمبيعات)</span></span>
                        <span class="font-mono text-rose-400">({{ number_format($pl['cogs'], 2) }})</span>
                    </div>

                    <!-- Gross Profit -->
                    <div class="flex justify-between items-center bg-amber-500/10 p-2.5 rounded-lg border border-amber-500/20 font-extrabold text-slate-100">
                        <span>4. {{ __('Gross Profit') }} <span class="text-xs font-normal text-slate-400">(مجمل الربح)</span></span>
                        <span class="font-mono text-amber-400">{{ __('EGP') }} {{ number_format($pl['gross_profit'], 2) }}</span>
                    </div>

                    <!-- OpEx -->
                    <div class="flex justify-between items-center text-slate-300 pl-4 border-b border-slate-800/40 pb-2 pt-2">
                        <span>{{ __('Less: Total Operational Expenses') }} <span class="text-xs text-slate-500">(إجمالي المصروفات)</span></span>
                        <span class="font-mono text-rose-400">({{ number_format($pl['expenses'], 2) }})</span>
                    </div>
                    <div class="flex justify-between items-center text-slate-300 pl-4 border-b border-slate-800/40 pb-2">
                        <span>{{ __('Less: Waste & Spoilage loss') }} <span class="text-xs text-slate-500">(الخسائر التالفة)</span></span>
                        <span class="font-mono text-rose-400">({{ number_format($pl['waste_loss'], 2) }})</span>
                    </div>

                    <!-- Net Operating Profit -->
                    <div class="flex justify-between items-center bg-emerald-500/10 p-3 rounded-xl border border-emerald-500/20 font-extrabold text-slate-100 text-base">
                        <span>5. {{ __('Net Operating Profit') }} <span class="text-xs font-normal text-slate-400">(صافي الأرباح التشغيلية)</span></span>
                        <span class="font-mono {{ $pl['net_operating_profit'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ __('EGP') }} {{ number_format($pl['net_operating_profit'], 2) }}
                        </span>
                    </div>
                </div>

                <div class="border-t border-slate-800 pt-4 flex justify-between text-[11px] text-slate-500 font-semibold font-mono">
                    <span>{{ __('Orders Completed:') }} {{ $pl['orders_count'] }}</span>
                    <span>{{ __('Refunds Processed:') }} {{ $pl['refunds_count'] }}</span>
                    <span>{{ __('Waste Logged:') }} {{ $pl['wastes_count'] }}</span>
                </div>
            </div>
        </div>

        <!-- 7. SHIFTS CASH VARIANCE TAB -->
        <div x-show="activeTab === 'shifts'" class="space-y-4" style="display: none;">
            <div class="card-glass p-5 rounded-2xl border border-slate-800">
                <h3 class="text-sm font-bold text-slate-200 mb-4">💵 {{ __('Cashier Shifts Z-Report Cash Variance Audit') }}</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-xs text-slate-300">
                        <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                            <tr>
                                <th class="px-6 py-4 text-start">{{ __('Shift ID') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Cashier') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Time Window') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Expected Cash') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('Actual Cash') }}</th>
                                <th class="px-6 py-4 text-end">{{ __('Variance') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse($shifts as $sf)
                                <tr class="hover:bg-slate-800/30 transition-colors">
                                    <td class="px-6 py-4 font-mono font-bold text-slate-400">#{{ $sf->id }}</td>
                                    <td class="px-6 py-4 font-bold text-slate-200">{{ $sf->user->name ?? 'N/A' }}</td>
                                    <td class="px-6 py-4 text-slate-400 font-mono">
                                        <span class="block">{{ __('Opened:') }} {{ $sf->opened_at->format('Y-m-d H:i') }}</span>
                                        <span class="block">{{ __('Closed:') }} {{ $sf->closed_at ? $sf->closed_at->format('Y-m-d H:i') : __('Active') }}</span>
                                    </td>
                                    <td class="px-6 py-4 font-mono text-slate-200">{{ __('EGP') }} {{ number_format($sf->expected_cash, 2) }}</td>
                                    <td class="px-6 py-4 font-mono text-slate-200">
                                        {{ $sf->closing_cash_actual ? __('EGP') . ' ' . number_format($sf->closing_cash_actual, 2) : __('N/A') }}
                                    </td>
                                    <td class="px-6 py-4 text-end font-mono">
                                        @if($sf->status === 'open')
                                            <span class="text-amber-400 font-semibold italic">{{ __('Shift Active') }}</span>
                                        @else
                                            @if($sf->variance == 0)
                                                <span class="text-emerald-400 font-bold">0.00</span>
                                            @elseif($sf->variance > 0)
                                                <span class="text-emerald-400 font-bold">+{{ number_format($sf->variance, 2) }} {{ __('EGP') }} ({{ __('Surplus') }})</span>
                                            @else
                                                <span class="text-rose-400 font-bold">{{ number_format($sf->variance, 2) }} {{ __('EGP') }} ({{ __('Deficit') }})</span>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No shifts audit logged for this period.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- SUPPLIER STATEMENT DETAILED MODAL -->
    <div x-show="statementModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-4xl p-6 rounded-2xl border border-slate-700 shadow-2xl relative max-h-[90vh] overflow-y-auto" @click.outside="statementModal = false">
            <div class="flex justify-between items-start border-b border-slate-800 pb-3 mb-4">
                <div>
                    <h3 class="text-lg font-bold text-slate-100">🧾 {{ __('Detailed Supplier Statement of Account') }}</h3>
                    <p class="text-xs text-amber-400 font-bold mt-0.5" x-text="statementSupplierName"></p>
                </div>
                <button @click="statementModal = false" class="text-slate-400 hover:text-slate-100 text-lg font-bold">✕</button>
            </div>

            <!-- Ledger Summary cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
                <div class="bg-slate-900/60 border border-slate-800 p-3 rounded-xl">
                    <span class="text-[10px] text-slate-400 block font-semibold uppercase">{{ __('Total Invoices') }}</span>
                    <span class="text-lg font-bold text-slate-200 mt-1 block" x-text="statementSummary.total_invoices + ' ' + '{{ __('Invoices') }}'"></span>
                </div>
                <div class="bg-slate-900/60 border border-slate-800 p-3 rounded-xl">
                    <span class="text-[10px] text-slate-400 block font-semibold uppercase">{{ __('Total Invoiced Value') }}</span>
                    <span class="text-lg font-bold text-slate-200 mt-1 block" x-text="'{{ __('EGP') }}' + ' ' + statementSummary.total_amount"></span>
                </div>
                <div class="bg-slate-900/60 border border-slate-800 p-3 rounded-xl">
                    <span class="text-[10px] text-slate-400 block font-semibold uppercase">{{ __('Paid Amount') }}</span>
                    <span class="text-lg font-bold text-emerald-400 mt-1 block" x-text="'{{ __('EGP') }}' + ' ' + statementSummary.total_paid"></span>
                </div>
                <div class="bg-slate-900/60 border border-slate-800 p-3 rounded-xl">
                    <span class="text-[10px] text-slate-400 block font-semibold uppercase">{{ __('Debt / Overdue') }}</span>
                    <span class="text-lg font-bold text-rose-400 mt-1 block" x-text="'{{ __('EGP') }}' + ' ' + statementSummary.debt_balance + ' / ' + '{{ __('EGP') }}' + ' ' + statementSummary.overdue_amount"></span>
                </div>
            </div>

            <!-- Invoice ledger table -->
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs text-slate-300">
                    <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 text-start">{{ __('Invoice #') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('Invoice Date') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('Due Date') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('Total Value') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('Paid Value') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('Balance Due') }}</th>
                            <th class="px-4 py-3 text-end">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="row in statementLedger" :key="row.invoice_number">
                            <tr class="border-b border-slate-800/60 hover:bg-slate-800/20">
                                <td class="px-4 py-3 font-mono font-bold text-amber-400" x-text="row.invoice_number"></td>
                                <td class="px-4 py-3 text-slate-400 font-mono" x-text="row.purchase_date"></td>
                                <td class="px-4 py-3 text-slate-400 font-mono" x-text="row.due_date"></td>
                                <td class="px-4 py-3 font-mono text-slate-200" x-text="'{{ __('EGP') }}' + ' ' + parseFloat(row.total_amount).toFixed(2)"></td>
                                <td class="px-4 py-3 font-mono text-emerald-400" x-text="'{{ __('EGP') }}' + ' ' + parseFloat(row.paid_amount).toFixed(2)"></td>
                                <td class="px-4 py-3 font-mono text-rose-400 font-bold" x-text="'{{ __('EGP') }}' + ' ' + parseFloat(row.balance_due).toFixed(2)"></td>
                                <td class="px-4 py-3 text-end">
                                    <template x-if="row.is_overdue">
                                        <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30 uppercase">{{ __('OVERDUE') }} 🚨</span>
                                    </template>
                                    <template x-if="!row.is_overdue">
                                        <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase"
                                            :class="row.status === 'paid' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30'"
                                            x-text="{ 'paid': '{{ __('paid') }}', 'partial': '{{ __('partial') }}', 'unpaid': '{{ __('unpaid') }}' }[row.status] || row.status"></span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex justify-end gap-2 pt-4 mt-6 border-t border-slate-800">
                <button type="button" @click="window.print()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold">
                    🖨️ {{ __('Print Statement') }}
                </button>
                <button type="button" @click="statementModal = false" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

</div>

<script>
function reportsApp() {
    return {
        activeTab: 'sales',
        dateFilter: '{{ $filter }}',
        
        // Refund/Void Dynamic lists
        completedOrders: @json($completedOrdersForSelect),
        selectedOrderForRefund: '',
        selectedItemForRefund: '',
        refundItemsList: [],
        
        selectedOrderForVoid: '',
        voidItemsList: [],

        // Supplier Statement Modal states
        statementModal: false,
        statementSupplierName: '',
        statementSummary: {},
        statementLedger: [],

        init() {
            // Check if active tab is stored in URL hash
            let hash = window.location.hash;
            if (hash) {
                this.activeTab = hash.substring(1);
            }
        },

        updateRefundItems() {
            this.refundItemsList = [];
            this.selectedItemForRefund = '';
            if (!this.selectedOrderForRefund) return;
            
            let order = this.completedOrders.find(o => o.id == this.selectedOrderForRefund);
            if (order && order.items) {
                this.refundItemsList = order.items;
            }
        },

        updateVoidItems() {
            this.voidItemsList = [];
            if (!this.selectedOrderForVoid) return;
            
            let order = this.completedOrders.find(o => o.id == this.selectedOrderForVoid);
            if (order && order.items) {
                this.voidItemsList = order.items;
            }
        },

        async showStatement(supplierId) {
            try {
                let res = await fetch('/admin/reports/supplier-statement/' + supplierId);
                let data = await res.json();
                if (data.success) {
                    this.statementSupplierName = data.supplier.name + ' (' + (data.supplier.company_name || '{{ __('Individual') }}') + ')';
                    this.statementSummary = data.summary;
                    this.statementLedger = data.statement;
                    this.statementModal = true;
                } else {
                    alert('{{ __('Could not fetch supplier statement data') }}');
                }
            } catch (err) {
                alert('{{ __('Connection error while fetching statement') }}');
            }
        },

        exportData(format) {
            let url = new URL(window.location.href);
            url.searchParams.set('export', format);
            url.searchParams.set('tab', this.activeTab);
            if (format === 'pdf') {
                window.open(url.toString(), '_blank');
            } else {
                window.location.href = url.toString();
            }
        }
    }
}
</script>
@endsection
