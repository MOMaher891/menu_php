<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'opened_at',
        'closed_at',
        'opening_float',
        'closing_cash_actual',
        'expected_cash',
        'cash_sales',
        'card_sales',
        'total_expenses',
        'variance',
        'status',
        'notes',
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'opening_float' => 'float',
        'closing_cash_actual' => 'float',
        'expected_cash' => 'float',
        'cash_sales' => 'float',
        'card_sales' => 'float',
        'total_expenses' => 'float',
        'variance' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Recalculate cash sales, card sales, expenses, and expected cash.
     * All orders placed during this shift are counted as revenue UNLESS cancelled or refunded.
     */
    public function recalculateTotals(): self
    {
        $validOrders = $this->orders()
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->with('payments')
            ->get();

        $cash = 0;
        $card = 0;

        foreach ($validOrders as $ord) {
            $payment = $ord->payments->first();
            $method = strtolower($payment->payment_method ?? 'cash');
            if (str_contains($method, 'card') || str_contains($method, 'visa') || str_contains($method, 'online') || str_contains($method, 'credit') || str_contains($method, 'pos')) {
                $card += (float) $ord->total_amount;
            } else {
                $cash += (float) $ord->total_amount;
            }
        }

        $expenses = (float) $this->expenses()->sum('amount');
        $expected = (float) $this->opening_float + $cash - $expenses;

        $updateData = [
            'cash_sales' => $cash,
            'card_sales' => $card,
            'total_expenses' => $expenses,
            'expected_cash' => $expected,
        ];

        if ($this->status === 'closed' && $this->closing_cash_actual !== null) {
            $updateData['variance'] = (float) $this->closing_cash_actual - $expected;
        }

        $this->updateQuietly($updateData);

        return $this;
    }
}
