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
        [x-cloak] {
            display: none !important;
        }
        body {
            background-color: #0b0f19;
            color: #f1f5f9;
        }
        [dir="rtl"] {
            font-family: 'Cairo', sans-serif;
        }
        .glass {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        .glass-premium {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.9) 0%, rgba(15, 23, 42, 0.95) 100%);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Sleek Modern Scrollbars */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.25);
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(148, 163, 184, 0.45);
        }
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.25) transparent;
        }

        /* Scrollbar utils */
        .scrollbar-none::-webkit-scrollbar {
            display: none;
        }
        .scrollbar-none {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="font-sans antialiased min-h-screen pb-12">
    <div class="w-full md:max-w-5xl lg:max-w-6xl mx-auto min-h-screen flex flex-col shadow-2xl bg-[#0d1321] relative md:border-x border-slate-800" @yield('body_attrs')>
        
        <!-- Header -->
        <header class="sticky top-0 z-40 glass shadow-md px-4 py-3 flex items-center justify-between">
            <a href="{{ route('menu.index') }}" class="flex items-center gap-2 hover:opacity-90 transition-opacity">
                @if(!empty($settings['site_logo']))
                    <img src="{{ asset('storage/' . $settings['site_logo']) }}" 
                         onerror="this.style.display='none'; document.getElementById('logo-placeholder')?.classList.remove('hidden');" 
                         class="w-10 h-10 rounded-full object-cover shadow border border-amber-500/20" 
                         alt="{{ __('Logo') }}">
                    <div id="logo-placeholder" class="hidden w-10 h-10 rounded-full bg-gradient-to-tr from-primary-500 to-amber-300 flex items-center justify-center font-bold text-[#0d1321]">
                        {{ mb_substr($settings['site_name'] ?? 'QR', 0, 2) }}
                    </div>
                @else
                    <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-primary-500 to-amber-300 flex items-center justify-center font-bold text-[#0d1321]">
                        {{ mb_substr($settings['site_name'] ?? 'QR', 0, 2) }}
                    </div>
                @endif
                <div>
                    <h1 class="text-md font-bold tracking-tight bg-gradient-to-r from-amber-400 to-primary-300 bg-clip-text text-transparent">{{ $settings['site_name'] ?? config('app.name', 'Gourmet') }} 🍔</h1>
                    <p class="text-[10px] text-slate-400 font-light">{{ __('Digital Culinary Menu') }}</p>
                </div>
            </a>
            
            <div class="flex items-center gap-2.5">
                @if(request()->routeIs('menu.index'))
                    <!-- Cart Button with Badge -->
                    <button 
                        @click="checkoutDrawerOpen = true" 
                        class="relative p-2.5 rounded-2xl bg-slate-800/90 hover:bg-slate-700/80 border border-amber-500/20 hover:border-amber-500/40 text-amber-400 hover:text-amber-300 transition-all duration-300 flex items-center justify-center shadow-md active:scale-95"
                        title="{{ __('View Cart') }}"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span 
                            x-show="cart.length > 0" 
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="scale-0"
                            x-transition:enter-end="scale-100"
                            class="absolute -top-1.5 -right-1.5 min-w-5 h-5 px-1 rounded-full bg-rose-500 text-white font-extrabold text-[10px] flex items-center justify-center border border-[#0b0f19] animate-pulse"
                            x-text="cart.reduce((a,b) => a + b.quantity, 0)"
                            x-cloak
                        ></span>
                    </button>
                @endif

                <!-- My Orders Button -->
                <a 
                    href="{{ route('customer.orders') }}" 
                    class="p-2.5 rounded-2xl bg-slate-800/90 hover:bg-slate-700/80 border border-amber-500/20 hover:border-amber-500/40 text-amber-400 hover:text-amber-300 transition-all duration-300 flex items-center justify-center shadow-md active:scale-95"
                    title="{{ __('My Orders') }}"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                </a>

                <!-- Lang Switcher (Icon Only) -->
                @if(app()->getLocale() == 'ar')
                    <a href="{{ route('lang.switch', 'en') }}" class="p-2.5 rounded-2xl bg-slate-800/90 hover:bg-slate-700/80 border border-slate-700/60 text-slate-300 hover:text-amber-400 font-bold text-xs shadow-md transition-all active:scale-95 flex items-center justify-center cursor-pointer" title="{{ __('Switch to English') }}">
                        <span class="text-base leading-none">🌐</span>
                    </a>
                @else
                    <a href="{{ route('lang.switch', 'ar') }}" class="p-2.5 rounded-2xl bg-slate-800/90 hover:bg-slate-700/80 border border-slate-700/60 text-slate-300 hover:text-amber-400 font-bold text-xs shadow-md transition-all active:scale-95 flex items-center justify-center cursor-pointer" title="{{ __('التحويل للغة العربية') }}">
                        <span class="text-base leading-none">🌐</span>
                    </a>
                @endif
            </div>
        </header>

        <!-- Table Number Banner -->
        @php $layoutTableNumber = $tableNumber ?? session('table_number'); @endphp
        @if(!empty($layoutTableNumber))
            <div class="bg-gradient-to-r from-primary-600 to-amber-500 px-4 py-1.5 text-center text-xs font-bold text-slate-900 flex items-center justify-center gap-2 shadow-inner">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                <span>{{ __('You are scanning Table') }} #{{ $layoutTableNumber }}</span>
            </div>
        @endif

        <!-- Main Content -->
        <main class="flex-grow px-4 py-4">
            @yield('content')
        </main>
 
        @if(!empty($layoutTableNumber))
            <!-- Floating Call Staff Widget -->
            <div x-data="callStaffWidget()" class="fixed bottom-6 {{ app()->getLocale() == 'ar' ? 'left-6' : 'right-6' }} z-30">
                <button 
                    @click="callStaff()" 
                    :disabled="isCalling || isCooldown"
                    :class="{
                        'bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-lg shadow-amber-500/20 active:scale-95': !isCooldown,
                        'bg-emerald-600 text-slate-100 cursor-not-allowed shadow-md shadow-emerald-600/10': isCooldown
                    }"
                    class="flex items-center gap-2 px-5 py-3 rounded-full font-extrabold text-sm shadow-xl transition-all duration-300 border border-white/10"
                >
                    <span class="text-base" :class="isCalling ? 'animate-spin' : ''" x-text="isCalling ? '🔄' : '🔔'"></span>
                    <span x-text="buttonText()"></span>
                </button>
            </div>
 
            <script>
                function callStaffWidget() {
                    return {
                        isCalling: false,
                        isCooldown: false,
                        cooldownSeconds: 0,
                        cooldownTimer: null,
                        
                        init() {
                            const expires = localStorage.getItem('call_staff_cooldown_expires');
                            if (expires) {
                                const diff = Math.ceil((parseInt(expires) - Date.now()) / 1000);
                                if (diff > 0) {
                                    this.startCooldown(diff);
                                } else {
                                    localStorage.removeItem('call_staff_cooldown_expires');
                                }
                            }
                        },
                        
                        buttonText() {
                            if (this.isCalling) {
                                return "{{ __('Calling Staff...') }}";
                            }
                            if (this.isCooldown) {
                                return "{{ __('Called') }} (" + this.cooldownSeconds + "s)";
                            }
                            return "{{ __('Call Staff') }}";
                        },
                        
                        async callStaff() {
                            if (this.isCalling || this.isCooldown) return;
                            
                            this.isCalling = true;
                            try {
                                let response = await fetch("{{ route('customer.call_staff') }}", {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                        'Accept': 'application/json'
                                    },
                                    body: JSON.stringify({
                                        table_number: '{{ $layoutTableNumber }}'
                                    })
                                });
                                
                                let data = await response.json();
                                if (data.success) {
                                    this.showToast(data.message || "{{ __('Staff called successfully!') }}");
                                    this.startCooldown(30);
                                } else {
                                    alert(data.message || 'Error calling staff');
                                }
                            } catch (error) {
                                console.error('Error calling staff:', error);
                                alert('Network error. Please try again.');
                            } finally {
                                this.isCalling = false;
                            }
                        },
                        
                        startCooldown(seconds) {
                            this.isCooldown = true;
                            this.cooldownSeconds = seconds;
                            
                            if (!localStorage.getItem('call_staff_cooldown_expires')) {
                                localStorage.setItem('call_staff_cooldown_expires', Date.now() + (seconds * 1000));
                            }
                            
                            if (this.cooldownTimer) clearInterval(this.cooldownTimer);
                            
                            this.cooldownTimer = setInterval(() => {
                                this.cooldownSeconds--;
                                if (this.cooldownSeconds <= 0) {
                                    clearInterval(this.cooldownTimer);
                                    this.isCooldown = false;
                                    localStorage.removeItem('call_staff_cooldown_expires');
                                }
                            }, 1000);
                        },
                        
                        showToast(message) {
                            const toast = document.createElement('div');
                            toast.className = 'fixed top-6 left-1/2 transform -translate-x-1/2 z-[9999] px-6 py-3.5 rounded-2xl bg-emerald-500 text-slate-950 text-sm font-bold shadow-2xl flex items-center gap-2 border border-emerald-400/20 transition-all duration-300 opacity-0 translate-y-[-20px]';
                            toast.innerHTML = '<span>✅</span> ' + message;
                            document.body.appendChild(toast);
                            
                            setTimeout(() => {
                                toast.classList.remove('opacity-0', 'translate-y-[-20px]');
                                toast.classList.add('opacity-100', 'translate-y-0');
                            }, 10);
                            
                            setTimeout(() => {
                                toast.classList.remove('opacity-100', 'translate-y-0');
                                toast.classList.add('opacity-0', 'translate-y-[-20px]');
                                setTimeout(() => toast.remove(), 300);
                            }, 4000);
                        }
                    };
                }
            </script>
        @endif

    </div>
</body>
</html>
