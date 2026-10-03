@extends('layouts.admin')

@section('content')
<div x-data="{ 
    activeTab: 'advances', 
    advanceModal: false, 
    adjustmentModal: false 
}" class="space-y-6 text-sm">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 card-glass p-5 rounded-2xl border border-slate-800">
        <div>
            <h1 class="text-xl font-extrabold text-slate-100 flex items-center gap-2">
                💸 <span>{{ __('Advances & Adjustments') }}</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('Manage employee financial adjustments including advances, penalties, and bonus payouts.') }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            <button @click="advanceModal = true" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-extrabold text-xs shadow-lg shadow-indigo-500/20 transition-all flex items-center gap-1.5">
                💵 <span>{{ __('Log Salary Advance') }}</span>
            </button>
            <button @click="adjustmentModal = true" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-1.5">
                ✨ <span>{{ __('Log Penalty / Bonus') }}</span>
            </button>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-semibold">
            🟢 {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-semibold">
            🔴 {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-semibold space-y-1">
            ⚠️ {{ __('Please correct the following errors:') }}
            <ul class="list-disc ltr:pl-5 rtl:pr-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Navigation Tabs -->
    <div class="flex border-b border-slate-800 gap-4">
        <button 
            @click="activeTab = 'advances'" 
            :class="activeTab === 'advances' ? 'text-amber-400 border-amber-500 border-b-2 font-bold' : 'text-slate-400 hover:text-slate-200'"
            class="pb-2 text-xs font-bold transition-all px-2 focus:outline-none flex items-center gap-1.5"
        >
            💵 <span>{{ __('Salary Advances') }}</span>
        </button>
        <button 
            @click="activeTab = 'adjustments'" 
            :class="activeTab === 'adjustments' ? 'text-amber-400 border-amber-500 border-b-2 font-bold' : 'text-slate-400 hover:text-slate-200'"
            class="pb-2 text-xs font-bold transition-all px-2 focus:outline-none flex items-center gap-1.5"
        >
            ⚖️ <span>{{ __('Penalties & Bonuses') }}</span>
        </button>
    </div>

    <!-- Tab 1: Salary Advances -->
    <div x-show="activeTab === 'advances'" class="space-y-4">
        <div class="card-glass rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs text-slate-300">
                    <thead class="bg-slate-900/80 text-slate-400 uppercase text-[10px] font-bold border-b border-slate-800">
                        <tr>
                            <th class="p-4 text-start">{{ __('Employee') }}</th>
                            <th class="p-4 text-start">{{ __('Requested Date') }}</th>
                            <th class="p-4 text-start">{{ __('Deduction Month') }}</th>
                            <th class="p-4 text-start">{{ __('Amount') }}</th>
                            <th class="p-4 text-start">{{ __('Reason') }}</th>
                            <th class="p-4 text-start">{{ __('Status') }}</th>
                            <th class="p-4 text-center">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @forelse($advances as $adv)
                            <tr class="hover:bg-slate-900/40 transition-colors">
                                <td class="p-4">
                                    <div class="text-sm font-bold text-slate-100">{{ $adv->employee->name ?? '-' }}</div>
                                    <div class="text-xs font-medium text-slate-400 mt-0.5">{{ $adv->employee->job_title ?? '' }}</div>
                                </td>
                                <td class="p-4 font-mono text-slate-400 text-xs">
                                    <span dir="ltr" class="inline-block">{{ $adv->request_date ? $adv->request_date->format('Y-m-d') : '-' }}</span>
                                </td>
                                <td class="p-4 font-mono font-bold text-indigo-400 text-xs">
                                    <span dir="ltr" class="inline-block">{{ $adv->deduction_month }}</span>
                                </td>
                                <td class="p-4 font-mono font-bold text-slate-100 text-sm">
                                    <span dir="ltr" class="inline-block">{{ number_format($adv->amount, 2) }}</span>
                                </td>
                                <td class="p-4 text-xs font-medium text-slate-400 max-w-xs truncate" title="{{ $adv->reason }}">
                                    {{ $adv->reason ?: '-' }}
                                </td>
                                <td class="p-4">
                                    @php
                                        $advColors = [
                                            'pending' => 'bg-amber-500/20 text-amber-400 border-amber-500/30',
                                            'approved' => 'bg-blue-500/20 text-blue-400 border-blue-500/30',
                                            'deducted' => 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30',
                                        ];
                                    @endphp
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $advColors[$adv->status] ?? 'bg-slate-800' }}">
                                        {{ $advanceStatuses[$adv->status] ?? $adv->status }}
                                    </span>
                                </td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        @if($adv->status === 'pending')
                                            <form action="{{ route('admin.hr.adjustments.advances.approve', $adv->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-450 border border-emerald-500/30 font-semibold text-xs transition-all">
                                                    ✓ {{ __('Approve') }}
                                                </button>
                                            </form>
                                        @endif
                                        @if($adv->status !== 'deducted')
                                            <form action="{{ route('admin.hr.adjustments.advances.destroy', $adv->id) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to delete this advance?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-450 border border-rose-500/30 font-semibold text-xs transition-all">
                                                    🗑️ {{ __('Delete') }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-[10px] text-slate-500 italic">{{ __('Locked') }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-slate-500 italic">
                                    {{ __('No salary advances logged.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tab 2: Penalties & Bonuses -->
    <div x-show="activeTab === 'adjustments'" class="space-y-4" style="display: none;">
        <div class="card-glass rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs text-slate-300">
                    <thead class="bg-slate-900/80 text-slate-400 uppercase text-[10px] font-bold border-b border-slate-800">
                        <tr>
                            <th class="p-4 text-start">{{ __('Employee') }}</th>
                            <th class="p-4 text-start">{{ __('Date') }}</th>
                            <th class="p-4 text-start">{{ __('Type') }}</th>
                            <th class="p-4 text-start">{{ __('Calculation Method') }}</th>
                            <th class="p-4 text-start">{{ __('Value') }}</th>
                            <th class="p-4 text-start">{{ __('Calculated Amount') }}</th>
                            <th class="p-4 text-start">{{ __('Reason') }}</th>
                            <th class="p-4 text-center">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @forelse($adjustments as $adj)
                            <tr class="hover:bg-slate-900/40 transition-colors">
                                <td class="p-4">
                                    <div class="text-sm font-bold text-slate-100">{{ $adj->employee->name ?? '-' }}</div>
                                    <div class="text-xs font-medium text-slate-400 mt-0.5">{{ $adj->employee->job_title ?? '' }}</div>
                                </td>
                                <td class="p-4 font-mono text-slate-400 text-xs">
                                    <span dir="ltr" class="inline-block">{{ $adj->date ? $adj->date->format('Y-m-d') : '-' }}</span>
                                </td>
                                <td class="p-4">
                                    @if($adj->type === 'bonus')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-450 border border-emerald-500/30">
                                            🟢 {{ $adjustmentTypes[$adj->type] ?? $adj->type }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-450 border border-rose-500/30">
                                            🔴 {{ $adjustmentTypes[$adj->type] ?? $adj->type }}
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-xs font-medium text-slate-400">
                                    {{ $calculationTypes[$adj->calculation_type] ?? $adj->calculation_type }}
                                </td>
                                <td class="p-4 font-mono text-slate-200 text-xs font-bold">
                                    <span dir="ltr" class="inline-block">
                                        @if($adj->calculation_type === 'fixed_amount')
                                            {{ number_format($adj->value, 2) }}
                                        @else
                                            {{ (float)$adj->value }} {{ __($adj->calculation_type) }}
                                        @endif
                                    </span>
                                </td>
                                <td class="p-4 font-mono font-bold text-slate-100 text-sm">
                                    <span dir="ltr" class="inline-block">{{ number_format($adj->total_amount, 2) }}</span>
                                </td>
                                <td class="p-4 text-xs font-medium text-slate-400 max-w-xs truncate" title="{{ $adj->reason }}">
                                    {{ $adj->reason ?: '-' }}
                                </td>
                                <td class="p-4 text-center">
                                    <form action="{{ route('admin.hr.adjustments.destroy', $adj->id) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to delete this adjustment?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-450 border border-rose-500/30 font-semibold text-xs transition-all mx-auto block">
                                            🗑️ {{ __('Delete') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-slate-500 italic">
                                    {{ __('No adjustments logged.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Salary Advance Modal -->
    <div x-show="advanceModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div @click.outside="advanceModal = false" class="card-glass w-full max-w-md rounded-2xl border border-slate-850 p-6 space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-1.5">
                    💵 <span>{{ __('Log Salary Advance') }}</span>
                </h3>
                <button @click="advanceModal = false" class="text-slate-400 hover:text-slate-200">✕</button>
            </div>
            
            <form action="{{ route('admin.hr.adjustments.advances.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-3">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Select Employee') }} <span class="text-rose-500">*</span></label>
                        <select name="employee_id" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            <option value="">-- {{ __('Choose staff member') }} --</option>
                            @foreach($employees as $e)
                                <option value="{{ $e->id }}">{{ $e->name }} ({{ $salaryTypes[$e->salary_type] ?? $e->salary_type }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Advance Amount') }} <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" name="amount" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono" placeholder="e.g. 500">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Deduction Month') }} <span class="text-rose-500">*</span></label>
                            <input type="month" name="deduction_month" required value="{{ date('Y-m') }}" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Request Date') }} <span class="text-rose-500">*</span></label>
                        <input type="date" name="request_date" required value="{{ date('Y-m-d') }}" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Reason') }}</label>
                        <textarea name="reason" rows="2" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="{{ __('e.g. Urgent family expense') }}"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="advanceModal = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20">{{ __('Submit Request') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Penalty & Bonus Adjustment Modal -->
    <div x-show="adjustmentModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div @click.outside="adjustmentModal = false" class="card-glass w-full max-w-md rounded-2xl border border-slate-850 p-6 space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-1.5">
                    ✨ <span>{{ __('Log Adjustment') }}</span>
                </h3>
                <button @click="adjustmentModal = false" class="text-slate-400 hover:text-slate-200">✕</button>
            </div>
            
            <form action="{{ route('admin.hr.adjustments.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-3">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Select Employee') }} <span class="text-rose-500">*</span></label>
                        <select name="employee_id" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            <option value="">-- {{ __('Choose staff member') }} --</option>
                            @foreach($employees as $e)
                                <option value="{{ $e->id }}">{{ $e->name }} ({{ $salaryTypes[$e->salary_type] ?? $e->salary_type }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Adjustment Type') }} <span class="text-rose-500">*</span></label>
                            <select name="type" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                                @foreach($adjustmentTypes as $slug => $label)
                                    <option value="{{ $slug }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Calculation Type') }} <span class="text-rose-500">*</span></label>
                            <select name="calculation_type" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                                @foreach($calculationTypes as $slug => $label)
                                    <option value="{{ $slug }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Value') }} <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" name="value" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono" placeholder="e.g. 100 or 2 (days)">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Date') }} <span class="text-rose-500">*</span></label>
                            <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Reason') }}</label>
                        <textarea name="reason" rows="2" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="{{ __('e.g. Broken glassware or Excellent service bonus') }}"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="adjustmentModal = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20">{{ __('Save Adjustment') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
