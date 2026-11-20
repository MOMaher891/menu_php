<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderRefund;
use App\Models\OrderCancellation;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\WasteRecord;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\Purchase;
use App\Models\Shift;
use App\Models\User;
use App\Models\InventoryAdjustment;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\FinancialReportService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ManagerReportController extends Controller
{
    public function index(Request $request)
    {
        // 1. Date Range Handling
        $filter = $request->input('date_filter', 'this_month');
        $startDate = null;
        $endDate = null;

        switch ($filter) {
            case 'today':
                $startDate = Carbon::today();
                $endDate = Carbon::tomorrow()->subSecond();
                break;
            case 'this_month':
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                break;
            case 'this_year':
                $startDate = Carbon::now()->startOfYear();
                $endDate = Carbon::now()->endOfYear();
                break;
            case 'custom':
                $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date'))->startOfDay() : Carbon::now()->startOfMonth();
                $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date'))->endOfDay() : Carbon::now()->endOfMonth();
                break;
            default:
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                break;
        }

        // 2. Sales & Payment Methods Report
        // Collections grouped by payment method (all placed orders except cancelled or refunded)
        $completedOrderIds = Order::whereNotIn('status', ['cancelled', 'refunded'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->pluck('id');

        $paymentBreakdown = Payment::whereIn('order_id', $completedOrderIds)
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->get();

        // 3. Refunds & Cancellations Log
        $refunds = OrderRefund::with(['order', 'orderItem'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->latest()
            ->get();

        $cancellations = OrderCancellation::with(['order', 'user', 'approver'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->latest()
            ->get();

        // 4. Waste & Spoilage Report
        $wastes = WasteRecord::with(['rawMaterial', 'user'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->latest()
            ->get();
        $totalWasteLoss = $wastes->sum('loss_amount');

        // 5. Shifts Cash Variance Report
        $shifts = Shift::with('user')
            ->whereBetween('opened_at', [$startDate, $endDate])
            ->latest()
            ->get();

        // 6. Supplier Ledgers Report
        $suppliers = Supplier::orderBy('name')->get();
        $supplierLedgers = [];
        foreach ($suppliers as $supplier) {
            $purchases = Purchase::where('supplier_id', $supplier->id)->get();
            
            $unpaidAmount = 0;
            $overdueAmount = 0;
            $overdueCount = 0;
            $today = Carbon::today();

            foreach ($purchases as $p) {
                if ($p->payment_status !== 'paid') {
                    $due = (float) ($p->total_amount - $p->paid_amount);
                    $unpaidAmount += $due;

                    // Aging check: if due_date is set and in the past, it is overdue
                    if ($p->due_date && $p->due_date->lt($today)) {
                        $overdueAmount += $due;
                        $overdueCount++;
                    }
                }
            }

            $supplierLedgers[] = [
                'supplier' => $supplier,
                'total_invoices' => $purchases->count(),
                'total_amount' => $purchases->sum('total_amount'),
                'total_paid' => $purchases->sum('paid_amount'),
                'debt_balance' => $supplier->balance,
                'overdue_debt' => $overdueAmount,
                'overdue_count' => $overdueCount,
            ];
        }

        // 7. Expense Breakdown Report
        $expenses = Expense::with('expenseCategory')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        // Group expenses by category
        $expenseBreakdown = [];
        foreach ($expenses as $exp) {
            $catName = $exp->expenseCategory ? $exp->expenseCategory->name : ($exp->category ?: 'General');
            if (!isset($expenseBreakdown[$catName])) {
                $expenseBreakdown[$catName] = 0;
            }
            $expenseBreakdown[$catName] += (float) $exp->amount;
        }

        $expenseCategories = ExpenseCategory::orderBy('name')->get();

        // 8. Profit & Loss Statement (P&L)
        $pl = FinancialReportService::generatePLStatement($startDate, $endDate);

        // Fetch raw materials for waste logger dropdown
        $rawMaterials = RawMaterial::orderBy('name')->get();
        
        // Fetch completed orders for refunds dropdown/select
        $completedOrdersForSelect = Order::with('items')
            ->where('status', 'completed')
            ->latest()
            ->limit(100)
            ->get();

        // Check for Export Request
        if ($request->has('export')) {
            $exportType = strtolower($request->input('export'));
            $tab = $request->input('tab', 'sales');

            $filterText = match ($filter) {
                'today' => __('Today'),
                'this_month' => __('This Month'),
                'this_year' => __('This Year'),
                'custom' => __('Custom Range') . ' (' . $startDate->format('Y-m-d') . ' ~ ' . $endDate->format('Y-m-d') . ')',
                default => __('This Month'),
            };

            $title = __('Financial Report') . ' - ' . ucfirst($tab);
            $headings = [];
            $rows = collect();

            switch ($tab) {
                case 'sales':
                    $title = __('Sales Collections Breakdown');
                    $headings = [__('Payment Method'), __('Transaction Count'), __('Total Collected')];
                    $rows = $paymentBreakdown->map(fn($item) => [
                        __($item->payment_method ?? 'Other'),
                        $item->count,
                        number_format($item->total, 2) . ' EGP'
                    ]);
                    break;

                case 'refunds_voids':
                    $title = __('Refunds & Cancellations Log');
                    $headings = [__('ID'), __('Type'), __('Order #'), __('Reason'), __('Amount'), __('By / Customer'), __('Timestamp')];
                    foreach ($refunds as $ref) {
                        $rows->push([
                            '#' . $ref->id,
                            __('Refund'),
                            '#' . ($ref->order->order_number ?? $ref->order_id),
                            $ref->reason,
                            number_format($ref->amount, 2) . ' EGP',
                            $ref->order->customer->name ?? __('Walk-in Customer'),
                            $ref->created_at->format('Y-m-d H:i')
                        ]);
                    }
                    foreach ($cancellations as $can) {
                        $rows->push([
                            '#' . $can->id,
                            __('Cancellation'),
                            '#' . ($can->order->order_number ?? $can->order_id),
                            $can->reason,
                            number_format($can->order->total_amount ?? 0, 2) . ' EGP',
                            $can->user->name ?? __('System'),
                            $can->created_at->format('Y-m-d H:i')
                        ]);
                    }
                    break;

                case 'waste':
                    $title = __('Waste & Spoilage Log');
                    $headings = [__('Timestamp'), __('Raw Material'), __('Quantity Lost'), __('Loss Amount'), __('Reason'), __('Logged By')];
                    $rows = $wastes->map(fn($w) => [
                        $w->created_at->format('Y-m-d H:i'),
                        $w->rawMaterial->name ?? 'N/A',
                        number_format($w->quantity, 2) . ' ' . ($w->rawMaterial->unit ?? ''),
                        number_format($w->loss_amount, 2) . ' EGP',
                        $w->reason,
                        $w->user->name ?? 'Admin'
                    ]);
                    break;

                case 'suppliers':
                    $title = __('Supplier Ledger & Aging');
                    $headings = [__('Supplier Name'), __('Invoices Count'), __('Total Purchased'), __('Total Paid'), __('Debt Balance'), __('Overdue Debt')];
                    $rows = collect($supplierLedgers)->map(fn($item) => [
                        $item['supplier']->name,
                        $item['total_invoices'],
                        number_format($item['total_amount'], 2) . ' EGP',
                        number_format($item['total_paid'], 2) . ' EGP',
                        number_format($item['debt_balance'], 2) . ' EGP',
                        number_format($item['overdue_debt'], 2) . ' EGP'
                    ]);
                    break;

                case 'expenses':
                    $title = __('Expenses Breakdown');
                    $headings = [__('Expense Category'), __('Total Amount')];
                    foreach ($expenseBreakdown as $catName => $amount) {
                        $rows->push([$catName, number_format($amount, 2) . ' EGP']);
                    }
                    break;

                case 'pl':
                    $title = __('Profit & Loss Statement (P&L)');
                    $headings = [__('Financial Line Item'), __('Amount')];
                    $rows = collect([
                        [__('Gross Sales Collections'), number_format($pl['gross_sales'], 2) . ' EGP'],
                        [__('Total Refunds & Voids'), '-' . number_format($pl['total_refunds'], 2) . ' EGP'],
                        [__('Net Revenue'), number_format($pl['net_revenue'], 2) . ' EGP'],
                        [__('Cost of Goods Sold (COGS)'), '-' . number_format($pl['cogs'], 2) . ' EGP'],
                        [__('Gross Profit'), number_format($pl['gross_profit'], 2) . ' EGP'],
                        [__('Total Operational Expenses'), '-' . number_format($pl['total_expenses'], 2) . ' EGP'],
                        [__('Waste & Spoilage Loss'), '-' . number_format($pl['waste_loss'], 2) . ' EGP'],
                        [__('Net Profit / Loss'), number_format($pl['net_profit'], 2) . ' EGP'],
                    ]);
                    break;

                case 'shifts':
                    $title = __('Shifts Cash Variance Log');
                    $headings = [__('Shift ID'), __('Cashier'), __('Opened At'), __('Closed At'), __('Ending Cash'), __('Cash Variance')];
                    $rows = $shifts->map(fn($s) => [
                        '#' . $s->id,
                        $s->user->name ?? 'N/A',
                        $s->opened_at ? $s->opened_at->format('Y-m-d H:i') : 'N/A',
                        $s->closed_at ? $s->closed_at->format('Y-m-d H:i') : __('Active'),
                        number_format($s->ending_cash, 2) . ' EGP',
                        number_format($s->cash_difference, 2) . ' EGP'
                    ]);
                    break;
            }

            $filename = strtolower($tab) . '_report_' . date('Y-m-d');

            if ($exportType === 'excel') {
                return \App\Services\ExportService::excel($rows, $headings, $filename . '.xlsx', $title);
            } elseif ($exportType === 'csv') {
                return \App\Services\ExportService::csv($rows, $headings, $filename . '.csv');
            } elseif ($exportType === 'pdf') {
                return \App\Services\ExportService::pdf('reports.pdf_template', [
                    'reportTitle' => $title,
                    'filterInfo' => [
                        __('Date Range') => $filterText,
                        __('Generated By') => auth()->user()->name ?? 'Admin'
                    ],
                    'headings' => $headings,
                    'rows' => $rows
                ], $filename . '.pdf');
            }
        }

        return view('admin.reports.index', compact(
            'filter',
            'startDate',
            'endDate',
            'paymentBreakdown',
            'refunds',
            'cancellations',
            'wastes',
            'totalWasteLoss',
            'shifts',
            'supplierLedgers',
            'expenseBreakdown',
            'expenseCategories',
            'pl',
            'rawMaterials',
            'completedOrdersForSelect'
        ));
    }

    /**
     * Record a Refund.
     */
    public function refundOrder(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'order_item_id' => 'nullable|exists:order_items,id',
            'quantity' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
            'payment_method' => 'required|in:Cash,Card',
        ]);

        $order = Order::with(['items', 'payments'])->find($validated['order_id']);

        if ($order->status !== 'completed' && $order->status !== 'refunded') {
            return redirect()->back()->with('error', __('Only completed orders can be refunded!'));
        }

        $refundAmount = 0;
        $orderItem = null;

        if (!empty($validated['order_item_id'])) {
            // Partial refund of a specific item
            $orderItem = OrderItem::find($validated['order_item_id']);
            
            // Check if already refunded
            $previouslyRefundedQty = OrderRefund::where('order_item_id', $orderItem->id)->sum('quantity');
            $maxRefundable = $orderItem->quantity - $previouslyRefundedQty;

            if ($validated['quantity'] > $maxRefundable) {
                return redirect()->back()->with('error', __('Requested refund quantity exceeds refundable limit: ') . $maxRefundable);
            }

            $refundAmount = ($orderItem->price) * $validated['quantity'];
        } else {
            // Full order refund (or calculate total remaining refundable amount)
            // Let's assume they want to refund the whole remaining order amount
            $alreadyRefunded = OrderRefund::where('order_id', $order->id)->sum('refund_amount');
            $refundAmount = max(0, $order->total_amount - $alreadyRefunded);
            if ($refundAmount <= 0) {
                return redirect()->back()->with('error', __('This order has already been fully refunded.'));
            }
        }

        DB::transaction(function () use ($validated, $order, $orderItem, $refundAmount) {
            // Create refund record
            OrderRefund::create([
                'order_id' => $order->id,
                'order_item_id' => $orderItem ? $orderItem->id : null,
                'quantity' => $validated['quantity'],
                'refund_amount' => $refundAmount,
                'reason' => $validated['reason'],
                'payment_method' => $validated['payment_method'],
            ]);

            // Deduct from Active Shift cashier totals if applicable
            $activeShift = Shift::where('user_id', auth()->id())
                ->where('status', 'open')
                ->first();

            if ($activeShift) {
                if ($validated['payment_method'] === 'Cash') {
                    $activeShift->decrement('cash_sales', $refundAmount);
                    $activeShift->decrement('expected_cash', $refundAmount);
                } else {
                    $activeShift->decrement('card_sales', $refundAmount);
                }
            }

            // Update order status
            // Calculate if fully refunded now
            $totalRefundedNow = OrderRefund::where('order_id', $order->id)->sum('refund_amount');
            if ($totalRefundedNow >= $order->total_amount) {
                $order->update(['status' => 'refunded']);
            }
        });

        return redirect()->back()->with('success', __('Refund recorded successfully! Amount: EGP ') . number_format($refundAmount, 2));
    }

    /**
     * Log Order / Item cancellation (void) with Manager PIN override.
     */
    public function voidOrderOrItem(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'nullable|exists:orders,id',
            'order_item_id' => 'nullable|exists:order_items,id',
            'reason' => 'required|string|max:255',
            'manager_pin' => 'required|string',
        ]);

        // 1. Verify Manager PIN
        $manager = User::whereIn('role', ['admin', 'manager'])
            ->where('manager_pin', $validated['manager_pin'])
            ->first();

        if (!$manager) {
            return redirect()->back()->with('error', __('Invalid Manager PIN / Unauthorized Override!'));
        }

        DB::transaction(function () use ($validated, $manager) {
            $orderId = $validated['order_id'] ?? null;
            $orderItemId = $validated['order_item_id'] ?? null;
            $quantity = 1;
            $itemName = 'Entire Order';

            if ($orderItemId) {
                $item = OrderItem::find($orderItemId);
                $itemName = $item->name;
                $quantity = $item->quantity;
                $orderId = $item->order_id;
                
                // Log void
                OrderCancellation::create([
                    'order_id' => $orderId,
                    'order_item_id' => $item->id,
                    'item_name' => $itemName,
                    'quantity' => $quantity,
                    'reason' => $validated['reason'],
                    'user_id' => auth()->id(),
                    'approved_by' => $manager->id,
                ]);

                // Delete item or subtract quantity
                $item->delete();
                
                // Recalculate order total
                $order = Order::find($orderId);
                $subtotal = $order->items->sum(function($i) { return $i->price * $i->quantity; });
                $taxRate = (float) Setting::get('tax_rate', 15);
                $tax = $subtotal * ($taxRate / 100);
                $order->update([
                    'tax_amount' => $tax,
                    'total_amount' => max(0, $subtotal - $order->discount_amount + $tax + $order->delivery_fee)
                ]);
            } elseif ($orderId) {
                $order = Order::with('items')->find($orderId);
                $itemName = "Order #{$order->id} (Entire)";
                
                // Log cancellation
                OrderCancellation::create([
                    'order_id' => $order->id,
                    'order_item_id' => null,
                    'item_name' => $itemName,
                    'quantity' => 1,
                    'reason' => $validated['reason'],
                    'user_id' => auth()->id(),
                    'approved_by' => $manager->id,
                ]);

                // Revert shift sales if completed
                if ($order->status === 'completed') {
                    $activeShift = Shift::where('user_id', auth()->id())
                        ->where('status', 'open')
                        ->first();
                    if ($activeShift) {
                        // Find payment method
                        $pm = Payment::where('order_id', $order->id)->first();
                        $pmMethod = $pm ? $pm->payment_method : 'cash';
                        if ($pmMethod === 'cash' || $pmMethod === 'Cash') {
                            $activeShift->decrement('cash_sales', $order->total_amount);
                            $activeShift->decrement('expected_cash', $order->total_amount);
                        } else {
                            $activeShift->decrement('card_sales', $order->total_amount);
                        }
                    }
                }

                // If dine-in, free table
                if ($order->type === 'dine_in' && $order->table_number) {
                    \App\Models\Table::where('table_number', $order->table_number)->update(['status' => 'available']);
                }

                $order->update(['status' => 'cancelled']);
            }
        });

        return redirect()->back()->with('success', __('Order/Item voided and logged successfully with Manager approval.'));
    }

    /**
     * Store a Waste/Spoilage Record.
     */
    public function storeWaste(Request $request)
    {
        $validated = $request->validate([
            'raw_material_id' => 'required|exists:raw_materials,id',
            'quantity' => 'required|numeric|gt:0',
            'reason' => 'required|in:Expired,Burned,Dropped,Preparation Waste',
            'notes' => 'nullable|string',
        ]);

        $rawMaterial = RawMaterial::find($validated['raw_material_id']);
        $lossAmount = $validated['quantity'] * $rawMaterial->cost_price;

        DB::transaction(function () use ($validated, $rawMaterial, $lossAmount) {
            // Deduct stock
            $rawMaterial->decrement('current_stock', $validated['quantity']);

            // Create Waste Record
            WasteRecord::create([
                'raw_material_id' => $rawMaterial->id,
                'quantity' => $validated['quantity'],
                'reason' => $validated['reason'],
                'loss_amount' => $lossAmount,
                'logged_by' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // Create Inventory Adjustment Log
            InventoryAdjustment::create([
                'raw_material_id' => $rawMaterial->id,
                'type' => 'waste',
                'quantity' => -$validated['quantity'],
                'reason' => "Waste logged: {$validated['reason']}. Notes: {$validated['notes']}",
                'adjusted_by' => auth()->user()->name ?? 'Manager',
            ]);
        });

        return redirect()->back()->with('success', __('Waste logged successfully! Material stock reduced and financial loss calculated.'));
    }

    /**
     * Create Custom Expense Category.
     */
    public function storeExpenseCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:expense_categories,name',
        ]);

        ExpenseCategory::create([
            'name' => $validated['name'],
            'is_predefined' => false,
        ]);

        return redirect()->back()->with('success', __('Custom Expense Category added!'));
    }

    /**
     * Delete Custom Expense Category.
     */
    public function destroyExpenseCategory(ExpenseCategory $category)
    {
        if ($category->is_predefined) {
            return redirect()->back()->with('error', __('Predefined categories cannot be deleted!'));
        }

        // Check if any expenses use it
        $inUse = Expense::where('expense_category_id', $category->id)->exists();
        if ($inUse) {
            return redirect()->back()->with('error', __('Cannot delete category in use by expenses!'));
        }

        $category->delete();
        return redirect()->back()->with('success', __('Category deleted successfully!'));
    }

    /**
     * Get Supplier Statement of Account (for AJAX modal or print).
     */
    public function supplierStatement(Supplier $supplier)
    {
        $purchases = Purchase::with(['items.rawMaterial'])
            ->where('supplier_id', $supplier->id)
            ->orderBy('purchase_date', 'desc')
            ->get();

        $today = Carbon::today();
        $agingSummary = [
            'total_invoices' => $purchases->count(),
            'total_amount' => $purchases->sum('total_amount'),
            'total_paid' => $purchases->sum('paid_amount'),
            'debt_balance' => $supplier->balance,
            'overdue_amount' => 0,
            'unpaid_amount' => 0,
        ];

        $statement = [];
        foreach ($purchases as $p) {
            $due = (float) ($p->total_amount - $p->paid_amount);
            $isOverdue = false;
            if ($p->payment_status !== 'paid') {
                $agingSummary['unpaid_amount'] += $due;
                if ($p->due_date && $p->due_date->lt($today)) {
                    $agingSummary['overdue_amount'] += $due;
                    $isOverdue = true;
                }
            }

            $statement[] = [
                'invoice_number' => $p->invoice_number,
                'purchase_date' => $p->purchase_date->format('Y-m-d'),
                'due_date' => $p->due_date ? $p->due_date->format('Y-m-d') : 'N/A',
                'total_amount' => $p->total_amount,
                'paid_amount' => $p->paid_amount,
                'balance_due' => $due,
                'status' => $p->payment_status,
                'is_overdue' => $isOverdue,
            ];
        }

        return response()->json([
            'success' => true,
            'supplier' => $supplier,
            'summary' => $agingSummary,
            'statement' => $statement,
        ]);
    }
}
