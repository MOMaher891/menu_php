<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    use HasFactory;

    // Use "feedbacks" as table name since that matches the migration we created
    protected $table = 'feedbacks';

    protected $fillable = [
        'customer_id',
        'order_id',
        'rating_food_quality',
        'rating_service',
        'rating_cleanliness',
        'rating_atmosphere',
        'category',
        'comment',
        'attachments',
        'resolution_status',
    ];

    protected $casts = [
        'attachments' => 'array',
        'rating_food_quality' => 'integer',
        'rating_service' => 'integer',
        'rating_cleanliness' => 'integer',
        'rating_atmosphere' => 'integer',
    ];

    /**
     * Get the customer that submitted this feedback.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the order associated with this feedback.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
