@extends('layouts.admin')

@section('content')
<div x-data="{ 
    payrollDetailsModal: false, 
    selectedPayroll: {} 
}" class="space-y-6 text-sm">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 card-glass p-5 rounded-2xl border border-slate-800">
        <div>
            <h1 class="text-xl font-extrabold text-slate-100 flex items-center gap-2">
                🧾 <span>{{ __('Payroll Ledger') }}</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('Generate monthly payroll statements, apply deductions, track driver commissions, and record pay outs.') }}
            </p>
        </div>

        <form action="{{ route('admin.hr.payroll.generate') }}" method="POST" class="flex items-center gap-2">
            @csrf
            <input type="month" name="month" value="{{ substr($month, 0, 7) }}" required class="bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-1.5 whitespace-nowrap">
                🔄 <span>{{ __('Calculate / Generate') }}</span>
            </button>
        </form>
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

    <!-- Month Filter Bar -->
    <div class="card-glass p-4 rounded-2xl border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <form action="{{ route('admin.hr.payroll.index') }}" method="GET" class="flex items-center gap-3">
            <span class="text-xs text-slate-450 font-bold uppercase tracking-wider">{{ __('Viewing Month:') }}</span>
            <input type="month" name="month" value="{{ substr($month, 0, 7) }}" onchange="this.form.submit()" class="bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
        </form>
        
        <div class="text-xs text-slate-450">
            {{ __('Total Employees calculated:') }} <span class="font-bold text-slate-200 font-mono">{{ $payrolls->count() }}</span>
        </div>
    </div>

    <!-- Payroll Records Grid/Table -->
    <div class="card-glass rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-300">
                <thead class="bg-slate-900/80 text-slate-400 uppercase text-[10px] font-bold border-b border-slate-800">
                    <tr>
                        <th class="p-4 text-start">{{ __('Employee') }}</th>
                        <th class="p-4 text-start font-mono">{{ __('Month') }}</th>
                        <th class="p-4 text-start">{{ __('Base Salary') }}</th>
                        <th class="p-4 text-start">{{ __('Attendance') }}</th>
                        <th class="p-4 text-start">{{ __('Bonuses') }}</th>
                        <th class="p-4 text-start">{{ __('Deductions') }}</th>
                        <th class="p-4 text-start">{{ __('Advances') }}</th>
                        <th class="p-4 text-start">{{ __('Commissions') }}</th>
                        <th class="p-4 text-start font-bold text-amber-400">{{ __('Net Pay') }}</th>
                        <th class="p-4 text-start">{{ __('Status') }}</th>
                        <th class="p-4 text-center">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($payrolls as $pr)
                        <tr class="hover:bg-slate-900/40 transition-colors">
                            <td class="p-4">
                                <div class="text-sm font-bold text-slate-100">{{ $pr->employee->name ?? '-' }}</div>
                                <div class="text-xs font-medium text-slate-400 mt-0.5">{{ $pr->employee->job_title ?? '' }}</div>
                            </td>
                            <td class="p-4 font-mono text-slate-400 text-xs">
                                <span dir="ltr" class="inline-block">{{ $pr->month }}</span>
                            </td>
                            <td class="p-4 font-mono text-slate-200 text-xs">
                                <span dir="ltr" class="inline-block">{{ number_format($pr->base_salary, 2) }}</span>
                            </td>
                            <td class="p-4 font-mono text-slate-400 text-xs">
                                <span dir="ltr" class="inline-block">
                                    <span class="text-emerald-400 font-bold" title="{{ __('Attended') }}">{{ $pr->attended_days }}d</span>
                                    /
                                    <span class="text-rose-400 font-bold" title="{{ __('Absent') }}">{{ $pr->absent_days }}d</span>
                                </span>
                            </td>
                            <td class="p-4 font-mono text-emerald-450 text-emerald-400 text-xs">
                                @if($pr->bonuses_amount > 0 || $pr->overtime_amount > 0)
                                    <span dir="ltr" class="inline-block">+{{ number_format($pr->bonuses_amount + $pr->overtime_amount, 2) }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="p-4 font-mono text-rose-450 text-rose-400 text-xs">
                                @if($pr->deductions_amount > 0)
                                    <span dir="ltr" class="inline-block">-{{ number_format($pr->deductions_amount, 2) }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="p-4 font-mono text-rose-450 text-rose-400 text-xs">
                                @if($pr->advances_amount > 0)
                                    <span dir="ltr" class="inline-block">-{{ number_format($pr->advances_amount, 2) }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="p-4 font-mono text-indigo-400 text-xs">
                                @if($pr->delivery_commissions > 0)
                                    <span dir="ltr" class="inline-block">+{{ number_format($pr->delivery_commissions, 2) }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="p-4 font-mono font-bold text-amber-400 text-sm">
                                <span dir="ltr" class="inline-block">{{ number_format($pr->net_salary, 2) }}</span>
                            </td>
                            <td class="p-4">
                                @if($pr->payment_status === 'paid')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30" title="{{ $pr->paid_at ? $pr->paid_at->format('Y-m-d H:i') : '' }}">
                                        🟢 {{ __('Paid') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                        🔴 {{ __('Unpaid') }}
                                    </span>
                                @endif
                            </td>
                            <td class="p-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button 
                                        @click="selectedPayroll = {{ json_encode($pr->load('employee')) }}; payrollDetailsModal = true"
                                        class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-indigo-400 border border-slate-700 text-xs font-semibold"
                                    >
                                        🔍 {{ __('Breakdown') }}
                                    </button>

                                    @if($pr->payment_status === 'unpaid')
                                        <form action="{{ route('admin.hr.payroll.pay', $pr->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-450 border border-emerald-500/30 text-xs font-bold">
                                                💵 {{ __('Pay') }}
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.hr.payroll.destroy', $pr->id) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to delete this payroll entry?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded bg-rose-500/10 hover:bg-rose-500/20 text-rose-450 border border-rose-500/30 text-xs">
                                                🗑️
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[10px] text-slate-500 italic">{{ __('Settled') }}</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="p-8 text-center text-slate-500 italic">
                                {{ __('No payroll logs found for this month. Click "Calculate / Generate" above to generate payroll.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payroll Receipt Details Breakdown Modal -->
    <div x-show="payrollDetailsModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div @click.outside="payrollDetailsModal = false" class="card-glass w-full max-w-lg rounded-3xl border border-slate-850 p-6 space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-1.5">
                        🧾 <span>{{ __('Payslip Breakdown') }}</span>
                    </h3>
                    <span class="text-[10px] text-slate-400 font-mono" x-text="`${selectedPayroll.month} | #${selectedPayroll.id}`"></span>
                </div>
                <button @click="payrollDetailsModal = false" class="text-slate-400 hover:text-slate-200">✕</button>
            </div>
            
            <!-- Receipt Content -->
            <div class="space-y-4 text-xs">
                <!-- Employee Summary Header -->
                <div class="bg-slate-900/60 border border-slate-800 p-4 rounded-2xl flex items-center justify-between">
                    <div>
                        <div class="font-extrabold text-slate-100 text-sm" x-text="selectedPayroll.employee ? selectedPayroll.employee.name : ''"></div>
                        <div class="text-[10px] text-slate-400 mt-0.5" x-text="selectedPayroll.employee ? selectedPayroll.employee.job_title : ''"></div>
                    </div>
                    <div class="text-end">
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-slate-800 text-indigo-400" x-text="selectedPayroll.employee ? selectedPayroll.employee.salary_type : ''"></span>
                    </div>
                </div>

                <!-- Financial Formulas -->
                <div class="grid grid-cols-2 gap-4">
                    <!-- Earnings Column -->
                    <div class="space-y-2.5">
                        <h4 class="font-extrabold text-slate-400 uppercase tracking-widest text-[9px] border-b border-slate-800 pb-1 flex items-center justify-between">
                            <span>🟢 {{ __('Earnings') }}</span>
                            <span class="text-emerald-400 font-mono" x-text="Number(selectedPayroll.base_salary || 0) + Number(selectedPayroll.bonuses_amount || 0) + Number(selectedPayroll.overtime_amount || 0) + Number(selectedPayroll.delivery_commissions || 0)"></span>
                        </h4>
                        
                        <div class="flex justify-between">
                            <span class="text-slate-450">{{ __('Base Salary Earned') }}</span>
                            <span class="font-mono text-slate-200" x-text="Number(selectedPayroll.base_salary || 0).toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-450">{{ __('Overtime Earnings') }}</span>
                            <span class="font-mono text-slate-200" x-text="Number(selectedPayroll.overtime_amount || 0).toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-450">{{ __('Add Adjustments (Bonuses)') }}</span>
                            <span class="font-mono text-slate-200" x-text="Number(selectedPayroll.bonuses_amount || 0).toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-450">{{ __('Delivery Commissions') }}</span>
                            <span class="font-mono text-slate-200" x-text="Number(selectedPayroll.delivery_commissions || 0).toFixed(2)"></span>
                        </div>
                    </div>

                    <!-- Deductions Column -->
                    <div class="space-y-2.5">
                        <h4 class="font-extrabold text-slate-400 uppercase tracking-widest text-[9px] border-b border-slate-800 pb-1 flex items-center justify-between">
                            <span>🔴 {{ __('Deductions') }}</span>
                            <span class="text-rose-450 text-rose-400 font-mono" x-text="Number(selectedPayroll.deductions_amount || 0) + Number(selectedPayroll.advances_amount || 0)"></span>
                        </h4>
                        
                        <div class="flex justify-between">
                            <span class="text-slate-450">{{ __('Penalties / Absence') }}</span>
                            <span class="font-mono text-slate-200" x-text="Number(selectedPayroll.deductions_amount || 0).toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-450">{{ __('Salary Advances') }}</span>
                            <span class="font-mono text-slate-200" x-text="Number(selectedPayroll.advances_amount || 0).toFixed(2)"></span>
                        </div>
                    </div>
                </div>

                <!-- Summary Net -->
                <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl flex items-center justify-between mt-4">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">{{ __('Take Home Net Salary') }}</span>
                    <div class="text-end">
                        <div class="text-lg font-mono font-extrabold text-amber-400" x-text="Number(selectedPayroll.net_salary || 0).toFixed(2)"></div>
                        <div class="text-[9px] text-slate-500 font-bold uppercase tracking-wider" x-text="selectedPayroll.payment_status === 'paid' ? `{{ __('Settled on') }} ${selectedPayroll.paid_at ? selectedPayroll.paid_at.substring(0, 10) : ''}` : '{{ __('Unpaid') }}'"></div>
                    </div>
                </div>
            </div>

            <!-- Print Actions -->
            <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
                <button type="button" @click="window.print()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-350 border border-slate-700 text-xs font-semibold">🖨️ {{ __('Print Receipt') }}</button>
                <button type="button" @click="payrollDetailsModal = false" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection
