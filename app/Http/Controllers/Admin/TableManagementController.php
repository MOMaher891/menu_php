<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Floor;
use App\Models\Table;
use Illuminate\Http\Request;

class TableManagementController extends Controller
{
    public function index()
    {
        $floors = Floor::with(['tables' => function ($q) {
            $q->orderBy('table_number');
        }])->orderBy('floor_number')->get();

        $allTables = Table::with('floor')->get();
        $totalTables = $allTables->count();
        $availableTables = $allTables->where('status', 'available')->count();
        $busyTables = $allTables->where('status', 'busy')->count();
        $reservedTables = $allTables->where('status', 'reserved')->count();

        return view('admin.tables.index', compact(
            'floors',
            'allTables',
            'totalTables',
            'availableTables',
            'busyTables',
            'reservedTables'
        ));
    }

    public function storeFloor(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'floor_number' => 'required|integer|min:1',
        ]);

        Floor::create($validated);

        return redirect()->route('admin.tables.index')->with('success', __('Floor created successfully!'));
    }

    public function storeTable(Request $request)
    {
        $validated = $request->validate([
            'floor_id' => 'required|exists:floors,id',
            'table_number' => 'required|string|max:50',
            'capacity' => 'required|integer|min:1',
            'status' => 'required|in:available,busy,reserved',
        ]);

        Table::create($validated);

        return redirect()->route('admin.tables.index')->with('success', __('Table created successfully!'));
    }

    public function updateTableStatus(Request $request, Table $table)
    {
        $validated = $request->validate([
            'status' => 'required|in:available,busy,reserved',
        ]);

        $table->update(['status' => $validated['status']]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'table' => $table]);
        }

        return redirect()->route('admin.tables.index')->with('success', __('Table status updated!'));
    }

    public function destroyTable(Table $table)
    {
        $table->delete();
        return redirect()->route('admin.tables.index')->with('success', __('Table deleted!'));
    }

    public function activeCalls()
    {
        $tables = Table::with('floor')
            ->where('calling_staff', true)
            ->get();

        return response()->json([
            'success' => true,
            'tables' => $tables
        ]);
    }

    public function dismissCall(Table $table)
    {
        $table->update(['calling_staff' => false]);

        return response()->json([
            'success' => true,
            'message' => __('Service request dismissed.')
        ]);
    }
}
