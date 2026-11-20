<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'client_uuid',
        'customer_id',
        'shift_id',
        'type',
        'status',
        'total_amount',
        'discount_amount',
        'tax_amount',
        'delivery_fee',
        'special_instructions',
        'floor_name',
        'table_number',
        'serving_captain',
        'delivery_address',
        'assigned_driver',
        'delivery_time',
        'estimated_delivery_time',
        'pickup_token',
        'pending_at',
        'in_kitchen_at',
        'ready_at',
        'completed_at',
        'cancelled_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'delivery_time' => 'datetime',
        'pending_at' => 'datetime',
        'in_kitchen_at' => 'datetime',
        'ready_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($order) {
            if (empty($order->client_uuid)) {
                $order->client_uuid = (string) Str::uuid();
            }

            // Automatically bind to active open shift if not already assigned
            if (empty($order->shift_id)) {
                $activeShift = \App\Models\Shift::where('status', 'open')->latest()->first();
                if ($activeShift) {
                    $order->shift_id = $activeShift->id;
                }
            }

            // Determine sequential order number within the active shift (or within today)
            if (empty($order->order_number)) {
                if (!empty($order->shift_id)) {
                    $maxNumber = static::where('shift_id', $order->shift_id)->max('order_number') ?? 0;
                } else {
                    $maxNumber = static::whereDate('created_at', today())->max('order_number') ?? 0;
                }
                $order->order_number = $maxNumber + 1;
            }

            $status = $order->status ?: 'pending';
            if ($status === 'pending') {
                $order->pending_at = $order->pending_at ?: now();
            } elseif ($status === 'in_kitchen') {
                $order->pending_at = $order->pending_at ?: now();
                $order->in_kitchen_at = $order->in_kitchen_at ?: now();
            } elseif ($status === 'completed') {
                $order->pending_at = $order->pending_at ?: now();
                $order->in_kitchen_at = $order->in_kitchen_at ?: now();
                $order->ready_at = $order->ready_at ?: now();
                $order->completed_at = $order->completed_at ?: now();
            }
        });

        static::updating(function ($order) {
            if ($order->isDirty('status')) {
                $newStatus = $order->status;
                if ($newStatus === 'in_kitchen' && !$order->in_kitchen_at) {
                    $order->in_kitchen_at = now();
                } elseif ($newStatus === 'ready' && !$order->ready_at) {
                    if (!$order->in_kitchen_at) {
                        $order->in_kitchen_at = now();
                    }
                    $order->ready_at = now();
                } elseif ($newStatus === 'completed' && !$order->completed_at) {
                    if (!$order->in_kitchen_at) {
                        $order->in_kitchen_at = now();
                    }
                    if (!$order->ready_at) {
                        $order->ready_at = now();
                    }
                    $order->completed_at = now();
                } elseif ($newStatus === 'cancelled' && !$order->cancelled_at) {
                    $order->cancelled_at = now();
                }
            }
        });

        static::created(function ($order) {
            if ($order->shift_id) {
                $order->shift?->recalculateTotals();
            }
        });

        static::updated(function ($order) {
            if ($order->isDirty(['status', 'total_amount', 'shift_id'])) {
                if ($order->shift_id) {
                    $order->shift?->recalculateTotals();
                }
                $origShiftId = $order->getOriginal('shift_id');
                if ($origShiftId && $origShiftId != $order->shift_id) {
                    \App\Models\Shift::find($origShiftId)?->recalculateTotals();
                }
            }
        });

        static::deleted(function ($order) {
            if ($order->shift_id) {
                $order->shift?->recalculateTotals();
            }
        });
    }

    /**
     * Get the customer that placed the order.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the shift in which the order was placed.
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * Get the items in the order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the payments for the order.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Get the feedbacks for the order.
     */
    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }
}
