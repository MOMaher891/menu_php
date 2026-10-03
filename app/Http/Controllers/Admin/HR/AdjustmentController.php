<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\SalaryAdvance;
use App\Models\EmployeeAdjustment;
use Illuminate\Http\Request;

class AdjustmentController extends Controller
{
    public function index()
    {
        $advances = SalaryAdvance::with('employee')->orderBy('id', 'desc')->get();
        $adjustments = EmployeeAdjustment::with('employee')->orderBy('id', 'desc')->get();
        $employees = Employee::where('status', 'active')->orderBy('name')->get();

        $advanceStatuses = [
            'pending' => __('Pending'),
            'approved' => __('Approved'),
            'deducted' => __('Deducted'),
        ];

        $adjustmentTypes = [
            'penalty' => __('Penalty'),
            'bonus' => __('Bonus'),
        ];

        $calculationTypes = [
            'fixed_amount' => __('Fixed Amount'),
            'days' => __('Days'),
            'hours' => __('Hours'),
        ];

        $salaryTypes = [
            'monthly' => __('Monthly'),
            'shift' => __('Shift-based'),
            'hourly' => __('Hourly'),
        ];

        return view('admin.hr.adjustments.index', compact('advances', 'adjustments', 'employees', 'advanceStatuses', 'adjustmentTypes', 'calculationTypes', 'salaryTypes'));
    }

    public function storeAdvance(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'amount' => 'required|numeric|min:0.01',
            'request_date' => 'required|date',
            'deduction_month' => 'required|string|regex:/^\d{4}-\d{2}$/',
            'reason' => 'nullable|string',
        ]);

        $validated['status'] = 'pending';

        SalaryAdvance::create($validated);

        return redirect()->route('admin.hr.adjustments.index')->with('success', __('Salary advance request logged successfully!'));
    }

    public function approveAdvance(SalaryAdvance $advance)
    {
        if ($advance->status === 'pending') {
            $advance->update(['status' => 'approved']);
            return redirect()->route('admin.hr.adjustments.index')->with('success', __('Salary advance approved!'));
        }
        return redirect()->route('admin.hr.adjustments.index')->with('error', __('Only pending advances can be approved.'));
    }

    public function destroyAdvance(SalaryAdvance $advance)
    {
        if ($advance->status === 'deducted') {
            return redirect()->route('admin.hr.adjustments.index')->with('error', __('Cannot delete an already deducted salary advance.'));
        }
        $advance->delete();
        return redirect()->route('admin.hr.adjustments.index')->with('success', __('Salary advance deleted successfully!'));
    }

    public function storeAdjustment(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'type' => 'required|in:penalty,bonus',
            'calculation_type' => 'required|in:fixed_amount,days,hours',
            'value' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'reason' => 'nullable|string',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        
        $totalAmount = 0;
        $baseSalary = $employee->base_salary;
        $workingHours = $employee->daily_working_hours ?: 8;

        if ($validated['calculation_type'] === 'fixed_amount') {
            $totalAmount = $validated['value'];
        } else {
            $dailyRate = 0;
            $hourlyRate = 0;

            if ($employee->salary_type === 'monthly') {
                $dailyRate = $baseSalary / 30;
                $hourlyRate = $dailyRate / $workingHours;
            } elseif ($employee->salary_type === 'shift') {
                $dailyRate = $baseSalary;
                $hourlyRate = $dailyRate / $workingHours;
            } else { // hourly
                $hourlyRate = $baseSalary;
                $dailyRate = $hourlyRate * $workingHours;
            }

            if ($validated['calculation_type'] === 'days') {
                $totalAmount = $validated['value'] * $dailyRate;
            } else { // hours
                $totalAmount = $validated['value'] * $hourlyRate;
            }
        }

        $validated['total_amount'] = $totalAmount;

        EmployeeAdjustment::create($validated);

        return redirect()->route('admin.hr.adjustments.index')->with('success', __('Adjustment registered successfully!'));
    }

    public function destroyAdjustment(EmployeeAdjustment $adjustment)
    {
        $adjustment->delete();
        return redirect()->route('admin.hr.adjustments.index')->with('success', __('Adjustment deleted successfully!'));
    }
}
