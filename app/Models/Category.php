<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'image', 'order_index', 'is_active'];

    protected $casts = [
        'name' => 'array',
        'is_active' => 'boolean',
    ];

    protected $appends = ['translated_name'];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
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
}
