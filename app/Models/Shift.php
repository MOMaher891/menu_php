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
}
