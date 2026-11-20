<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderRefund;
use App\Models\Expense;
use App\Models\WasteRecord;
use App\Models\Recipe;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    /**
     * Calculate P&L Income Statement for a given date range and optional shift ID.
     */
    public static function generatePLStatement(Carbon $startDate, Carbon $endDate, ?int $shiftId = null): array
    {
        // 1. Fetch orders (all placed orders unless cancelled or refunded)
        $orderQuery = Order::whereNotIn('status', ['cancelled', 'refunded'])
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($shiftId) {
            $shift = \App\Models\Shift::find($shiftId);
            if ($shift) {
                $orderQuery = Order::where('shift_id', $shiftId)
                    ->whereNotIn('status', ['cancelled', 'refunded']);
            }
        }

        $orders = $orderQuery->with('items')->get();

        // 2. Gross Sales
        $grossSales = 0;
        $totalDiscounts = 0;
        $orderIds = $orders->pluck('id');

        foreach ($orders as $order) {
            $totalDiscounts += (float) $order->discount_amount;
            foreach ($order->items as $item) {
                $grossSales += (float) ($item->price * $item->quantity);
            }
        }

        // 3. Refunds
        $refundQuery = OrderRefund::whereBetween('created_at', [$startDate, $endDate]);
        if ($shiftId && isset($start) && isset($end)) {
            $refundQuery = OrderRefund::whereBetween('created_at', [$start, $end]);
        }
        $refunds = $refundQuery->with('orderItem')->get();
        $totalRefunds = $refunds->sum('refund_amount');

        // 4. Net Sales
        $netSales = $grossSales - $totalDiscounts - $totalRefunds;

        // 5. COGS (Cost of Goods Sold)
        $cogs = 0;
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $itemCogs = self::calculateItemCOGS($item);
                $cogs += $itemCogs;
            }
        }

        // Deduct COGS for refunded items
        $refundedCogs = 0;
        foreach ($refunds as $refund) {
            if ($refund->orderItem) {
                $unitCogs = self::calculateItemUnitCOGS($refund->orderItem);
                $refundedCogs += $unitCogs * $refund->quantity;
            }
        }
        $netCogs = max(0, $cogs - $refundedCogs);

        // 6. Gross Profit
        $grossProfit = $netSales - $netCogs;

        // 7. Operational Expenses
        $expenseQuery = Expense::whereBetween('created_at', [$startDate, $endDate]);
        if ($shiftId) {
            $expenseQuery = Expense::where('shift_id', $shiftId);
        }
        $expenses = $expenseQuery->get();
        $totalExpenses = $expenses->sum('amount');

        // 8. Waste & Spoilage loss
        $wasteQuery = WasteRecord::whereBetween('created_at', [$startDate, $endDate]);
        if ($shiftId && isset($start) && isset($end)) {
            $wasteQuery = WasteRecord::whereBetween('created_at', [$start, $end]);
        }
        $wastes = $wasteQuery->get();
        $totalWasteLoss = $wastes->sum('loss_amount');

        // 9. Net Operating Profit
        $netOperatingProfit = $grossProfit - $totalExpenses - $totalWasteLoss;

        return [
            'gross_sales' => $grossSales,
            'discounts' => $totalDiscounts,
            'refunds' => $totalRefunds,
            'net_sales' => $netSales,
            'cogs' => $netCogs,
            'gross_profit' => $grossProfit,
            'expenses' => $totalExpenses,
            'waste_loss' => $totalWasteLoss,
            'net_operating_profit' => $netOperatingProfit,
            'orders_count' => $orders->count(),
            'refunds_count' => $refunds->count(),
            'wastes_count' => $wastes->count(),
        ];
    }

    /**
     * Calculate total COGS for a specific OrderItem (taking into account size and modifiers).
     */
    public static function calculateItemCOGS(OrderItem $item): float
    {
        $unitCogs = self::calculateItemUnitCOGS($item);
        return $unitCogs * $item->quantity;
    }

    /**
     * Calculate unit COGS for a specific OrderItem.
     */
    public static function calculateItemUnitCOGS(OrderItem $item): float
    {
        $unitCogs = 0;

        // 1. Base recipe cost
        $recipes = Recipe::with('rawMaterial')
            ->where('item_id', $item->item_id)
            ->get();

        foreach ($recipes as $recipe) {
            // Size check
            if ($recipe->size && !empty($item->size)) {
                if (strcasecmp($recipe->size, $item->size) !== 0) {
                    continue;
                }
            }

            if ($recipe->rawMaterial) {
                $unitCogs += (float) ($recipe->quantity * $recipe->rawMaterial->cost_price);
            }
        }

        // 2. Modifiers / Add-ons recipe cost
        if (!empty($item->modifiers) && is_array($item->modifiers)) {
            foreach ($item->modifiers as $mod) {
                $modName = is_array($mod) ? ($mod['name'] ?? null) : (is_string($mod) ? $mod : null);
                if ($modName) {
                    $modRecipes = Recipe::with('rawMaterial')
                        ->where('modifier_name', $modName)
                        ->get();

                    foreach ($modRecipes as $modRecipe) {
                        if ($modRecipe->rawMaterial) {
                            $unitCogs += (float) ($modRecipe->quantity * $modRecipe->rawMaterial->cost_price);
                        }
                    }
                }
            }
        }

        return $unitCogs;
    }
}
