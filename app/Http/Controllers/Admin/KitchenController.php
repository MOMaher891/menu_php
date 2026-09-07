<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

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

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'orders' => $activeOrders
            ]);
        }

        return view('admin.kitchen.index', compact('activeOrders'));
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

        // If order completed and table assigned, set table status back to available
        if ($validated['status'] === 'completed' && $order->type === 'dine_in' && $order->table_number) {
            \App\Models\Table::where('table_number', $order->table_number)->update(['status' => 'available']);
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
}
