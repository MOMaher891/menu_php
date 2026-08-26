<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = Employee::with('user')->orderBy('id', 'desc')->get();
        $users = User::orderBy('name')->get();
        
        $departments = [
            'kitchen' => __('Kitchen'),
            'hall' => __('Hall'),
            'cashier' => __('Cashier'),
            'delivery' => __('Delivery'),
            'management' => __('Management'),
        ];
        
        $salaryTypes = [
            'monthly' => __('Monthly'),
            'shift' => __('Shift-based'),
            'hourly' => __('Hourly'),
        ];
        
        $statuses = [
            'active' => __('Active'),
            'on_leave' => __('On Leave'),
            'terminated' => __('Terminated'),
        ];

        // Determine next sequential PIN code
        $maxPin = Employee::max(\DB::raw('CAST(pin_code AS UNSIGNED)'));
        $nextPin = $maxPin ? ($maxPin + 1) : 1001;
        $nextPin = str_pad($nextPin, 4, '0', STR_PAD_LEFT);

        return view('admin.hr.employees.index', compact('employees', 'users', 'departments', 'salaryTypes', 'statuses', 'nextPin'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'national_id' => 'required|string|max:30',
            'department' => 'required|in:kitchen,hall,cashier,delivery,management',
            'job_title' => 'required|string|max:255',
            'pin_code' => 'required|digits:4|unique:employees,pin_code',
            'salary_type' => 'required|in:monthly,shift,hourly',
            'base_salary' => 'required|numeric|min:0',
            'delivery_commission' => 'nullable|numeric|min:0',
            'daily_working_hours' => 'nullable|integer|min:1|max:24',
            'hire_date' => 'required|date',
            'status' => 'required|in:active,on_leave,terminated',
            'user_id' => 'nullable|exists:users,id|unique:employees,user_id',
            'email' => 'nullable|email',
        ]);

        $userId = $validated['user_id'] ?? null;
        $userCreatedMsg = '';

        if (!$userId) {
            $email = $request->input('email') ?: $validated['national_id'] . '@restaurant.local';
            
            // Resolve email collisions
            $baseEmail = $email;
            $counter = 1;
            while (User::where('email', $email)->exists()) {
                $parts = explode('@', $baseEmail);
                $email = $parts[0] . $counter . '@' . ($parts[1] ?? 'restaurant.local');
                $counter++;
            }

            // Map department to user roles (allowed roles: admin, manager, cashier, kitchen, captain)
            $role = 'captain';
            if ($validated['department'] === 'kitchen') {
                $role = 'kitchen';
            } elseif ($validated['department'] === 'cashier') {
                $role = 'cashier';
            } elseif ($validated['department'] === 'management') {
                $role = 'manager';
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $email,
                'password' => \Illuminate\Support\Facades\Hash::make($validated['national_id']),
                'role' => $role,
            ]);

            $userId = $user->id;
            $validated['user_id'] = $userId;

            $userCreatedMsg = ' ' . __('Employee user account provisioned successfully (Email: :email, Password: :password).', [
                'email' => $email,
                'password' => $validated['national_id']
            ]);
        }

        Employee::create($validated);

        return redirect()->route('admin.hr.employees.index')->with(
            'success', 
            __('Employee created successfully!') . $userCreatedMsg
        );
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'national_id' => 'required|string|max:30',
            'department' => 'required|in:kitchen,hall,cashier,delivery,management',
            'job_title' => 'required|string|max:255',
            'pin_code' => ['required', 'digits:4', Rule::unique('employees', 'pin_code')->ignore($employee->id)],
            'salary_type' => 'required|in:monthly,shift,hourly',
            'base_salary' => 'required|numeric|min:0',
            'delivery_commission' => 'nullable|numeric|min:0',
            'daily_working_hours' => 'nullable|integer|min:1|max:24',
            'hire_date' => 'required|date',
            'status' => 'required|in:active,on_leave,terminated',
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('employees', 'user_id')->ignore($employee->id)],
        ]);

        $employee->update($validated);

        return redirect()->route('admin.hr.employees.index')->with('success', __('Employee updated successfully!'));
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();
        return redirect()->route('admin.hr.employees.index')->with('success', __('Employee deleted successfully!'));
    }
}
