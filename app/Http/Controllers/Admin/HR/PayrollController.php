<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\SalaryAdvance;
use App\Models\EmployeeAdjustment;
use App\Models\Payroll;
use App\Models\Order;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->input('month', Carbon::now()->format('Y-m-d'));
        // Extract YYYY-MM
        $monthKey = substr($month, 0, 7);

        $payrolls = Payroll::with('employee')
            ->where('month', $monthKey)
            ->get();

        $employees = Employee::where('status', 'active')->orderBy('name')->get();

        return view('admin.hr.payroll.index', compact('payrolls', 'employees', 'month', 'monthKey'));
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required|string', // YYYY-MM-DD or YYYY-MM
        ]);

        $monthKey = substr($validated['month'], 0, 7);
        $employees = Employee::where('status', 'active')
            ->orWhere('status', 'on_leave')
            ->get();

        $startDate = Carbon::parse($monthKey . '-01')->startOfMonth();
        $endDate = Carbon::parse($monthKey . '-01')->endOfMonth();

        foreach ($employees as $employee) {
            // 1. Gather attendances in this month
            $attendances = Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
                ->get();

            $attendedDays = $attendances->whereIn('status', ['present', 'late'])->count();
            $absentDays = $attendances->where('status', 'absent')->count();

            // Calculate hours worked for hourly employees
            $totalHoursWorked = 0;
            foreach ($attendances as $att) {
                if ($att->check_in && $att->check_out && in_array($att->status, ['present', 'late'])) {
                    $in = Carbon::parse($att->date->format('Y-m-d') . ' ' . $att->check_in);
                    $out = Carbon::parse($att->date->format('Y-m-d') . ' ' . $att->check_out);
                    if ($out->lt($in)) {
                        $out->addDay();
                    }
                    $totalHoursWorked += ($out->diffInMinutes($in) / 60);
                }
            }

            // 2. Determine Rates
            $baseSalaryRate = $employee->base_salary;
            $workingHours = $employee->daily_working_hours ?: 8;

            $dailyRate = 0;
            $hourlyRate = 0;
            $earnedBaseSalary = 0;

            if ($employee->salary_type === 'monthly') {
                $dailyRate = $baseSalaryRate / 30;
                $hourlyRate = $dailyRate / $workingHours;
                $earnedBaseSalary = $baseSalaryRate; // Fixed monthly salary
            } elseif ($employee->salary_type === 'shift') {
                $dailyRate = $baseSalaryRate;
                $hourlyRate = $dailyRate / $workingHours;
                $earnedBaseSalary = $dailyRate * $attendedDays; // Paid per shift attended
            } else { // hourly
                $hourlyRate = $baseSalaryRate;
                $dailyRate = $hourlyRate * $workingHours;
                $earnedBaseSalary = $hourlyRate * $totalHoursWorked; // Paid per hour worked
            }

            // 3. Overtime Pay
            $totalOvertimeMinutes = $attendances->sum('overtime_minutes');
            $overtimeAmount = ($totalOvertimeMinutes / 60) * $hourlyRate * 1.5;

            // 4. Adjustments: Bonuses & Penalties
            $adjustments = EmployeeAdjustment::where('employee_id', $employee->id)
                ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
                ->get();

            $bonusesAmount = $adjustments->where('type', 'bonus')->sum('total_amount');
            $penaltiesAmount = $adjustments->where('type', 'penalty')->sum('total_amount');

            // 5. Absence Deductions
            $absenceDeduction = 0;
            if ($employee->salary_type === 'monthly') {
                $absenceDeduction = $absentDays * $dailyRate;
            }
            $totalDeductionsAmount = $penaltiesAmount + $absenceDeduction;

            // 6. Salary Advances
            $advances = SalaryAdvance::where('employee_id', $employee->id)
                ->where('deduction_month', $monthKey)
                ->whereIn('status', ['approved', 'deducted'])
                ->get();

            $advancesAmount = $advances->sum('amount');

            // 7. Delivery Commissions
            $deliveryCommissions = 0;
            if ($employee->department === 'delivery' && $employee->delivery_commission > 0) {
                // Count completed delivery orders assigned to this employee
                $deliveryOrdersCount = Order::where('status', 'completed')
                    ->where('type', 'delivery')
                    ->where('assigned_driver', $employee->name)
                    ->whereBetween('completed_at', [$startDate->startOfDay(), $endDate->endOfDay()])
                    ->count();

                $deliveryCommissions = $deliveryOrdersCount * $employee->delivery_commission;
            }

            // 8. Net Salary
            $netSalary = $earnedBaseSalary + $overtimeAmount + $bonusesAmount + $deliveryCommissions - ($totalDeductionsAmount + $advancesAmount);
            if ($netSalary < 0) {
                $netSalary = 0;
            }

            // Create or update payroll record
            Payroll::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'month' => $monthKey,
                ],
                [
                    'base_salary' => $earnedBaseSalary,
                    'attended_days' => $attendedDays,
                    'absent_days' => $absentDays,
                    'overtime_amount' => $overtimeAmount,
                    'bonuses_amount' => $bonusesAmount,
                    'deductions_amount' => $totalDeductionsAmount,
                    'advances_amount' => $advancesAmount,
                    'delivery_commissions' => $deliveryCommissions,
                    'net_salary' => $netSalary,
                    // If it was already paid, keep the status, otherwise unpaid
                    'payment_status' => Payroll::where('employee_id', $employee->id)->where('month', $monthKey)->value('payment_status') ?: 'unpaid',
                ]
            );
        }

        return redirect()->route('admin.hr.payroll.index', ['month' => $validated['month']])
            ->with('success', __('Payroll generated successfully for month :month.', ['month' => $monthKey]));
    }

    public function pay(Payroll $payroll)
    {
        if ($payroll->payment_status === 'paid') {
            return redirect()->route('admin.hr.payroll.index', ['month' => $payroll->month])
                ->with('error', __('Payroll is already marked as paid.'));
        }

        $payroll->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        // Transition active advances to 'deducted'
        SalaryAdvance::where('employee_id', $payroll->employee_id)
            ->where('deduction_month', $payroll->month)
            ->where('status', 'approved')
            ->update(['status' => 'deducted']);

        return redirect()->route('admin.hr.payroll.index', ['month' => $payroll->month])
            ->with('success', __('Payroll marked as paid successfully.'));
    }

    public function destroy(Payroll $payroll)
    {
        if ($payroll->payment_status === 'paid') {
            return redirect()->route('admin.hr.payroll.index', ['month' => $payroll->month])
                ->with('error', __('Cannot delete a paid payroll record.'));
        }

        $payroll->delete();

        return redirect()->route('admin.hr.payroll.index', ['month' => $payroll->month])
            ->with('success', __('Payroll record deleted successfully.'));
    }
}
