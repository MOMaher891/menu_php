@extends('layouts.admin')

@section('content')
<div x-data="{ activeTab: 'suppliers', supplierModal: false, purchaseModal: false, editSupplier: null, purchaseItems: [{ raw_material_id: '', quantity: 1, unit_cost: 0 }] }" class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-100 flex items-center gap-2">
                🚚 {{ __('Suppliers & Purchasing') }}
            </h1>
            <p class="text-sm text-slate-400 mt-1">
                {{ __('Manage supplier directory, track supplier balances, and enter raw material purchase invoices.') }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button @click="editSupplier = null; supplierModal = true" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2">
                ➕ {{ __('Add Supplier') }}
            </button>
            <button @click="purchaseModal = true" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs shadow-lg shadow-emerald-500/20 transition-all flex items-center gap-2">
                🧾 {{ __('New Purchase Invoice') }}
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="card-glass p-5 rounded-2xl border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-medium block">{{ __('Active Suppliers') }}</span>
                <span class="text-2xl font-extrabold text-slate-100 mt-1 block">{{ $suppliers->count() }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-xl">
                🚚
            </div>
        </div>

        <div class="card-glass p-5 rounded-2xl border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-medium block">{{ __('Supplier Outstanding Debt') }}</span>
                <span class="text-2xl font-extrabold text-rose-400 mt-1 block">${{ number_format($totalDebt, 2) }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-xl">
                💳
            </div>
        </div>

        <div class="card-glass p-5 rounded-2xl border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-medium block">{{ __('Total Purchases Volume') }}</span>
                <span class="text-2xl font-extrabold text-emerald-400 mt-1 block">${{ number_format($totalPurchasesValue, 2) }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-xl">
                🧾
            </div>
        </div>
    </div>

    <!-- Tabs Menu -->
    <div class="border-b border-slate-800 flex gap-2">
        <button @click="activeTab = 'suppliers'" :class="activeTab === 'suppliers' ? 'border-amber-500 text-amber-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 font-bold text-sm border-b-2 transition-all">
            🏬 {{ __('Suppliers Directory') }} ({{ $suppliers->count() }})
        </button>
        <button @click="activeTab = 'purchases'" :class="activeTab === 'purchases' ? 'border-amber-500 text-amber-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 font-bold text-sm border-b-2 transition-all">
            🧾 {{ __('Purchase Invoices Log') }} ({{ $purchases->count() }})
        </button>
    </div>

    <!-- Tab 1: Suppliers Directory -->
    <div x-show="activeTab === 'suppliers'" class="card-glass rounded-2xl overflow-hidden border border-slate-800">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-300">
                <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <tr>
                        <th class="px-6 py-4 text-start">{{ __('Supplier / Company') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Phone & Email') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Invoices Count') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Debt Balance') }}</th>
                        <th class="px-6 py-4 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($suppliers as $sup)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-6 py-4">
                                <span class="block font-bold text-slate-100 text-sm">{{ $sup->name }}</span>
                                <span class="block text-slate-400 text-[11px]">{{ $sup->company_name ?? 'Individual' }}</span>
                            </td>
                            <td class="px-6 py-4 text-slate-300">
                                <span class="block">📞 {{ $sup->phone ?? 'N/A' }}</span>
                                <span class="block text-slate-500 text-[11px]">✉️ {{ $sup->email ?? 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-200">
                                {{ $sup->purchases_count }} {{ __('Invoices') }}
                            </td>
                            <td class="px-6 py-4 font-extrabold text-sm {{ $sup->balance > 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                                {{ number_format($sup->balance, 2) }} {{ __('EGP') }}
                            </td>
                            <td class="px-6 py-4 text-end space-x-2 rtl:space-x-reverse">
                                <button @click="editSupplier = {{ json_encode($sup) }}; supplierModal = true" class="text-amber-400 hover:text-amber-300 font-semibold">✏️ {{ __('Edit') }}</button>
                                <form action="{{ route('admin.suppliers.destroy', $sup->id) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('Delete supplier?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-400 hover:text-rose-300 font-semibold">🗑️ {{ __('Delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No suppliers listed.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab 2: Purchase Invoices Log -->
    <div x-show="activeTab === 'purchases'" class="card-glass rounded-2xl overflow-hidden border border-slate-800" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-300">
                <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <tr>
                        <th class="px-6 py-4 text-start">{{ __('Invoice #') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Date') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Supplier') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Total Amount') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Paid Amount') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Status') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Items Breakdown') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($purchases as $pur)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-6 py-4 font-mono font-bold text-amber-400">{{ $pur->invoice_number }}</td>
                            <td class="px-6 py-4 text-slate-400 font-mono">
                                 <span class="block">{{ $pur->purchase_date->format('Y-m-d') }}</span>
                                 @if($pur->due_date)
                                     <span class="block text-[10px] text-slate-500 font-semibold">{{ __('Due:') }} {{ $pur->due_date->format('Y-m-d') }}</span>
                                 @endif
                             </td>
                             <td class="px-6 py-4 font-semibold text-slate-100">{{ $pur->supplier->name ?? 'Deleted Supplier' }}</td>
                             <td class="px-6 py-4 font-bold text-slate-100">${{ number_format($pur->total_amount, 2) }}</td>
                             <td class="px-6 py-4 text-emerald-400 font-semibold">${{ number_format($pur->paid_amount, 2) }}</td>
                             <td class="px-6 py-4">
                                 @php
                                     $isOverdue = $pur->payment_status !== 'paid' && $pur->due_date && $pur->due_date->isPast();
                                 @endphp
                                 @if($isOverdue)
                                     <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-rose-500/20 text-rose-400 border border-rose-500/30">
                                         {{ __('Overdue') }} 🚨
                                     </span>
                                 @else
                                     <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase
                                         {{ $pur->payment_status === 'paid' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($pur->payment_status === 'partial' ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' : 'bg-rose-500/20 text-rose-400 border border-rose-500/30') }}">
                                         {{ $pur->payment_status }}
                                     </span>
                                 @endif
                             </td>
                            <td class="px-6 py-4 text-slate-300">
                                <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                                    @foreach($pur->items as $item)
                                        <li>{{ $item->rawMaterial->name ?? 'Item' }}: {{ $item->quantity }} x ${{ number_format($item->unit_cost, 2) }}</li>
                                    @endforeach
                                </ul>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No purchase invoices recorded.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Supplier Modal -->
    <div x-show="supplierModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-lg p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="supplierModal = false">
            <h3 class="text-lg font-bold text-slate-100 mb-4" x-text="editSupplier ? '✏️ {{ __('Edit Supplier') }}' : '➕ {{ __('Add Supplier') }}'"></h3>
            <form :action="editSupplier ? '/admin/suppliers/' + editSupplier.id : '{{ route('admin.suppliers.store') }}'" method="POST" class="space-y-4">
                @csrf
                <template x-if="editSupplier">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Supplier Name') }}</label>
                        <input type="text" name="name" :value="editSupplier ? editSupplier.name : ''" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Company Name') }}</label>
                        <input type="text" name="company_name" :value="editSupplier ? editSupplier.company_name : ''" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Phone') }}</label>
                        <input type="text" name="phone" :value="editSupplier ? editSupplier.phone : ''" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Email') }}</label>
                        <input type="email" name="email" :value="editSupplier ? editSupplier.email : ''" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Address') }}</label>
                    <textarea name="address" rows="2" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2 text-slate-100 text-sm focus:border-amber-500 focus:outline-none" x-text="editSupplier ? editSupplier.address : ''"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Opening Balance / Debt ($)') }}</label>
                    <input type="number" step="0.01" name="balance" :value="editSupplier ? editSupplier.balance : '0.00'" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-slate-800">
                    <button type="button" @click="supplierModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold">{{ __('Save Supplier') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Purchase Invoice Modal -->
    <div x-show="purchaseModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-2xl p-6 rounded-2xl border border-slate-700 shadow-2xl relative max-h-[90vh] overflow-y-auto" @click.outside="purchaseModal = false">
            <h3 class="text-lg font-bold text-slate-100 mb-4">🧾 {{ __('Record Incoming Purchase Invoice') }}</h3>
            <form action="{{ route('admin.purchases.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-4 gap-4">
                     <div>
                         <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Invoice #') }}</label>
                         <input type="text" name="invoice_number" value="INV-{{ rand(10000, 99999) }}" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm font-mono focus:border-amber-500 focus:outline-none">
                     </div>
                     <div>
                         <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Supplier') }}</label>
                         <select name="supplier_id" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                             <option value="">-- {{ __('Select Supplier') }} --</option>
                             @foreach($suppliers as $sup)
                                 <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                             @endforeach
                         </select>
                     </div>
                     <div>
                         <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Purchase Date') }}</label>
                         <input type="date" name="purchase_date" value="{{ date('Y-m-d') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                     </div>
                     <div>
                         <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Due Date') }}</label>
                         <input type="date" name="due_date" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                     </div>
                 </div>

                <!-- Purchase Line Items -->
                <div class="space-y-3 pt-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-slate-300 uppercase tracking-wider">{{ __('Raw Materials Purchased') }}</label>
                        <button type="button" @click="purchaseItems.push({ raw_material_id: '', quantity: 1, unit_cost: 0 })" class="text-xs text-amber-400 font-bold hover:underline">+ {{ __('Add Line Item') }}</button>
                    </div>

                    <template x-for="(item, idx) in purchaseItems" :key="idx">
                        <div class="grid grid-cols-12 gap-2 bg-slate-900/60 p-3 rounded-xl border border-slate-800 items-center">
                            <div class="col-span-5">
                                <select :name="'items['+idx+'][raw_material_id]'" x-model="item.raw_material_id" required class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-100 text-xs focus:outline-none">
                                    <option value="">-- {{ __('Select Material') }} --</option>
                                    @foreach($rawMaterials as $mat)
                                        <option value="{{ $mat->id }}">{{ $mat->name }} ({{ $mat->unit }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-3">
                                <input type="number" step="0.001" :name="'items['+idx+'][quantity]'" x-model="item.quantity" placeholder="{{ __('Qty') }}" required class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-100 text-xs focus:outline-none">
                            </div>
                            <div class="col-span-3">
                                <input type="number" step="0.01" :name="'items['+idx+'][unit_cost]'" x-model="item.unit_cost" placeholder="{{ __('Unit Cost') }}" required class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-100 text-xs focus:outline-none">
                            </div>
                            <div class="col-span-1 text-center">
                                <button type="button" @click="purchaseItems.splice(idx, 1)" class="text-rose-400 hover:text-rose-300 text-sm">✖</button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="grid grid-cols-2 gap-4 border-t border-slate-800 pt-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Paid Amount') }} ({{ __('EGP') }})</label>
                        <input type="number" step="0.01" name="paid_amount" required placeholder="0.00" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Payment Status') }}</label>
                        <select name="payment_status" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                            <option value="paid">✅ {{ __('Fully Paid') }}</option>
                            <option value="partial">⚠️ {{ __('Partial Payment') }}</option>
                            <option value="unpaid">🔴 {{ __('Unpaid / Credit') }}</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-slate-800">
                    <button type="button" @click="purchaseModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold">{{ __('Record & Add to Inventory') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
