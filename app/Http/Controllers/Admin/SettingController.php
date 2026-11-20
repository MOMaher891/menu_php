<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /**
     * Show settings edit form.
     */
    public function edit()
    {
        $settings = Setting::pluck('value', 'key')->all();
        return view('admin.settings.edit', compact('settings'));
    }

    /**
     * Update settings.
     */
    public function update(Request $request)
    {
        $request->validate([
            'site_name' => 'required|string|max:255',
            'site_logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'google_place_id' => 'nullable|string|max:1000',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'delivery_fee' => 'nullable|numeric|min:0',
        ]);

        // Update site name
        Setting::updateOrCreate(
            ['key' => 'site_name'],
            ['value' => $request->site_name]
        );

        // Update tax rate
        Setting::updateOrCreate(
            ['key' => 'tax_rate'],
            ['value' => $request->has('tax_rate') && $request->tax_rate !== null ? (string)$request->tax_rate : '15']
        );

        // Update default delivery fee
        Setting::updateOrCreate(
            ['key' => 'delivery_fee'],
            ['value' => $request->has('delivery_fee') && $request->delivery_fee !== null ? (string)$request->delivery_fee : '0']
        );

        // Sanitize and extract Google Place ID
        $cleanPlaceId = null;
        if ($request->filled('google_place_id')) {
            $rawInput = trim($request->google_place_id);
            if (preg_match('/[?&]placeid=([^&]+)/i', $rawInput, $matches)) {
                $cleanPlaceId = urldecode($matches[1]);
            } else {
                $cleanPlaceId = $rawInput;
            }
        }

        // Update Google Place ID
        Setting::updateOrCreate(
            ['key' => 'google_place_id'],
            ['value' => $cleanPlaceId]
        );

        // Update logo if uploaded
        if ($request->hasFile('site_logo')) {
            // Get old logo path
            $oldLogoSetting = Setting::where('key', 'site_logo')->first();
            if ($oldLogoSetting && $oldLogoSetting->value) {
                Storage::disk('public')->delete($oldLogoSetting->value);
            }

            $logoPath = $request->file('site_logo')->store('logos', 'public');
            
            Setting::updateOrCreate(
                ['key' => 'site_logo'],
                ['value' => $logoPath]
            );
        }

        return redirect()->route('admin.settings.edit')->with('success', __('Settings updated successfully.'));
    }
}
