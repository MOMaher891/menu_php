@extends('layouts.admin')

@section('content')
<div class="space-y-6 max-w-xl">

    <!-- Header Section -->
    <div>
        <h1 class="text-2xl font-bold text-slate-100">{{ __('Edit Category') }}</h1>
        <p class="text-sm text-slate-400 mt-1">{{ __('Update the category name, image, sorting or visibility') }}</p>
    </div>

    <!-- Form Section -->
    <div class="card-glass p-6 rounded-2xl shadow-xl">
        <form action="{{ route('admin.categories.update', $category->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Bilingual Name Fields -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="name_ar" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Arabic Name') }} *</label>
                    <input 
                        type="text" 
                        name="name[ar]" 
                        id="name_ar" 
                        required 
                        value="{{ old('name.ar', $category->name['ar'] ?? '') }}"
                        placeholder="مثال: برجر" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                    >
                </div>
                <div>
                    <label for="name_en" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('English Name') }} *</label>
                    <input 
                        type="text" 
                        name="name[en]" 
                        id="name_en" 
                        required 
                        value="{{ old('name.en', $category->name['en'] ?? '') }}"
                        placeholder="{{ __('e.g. Burgers') }}" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                    >
                </div>
            </div>

            <!-- Sorting order index -->
            <div>
                <label for="order_index" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Sorting Order Index') }} *</label>
                <input 
                    type="number" 
                    name="order_index" 
                    id="order_index" 
                    required 
                    value="{{ old('order_index', $category->order_index) }}"
                    min="0" 
                    class="w-32 px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                >
                <p class="text-[10px] text-slate-500 mt-1">{{ __('Lower numbers will appear first in the customer layout.') }}</p>
            </div>

            <!-- Image upload with preview -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Category Image') }}</label>
                @if($category->image)
                    <div class="mb-3 w-28 h-28 bg-slate-800 rounded-xl overflow-hidden border border-slate-700/80 shadow">
                        <img src="{{ asset('storage/' . $category->image) }}" class="w-full h-full object-cover" alt="{{ __('Category Image') }}">
                    </div>
                @endif
                <input 
                    type="file" 
                    name="image" 
                    id="image" 
                    accept="image/*"
                    class="block w-full text-xs text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-800 file:text-amber-400 hover:file:bg-slate-700 cursor-pointer"
                >
                <p class="text-[10px] text-slate-500 mt-1">{{ __('Leave empty if you don\'t want to change the image. Max size: 2MB') }}</p>
            </div>

            <!-- Active Status Toggle -->
            <div class="flex items-center gap-2">
                <input 
                    type="checkbox" 
                    name="is_active" 
                    id="is_active" 
                    value="1" 
                    {{ old('is_active', $category->is_active) ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-slate-700 text-amber-500 focus:ring-amber-500/30 bg-slate-900 focus:outline-none"
                >
                <label for="is_active" class="text-xs font-semibold text-slate-300 cursor-pointer">{{ __('Activate Category (Make visible in menu)') }}</label>
            </div>

            <!-- Buttons -->
            <div class="flex items-center gap-3 pt-4 border-t border-slate-800/80">
                <button 
                    type="submit" 
                    class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-lg transition-all"
                >
                    {{ __('Save Changes') }}
                </button>
                <a 
                    href="{{ route('admin.categories.index') }}" 
                    class="px-6 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold text-xs transition-all"
                >
                    {{ __('Cancel') }}
                </a>
            </div>
        </form>
    </div>

</div>
@endsection
