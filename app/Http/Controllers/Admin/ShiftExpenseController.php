<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\Expense;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ShiftExpenseController extends Controller
{
    public function index()
    {
        $userShifts = Shift::with(['user', 'expenses'])->where('user_id', auth()->id())->latest()->get();
        $activeShift = Shift::with(['expenses'])->where('user_id', auth()->id())->where('status', 'open')->first();
        $allExpenses = Expense::with(['shift', 'user'])->latest()->limit(50)->get();

        return view('admin.shifts.index', compact(
            'userShifts',
            'activeShift',
            'allExpenses'
        ));
    }

    public function openShift(Request $request)
    {
        $validated = $request->validate([
            'opening_float' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $existingOpen = Shift::where('user_id', auth()->id())->where('status', 'open')->first();
        if ($existingOpen) {
            return redirect()->route('admin.shifts.index')->with('error', __('You already have an active open shift!'));
        }

        Shift::create([
            'user_id' => auth()->id(),
            'opened_at' => Carbon::now(),
            'opening_float' => $validated['opening_float'],
            'expected_cash' => $validated['opening_float'],
            'cash_sales' => 0,
            'card_sales' => 0,
            'total_expenses' => 0,
            'variance' => 0,
            'status' => 'open',
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('admin.shifts.index')->with('success', __('Shift opened successfully with float ') . number_format($validated['opening_float'], 2));
    }

    public function closeShift(Request $request, Shift $shift)
    {
        $validated = $request->validate([
            'closing_cash_actual' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $expected = $shift->opening_float + $shift->cash_sales - $shift->total_expenses;
        $variance = $validated['closing_cash_actual'] - $expected;

        $shift->update([
            'closed_at' => Carbon::now(),
            'closing_cash_actual' => $validated['closing_cash_actual'],
            'expected_cash' => $expected,
            'variance' => $variance,
            'status' => 'closed',
            'notes' => $validated['notes'] ?? $shift->notes,
        ]);

        return redirect()->route('admin.shifts.index')->with('success', __('Shift closed! Z-Report variance: ') . number_format($variance, 2));
    }

    public function storeExpense(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'amount' => 'required|numeric|gt:0',
            'notes' => 'nullable|string',
        ]);

        $activeShift = Shift::where('user_id', auth()->id())->where('status', 'open')->first();

        $expense = Expense::create([
            'shift_id' => $activeShift ? $activeShift->id : null,
            'user_id' => auth()->id(),
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($activeShift) {
            $activeShift->increment('total_expenses', $validated['amount']);
            $activeShift->decrement('expected_cash', $validated['amount']);
        }

        return redirect()->route('admin.shifts.index')->with('success', __('Petty Cash Expense recorded successfully!'));
    }
}
