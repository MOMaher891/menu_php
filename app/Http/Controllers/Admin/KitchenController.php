<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KitchenController extends Controller
{
    /**
     * Display the Kitchen Display System (KDS) screen.
     */
    public function index(Request $request)
    {
        $activeOrders = Order::with(['items.item', 'customer'])
            ->whereIn('status', ['pending', 'in_kitchen', 'ready'])
            ->orderBy('created_at', 'asc')
            ->get();

        $availableItems = Item::available()
            ->select('id', 'name', 'price', 'options', 'category_id')
            ->get()
            ->map(function ($it) {
                return [
                    'id' => $it->id,
                    'name' => $it->translated_name,
                    'price' => (float) $it->final_price,
                    'options' => $it->options,
                ];
            });

        $tables = Table::with('floor')
            ->orderBy('table_number', 'asc')
            ->get();

        $settings = \App\Models\Setting::pluck('value', 'key')->all();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'orders' => $activeOrders,
                'available_items' => $availableItems,
                'tables' => $tables,
            ]);
        }

        return view('admin.kitchen.index', compact('activeOrders', 'availableItems', 'tables', 'settings'));
    }

    /**
     * Update order status from kitchen display.
     */
    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,in_kitchen,ready,completed,cancelled',
        ]);

        $order->update([
            'status' => $validated['status']
        ]);

        // If order completed or cancelled and table assigned, set table status back to available
        if (in_array($validated['status'], ['completed', 'cancelled']) && $order->type === 'dine_in' && $order->table_number) {
            Table::where('table_number', $order->table_number)->update(['status' => 'available']);
        }

        // Broadcast real-time order status update
        try {
            event(new \App\Events\OrderUpdated($order, 'status_updated'));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Broadcasting failed: ' . $e->getMessage());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Order #') . $order->id . __(' status updated to ') . __($validated['status']),
                'order' => $order
            ]);
        }

        return redirect()->back()->with('success', __('Order status updated!'));
    }

    /**
     * Update order details and items from kitchen display.
     */
    public function updateOrder(Request $request, Order $order)
    {
        $validated = $request->validate([
            'type' => 'required|in:dine_in,takeaway,delivery',
            'table_number' => 'nullable|string',
            'pickup_token' => 'nullable|string',
            'special_instructions' => 'nullable|string',
            'delivery_address' => 'nullable|string',
            'delivery_fee' => 'nullable|numeric|min:0',
            'estimated_delivery_time' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.name' => 'required|string',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.size' => 'nullable|string',
            'items.*.modifiers' => 'nullable',
        ]);

        if (!empty($validated['estimated_delivery_time'])) {
            $timeVal = trim($validated['estimated_delivery_time']);
            if (is_numeric($timeVal)) {
                $validated['estimated_delivery_time'] = $timeVal . ' ' . (app()->getLocale() === 'en' ? 'mins' : 'دقيقة');
            }
        }

        DB::transaction(function () use ($validated, $order) {
            $oldType = $order->type;
            $oldTableNumber = $order->table_number;
            $newType = $validated['type'];
            $newTableNumber = $validated['table_number'] ?? null;

            // Handle table assignment changes
            if ($oldType === 'dine_in' && $oldTableNumber && ($newType !== 'dine_in' || $newTableNumber !== $oldTableNumber)) {
                Table::where('table_number', $oldTableNumber)->update(['status' => 'available']);
            }

            if ($newType === 'dine_in' && $newTableNumber && $newTableNumber !== $oldTableNumber) {
                Table::where('table_number', $newTableNumber)->update(['status' => 'busy']);
            }

            // Sync items
            $existingItemIds = [];
            $subtotal = 0;

            foreach ($validated['items'] as $itemData) {
                $itemSubtotal = (float) $itemData['price'] * (int) $itemData['quantity'];
                $subtotal += $itemSubtotal;

                $modifiers = $itemData['modifiers'] ?? [];
                if (is_string($modifiers)) {
                    $decoded = json_decode($modifiers, true);
                    $modifiers = $decoded !== null ? $decoded : [$modifiers];
                }

                if (!empty($itemData['id'])) {
                    $orderItem = OrderItem::where('id', $itemData['id'])
                        ->where('order_id', $order->id)
                        ->first();
                    if ($orderItem) {
                        $orderItem->update([
                            'quantity' => (int) $itemData['quantity'],
                            'price' => (float) $itemData['price'],
                            'size' => $itemData['size'] ?? null,
                            'modifiers' => $modifiers,
                        ]);
                        $existingItemIds[] = $orderItem->id;
                        continue;
                    }
                }

                // If new item added
                $createdItem = OrderItem::create([
                    'order_id' => $order->id,
                    'item_id' => $itemData['item_id'],
                    'name' => $itemData['name'],
                    'price' => (float) $itemData['price'],
                    'quantity' => (int) $itemData['quantity'],
                    'size' => $itemData['size'] ?? null,
                    'modifiers' => $modifiers,
                ]);
                $existingItemIds[] = $createdItem->id;
            }

            // Remove any items not in the submitted list
            OrderItem::where('order_id', $order->id)
                ->whereNotIn('id', $existingItemIds)
                ->delete();

            // Recalculate totals
            $discount = (float) ($order->discount_amount ?? 0);
            $deliveryFee = ($newType === 'delivery') 
                ? (float) ($validated['delivery_fee'] ?? ($order->delivery_fee ?? 0)) 
                : 0;

            // Recompute tax if there was tax
            $taxRate = 0;
            $oldSubtotal = (float) $order->total_amount - (float) $order->tax_amount + $discount - (float) $order->delivery_fee;
            if ($oldSubtotal > 0 && (float) $order->tax_amount > 0) {
                $taxRate = (float) $order->tax_amount / $oldSubtotal;
            }
            $tax = round($subtotal * $taxRate, 2);
            $totalAmount = max(0, $subtotal - $discount + $tax + $deliveryFee);

            $order->update([
                'type' => $newType,
                'table_number' => ($newType === 'dine_in') ? $newTableNumber : null,
                'pickup_token' => !empty($validated['pickup_token']) ? $validated['pickup_token'] : $order->pickup_token,
                'special_instructions' => $validated['special_instructions'] ?? null,
                'delivery_address' => ($newType === 'delivery') ? ($validated['delivery_address'] ?? $order->delivery_address) : null,
                'estimated_delivery_time' => ($newType === 'delivery') ? ($validated['estimated_delivery_time'] ?? $order->estimated_delivery_time) : null,
                'total_amount' => $totalAmount,
                'tax_amount' => $tax,
                'delivery_fee' => $deliveryFee,
            ]);

            $order->payments()->update(['amount' => $totalAmount]);
        });

        $order->load(['items.item', 'customer']);

        // Broadcast real-time order update event
        try {
            event(new \App\Events\OrderUpdated($order, 'order_updated'));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Broadcasting failed: ' . $e->getMessage());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Order #') . $order->id . __(' updated successfully.'),
                'order' => $order
            ]);
        }

        return redirect()->back()->with('success', __('Order updated successfully.'));
    }

    /**
     * Delete or cancel order from kitchen display.
     */
    public function destroy(Request $request, Order $order)
    {
        $permanent = $request->boolean('permanent', false);

        DB::transaction(function () use ($order, $permanent) {
            // Free table if dine-in
            if ($order->type === 'dine_in' && $order->table_number) {
                Table::where('table_number', $order->table_number)->update(['status' => 'available']);
            }

            if ($permanent) {
                $order->items()->delete();
                $order->payments()->delete();
                $order->feedbacks()->delete();
                $order->delete();
            } else {
                $order->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                ]);
                try {
                    event(new \App\Events\OrderUpdated($order, 'order_cancelled'));
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Broadcasting failed: ' . $e->getMessage());
                }
            }
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $permanent ? __('Order deleted successfully.') : __('Order cancelled successfully.')
            ]);
        }

        return redirect()->back()->with('success', __('Order cancelled/deleted successfully.'));
    }

    /**
     * Quick update delivery fee and details for an order.
     */
    public function updateDeliveryFee(Request $request, Order $order)
    {
        try {
            $validated = $request->validate([
                'delivery_fee' => 'required|numeric|min:0',
                'delivery_address' => 'nullable|string',
                'estimated_delivery_time' => 'nullable|string',
            ]);

            if (!empty($validated['estimated_delivery_time'])) {
                $timeVal = trim($validated['estimated_delivery_time']);
                if (is_numeric($timeVal)) {
                    $validated['estimated_delivery_time'] = $timeVal . ' ' . (app()->getLocale() === 'en' ? 'mins' : 'دقيقة');
                }
            }

            DB::transaction(function () use ($validated, $order) {
                $newDeliveryFee = (float) $validated['delivery_fee'];
                $oldDeliveryFee = (float) $order->delivery_fee;
                $diff = $newDeliveryFee - $oldDeliveryFee;
                $newTotal = max(0, (float) $order->total_amount + $diff);

                $updateData = [
                    'type' => 'delivery',
                    'delivery_fee' => $newDeliveryFee,
                    'total_amount' => $newTotal,
                ];

                if (array_key_exists('delivery_address', $validated)) {
                    $updateData['delivery_address'] = $validated['delivery_address'];
                }

                if (\Illuminate\Support\Facades\Schema::hasColumn('orders', 'estimated_delivery_time')) {
                    if (array_key_exists('estimated_delivery_time', $validated)) {
                        $updateData['estimated_delivery_time'] = $validated['estimated_delivery_time'];
                    }
                }

                $order->update($updateData);

                if ($order->payments()->exists()) {
                    $order->payments()->update(['amount' => $newTotal]);
                } else {
                    \App\Models\Payment::create([
                        'order_id' => $order->id,
                        'payment_method' => 'cash',
                        'amount' => $newTotal,
                        'status' => 'pending',
                    ]);
                }
            });

            $order->load(['items.item', 'customer']);

            // Broadcast real-time order update event safely
            try {
                event(new \App\Events\OrderUpdated($order, 'order_updated'));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Broadcasting delivery fee update warning: ' . $e->getMessage());
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => __('Delivery fee updated successfully.'),
                    'order' => $order
                ]);
            }

            return redirect()->back()->with('success', __('Delivery fee updated successfully.'));
        } catch (\Illuminate\Validation\ValidationException $ve) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $ve->validator->errors()->first(),
                    'errors' => $ve->errors()
                ], 422);
            }
            throw $ve;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Update delivery fee error: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'trace' => $e->getTraceAsString()
            ]);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('An error occurred while updating delivery fee: ') . $e->getMessage()
                ], 500);
            }

            return redirect()->back()->with('error', __('An error occurred: ') . $e->getMessage());
        }
    }

    /**
     * Get receipt data for kitchen printing.
     */
    public function receiptData(Order $order)
    {
        return (new OrderController)->receiptData($order);
    }
}
