<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'item_id',
        'name',
        'price',
        'quantity',
        'size',
        'modifiers',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'modifiers' => 'array',
    ];

    protected $appends = ['translated_description'];

    public function getTranslatedDescriptionAttribute()
    {
        return $this->item ? $this->item->translated_description : null;
    }

    /**
     * Get the order that this item belongs to.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the catalog item reference.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
