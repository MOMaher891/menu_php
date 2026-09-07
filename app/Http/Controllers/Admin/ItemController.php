<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ItemController extends Controller
{
    public function index()
    {
        $items = Item::with('category')->latest()->get();
        return view('admin.items.index', compact('items'));
    }

    public function create()
    {
        $categories = Category::orderBy('order_index')->get();
        return view('admin.items.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name.ar' => 'required|string|max:255',
            'name.en' => 'nullable|string|max:255',
            'description.ar' => 'nullable|string',
            'description.en' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_available' => 'sometimes|boolean',
        ]);

        $data = $request->only(['category_id', 'name', 'description', 'price']);
        $data['is_available'] = $request->has('is_available');

        // Parse options if JSON string, or default to null
        $options = $request->input('options');
        if (is_string($options)) {
            $data['options'] = json_decode($options, true);
        } else {
            $data['options'] = $options;
        }

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('items', 'public');
        }

        Item::create($data);

        return redirect()->route('admin.items.index')->with('success', __('Item created successfully.'));
    }

    public function edit(Item $item)
    {
        $categories = Category::orderBy('order_index')->get();
        return view('admin.items.edit', compact('item', 'categories'));
    }

    public function update(Request $request, Item $item)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name.ar' => 'required|string|max:255',
            'name.en' => 'nullable|string|max:255',
            'description.ar' => 'nullable|string',
            'description.en' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_available' => 'sometimes|boolean',
        ]);

        $data = $request->only(['category_id', 'name', 'description', 'price']);
        $data['is_available'] = $request->has('is_available');

        $options = $request->input('options');
        if (is_string($options)) {
            $data['options'] = json_decode($options, true);
        } else {
            $data['options'] = $options;
        }

        if ($request->hasFile('image')) {
            if ($item->image) {
                Storage::disk('public')->delete($item->image);
            }
            $data['image'] = $request->file('image')->store('items', 'public');
        }

        $item->update($data);

        return redirect()->route('admin.items.index')->with('success', __('Item updated successfully.'));
    }

    public function destroy(Item $item)
    {
        if ($item->image) {
            Storage::disk('public')->delete($item->image);
        }
        $item->delete();

        return redirect()->route('admin.items.index')->with('success', __('Item deleted successfully.'));
    }
}
