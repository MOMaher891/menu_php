<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'shift_id',
        'user_id',
        'title',
        'category',
        'expense_category_id',
        'amount',
        'notes',
    ];

    protected $casts = [
        'amount' => 'float',
    ];

    protected static function booted()
    {
        static::saved(function ($expense) {
            if ($expense->shift_id) {
                $expense->shift?->recalculateTotals();
            }
        });

        static::deleted(function ($expense) {
            if ($expense->shift_id) {
                $expense->shift?->recalculateTotals();
            }
        });
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function expenseCategory()
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }
}
