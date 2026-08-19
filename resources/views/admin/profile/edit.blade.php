@extends('layouts.admin')

@section('content')
<div class="space-y-6 max-w-5xl" x-data="{ submitting: false }">

    <!-- Header Section -->
    <div>
        <h1 class="text-2xl font-bold text-slate-100">{{ __('Edit Profile') }}</h1>
        <p class="text-sm text-slate-400 mt-1">{{ __('Update your personal information and password') }}</p>
    </div>

    <!-- Unified Form -->
    <form action="{{ route('admin.profile.update') }}" method="POST" @submit="submitting = true" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Personal Details Card -->
            <div class="card-glass p-6 rounded-2xl shadow-xl flex flex-col justify-between">
                <div class="space-y-5">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800/80">
                        <h2 class="text-md font-bold text-slate-100 flex items-center gap-2">
                            <span>👤</span> {{ __('Personal Details') }}
                        </h2>
                        
                        <!-- Role Badge -->
                        <span class="text-[10px] uppercase font-bold text-slate-300 tracking-wider bg-slate-800/90 px-3 py-1 rounded-full border border-slate-700/50">
                            @if($user->role === 'admin')
                                👑 {{ __('Super Admin') }}
                            @elseif($user->role === 'manager')
                                🏢 {{ __('Branch Manager') }}
                            @elseif($user->role === 'cashier')
                                💻 {{ __('Cashier') }}
                            @elseif($user->role === 'kitchen')
                                👨‍🍳 {{ __('Kitchen Chef') }}
                            @elseif($user->role === 'captain')
                                🍽️ {{ __('Waiter / Captain') }}
                            @else
                                {{ $user->role }}
                            @endif
                        </span>
                    </div>

                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Name') }} *</label>
                        <input 
                            type="text" 
                            name="name" 
                            id="name" 
                            required 
                            value="{{ old('name', $user->name) }}"
                            class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                        >
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Email') }} *</label>
                        <input 
                            type="email" 
                            name="email" 
                            id="email" 
                            required 
                            value="{{ old('email', $user->email) }}"
                            class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                        >
                    </div>
                </div>
            </div>

            <!-- Password Card -->
            <div class="card-glass p-6 rounded-2xl shadow-xl space-y-5">
                <div class="pb-3 border-b border-slate-800/80">
                    <h2 class="text-md font-bold text-slate-100 flex items-center gap-2">
                        <span>🔐</span> {{ __('Update Password') }}
                    </h2>
                </div>

                <!-- Current Password -->
                <div>
                    <label for="current_password" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Current Password') }}</label>
                    <input 
                        type="password" 
                        name="current_password" 
                        id="current_password" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                        placeholder="••••••••"
                    >
                </div>

                <!-- New Password -->
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('New Password') }}</label>
                    <input 
                        type="password" 
                        name="password" 
                        id="password" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                        placeholder="••••••••"
                    >
                </div>

                <!-- Confirm Password -->
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Confirm New Password') }}</label>
                    <input 
                        type="password" 
                        name="password_confirmation" 
                        id="password_confirmation" 
                        class="w-full px-4 py-2.5 bg-slate-900/60 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                        placeholder="••••••••"
                    >
                </div>
            </div>
        </div>

        <!-- Submit Section -->
        <div class="flex items-center justify-end gap-3 border-t border-slate-800/80 pt-6">
            <button 
                type="submit" 
                :disabled="submitting"
                class="px-6 py-3 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 text-slate-950 font-extrabold text-xs shadow-lg hover:shadow-amber-500/20 active:scale-95 transition-all flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <!-- Loading State Spinner -->
                <svg x-show="submitting" x-cloak class="animate-spin h-4 w-4 text-slate-950" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span x-text="submitting ? '{{ __('Saving...') }}' : '{{ __('Save Changes') }}'">{{ __('Save Changes') }}</span>
            </button>
        </div>

    </form>
</div>
@endsection
