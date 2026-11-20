<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\Payment;
use App\Models\Table;
use App\Models\Setting;
use App\Services\RecipeDeductionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerMenuController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $categoryId = $request->query('category');

        // Fetch active categories ordered by index
        $categories = Category::active()->orderBy('order_index')->get();

        // Query available items
        $itemsQuery = Item::available()->with('offers');

        if ($categoryId) {
            $itemsQuery->where('category_id', $categoryId);
        }

        if ($search) {
            $itemsQuery->where(function ($q) use ($search) {
                $q->where('name->en', 'like', "%{$search}%")
                  ->orWhere('name->ar', 'like', "%{$search}%")
                  ->orWhere('description->en', 'like', "%{$search}%")
                  ->orWhere('description->ar', 'like', "%{$search}%");
            });
        }

        $items = $itemsQuery->get();

        if ($request->ajax() || $request->has('ajax')) {
            return view('customer.partials.items_grid', compact('items'))->render();
        }

        // Get table number from session or query param
        if ($request->has('table')) {
            session(['table_number' => $request->query('table')]);
        }

        $tableNumber = session('table_number');
        $tables = Table::with('floor')->get();

        return view('customer.menu', compact('categories', 'items', 'tableNumber', 'tables', 'categoryId', 'search'));
    }

    /**
     * Handle public customer order submission from QR Menu.
     */
    public function submitOrder(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:dine_in,takeaway,delivery',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'table_number' => 'nullable|string',
            'delivery_address' => 'required_if:type,delivery|nullable|string',
            'special_instructions' => 'nullable|string',
            'payment_method' => 'required|in:cash,card,online',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.name' => 'required|string',
            'items.*.price' => 'required|numeric',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.size' => 'nullable|string',
            'items.*.modifiers' => 'nullable|array',
        ]);

        DB::transaction(function () use ($validated, &$order) {
            $subtotal = 0;
            foreach ($validated['items'] as $itemData) {
                $subtotal += ($itemData['price'] * $itemData['quantity']);
            }
            $taxRate = (float) Setting::get('tax_rate', 15);
            $tax = $subtotal * ($taxRate / 100);

            $deliveryFee = 0;
            if ($validated['type'] === 'delivery') {
                $deliveryFee = (float) Setting::get('delivery_fee', 0);
            }
            $totalAmount = $subtotal + $tax + $deliveryFee;

            $token = 'TRK-' . rand(1000, 9999);
            $floorName = null;
            $tableNum = $validated['table_number'] ?? null;

            if ($validated['type'] === 'dine_in' && !empty($tableNum)) {
                $tableObj = Table::with('floor')->where('table_number', $tableNum)->first();
                if ($tableObj) {
                    $floorName = $tableObj->floor ? $tableObj->floor->name : null;
                    $tableObj->update(['status' => 'busy']);
                }
            }

            // Find or create customer by phone
            $customer = Customer::firstOrCreate(
                ['phone' => $validated['customer_phone']],
                ['name' => $validated['customer_name']]
            );

            // If name has changed, update it
            if ($customer->name !== $validated['customer_name']) {
                $customer->update(['name' => $validated['customer_name']]);
            }

            // Automatically log in the customer to session
            session([
                'customer_id' => $customer->id,
                'customer_phone' => $customer->phone,
                'customer_name' => $customer->name,
            ]);

            $order = Order::create([
                'customer_id' => $customer->id,
                'type' => $validated['type'],
                'status' => 'pending', // Starts at pending for kitchen display
                'total_amount' => $totalAmount,
                'tax_amount' => $tax,
                'delivery_fee' => $deliveryFee,
                'special_instructions' => $validated['special_instructions'] ?? null,
                'floor_name' => $floorName,
                'table_number' => $tableNum,
                'serving_captain' => 'QR Menu Self-Order',
                'delivery_address' => $validated['delivery_address'] ?? null,
                'pickup_token' => $token,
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
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $totalAmount,
                'status' => 'pending',
            ]);

            RecipeDeductionService::deductForOrder($order);

            // Update Shift sales if active shift exists
            if ($order->shift) {
                $order->shift->recalculateTotals();
            }
        });

        // Broadcast real-time order creation event
        try {
            event(new \App\Events\OrderUpdated($order, 'order_created'));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Broadcasting failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => __('Order sent to kitchen successfully!'),
            'token' => $order->pickup_token,
            'redirect_url' => route('menu.order.status', $order->pickup_token)
        ]);
    }

    /**
     * Display live order status tracking page for customers.
     */
    public function trackOrder($token)
    {
        $order = Order::with(['items', 'payments'])
            ->where('pickup_token', $token)
            ->orWhere('id', $token)
            ->firstOrFail();

        $hasFeedback = Feedback::where('order_id', $order->id)->exists();

        return view('customer.order_status', compact('order', 'hasFeedback'));
    }

    /**
     * AJAX endpoint for live status polling.
     */
    public function getOrderStatusData($token)
    {
        $order = Order::with(['items'])
            ->where('pickup_token', $token)
            ->orWhere('id', $token)
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        $hasFeedback = Feedback::where('order_id', $order->id)->exists();

        return response()->json([
            'success' => true,
            'status' => $order->status,
            'has_feedback' => $hasFeedback,
            'order' => $order
        ]);
    }

    /**
     * Passwordless customer login via phone number.
     */
    public function loginWithPhone(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:20',
        ]);

        $customer = Customer::where('phone', $validated['phone'])->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => __('No orders found for this phone number.')
            ], 404);
        }

        session([
            'customer_id' => $customer->id,
            'customer_phone' => $customer->phone,
            'customer_name' => $customer->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => __('Welcome back!')
        ]);
    }

    /**
     * Display customer order history page.
     */
    public function myOrders(Request $request)
    {
        $customerId = session('customer_id');

        if (!$customerId) {
            return view('customer.orders', [
                'loggedIn' => false,
                'orders' => collect()
            ]);
        }

        $customer = Customer::find($customerId);
        if (!$customer) {
            session()->forget(['customer_id', 'customer_phone', 'customer_name']);
            return redirect()->route('customer.orders');
        }

        $orders = Order::where('customer_id', $customerId)
            ->with(['items'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('customer.orders', [
            'loggedIn' => true,
            'customer' => $customer,
            'orders' => $orders
        ]);
    }

    /**
     * Log out customer.
     */
    public function logoutCustomer(Request $request)
    {
        session()->forget(['customer_id', 'customer_phone', 'customer_name']);

        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('menu.index');
    }

    /**
     * Submit public customer feedback/review for an order.
     */
    public function submitFeedback(Request $request, Order $order)
    {
        $validated = $request->validate([
            'rating_food_quality' => 'required|integer|min:1|max:5',
            'rating_service' => 'required|integer|min:1|max:5',
            'rating_cleanliness' => 'required|integer|min:1|max:5',
            'rating_atmosphere' => 'required|integer|min:1|max:5',
            'category' => 'required|in:compliment,suggestion,complaint',
            'comment' => 'nullable|string',
        ]);

        // Ensure order has a customer associated
        if (!$order->customer_id) {
            return response()->json([
                'success' => false,
                'message' => 'Order is not linked to any customer.'
            ], 400);
        }

        // Check if feedback already exists for this order
        $exists = Feedback::where('order_id', $order->id)->exists();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => __('Feedback has already been submitted for this order.')
            ], 400);
        }

        $feedback = Feedback::create([
            'customer_id' => $order->customer_id,
            'order_id' => $order->id,
            'rating_food_quality' => $validated['rating_food_quality'],
            'rating_service' => $validated['rating_service'],
            'rating_cleanliness' => $validated['rating_cleanliness'],
            'rating_atmosphere' => $validated['rating_atmosphere'],
            'category' => $validated['category'],
            'comment' => $validated['comment'] ?? null,
            'resolution_status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => __('Thank you for your feedback!')
        ]);
    }

    /**
     * Set table status calling_staff to true.
     */
    public function callStaff(Request $request)
    {
        $tableNum = session('table_number') ?? $request->input('table_number');
        if (!$tableNum) {
            return response()->json(['success' => false, 'message' => __('No table associated with this session.')], 400);
        }

        $table = Table::where('table_number', $tableNum)->first();
        if (!$table) {
            return response()->json(['success' => false, 'message' => __('Table not found.')], 404);
        }

        $table->update(['calling_staff' => true]);

        return response()->json([
            'success' => true,
            'message' => __('Staff called successfully!')
        ]);
    }
}
