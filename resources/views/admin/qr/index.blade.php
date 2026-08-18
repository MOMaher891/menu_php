@extends('layouts.admin')

@section('content')
<div class="space-y-6" x-data="{
    type: 'general',
    tableNumber: '',
    size: 300,
    margin: 10,
    foregroundColor: '#0f172a',
    backgroundColor: '#ffffff',
    dotStyle: 'rounded',
    cornerSquareStyle: 'extra-rounded',
    cornerDotStyle: 'dot',
    includeLogo: true,
    logoUrl: '{{ !empty($settings['site_logo']) ? asset('storage/' . $settings['site_logo']) : '' }}',
    logoMargin: 5,
    logoSize: 0.3,
    qrCodeObj: null,
    printQrImageSrc: '',
    
    getOptions() {
        let dataUrl = '{{ $menuUrl }}';
        if (this.type === 'table' && this.tableNumber) {
            dataUrl += (dataUrl.includes('?') ? '&' : '?') + 'table=' + encodeURIComponent(this.tableNumber);
        }
        
        return {
            width: this.size,
            height: this.size,
            data: dataUrl,
            margin: this.margin,
            dotsOptions: {
                color: this.foregroundColor,
                type: this.dotStyle
            },
            backgroundOptions: {
                color: this.backgroundColor,
            },
            cornersSquareOptions: {
                color: this.foregroundColor,
                type: this.cornerSquareStyle
            },
            cornersDotOptions: {
                color: this.foregroundColor,
                type: this.cornerDotStyle
            },
            image: this.includeLogo && this.logoUrl ? this.logoUrl : '',
            imageOptions: {
                crossOrigin: 'anonymous',
                margin: this.logoMargin,
                imageSizeWidth: this.size * this.logoSize,
                imageSizeHeight: this.size * this.logoSize
            }
        };
    },
    
    init() {
        // Initialize QRCodeStyling client-side
        this.qrCodeObj = new QRCodeStyling(this.getOptions());
        this.qrCodeObj.append(this.$refs.canvasContainer);
        
        // Watch for changes and update live preview
        const updateCallback = () => this.updateQrCode();
        this.$watch('type', updateCallback);
        this.$watch('tableNumber', updateCallback);
        this.$watch('size', updateCallback);
        this.$watch('foregroundColor', updateCallback);
        this.$watch('backgroundColor', updateCallback);
        this.$watch('dotStyle', updateCallback);
        this.$watch('cornerSquareStyle', updateCallback);
        this.$watch('cornerDotStyle', updateCallback);
        this.$watch('includeLogo', updateCallback);
    },
    
    updateQrCode() {
        if (this.qrCodeObj) {
            this.qrCodeObj.update(this.getOptions());
        }
    },
    
    setPreset(fg, bg, dots, cornerSquare, cornerDot) {
        this.foregroundColor = fg;
        this.backgroundColor = bg;
        if(dots) this.dotStyle = dots;
        if(cornerSquare) this.cornerSquareStyle = cornerSquare;
        if(cornerDot) this.cornerDotStyle = cornerDot;
    },
    
    download(extension) {
        if (this.qrCodeObj) {
            this.qrCodeObj.download({ name: 'menu-qr', extension: extension });
        }
    },
    
    printFlyer() {
        const canvas = this.$refs.canvasContainer.querySelector('canvas');
        if (canvas) {
            this.printQrImageSrc = canvas.toDataURL('image/png');
            this.$nextTick(() => {
                window.print();
            });
        }
    }
}">

    <!-- Styles specifically for Printing flyers without sidebars -->
    <style>
        @media print {
            body {
                background-color: white !important;
                color: black !important;
            }
            body * {
                visibility: hidden;
            }
            #print-flyer-area, #print-flyer-area * {
                visibility: visible;
            }
            #print-flyer-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                height: 100%;
                background: white;
                color: black;
                display: flex !important;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 40px;
                box-sizing: border-box;
            }
        }
    </style>

    <!-- Header Section -->
    <div class="no-print">
        <h1 class="text-2xl font-bold text-slate-100">{{ __('QR Code Generator') }}</h1>
        <p class="text-sm text-slate-400 mt-1">{{ __('Generate QR Code for your menu') }}</p>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start no-print">
        
        <!-- Left: Configuration Form -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Step 1: QR Type -->
            <div class="card-glass p-6 rounded-2xl shadow-xl space-y-4">
                <h2 class="text-lg font-bold text-slate-200 border-b border-slate-800 pb-3 flex items-center gap-2">
                    <span class="text-amber-400">1.</span> {{ __('QR Code Type') }}
                </h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- General Menu Option -->
                    <label class="relative flex p-4 rounded-xl border border-slate-700/60 bg-slate-900/40 cursor-pointer hover:bg-slate-800/40 transition-all select-none"
                           :class="type === 'general' ? 'border-amber-500 ring-2 ring-amber-500/20' : ''">
                        <input type="radio" name="qr_type" value="general" x-model="type" class="sr-only">
                        <div class="flex flex-col">
                            <span class="text-sm font-bold text-slate-200">{{ __('General Menu Link') }}</span>
                            <span class="text-xs text-slate-400 mt-1">{{ __('Generate one QR code for all tables') }}</span>
                        </div>
                    </label>

                    <!-- Table Specific Option -->
                    <label class="relative flex p-4 rounded-xl border border-slate-700/60 bg-slate-900/40 cursor-pointer hover:bg-slate-800/40 transition-all select-none"
                           :class="type === 'table' ? 'border-amber-500 ring-2 ring-amber-500/20' : ''">
                        <input type="radio" name="qr_type" value="table" x-model="type" class="sr-only">
                        <div class="flex flex-col">
                            <span class="text-sm font-bold text-slate-200">{{ __('Table-specific Link') }}</span>
                            <span class="text-xs text-slate-400 mt-1">{{ __('Generate QR code for a specific table') }}</span>
                        </div>
                    </label>
                </div>

                <!-- Table Input Field -->
                <div x-show="type === 'table'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="pt-2">
                    <label for="table_number" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Table Number') }} *</label>
                    <input 
                        type="text" 
                        id="table_number" 
                        x-model="tableNumber" 
                        placeholder="{{ __('Enter table number') }}" 
                        class="w-full md:w-1/2 px-4 py-2 bg-slate-900 border border-slate-700 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 text-sm transition-all"
                    >
                </div>
            </div>

            <!-- Step 2: Styling and Presets -->
            <div class="card-glass p-6 rounded-2xl shadow-xl space-y-6">
                <h2 class="text-lg font-bold text-slate-200 border-b border-slate-800 pb-3 flex items-center gap-2">
                    <span class="text-amber-400">2.</span> {{ __('QR Code Styling') }}
                </h2>

                <!-- Presets -->
                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-3">{{ __('Style Presets') }}</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="setPreset('#000000', '#ffffff', 'square', 'square', 'square')" class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-900 text-xs font-bold hover:bg-slate-50 transition-all">
                            🔳 {{ __('Classic B&W') }}
                        </button>
                        <button type="button" @click="setPreset('#0f172a', '#ffffff', 'rounded', 'extra-rounded', 'dot')" class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-900 text-xs font-bold hover:bg-slate-200 transition-all">
                            ✨ {{ __('Modern Slate') }}
                        </button>
                        <button type="button" @click="setPreset('#d97706', '#ffffff', 'classy-rounded', 'extra-rounded', 'dot')" class="px-3 py-1.5 rounded-lg bg-amber-500 text-slate-950 text-xs font-bold hover:bg-amber-400 transition-all">
                            🍊 {{ __('Premium Amber') }}
                        </button>
                        <button type="button" @click="setPreset('#f8fafc', '#0f172a', 'rounded', 'extra-rounded', 'dot')" class="px-3 py-1.5 rounded-lg bg-slate-950 text-slate-200 text-xs font-bold hover:bg-slate-900 border border-slate-800 transition-all">
                            🌙 {{ __('Neon Dark') }}
                        </button>
                    </div>
                </div>

                <!-- Custom Styles Details -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Foreground Color -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Foreground Color') }}</label>
                        <div class="flex items-center gap-3">
                            <input type="color" x-model="foregroundColor" class="w-10 h-10 rounded-xl cursor-pointer border-0 bg-transparent">
                            <input type="text" x-model="foregroundColor" class="flex-grow px-3 py-2 bg-slate-900 border border-slate-700 rounded-xl text-slate-100 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500/50 uppercase">
                        </div>
                    </div>

                    <!-- Background Color -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Background Color') }}</label>
                        <div class="flex items-center gap-3">
                            <input type="color" x-model="backgroundColor" class="w-10 h-10 rounded-xl cursor-pointer border-0 bg-transparent">
                            <input type="text" x-model="backgroundColor" class="flex-grow px-3 py-2 bg-slate-900 border border-slate-700 rounded-xl text-slate-100 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500/50 uppercase">
                        </div>
                        <p class="text-[10px] text-slate-500 mt-1">{{ __('Note: Ensure high contrast for scanning reliability (light background recommended for print).') }}</p>
                    </div>

                    <!-- Dot Style -->
                    <div>
                        <label for="dot_style" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Dot Style') }}</label>
                        <select id="dot_style" x-model="dotStyle" class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-xl text-slate-100 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500/50">
                            <option value="square">{{ __('Square') }}</option>
                            <option value="rounded">{{ __('Rounded') }}</option>
                            <option value="extra-rounded">{{ __('Extra Rounded') }}</option>
                            <option value="classy">{{ __('Classy') }}</option>
                            <option value="classy-rounded">{{ __('Classy Rounded') }}</option>
                            <option value="dots">{{ __('Dots') }}</option>
                        </select>
                    </div>

                    <!-- Corner Square Style -->
                    <div>
                        <label for="corner_square_style" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Corner Square Style') }}</label>
                        <select id="corner_square_style" x-model="cornerSquareStyle" class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-xl text-slate-100 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500/50">
                            <option value="square">{{ __('Square') }}</option>
                            <option value="dot">{{ __('Dots') }}</option>
                            <option value="extra-rounded">{{ __('Extra Rounded') }}</option>
                        </select>
                    </div>

                    <!-- Corner Dot Style -->
                    <div>
                        <label for="corner_dot_style" class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Corner Dot Style') }}</label>
                        <select id="corner_dot_style" x-model="cornerDotStyle" class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-xl text-slate-100 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500/50">
                            <option value="square">{{ __('Square') }}</option>
                            <option value="dot">{{ __('Dots') }}</option>
                        </select>
                    </div>

                    <!-- Include Logo (If exists) -->
                    @if(!empty($settings['site_logo']))
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">{{ __('Logo Embedding') }}</label>
                        <label class="flex items-center gap-3 cursor-pointer select-none py-2">
                            <input type="checkbox" x-model="includeLogo" class="rounded border-slate-700 bg-slate-900 text-amber-500 focus:ring-amber-500/50 w-5 h-5">
                            <span class="text-sm text-slate-300">{{ __('Include Logo in Center') }}</span>
                        </label>
                    </div>
                    @endif

                </div>
            </div>

        </div>

        <!-- Right: Preview and Actions -->
        <div class="lg:col-span-1 space-y-6 lg:sticky lg:top-6">
            
            <!-- Live Preview -->
            <div class="card-glass p-6 rounded-2xl shadow-xl flex flex-col items-center space-y-6">
                <h2 class="text-sm font-bold text-slate-300 uppercase tracking-wider self-start">{{ __('Live Preview') }}</h2>
                
                <!-- Canvas Container -->
                <div class="p-4 bg-white rounded-2xl shadow-inner border border-slate-200" style="min-width: 250px; min-height: 250px;">
                    <div x-ref="canvasContainer" class="flex justify-center items-center"></div>
                </div>

                <!-- URL Info -->
                <div class="w-full bg-slate-900/60 border border-slate-800 rounded-xl p-3 text-center space-y-1">
                    <span class="text-[10px] uppercase text-slate-500 font-bold block">{{ __('QR Code Target URL') }}</span>
                    <span class="text-xs text-amber-400 font-semibold truncate block" 
                          x-text="type === 'general' ? '{{ $menuUrl }}' : '{{ $menuUrl }}/?table=' + (tableNumber || 'X')">
                    </span>
                </div>

                <!-- Action Buttons -->
                <div class="w-full space-y-3 pt-2">
                    
                    <!-- Print Flyer -->
                    <button type="button" @click="printFlyer()" class="w-full flex items-center justify-center gap-2 py-3 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 text-slate-950 font-extrabold text-sm shadow-lg hover:shadow-amber-500/20 active:scale-[0.98] transition-all">
                        🖨️ {{ __('Print Flyer') }}
                    </button>

                    <!-- Download Options -->
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="download('png')" class="flex items-center justify-center gap-1 py-2.5 rounded-xl border border-slate-700 text-slate-300 hover:bg-slate-800/60 hover:text-slate-100 text-xs font-semibold active:scale-[0.98] transition-all">
                            📥 {{ __('PNG') }}
                        </button>
                        <button type="button" @click="download('svg')" class="flex items-center justify-center gap-1 py-2.5 rounded-xl border border-slate-700 text-slate-300 hover:bg-slate-800/60 hover:text-slate-100 text-xs font-semibold active:scale-[0.98] transition-all">
                            📥 {{ __('SVG') }}
                        </button>
                    </div>

                </div>
            </div>

        </div>

    </div>

    <!-- Hidden Print Area -->
    <div id="print-flyer-area" class="hidden">
        
        <!-- Flyer Content Container -->
        <div class="max-w-md w-full border-4 border-double border-slate-900 p-8 text-center space-y-8 bg-white rounded-3xl">
            
            <!-- Restaurant Logo / Header -->
            <div class="space-y-3">
                @if(!empty($settings['site_logo']))
                    <img src="{{ asset('storage/' . $settings['site_logo']) }}" class="w-20 h-20 rounded-full mx-auto object-cover border-2 border-slate-900" alt="Logo">
                @else
                    <span class="text-4xl">🍔</span>
                @endif
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-wide">{{ $settings['site_name'] ?? 'Gourmet QR' }}</h1>
            </div>

            <!-- Table Indicator (if table QR) -->
            <template x-if="type === 'table' && tableNumber">
                <div class="inline-block px-6 py-2 bg-slate-900 text-white font-extrabold text-lg rounded-xl tracking-wider uppercase">
                    {{ __('Table') }} <span x-text="tableNumber"></span>
                </div>
            </template>

            <!-- Instructions -->
            <div class="space-y-2">
                <h2 class="text-2xl font-bold text-slate-900 uppercase">{{ __('Scan to View Menu') }}</h2>
                <h2 class="text-xl font-bold text-slate-700">{{ __('امسح لمشاهدة المنيو') }}</h2>
            </div>

            <!-- QR Image (rendered from canvas data URL) -->
            <div class="w-64 h-64 mx-auto p-3 border-2 border-slate-900 rounded-2xl flex items-center justify-center bg-white shadow-md">
                <img :src="printQrImageSrc" class="max-w-full max-h-full" alt="Menu QR">
            </div>

            <!-- Footer Notes -->
            <div class="space-y-1.5 px-4 text-slate-750 font-bold">
                <p class="text-xs leading-relaxed">
                    {{ __('Please scan the QR code to browse our digital menu and order directly from your phone.') }}
                </p>
                <p class="text-xs leading-relaxed" dir="rtl">
                    {{ __('يرجى مسح رمز QR لتصفح المنيو الرقمي الخاص بنا والطلب مباشرة من هاتفك.') }}
                </p>
            </div>

        </div>

    </div>

    <!-- QRCodeStyling JS CDN Dependency -->
    <script src="https://cdn.jsdelivr.net/npm/qr-code-styling@1.5.0/lib/qr-code-styling.js"></script>

@endsection
