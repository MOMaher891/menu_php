@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-100">{{ __('Offers & Promotions') }}</h1>
            <p class="text-sm text-slate-400 mt-1">{{ __('Schedule discounts and promotions for specific items') }}</p>
        </div>
        <a href="{{ route('admin.offers.create') }}" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-lg transition-all transform active:scale-95 duration-200">
            ➕ {{ __('Create New Offer') }}
        </a>
    </div>

    <!-- Table Section -->
    <div class="card-glass rounded-2xl overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-start">
                <thead>
                    <tr class="border-b border-slate-800 text-xs text-slate-400 uppercase tracking-wider">
                        <th class="py-4 px-6 font-semibold text-start">{{ __('Promo Title') }}</th>
                        <th class="py-4 px-6 font-semibold text-start">{{ __('Target Item') }}</th>
                        <th class="py-4 px-6 font-semibold text-start">{{ __('Discount') }}</th>
                        <th class="py-4 px-6 font-semibold text-start">{{ __('Date Schedule') }}</th>
                        <th class="py-4 px-6 font-semibold w-28 text-center">{{ __('Status') }}</th>
                        <th class="py-4 px-6 font-semibold w-36 text-center">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-sm">
                    @forelse($offers as $offer)
                        <tr class="hover:bg-slate-800/20 transition-colors">
                            <!-- Title (Arabic & English) -->
                            <td class="py-4 px-6">
                                <div class="font-semibold text-slate-200 font-sans">{{ $offer->title['ar'] ?? '-' }}</div>
                                <div class="text-xs text-slate-400 mt-0.5">{{ $offer->title['en'] ?? '-' }}</div>
                            </td>
                            <!-- Target Item -->
                            <td class="py-4 px-6 text-slate-300 font-medium">
                                {{ $offer->item->translated_name }}
                                <span class="block text-[10px] text-slate-500 mt-0.5">{{ __('Base:') }} {{ number_format($offer->item->price, 2) }} {{ __('EGP') }}</span>
                            </td>
                            <!-- Discount Details -->
                            <td class="py-4 px-6">
                                @if($offer->discount_percentage)
                                    <span class="text-xs bg-rose-500/15 border border-rose-500/30 text-rose-400 px-2 py-1 rounded font-bold inline-block" dir="ltr">
                                        -{{ $offer->discount_percentage }}%
                                    </span>
                                @else
                                    <span class="text-slate-500">-</span>
                                @endif
                            </td>
                            <!-- Date Range Schedule -->
                            <td class="py-4 px-6 text-slate-400 text-xs leading-relaxed font-sans">
                                <div><span class="text-slate-500">{{ __('From:') }}</span> <span dir="ltr">{{ $offer->start_date->format('Y-m-d H:i') }}</span></div>
                                <div><span class="text-slate-500">{{ __('To:') }}</span> <span dir="ltr">{{ $offer->end_date->format('Y-m-d H:i') }}</span></div>
                            </td>
                            <!-- Active Status -->
                            <td class="py-4 px-6 text-center">
                                @if($offer->is_active && now()->between($offer->start_date, $offer->end_date))
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 font-bold text-[10px] uppercase tracking-wide whitespace-nowrap">{{ __('Active') }}</span>
                                @elseif($offer->is_active && now()->lt($offer->start_date))
                                    <span class="px-2.5 py-1 rounded-full bg-blue-500/10 border border-blue-500/30 text-blue-400 font-bold text-[10px] uppercase tracking-wide whitespace-nowrap">{{ __('Scheduled') }}</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-slate-800 border border-slate-700 text-slate-400 font-bold text-[10px] uppercase tracking-wide whitespace-nowrap">{{ __('Expired') }}</span>
                                @endif
                            </td>
                            <!-- Actions -->
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('admin.offers.edit', $offer->id) }}" class="p-2 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-amber-400 transition-all shadow" title="{{ __('Edit') }}">
                                        ✏️
                                    </a>
                                    <form action="{{ route('admin.offers.destroy', $offer->id) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to delete this offer?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 rounded-lg bg-slate-850 hover:bg-rose-500/20 text-rose-400 transition-all border border-rose-500/20 hover:border-rose-500/40 shadow" title="{{ __('Delete') }}">
                                            🗑️
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-500 text-sm">
                                🏷️ {{ __('No offers scheduled yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
