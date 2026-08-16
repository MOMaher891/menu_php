<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Dashboard | {{ __('QR Menu') }}</title>
    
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
                    }
                }
            }
        }
    </script>
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }
        body {
            background-color: #090d16;
            color: #e2e8f0;
        }
        [dir="rtl"] {
            font-family: 'Cairo', 'Outfit', sans-serif;
        }
        .sidebar-glass {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(12px);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }
        [dir="rtl"] .sidebar-glass {
            border-right: none;
            border-left: 1px solid rgba(255, 255, 255, 0.05);
        }
        .card-glass {
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
    </style>
</head>
<body class="font-sans antialiased min-h-screen flex" x-data="{ sidebarOpen: false }">

    <!-- Sidebar for Desktop -->
    <aside class="w-64 fixed inset-y-0 ltr:left-0 rtl:right-0 z-30 hidden md:flex flex-col sidebar-glass">
        <div class="p-6 border-b border-slate-800 flex items-center justify-between">
            <span class="text-md font-extrabold bg-gradient-to-r from-amber-400 to-amber-200 bg-clip-text text-transparent flex items-center gap-2">
                @if(!empty($settings['site_logo']))
                    <img src="{{ asset('storage/' . $settings['site_logo']) }}" class="w-8 h-8 rounded-full object-cover shadow border border-amber-500/20" alt="Logo">
                @else
                    🍔
                @endif
                {{ $settings['site_name'] ?? 'Gourmet QR' }}
            </span>
            <div class="text-[9px] uppercase font-bold text-slate-500 tracking-wider bg-slate-800 px-2 py-0.5 rounded">Admin</div>
        </div>

        <nav class="flex-grow p-4 space-y-1">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' }}">
                📊 {{ __('Dashboard') }}
            </a>
            <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.categories.*') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' }}">
                📂 {{ __('Categories') }}
            </a>
            <a href="{{ route('admin.items.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.items.*') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' }}">
                🍔 {{ __('Menu Items') }}
            </a>
            <a href="{{ route('admin.offers.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.offers.*') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' }}">
                🏷️ {{ __('Offers & Promo') }}
            </a>
            <a href="{{ route('admin.qr-code.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.qr-code.*') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' }}">
                📱 {{ __('QR Code') }}
            </a>
            <a href="{{ route('menu.index') }}" target="_blank" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold text-slate-400 hover:bg-slate-800/60 hover:text-slate-100 transition-all">
                👁️ {{ __('View QR Menu') }}
            </a>
            <a href="{{ route('admin.settings.edit') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.settings.*') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' }}">
                ⚙️ {{ __('Settings') }}
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800 space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-xs text-slate-400 truncate">{{ auth()->user()->name }}</span>
                @if(app()->getLocale() == 'ar')
                    <a href="{{ route('lang.switch', 'en') }}" class="text-[10px] font-bold py-1 px-2 rounded bg-slate-800 hover:bg-slate-700 text-amber-400">EN</a>
                @else
                    <a href="{{ route('lang.switch', 'ar') }}" class="text-[10px] font-bold py-1 px-2 rounded bg-slate-800 hover:bg-slate-700 text-amber-400">العربية</a>
                @endif
            </div>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full text-center text-xs font-semibold py-2 px-4 rounded-xl border border-rose-500/30 hover:bg-rose-500 hover:text-white transition-all text-rose-400">
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Mobile Sidebar -->
    <div x-show="sidebarOpen" class="fixed inset-0 z-40 md:hidden" style="display: none;">
        <div @click="sidebarOpen = false" class="fixed inset-0 bg-black/60 backdrop-blur-sm"></div>
        <aside class="w-64 fixed inset-y-0 ltr:left-0 rtl:right-0 z-50 flex flex-col bg-slate-900 ltr:border-r rtl:border-l border-slate-800 p-6 shadow-2xl">
            <div class="flex items-center justify-between pb-6 border-b border-slate-800">
                <span class="text-md font-extrabold bg-gradient-to-r from-amber-400 to-amber-200 bg-clip-text text-transparent flex items-center gap-2">
                    @if(!empty($settings['site_logo']))
                        <img src="{{ asset('storage/' . $settings['site_logo']) }}" class="w-6 h-6 rounded-full object-cover" alt="Logo">
                    @endif
                    {{ $settings['site_name'] ?? 'Gourmet QR' }}
                </span>
                <button @click="sidebarOpen = false" class="text-slate-400 hover:text-slate-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <nav class="flex-grow py-6 space-y-1">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-amber-500 text-slate-900' : 'text-slate-400 hover:bg-slate-800' }}">📊 {{ __('Dashboard') }}</a>
                <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.categories.*') ? 'bg-amber-500 text-slate-900' : 'text-slate-400 hover:bg-slate-800' }}">📂 {{ __('Categories') }}</a>
                <a href="{{ route('admin.items.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.items.*') ? 'bg-amber-500 text-slate-900' : 'text-slate-400 hover:bg-slate-800' }}">🍔 {{ __('Menu Items') }}</a>
                <a href="{{ route('admin.offers.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.offers.*') ? 'bg-amber-500 text-slate-900' : 'text-slate-400 hover:bg-slate-800' }}">🏷️ {{ __('Offers & Promo') }}</a>
                <a href="{{ route('admin.qr-code.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.qr-code.*') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800' }}">📱 {{ __('QR Code') }}</a>
                <a href="{{ route('admin.settings.edit') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.settings.*') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800' }}">⚙️ {{ __('Settings') }}</a>
            </nav>
            <div class="border-t border-slate-800 pt-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-400 truncate">{{ auth()->user()->name }}</span>
                    @if(app()->getLocale() == 'ar')
                        <a href="{{ route('lang.switch', 'en') }}" class="text-[10px] font-bold py-1 px-2 rounded bg-slate-800 text-amber-400">EN</a>
                    @else
                        <a href="{{ route('lang.switch', 'ar') }}" class="text-[10px] font-bold py-1 px-2 rounded bg-slate-800 text-amber-400">العربية</a>
                    @endif
                </div>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-center text-xs font-semibold py-2 px-4 rounded-xl border border-rose-500/30 hover:bg-rose-500 hover:text-white transition-all text-rose-400">Logout</button>
                </form>
            </div>
        </aside>
    </div>

    <!-- Layout Main Wrapper -->
    <div class="flex-grow ltr:md:pl-64 rtl:md:pr-64 flex flex-col min-w-0 min-h-screen">
        
        <!-- Mobile Top Nav -->
        <header class="md:hidden glass px-6 py-3 flex items-center justify-between shadow-md">
            <button @click="sidebarOpen = true" class="text-slate-400 hover:text-slate-100">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <span class="text-sm font-extrabold bg-gradient-to-r from-amber-400 to-amber-200 bg-clip-text text-transparent flex items-center gap-2">
                @if(!empty($settings['site_logo']))
                    <img src="{{ asset('storage/' . $settings['site_logo']) }}" class="w-6 h-6 rounded-full object-cover" alt="Logo">
                @endif
                {{ $settings['site_name'] ?? 'Gourmet QR' }}
            </span>
            <div class="text-[9px] uppercase font-bold text-slate-500 tracking-wider bg-slate-800 px-2 py-0.5 rounded">Admin</div>
        </header>

        <!-- Main Workspace -->
        <main class="flex-grow p-6 md:p-8">
            <!-- Toast Alerts -->
            @if(session('success'))
                <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm font-semibold flex items-center gap-2 shadow-lg">
                    <span>✅</span> {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-sm font-semibold space-y-1 shadow-lg">
                    <div class="flex items-center gap-2">
                        <span>⚠️</span> <strong>{{ __('Errors detected:') }}</strong>
                    </div>
                    <ul class="list-disc list-inside text-xs pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function searchSelect(config) {
            return {
                open: false,
                value: config.value || '',
                search: '',
                placeholder: config.placeholder || 'Select option',
                options: config.options || [],
                selectedLabel() {
                    let opt = this.options.find(o => o.value == this.value);
                    return opt ? opt.label : '';
                },
                filteredOptions() {
                    if (!this.search) return this.options;
                    let query = this.search.toLowerCase();
                    return this.options.filter(o => o.label.toLowerCase().includes(query));
                },
                select(option) {
                    this.value = option.value;
                    this.open = false;
                    this.search = '';
                    this.$nextTick(() => {
                        let el = this.$el.querySelector('input[type="hidden"]');
                        if (el) el.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                }
            };
        }
    </script>
</body>
</html>
