@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-100">{{ __('Menu Items Management') }}</h1>
            <p class="text-sm text-slate-400 mt-1">{{ __('Manage your cafeteria menu, customize sizes and extra ingredients') }}</p>
        </div>
        <a href="{{ route('admin.items.create') }}" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-lg transition-all transform active:scale-95 duration-200">
            ➕ {{ __('Add New Item') }}
        </a>
    </div>

    <!-- Table Section -->
    <div class="card-glass rounded-2xl overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-start">
                <thead>
                    <tr class="border-b border-slate-800 text-xs text-slate-400 uppercase tracking-wider">
                        <th class="py-4 px-6 font-semibold w-24 text-start">{{ __('Image') }}</th>
                        <th class="py-4 px-6 font-semibold text-start">{{ __('Item Name') }}</th>
                        <th class="py-4 px-6 font-semibold text-start">{{ __('Category') }}</th>
                        <th class="py-4 px-6 font-semibold text-start">{{ __('Base Price') }}</th>
                        <th class="py-4 px-6 font-semibold w-24 text-center">{{ __('Availability') }}</th>
                        <th class="py-4 px-6 font-semibold w-36 text-center">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-sm">
                    @forelse($items as $item)
                        <tr class="hover:bg-slate-800/20 transition-colors">
                            <!-- Image -->
                            <td class="py-4 px-6">
                                <div class="w-12 h-12 rounded-lg bg-slate-800 overflow-hidden flex items-center justify-center border border-slate-700/80 shadow-inner">
                                    @if($item->image)
                                        <img src="{{ asset('storage/' . $item->image) }}" class="w-full h-full object-cover" alt="">
                                    @else
                                        <span class="text-lg">🍔</span>
                                    @endif
                                </div>
                            </td>
                            <!-- Item Names (Arabic & English) -->
                            <td class="py-4 px-6">
                                <div class="font-semibold text-slate-200 font-sans">{{ $item->name['ar'] ?? '-' }}</div>
                                <div class="text-xs text-slate-400 mt-0.5">{{ $item->name['en'] ?? '-' }}</div>
                            </td>
                            <!-- Category Name -->
                            <td class="py-4 px-6 text-slate-300 font-medium">
                                {{ $item->category->translated_name }}
                            </td>
                            <!-- Base Price -->
                            <td class="py-4 px-6 text-amber-400 font-bold font-sans">
                                {{ number_format($item->price, 2) }} ج.م
                            </td>
                            <!-- Availability Status -->
                            <td class="py-4 px-6 text-center">
                                @if($item->is_available)
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 font-bold text-[10px] uppercase tracking-wide">{{ __('Available') }}</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-rose-500/10 border border-rose-500/30 text-rose-400 font-bold text-[10px] uppercase tracking-wide">{{ __('Unavailable') }}</span>
                                @endif
                            </td>
                            <!-- Actions -->
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('admin.items.edit', $item->id) }}" class="p-2 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-amber-400 transition-all shadow" title="{{ __('Edit') }}">
                                        ✏️
                                    </a>
                                    <form action="{{ route('admin.items.destroy', $item->id) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to delete this item?') }}')">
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
                                🍔 {{ __('No menu items created yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
