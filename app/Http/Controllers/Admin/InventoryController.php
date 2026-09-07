<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RawMaterial;
use App\Models\Recipe;
use App\Models\InventoryAdjustment;
use App\Models\Item;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index()
    {
        $rawMaterials = RawMaterial::orderBy('name')->get();
        $recipes = Recipe::with(['item', 'rawMaterial'])->latest()->get();
        $adjustments = InventoryAdjustment::with('rawMaterial')->latest()->limit(50)->get();
        $menuItems = Item::all()->sortBy('translated_name');

        $lowStockCount = $rawMaterials->filter(fn($m) => $m->is_low_stock)->count();
        $totalStockValue = $rawMaterials->sum(fn($m) => $m->current_stock * $m->cost_price);

        return view('admin.inventory.index', compact(
            'rawMaterials',
            'recipes',
            'adjustments',
            'menuItems',
            'lowStockCount',
            'totalStockValue'
        ));
    }

    public function storeRawMaterial(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'unit' => 'required|in:g,kg,L,ml,pcs',
            'cost_price' => 'required|numeric|min:0',
            'current_stock' => 'required|numeric|min:0',
            'low_stock_threshold' => 'required|numeric|min:0',
        ]);

        RawMaterial::create($validated);

        return redirect()->route('admin.inventory.index')->with('success', __('Raw material added successfully!'));
    }

    public function updateRawMaterial(Request $request, RawMaterial $rawMaterial)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'unit' => 'required|in:g,kg,L,ml,pcs',
            'cost_price' => 'required|numeric|min:0',
            'current_stock' => 'required|numeric|min:0',
            'low_stock_threshold' => 'required|numeric|min:0',
        ]);

        $rawMaterial->update($validated);

        return redirect()->route('admin.inventory.index')->with('success', __('Raw material updated successfully!'));
    }

    public function destroyRawMaterial(RawMaterial $rawMaterial)
    {
        $rawMaterial->delete();
        return redirect()->route('admin.inventory.index')->with('success', __('Raw material deleted successfully!'));
    }

    public function storeRecipe(Request $request)
    {
        if ($request->has('ingredients') && is_array($request->ingredients)) {
            $validated = $request->validate([
                'item_id' => 'nullable|exists:items,id',
                'size' => 'nullable|string',
                'modifier_name' => 'nullable|string',
                'ingredients' => 'required|array|min:1',
                'ingredients.*.raw_material_id' => 'required|exists:raw_materials,id',
                'ingredients.*.quantity' => 'required|numeric|gt:0',
            ]);

            $createdCount = 0;
            foreach ($validated['ingredients'] as $ing) {
                Recipe::create([
                    'item_id' => $validated['item_id'] ?? null,
                    'size' => $validated['size'] ?? null,
                    'modifier_name' => $validated['modifier_name'] ?? null,
                    'raw_material_id' => $ing['raw_material_id'],
                    'quantity' => $ing['quantity'],
                ]);
                $createdCount++;
            }

            return redirect()->route('admin.inventory.index')->with('success', __('Added :count recipe BOM rules successfully!', ['count' => $createdCount]));
        }

        $validated = $request->validate([
            'item_id' => 'nullable|exists:items,id',
            'raw_material_id' => 'required|exists:raw_materials,id',
            'quantity' => 'required|numeric|gt:0',
            'size' => 'nullable|string',
            'modifier_name' => 'nullable|string',
        ]);

        Recipe::create($validated);

        return redirect()->route('admin.inventory.index')->with('success', __('Recipe BOM rule added successfully!'));
    }

    public function destroyRecipe(Recipe $recipe)
    {
        $recipe->delete();
        return redirect()->route('admin.inventory.index')->with('success', __('Recipe BOM rule deleted!'));
    }

    public function storeAdjustment(Request $request)
    {
        $validated = $request->validate([
            'raw_material_id' => 'required|exists:raw_materials,id',
            'type' => 'required|in:waste,stocktake,loss,manual_add',
            'quantity' => 'required|numeric',
            'reason' => 'nullable|string|max:255',
        ]);

        $rawMaterial = RawMaterial::findOrFail($validated['raw_material_id']);
        
        // If type is waste or loss, quantity is deducted if provided positive
        $change = $validated['quantity'];
        if (in_array($validated['type'], ['waste', 'loss']) && $change > 0) {
            $change = -$change;
        }

        $rawMaterial->increment('current_stock', $change);

        InventoryAdjustment::create([
            'raw_material_id' => $rawMaterial->id,
            'type' => $validated['type'],
            'quantity' => $change,
            'reason' => $validated['reason'] ?? 'Manual stock adjustment',
            'adjusted_by' => auth()->user()->name ?? 'Admin',
        ]);

        return redirect()->route('admin.inventory.index')->with('success', __('Stock adjustment recorded successfully!'));
    }
}
