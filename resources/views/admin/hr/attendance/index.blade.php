@extends('layouts.admin')

@section('content')
<div x-data="{ 
    activeTab: '{{ request()->input('tab', 'attendance') }}', 
    checkInModal: false, 
    editAttendanceModal: false, 
    shiftModal: false, 
    editShiftModal: false, 
    editingAttendance: {}, 
    editingShift: {} 
}" class="space-y-6 text-sm">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 card-glass p-5 rounded-2xl border border-slate-800">
        <div>
            <h1 class="text-xl font-extrabold text-slate-100 flex items-center gap-2">
                📅 <span>{{ __('Attendance & Shifts') }}</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('Track daily punch records, log manual overrides, and define company work shifts.') }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('hr.punch_clock.view') }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-extrabold text-xs shadow-lg shadow-indigo-500/20 transition-all flex items-center gap-2">
                📟 <span>{{ __('Launch Punch Clock Kiosk') }}</span>
            </a>
            <button @click="checkInModal = true" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2">
                ✨ <span>{{ __('Log Attendance Override') }}</span>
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

    <!-- Navigation Tabs -->
    <div class="flex border-b border-slate-800 gap-4">
        <button 
            @click="activeTab = 'attendance'" 
            :class="activeTab === 'attendance' ? 'text-amber-400 border-amber-500 border-b-2 font-bold' : 'text-slate-400 hover:text-slate-200'"
            class="pb-2 text-xs font-bold transition-all px-2 focus:outline-none flex items-center gap-1.5"
        >
            📅 <span>{{ __('Daily Sheet') }}</span>
        </button>
        <button 
            @click="activeTab = 'shifts'" 
            :class="activeTab === 'shifts' ? 'text-amber-400 border-amber-500 border-b-2 font-bold' : 'text-slate-400 hover:text-slate-200'"
            class="pb-2 text-xs font-bold transition-all px-2 focus:outline-none flex items-center gap-1.5"
        >
            ⏱️ <span>{{ __('Company Shifts') }}</span>
        </button>
    </div>

    <!-- Tab 1: Daily Attendance Sheet -->
    <div x-show="activeTab === 'attendance'" class="space-y-4">
        <!-- Search and Filters -->
        <div class="card-glass p-4 rounded-2xl border border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <form action="{{ route('admin.hr.attendance.index') }}" method="GET" class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                <input type="hidden" name="tab" value="attendance">
                
                <div class="flex flex-col gap-1">
                    <label class="text-[10px] font-bold text-slate-400 uppercase">{{ __('Sheet Date') }}</label>
                    <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-[10px] font-bold text-slate-400 uppercase">{{ __('Status Filter') }}</label>
                    <select name="status" onchange="this.form.submit()" class="bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                        <option value="">{{ __('All Statuses') }}</option>
                        @foreach($statuses as $slug => $label)
                            <option value="{{ $slug }}" {{ $statusFilter === $slug ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <div>
                <form action="{{ route('admin.hr.attendance.bulk-absent') }}" method="POST" onsubmit="return confirm('{{ __('Mark all employees who have not checked in today as Absent?') }}')">
                    @csrf
                    <input type="hidden" name="date" value="{{ $date }}">
                    <button type="submit" class="w-full md:w-auto px-4 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-450 border border-rose-500/30 font-semibold text-xs transition-all flex items-center justify-center gap-1.5">
                        ❌ <span>{{ __('Bulk Mark Remaining as Absent') }}</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Daily Table -->
        <div class="card-glass rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-start">
                    <thead class="bg-slate-900/80 border-b border-slate-800 text-slate-400 uppercase text-[10px] font-bold">
                        <tr>
                            <th class="py-3 px-4 text-start">{{ __('Employee') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('Shift Assigned') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('Check In') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('Check Out') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('Late (Mins)') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('Overtime (Mins)') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('Status') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @forelse($attendances as $att)
                            <tr class="hover:bg-slate-900/40 transition-colors">
                                <td class="p-4">
                                    <div class="text-sm font-bold text-slate-100">{{ $att->employee->name ?? '-' }}</div>
                                    <div class="text-xs font-medium text-slate-400 mt-0.5">{{ $att->employee->job_title ?? '' }}</div>
                                </td>
                                <td class="p-4">
                                    @if($att->workShift)
                                        <div class="text-sm font-bold text-slate-100">{{ $att->workShift->name }}</div>
                                        <div class="text-xs font-mono text-slate-400 mt-0.5" dir="ltr" style="text-align: inherit;">
                                            <span class="inline-block">{{ \Carbon\Carbon::parse($att->workShift->start_time)->format('g:i A') }} - {{ \Carbon\Carbon::parse($att->workShift->end_time)->format('g:i A') }}</span>
                                        </div>
                                    @else
                                        <span class="text-slate-500 italic text-[11px]">{{ __('Manual Override') }}</span>
                                    @endif
                                </td>
                                <td class="p-4 font-mono font-bold text-slate-100 text-sm">
                                    <span dir="ltr" class="inline-block">{{ $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('g:i A') : '--:--' }}</span>
                                </td>
                                <td class="p-4 font-mono font-bold text-slate-100 text-sm">
                                    <span dir="ltr" class="inline-block">{{ $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('g:i A') : '--:--' }}</span>
                                </td>
                                <td class="p-4 font-mono text-sm font-bold text-slate-100">
                                    @if($att->late_minutes > 0)
                                        <span dir="ltr" class="inline-block text-amber-500">{{ $att->late_minutes }}</span>
                                    @else
                                        <span class="text-slate-500">-</span>
                                    @endif
                                </td>
                                <td class="p-4 font-mono text-sm font-bold text-slate-100">
                                    @if($att->overtime_minutes > 0)
                                        <span dir="ltr" class="inline-block text-emerald-500">+{{ $att->overtime_minutes }}</span>
                                    @else
                                        <span class="text-slate-500">-</span>
                                    @endif
                                </td>
                                <td class="p-4">
                                    @php
                                        $statusColors = [
                                            'present' => 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30',
                                            'absent' => 'bg-rose-500/20 text-rose-450 text-rose-400 border-rose-500/30',
                                            'late' => 'bg-amber-500/20 text-amber-400 border-amber-500/30',
                                            'leave' => 'bg-blue-500/20 text-blue-400 border-blue-500/30',
                                            'rest_day' => 'bg-slate-800 text-slate-400 border-slate-700',
                                        ];
                                    @endphp
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $statusColors[$att->status] ?? 'bg-slate-850 text-slate-400' }}">
                                        {{ $statuses[$att->status] ?? $att->status }}
                                    </span>
                                </td>
                                <td class="p-4 text-center">
                                    <button 
                                        @click="editingAttendance = {{ json_encode($att) }}; editingAttendance.check_in = editingAttendance.check_in ? editingAttendance.check_in.substring(0, 5) : ''; editingAttendance.check_out = editingAttendance.check_out ? editingAttendance.check_out.substring(0, 5) : ''; editAttendanceModal = true"
                                        class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-400 font-semibold text-xs border border-slate-700 transition-all mx-auto block"
                                    >
                                        ✏️ {{ __('Override') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-slate-500 italic">
                                    {{ __('No attendance records registered for this date.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tab 2: Company Shifts -->
    <div x-show="activeTab === 'shifts'" class="space-y-4" style="display: none;">
        <!-- Shifts Actions -->
        <div class="flex justify-between items-center">
            <h3 class="text-sm font-extrabold text-slate-200 flex items-center gap-1">
                ⏱️ <span>{{ __('Work Shifts List') }}</span>
            </h3>
            <button @click="shiftModal = true" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20 transition-all">
                ✨ {{ __('Add Work Shift') }}
            </button>
        </div>

        <!-- Shifts Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @forelse($shifts as $sh)
                <div class="card-glass p-5 rounded-2xl border border-slate-800 space-y-3 relative group">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                        <h4 class="font-bold text-slate-100">{{ $sh->name }}</h4>
                        <span class="px-2 py-0.5 rounded bg-slate-850 border border-slate-800 text-[10px] font-mono text-indigo-400">
                            {{ $sh->grace_period_minutes }}m {{ __('Grace') }}
                        </span>
                    </div>
                    <div class="text-xs space-y-1 font-mono text-slate-400">
                        <div class="flex justify-between">
                            <span>🌅 {{ __('Start Time') }}:</span>
                            <span class="text-slate-200 font-bold">{{ substr($sh->start_time, 0, 5) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>🌃 {{ __('End Time') }}:</span>
                            <span class="text-slate-200 font-bold">{{ substr($sh->end_time, 0, 5) }}</span>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-800">
                        <button 
                            @click="editingShift = {{ json_encode($sh) }}; editShiftModal = true"
                            class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-amber-450 border border-slate-700 text-xs font-semibold"
                        >
                            ✏️ {{ __('Edit') }}
                        </button>
                        <form action="{{ route('admin.hr.shifts.destroy', $sh->id) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to delete this shift?') }}')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2 py-1 rounded bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-xs font-semibold">
                                🗑️ {{ __('Delete') }}
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-span-3 card-glass p-8 text-center text-slate-500 italic">
                    {{ __('No shifts created yet. Create shifts to start checking staff in.') }}
                </div>
            @endforelse
        </div>
    </div>

    <!-- Manual Log / Attendance Override Modal -->
    <div x-show="checkInModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div @click.outside="checkInModal = false" class="card-glass w-full max-w-md rounded-2xl border border-slate-850 p-6 space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-1.5">
                    ✨ <span>{{ __('Log Attendance Override') }}</span>
                </h3>
                <button @click="checkInModal = false" class="text-slate-400 hover:text-slate-200">✕</button>
            </div>
            
            <form action="{{ route('admin.hr.attendance.manual') }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-3">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Select Employee') }} <span class="text-rose-500">*</span></label>
                        <select name="employee_id" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            <option value="">-- {{ __('Choose staff member') }} --</option>
                            @foreach($employees as $e)
                                <option value="{{ $e->id }}">{{ $e->name }} ({{ $e->job_title }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Select Shift') }}</label>
                        <select name="work_shift_id" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            <option value="">-- {{ __('No Shift / Manual Override') }} --</option>
                            @foreach($shifts as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Check In Time') }}</label>
                            <input type="time" name="check_in" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Check Out Time') }}</label>
                            <input type="time" name="check_out" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Date') }} <span class="text-rose-500">*</span></label>
                            <input type="date" name="date" required value="{{ $date }}" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Attendance Status') }} <span class="text-rose-500">*</span></label>
                            <select name="status" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                                @foreach($statuses as $slug => $label)
                                    <option value="{{ $slug }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Notes / Remarks') }}</label>
                        <textarea name="notes" rows="2" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="{{ __('Reason for adjustment...') }}"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="checkInModal = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20">{{ __('Submit') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit/Update Override Attendance Modal -->
    <div x-show="editAttendanceModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div @click.outside="editAttendanceModal = false" class="card-glass w-full max-w-md rounded-2xl border border-slate-850 p-6 space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-1.5">
                    ✏️ <span>{{ __('Modify Log Override') }}</span>
                </h3>
                <button @click="editAttendanceModal = false" class="text-slate-400 hover:text-slate-200">✕</button>
            </div>
            
            <form action="{{ route('admin.hr.attendance.manual') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="employee_id" x-model="editingAttendance.employee_id">
                
                <div class="space-y-3">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Employee') }}</label>
                        <div class="p-2.5 rounded-xl bg-slate-900 border border-slate-800 text-xs text-slate-400" x-text="editingAttendance.employee ? editingAttendance.employee.name : ''"></div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Select Shift') }}</label>
                        <select name="work_shift_id" x-model="editingAttendance.work_shift_id" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            <option value="">-- {{ __('No Shift / Manual Override') }} --</option>
                            @foreach($shifts as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Check In Time') }}</label>
                            <input type="time" name="check_in" x-model="editingAttendance.check_in" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Check Out Time') }}</label>
                            <input type="time" name="check_out" x-model="editingAttendance.check_out" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Date') }} <span class="text-rose-500">*</span></label>
                            <input type="date" name="date" x-model="editingAttendance.date" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Attendance Status') }} <span class="text-rose-500">*</span></label>
                            <select name="status" x-model="editingAttendance.status" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                                @foreach($statuses as $slug => $label)
                                    <option value="{{ $slug }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Notes / Remarks') }}</label>
                        <textarea name="notes" x-model="editingAttendance.notes" rows="2" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="{{ __('Reason for adjustment...') }}"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="editAttendanceModal = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20">{{ __('Apply Changes') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Work Shift Modal -->
    <div x-show="shiftModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div @click.outside="shiftModal = false" class="card-glass w-full max-w-sm rounded-2xl border border-slate-850 p-6 space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-1.5">
                    ✨ <span>{{ __('Add Work Shift') }}</span>
                </h3>
                <button @click="shiftModal = false" class="text-slate-400 hover:text-slate-200">✕</button>
            </div>
            
            <form action="{{ route('admin.hr.shifts.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-3">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Shift Name') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="e.g. Morning Shift">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Start Time') }} <span class="text-rose-500">*</span></label>
                            <input type="time" name="start_time" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('End Time') }} <span class="text-rose-500">*</span></label>
                            <input type="time" name="end_time" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Grace Period (Minutes)') }}</label>
                        <input type="number" name="grace_period_minutes" value="15" min="0" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="shiftModal = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20">{{ __('Create Shift') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit/Update Work Shift Modal -->
    <div x-show="editShiftModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div @click.outside="editShiftModal = false" class="card-glass w-full max-w-sm rounded-2xl border border-slate-850 p-6 space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-1.5">
                    ✏️ <span>{{ __('Modify Work Shift') }}</span>
                </h3>
                <button @click="editShiftModal = false" class="text-slate-400 hover:text-slate-200">✕</button>
            </div>
            
            <form :action="`{{ url('admin/hr/shifts') }}/${editingShift.id}`" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="space-y-3">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Shift Name') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="editingShift.name" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('Start Time') }} <span class="text-rose-500">*</span></label>
                            <input type="time" name="start_time" x-model="editingShift.start_time" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-300 block">{{ __('End Time') }} <span class="text-rose-500">*</span></label>
                            <input type="time" name="end_time" x-model="editingShift.end_time" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Grace Period (Minutes)') }}</label>
                        <input type="number" name="grace_period_minutes" x-model="editingShift.grace_period_minutes" min="0" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="editShiftModal = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20">{{ __('Apply Changes') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
