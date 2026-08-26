<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAdjustment extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'type',
        'calculation_type',
        'value',
        'total_amount',
        'date',
        'reason',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
