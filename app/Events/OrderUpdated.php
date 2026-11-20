<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $order;
    public $updateType;

    /**
     * Create a new event instance.
     */
    public function __construct(Order $order, string $updateType = 'updated')
    {
        $order->loadMissing(['items', 'customer']);
        $this->order = $order;
        $this->updateType = $updateType;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new Channel('kitchen-orders'),
        ];

        if (!empty($this->order->pickup_token)) {
            $channels[] = new Channel('order.' . $this->order->pickup_token);
        }
        $channels[] = new Channel('order.' . $this->order->id);

        return $channels;
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'OrderUpdated';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'order' => $this->order,
            'status' => $this->order->status,
            'update_type' => $this->updateType,
        ];
    }
}
