<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'supplier_id',
        'total_amount',
        'paid_amount',
        'payment_status',
        'purchase_date',
        'due_date',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'float',
        'paid_amount' => 'float',
        'purchase_date' => 'date',
        'due_date' => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
