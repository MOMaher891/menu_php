<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Admin Dashboard') }} | {{ __('QR Menu') }}</title>
    
    <script>
        (function() {
            var theme = localStorage.getItem('admin_theme');
            if (theme === 'light') {
                document.documentElement.classList.add('light');
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.remove('light');
            }
        })();
    </script>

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
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }
        body {
            background-color: #090d16;
            color: #e2e8f0;
        }
        [dir="rtl"] {
            font-family: 'Cairo', sans-serif;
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

        /* ------------------------------------------------------------- */
        /* LIGHT MODE COMPREHENSIVE OVERRIDES                            */
        /* ------------------------------------------------------------- */
        html.light body {
            background-color: #f8fafc !important;
            color: #0f172a !important;
        }

        html.light .sidebar-glass {
            background: #ffffff !important;
            backdrop-filter: blur(12px) !important;
            border-right-color: #e2e8f0 !important;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05) !important;
        }

        html.light [dir="rtl"] .sidebar-glass {
            border-right-color: transparent !important;
            border-left-color: #e2e8f0 !important;
        }

        html.light .card-glass {
            background: #ffffff !important;
            backdrop-filter: blur(8px) !important;
            border-color: #e2e8f0 !important;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 1px 2px -1px rgba(0, 0, 0, 0.05) !important;
        }

        /* Generic Slate Text in Light Mode (Ensures High Contrast Readability) */
        html.light .text-slate-50,
        html.light .text-slate-100,
        html.light .text-slate-200 {
            color: #0f172a !important;
        }

        html.light .text-slate-300 {
            color: #1e293b !important;
        }

        html.light .text-slate-400 {
            color: #475569 !important;
        }

        html.light .text-slate-500 {
            color: #64748b !important;
        }

        /* Vibrant Accent Text Colors in Light Mode */
        html.light .text-amber-400 {
            color: #d97706 !important;
        }
        html.light .text-emerald-400 {
            color: #059669 !important;
        }
        html.light .text-rose-400 {
            color: #e11d48 !important;
        }
        html.light .text-blue-400 {
            color: #2563eb !important;
        }
        html.light .text-cyan-400 {
            color: #0891b2 !important;
        }
        html.light .text-indigo-400 {
            color: #4f46e5 !important;
        }
        html.light .text-purple-400 {
            color: #9333ea !important;
        }

        /* Preserve text contrast inside solid colored buttons & badges */
        html.light .bg-amber-500,
        html.light .bg-amber-400 {
            color: #020617 !important;
        }
        html.light .bg-amber-500 *,
        html.light .bg-amber-400 * {
            color: #020617 !important;
        }
        
        html.light .bg-rose-500 *,
        html.light .bg-emerald-500 *,
        html.light .bg-blue-600 *,
        html.light .bg-indigo-600 * {
            color: #ffffff !important;
        }

        /* Slate Background Overrides in Light Mode */
        html.light .bg-slate-900,
        html.light .bg-slate-950 {
            background-color: #ffffff !important;
        }

        html.light .bg-slate-850,
        html.light .bg-slate-800 {
            background-color: #f8fafc !important;
        }

        /* Transparent & Semi-transparent Slate Backgrounds in Light Mode */
        html.light [class*="bg-slate-950/"],
        html.light [class*="bg-slate-900/"],
        html.light [class*="bg-slate-850/"],
        html.light [class*="bg-slate-800/"] {
            background-color: #f8fafc !important;
        }

        html.light .bg-slate-900\/95,
        html.light .bg-slate-900\/90,
        html.light .bg-slate-950\/40,
        html.light .bg-slate-950\/50,
        html.light .bg-slate-950\/60 {
            background-color: #f8fafc !important;
        }

        /* Slate Border Overrides in Light Mode */
        html.light .border-slate-800,
        html.light .border-slate-750,
        html.light .border-slate-700,
        html.light .border-slate-850,
        html.light .border-slate-800\/80,
        html.light .border-slate-800\/60,
        html.light .border-slate-800\/50,
        html.light .border-slate-800\/40,
        html.light .border-slate-800\/30,
        html.light .border-slate-700\/80,
        html.light .border-slate-700\/60,
        html.light .border-slate-700\/50,
        html.light .border-slate-700\/30,
        html.light .border-slate-850\/60 {
            border-color: #e2e8f0 !important;
        }

        /* Hover states in Light Mode */
        html.light .hover\:bg-slate-800:hover,
        html.light .hover\:bg-slate-700:hover,
        html.light .hover\:bg-slate-800\/60:hover,
        html.light .hover\:bg-slate-800\/50:hover,
        html.light .hover\:bg-slate-800\/40:hover,
        html.light .hover\:bg-slate-800\/30:hover,
        html.light .hover\:bg-slate-800\/20:hover,
        html.light .hover\:bg-slate-850:hover {
            background-color: #e2e8f0 !important;
        }

        /* Form Inputs, Selects & Textareas in Light Mode */
        html.light input:not([type="checkbox"]):not([type="radio"]),
        html.light select,
        html.light textarea {
            background-color: #ffffff !important;
            border-color: #cbd5e1 !important;
            color: #0f172a !important;
        }

        html.light input::placeholder,
        html.light textarea::placeholder {
            color: #94a3b8 !important;
        }

        /* Tables in Light Mode */
        html.light table th {
            background-color: #f1f5f9 !important;
            color: #334155 !important;
            border-color: #e2e8f0 !important;
        }

        html.light table td {
            color: #0f172a !important;
            border-color: #e2e8f0 !important;
        }

        html.light table tr:hover {
            background-color: #f8fafc !important;
        }

        /* Dropdowns & Popovers in Light Mode */
        html.light .absolute.bg-slate-900,
        html.light .absolute.bg-slate-900\/95 {
            background-color: #ffffff !important;
            border-color: #e2e8f0 !important;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1) !important;
        }

        /* Tooltips */
        html.light .group-hover\:block.bg-slate-900\/95 {
            background-color: #0f172a !important;
            color: #f8fafc !important;
        }

        /* Dividers in Light Mode */
        html.light .divide-slate-850 > :not([hidden]) ~ :not([hidden]),
        html.light .divide-slate-800 > :not([hidden]) ~ :not([hidden]) {
            border-color: #e2e8f0 !important;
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

        html.light ::-webkit-scrollbar-thumb {
            background: rgba(100, 116, 139, 0.3);
        }
        html.light ::-webkit-scrollbar-thumb:hover {
            background: rgba(100, 116, 139, 0.5);
        }

        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.25) transparent;
        }
        html.light * {
            scrollbar-color: rgba(100, 116, 139, 0.3) transparent;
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
@php
    $activeGroup = '';
    if (request()->routeIs('admin.pos.*') || request()->routeIs('admin.kitchen.*') || request()->routeIs('admin.tables.*')) {
        $activeGroup = 'operations';
    } elseif (request()->routeIs('admin.categories.*') || request()->routeIs('admin.items.*') || request()->routeIs('admin.offers.*') || request()->routeIs('admin.qr-code.*')) {
        $activeGroup = 'menu';
    } elseif (request()->routeIs('admin.inventory.*') || request()->routeIs('admin.suppliers.*')) {
        $activeGroup = 'inventory';
    } elseif (request()->routeIs('admin.shifts.*') || request()->routeIs('admin.reports.*')) {
        $activeGroup = 'finance';
    } elseif (request()->routeIs('admin.crm.*') || request()->routeIs('admin.users.*')) {
        $activeGroup = 'crm';
    } elseif (request()->routeIs('admin.hr.*')) {
        $activeGroup = 'hr';
    }
@endphp

<body class="font-sans antialiased min-h-screen flex" x-data="{ sidebarOpen: false, sidebarExpanded: localStorage.getItem('sidebar_expanded') !== 'false', toggleSidebarExpanded() { this.sidebarExpanded = !this.sidebarExpanded; localStorage.setItem('sidebar_expanded', this.sidebarExpanded); } }">

    <!-- Sidebar for Desktop -->
    <aside :class="sidebarExpanded ? 'w-64' : 'w-20'" class="fixed inset-y-0 ltr:left-0 rtl:right-0 z-30 hidden md:flex flex-col sidebar-glass transition-all duration-300">
        <div class="border-b border-slate-850 flex flex-col transition-all duration-300" :class="sidebarExpanded ? 'p-5 gap-3' : 'p-4 gap-4 items-center'">
            <div class="flex items-center justify-between w-full" :class="sidebarExpanded ? 'flex-row' : 'flex-col gap-3'">
                <a href="{{ route('admin.dashboard') }}" class="text-md font-extrabold bg-gradient-to-r from-amber-400 to-amber-200 bg-clip-text text-transparent flex items-center gap-2 hover:opacity-90 transition-opacity">
                    @if(!empty($settings['site_logo']))
                        <img src="{{ asset('storage/' . $settings['site_logo']) }}" onerror="this.style.display='none'" class="w-8 h-8 rounded-full object-cover shadow border border-amber-500/20" alt="{{ __('Logo') }}">
                    @else
                        🍔
                    @endif
                    <span x-show="sidebarExpanded" x-cloak class="transition-all duration-200 whitespace-nowrap">{{ auth()->user()->name ?? 'Admin' }}</span>
                </a>
                
                <button @click="toggleSidebarExpanded()" class="text-slate-400 hover:text-amber-400 transition-colors p-1.5 rounded-xl bg-slate-800/60 hover:bg-slate-800 border border-slate-700/50 shadow-sm flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transition-transform duration-300" :class="sidebarExpanded ? 'rotate-0' : 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        @if(app()->getLocale() == 'ar')
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        @else
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        @endif
                    </svg>
                </button>
            </div>
            
            <div x-show="sidebarExpanded" x-cloak class="text-[9px] uppercase font-bold text-slate-400 tracking-wider bg-slate-800/80 px-2 py-0.5 rounded border border-slate-700/50 self-start">
                @if(auth()->user()->role === 'admin')
                    👑 {{ __('Super Admin') }}
                @elseif(auth()->user()->role === 'manager')
                    🏢 {{ __('Branch Manager') }}
                @elseif(auth()->user()->role === 'cashier')
                    💻 {{ __('Cashier') }}
                @elseif(auth()->user()->role === 'kitchen')
                    👨‍🍳 {{ __('Kitchen Chef') }}
                @elseif(auth()->user()->role === 'captain')
                    🍽️ {{ __('Waiter / Captain') }}
                @else
                    {{ auth()->user()->role }}
                @endif
            </div>
        </div>

        <nav class="flex-grow p-4 space-y-1 transition-all duration-300" :class="sidebarExpanded ? 'overflow-y-auto max-h-[calc(100vh-140px)]' : 'overflow-y-visible'" x-data="{ activeGroup: '{{ $activeGroup }}' }">
            @if(auth()->user()->role === 'kitchen')
                <a href="{{ route('admin.kitchen.index') }}"
                    :class="sidebarExpanded ? 'justify-start px-4' : 'justify-center px-0'"
                    class="relative group flex items-center gap-3 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.kitchen.*') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' }}">
                    <span class="text-base flex-shrink-0">👨‍🍳</span>
                    <span x-show="sidebarExpanded" x-cloak class="transition-all duration-200 whitespace-nowrap">{{ __('Kitchen Display') }}</span>
                    <!-- Tooltip -->
                    <div x-show="!sidebarExpanded" class="absolute hidden group-hover:block z-50 bg-slate-900/95 backdrop-blur-md text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl border border-slate-700/50 shadow-2xl pointer-events-none whitespace-nowrap ltr:left-full ltr:ml-4 rtl:right-full rtl:mr-4 top-1/2 -translate-y-1/2">
                        {{ __('Kitchen Display') }}
                    </div>
                </a>
            @else
                <!-- Group 1: General (Single Link) -->
                @if(auth()->user()->hasPermission('reports.financial_view'))
                    <a href="{{ route('admin.dashboard') }}"
                        :class="sidebarExpanded ? 'justify-start px-4' : 'justify-center px-0'"
                        class="relative group flex items-center gap-3 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <span class="text-base flex-shrink-0">📊</span>
                        <span x-show="sidebarExpanded" x-cloak class="transition-all duration-200 whitespace-nowrap">{{ __('Dashboard') }}</span>
                        <!-- Tooltip -->
                        <div x-show="!sidebarExpanded" class="absolute hidden group-hover:block z-50 bg-slate-900/95 backdrop-blur-md text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl border border-slate-700/50 shadow-2xl pointer-events-none whitespace-nowrap ltr:left-full ltr:ml-4 rtl:right-full rtl:mr-4 top-1/2 -translate-y-1/2">
                            {{ __('Dashboard') }}
                        </div>
                    </a>
                @endif

                <!-- Group 2: Operations [Collapsible] -->
                @if(auth()->user()->hasPermission('pos.view') || auth()->user()->hasPermission('kitchen.view') || auth()->user()->hasPermission('tables.view'))
                    <div class="space-y-1">
                        <button @click="if (!sidebarExpanded) { sidebarExpanded = true; activeGroup = 'operations'; localStorage.setItem('sidebar_expanded', 'true'); } else { activeGroup = (activeGroup === 'operations' ? '' : 'operations'); }"
                            :class="sidebarExpanded ? 'justify-between px-4' : 'justify-center px-0'"
                            class="relative group w-full flex items-center gap-3 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-800/60 hover:text-slate-100 {{ (request()->routeIs('admin.pos.*') || request()->routeIs('admin.orders.*') || request()->routeIs('admin.kitchen.*') || request()->routeIs('admin.tables.*')) ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                            <div class="flex items-center" :class="sidebarExpanded ? 'gap-3' : ''">
                                <span class="text-base flex-shrink-0">🍽️</span>
                                <span x-show="sidebarExpanded" x-cloak class="transition-all duration-200 whitespace-nowrap">{{ __('Restaurant & POS Operations') }}</span>
                            </div>
                            <svg x-show="sidebarExpanded" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'operations' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                            <!-- Tooltip -->
                            <div x-show="!sidebarExpanded" class="absolute hidden group-hover:block z-50 bg-slate-900/95 backdrop-blur-md text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl border border-slate-700/50 shadow-2xl pointer-events-none whitespace-nowrap ltr:left-full ltr:ml-4 rtl:right-full rtl:mr-4 top-1/2 -translate-y-1/2">
                                {{ __('Restaurant & POS Operations') }}
                            </div>
                        </button>
                        <div x-show="activeGroup === 'operations' && sidebarExpanded" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                            @if(auth()->user()->hasPermission('pos.view'))
                                <a href="{{ route('admin.pos.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.pos.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">💻 {{ __('POS Cashier') }}</span>
                                </a>
                                <a href="{{ route('admin.orders.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.orders.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">🛍️ {{ __('Orders & Receipts') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('kitchen.view'))
                                <a href="{{ route('admin.kitchen.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.kitchen.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">👨‍🍳 {{ __('Kitchen Display') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('tables.view'))
                                <a href="{{ route('admin.tables.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.tables.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">🍽️ {{ __('Table Management') }}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Group 3: Menu & Digital QR [Collapsible] -->
                @if(auth()->user()->hasPermission('menu.categories') || auth()->user()->hasPermission('menu.items') || auth()->user()->hasPermission('menu.offers') || auth()->user()->hasPermission('menu.qr_manage'))
                    <div class="space-y-1">
                        <button @click="if (!sidebarExpanded) { sidebarExpanded = true; activeGroup = 'menu'; localStorage.setItem('sidebar_expanded', 'true'); } else { activeGroup = (activeGroup === 'menu' ? '' : 'menu'); }"
                            :class="sidebarExpanded ? 'justify-between px-4' : 'justify-center px-0'"
                            class="relative group w-full flex items-center gap-3 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-800/60 hover:text-slate-100 {{ (request()->routeIs('admin.categories.*') || request()->routeIs('admin.items.*') || request()->routeIs('admin.offers.*') || request()->routeIs('admin.qr-code.*')) ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                            <div class="flex items-center" :class="sidebarExpanded ? 'gap-3' : ''">
                                <span class="text-base flex-shrink-0">📂</span>
                                <span x-show="sidebarExpanded" x-cloak class="transition-all duration-200 whitespace-nowrap">{{ __('Menu & QR Management') }}</span>
                            </div>
                            <svg x-show="sidebarExpanded" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'menu' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                            <!-- Tooltip -->
                            <div x-show="!sidebarExpanded" class="absolute hidden group-hover:block z-50 bg-slate-900/95 backdrop-blur-md text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl border border-slate-700/50 shadow-2xl pointer-events-none whitespace-nowrap ltr:left-full ltr:ml-4 rtl:right-full rtl:mr-4 top-1/2 -translate-y-1/2">
                                {{ __('Menu & QR Management') }}
                            </div>
                        </button>
                        <div x-show="activeGroup === 'menu' && sidebarExpanded" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                            @if(auth()->user()->hasPermission('menu.categories'))
                                <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.categories.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">📁 {{ __('Categories') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('menu.items'))
                                <a href="{{ route('admin.items.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.items.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">🍔 {{ __('Menu Items') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('menu.offers'))
                                <a href="{{ route('admin.offers.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.offers.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">🏷️ {{ __('Offers & Promo') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('menu.qr_manage'))
                                <a href="{{ route('admin.qr-code.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.qr-code.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">📱 {{ __('QR Code') }}</span>
                                </a>
                            @endif
                            <a href="{{ route('menu.index') }}" target="_blank" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium text-slate-400 hover:text-slate-200 hover:bg-slate-800/40 transition-all">
                                <span class="whitespace-nowrap">👁️ {{ __('View QR Menu') }}</span>
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Group 4: Inventory & Procurement [Collapsible] -->
                @if(auth()->user()->hasPermission('inventory.view') || auth()->user()->hasPermission('suppliers.view'))
                    <div class="space-y-1">
                        <button @click="if (!sidebarExpanded) { sidebarExpanded = true; activeGroup = 'inventory'; localStorage.setItem('sidebar_expanded', 'true'); } else { activeGroup = (activeGroup === 'inventory' ? '' : 'inventory'); }"
                            :class="sidebarExpanded ? 'justify-between px-4' : 'justify-center px-0'"
                            class="relative group w-full flex items-center gap-3 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-800/60 hover:text-slate-100 {{ (request()->routeIs('admin.inventory.*') || request()->routeIs('admin.suppliers.*')) ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                            <div class="flex items-center" :class="sidebarExpanded ? 'gap-3' : ''">
                                <span class="text-base flex-shrink-0">📦</span>
                                <span x-show="sidebarExpanded" x-cloak class="transition-all duration-200 whitespace-nowrap">{{ __('Inventory & Suppliers') }}</span>
                            </div>
                            <svg x-show="sidebarExpanded" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'inventory' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                            <!-- Tooltip -->
                            <div x-show="!sidebarExpanded" class="absolute hidden group-hover:block z-50 bg-slate-900/95 backdrop-blur-md text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl border border-slate-700/50 shadow-2xl pointer-events-none whitespace-nowrap ltr:left-full ltr:ml-4 rtl:right-full rtl:mr-4 top-1/2 -translate-y-1/2">
                                {{ __('Inventory & Suppliers') }}
                            </div>
                        </button>
                        <div x-show="activeGroup === 'inventory' && sidebarExpanded" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                            @if(auth()->user()->hasPermission('inventory.view'))
                                <a href="{{ route('admin.inventory.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.inventory.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">📦 {{ __('Inventory & Recipes') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('suppliers.view'))
                                <a href="{{ route('admin.suppliers.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.suppliers.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">🚚 {{ __('Purchasing & Suppliers') }}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Group 5: Finance & Treasury [Collapsible] -->
                @if(auth()->user()->hasPermission('shifts.view_reports') || auth()->user()->hasPermission('reports.financial_view'))
                    <div class="space-y-1">
                        <button @click="if (!sidebarExpanded) { sidebarExpanded = true; activeGroup = 'finance'; localStorage.setItem('sidebar_expanded', 'true'); } else { activeGroup = (activeGroup === 'finance' ? '' : 'finance'); }"
                            :class="sidebarExpanded ? 'justify-between px-4' : 'justify-center px-0'"
                            class="relative group w-full flex items-center gap-3 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-800/60 hover:text-slate-100 {{ (request()->routeIs('admin.shifts.*') || request()->routeIs('admin.reports.*')) ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                            <div class="flex items-center" :class="sidebarExpanded ? 'gap-3' : ''">
                                <span class="text-base flex-shrink-0">💵</span>
                                <span x-show="sidebarExpanded" x-cloak class="transition-all duration-200 whitespace-nowrap">{{ __('Finance & Accounts') }}</span>
                            </div>
                            <svg x-show="sidebarExpanded" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'finance' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                            <!-- Tooltip -->
                            <div x-show="!sidebarExpanded" class="absolute hidden group-hover:block z-50 bg-slate-900/95 backdrop-blur-md text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl border border-slate-700/50 shadow-2xl pointer-events-none whitespace-nowrap ltr:left-full ltr:ml-4 rtl:right-full rtl:mr-4 top-1/2 -translate-y-1/2">
                                {{ __('Finance & Accounts') }}
                            </div>
                        </button>
                        <div x-show="activeGroup === 'finance' && sidebarExpanded" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                            @if(auth()->user()->hasPermission('shifts.view_reports'))
                                <a href="{{ route('admin.shifts.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.shifts.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">💵 {{ __('Shifts & Expenses') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('reports.financial_view'))
                                <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.reports.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">📊 {{ __('Financial Reports & Accounting') }}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Group 5.5: HR & Payroll [Collapsible] -->
                @if(auth()->user()->hasPermission('hr.employees') || auth()->user()->hasPermission('hr.attendance') || auth()->user()->hasPermission('hr.adjustments') || auth()->user()->hasPermission('hr.payroll'))
                    <div class="space-y-1">
                        <button @click="if (!sidebarExpanded) { sidebarExpanded = true; activeGroup = 'hr'; localStorage.setItem('sidebar_expanded', 'true'); } else { activeGroup = (activeGroup === 'hr' ? '' : 'hr'); }"
                            :class="sidebarExpanded ? 'justify-between px-4' : 'justify-center px-0'"
                            class="relative group w-full flex items-center gap-3 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-800/60 hover:text-slate-100 {{ request()->routeIs('admin.hr.*') ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                            <div class="flex items-center" :class="sidebarExpanded ? 'gap-3' : ''">
                                <span class="text-base flex-shrink-0">💼</span>
                                <span x-show="sidebarExpanded" x-cloak class="transition-all duration-200 whitespace-nowrap">{{ __('HR & Payroll') }}</span>
                            </div>
                            <svg x-show="sidebarExpanded" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'hr' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                            <!-- Tooltip -->
                            <div x-show="!sidebarExpanded" class="absolute hidden group-hover:block z-50 bg-slate-900/95 backdrop-blur-md text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl border border-slate-700/50 shadow-2xl pointer-events-none whitespace-nowrap ltr:left-full ltr:ml-4 rtl:right-full rtl:mr-4 top-1/2 -translate-y-1/2">
                                {{ __('HR & Payroll') }}
                            </div>
                        </button>
                        <div x-show="activeGroup === 'hr' && sidebarExpanded" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                            @if(auth()->user()->hasPermission('hr.employees'))
                                <a href="{{ route('admin.hr.employees.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.hr.employees.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">👤 {{ __('Employee Directory') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('hr.attendance'))
                                <a href="{{ route('admin.hr.attendance.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.hr.attendance.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">📅 {{ __('Attendance & Shifts') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('hr.adjustments'))
                                <a href="{{ route('admin.hr.adjustments.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.hr.adjustments.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">💸 {{ __('Advances & Adjustments') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('hr.payroll'))
                                <a href="{{ route('admin.hr.payroll.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.hr.payroll.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">🧾 {{ __('Payroll Ledger') }}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Group 6: CRM & Staff [Collapsible] -->
                @if(auth()->user()->hasPermission('crm.view') || auth()->user()->hasPermission('users.manage'))
                    <div class="space-y-1">
                        <button @click="if (!sidebarExpanded) { sidebarExpanded = true; activeGroup = 'crm'; localStorage.setItem('sidebar_expanded', 'true'); } else { activeGroup = (activeGroup === 'crm' ? '' : 'crm'); }"
                            :class="sidebarExpanded ? 'justify-between px-4' : 'justify-center px-0'"
                            class="relative group w-full flex items-center gap-3 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-800/60 hover:text-slate-100 {{ (request()->routeIs('admin.crm.*') || request()->routeIs('admin.users.*')) ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                            <div class="flex items-center" :class="sidebarExpanded ? 'gap-3' : ''">
                                <span class="text-base flex-shrink-0">👥</span>
                                <span x-show="sidebarExpanded" x-cloak class="transition-all duration-200 whitespace-nowrap">{{ __('Customers & Staff') }}</span>
                            </div>
                            <svg x-show="sidebarExpanded" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'crm' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                            <!-- Tooltip -->
                            <div x-show="!sidebarExpanded" class="absolute hidden group-hover:block z-50 bg-slate-900/95 backdrop-blur-md text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl border border-slate-700/50 shadow-2xl pointer-events-none whitespace-nowrap ltr:left-full ltr:ml-4 rtl:right-full rtl:mr-4 top-1/2 -translate-y-1/2">
                                {{ __('Customers & Staff') }}
                            </div>
                        </button>
                        <div x-show="activeGroup === 'crm' && sidebarExpanded" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                            @if(auth()->user()->hasPermission('crm.view'))
                                <a href="{{ route('admin.crm.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.crm.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">👥 {{ __('Customer CRM') }}</span>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission('users.manage'))
                                <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.users.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                    <span class="whitespace-nowrap">🔐 {{ __('Staff & Roles') }}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Group 7: System Settings (Single Link) -->
                @if(auth()->user()->hasPermission('users.manage'))
                    <a href="{{ route('admin.settings.edit') }}"
                        :class="sidebarExpanded ? 'justify-start px-4' : 'justify-center px-0'"
                        class="relative group flex items-center gap-3 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.settings.*') ? 'bg-amber-500 text-slate-900 font-bold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-slate-100' }}">
                        <span class="text-base flex-shrink-0">⚙️</span>
                        <span x-show="sidebarExpanded" x-cloak class="transition-all duration-200 whitespace-nowrap">{{ __('Settings') }}</span>
                        <!-- Tooltip -->
                        <div x-show="!sidebarExpanded" class="absolute hidden group-hover:block z-50 bg-slate-900/95 backdrop-blur-md text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl border border-slate-700/50 shadow-2xl pointer-events-none whitespace-nowrap ltr:left-full ltr:ml-4 rtl:right-full rtl:mr-4 top-1/2 -translate-y-1/2">
                            {{ __('Settings') }}
                        </div>
                    </a>
                @endif
            @endif
        </nav>

        <div class="p-4 border-t border-slate-800 space-y-3 transition-all duration-300" :class="sidebarExpanded ? '' : 'flex flex-col items-center justify-center'">
            <div x-show="sidebarExpanded" x-cloak class="flex items-center justify-between w-full">
                <a href="{{ route('admin.profile.edit') }}" class="text-xs text-slate-400 hover:text-amber-400 transition-colors truncate flex items-center gap-1">
                    👤 {{ auth()->user()->name ?? 'Admin' }}
                </a>
                @if(app()->getLocale() == 'ar')
                    <a href="{{ route('lang.switch', 'en') }}" class="text-[10px] font-bold py-1 px-2 rounded bg-slate-800 hover:bg-slate-700 text-amber-400">{{ __('EN') }}</a>
                @else
                    <a href="{{ route('lang.switch', 'ar') }}" class="text-[10px] font-bold py-1 px-2 rounded bg-slate-800 hover:bg-slate-700 text-amber-400">العربية</a>
                @endif
            </div>
            <form action="{{ route('admin.logout') }}" method="POST" class="relative group w-full flex justify-center">
                @csrf
                <button type="submit" :class="sidebarExpanded ? 'w-full px-4 py-2' : 'w-10 h-10 py-0 px-0 flex items-center justify-center'" class="text-center text-xs font-semibold rounded-xl border border-rose-500/30 hover:bg-rose-500 hover:text-white transition-all text-rose-400 flex items-center justify-center">
                    <span class="text-base flex-shrink-0">🚪</span>
                    <span x-show="sidebarExpanded" x-cloak class="ltr:ml-2 rtl:mr-2 whitespace-nowrap">{{ __('Logout') }}</span>
                </button>
                <div x-show="!sidebarExpanded" class="absolute hidden group-hover:block z-50 bg-slate-900/95 backdrop-blur-md text-slate-200 text-xs font-semibold px-3 py-2 rounded-xl border border-slate-700/50 shadow-2xl pointer-events-none whitespace-nowrap ltr:left-full ltr:ml-4 rtl:right-full rtl:mr-4 top-1/2 -translate-y-1/2">
                    {{ __('Logout') }}
                </div>
            </form>
        </div>
    </aside>

    <!-- Mobile Sidebar -->
    <div x-show="sidebarOpen" class="fixed inset-0 z-40 md:hidden" style="display: none;">
        <div @click="sidebarOpen = false" class="fixed inset-0 bg-black/60 backdrop-blur-sm"></div>
        <aside class="w-64 fixed inset-y-0 ltr:left-0 rtl:right-0 z-50 flex flex-col bg-slate-900 ltr:border-r rtl:border-l border-slate-800 p-6 shadow-2xl">
            <div class="flex items-center justify-between pb-6 border-b border-slate-800">
                <a href="{{ route('admin.dashboard') }}" class="text-md font-extrabold bg-gradient-to-r from-amber-400 to-amber-200 bg-clip-text text-transparent flex items-center gap-2 hover:opacity-90 transition-opacity">
                    @if(!empty($settings['site_logo']))
                        <img src="{{ asset('storage/' . $settings['site_logo']) }}" class="w-6 h-6 rounded-full object-cover" alt="{{ __('Logo') }}">
                    @endif
                    {{ auth()->user()->name ?? 'Admin' }}
                </a>
                <button @click="sidebarOpen = false" class="text-slate-400 hover:text-slate-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <nav class="flex-grow py-6 space-y-1 overflow-y-auto" x-data="{ activeGroup: '{{ $activeGroup }}' }">
                @if(auth()->user()->role === 'kitchen')
                    <a href="{{ route('admin.kitchen.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.kitchen.*') ? 'bg-amber-500 text-slate-900' : 'text-slate-400 hover:bg-slate-800' }}">👨‍🍳 {{ __('Kitchen Display') }}</a>
                @else
                    <!-- Group 1: General (Single Link) -->
                    @if(auth()->user()->hasPermission('reports.financial_view'))
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-amber-500 text-slate-900' : 'text-slate-400 hover:bg-slate-800' }}">📊 {{ __('Dashboard') }}</a>
                    @endif

                    <!-- Group 2: Operations [Collapsible] -->
                    @if(auth()->user()->hasPermission('pos.view') || auth()->user()->hasPermission('kitchen.view') || auth()->user()->hasPermission('tables.view'))
                        <div class="space-y-1">
                            <button @click="activeGroup = (activeGroup === 'operations' ? '' : 'operations')" class="w-full flex items-center justify-between gap-3 px-4 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-850/60 hover:text-slate-100 {{ (request()->routeIs('admin.pos.*') || request()->routeIs('admin.kitchen.*') || request()->routeIs('admin.tables.*')) ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                                <div class="flex items-center gap-3">
                                    <span>🍽️</span>
                                    <span>{{ __('Restaurant & POS Operations') }}</span>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'operations' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="activeGroup === 'operations'" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                                @if(auth()->user()->hasPermission('pos.view'))
                                    <a href="{{ route('admin.pos.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.pos.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">💻 {{ __('POS Cashier') }}</a>
                                @endif
                                @if(auth()->user()->hasPermission('kitchen.view'))
                                    <a href="{{ route('admin.kitchen.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.kitchen.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">👨‍🍳 {{ __('Kitchen Display') }}</a>
                                @endif
                                @if(auth()->user()->hasPermission('tables.view'))
                                    <a href="{{ route('admin.tables.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.tables.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">🍽️ {{ __('Table Management') }}</a>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Group 3: Menu & Digital QR [Collapsible] -->
                    @if(auth()->user()->hasPermission('menu.categories') || auth()->user()->hasPermission('menu.items') || auth()->user()->hasPermission('menu.offers') || auth()->user()->hasPermission('menu.qr_manage'))
                        <div class="space-y-1">
                            <button @click="activeGroup = (activeGroup === 'menu' ? '' : 'menu')" class="w-full flex items-center justify-between gap-3 px-4 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-850/60 hover:text-slate-100 {{ (request()->routeIs('admin.categories.*') || request()->routeIs('admin.items.*') || request()->routeIs('admin.offers.*') || request()->routeIs('admin.qr-code.*')) ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                                <div class="flex items-center gap-3">
                                    <span>📂</span>
                                    <span>{{ __('Menu & QR Management') }}</span>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'menu' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="activeGroup === 'menu'" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                                @if(auth()->user()->hasPermission('menu.categories'))
                                    <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.categories.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">📁 {{ __('Categories') }}</a>
                                @endif
                                @if(auth()->user()->hasPermission('menu.items'))
                                    <a href="{{ route('admin.items.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.items.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">🍔 {{ __('Menu Items') }}</a>
                                @endif
                                @if(auth()->user()->hasPermission('menu.offers'))
                                    <a href="{{ route('admin.offers.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.offers.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">🏷️ {{ __('Offers & Promo') }}</a>
                                @endif
                                @if(auth()->user()->hasPermission('menu.qr_manage'))
                                    <a href="{{ route('admin.qr-code.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.qr-code.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">📱 {{ __('QR Code') }}</a>
                                @endif
                                <a href="{{ route('menu.index') }}" target="_blank" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 transition-all">👁️ {{ __('View QR Menu') }}</a>
                            </div>
                        </div>
                    @endif

                    <!-- Group 4: Inventory & Procurement [Collapsible] -->
                    @if(auth()->user()->hasPermission('inventory.view') || auth()->user()->hasPermission('suppliers.view'))
                        <div class="space-y-1">
                            <button @click="activeGroup = (activeGroup === 'inventory' ? '' : 'inventory')" class="w-full flex items-center justify-between gap-3 px-4 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-855/60 hover:text-slate-100 {{ (request()->routeIs('admin.inventory.*') || request()->routeIs('admin.suppliers.*')) ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                                <div class="flex items-center gap-3">
                                    <span>📦</span>
                                    <span>{{ __('Inventory & Suppliers') }}</span>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'inventory' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="activeGroup === 'inventory'" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                                @if(auth()->user()->hasPermission('inventory.view'))
                                    <a href="{{ route('admin.inventory.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.inventory.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">📦 {{ __('Inventory & Recipes') }}</a>
                                @endif
                                @if(auth()->user()->hasPermission('suppliers.view'))
                                    <a href="{{ route('admin.suppliers.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.suppliers.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-855/45 hover:text-slate-100' }}">🚚 {{ __('Purchasing & Suppliers') }}</a>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Group 5: Finance & Treasury [Collapsible] -->
                    @if(auth()->user()->hasPermission('shifts.view_reports') || auth()->user()->hasPermission('reports.financial_view'))
                        <div class="space-y-1">
                            <button @click="activeGroup = (activeGroup === 'finance' ? '' : 'finance')" class="w-full flex items-center justify-between gap-3 px-4 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-850/60 hover:text-slate-100 {{ (request()->routeIs('admin.shifts.*') || request()->routeIs('admin.reports.*')) ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                                <div class="flex items-center gap-3">
                                    <span>💵</span>
                                    <span>{{ __('Finance & Accounts') }}</span>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'finance' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="activeGroup === 'finance'" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                                @if(auth()->user()->hasPermission('shifts.view_reports'))
                                    <a href="{{ route('admin.shifts.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.shifts.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">💵 {{ __('Shifts & Expenses') }}</a>
                                @endif
                                @if(auth()->user()->hasPermission('reports.financial_view'))
                                     <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.reports.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">📊 {{ __('Financial Reports & Accounting') }}</a>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Group 5.5: HR & Payroll [Collapsible] -->
                    @if(auth()->user()->hasPermission('hr.employees') || auth()->user()->hasPermission('hr.attendance') || auth()->user()->hasPermission('hr.adjustments') || auth()->user()->hasPermission('hr.payroll'))
                        <div class="space-y-1">
                            <button @click="activeGroup = (activeGroup === 'hr' ? '' : 'hr')" class="w-full flex items-center justify-between gap-3 px-4 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-850/60 hover:text-slate-100 {{ request()->routeIs('admin.hr.*') ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                                <div class="flex items-center gap-3">
                                    <span>💼</span>
                                    <span>{{ __('HR & Payroll') }}</span>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'hr' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="activeGroup === 'hr'" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                                @if(auth()->user()->hasPermission('hr.employees'))
                                    <a href="{{ route('admin.hr.employees.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.hr.employees.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">👤 {{ __('Employee Directory') }}</a>
                                @endif
                                @if(auth()->user()->hasPermission('hr.attendance'))
                                    <a href="{{ route('admin.hr.attendance.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.hr.attendance.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">📅 {{ __('Attendance & Shifts') }}</a>
                                 @endif
                                @if(auth()->user()->hasPermission('hr.adjustments'))
                                    <a href="{{ route('admin.hr.adjustments.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.hr.adjustments.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">💸 {{ __('Advances & Adjustments') }}</a>
                                @endif
                                @if(auth()->user()->hasPermission('hr.payroll'))
                                    <a href="{{ route('admin.hr.payroll.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.hr.payroll.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">🧾 {{ __('Payroll Ledger') }}</a>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Group 6: CRM & Staff [Collapsible] -->
                    @if(auth()->user()->hasPermission('crm.view') || auth()->user()->hasPermission('users.manage'))
                        <div class="space-y-1">
                            <button @click="activeGroup = (activeGroup === 'crm' ? '' : 'crm')" class="w-full flex items-center justify-between gap-3 px-4 py-2 rounded-xl text-sm font-semibold transition-all hover:bg-slate-850/60 hover:text-slate-100 {{ (request()->routeIs('admin.crm.*') || request()->routeIs('admin.users.*')) ? 'bg-slate-800/50 text-amber-400 font-bold' : 'text-slate-400' }}">
                                <div class="flex items-center gap-3">
                                    <span>👥</span>
                                    <span>{{ __('Customers & Staff') }}</span>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-400 transition-transform duration-200" :class="activeGroup === 'crm' ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="activeGroup === 'crm'" x-cloak class="ltr:pl-6 rtl:pr-6 space-y-1 mt-1 transition-all duration-200">
                                @if(auth()->user()->hasPermission('crm.view'))
                                    <a href="{{ route('admin.crm.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.crm.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">👥 {{ __('Customer CRM') }}</a>
                                @endif
                                @if(auth()->user()->hasPermission('users.manage'))
                                    <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.users.*') ? 'bg-amber-500/20 text-amber-400 font-bold border-l-2 rtl:border-r-2 border-amber-500' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-850/45 hover:text-slate-100' }}">🔐 {{ __('Staff & Roles') }}</a>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Group 7: System Settings (Single Link) -->
                    @if(auth()->user()->hasPermission('users.manage'))
                        <a href="{{ route('admin.settings.edit') }}" class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ request()->routeIs('admin.settings.*') ? 'bg-amber-500 text-slate-900' : 'text-slate-400 hover:bg-slate-800' }}">⚙️ {{ __('Settings') }}</a>
                    @endif
                @endif
            </nav>
            <div class="border-t border-slate-800 pt-4 space-y-3">
                <div class="flex items-center justify-between">
                    <a href="{{ route('admin.profile.edit') }}" class="text-xs text-slate-400 hover:text-amber-400 transition-colors truncate flex items-center gap-1">
                        👤 {{ auth()->user()->name ?? 'Admin' }}
                    </a>
                    @if(app()->getLocale() == 'ar')
                        <a href="{{ route('lang.switch', 'en') }}" class="text-[10px] font-bold py-1 px-2 rounded bg-slate-800 text-amber-400">{{ __('EN') }}</a>
                    @else
                        <a href="{{ route('lang.switch', 'ar') }}" class="text-[10px] font-bold py-1 px-2 rounded bg-slate-800 text-amber-400">العربية</a>
                    @endif
                </div>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-center text-xs font-semibold py-2 px-4 rounded-xl border border-rose-500/30 hover:bg-rose-500 hover:text-white transition-all text-rose-400">{{ __('Logout') }}</button>
                </form>
            </div>
        </aside>
    </div>

    <!-- Layout Main Wrapper -->
    <div :class="sidebarExpanded ? 'ltr:md:pl-64 rtl:md:pr-64' : 'ltr:md:pl-20 rtl:md:pr-20'" class="flex-grow flex flex-col min-w-0 min-h-screen transition-all duration-300">
        
        <!-- Admin Top Navigation Bar -->
        <header class="sidebar-glass px-6 py-3.5 flex items-center justify-between shadow-md sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="md:hidden text-slate-400 hover:text-slate-100 p-1 rounded-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <div class="hidden md:flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <h2 class="text-xs font-bold text-slate-300 uppercase tracking-wider">
                        @if(auth()->user()->role === 'kitchen')
                            {{ __('Kitchen Panel') }}
                        @elseif(auth()->user()->role === 'captain')
                            {{ __('Captain Panel') }}
                        @else
                            {{ __('Admin Control Panel') }}
                        @endif
                    </h2>
                </div>
            </div>

            <!-- Top Nav Language Switcher & Profile -->
            <div class="flex items-center gap-3 md:gap-4">
                <!-- Theme Switcher Toggle Button -->
                <div x-data="themeSwitcher()" class="relative">
                    <button @click="toggleTheme()" 
                        class="p-2 rounded-xl bg-slate-800/90 hover:bg-slate-700/80 border border-slate-700/60 text-slate-300 hover:text-amber-400 font-bold text-xs shadow-md transition-all active:scale-95 cursor-pointer flex items-center justify-center"
                        :title="theme === 'light' ? '{{ __('Switch to Dark Mode') }}' : '{{ __('Switch to Light Mode') }}'">
                        <template x-if="theme === 'dark'">
                            <span class="text-amber-400 text-base leading-none">☀️</span>
                        </template>
                        <template x-if="theme === 'light'">
                            <span class="text-indigo-500 text-base leading-none">🌙</span>
                        </template>
                    </button>
                </div>

                <!-- Sleek Language Switcher Dropdown -->
                <div x-data="{ langOpen: false }" class="relative">
                    <button @click="langOpen = !langOpen" 
                        class="p-2 rounded-xl bg-slate-800/90 hover:bg-slate-700/80 border border-slate-700/60 text-slate-300 hover:text-amber-400 font-bold text-xs shadow-md transition-all active:scale-95 cursor-pointer flex items-center justify-center"
                        title="{{ __('Switch Language') }}">
                        <span class="text-base leading-none">🌐</span>
                    </button>

                    <div x-show="langOpen" @click.outside="langOpen = false" x-cloak class="absolute ltr:right-0 rtl:left-0 mt-2 w-36 bg-slate-900 border border-slate-800 rounded-xl shadow-2xl py-1.5 z-50 text-xs font-semibold" style="display: none;">
                        <a href="{{ route('lang.switch', 'ar') }}" class="flex items-center justify-between px-4 py-2 hover:bg-slate-800 text-slate-200 transition-colors {{ app()->getLocale() == 'ar' ? 'text-amber-400 font-bold bg-slate-800/50' : '' }}">
                            <span>🇸🇦 {{ __('Arabic') }}</span>
                            @if(app()->getLocale() == 'ar')<span>✓</span>@endif
                        </a>
                        <a href="{{ route('lang.switch', 'en') }}" class="flex items-center justify-between px-4 py-2 hover:bg-slate-800 text-slate-200 transition-colors {{ app()->getLocale() == 'en' ? 'text-amber-400 font-bold bg-slate-800/50' : '' }}">
                            <span>🇬🇧 {{ __('English') }}</span>
                            @if(app()->getLocale() == 'en')<span>✓</span>@endif
                        </a>
                    </div>
                </div>

                <!-- Real-time Notifications Hub Dropdown -->
                <div x-data="adminNotificationsHub()" class="relative">
                    <button @click="open = !open" 
                        class="relative p-2.5 rounded-xl bg-slate-800/90 hover:bg-slate-700/80 border border-slate-700/60 text-slate-300 hover:text-amber-400 transition-all shadow-md active:scale-95 flex items-center justify-center cursor-pointer"
                        :class="totalUnreadCount > 0 ? 'border-amber-500/50 text-amber-400 shadow-lg shadow-amber-500/20' : ''"
                        :title="'{{ __('Notifications') }} (' + totalUnreadCount + ')'"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 transition-transform" :class="totalUnreadCount > 0 ? 'animate-bounce text-amber-400' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span x-show="totalUnreadCount > 0" 
                            class="absolute -top-1.5 -right-1.5 min-w-5 h-5 px-1.5 rounded-full bg-rose-500 text-white font-extrabold text-[10px] flex items-center justify-center border border-slate-900 shadow animate-pulse"
                            x-text="totalUnreadCount > 99 ? '99+' : totalUnreadCount"
                            x-cloak
                        ></span>
                    </button>

                    <!-- Dropdown Panel -->
                    <div x-show="open" @click.outside="open = false" x-cloak 
                        class="absolute ltr:right-0 rtl:left-0 mt-2 w-80 sm:w-96 bg-slate-900/95 backdrop-blur-md border border-slate-800 rounded-2xl shadow-2xl overflow-hidden z-50 text-xs transition-all duration-300"
                        style="display: none;"
                    >
                        <!-- Header -->
                        <div class="px-4 py-3 bg-slate-850/60 border-b border-slate-800 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-slate-100 flex items-center gap-1.5">
                                    <span>🔔</span> <span>{{ __('Notifications Hub') }}</span>
                                </span>
                                <span x-show="totalUnreadCount > 0" class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 border border-rose-500/30 text-[10px] font-extrabold" x-text="totalUnreadCount + ' {{ __('new') }}'"></span>
                            </div>
                            
                            <div class="flex items-center gap-1.5">
                                <!-- Sound Toggle Button -->
                                <button type="button" 
                                        @click="toggleSound()" 
                                        class="p-1.5 rounded-lg border text-xs transition-all flex items-center justify-center cursor-pointer"
                                        :class="soundEnabled ? 'bg-amber-500/20 text-amber-300 border-amber-500/40 hover:bg-amber-500/30' : 'bg-slate-800 text-slate-400 border-slate-700'"
                                        :title="soundEnabled ? '{{ __('Audio alerts enabled') }}' : '{{ __('Audio alerts disabled') }}'">
                                    <span x-text="soundEnabled ? '🔔' : '🔕'"></span>
                                </button>
                                
                                <!-- Mark All Read Button -->
                                <button type="button" 
                                        x-show="totalUnreadCount > 0"
                                        @click="markAllAsRead()" 
                                        class="px-2 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-[10px] font-bold transition-all cursor-pointer">
                                    {{ __('Mark all as read') }}
                                </button>
                            </div>
                        </div>

                        <!-- Filter Tabs -->
                        <div class="flex border-b border-slate-800 bg-slate-950/40 px-2 pt-1 gap-1">
                            <button type="button" @click="activeTab = 'all'" 
                                    class="px-3 py-1.5 text-[11px] font-bold rounded-t-lg transition-all border-b-2 flex items-center gap-1 cursor-pointer"
                                    :class="activeTab === 'all' ? 'border-amber-400 text-amber-300 bg-slate-900/60' : 'border-transparent text-slate-400 hover:text-slate-200'">
                                <span>{{ __('All') }}</span>
                                <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-slate-800 text-slate-300" x-text="activeOrders.length + tableCalls.length"></span>
                            </button>
                            <button type="button" @click="activeTab = 'orders'" 
                                    class="px-3 py-1.5 text-[11px] font-bold rounded-t-lg transition-all border-b-2 flex items-center gap-1 cursor-pointer"
                                    :class="activeTab === 'orders' ? 'border-amber-400 text-amber-300 bg-slate-900/60' : 'border-transparent text-slate-400 hover:text-slate-200'">
                                <span>🛒 {{ __('Orders') }}</span>
                                <span x-show="unreadOrdersCount > 0" class="text-[10px] px-1.5 py-0.2 rounded-full bg-rose-500 text-white font-extrabold" x-text="unreadOrdersCount"></span>
                            </button>
                            <button type="button" @click="activeTab = 'tables'" 
                                    class="px-3 py-1.5 text-[11px] font-bold rounded-t-lg transition-all border-b-2 flex items-center gap-1 cursor-pointer"
                                    :class="activeTab === 'tables' ? 'border-amber-400 text-amber-300 bg-slate-900/60' : 'border-transparent text-slate-400 hover:text-slate-200'">
                                <span>🛎️ {{ __('Table Calls') }}</span>
                                <span x-show="tableCalls.length > 0" class="text-[10px] px-1.5 py-0.2 rounded-full bg-rose-500 text-white font-extrabold" x-text="tableCalls.length"></span>
                            </button>
                        </div>
                        
                        <!-- Notifications Feed List -->
                        <div class="max-h-80 overflow-y-auto divide-y divide-slate-800/80">
                            <!-- Empty State -->
                            <template x-if="visibleCount === 0">
                                <div class="p-8 text-center text-slate-500 space-y-1">
                                    <span class="text-3xl block mb-2">🎉</span>
                                    <p class="font-bold text-slate-300 text-xs">{{ __('No new notifications') }}</p>
                                    <p class="text-[10px] text-slate-500">{{ __('Real-time alerts for customer & POS orders will appear here.') }}</p>
                                </div>
                            </template>
                            
                            <!-- Table Calls -->
                            <template x-if="activeTab === 'all' || activeTab === 'tables'">
                                <template x-for="call in tableCalls" :key="'call-' + call.id">
                                    <div class="p-3 bg-rose-500/5 hover:bg-rose-500/10 flex items-center justify-between gap-2.5 transition-colors border-l-2 border-rose-500">
                                        <div class="flex items-start gap-2.5 min-w-0">
                                            <span class="text-xl shrink-0 mt-0.5 animate-pulse">🛎️</span>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="font-extrabold text-slate-100">{{ __('Table') }} #<span x-text="call.table_number"></span></span>
                                                    <span class="px-1.5 py-0.2 rounded bg-rose-500/20 text-rose-300 text-[9px] font-bold">{{ __('Service Call') }}</span>
                                                </div>
                                                <p class="text-[10px] text-slate-400 mt-0.5 truncate">
                                                    <span x-text="call.floor_name"></span>
                                                    <span x-show="call.time_ago" class="opacity-75"> • <span x-text="call.time_ago"></span></span>
                                                </p>
                                            </div>
                                        </div>
                                        <button @click="dismissTableCall(call.id)" 
                                            class="px-2.5 py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500 text-emerald-300 hover:text-slate-950 font-bold text-[10px] transition-all border border-emerald-500/30 flex items-center gap-1 shrink-0 active:scale-95 cursor-pointer">
                                            <span>✓</span>
                                            <span>{{ __('Done') }}</span>
                                        </button>
                                    </div>
                                </template>
                            </template>

                            <!-- Orders Feed -->
                            <template x-if="activeTab === 'all' || activeTab === 'orders'">
                                <template x-for="order in activeOrders" :key="'order-' + order.id">
                                    <div class="p-3 hover:bg-slate-800/40 transition-colors flex items-start justify-between gap-2.5"
                                         :class="{
                                            'bg-amber-500/5 border-l-2 border-amber-500': isOrderUnread(order.id),
                                            'opacity-75': !isOrderUnread(order.id)
                                         }">
                                        
                                        <div class="min-w-0 flex-grow space-y-1">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-mono font-extrabold text-amber-400 text-xs" x-text="order.order_number"></span>
                                                
                                                <!-- Source Badge (Customer or POS) -->
                                                <template x-if="order.source === 'customer'">
                                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                                                        📱 {{ __('Customer Order') }}
                                                    </span>
                                                </template>
                                                <template x-if="order.source === 'pos'">
                                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-purple-500/20 text-purple-300 border border-purple-500/30">
                                                        💻 {{ __('POS / Cashier') }}
                                                    </span>
                                                </template>

                                                <!-- Type badge -->
                                                <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-slate-800 text-slate-300 border border-slate-700" x-text="order.type_label"></span>
                                                
                                                <!-- Unread Dot -->
                                                <span x-show="isOrderUnread(order.id)" class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                                            </div>

                                            <!-- Context Detail (Table, Token, or Delivery) -->
                                            <p class="text-[11px] font-semibold text-slate-200" x-text="order.context_detail"></p>

                                            <!-- Financial & Items summary -->
                                            <div class="text-[10px] text-slate-400 flex items-center gap-2">
                                                <span class="font-bold text-emerald-400" x-text="order.total_amount + ' ' + order.currency"></span>
                                                <span>•</span>
                                                <span x-text="order.items_count + ' {{ __('items') }}'"></span>
                                                <span>•</span>
                                                <span class="text-slate-400" x-text="order.time_ago || order.created_time"></span>
                                            </div>
                                        </div>

                                        <!-- Actions -->
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <a :href="'{{ route('admin.kitchen.index') }}'" 
                                               @click="markOrderAsRead(order.id)"
                                               class="px-2 py-1 rounded-lg bg-amber-500/15 hover:bg-amber-500/30 text-amber-300 border border-amber-500/30 text-[10px] font-bold transition-all flex items-center gap-1 active:scale-95"
                                               title="{{ __('View in Kitchen') }}">
                                                <span>👨‍🍳</span>
                                                <span class="hidden sm:inline">{{ __('Kitchen') }}</span>
                                            </a>
                                            <button type="button"
                                                    @click="dismissOrder(order.id)"
                                                    class="w-6 h-6 rounded-lg bg-slate-800/80 hover:bg-rose-500/20 text-slate-400 hover:text-rose-300 border border-slate-700/60 flex items-center justify-center text-xs transition-colors cursor-pointer"
                                                    title="{{ __('Dismiss') }}">
                                                ✕
                                            </button>
                                        </div>

                                    </div>
                                </template>
                            </template>
                        </div>

                        <!-- Footer -->
                        <div class="px-4 py-2 bg-slate-950/80 border-t border-slate-800/80 flex items-center justify-between text-[10px] text-slate-400">
                            <span class="flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                <span>{{ __('Live Updates Active (3.5s)') }}</span>
                            </span>
                            <button @click="testSound()" type="button" class="text-amber-400 hover:text-amber-300 font-semibold cursor-pointer">
                                🎵 {{ __('Test sound') }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="hidden sm:flex items-center gap-2 border-l rtl:border-r ltr:border-l border-slate-800 pl-3 rtl:pr-3">
                    <a href="{{ route('admin.profile.edit') }}" class="text-xs font-bold text-slate-300 hover:text-amber-400 transition-colors flex items-center gap-1">
                        👤 {{ auth()->user()->name ?? 'Admin' }}
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="flex-grow p-3 sm:p-6 md:p-8">
            <!-- Toast Alerts -->
            @if(session('success'))
                <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm font-semibold flex items-center gap-2 shadow-lg">
                    <span>✅</span> {{ session('success') }}
                </div>
            @endif

            @if(isset($errors) && $errors->any())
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

        function adminNotificationsHub() {
            return {
                open: false,
                activeTab: 'all',
                orders: [],
                tableCalls: [],
                lastKnownOrderIds: [],
                lastKnownCallIds: [],
                readOrderIds: [],
                dismissedOrderIds: [],
                soundEnabled: localStorage.getItem('admin_sound_alerts') !== 'false',
                pollInterval: null,
                isInitialized: false,

                get activeOrders() {
                    return this.orders.filter(o => !this.dismissedOrderIds.includes(o.id));
                },

                get unreadOrdersCount() {
                    return this.activeOrders.filter(o => !this.readOrderIds.includes(o.id)).length;
                },

                get totalUnreadCount() {
                    return this.unreadOrdersCount + this.tableCalls.length;
                },

                get visibleCount() {
                    if (this.activeTab === 'orders') return this.activeOrders.length;
                    if (this.activeTab === 'tables') return this.tableCalls.length;
                    return this.activeOrders.length + this.tableCalls.length;
                },

                init() {
                    try {
                        let savedRead = localStorage.getItem('admin_read_orders');
                        this.readOrderIds = savedRead ? JSON.parse(savedRead) : [];
                    } catch (e) {
                        this.readOrderIds = [];
                    }

                    try {
                        let savedDismissed = localStorage.getItem('admin_dismissed_orders');
                        this.dismissedOrderIds = savedDismissed ? JSON.parse(savedDismissed) : [];
                    } catch (e) {
                        this.dismissedOrderIds = [];
                    }

                    const unlockAudio = () => {
                        try {
                            const AudioCtx = window.AudioContext || window.webkitAudioContext;
                            if (AudioCtx) {
                                const ctx = new AudioCtx();
                                ctx.resume();
                            }
                        } catch (e) {}
                        window.removeEventListener('click', unlockAudio);
                        window.removeEventListener('touchstart', unlockAudio);
                    };
                    window.addEventListener('click', unlockAudio, { once: true });
                    window.addEventListener('touchstart', unlockAudio, { once: true });

                    this.fetchFeed();
                    this.initPusher();

                    // Fallback heartbeat (every 60s) instead of aggressive 3.5s polling
                    this.pollInterval = setInterval(() => {
                        this.fetchFeed();
                    }, 60000);
                },

                initPusher() {
                    try {
                        if (typeof Pusher === 'undefined') return;
                        const pusherKey = '{{ config('broadcasting.connections.pusher.key') }}';
                        const pusherCluster = '{{ config('broadcasting.connections.pusher.options.cluster') }}';
                        if (!pusherKey) return;

                        const pusher = new Pusher(pusherKey, {
                            cluster: pusherCluster,
                            forceTLS: true
                        });

                        const channel = pusher.subscribe('kitchen-orders');
                        channel.bind('OrderUpdated', () => {
                            this.fetchFeed();
                        });
                    } catch (e) {
                        console.error('Notification Pusher error:', e);
                    }
                },

                toggleSound() {
                    this.soundEnabled = !this.soundEnabled;
                    localStorage.setItem('admin_sound_alerts', this.soundEnabled ? 'true' : 'false');
                    if (this.soundEnabled) {
                        this.playChimeSound();
                    }
                },

                testSound() {
                    this.playChimeSound(true);
                },

                isOrderUnread(orderId) {
                    return !this.readOrderIds.includes(orderId);
                },

                markOrderAsRead(orderId) {
                    if (!this.readOrderIds.includes(orderId)) {
                        this.readOrderIds.push(orderId);
                        if (this.readOrderIds.length > 200) {
                            this.readOrderIds = this.readOrderIds.slice(-200);
                        }
                        localStorage.setItem('admin_read_orders', JSON.stringify(this.readOrderIds));
                    }
                },

                dismissOrder(orderId) {
                    if (!this.dismissedOrderIds.includes(orderId)) {
                        this.dismissedOrderIds.push(orderId);
                        if (this.dismissedOrderIds.length > 200) {
                            this.dismissedOrderIds = this.dismissedOrderIds.slice(-200);
                        }
                        localStorage.setItem('admin_dismissed_orders', JSON.stringify(this.dismissedOrderIds));
                    }
                },

                markAllAsRead() {
                    let allIds = this.activeOrders.map(o => o.id);
                    allIds.forEach(id => {
                        if (!this.readOrderIds.includes(id)) {
                            this.readOrderIds.push(id);
                        }
                    });
                    localStorage.setItem('admin_read_orders', JSON.stringify(this.readOrderIds));
                },

                async fetchFeed() {
                    try {
                        let response = await fetch("{{ route('admin.notifications.feed') }}", {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });

                        if (response.ok) {
                            let data = await response.json();
                            if (data.success) {
                                this.orders = data.orders || [];
                                this.tableCalls = data.table_calls || [];

                                const currentOrderIds = this.orders.map(o => o.id);
                                const currentCallIds = this.tableCalls.map(c => c.id);

                                if (this.isInitialized) {
                                    const hasNewOrder = currentOrderIds.some(id => !this.lastKnownOrderIds.includes(id));
                                    const hasNewCall = currentCallIds.some(id => !this.lastKnownCallIds.includes(id));

                                    if (hasNewOrder || hasNewCall) {
                                        this.playChimeSound();
                                    }
                                } else {
                                    this.isInitialized = true;
                                }

                                this.lastKnownOrderIds = currentOrderIds;
                                this.lastKnownCallIds = currentCallIds;
                            }
                        }
                    } catch (error) {
                        console.error("Error fetching notifications feed:", error);
                    }
                },

                async dismissTableCall(tableId) {
                    try {
                        let response = await fetch(`/admin/tables/${tableId}/dismiss-call`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Accept': 'application/json'
                            }
                        });
                        
                        if (response.ok) {
                            let data = await response.json();
                            if (data.success) {
                                this.tableCalls = this.tableCalls.filter(c => c.id !== tableId);
                                this.lastKnownCallIds = this.tableCalls.map(c => c.id);
                            }
                        }
                    } catch (error) {
                        console.error("Error dismissing table call:", error);
                    }
                },

                playChimeSound(force = false) {
                    if (!this.soundEnabled && !force) return;
                    try {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (!AudioCtx) return;
                        const ctx = new AudioCtx();
                        if (ctx.state === 'suspended') {
                            ctx.resume();
                        }
                        const now = ctx.currentTime;

                        // Modern 3-tone ascending melodic chime (C6 -> E6 -> G6)
                        const notes = [
                            { freq: 1046.50, start: 0.00, dur: 0.18, gain: 0.25 },
                            { freq: 1318.51, start: 0.12, dur: 0.22, gain: 0.30 },
                            { freq: 1567.98, start: 0.26, dur: 0.55, gain: 0.35 }
                        ];

                        notes.forEach(n => {
                            const osc = ctx.createOscillator();
                            const gain = ctx.createGain();
                            osc.type = 'sine';
                            osc.frequency.setValueAtTime(n.freq, now + n.start);

                            gain.gain.setValueAtTime(0.001, now + n.start);
                            gain.gain.linearRampToValueAtTime(n.gain, now + n.start + 0.02);
                            gain.gain.exponentialRampToValueAtTime(0.0001, now + n.start + n.dur);

                            osc.connect(gain);
                            gain.connect(ctx.destination);

                            osc.start(now + n.start);
                            osc.stop(now + n.start + n.dur);
                        });
                    } catch (e) {
                        console.warn("Audio chime error:", e);
                    }
                }
            };
        }

        function themeSwitcher() {
            return {
                theme: localStorage.getItem('admin_theme') || (document.documentElement.classList.contains('light') ? 'light' : 'dark'),
                init() {
                    this.applyTheme(this.theme);
                },
                toggleTheme() {
                    this.theme = this.theme === 'dark' ? 'light' : 'dark';
                    localStorage.setItem('admin_theme', this.theme);
                    this.applyTheme(this.theme);
                },
                applyTheme(theme) {
                    if (theme === 'light') {
                        document.documentElement.classList.add('light');
                        document.documentElement.classList.remove('dark');
                    } else {
                        document.documentElement.classList.add('dark');
                        document.documentElement.classList.remove('light');
                    }
                }
            };
        }
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then((reg) => console.log('[SW] Registered successfully:', reg.scope))
                    .catch((err) => console.warn('[SW] Registration failed:', err));
            });
        }
    </script>
</body>
</html>
