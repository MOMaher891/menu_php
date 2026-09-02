<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Display a listing of orders with filters and pagination.
     */
    public function index(Request $request)
    {
        $query = Order::with(['customer', 'items', 'payments', 'shift'])
            ->latest('id');

        // Search Filter
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('id', $search)
                    ->orWhere('pickup_token', 'like', "%{$search}%")
                    ->orWhere('client_uuid', 'like', "%{$search}%")
                    ->orWhere('table_number', 'like', "%{$search}%")
                    ->orWhere('serving_captain', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        // Type Filter
        if ($request->filled('type') && in_array($request->type, ['dine_in', 'takeaway', 'delivery'])) {
            $query->where('type', $request->type);
        }

        // Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Date Filter
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $orders = $query->paginate(20)->withQueryString();
        $settings = Setting::pluck('value', 'key')->all();

        return view('admin.orders.index', compact('orders', 'settings'));
    }

    /**
     * Display the specified order details ledger.
     */
    public function show(Order $order)
    {
        $order->load(['customer', 'items', 'payments', 'feedbacks', 'shift']);
        $settings = Setting::pluck('value', 'key')->all();

        return view('admin.orders.show', compact('order', 'settings'));
    }

    /**
     * Get JSON receipt data for quick client-side thermal printing.
     */
    public function receiptData(Order $order): JsonResponse
    {
        $order->load(['customer', 'items.item', 'payments', 'shift']);

        $subtotal = (float) $order->total_amount - (float) $order->tax_amount + (float) $order->discount_amount - (float) $order->delivery_fee;

        $items = $order->items->map(function ($item) {
            $formattedMods = [];
            if (!empty($item->modifiers)) {
                $rawMods = is_array($item->modifiers) ? $item->modifiers : (json_decode($item->modifiers, true) ?? [$item->modifiers]);
                if (is_array($rawMods)) {
                    foreach ($rawMods as $m) {
                        if (is_string($m) || is_numeric($m)) {
                            $formattedMods[] = __((string) $m);
                        } elseif (is_array($m)) {
                            $modName = $m['name'] ?? ($m['label'] ?? ($m['name_ar'] ?? ($m['name_en'] ?? '')));
                            if ($modName) $formattedMods[] = __($modName);
                        } elseif (is_object($m)) {
                            $modName = $m->name ?? ($m->label ?? '');
                            if ($modName) $formattedMods[] = __($modName);
                        }
                    }
                }
            }

            $itemName = $item->name;
            if ($item->item && !empty($item->item->translated_name)) {
                $itemName = $item->item->translated_name;
            } else {
                $itemName = __($item->name);
            }

            return [
                'name' => $itemName,
                'price' => (float) $item->price,
                'quantity' => (int) $item->quantity,
                'size' => $item->size ? __($item->size) : null,
                'modifiers' => array_values(array_filter($formattedMods)),
                'total' => (float) $item->price * (int) $item->quantity,
            ];
        });

        $rawPm = $order->payments->first() ? $order->payments->first()->payment_method : 'Cash';
        $cleanPm = strtolower(trim($rawPm));
        $displayPm = match($cleanPm) {
            'cash' => __('Cash'),
            'card', 'visa', 'mastercard', 'visa/mastercard' => __('Visa/Mastercard'),
            'paymob' => __('Paymob'),
            'fawry' => __('Fawry'),
            'vodafone cash', 'vodafone cash/e-wallets' => __('Vodafone Cash'),
            'instapay' => __('InstaPay'),
            default => __($rawPm)
        };

        $cashier = $order->serving_captain;
        if (empty($cashier) || $cashier === 'Cashier') {
            $cashier = __('Cashier');
        }

        return response()->json([
            'success' => true,
            'receipt' => [
                'id' => $order->id,
                'client_uuid' => $order->client_uuid,
                'pickup_token' => $order->pickup_token,
                'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                'type' => __($order->type),
                'status' => __($order->status),
                'table_number' => $order->table_number ? (__('Table') . ' ' . $order->table_number) : null,
                'customer_name' => $order->customer ? $order->customer->name : null,
                'customer_phone' => $order->customer ? $order->customer->phone : null,
                'delivery_address' => $order->delivery_address,
                'special_instructions' => $order->special_instructions,
                'items' => $items,
                'subtotal' => $subtotal,
                'tax' => (float) $order->tax_amount,
                'discount' => (float) $order->discount_amount,
                'delivery_fee' => (float) $order->delivery_fee,
                'total' => (float) $order->total_amount,
                'payment_method' => $displayPm,
                'cashier_name' => $cashier,
                'isOffline' => false,
            ],
        ]);
    }
}
