@extends('layouts.admin')

@section('content')
<div x-data="{ activeTab: 'shifts', openModal: false, closeModal: false, expenseModal: false }" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-100 flex items-center gap-2">
                💵 {{ __('Shifts & Treasury Management') }}
            </h1>
            <p class="text-sm text-slate-400 mt-1">
                {{ __('Open/close cashier shifts, track float and expenses, and review automated Z-Report variance.') }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if(!$activeShift)
                <button @click="openModal = true" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs shadow-lg shadow-emerald-500/20 transition-all flex items-center gap-2">
                    🔓 {{ __('Open Cashier Shift') }}
                </button>
            @else
                <button @click="closeModal = true" class="px-4 py-2.5 rounded-xl bg-rose-500 hover:bg-rose-400 text-white font-bold text-xs shadow-lg shadow-rose-500/20 transition-all flex items-center gap-2">
                    🔒 {{ __('Close Shift & Z-Report') }}
                </button>
            @endif
            <button @click="expenseModal = true" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs border border-amber-500/30 transition-all flex items-center gap-2">
                💸 {{ __('Record Petty Cash Expense') }}
            </button>
        </div>
    </div>

    <!-- Current Active Shift Card Banner -->
    @if($activeShift)
        <div class="card-glass p-6 rounded-2xl border border-amber-500/30 bg-amber-500/5 relative overflow-hidden">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-[10px] font-bold uppercase animate-pulse">
                        🟢 {{ __('ACTIVE OPEN SHIFT') }} #{{ $activeShift->id }}
                    </span>
                    <h3 class="text-lg font-bold text-slate-100">{{ __('Opened at') }} {{ $activeShift->opened_at->format('Y-m-d H:i') }} {{ __('by') }} {{ $activeShift->user->name ?? __('Admin') }}</h3>
                    <p class="text-xs text-slate-400">{{ __('Opening Float:') }} <span class="font-bold text-amber-400">{{ number_format($activeShift->opening_float, 2) }} {{ __('EGP') }}</span></p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs font-semibold bg-slate-900/60 p-4 rounded-xl border border-slate-800">
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase">{{ __('Cash Sales') }}</span>
                        <span class="text-emerald-400 font-bold text-sm">{{ number_format($activeShift->cash_sales, 2) }} {{ __('EGP') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase">{{ __('Card Sales') }}</span>
                        <span class="text-blue-400 font-bold text-sm">{{ number_format($activeShift->card_sales, 2) }} {{ __('EGP') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase">{{ __('Expenses') }}</span>
                        <span class="text-rose-400 font-bold text-sm">{{ number_format($activeShift->total_expenses, 2) }} {{ __('EGP') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase">{{ __('Expected Cash') }}</span>
                        <span class="text-amber-400 font-extrabold text-sm">{{ number_format($activeShift->expected_cash, 2) }} {{ __('EGP') }}</span>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card-glass p-6 rounded-2xl border border-slate-800 text-center text-slate-400 italic">
            ℹ️ {{ __('No active shift open. Click "Open Cashier Shift" to start accepting payments and logging expenses.') }}
        </div>
    @endif

    <!-- Tabs Header -->
    <div class="border-b border-slate-800 flex gap-2">
        <button @click="activeTab = 'shifts'" :class="activeTab === 'shifts' ? 'border-amber-500 text-amber-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 font-bold text-sm border-b-2 transition-all">
            📜 {{ __('Shift History & Z-Reports') }} ({{ $userShifts->count() }})
        </button>
        <button @click="activeTab = 'expenses'" :class="activeTab === 'expenses' ? 'border-amber-500 text-amber-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="px-4 py-3 font-bold text-sm border-b-2 transition-all">
            💸 {{ __('Petty Cash Expenses') }} ({{ $allExpenses->count() }})
        </button>
    </div>

    <!-- Tab 1: Shift History & Z-Reports -->
    <div x-show="activeTab === 'shifts'" class="card-glass rounded-2xl overflow-hidden border border-slate-800">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-300">
                <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <tr>
                        <th class="px-6 py-4 text-start">{{ __('Shift ID') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Opened') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Closed') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Float') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Cash Sales') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Expenses') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Expected Cash') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Actual Cash') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Z-Variance') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($userShifts as $sh)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-6 py-4 font-mono font-bold text-amber-400">#{{ $sh->id }}</td>
                            <td class="px-6 py-4 text-slate-400 font-mono">{{ $sh->opened_at->format('M d, H:i') }}</td>
                            <td class="px-6 py-4 text-slate-400 font-mono">{{ $sh->closed_at ? $sh->closed_at->format('M d, H:i') : '--' }}</td>
                            <td class="px-6 py-4 text-slate-200 font-mono">{{ number_format($sh->opening_float, 2) }} {{ __('EGP') }}</td>
                            <td class="px-6 py-4 text-emerald-400 font-mono font-bold">{{ number_format($sh->cash_sales, 2) }} {{ __('EGP') }}</td>
                            <td class="px-6 py-4 text-rose-400 font-mono font-semibold">{{ number_format($sh->total_expenses, 2) }} {{ __('EGP') }}</td>
                            <td class="px-6 py-4 text-slate-100 font-mono font-bold">{{ number_format($sh->expected_cash, 2) }} {{ __('EGP') }}</td>
                            <td class="px-6 py-4 text-amber-400 font-mono font-bold">{{ $sh->closing_cash_actual !== null ? number_format($sh->closing_cash_actual, 2) . ' ' . __('EGP') : '--' }}</td>
                            <td class="px-6 py-4 font-extrabold font-mono {{ $sh->variance < 0 ? 'text-rose-400' : ($sh->variance > 0 ? 'text-emerald-400' : 'text-slate-400') }}">
                                {{ $sh->status === 'closed' ? number_format($sh->variance, 2) : 'N/A' }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $sh->status === 'open' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-slate-700/40 text-slate-400' }}">
                                    {{ $sh->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No shift records found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab 2: Petty Cash Expenses Log -->
    <div x-show="activeTab === 'expenses'" class="card-glass rounded-2xl overflow-hidden border border-slate-800" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-300">
                <thead class="bg-slate-900/80 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <tr>
                        <th class="px-6 py-4 text-start">{{ __('Timestamp') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Title / Description') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Category') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Expense Amount') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Shift ID') }}</th>
                        <th class="px-6 py-4 text-start">{{ __('Logged By') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($allExpenses as $exp)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-6 py-4 text-slate-400 font-mono">{{ $exp->created_at->format('Y-m-d H:i') }}</td>
                            <td class="px-6 py-4 font-bold text-slate-100">{{ $exp->title }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px] font-bold">{{ __($exp->category) }}</span>
                            </td>
                            <td class="px-6 py-4 font-extrabold text-rose-400 font-mono">{{ number_format($exp->amount, 2) }} {{ __('EGP') }}</td>
                            <td class="px-6 py-4 text-amber-400 font-mono">#{{ $exp->shift_id ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-slate-400">{{ $exp->user->name ?? 'Admin' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-500 italic">{{ __('No petty cash expenses logged.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Open Shift Modal -->
    <div x-show="openModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-md p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="openModal = false">
            <h3 class="text-lg font-bold text-slate-100 mb-4 flex items-center gap-2">
                <span>🔓</span> <span>{{ __('Open Cashier Shift') }}</span>
            </h3>
            <form action="{{ route('admin.shifts.open') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-slate-300">{{ __('Opening Float Cash Amount') }} ({{ __('EGP') }})</label>
                        @if(isset($lastClosedShift) && $lastClosedShift->closing_cash_actual !== null)
                            <span class="text-[10px] text-amber-400 font-bold">
                                🔒 {{ __('Last Closing Cash:') }} {{ number_format($lastClosedShift->closing_cash_actual, 2) }} {{ __('EGP') }}
                            </span>
                        @endif
                    </div>
                    <input 
                        type="number" 
                        step="0.01" 
                        min="0" 
                        name="opening_float" 
                        value="{{ number_format($suggestedFloat ?? 100, 2, '.', '') }}" 
                        required 
                        class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 font-mono font-bold text-sm focus:border-amber-500 focus:outline-none"
                    >
                    @if(isset($lastClosedShift) && $lastClosedShift->closing_cash_actual !== null)
                        <p class="text-[11px] text-slate-400 mt-1.5 flex items-center gap-1">
                            <span>💡</span>
                            <span>{{ __('Pre-filled with the actual cash from previous Shift') }} #{{ $lastClosedShift->id }}. {{ __('You can adjust it if any amount was deposited to the safe.') }}</span>
                        </p>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Shift Notes') }}</label>
                    <input type="text" name="notes" placeholder="{{ __('e.g. Morning Shift') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-slate-800">
                    <button type="button" @click="openModal = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition-all cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition-all cursor-pointer shadow-lg shadow-emerald-500/20">{{ __('Open Shift') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Close Shift Modal -->
    @if($activeShift)
        <div x-show="closeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm" style="display: none;">
            <div class="card-glass w-full max-w-md p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="closeModal = false">
                <h3 class="text-lg font-bold text-slate-100 mb-4">🔒 {{ __('Close Shift & Calculate Z-Report') }}</h3>
                <form action="{{ route('admin.shifts.close', $activeShift->id) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="p-4 rounded-xl bg-slate-900/60 border border-slate-800 space-y-2 text-xs">
                        <div class="flex justify-between text-slate-400"><span>{{ __('Opening Float:') }}</span> <span>{{ number_format($activeShift->opening_float, 2) }} {{ __('EGP') }}</span></div>
                        <div class="flex justify-between text-emerald-400"><span>{{ __('Cash Sales:') }}</span> <span>+{{ number_format($activeShift->cash_sales, 2) }} {{ __('EGP') }}</span></div>
                        <div class="flex justify-between text-rose-400"><span>{{ __('Total Expenses:') }}</span> <span>-{{ number_format($activeShift->total_expenses, 2) }} {{ __('EGP') }}</span></div>
                        <div class="flex justify-between border-t border-slate-800 pt-2 font-bold text-amber-400 text-sm"><span>{{ __('Expected Cash in Drawer:') }}</span> <span>{{ number_format($activeShift->expected_cash, 2) }} {{ __('EGP') }}</span></div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Actual Cash Counted') }} ({{ __('EGP') }})</label>
                        <input type="number" step="0.01" name="closing_cash_actual" required placeholder="{{ __('Enter drawer count') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Closing Notes / Reason for Variance') }}</label>
                        <input type="text" name="notes" placeholder="{{ __('Notes...') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div class="flex justify-end gap-2 pt-4 border-t border-slate-800">
                        <button type="button" @click="closeModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">{{ __('Cancel') }}</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-rose-500 text-white text-xs font-bold">{{ __('Close & Generate Z-Report') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Record Expense Modal -->
    <div x-show="expenseModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm" style="display: none;">
        <div class="card-glass w-full max-w-md p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="expenseModal = false">
            <h3 class="text-lg font-bold text-slate-100 mb-4">💸 {{ __('Record Petty Cash Expense') }}</h3>
            <form action="{{ route('admin.expenses.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Expense Title') }}</label>
                    <input type="text" name="title" required placeholder="{{ __('e.g. Cleaning Supplies, Fresh Mint') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Category') }}</label>
                        <select name="category" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                            <option value="Supplies">{{ __('Supplies') }}</option>
                            <option value="Maintenance">{{ __('Maintenance') }}</option>
                            <option value="Utilities">{{ __('Utilities') }}</option>
                            <option value="Miscellaneous">{{ __('Miscellaneous') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Expense Amount') }} ({{ __('EGP') }})</label>
                        <input type="number" step="0.01" name="amount" required placeholder="0.00" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Notes') }}</label>
                    <input type="text" name="notes" placeholder="{{ __('Receipt info or details') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-100 text-sm focus:border-amber-500 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-slate-800">
                    <button type="button" @click="expenseModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-rose-500 text-white text-xs font-bold">{{ __('Save Expense') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
