<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'month',
        'base_salary',
        'attended_days',
        'absent_days',
        'overtime_amount',
        'bonuses_amount',
        'deductions_amount',
        'advances_amount',
        'delivery_commissions',
        'net_salary',
        'payment_status',
        'paid_at',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'attended_days' => 'integer',
        'absent_days' => 'integer',
        'overtime_amount' => 'decimal:2',
        'bonuses_amount' => 'decimal:2',
        'deductions_amount' => 'decimal:2',
        'advances_amount' => 'decimal:2',
        'delivery_commissions' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
