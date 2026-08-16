@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    
    <!-- Top Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-100">{{ __('Dashboard Overview') }}</h1>
            <p class="text-sm text-slate-400 mt-1">{{ __('Real-time statistics of your digital menu catalog') }}</p>
        </div>
        <div class="text-xs bg-slate-800/80 px-3 py-1.5 rounded-lg border border-slate-700 text-slate-300">
            {{ __('Server Local Time') }}: {{ now()->format('Y-m-d H:i') }}
        </div>
    </div>

    <!-- Stats Widgets Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Categories Count Card -->
        <div class="card-glass p-6 rounded-2xl flex items-center justify-between shadow-lg">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ __('Categories') }}</span>
                <h3 class="text-2xl font-bold text-slate-50 mt-1">{{ $categoriesCount }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-xl">
                📂
            </div>
        </div>

        <!-- Items Count Card -->
        <div class="card-glass p-6 rounded-2xl flex items-center justify-between shadow-lg">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ __('Menu Items') }}</span>
                <h3 class="text-2xl font-bold text-slate-50 mt-1">{{ $itemsCount }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-xl">
                🍔
            </div>
        </div>

        <!-- Active Offers Card -->
        <div class="card-glass p-6 rounded-2xl flex items-center justify-between shadow-lg">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ __('Active Deals') }}</span>
                <h3 class="text-2xl font-bold text-emerald-400 mt-1">{{ $activeOffersCount }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xl">
                🔥
            </div>
        </div>

        <!-- Total Offers Card -->
        <div class="card-glass p-6 rounded-2xl flex items-center justify-between shadow-lg">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ __('Scheduled Offers') }}</span>
                <h3 class="text-2xl font-bold text-slate-50 mt-1">{{ $totalOffersCount }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-xl">
                🏷️
            </div>
        </div>
    </div>

    <!-- Lists Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Recent Items -->
        <div class="card-glass p-6 rounded-2xl shadow-lg">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-md font-bold text-slate-100">{{ __('Recently Added Items') }}</h3>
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
                                <td class="py-3 text-slate-400 text-xs">{{ $item->category->translated_name }}</td>
                                <td class="py-3 text-slate-200 font-bold">{{ $item->price }} ج.م</td>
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
        <div class="card-glass p-6 rounded-2xl shadow-lg">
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
                                <td class="py-3 text-slate-400 text-xs">{{ $offer->item->translated_name }}</td>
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
