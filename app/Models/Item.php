<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image',
        'is_available',
        'options',
    ];

    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'options' => 'array',
        'is_available' => 'boolean',
        'price' => 'decimal:2',
    ];

    protected $appends = ['translated_name', 'translated_description', 'final_price', 'has_discount'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }

    // Active offer accessor
    public function getActiveOfferAttribute()
    {
        $now = Carbon::now();
        return $this->offers()
            ->where('is_active', true)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->first();
    }

    // Has discount boolean accessor
    public function getHasDiscountAttribute(): bool
    {
        return !is_null($this->active_offer);
    }

    // Final price accessor (returns final selling price after active discount)
    public function getFinalPriceAttribute(): float
    {
        $offer = $this->active_offer;
        if (!$offer) {
            return (float) $this->price;
        }

        if (!is_null($offer->discounted_price)) {
            return (float) $offer->discounted_price;
        }

        if (!is_null($offer->discount_percentage)) {
            $discount = ($this->price * $offer->discount_percentage) / 100;
            return (float) ($this->price - $discount);
        }

        return (float) $this->price;
    }

    public function getTranslatedNameAttribute()
    {
        if (is_string($this->name)) {
            return $this->name;
        }
        if (is_array($this->name)) {
            $locale = app()->getLocale();
            $val = $this->name[$locale] ?? null;
            if (!empty($val)) {
                return $val;
            }
            return !empty($this->name['ar']) ? $this->name['ar'] : ($this->name['en'] ?? '');
        }
        return '';
    }

    public function getTranslatedDescriptionAttribute()
    {
        if (empty($this->description)) {
            return '';
        }
        if (is_string($this->description)) {
            return $this->description;
        }
        if (is_array($this->description)) {
            $locale = app()->getLocale();
            $val = $this->description[$locale] ?? null;
            if (!empty($val)) {
                return $val;
            }
            return !empty($this->description['ar']) ? $this->description['ar'] : ($this->description['en'] ?? '');
        }
        return '';
    }
}
