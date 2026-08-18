<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\RawMaterial;
use App\Models\InventoryAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierPurchaseController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::withCount('purchases')->orderBy('name')->get();
        $purchases = Purchase::with(['supplier', 'items.rawMaterial'])->latest()->get();
        $rawMaterials = RawMaterial::orderBy('name')->get();

        $totalDebt = $suppliers->sum('balance');
        $totalPurchasesValue = $purchases->sum('total_amount');

        return view('admin.suppliers.index', compact(
            'suppliers',
            'purchases',
            'rawMaterials',
            'totalDebt',
            'totalPurchasesValue'
        ));
    }

    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'balance' => 'nullable|numeric',
            'notes' => 'nullable|string',
        ]);

        Supplier::create($validated);

        return redirect()->route('admin.suppliers.index')->with('success', __('Supplier created successfully!'));
    }

    public function updateSupplier(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'balance' => 'nullable|numeric',
            'notes' => 'nullable|string',
        ]);

        $supplier->update($validated);

        return redirect()->route('admin.suppliers.index')->with('success', __('Supplier updated successfully!'));
    }

    public function destroySupplier(Supplier $supplier)
    {
        $supplier->delete();
        return redirect()->route('admin.suppliers.index')->with('success', __('Supplier deleted successfully!'));
    }

    public function storePurchase(Request $request)
    {
        $validated = $request->validate([
            'invoice_number' => 'required|string|unique:purchases,invoice_number',
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'due_date' => 'nullable|date',
            'paid_amount' => 'required|numeric|min:0',
            'payment_status' => 'required|in:paid,partial,unpaid',
            'items' => 'required|array|min:1',
            'items.*.raw_material_id' => 'required|exists:raw_materials,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $totalAmount = 0;
            foreach ($validated['items'] as $itemData) {
                $totalAmount += ($itemData['quantity'] * $itemData['unit_cost']);
            }

            $purchase = Purchase::create([
                'invoice_number' => $validated['invoice_number'],
                'supplier_id' => $validated['supplier_id'],
                'total_amount' => $totalAmount,
                'paid_amount' => $validated['paid_amount'],
                'payment_status' => $validated['payment_status'],
                'purchase_date' => $validated['purchase_date'],
                'due_date' => $validated['due_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Update Supplier balance (debt) if not fully paid
            $unpaidAmount = $totalAmount - $validated['paid_amount'];
            if ($unpaidAmount > 0) {
                $supplier = Supplier::find($validated['supplier_id']);
                $supplier->increment('balance', $unpaidAmount);
            }

            foreach ($validated['items'] as $itemData) {
                $subtotal = $itemData['quantity'] * $itemData['unit_cost'];

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'raw_material_id' => $itemData['raw_material_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $itemData['unit_cost'],
                    'subtotal' => $subtotal,
                ]);

                // Update raw material stock & Weighted Average Cost
                $rawMaterial = RawMaterial::find($itemData['raw_material_id']);
                if ($rawMaterial) {
                    $oldStock = $rawMaterial->current_stock;
                    $oldCost = $rawMaterial->cost_price;
                    $newQty = $itemData['quantity'];
                    $newCost = $itemData['unit_cost'];

                    $totalQty = $oldStock + $newQty;
                    $weightedCost = $totalQty > 0 
                        ? (($oldStock * $oldCost) + ($newQty * $newCost)) / $totalQty 
                        : $newCost;

                    $rawMaterial->update([
                        'current_stock' => $totalQty,
                        'cost_price' => round($weightedCost, 2),
                    ]);

                    // Record adjustment
                    InventoryAdjustment::create([
                        'raw_material_id' => $rawMaterial->id,
                        'type' => 'manual_add',
                        'quantity' => $newQty,
                        'reason' => "Purchase Invoice #{$purchase->invoice_number}",
                        'adjusted_by' => auth()->user()->name ?? 'Admin',
                    ]);
                }
            }
        });

        return redirect()->route('admin.suppliers.index')->with('success', __('Purchase invoice recorded and stock updated!'));
    }
}
