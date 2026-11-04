<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Customer;
use App\Models\Floor;
use App\Models\Table;
use App\Models\Shift;
use App\Models\Setting;
use App\Services\RecipeDeductionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class POSController extends Controller
{
    public function index()
    {
        $categories = Category::with(['items' => function ($q) {
            $q->where('is_available', true)->with('offers');
        }])->get();

        $allActiveItems = Item::with('offers')->where('is_available', true)->get();
        $floors = Floor::with('tables')->get();
        $customers = Customer::orderBy('name')->get();
        
        $activeShift = Shift::where('user_id', auth()->id())
            ->where('status', 'open')
            ->first();

        $settings = Setting::pluck('value', 'key')->all();

        return view('admin.pos.index', compact(
            'categories',
            'allActiveItems',
            'floors',
            'customers',
            'activeShift',
            'settings'
        ));
    }

    public function submitOrder(Request $request)
    {
        $validated = $request->validate([
            'client_uuid' => 'nullable|uuid',
            'type' => 'required|in:dine_in,takeaway,delivery',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_phone' => 'nullable|string',
            'customer_name' => 'nullable|string',
            'table_id' => 'nullable|exists:tables,id',
            'delivery_address' => 'nullable|string',
            'delivery_fee' => 'nullable|numeric|min:0',
            'estimated_delivery_time' => 'nullable|string|max:191',
            'assigned_driver' => 'nullable|string',
            'special_instructions' => 'nullable|string',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card,wallet,Cash,Visa/Mastercard,Paymob,Fawry,Vodafone Cash/E-Wallets,InstaPay',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.name' => 'required|string',
            'items.*.price' => 'required|numeric',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.size' => 'nullable|string',
            'items.*.modifiers' => 'nullable|array',
        ]);

        $createdCustomer = null;

        DB::transaction(function () use ($validated, $request, &$order, &$createdCustomer) {
            $customerId = $validated['customer_id'] ?? null;
            
            if (!$customerId && !empty($validated['customer_phone']) && !empty($validated['customer_name'])) {
                $customer = Customer::firstOrCreate(
                    ['phone' => $validated['customer_phone']],
                    ['name' => $validated['customer_name']]
                );
                $customerId = $customer->id;
                $createdCustomer = $customer;
            }

            $subtotal = 0;
            foreach ($validated['items'] as $itemData) {
                $subtotal += ($itemData['price'] * $itemData['quantity']);
            }

            $discount = $validated['discount_amount'] ?? 0;
            $tax = $validated['tax_amount'] ?? 0;
            $deliveryFee = ($validated['type'] === 'delivery') ? ($validated['delivery_fee'] ?? 0) : 0;
            $totalAmount = max(0, $subtotal - $discount + $tax + $deliveryFee);

            $tableNumber = null;
            $floorName = null;
            if ($validated['type'] === 'dine_in' && !empty($validated['table_id'])) {
                $table = Table::with('floor')->find($validated['table_id']);
                if ($table) {
                    $tableNumber = $table->table_number;
                    $floorName = $table->floor ? $table->floor->name : null;
                    $table->update(['status' => 'busy']);
                }
            }

            $activeShift = Shift::where('user_id', auth()->id())
                ->where('status', 'open')
                ->first();

            $order = Order::create([
                'client_uuid' => $validated['client_uuid'] ?? null,
                'customer_id' => $customerId,
                'shift_id' => $activeShift ? $activeShift->id : null,
                'type' => $validated['type'],
                'status' => 'in_kitchen',
                'total_amount' => $totalAmount,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'delivery_fee' => $deliveryFee,
                'delivery_address' => ($validated['type'] === 'delivery') ? ($validated['delivery_address'] ?? null) : null,
                'estimated_delivery_time' => ($validated['type'] === 'delivery') ? ($validated['estimated_delivery_time'] ?? null) : null,
                'floor_name' => $floorName,
                'table_number' => $tableNumber,
                'serving_captain' => auth()->user()->name ?? 'Cashier',
                'assigned_driver' => $validated['assigned_driver'] ?? null,
                'pickup_token' => ($validated['type'] === 'takeaway') ? 'TK-' . rand(100, 999) : null,
                'special_instructions' => $validated['special_instructions'] ?? null,
            ]);

            foreach ($validated['items'] as $itemData) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'item_id' => $itemData['item_id'],
                    'name' => $itemData['name'],
                    'price' => $itemData['price'],
                    'quantity' => $itemData['quantity'],
                    'size' => $itemData['size'] ?? null,
                    'modifiers' => $itemData['modifiers'] ?? null,
                    'total' => $itemData['price'] * $itemData['quantity'],
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $totalAmount,
                'status' => 'completed',
            ]);

            // Trigger automatic stock deduction for ingredients
            RecipeDeductionService::deductForOrder($order);

            // Update Shift sales if active shift exists
            $activeShift = Shift::where('user_id', auth()->id())
                ->where('status', 'open')
                ->first();

            if ($activeShift) {
                if ($validated['payment_method'] === 'cash' || $validated['payment_method'] === 'Cash') {
                    $activeShift->increment('cash_sales', $totalAmount);
                    $activeShift->increment('expected_cash', $totalAmount);
                } else {
                    $activeShift->increment('card_sales', $totalAmount);
                }
            }
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Order #') . $order->id . __(' completed successfully!'),
                'order' => $order,
                'customer' => $createdCustomer
            ]);
        }

        return redirect()->route('admin.pos.index')->with('success', __('Order #') . $order->id . __(' created successfully!'));
    }
}
