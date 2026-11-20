@extends('layouts.admin')

@section('content')
<div class="space-y-6 max-w-xl">

    <!-- Header Section -->
    <div>
        <h1 class="text-2xl font-bold text-slate-100">{{ __('Website Settings') }}</h1>
        <p class="text-sm text-slate-400 mt-1">{{ __('Manage website name and logo options') }}</p>
    </div>

    <!-- Form Section -->
    <div class="card-glass p-6 rounded-2xl shadow-xl">
        <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <!-- Site Name -->
            <div>
                <label for="site_name" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Website Name') }} *</label>
                <input 
                    type="text" 
                    name="site_name" 
                    id="site_name" 
                    required 
                    value="{{ old('site_name', $settings['site_name'] ?? 'Gourmet QR') }}"
                    placeholder="{{ __('e.g. Gourmet QR') }}" 
                    class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                >
            </div>

            <!-- Site Logo -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Website Logo') }} ({{ __('Optional') }})</label>
                @if(!empty($settings['site_logo']))
                    <div class="mb-3 w-28 h-28 bg-slate-850 rounded-xl overflow-hidden border border-slate-700/80 shadow flex items-center justify-center p-2 bg-slate-900/50">
                        <img src="{{ asset('storage/' . $settings['site_logo']) }}" class="max-w-full max-h-full object-contain" alt="{{ __('Logo') }}">
                    </div>
                @endif
                <input 
                    type="file" 
                    name="site_logo" 
                    id="site_logo" 
                    accept="image/*"
                    class="block w-full text-xs text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-800 file:text-amber-400 hover:file:bg-slate-700 cursor-pointer"
                >
                <p class="text-[10px] text-slate-500 mt-1">{{ __('Supported: JPG, PNG, WEBP. Max size: 2MB') }}</p>
            </div>

            <!-- Tax Rate Settings -->
            <div>
                <label for="tax_rate" class="block text-xs font-semibold text-slate-300 mb-2">
                    {{ __('Tax Rate (%)') }} *
                </label>
                <div class="flex rounded-xl overflow-hidden border border-slate-700 focus-within:ring-2 focus-within:ring-amber-500/50 bg-slate-900/60 transition-all">
                    <input 
                        type="number" 
                        step="0.01" 
                        min="0" 
                        max="100" 
                        name="tax_rate" 
                        id="tax_rate" 
                        required 
                        value="{{ old('tax_rate', $settings['tax_rate'] ?? '15') }}"
                        placeholder="15" 
                        class="w-full px-4 py-2.5 bg-transparent text-slate-100 placeholder-slate-500 focus:outline-none text-sm font-mono"
                    >
                    <span class="px-4 py-2.5 bg-slate-800/80 text-amber-400 font-bold text-xs flex items-center justify-center border-l border-slate-700/60 rtl:border-l-0 rtl:border-r select-none">
                        %
                    </span>
                </div>
                <p class="text-[11px] text-slate-400 mt-1.5">
                    {{ __('Default tax rate applied to customer orders and POS system (e.g. 15 for 15%).') }}
                </p>
            </div>

            <!-- Delivery Fee Settings -->
            <div>
                <label for="delivery_fee" class="block text-xs font-semibold text-slate-300 mb-2">
                    🛵 {{ __('Default Delivery Fee (EGP)') }}
                </label>
                <div class="flex rounded-xl overflow-hidden border border-slate-700 focus-within:ring-2 focus-within:ring-amber-500/50 bg-slate-900/60 transition-all">
                    <input 
                        type="number" 
                        step="0.5" 
                        min="0" 
                        name="delivery_fee" 
                        id="delivery_fee" 
                        value="{{ old('delivery_fee', $settings['delivery_fee'] ?? '0') }}"
                        placeholder="0.00" 
                        class="w-full px-4 py-2.5 bg-transparent text-slate-100 placeholder-slate-500 focus:outline-none text-sm font-mono"
                    >
                    <span class="px-4 py-2.5 bg-slate-800/80 text-amber-400 font-bold text-xs flex items-center justify-center border-l border-slate-700/60 rtl:border-l-0 rtl:border-r select-none">
                        {{ __('EGP') }}
                    </span>
                </div>
                <p class="text-[11px] text-slate-400 mt-1.5">
                    {{ __('Default delivery fee automatically applied when customers choose delivery on the website or POS.') }}
                </p>
            </div>

            <!-- Google Maps Review Settings -->
            <div class="pt-4 border-t border-slate-800/80 space-y-4" x-data="{ 
                placeId: '{{ old('google_place_id', $settings['google_place_id'] ?? '') }}',
                getCleanPlaceId() {
                    let val = this.placeId ? this.placeId.trim() : '';
                    let match = val.match(/[?&]placeid=([^&]+)/i);
                    return match ? decodeURIComponent(match[1]) : val;
                },
                getReviewUrl() {
                    let clean = this.getCleanPlaceId();
                    if (!clean) return 'https://search.google.com/local/writereview?placeid={google_place_id}';
                    if (clean.startsWith('http://') || clean.startsWith('https://')) return clean;
                    return 'https://search.google.com/local/writereview?placeid=' + encodeURIComponent(clean);
                }
            }">
                <div class="flex items-center justify-between">
                    <div>
                        <label for="google_place_id" class="block text-xs font-semibold text-slate-300">
                            {{ __('Google Place ID') }}
                        </label>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            {{ __('Paste your Google Place ID (e.g. ChIJFURS99Q9WBQRtbvOBcidkQ8) or your full Google review link to show a prominent CTA button on the main page.') }}
                        </p>
                    </div>
                    <a href="https://developers.google.com/maps/documentation/places/web-service/place-id" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-medium text-amber-400 hover:text-amber-300 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        <span>{{ __('Find Place ID') }}</span>
                    </a>
                </div>

                <div class="relative">
                    <input 
                        type="text" 
                        name="google_place_id" 
                        id="google_place_id" 
                        x-model="placeId"
                        value="{{ old('google_place_id', $settings['google_place_id'] ?? '') }}"
                        placeholder="{{ __('e.g. ChIJN1t_tDeuEmsRUsoyG83frY4') }}" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm font-mono transition-all"
                    >
                </div>

                <!-- Live URL Preview Card -->
                <div class="p-3.5 rounded-xl bg-slate-900/40 border border-slate-800 flex flex-col gap-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            {{ __('Dynamic Target Review URL') }}
                        </span>
                        <template x-if="getCleanPlaceId() !== ''">
                            <a :href="getReviewUrl()" target="_blank" class="text-[11px] font-semibold text-amber-400 hover:text-amber-300 underline">
                                {{ __('Test Link') }} &rarr;
                            </a>
                        </template>
                    </div>
                    <code class="text-xs text-amber-300/90 break-all font-mono select-all bg-slate-950/60 p-2 rounded-lg border border-slate-800/60" x-text="getReviewUrl()">
                    </code>
                </div>
            </div>

            <!-- Submit buttons -->
            <div class="flex items-center gap-3 border-t border-slate-800/80 pt-6">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 text-slate-950 font-extrabold text-xs shadow-lg hover:shadow-amber-500/20 active:scale-95 transition-all">
                    {{ __('Save Changes') }}
                </button>
            </div>

        </form>
    </div>

</div>
@endsection
