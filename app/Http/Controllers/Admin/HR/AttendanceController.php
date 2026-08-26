<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\WorkShift;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->input('date', date('Y-m-d'));
        $statusFilter = $request->input('status');

        $query = Attendance::with(['employee', 'workShift'])
            ->where('date', $date);

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $attendances = $query->orderBy('id', 'desc')->get();
        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $shifts = WorkShift::all();

        $statuses = [
            'present' => __('Present'),
            'absent' => __('Absent'),
            'late' => __('Late'),
            'leave' => __('Leave'),
            'rest_day' => __('Rest Day'),
        ];

        return view('admin.hr.attendance.index', compact('attendances', 'employees', 'shifts', 'date', 'statusFilter', 'statuses'));
    }

    public function manualAttendance(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'work_shift_id' => 'nullable|exists:work_shifts,id',
            'date' => 'required|date',
            'check_in' => 'nullable',
            'check_out' => 'nullable',
            'status' => 'required|in:present,absent,late,leave,rest_day',
            'notes' => 'nullable|string',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $shift = $validated['work_shift_id'] ? WorkShift::find($validated['work_shift_id']) : null;

        $lateMinutes = 0;
        $overtimeMinutes = 0;

        if ($validated['check_in'] && $shift) {
            $checkIn = Carbon::parse($validated['date'] . ' ' . $validated['check_in']);
            $shiftStart = Carbon::parse($validated['date'] . ' ' . $shift->start_time);
            
            if ($checkIn->gt($shiftStart)) {
                $diff = $checkIn->diffInMinutes($shiftStart);
                if ($diff > $shift->grace_period_minutes) {
                    $lateMinutes = $diff;
                    if ($validated['status'] === 'present') {
                        $validated['status'] = 'late';
                    }
                }
            }
        }

        if ($validated['check_in'] && $validated['check_out']) {
            $checkIn = Carbon::parse($validated['date'] . ' ' . $validated['check_in']);
            $checkOut = Carbon::parse($validated['date'] . ' ' . $validated['check_out']);
            if ($checkOut->lt($checkIn)) {
                $checkOut->addDay();
            }

            if ($shift) {
                $shiftEnd = Carbon::parse($validated['date'] . ' ' . $shift->end_time);
                $shiftStart = Carbon::parse($validated['date'] . ' ' . $shift->start_time);
                if ($shiftEnd->lt($shiftStart)) {
                    $shiftEnd->addDay();
                }

                if ($checkOut->gt($shiftEnd)) {
                    $overtimeMinutes = $checkOut->diffInMinutes($shiftEnd);
                }
            } else {
                $hoursWorked = $checkOut->diffInHours($checkIn);
                if ($hoursWorked > $employee->daily_working_hours) {
                    $overtimeMinutes = ($hoursWorked - $employee->daily_working_hours) * 60;
                }
            }
        }

        Attendance::updateOrCreate(
            [
                'employee_id' => $validated['employee_id'],
                'date' => $validated['date'],
            ],
            [
                'work_shift_id' => $validated['work_shift_id'],
                'check_in' => $validated['check_in'],
                'check_out' => $validated['check_out'],
                'late_minutes' => $lateMinutes,
                'overtime_minutes' => $overtimeMinutes,
                'status' => $validated['status'],
                'notes' => $validated['notes'],
            ]
        );

        return redirect()->route('admin.hr.attendance.index', ['date' => $validated['date']])
            ->with('success', __('Attendance registered successfully!'));
    }

    public function bulkMarkAbsent(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
        ]);

        $date = $validated['date'];
        $activeEmployees = Employee::where('status', 'active')->get();

        $count = 0;
        foreach ($activeEmployees as $emp) {
            $exists = Attendance::where('employee_id', $emp->id)->where('date', $date)->exists();
            if (!$exists) {
                Attendance::create([
                    'employee_id' => $emp->id,
                    'date' => $date,
                    'status' => 'absent',
                    'notes' => __('Bulk marked absent'),
                ]);
                $count++;
            }
        }

        return redirect()->route('admin.hr.attendance.index', ['date' => $date])
            ->with('success', __(':count employees marked as absent.', ['count' => $count]));
    }

    // Work Shift management methods
    public function storeShift(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_time' => 'required',
            'end_time' => 'required',
            'grace_period_minutes' => 'required|integer|min:0',
        ]);

        WorkShift::create($validated);

        return redirect()->route('admin.hr.attendance.index')->with('success', __('Work Shift created successfully!'));
    }

    public function updateShift(Request $request, WorkShift $shift)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_time' => 'required',
            'end_time' => 'required',
            'grace_period_minutes' => 'required|integer|min:0',
        ]);

        $shift->update($validated);

        return redirect()->route('admin.hr.attendance.index')->with('success', __('Work Shift updated successfully!'));
    }

    public function destroyShift(WorkShift $shift)
    {
        $shift->delete();
        return redirect()->route('admin.hr.attendance.index')->with('success', __('Work Shift deleted successfully!'));
    }

    // Interactive PIN Punch Clock API Endpoint
    public function punchClock(Request $request)
    {
        $validated = $request->validate([
            'pin_code' => 'required|string|size:4',
        ]);

        $employee = Employee::where('pin_code', $validated['pin_code'])
            ->where('status', 'active')
            ->first();

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => __('Invalid PIN Code or employee is inactive.')
            ], 404);
        }

        $today = Carbon::today()->toDateString();
        $now = Carbon::now();
        $timeString = $now->toTimeString();

        // Check if there is an active check-in today
        $attendance = Attendance::where('employee_id', $employee->id)
            ->where('date', $today)
            ->whereNotNull('check_in')
            ->whereNull('check_out')
            ->first();

        if ($attendance) {
            // Check out
            $checkIn = Carbon::parse($today . ' ' . $attendance->check_in);
            $checkOut = $now;

            if ($checkOut->lt($checkIn)) {
                $checkOut->addDay();
            }

            $overtimeMinutes = 0;
            $shift = $attendance->workShift;
            
            if ($shift) {
                $shiftEnd = Carbon::parse($today . ' ' . $shift->end_time);
                $shiftStart = Carbon::parse($today . ' ' . $shift->start_time);
                if ($shiftEnd->lt($shiftStart)) {
                    $shiftEnd->addDay();
                }

                if ($checkOut->gt($shiftEnd)) {
                    $overtimeMinutes = $checkOut->diffInMinutes($shiftEnd);
                }
            } else {
                $hoursWorked = $checkOut->diffInHours($checkIn);
                if ($hoursWorked > $employee->daily_working_hours) {
                    $overtimeMinutes = ($hoursWorked - $employee->daily_working_hours) * 60;
                }
            }

            $attendance->update([
                'check_out' => $timeString,
                'overtime_minutes' => $overtimeMinutes,
            ]);

            return response()->json([
                'success' => true,
                'type' => 'check_out',
                'employee' => $employee->name,
                'time' => $now->format('g:i A'),
                'message' => __(':name checked out successfully at :time.', ['name' => $employee->name, 'time' => $now->format('g:i A')])
            ]);
        } else {
            // Check in
            // Find closest shift based on current time
            $shifts = WorkShift::all();
            $assignedShift = null;
            $minDiff = null;

            foreach ($shifts as $s) {
                $startTime = Carbon::createFromTimeString($s->start_time);
                $diff = abs($now->diffInMinutes($startTime));
                if ($minDiff === null || $diff < $minDiff) {
                    $minDiff = $diff;
                    $assignedShift = $s;
                }
            }

            $lateMinutes = 0;
            $status = 'present';

            if ($assignedShift) {
                $shiftStart = Carbon::parse($today . ' ' . $assignedShift->start_time);
                if ($now->gt($shiftStart)) {
                    $diff = $now->diffInMinutes($shiftStart);
                    if ($diff > $assignedShift->grace_period_minutes) {
                        $lateMinutes = $diff;
                        $status = 'late';
                    }
                }
            }

            Attendance::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'date' => $today,
                ],
                [
                    'work_shift_id' => $assignedShift ? $assignedShift->id : null,
                    'check_in' => $timeString,
                    'late_minutes' => $lateMinutes,
                    'status' => $status,
                ]
            );

            return response()->json([
                'success' => true,
                'type' => 'check_in',
                'employee' => $employee->name,
                'time' => $now->format('g:i A'),
                'message' => __(':name checked in successfully at :time.', ['name' => $employee->name, 'time' => $now->format('g:i A')])
            ]);
        }
    }
}
