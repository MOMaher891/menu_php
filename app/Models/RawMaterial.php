<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RawMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'unit',
        'cost_price',
        'current_stock',
        'low_stock_threshold',
    ];

    protected $casts = [
        'cost_price' => 'float',
        'current_stock' => 'float',
        'low_stock_threshold' => 'float',
    ];

    public function recipes()
    {
        return $this->hasMany(Recipe::class);
    }

    public function adjustments()
    {
        return $this->hasMany(InventoryAdjustment::class);
    }

    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->current_stock <= $this->low_stock_threshold;
    }
}
