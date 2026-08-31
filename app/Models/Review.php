<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'table_id',
        'rating',
        'customer_name',
        'customer_phone',
        'reason_tags',
        'feedback',
        'is_redirected_to_google',
        'ip_address',
        'user_agent',
        'visited_at',
    ];

    protected $casts = [
        'rating' => 'integer',
        'reason_tags' => 'array',
        'is_redirected_to_google' => 'boolean',
        'visited_at' => 'datetime',
    ];

    /**
     * Get the dining table associated with this review.
     */
    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class);
    }
}
