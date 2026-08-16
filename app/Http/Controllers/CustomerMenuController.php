<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;

class CustomerMenuController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $categoryId = $request->query('category');

        // Fetch active categories ordered by index
        $categories = Category::active()->orderBy('order_index')->get();

        // Query available items
        $itemsQuery = Item::available()->with('offers');

        if ($categoryId) {
            $itemsQuery->where('category_id', $categoryId);
        }

        if ($search) {
            $itemsQuery->where(function ($q) use ($search) {
                $q->where('name->en', 'like', "%{$search}%")
                  ->orWhere('name->ar', 'like', "%{$search}%")
                  ->orWhere('description->en', 'like', "%{$search}%")
                  ->orWhere('description->ar', 'like', "%{$search}%");
            });
        }

        $items = $itemsQuery->get();

        if ($request->ajax() || $request->has('ajax')) {
            return view('customer.partials.items_grid', compact('items'))->render();
        }

        // Get table number from session
        $tableNumber = session('table_number');

        return view('customer.menu', compact('categories', 'items', 'tableNumber', 'categoryId', 'search'));
    }
}
