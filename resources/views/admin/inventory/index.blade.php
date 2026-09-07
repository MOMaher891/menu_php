@extends('layouts.admin')

@section('content')
<div x-data="{ activeTab: 'materials', rawModal: false, recipeModal: false, adjustModal: false, editMaterial: null, recipeRows: [{ raw_material_id: '', quantity: '' }] }" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-100 flex items-center gap-2">
                📦 {{ __('Inventory & Raw Materials') }}
            </h1>
            <p class="text-sm text-slate-400 mt-1">
                {{ __('Manage ingredient stock levels, BOM recipes, waste tracking, and low-stock alerts.') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <!-- Export Dropdown -->
            <div x-data="{ open: false }" class="relative inline-block text-start print:hidden">
                <button @click="open = !open" type="button" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs border border-amber-500/30 transition-all flex items-center gap-2 shadow-lg">
                    📥 <span>{{ __('Export') }}</span>
                    <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>

                <div x-show="open" @click.outside="open = false" x-transition class="absolute right-0 rtl:left-0 rtl:right-auto mt-2 w-48 rounded-xl bg-slate-900 border border-slate-700 shadow-2xl z-50 py-2 divide-y divide-slate-800" style="display: none;">
                    <div class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Export Options') }}</div>
                    <div class="py-1">
                        <a :href="'/admin/inventory?export=excel&tab=' + activeTab" class="w-full text-start flex items-center gap-2 px-4 py-2 text-xs font-semibold text-emerald-400 hover:bg-emerald-500/10 transition-colors">
                            📊 <span>{{ __('Excel (.xlsx)') }}</span>
                        </a>
                        <a :href="'/admin/inventory?export=pdf&tab=' + activeTab" target="_blank" class="w-full text-start flex items-center gap-2 px-4 py-2 text-xs font-semibold text-rose-400 hover:bg-rose-500/10 transition-colors">
                            📄 <span>{{ __('PDF Document') }}</span>
                        </a>
                        <a :href="'/admin/inventory?export=csv&tab=' + activeTab" class="w-full text-start flex items-center gap-2 px-4 py-2 text-xs font-semibold text-blue-400 hover:bg-blue-500/10 transition-colors">
                            📝 <span>{{ __('CSV File') }}</span>
                        </a>
                    </div>
                    <div class="pt-1">
                        <button type="button" @click="open = false; window.print()" class="w-full text-start flex items-center gap-2 px-4 py-2 text-xs font-semibold text-amber-400 hover:bg-amber-500/10 transition-colors">
                            🖨️ <span>{{ __('Print Table') }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <button @click="editMaterial = null; rawModal = true" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2">
                ➕ {{ __('Add Raw Material') }}
            </button>
            <button @click="recipeModal = true" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs border border-amber-500/30 transition-all flex items-center gap-2">
                📜 {{ __('Add BOM Recipe') }}
            </button>
            <button @click="adjustModal = true" class="px-4 py-2.5 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 text-rose-400 font-bold text-xs border border-rose-500/30 transition-all flex items-center gap-2">
                ⚖️ {{ __('Record Waste / Adjust') }}
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="card-glass p-5 rounded-2xl border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-medium block">{{ __('Total Raw Materials') }}</span>
                <span class="text-2xl font-extrabold text-slate-100 mt-1 block">{{ $rawMaterials->count() }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-xl">
                📦
            </div>
        </div>

        <div class="card-glass p-5 rounded-2xl border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-medium block">{{ __('Low Stock Alerts') }}</span>
                <span class="text-2xl font-extrabold text-rose-400 mt-1 block">{{ $lowStockCount }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-xl">
                ⚠️
            </div>
        </div>

        <div class="card-glass p-5 rounded-2xl border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-medium block">{{ __('Total Stock Valuation') }}</span>
                <span class="text-2xl font-extrabold text-emerald-400 mt-1 block">{{ number_format($totalStockValue, 2) }} {{ __('EGP') }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-xl">
                💰
            </div>
        </div>
    </div>

    <!-- Tabs Header -->
    <div class="border-b border-slate-800 flex gap-2">
        <button @click="activeTab = 'materials'" :class="activeTab === 'materials' ? 'border-amber-500 text-amber-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 font-bold text-sm border-b-2 transition-all">
            🧪 {{ __('Raw Materials') }} ({{ $rawMaterials->count() }})
        </button>
        <button @click="activeTab = 'recipes'" :class="activeTab === 'recipes' ? 'border-amber-500 text-amber-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 font-bold text-sm border-b-2 transition-all">
            🍳 {{ __('Recipe / BOM Builder') }} ({{ $recipes->count() }})
        </button>
        <button @click="activeTab = 'adjustments'" :class="activeTab === 'adjustments' ? 'border-amber-500 text-amber-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 font-bold text-sm border-b-2 transition-all">
            📋 {{ __('Adjustments & Waste Log') }} ({{ $adjustments->count() }})
        </button>
    </div>

    <!-- Tab 1: Raw Materials List -->
    <div x-show="activeTab === 'materials'" class="card-glass rounded-2xl overflow-hidden border border-slate-800">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-300">
                <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <tr>
                        <th class="px-6 py-4 text-start">{{ __('Material Name') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Unit') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Cost Price') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Current Stock') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Alert Threshold') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Stock Status') }}</th>
                        <th class="px-6 py-4 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($rawMaterials as $mat)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-6 py-4 font-bold text-slate-100">{{ $mat->name }}</td>
                            <td class="px-6 py-4 text-amber-400 font-mono">{{ $mat->unit }}</td>
                            <td class="px-6 py-4 text-slate-200 font-semibold">${{ number_format($mat->cost_price, 2) }}</td>
                            <td class="px-6 py-4 font-extrabold text-slate-100 text-sm">
                                {{ number_format($mat->current_stock, 2) }} {{ $mat->unit }}
                            </td>
                            <td class="px-6 py-4 text-slate-400">{{ number_format($mat->low_stock_threshold, 2) }} {{ $mat->unit }}</td>
                            <td class="px-6 py-4">
                                @if($mat->is_low_stock)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30 animate-pulse">
                                        ⚠️ {{ __('Low Stock') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                        ✅ {{ __('In Stock') }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-end space-x-2 rtl:space-x-reverse">
                                <button @click="editMaterial = {{ json_encode($mat) }}; rawModal = true" class="text-amber-400 hover:text-amber-300 font-semibold">✏️ {{ __('Edit') }}</button>
                                <form action="{{ route('admin.inventory.raw-materials.destroy', $mat->id) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('Are you sure?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-400 hover:text-rose-300 font-semibold">🗑️ {{ __('Delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No raw materials found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab 2: Recipe / BOM Builder -->
    <div x-show="activeTab === 'recipes'" class="card-glass rounded-2xl overflow-hidden border border-slate-800" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-300">
                <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <tr>
                        <th class="px-6 py-4 text-start">{{ __('Menu Item / Category') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Size / Add-on Filter') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Raw Material Ingredient') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Consumption per Portion') }}</th>
                        <th class="px-6 py-4 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($recipes as $recipe)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-6 py-4 font-bold text-slate-100">
                                {{ $recipe->item ? $recipe->item->translated_name : ($recipe->modifier_name ? __('Add-on Modifier') : __('All Items')) }}
                            </td>
                            <td class="px-6 py-4 text-slate-400">
                                @if($recipe->size)
                                    <span class="px-2 py-0.5 rounded bg-blue-500/20 text-blue-300 border border-blue-500/30 text-[10px] font-bold">{{ __('Size:') }} {{ $recipe->size }}</span>
                                @elseif($recipe->modifier_name)
                                    <span class="px-2 py-0.5 rounded bg-purple-500/20 text-purple-300 border border-purple-500/30 text-[10px] font-bold">{{ __('Modifier:') }} {{ $recipe->modifier_name }}</span>
                                @else
                                    <span class="text-slate-500">{{ __('All Variations') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-amber-400 font-bold">
                                {{ $recipe->rawMaterial ? $recipe->rawMaterial->name : 'N/A' }}
                            </td>
                            <td class="px-6 py-4 font-mono font-semibold text-emerald-400">
                                {{ number_format($recipe->quantity, 3) }} {{ $recipe->rawMaterial->unit ?? '' }}
                            </td>
                            <td class="px-6 py-4 text-end">
                                <form action="{{ route('admin.inventory.recipes.destroy', $recipe->id) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('Delete this BOM rule?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-400 hover:text-rose-300 font-semibold">🗑️ {{ __('Remove Rule') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No recipe BOM rules created yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab 3: Adjustments & Waste Log -->
    <div x-show="activeTab === 'adjustments'" class="card-glass rounded-2xl overflow-hidden border border-slate-800" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-300">
                <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <tr>
                        <th class="px-6 py-4 text-start">{{ __('Timestamp') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Raw Material') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Type') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Quantity Change') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Reason / Notes') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Adjusted By') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($adjustments as $adj)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-6 py-4 text-slate-400 font-mono">{{ $adj->created_at->format('Y-m-d H:i') }}</td>
                            <td class="px-6 py-4 font-bold text-slate-100">{{ $adj->rawMaterial->name ?? 'Deleted Material' }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase
                                    {{ $adj->type === 'waste' || $adj->type === 'loss' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : ($adj->type === 'order_deduction' ? 'bg-blue-500/20 text-blue-400 border border-blue-500/30' : 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30') }}">
                                    {{ __($adj->type) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 font-extrabold font-mono {{ $adj->quantity < 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                                {{ $adj->quantity > 0 ? '+' : '' }}{{ number_format($adj->quantity, 3) }} {{ $adj->rawMaterial->unit ?? '' }}
                            </td>
                            <td class="px-6 py-4 text-slate-300 italic">{{ str_replace(['Automatic deduction for Order', 'add-on'], [__('Automatic deduction for Order'), __('add-on')], $adj->reason) }}</td>
                            <td class="px-6 py-4 text-slate-400">{{ __($adj->adjusted_by) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No adjustments recorded yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Raw Material Modal -->
    <div x-show="rawModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-lg p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="rawModal = false">
            <h3 class="text-lg font-bold text-slate-100 mb-4" x-text="editMaterial ? '✏️ {{ __('Edit Raw Material') }}' : '➕ {{ __('Add Raw Material') }}'"></h3>
            <form :action="editMaterial ? '/admin/inventory/raw-materials/' + editMaterial.id : '{{ route('admin.inventory.raw-materials.store') }}'" method="POST" class="space-y-4">
                @csrf
                <template x-if="editMaterial">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Material Name') }}</label>
                    <input type="text" name="name" :value="editMaterial ? editMaterial.name : ''" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Unit') }}</label>
                        <select name="unit" :value="editMaterial ? editMaterial.unit : 'g'" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                            <option value="g">{{ __('Grams (g)') }}</option>
                            <option value="kg">{{ __('Kilograms (kg)') }}</option>
                            <option value="L">{{ __('Liters (L)') }}</option>
                            <option value="ml">{{ __('Milliliters (ml)') }}</option>
                            <option value="pcs">{{ __('Pieces (pcs)') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Cost Price ($)') }}</label>
                        <input type="number" step="0.01" name="cost_price" :value="editMaterial ? editMaterial.cost_price : '0.00'" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Current Stock') }}</label>
                        <input type="number" step="0.001" name="current_stock" :value="editMaterial ? editMaterial.current_stock : '0'" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Low Stock Threshold') }}</label>
                        <input type="number" step="0.001" name="low_stock_threshold" :value="editMaterial ? editMaterial.low_stock_threshold : '5'" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-slate-800">
                    <button type="button" @click="rawModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold">{{ __('Save Material') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Recipe BOM Modal -->
    <div x-show="recipeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-2xl p-6 rounded-2xl border border-slate-700 shadow-2xl relative max-h-[90vh] overflow-y-auto" @click.outside="recipeModal = false">
            <h3 class="text-lg font-bold text-slate-100 mb-4">🍳 {{ __('Add Recipe BOM Link') }}</h3>
            <form action="{{ route('admin.inventory.recipes.store') }}" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Menu Item') }}</label>
                    <select name="item_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                        <option value="">-- {{ __('Select Item (Optional for general modifier)') }} --</option>
                        @foreach($menuItems as $item)
                            <option value="{{ $item->id }}">{{ $item->translated_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Size Filter (Optional)') }}</label>
                        <input type="text" name="size" placeholder="{{ __('e.g. Small, Medium, Large') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Modifier Add-on (Optional)') }}</label>
                        <input type="text" name="modifier_name" placeholder="{{ __('e.g. Extra Cheese, Oat Milk') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>

                <!-- Dynamic Ingredients Section -->
                <div class="pt-2 border-t border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-amber-400 uppercase tracking-wider">
                            📦 {{ __('Consumed Raw Materials & Quantities') }}
                        </label>
                        <button type="button" @click="recipeRows.push({ raw_material_id: '', quantity: '' })" class="px-3 py-1.5 rounded-lg bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 text-xs font-bold border border-amber-500/30 transition-all flex items-center gap-1">
                            ➕ {{ __('Add Another Ingredient') }}
                        </button>
                    </div>

                    <div class="space-y-3 max-h-60 overflow-y-auto pr-1">
                        <template x-for="(row, index) in recipeRows" :key="index">
                            <div class="grid grid-cols-12 gap-2 items-center bg-slate-900/80 p-3 rounded-xl border border-slate-800">
                                <div class="col-span-6">
                                    <label class="block text-[11px] text-slate-400 mb-1">{{ __('Consumed Raw Material') }}</label>
                                    <select :name="'ingredients[' + index + '][raw_material_id]'" x-model="row.raw_material_id" required class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-100 text-xs focus:border-amber-500 focus:outline-none">
                                        <option value="">-- {{ __('Select Ingredient') }} --</option>
                                        @foreach($rawMaterials as $mat)
                                            <option value="{{ $mat->id }}">{{ $mat->name }} ({{ __('unit:') }} {{ $mat->unit }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-span-5">
                                    <label class="block text-[11px] text-slate-400 mb-1">{{ __('Quantity per Portion') }}</label>
                                    <input type="number" step="0.001" :name="'ingredients[' + index + '][quantity]'" x-model="row.quantity" required placeholder="{{ __('Amount') }}" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-100 text-xs focus:border-amber-500 focus:outline-none">
                                </div>
                                <div class="col-span-1 flex justify-center pt-5">
                                    <button type="button" @click="recipeRows.splice(index, 1)" x-show="recipeRows.length > 1" class="text-rose-400 hover:text-rose-300 font-bold p-1 rounded hover:bg-rose-500/10 transition-colors" title="{{ __('Delete') }}">
                                        🗑️
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-slate-800">
                    <button type="button" @click="recipeRows = [{ raw_material_id: '', quantity: '' }]; recipeModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold hover:bg-amber-400 transition-all">{{ __('Save Recipe BOM') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Stock Adjustment Modal -->
    <div x-show="adjustModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-lg p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="adjustModal = false">
            <h3 class="text-lg font-bold text-slate-100 mb-4">⚖️ {{ __('Record Stock Adjustment / Waste') }}</h3>
            <form action="{{ route('admin.inventory.adjustments.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Raw Material') }}</label>
                    <select name="raw_material_id" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                        <option value="">-- {{ __('Select Material') }} --</option>
                        @foreach($rawMaterials as $mat)
                            <option value="{{ $mat->id }}">{{ $mat->name }} ({{ __('Current:') }} {{ $mat->current_stock }} {{ $mat->unit }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Adjustment Type') }}</label>
                        <select name="type" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                            <option value="waste">🗑️ {{ __('Waste & Spoilage') }}</option>
                            <option value="loss">⚠️ {{ __('Loss / Spoiled') }}</option>
                            <option value="stocktake">🔍 {{ __('Stocktake Adjustment') }}</option>
                            <option value="manual_add">➕ {{ __('Manual Stock Add') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Quantity') }}</label>
                        <input type="number" step="0.001" name="quantity" required placeholder="{{ __('Amount') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Reason / Notes') }}</label>
                    <input type="text" name="reason" placeholder="{{ __('e.g. Expired batch, spilt bag, stock audit') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-slate-800">
                    <button type="button" @click="adjustModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-rose-500 text-white text-xs font-bold">{{ __('Record Adjustment') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
