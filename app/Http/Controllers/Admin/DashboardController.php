<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Offer;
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

        // Fetch a few items and offers for dashboard summary list
        $recentItems = Item::with('category')->latest()->take(5)->get();
        $recentOffers = Offer::with('item')->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'categoriesCount',
            'itemsCount',
            'activeOffersCount',
            'totalOffersCount',
            'recentItems',
            'recentOffers'
        ));
    }
}
