<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Table;
use App\Models\Setting;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Get real-time notification feed including new orders (Customer + POS) and table calls.
     */
    public function feed(Request $request)
    {
        $currency = Setting::where('key', 'currency')->value('value') ?? __('EGP');

        // Active orders that need kitchen/cashier attention (pending, in_kitchen, ready)
        $orders = Order::with(['customer', 'items'])
            ->whereIn('status', ['pending', 'in_kitchen', 'ready'])
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(function ($order) use ($currency) {
                $isCustomer = ($order->serving_captain === 'QR Menu Self-Order');

                if ($isCustomer) {
                    $sourceLabel = __('Customer Order (QR / Online)');
                    $sourceBadge = 'customer';
                } else {
                    $captain = $order->serving_captain ?: __('Cashier');
                    $sourceLabel = __('POS Cashier (:name)', ['name' => $captain]);
                    $sourceBadge = 'pos';
                }

                $contextDetail = '';
                if ($order->type === 'dine_in') {
                    $table = $order->table_number ? ('#' . $order->table_number) : '';
                    $floor = $order->floor_name ? (' - ' . $order->floor_name) : '';
                    $contextDetail = __('Table') . ' ' . $table . $floor;
                } elseif ($order->type === 'takeaway') {
                    $token = $order->pickup_token ?: ('#' . $order->id);
                    $contextDetail = __('Pickup Token') . ': ' . $token;
                } elseif ($order->type === 'delivery') {
                    $contextDetail = $order->delivery_address ?: __('Home Delivery');
                }

                return [
                    'id' => $order->id,
                    'order_number' => '#' . $order->id,
                    'source' => $sourceBadge,
                    'source_label' => $sourceLabel,
                    'context_detail' => $contextDetail,
                    'type' => $order->type,
                    'type_label' => $order->type === 'dine_in' ? __('Dine-in') : ($order->type === 'takeaway' ? __('Takeaway') : __('Delivery')),
                    'status' => $order->status,
                    'status_label' => $this->getStatusLabel($order->status),
                    'total_amount' => number_format((float) $order->total_amount, 2),
                    'currency' => $currency,
                    'items_count' => $order->items ? $order->items->count() : 0,
                    'customer_name' => $order->customer?->name ?? __('Guest'),
                    'created_time' => $order->created_at ? $order->created_at->format('h:i A') : '',
                    'time_ago' => $order->created_at ? $order->created_at->diffForHumans() : '',
                    'timestamp' => $order->created_at ? $order->created_at->timestamp : 0,
                ];
            });

        // Active table assistance requests
        $tableCalls = Table::with('floor')
            ->where('calling_staff', true)
            ->get()
            ->map(function ($table) {
                return [
                    'id' => $table->id,
                    'table_number' => $table->table_number,
                    'floor_name' => $table->floor?->name ?? __('Main Floor'),
                    'time_ago' => $table->updated_at ? $table->updated_at->diffForHumans() : '',
                ];
            });

        return response()->json([
            'success' => true,
            'orders' => $orders,
            'table_calls' => $tableCalls,
            'latest_order_id' => $orders->first()['id'] ?? 0,
            'server_timestamp' => now()->timestamp,
        ]);
    }

    private function getStatusLabel($status): string
    {
        return match ($status) {
            'pending' => __('New Order'),
            'in_kitchen' => __('In Kitchen'),
            'ready' => __('Ready'),
            'completed' => __('Completed'),
            'cancelled' => __('Cancelled'),
            default => (string) $status,
        };
    }
}
