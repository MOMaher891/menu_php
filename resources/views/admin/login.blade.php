<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Admin Login') }} | {{ __('Gourmet QR') }}</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'Cairo', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    
    <style>
        body {
            background-color: #080c14;
            color: #f1f5f9;
        }
        .login-glass {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
    </style>
</head>
<body class="font-sans antialiased min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md login-glass p-8 rounded-3xl shadow-2xl relative overflow-hidden">
        
        <!-- Background Ambient Light -->
        <div class="absolute -top-10 -left-10 w-40 h-40 rounded-full bg-amber-500/10 blur-3xl"></div>
        <div class="absolute -bottom-10 -right-10 w-40 h-40 rounded-full bg-amber-600/15 blur-3xl"></div>

        <!-- Logo -->
        <div class="text-center mb-8 relative z-10">
            <div class="w-14 h-14 rounded-full bg-gradient-to-tr from-amber-500 to-amber-300 flex items-center justify-center font-extrabold text-[#0d1321] text-lg mx-auto shadow-lg mb-3">
                QR
            </div>
            <h1 class="text-xl font-bold bg-gradient-to-r from-amber-400 to-amber-200 bg-clip-text text-transparent">{{ __('Gourmet QR') }}</h1>
            <p class="text-xs text-slate-400 mt-1">{{ __('Please sign in to your dashboard') }}</p>
        </div>

        @if($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-500/10 border border-rose-500/25 text-rose-400 text-xs font-semibold space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Login Form -->
        <form action="{{ route('admin.login') }}" method="POST" class="space-y-5 relative z-10">
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Email Address') }}</label>
                <input 
                    type="email" 
                    name="email" 
                    id="email" 
                    required 
                    value="{{ old('email') }}"
                    placeholder="admin@menu.com" 
                    class="w-full px-4 py-3 bg-slate-900/80 border border-slate-700/80 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all shadow-inner"
                >
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Password') }}</label>
                <input 
                    type="password" 
                    name="password" 
                    id="password" 
                    required 
                    placeholder="••••••••" 
                    class="w-full px-4 py-3 bg-slate-900/80 border border-slate-700/80 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all shadow-inner"
                >
            </div>

            <button 
                type="submit" 
                class="w-full py-3 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-950 font-bold text-sm rounded-xl shadow-lg transition-all transform active:scale-95 duration-200 mt-2"
            >
                {{ __('Sign In') }}
            </button>
        </form>

        <div class="text-center mt-6 relative z-10">
            <a href="{{ route('menu.index') }}" class="text-xs text-slate-400 hover:text-amber-400 transition-colors">
                ← {{ __('Back to QR Menu') }}
            </a>
        </div>

    </div>

</body>
</html>
