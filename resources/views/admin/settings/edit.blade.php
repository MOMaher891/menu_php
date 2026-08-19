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
