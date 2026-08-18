<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Offer extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_id',
        'title',
        'discount_percentage',
        'discounted_price',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'title' => 'array',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_active' => 'boolean',
        'discounted_price' => 'decimal:2',
    ];

    protected $appends = ['translated_title'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function scopeActive($query)
    {
        $now = Carbon::now();
        return $query->where('is_active', true)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now);
    }

    public function getTranslatedTitleAttribute()
    {
        if (is_string($this->title)) {
            return $this->title;
        }
        if (is_array($this->title)) {
            $locale = app()->getLocale();
            return $this->title[$locale] ?? ($this->title['ar'] ?? ($this->title['en'] ?? ''));
        }
        return '';
    }

    public function getDiscountPercentageAttribute($value)
    {
        if ($value) {
            return (int) $value;
        }

        if ($this->discounted_price && $this->item) {
            $basePrice = (float) $this->item->price;
            if ($basePrice > 0) {
                return (int) round((($basePrice - (float) $this->discounted_price) / $basePrice) * 100);
            }
        }

        return null;
    }

    public function getDiscountedPriceAttribute($value)
    {
        if (!is_null($value)) {
            return (float) $value;
        }

        if ($this->discount_percentage && $this->item) {
            $basePrice = (float) $this->item->price;
            return (float) ($basePrice - ($basePrice * (int)$this->discount_percentage / 100));
        }

        return null;
    }
}
