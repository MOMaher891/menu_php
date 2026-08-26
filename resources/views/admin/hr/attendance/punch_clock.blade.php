<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Punch Clock Kiosk') }} | {{ __('QR Menu') }}</title>
    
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
            background-color: #05070c;
            background-image: radial-gradient(circle at 50% 50%, #111827 0%, #05070c 100%);
            color: #e2e8f0;
        }
        [dir="rtl"] {
            font-family: 'Cairo', sans-serif;
        }
        .glass-card {
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
        }
        .key-btn {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.15s ease-in-out;
        }
        .key-btn:active {
            transform: scale(0.95);
            background: rgba(245, 158, 11, 0.2);
            border-color: rgba(245, 158, 11, 0.4);
        }
    </style>
</head>
<body class="font-sans antialiased min-h-screen flex items-center justify-center p-4 relative" x-data="punchClockHandler()">

    <!-- Floating Top-Left Back Button for Admin Panel -->
    <a href="{{ route('admin.hr.attendance.index') }}" class="absolute top-6 ltr:left-6 rtl:right-6 px-4 py-2 rounded-xl bg-slate-900/60 border border-slate-800 text-xs font-semibold text-slate-400 hover:text-amber-400 transition-colors flex items-center gap-1.5 backdrop-blur-md">
        ⬅️ <span>{{ __('Back to Dashboard') }}</span>
    </a>

    <!-- Main Container -->
    <div class="w-full max-w-md glass-card rounded-3xl p-6 sm:p-8 flex flex-col items-center gap-6 relative overflow-hidden">
        
        <!-- Background decorative light glow -->
        <div class="absolute -top-12 -left-12 w-32 h-32 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-12 -right-12 w-32 h-32 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <!-- Live Clock Header -->
        <div class="text-center space-y-1">
            <h1 class="text-3xl sm:text-4xl font-mono font-extrabold text-slate-100 tracking-wider" x-text="time">--:--:--</h1>
            <p class="text-[11px] uppercase font-bold tracking-widest text-amber-500 font-mono" x-text="date">--------</p>
        </div>

        <!-- Pin Entry Display screen -->
        <div class="w-full space-y-2">
            <div class="h-16 w-full bg-slate-950/80 border border-slate-850 rounded-2xl flex items-center justify-center relative overflow-hidden">
                <!-- Bullet markers for PIN length -->
                <div class="flex gap-4 items-center">
                    <template x-for="i in 4">
                        <div class="w-3.5 h-3.5 rounded-full border border-slate-700 transition-all duration-200" 
                             :class="pin.length >= i ? 'bg-amber-400 border-amber-400 shadow-md shadow-amber-400/50' : 'bg-slate-900'">
                        </div>
                    </template>
                </div>
            </div>
            <div class="text-center text-[10px] font-bold uppercase tracking-wider text-slate-500">
                {{ __('Enter Your 4-Digit Employee PIN') }}
            </div>
        </div>

        <!-- Numeric Keypad Grid -->
        <div class="grid grid-cols-3 gap-3 w-full">
            <button @click="pressKey('1')" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xl font-bold font-mono hover:bg-slate-850 text-slate-200">1</button>
            <button @click="pressKey('2')" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xl font-bold font-mono hover:bg-slate-850 text-slate-200">2</button>
            <button @click="pressKey('3')" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xl font-bold font-mono hover:bg-slate-850 text-slate-200">3</button>
            <button @click="pressKey('4')" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xl font-bold font-mono hover:bg-slate-850 text-slate-200">4</button>
            <button @click="pressKey('5')" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xl font-bold font-mono hover:bg-slate-850 text-slate-200">5</button>
            <button @click="pressKey('6')" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xl font-bold font-mono hover:bg-slate-850 text-slate-200">6</button>
            <button @click="pressKey('7')" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xl font-bold font-mono hover:bg-slate-850 text-slate-200">7</button>
            <button @click="pressKey('8')" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xl font-bold font-mono hover:bg-slate-850 text-slate-200">8</button>
            <button @click="pressKey('9')" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xl font-bold font-mono hover:bg-slate-850 text-slate-200">9</button>
            
            <!-- Clear Button -->
            <button @click="clearPin()" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xs font-bold uppercase hover:bg-slate-850 text-rose-450 text-rose-400">
                {{ __('Clear') }}
            </button>
            <button @click="pressKey('0')" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xl font-bold font-mono hover:bg-slate-850 text-slate-200">0</button>
            
            <!-- Submit Button -->
            <button @click="submitPin()" class="key-btn h-14 sm:h-16 rounded-2xl flex items-center justify-center text-xs font-bold uppercase hover:bg-slate-850 text-emerald-400" :disabled="loading">
                <span x-show="!loading">{{ __('OK') }}</span>
                <span x-show="loading" x-cloak>...</span>
            </button>
        </div>
    </div>

    <!-- Alert / Toast Banner Notification -->
    <div x-show="toast.visible" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-4"
         class="fixed bottom-6 px-6 py-4 rounded-2xl border text-xs font-bold max-w-sm flex items-center gap-3 backdrop-blur-md shadow-2xl z-55"
         :class="toast.success ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' : 'bg-rose-500/15 border-rose-500/30 text-rose-400'"
         style="display: none;">
        <span class="text-lg" x-text="toast.success ? '🟢' : '🔴'"></span>
        <span x-text="toast.message"></span>
    </div>

    <!-- Audio confirmation feedback elements -->
    <audio id="successSound" src="https://assets.mixkit.co/active_storage/sfx/2568/2568-84.wav" preload="auto"></audio>
    <audio id="errorSound" src="https://assets.mixkit.co/active_storage/sfx/2573/2573-84.wav" preload="auto"></audio>

    <script>
        function punchClockHandler() {
            return {
                time: '',
                date: '',
                pin: '',
                loading: false,
                toast: {
                    visible: false,
                    success: true,
                    message: ''
                },
                init() {
                    this.updateClock();
                    setInterval(() => this.updateClock(), 1000);
                },
                updateClock() {
                    const now = new Date();
                    
                    // Time format
                    this.time = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
                    
                    // Date format based on locale
                    const locale = '{{ app()->getLocale() }}';
                    this.date = now.toLocaleDateString(locale === 'ar' ? 'ar-EG' : 'en-US', {
                        weekday: 'long',
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric'
                    });
                },
                pressKey(num) {
                    if (this.pin.length < 4) {
                        this.pin += num;
                        if (this.pin.length === 4) {
                            // Automatically submit on entering 4 digits for fast throughput!
                            setTimeout(() => this.submitPin(), 250);
                        }
                    }
                },
                clearPin() {
                    this.pin = '';
                },
                showToast(success, message) {
                    this.toast.success = success;
                    this.toast.message = message;
                    this.toast.visible = true;

                    // Play audio feedback
                    try {
                        const audioId = success ? 'successSound' : 'errorSound';
                        document.getElementById(audioId).play();
                    } catch (e) {
                        // Bypassed if audio loading fails or block-policy restricts
                    }

                    setTimeout(() => {
                        this.toast.visible = false;
                    }, 4000);
                },
                async submitPin() {
                    if (this.pin.length !== 4) {
                        this.showToast(false, '{{ __('Please enter exactly 4 digits.') }}');
                        return;
                    }

                    this.loading = true;
                    try {
                        const response = await fetch('{{ route('api.hr.punch_clock') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}' // Provided in header, but endpoint also exempt from CSRF
                            },
                            body: JSON.stringify({ pin_code: this.pin })
                        });

                        const result = await response.json();
                        if (response.ok && result.success) {
                            this.showToast(true, result.message);
                            this.clearPin();
                        } else {
                            this.showToast(false, result.message || '{{ __('Authentication failed.') }}');
                            this.clearPin();
                        }
                    } catch (err) {
                        this.showToast(false, '{{ __('Network error. Please try again.') }}');
                        this.clearPin();
                    } finally {
                        this.loading = false;
                    }
                }
            }
        }
    </script>
</body>
</html>
