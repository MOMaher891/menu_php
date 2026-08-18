@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    
    <!-- Top Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-100">{{ __('System Dashboard & ERP Overview') }}</h1>
            <p class="text-sm text-slate-400 mt-1">{{ __('Real-time metrics for POS, inventory BOM, tables, shifts, and customer CRM') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.pos.index') }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-1.5">
                💻 {{ __('Open POS Cashier') }}
            </a>
            <div class="text-xs bg-slate-800/80 px-3 py-2 rounded-xl border border-slate-700 text-slate-300">
                🕒 {{ now()->format('Y-m-d H:i') }}
            </div>
        </div>
    </div>

    <!-- Stats Widgets Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Raw Materials & Low Stock Alert -->
        <a href="{{ route('admin.inventory.index') }}" class="card-glass p-6 rounded-2xl flex items-center justify-between shadow-lg border border-slate-800 hover:border-amber-500/40 transition-all">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ __('Raw Materials') }}</span>
                <h3 class="text-2xl font-bold text-slate-50 mt-1">{{ $rawMaterialsCount }}</h3>
                @if($lowStockCount > 0)
                    <span class="text-[10px] text-rose-400 font-bold mt-1 block">⚠️ {{ $lowStockCount }} {{ __('Low Stock Alert') }}</span>
                @endif
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-xl">
                📦
            </div>
        </a>

        <!-- Suppliers & Purchasing -->
        <a href="{{ route('admin.suppliers.index') }}" class="card-glass p-6 rounded-2xl flex items-center justify-between shadow-lg border border-slate-800 hover:border-emerald-500/40 transition-all">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ __('Suppliers Directory') }}</span>
                <h3 class="text-2xl font-bold text-emerald-400 mt-1">{{ $suppliersCount }}</h3>
                <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Active Suppliers') }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xl">
                🚚
            </div>
        </a>

        <!-- Dining Tables & Occupancy -->
        <a href="{{ route('admin.tables.index') }}" class="card-glass p-6 rounded-2xl flex items-center justify-between shadow-lg border border-slate-800 hover:border-blue-500/40 transition-all">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ __('Dining Tables') }}</span>
                <h3 class="text-2xl font-bold text-slate-50 mt-1">{{ $tablesCount }}</h3>
                <span class="text-[10px] text-rose-400 font-bold mt-1 block">🔴 {{ $busyTablesCount }} {{ __('Occupied') }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-xl">
                🍽️
            </div>
        </a>

        <!-- Customer CRM & Orders -->
        <a href="{{ route('admin.crm.index') }}" class="card-glass p-6 rounded-2xl flex items-center justify-between shadow-lg border border-slate-800 hover:border-cyan-500/40 transition-all">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ __('Customer CRM') }}</span>
                <h3 class="text-2xl font-bold text-cyan-400 mt-1">{{ $customersCount }}</h3>
                <span class="text-[10px] text-slate-400 mt-1 block">{{ $totalOrdersCount }} {{ __('Total Orders') }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center text-xl">
                👥
            </div>
        </a>
    </div>

    <!-- Active Shift Status & Fast Actions -->
    <div class="card-glass p-6 rounded-2xl border border-slate-800 flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-2xl border border-amber-500/30">
                💵
            </div>
            <div>
                <span class="text-xs text-slate-400 font-bold uppercase tracking-wider">{{ __('Current Shift Status') }}</span>
                @if($activeShift)
                    <h4 class="text-base font-bold text-emerald-400 flex items-center gap-2 mt-0.5">
                        🟢 {{ __('Shift Open') }} #{{ $activeShift->id }} ({{ __('Opened at') }} {{ $activeShift->opened_at->format('H:i') }})
                    </h4>
                    <p class="text-xs text-slate-300">{{ __('Expected Cash:') }} <span class="font-bold text-amber-400">{{ number_format($activeShift->expected_cash, 2) }} {{ __('EGP') }}</span></p>
                @else
                    <h4 class="text-base font-bold text-rose-400 flex items-center gap-2 mt-0.5">
                        🔴 {{ __('No Active Shift Open') }}
                    </h4>
                    <p class="text-xs text-slate-400">{{ __('Open a shift before starting cashier sales.') }}</p>
                @endif
            </div>
        </div>
        <div>
            <a href="{{ route('admin.shifts.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs border border-amber-500/30 transition-all flex items-center gap-2">
                ⚙️ {{ __('Manage Shifts & Expenses') }}
            </a>
        </div>
    </div>

    <!-- Catalog Summary Lists Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Recent Items -->
        <div class="card-glass p-6 rounded-2xl shadow-lg border border-slate-800">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-md font-bold text-slate-100">{{ __('Recently Added Menu Items') }}</h3>
                <a href="{{ route('admin.items.index') }}" class="text-xs text-amber-400 hover:text-amber-300 font-semibold">{{ __('View All') }} →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start">
                    <thead>
                        <tr class="border-b border-slate-800 text-xs text-slate-400 uppercase tracking-wider">
                            <th class="py-3 font-semibold text-start">{{ __('Name') }}</th>
                            <th class="py-3 font-semibold text-start">{{ __('Category') }}</th>
                            <th class="py-3 font-semibold text-start">{{ __('Price') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/50 text-sm">
                        @forelse($recentItems as $item)
                            <tr>
                                <td class="py-3 text-slate-200 font-semibold">{{ $item->translated_name }}</td>
                                <td class="py-3 text-slate-400 text-xs">{{ $item->category->translated_name ?? __('Category') }}</td>
                                <td class="py-3 text-slate-200 font-bold">{{ number_format($item->price, 2) }} {{ __('EGP') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-4 text-center text-slate-500 text-xs">{{ __('No items yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Offers -->
        <div class="card-glass p-6 rounded-2xl shadow-lg border border-slate-800">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-md font-bold text-slate-100">{{ __('Recently Scheduled Promotions') }}</h3>
                <a href="{{ route('admin.offers.index') }}" class="text-xs text-amber-400 hover:text-amber-300 font-semibold">{{ __('View All') }} →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start">
                    <thead>
                        <tr class="border-b border-slate-800 text-xs text-slate-400 uppercase tracking-wider">
                            <th class="py-3 font-semibold text-start">{{ __('Offer Title') }}</th>
                            <th class="py-3 font-semibold text-start">{{ __('Item Name') }}</th>
                            <th class="py-3 font-semibold text-start">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/50 text-sm">
                        @forelse($recentOffers as $offer)
                            <tr>
                                <td class="py-3 text-slate-200 font-semibold">{{ $offer->translated_title }}</td>
                                <td class="py-3 text-slate-400 text-xs">{{ $offer->item->translated_name ?? __('Item') }}</td>
                                <td class="py-3 text-xs">
                                    @if($offer->is_active && now()->between($offer->start_date, $offer->end_date))
                                        <span class="px-2 py-0.5 rounded bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 font-bold uppercase text-[9px]">{{ __('Active') }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-400 text-[9px]">{{ __('Inactive') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-4 text-center text-slate-500 text-xs">{{ __('No promotions yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>
@endsection
