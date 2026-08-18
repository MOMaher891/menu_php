<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Offer;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\Table;
use App\Models\Shift;
use App\Models\Customer;
use App\Models\Order;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $categoriesCount = Category::count();
        $itemsCount = Item::count();
        
        $now = Carbon::now();
        $activeOffersCount = Offer::where('is_active', true)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->count();
        
        $totalOffersCount = Offer::count();

        // ERP Module Stats
        $rawMaterialsCount = RawMaterial::count();
        $lowStockCount = RawMaterial::all()->filter(fn($m) => $m->is_low_stock)->count();
        $suppliersCount = Supplier::count();
        $tablesCount = Table::count();
        $busyTablesCount = Table::where('status', 'busy')->count();
        $activeShift = Shift::where('status', 'open')->latest()->first();
        $customersCount = Customer::count();
        $totalOrdersCount = Order::count();

        // Fetch a few items and offers for dashboard summary list
        $recentItems = Item::with('category')->latest()->take(5)->get();
        $recentOffers = Offer::with('item')->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'categoriesCount',
            'itemsCount',
            'activeOffersCount',
            'totalOffersCount',
            'rawMaterialsCount',
            'lowStockCount',
            'suppliersCount',
            'tablesCount',
            'busyTablesCount',
            'activeShift',
            'customersCount',
            'totalOrdersCount',
            'recentItems',
            'recentOffers'
        ));
    }
}
