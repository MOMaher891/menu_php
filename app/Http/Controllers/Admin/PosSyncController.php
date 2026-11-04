<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Shift;
use App\Models\Table;
use App\Services\RecipeDeductionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PosSyncController extends Controller
{
    /**
     * Bulk sync offline queued orders from IndexedDB to the database.
     */
    public function sync(Request $request): JsonResponse
    {
        $rawOrders = $request->input('orders', $request->all());

        if (!is_array($rawOrders) || empty($rawOrders)) {
            return response()->json([
                'success' => true,
                'synced_count' => 0,
                'processed_uuids' => [],
                'message' => 'No orders provided for synchronization.',
            ]);
        }

        // If a single associative order was sent directly instead of a list
        if (isset($rawOrders['client_uuid'])) {
            $rawOrders = [$rawOrders];
        }

        $syncedCount = 0;
        $processedUuids = [];

        DB::transaction(function () use ($rawOrders, &$syncedCount, &$processedUuids) {
            foreach ($rawOrders as $orderData) {
                if (empty($orderData['client_uuid'])) {
                    continue;
                }

                $clientUuid = (string) $orderData['client_uuid'];

                // Idempotency check: if order already exists, mark as processed and skip insertion
                $existingOrder = Order::where('client_uuid', $clientUuid)->first();
                if ($existingOrder) {
                    $processedUuids[] = $clientUuid;
                    continue;
                }

                // Parse or fallback timestamps
                $orderCreatedAt = !empty($orderData['created_at'])
                    ? Carbon::parse($orderData['created_at'])
                    : now();

                // Customer resolution
                $customerId = $orderData['customer_id'] ?? null;
                if (!$customerId && !empty($orderData['customer_phone']) && !empty($orderData['customer_name'])) {
                    $customer = Customer::firstOrCreate(
                        ['phone' => $orderData['customer_phone']],
                        ['name' => $orderData['customer_name']]
                    );
                    $customerId = $customer->id;
                }

                // Subtotal calculation
                $subtotal = 0;
                $items = $orderData['items'] ?? [];
                foreach ($items as $item) {
                    $price = (float) ($item['price'] ?? 0);
                    $qty = (int) ($item['quantity'] ?? 1);
                    $subtotal += ($price * $qty);
                }

                $discount = (float) ($orderData['discount_amount'] ?? 0);
                $tax = (float) ($orderData['tax_amount'] ?? 0);
                $orderType = $orderData['type'] ?? 'dine_in';
                $deliveryFee = ($orderType === 'delivery') ? (float) ($orderData['delivery_fee'] ?? 0) : 0;
                $totalAmount = max(0, $subtotal - $discount + $tax + $deliveryFee);

                // Table / Floor resolution
                $tableNumber = null;
                $floorName = null;
                if ($orderType === 'dine_in' && !empty($orderData['table_id'])) {
                    $table = Table::with('floor')->find($orderData['table_id']);
                    if ($table) {
                        $tableNumber = $table->table_number;
                        $floorName = $table->floor ? $table->floor->name : null;
                        $table->update(['status' => 'busy']);
                    }
                }

                // Shift binding: prioritize shift_id recorded at the moment of offline sale
                $shift = null;
                if (!empty($orderData['shift_id'])) {
                    $shift = Shift::find($orderData['shift_id']);
                }
                if (!$shift) {
                    $shift = Shift::where('user_id', auth()->id())
                        ->where('status', 'open')
                        ->first();
                }

                // Create Order
                $order = new Order();
                $order->client_uuid = $clientUuid;
                $order->customer_id = $customerId;
                $order->shift_id = $shift ? $shift->id : null;
                $order->type = $orderType;
                $order->status = 'in_kitchen';
                $order->total_amount = $totalAmount;
                $order->discount_amount = $discount;
                $order->tax_amount = $tax;
                $order->delivery_fee = $deliveryFee;
                $order->delivery_address = ($orderType === 'delivery') ? ($orderData['delivery_address'] ?? null) : null;
                $order->estimated_delivery_time = ($orderType === 'delivery') ? ($orderData['estimated_delivery_time'] ?? null) : null;
                $order->floor_name = $floorName;
                $order->table_number = $tableNumber;
                $order->serving_captain = auth()->user()->name ?? 'Cashier (Sync)';
                $order->assigned_driver = $orderData['assigned_driver'] ?? null;
                $order->pickup_token = ($orderType === 'takeaway') ? 'TK-' . rand(100, 999) : null;
                $order->special_instructions = $orderData['special_instructions'] ?? null;
                $order->pending_at = $orderCreatedAt;
                $order->in_kitchen_at = $orderCreatedAt;
                $order->created_at = $orderCreatedAt;
                $order->updated_at = $orderCreatedAt;
                $order->save();

                // Insert items
                foreach ($items as $itemData) {
                    $price = (float) ($itemData['price'] ?? 0);
                    $quantity = (int) ($itemData['quantity'] ?? 1);

                    OrderItem::create([
                        'order_id' => $order->id,
                        'item_id' => $itemData['item_id'],
                        'name' => $itemData['name'],
                        'price' => $price,
                        'quantity' => $quantity,
                        'size' => $itemData['size'] ?? null,
                        'modifiers' => $itemData['modifiers'] ?? null,
                        'created_at' => $orderCreatedAt,
                        'updated_at' => $orderCreatedAt,
                    ]);
                }

                // Create payment
                $paymentMethod = $orderData['payment_method'] ?? 'Cash';
                Payment::create([
                    'order_id' => $order->id,
                    'payment_method' => $paymentMethod,
                    'amount' => $totalAmount,
                    'status' => 'completed',
                    'created_at' => $orderCreatedAt,
                    'updated_at' => $orderCreatedAt,
                ]);

                // Recipe & stock deductions
                try {
                    RecipeDeductionService::deductForOrder($order);
                } catch (\Throwable $e) {
                    Log::warning("Stock deduction warning during sync for Order #{$order->id}: " . $e->getMessage());
                }

                // Shift totals increment
                if ($shift) {
                    $isCash = in_array(strtolower($paymentMethod), ['cash', 'كاش']);
                    if ($isCash) {
                        $shift->increment('cash_sales', $totalAmount);
                        $shift->increment('expected_cash', $totalAmount);
                    } else {
                        $shift->increment('card_sales', $totalAmount);
                    }
                }

                $syncedCount++;
                $processedUuids[] = $clientUuid;
            }
        });

        return response()->json([
            'success' => true,
            'synced_count' => $syncedCount,
            'processed_uuids' => $processedUuids,
            'message' => __("Successfully synchronized :count offline order(s).", ['count' => $syncedCount]),
        ]);
    }
}
