<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $settings['site_name'] ?? 'Menu' }} | {{ __('Premium QR Menu') }}</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'Cairo', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#fdf8eb',
                            100: '#fbeed1',
                            200: '#f6d9a3',
                            300: '#f0be6a',
                            400: '#e9a03c',
                            500: '#df7f1a',
                            600: '#c76212',
                            700: '#a54712',
                            800: '#843714',
                            900: '#6c2d14',
                            950: '#3e1507',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        body {
            background-color: #0b0f19;
            color: #f1f5f9;
        }
        [dir="rtl"] {
            font-family: 'Cairo', 'Outfit', sans-serif;
        }
        .glass {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        .glass-premium {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0.01) 100%);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body class="font-sans antialiased min-h-screen pb-6">
    <div class="w-full md:max-w-5xl lg:max-w-6xl mx-auto min-h-screen flex flex-col shadow-2xl bg-[#0d1321] relative md:border-x border-slate-800">
        
        <!-- Header -->
        <header class="sticky top-0 z-40 glass shadow-md px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-2">
                @if(!empty($settings['site_logo']))
                    <img src="{{ asset('storage/' . $settings['site_logo']) }}" class="w-10 h-10 rounded-full object-cover shadow border border-amber-500/20" alt="Logo">
                @else
                    <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-primary-500 to-amber-300 flex items-center justify-center font-bold text-[#0d1321]">
                        {{ mb_substr($settings['site_name'] ?? 'QR', 0, 2) }}
                    </div>
                @endif
                <div>
                    <h1 class="text-md font-bold tracking-tight bg-gradient-to-r from-amber-400 to-primary-300 bg-clip-text text-transparent">{{ $settings['site_name'] ?? 'Gourmet QR' }}</h1>
                    <p class="text-[10px] text-slate-400 font-light">{{ __('Digital Culinary Menu') }}</p>
                </div>
            </div>
            
            <div class="flex items-center gap-3">
                <!-- Lang Swticher -->
                @if(app()->getLocale() == 'ar')
                    <a href="{{ route('lang.switch', 'en') }}" class="text-xs font-semibold py-1 px-2.5 rounded-full bg-slate-800 hover:bg-slate-700 text-amber-400 transition-all">
                        EN
                    </a>
                @else
                    <a href="{{ route('lang.switch', 'ar') }}" class="text-xs font-semibold py-1 px-2.5 rounded-full bg-slate-800 hover:bg-slate-700 text-amber-400 transition-all">
                        العربية
                    </a>
                @endif
            </div>
        </header>

        <!-- Table Number Banner -->
        @if($tableNumber)
            <div class="bg-gradient-to-r from-primary-600 to-amber-500 px-4 py-1.5 text-center text-xs font-bold text-slate-900 flex items-center justify-center gap-2 shadow-inner">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                <span>{{ __('You are scanning Table') }} #{{ $tableNumber }}</span>
                <span class="mx-1">|</span>
                <span>{{ __('طاولة رقم') }} #{{ $tableNumber }}</span>
            </div>
        @endif

        <!-- Main Content -->
        <main class="flex-grow px-4 py-4 overflow-y-auto">
            @yield('content')
        </main>

    </div>
</body>
</html>
