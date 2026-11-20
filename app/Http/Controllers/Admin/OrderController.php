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
        $query = Order::with(['customer', 'items', 'payments', 'shift.user'])
            ->latest('id');

        // Shift Filter
        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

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

        // Check for Export Request
        if ($request->has('export')) {
            $exportType = strtolower($request->input('export'));
            $allOrders = (clone $query)->get();
            $title = __('Orders History Report');
            $headings = [__('Order #'), __('Type'), __('Customer'), __('Status'), __('Items Count'), __('Subtotal'), __('Tax'), __('Discount'), __('Total Amount'), __('Date')];

            $rows = $allOrders->map(fn($o) => [
                '#' . ($o->order_number ?? $o->id),
                __($o->type),
                $o->customer->name ?? __('Walk-in Customer'),
                __($o->status),
                $o->items->count(),
                number_format((float)$o->total_amount - (float)$o->tax_amount + (float)$o->discount_amount - (float)$o->delivery_fee, 2) . ' EGP',
                number_format($o->tax_amount, 2) . ' EGP',
                number_format($o->discount_amount, 2) . ' EGP',
                number_format($o->total_amount, 2) . ' EGP',
                $o->created_at->format('Y-m-d H:i')
            ]);

            $filename = 'orders_report_' . date('Y-m-d');

            if ($exportType === 'excel') {
                return \App\Services\ExportService::excel($rows, $headings, $filename . '.xlsx', $title);
            } elseif ($exportType === 'csv') {
                return \App\Services\ExportService::csv($rows, $headings, $filename . '.csv');
            } elseif ($exportType === 'pdf') {
                return \App\Services\ExportService::pdf('reports.pdf_template', [
                    'reportTitle' => $title,
                    'filterInfo' => [
                        __('Status Filter') => $request->filled('status') ? __($request->status) : __('All'),
                        __('Type Filter') => $request->filled('type') ? __($request->type) : __('All'),
                        __('Date Filter') => $request->filled('date') ? $request->date : __('All Time'),
                        __('Orders Count') => $allOrders->count(),
                        __('Total Revenue') => number_format($allOrders->whereNotIn('status', ['cancelled', 'refunded'])->sum('total_amount'), 2) . ' EGP',
                    ],
                    'headings' => $headings,
                    'rows' => $rows
                ], $filename . '.pdf');
            }
        }

        $orders = $query->paginate(20)->withQueryString();
        $settings = Setting::pluck('value', 'key')->all();
        $shifts = \App\Models\Shift::with('user')->latest('id')->take(40)->get();

        return view('admin.orders.index', compact('orders', 'settings', 'shifts'));
    }

    /**
     * Display the specified order details ledger.
     */
    public function show(Order $order)
    {
        $order->load(['customer', 'items', 'payments', 'feedbacks', 'shift.user']);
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
                'order_number' => $order->order_number ?: $order->id,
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

    /**
     * Update delivery fee and information for an order.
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

            \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $order) {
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

            // Broadcast real-time delivery fee update safely without failing HTTP response
            try {
                event(new \App\Events\OrderUpdated($order, 'delivery_fee_updated'));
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
}
