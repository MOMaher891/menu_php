@extends('layouts.admin')

@section('content')
<div x-data="{ 
    employeeModal: false, 
    editEmployeeModal: false, 
    editingEmployee: {} 
}" class="space-y-6 text-sm">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 card-glass p-5 rounded-2xl border border-slate-800">
        <div>
            <h1 class="text-xl font-extrabold text-slate-100 flex items-center gap-2">
                👤 <span>{{ __('Employee Directory') }}</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('Manage restaurant staff profiles, PIN assignments, salary rates, and departments.') }}
            </p>
        </div>

        <button @click="employeeModal = true" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2">
            ✨ <span>{{ __('Add New Employee') }}</span>
        </button>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-semibold">
            🟢 {{ session('success') }}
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

    <!-- Employees Directory Table -->
    <div class="card-glass rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-start">
                <thead class="bg-slate-900/80 border-b border-slate-800 text-slate-400 uppercase text-[10px] font-bold">
                    <tr>
                        <th class="py-3 px-4 text-start">{{ __('PIN') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('Employee Name') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('Contact Info') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('Department') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('Salary Structure') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('Hire Date') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('Status') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($employees as $emp)
                        <tr class="hover:bg-slate-900/40 transition-colors">
                            <td class="p-4">
                                <span dir="ltr" class="inline-block px-2.5 py-0.5 rounded bg-slate-800 text-xs font-mono font-bold text-amber-400 border border-slate-700">
                                    {{ $emp->pin_code }}
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="text-sm font-bold text-slate-100">{{ $emp->name }}</div>
                                <div class="text-xs font-medium text-slate-400 mt-0.5">{{ $emp->job_title }}</div>
                                @if($emp->user)
                                    <div class="text-[10px] font-mono text-indigo-400 mt-0.5" dir="ltr" style="text-align: inherit;">🔗 <span class="inline-block">{{ $emp->user->email }}</span></div>
                                @endif
                            </td>
                            <td class="p-4 text-slate-400">
                                <div dir="ltr" class="inline-block font-mono text-xs">{{ $emp->phone }}</div>
                                <div dir="ltr" class="block text-[10px] font-mono text-slate-500 mt-0.5">ID: {{ $emp->national_id }}</div>
                            </td>
                            <td class="p-4">
                                @php
                                    $deptColors = [
                                        'kitchen' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
                                        'hall' => 'bg-cyan-500/10 text-cyan-400 border-cyan-500/20',
                                        'cashier' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
                                        'delivery' => 'bg-purple-500/10 text-purple-400 border-purple-500/20',
                                        'management' => 'bg-rose-500/10 text-rose-400 border-rose-500/20',
                                    ];
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $deptColors[$emp->department] ?? 'bg-slate-800 text-slate-400 border-slate-700' }}">
                                    {{ $departments[$emp->department] ?? $emp->department }}
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="text-sm font-bold text-slate-100">
                                    {{ number_format($emp->base_salary, 2) }} 
                                    <span class="text-xs font-normal text-slate-400">
                                        / {{ $salaryTypes[$emp->salary_type] ?? $emp->salary_type }}
                                    </span>
                                </div>
                                @if($emp->department === 'delivery' && $emp->delivery_commission > 0)
                                    <div class="text-xs font-medium text-indigo-400 mt-0.5">
                                        🛵 {{ __('Comm:') }} {{ number_format($emp->delivery_commission, 2) }}
                                    </div>
                                @endif
                                <div class="text-[10px] font-mono text-slate-500 mt-0.5">
                                    ⏱️ {{ $emp->daily_working_hours }} {{ __('hrs/day') }}
                                </div>
                            </td>
                            <td class="p-4 text-slate-400 font-mono text-xs">
                                <span dir="ltr" class="inline-block">{{ $emp->hire_date ? $emp->hire_date->format('Y-m-d') : '-' }}</span>
                            </td>
                            <td class="p-4">
                                @php
                                    $statusColors = [
                                        'active' => 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30',
                                        'on_leave' => 'bg-blue-500/20 text-blue-450 text-blue-400 border-blue-500/30',
                                        'terminated' => 'bg-rose-500/20 text-rose-400 border-rose-500/30',
                                    ];
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $statusColors[$emp->status] ?? 'bg-slate-800 text-slate-400 border-slate-700' }}">
                                    {{ $statuses[$emp->status] ?? $emp->status }}
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button 
                                        @click="editingEmployee = {{ json_encode($emp) }}; if(editingEmployee.hire_date) { editingEmployee.hire_date = editingEmployee.hire_date.substring(0, 10); }; editEmployeeModal = true"
                                        class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-400 font-semibold text-xs transition-all border border-slate-700"
                                    >
                                        ✏️ {{ __('Edit') }}
                                    </button>
                                    
                                    <form action="{{ route('admin.hr.employees.destroy', $emp->id) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to delete this employee?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 font-semibold text-xs transition-all border border-rose-500/30">
                                            🗑️ {{ __('Delete') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-slate-500 italic">
                                {{ __('No employees found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Employee Modal -->
    <div x-show="employeeModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div @click.outside="employeeModal = false" class="card-glass w-full max-w-xl rounded-2xl border border-slate-850 p-6 space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-1.5">
                    ✨ <span>{{ __('Add New Employee') }}</span>
                </h3>
                <button @click="employeeModal = false" class="text-slate-400 hover:text-slate-200">✕</button>
            </div>
            
            <form action="{{ route('admin.hr.employees.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Employee Name') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="e.g. John Doe">
                    </div>
                    
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Phone Number') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="phone" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="e.g. +201012345678">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('National ID / Passport') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="national_id" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="e.g. 29012345678901">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('PIN Code (4-Digits)') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="pin_code" required value="{{ $nextPin }}" maxlength="4" minlength="4" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono" placeholder="e.g. 1234">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Department') }} <span class="text-rose-500">*</span></label>
                        <select name="department" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            @foreach($departments as $slug => $label)
                                <option value="{{ $slug }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Job Title') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="job_title" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="e.g. Head Chef">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Salary Type') }} <span class="text-rose-500">*</span></label>
                        <select name="salary_type" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            @foreach($salaryTypes as $slug => $label)
                                <option value="{{ $slug }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Base Salary Amount') }} <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" name="base_salary" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="e.g. 5000">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Delivery Commission (Per Order)') }}</label>
                        <input type="number" step="0.01" name="delivery_commission" defaultValue="0" value="0" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="e.g. 15">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Daily Working Hours') }}</label>
                        <input type="number" name="daily_working_hours" value="8" min="1" max="24" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Hire Date') }} <span class="text-rose-500">*</span></label>
                        <input type="date" name="hire_date" required value="{{ date('Y-m-d') }}" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Status') }} <span class="text-rose-500">*</span></label>
                        <select name="status" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            @foreach($statuses as $slug => $label)
                                <option value="{{ $slug }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Login Email (Optional)') }}</label>
                        <input type="email" name="email" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none" placeholder="e.g. employee@restaurant.com">
                        <p class="text-[10px] text-slate-550 text-slate-500 mt-1">{{ __('If left empty, a user account will be auto-generated with fallback email using their National ID and default password (their National ID).') }}</p>
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Linked Staff Account (Optional)') }}</label>
                        <select name="user_id" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            <option value="">-- {{ __('No system account linked') }} --</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="employeeModal = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20">{{ __('Save Employee') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Employee Modal -->
    <div x-show="editEmployeeModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div @click.outside="editEmployeeModal = false" class="card-glass w-full max-w-xl rounded-2xl border border-slate-850 p-6 space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="text-base font-extrabold text-slate-100 flex items-center gap-1.5">
                    ✏️ <span>{{ __('Edit Employee Profile') }}</span>
                </h3>
                <button @click="editEmployeeModal = false" class="text-slate-400 hover:text-slate-200">✕</button>
            </div>
            
            <form :action="`{{ url('admin/hr/employees') }}/${editingEmployee.id}`" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Employee Name') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="editingEmployee.name" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>
                    
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Phone Number') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="phone" x-model="editingEmployee.phone" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('National ID / Passport') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="national_id" x-model="editingEmployee.national_id" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('PIN Code (4-Digits)') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="pin_code" x-model="editingEmployee.pin_code" required maxlength="4" minlength="4" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none font-mono">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Department') }} <span class="text-rose-500">*</span></label>
                        <select name="department" x-model="editingEmployee.department" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            @foreach($departments as $slug => $label)
                                <option value="{{ $slug }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Job Title') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="job_title" x-model="editingEmployee.job_title" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Salary Type') }} <span class="text-rose-500">*</span></label>
                        <select name="salary_type" x-model="editingEmployee.salary_type" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            @foreach($salaryTypes as $slug => $label)
                                <option value="{{ $slug }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Base Salary Amount') }} <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" name="base_salary" x-model="editingEmployee.base_salary" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Delivery Commission (Per Order)') }}</label>
                        <input type="number" step="0.01" name="delivery_commission" x-model="editingEmployee.delivery_commission" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Daily Working Hours') }}</label>
                        <input type="number" name="daily_working_hours" x-model="editingEmployee.daily_working_hours" min="1" max="24" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Hire Date') }} <span class="text-rose-500">*</span></label>
                        <input type="date" name="hire_date" x-model="editingEmployee.hire_date" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Status') }} <span class="text-rose-500">*</span></label>
                        <select name="status" x-model="editingEmployee.status" required class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            @foreach($statuses as $slug => $label)
                                <option value="{{ $slug }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <label class="text-xs font-semibold text-slate-300 block">{{ __('Linked Staff Account (Optional)') }}</label>
                        <select name="user_id" x-model="editingEmployee.user_id" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                            <option value="">-- {{ __('No system account linked') }} --</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="editEmployeeModal = false" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20">{{ __('Update Profile') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
