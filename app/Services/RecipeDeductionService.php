<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Recipe;
use App\Models\RawMaterial;
use App\Models\InventoryAdjustment;
use Illuminate\Support\Facades\Log;

class RecipeDeductionService
{
    /**
     * Deduct raw material stock based on order items recipes.
     */
    public static function deductForOrder(Order $order): void
    {
        $order->loadMissing('items');

        foreach ($order->items as $orderItem) {
            // Find base recipes for the item
            $recipes = Recipe::where('item_id', $orderItem->item_id)->get();

            foreach ($recipes as $recipe) {
                // If recipe specifies a size, check match
                if ($recipe->size && !empty($orderItem->size)) {
                    if (strcasecmp($recipe->size, $orderItem->size) !== 0) {
                        continue;
                    }
                }

                $qtyNeeded = $recipe->quantity * $orderItem->quantity;

                $rawMaterial = RawMaterial::find($recipe->raw_material_id);
                if ($rawMaterial) {
                    $rawMaterial->decrement('current_stock', $qtyNeeded);

                    InventoryAdjustment::create([
                        'raw_material_id' => $rawMaterial->id,
                        'type' => 'order_deduction',
                        'quantity' => -$qtyNeeded,
                        'reason' => "Automatic deduction for Order #{$order->id} ({$orderItem->name})",
                        'adjusted_by' => 'System / POS',
                    ]);
                }
            }

            // Deduct for modifiers if modifier recipes exist
            if (!empty($orderItem->modifiers) && is_array($orderItem->modifiers)) {
                foreach ($orderItem->modifiers as $mod) {
                    $modName = is_array($mod) ? ($mod['name'] ?? null) : null;
                    if ($modName) {
                        $modRecipes = Recipe::where('modifier_name', $modName)->get();
                        foreach ($modRecipes as $modRecipe) {
                            $qtyNeeded = $modRecipe->quantity * $orderItem->quantity;
                            $rawMaterial = RawMaterial::find($modRecipe->raw_material_id);
                            if ($rawMaterial) {
                                $rawMaterial->decrement('current_stock', $qtyNeeded);

                                InventoryAdjustment::create([
                                    'raw_material_id' => $rawMaterial->id,
                                    'type' => 'order_deduction',
                                    'quantity' => -$qtyNeeded,
                                    'reason' => "Automatic deduction for Order #{$order->id} add-on ({$modName})",
                                    'adjusted_by' => 'System / POS',
                                ]);
                            }
                        }
                    }
                }
            }
        }
    }
}
