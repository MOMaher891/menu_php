@extends('layouts.admin')

@section('content')
<div x-data="{ activeFloor: {{ $floors->first()->id ?? 0 }}, floorModal: false, tableModal: false }" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-100 flex items-center gap-2">
                🍽️ {{ __('Floors & Dining Tables') }}
            </h1>
            <p class="text-sm text-slate-400 mt-1">
                {{ __('Manage restaurant floor plan, table capacity, and real-time status (Available, Busy, Reserved).') }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button @click="floorModal = true" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs border border-amber-500/30 transition-all flex items-center gap-2">
                🏢 {{ __('Add Floor') }}
            </button>
            <button @click="tableModal = true" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2">
                🪑 {{ __('Add Table') }}
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="card-glass p-5 rounded-2xl border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-medium block">{{ __('Total Tables') }}</span>
                <span class="text-2xl font-extrabold text-slate-100 mt-1 block">{{ $totalTables }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center text-xl">
                🪑
            </div>
        </div>

        <div class="card-glass p-5 rounded-2xl border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-medium block">{{ __('Available') }}</span>
                <span class="text-2xl font-extrabold text-emerald-400 mt-1 block">{{ $availableTables }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-xl">
                🟢
            </div>
        </div>

        <div class="card-glass p-5 rounded-2xl border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-medium block">{{ __('Busy / Occupied') }}</span>
                <span class="text-2xl font-extrabold text-rose-400 mt-1 block">{{ $busyTables }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-xl">
                🔴
            </div>
        </div>

        <div class="card-glass p-5 rounded-2xl border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-medium block">{{ __('Reserved') }}</span>
                <span class="text-2xl font-extrabold text-amber-400 mt-1 block">{{ $reservedTables }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-xl">
                🟡
            </div>
        </div>
    </div>

    <!-- Floor Plan Tabs -->
    <div class="border-b border-slate-800 flex gap-2 overflow-x-auto pb-1">
        @forelse($floors as $floor)
            <button @click="activeFloor = {{ $floor->id }}" :class="activeFloor === {{ $floor->id }} ? 'border-amber-500 text-amber-400 bg-amber-500/10' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-5 py-3 font-bold text-sm border-b-2 rounded-t-xl transition-all flex items-center gap-2 whitespace-nowrap">
                🏢 {{ $floor->name }} ({{ __('Floor #') }}{{ $floor->floor_number }})
                <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 font-normal">{{ $floor->tables->count() }} {{ __('tables') }}</span>
            </button>
        @empty
            <div class="text-xs text-slate-500 p-2">{{ __('No floors added yet. Add a floor first.') }}</div>
        @endforelse
    </div>

    <!-- Tables Grid by Floor -->
    @foreach($floors as $floor)
        <div x-show="activeFloor === {{ $floor->id }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @forelse($floor->tables as $tbl)
                    <div class="card-glass p-5 rounded-2xl border transition-all flex flex-col justify-between space-y-4
                        {{ $tbl->status === 'available' ? 'border-emerald-500/30 bg-emerald-500/5 hover:border-emerald-500/60' : ($tbl->status === 'busy' ? 'border-rose-500/30 bg-rose-500/5 hover:border-rose-500/60' : 'border-amber-500/30 bg-amber-500/5 hover:border-amber-500/60') }}">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="text-xl font-extrabold text-slate-100">{{ __('Table') }} {{ $tbl->table_number }}</span>
                                <span class="block text-xs text-slate-400 mt-0.5">👥 {{ __('Capacity:') }} {{ $tbl->capacity }} {{ __('guests') }}</span>
                            </div>
                            <span class="text-2xl">
                                {{ $tbl->status === 'available' ? '🟢' : ($tbl->status === 'busy' ? '🔴' : '🟡') }}
                            </span>
                        </div>

                        <!-- Status & Action Footer -->
                        <div class="pt-3 border-t border-slate-800/60 flex items-center justify-between">
                            <form action="{{ route('admin.tables.status', $tbl->id) }}" method="POST">
                                @csrf
                                <select name="status" onchange="this.form.submit()" class="bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-xs text-slate-200 font-bold focus:outline-none">
                                    <option value="available" {{ $tbl->status === 'available' ? 'selected' : '' }}>{{ __('Available') }}</option>
                                    <option value="busy" {{ $tbl->status === 'busy' ? 'selected' : '' }}>{{ __('Busy') }}</option>
                                    <option value="reserved" {{ $tbl->status === 'reserved' ? 'selected' : '' }}>{{ __('Reserved') }}</option>
                                </select>
                            </form>

                            <form action="{{ route('admin.tables.destroy', $tbl->id) }}" method="POST" onsubmit="return confirm('{{ __('Delete table?') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-400 hover:text-rose-300 text-xs font-semibold p-1" title="{{ __('Delete table') }}">🗑️</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full card-glass p-8 rounded-2xl text-center text-slate-400 italic">
                        {{ __('No tables assigned to this floor yet.') }}
                    </div>
                @endforelse
            </div>
        </div>
    @endforeach

    <!-- Add Floor Modal -->
    <div x-show="floorModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-md p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="floorModal = false">
            <h3 class="text-lg font-bold text-slate-100 mb-4">🏢 {{ __('Add New Floor') }}</h3>
            <form action="{{ route('admin.floors.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Floor Name (e.g. Ground Floor, VIP Terrace)') }}</label>
                    <input type="text" name="name" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Floor Number') }}</label>
                    <input type="number" name="floor_number" value="{{ $floors->count() + 1 }}" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-slate-800">
                    <button type="button" @click="floorModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold">{{ __('Create Floor') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Table Modal -->
    <div x-show="tableModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-md p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="tableModal = false">
            <h3 class="text-lg font-bold text-slate-100 mb-4">🪑 {{ __('Add New Table') }}</h3>
            <form action="{{ route('admin.tables.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Select Floor') }}</label>
                    <select name="floor_id" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                        @foreach($floors as $fl)
                            <option value="{{ $fl->id }}">{{ $fl->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Table Number / Name') }}</label>
                        <input type="text" name="table_number" placeholder="e.g. T-101" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Seating Capacity') }}</label>
                        <input type="number" name="capacity" value="4" min="1" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Initial Status') }}</label>
                    <select name="status" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                        <option value="available">🟢 {{ __('Available') }}</option>
                        <option value="busy">🔴 {{ __('Busy') }}</option>
                        <option value="reserved">🟡 {{ __('Reserved') }}</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-slate-800">
                    <button type="button" @click="tableModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold">{{ __('Create Table') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
