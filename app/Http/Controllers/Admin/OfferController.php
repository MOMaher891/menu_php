<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Offer;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function index()
    {
        $offers = Offer::with('item')->latest()->get();
        return view('admin.offers.index', compact('offers'));
    }

    public function create()
    {
        $items = Item::all()->sortBy('translated_name');
        return view('admin.offers.create', compact('items'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'title.en' => 'required|string|max:255',
            'title.ar' => 'required|string|max:255',
            'discount_percentage' => 'nullable|integer|between:1,99|required_without:discounted_price',
            'discounted_price' => 'nullable|numeric|min:0|required_without:discount_percentage',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'is_active' => 'sometimes|boolean',
        ]);

        $item = Item::findOrFail($request->item_id);
        $discountPercentage = $request->discount_percentage;
        $discountedPrice = $request->discounted_price;

        if (empty($discountPercentage) && !empty($discountedPrice)) {
            $discountPercentage = (int) round((($item->price - $discountedPrice) / $item->price) * 100);
        } elseif (!empty($discountPercentage) && empty($discountedPrice)) {
            $discountedPrice = (float) ($item->price - ($item->price * $discountPercentage / 100));
        }

        $data = $request->only(['item_id', 'title', 'start_date', 'end_date']);
        $data['discount_percentage'] = $discountPercentage;
        $data['discounted_price'] = $discountedPrice;
        $data['is_active'] = $request->has('is_active');

        Offer::create($data);

        return redirect()->route('admin.offers.index')->with('success', __('Offer created successfully.'));
    }

    public function edit(Offer $offer)
    {
        $items = Item::all()->sortBy('translated_name');
        return view('admin.offers.edit', compact('offer', 'items'));
    }

    public function update(Request $request, Offer $offer)
    {
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'title.en' => 'required|string|max:255',
            'title.ar' => 'required|string|max:255',
            'discount_percentage' => 'nullable|integer|between:1,99|required_without:discounted_price',
            'discounted_price' => 'nullable|numeric|min:0|required_without:discount_percentage',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'is_active' => 'sometimes|boolean',
        ]);

        $item = Item::findOrFail($request->item_id);
        $discountPercentage = $request->discount_percentage;
        $discountedPrice = $request->discounted_price;

        if (empty($discountPercentage) && !empty($discountedPrice)) {
            $discountPercentage = (int) round((($item->price - $discountedPrice) / $item->price) * 100);
        } elseif (!empty($discountPercentage) && empty($discountedPrice)) {
            $discountedPrice = (float) ($item->price - ($item->price * $discountPercentage / 100));
        }

        $data = $request->only(['item_id', 'title', 'start_date', 'end_date']);
        $data['discount_percentage'] = $discountPercentage;
        $data['discounted_price'] = $discountedPrice;
        $data['is_active'] = $request->has('is_active');

        $offer->update($data);

        return redirect()->route('admin.offers.index')->with('success', __('Offer updated successfully.'));
    }

    public function destroy(Offer $offer)
    {
        $offer->delete();
        return redirect()->route('admin.offers.index')->with('success', __('Offer deleted successfully.'));
    }
}
