@extends('layouts.customer')

@section('content')
<div x-data="orderTracker('{{ $order->pickup_token ?: $order->id }}')" x-init="initTracker()" class="max-w-2xl mx-auto space-y-6">

    <!-- Order Header Card -->
    <div class="card-glass p-6 rounded-3xl border border-slate-800 text-center space-y-3 relative overflow-hidden shadow-2xl">
        <div class="flex flex-wrap items-center justify-center gap-2">
            <!-- Order Number (Shift / Daily Sequence) -->
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-sm font-bold font-mono shadow-sm">
                <span>🛍️ {{ __('Order #:') }}</span>
                <span class="text-base font-black text-amber-400" x-text="'#' + (order.order_number || order.id)"></span>
            </div>

            <!-- Tracking Code Token if available -->
            <template x-if="order.pickup_token">
                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-800/80 border border-slate-700/80 text-slate-300 text-xs font-mono">
                    <span class="text-slate-400">🔖 {{ __('Tracking Code:') }}</span>
                    <span class="font-bold text-amber-400" x-text="order.pickup_token"></span>
                </div>
            </template>
        </div>

        <h1 class="text-2xl font-black text-slate-100">
            {{ __('Order Progress') }}
        </h1>
        <p class="text-xs text-slate-400">
            {{ __('Real-time status updates from our kitchen staff.') }}
        </p>

        <!-- Dynamic Context Badge -->
        <div class="flex justify-center gap-2 pt-1">
            <template x-if="order.type === 'dine_in'">
                <span class="px-3 py-1 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/30 text-xs font-bold">
                    🍽️ {{ __('Table') }} <span x-text="order.table_number || 'N/A'"></span>
                </span>
            </template>
            <template x-if="order.type === 'takeaway'">
                <span class="px-3 py-1 rounded-xl bg-purple-500/20 text-purple-300 border border-purple-500/30 text-xs font-bold">
                    🥡 {{ __('Takeaway') }}
                </span>
            </template>
            <template x-if="order.type === 'delivery'">
                <div class="flex flex-col items-center gap-1.5">
                    <span class="px-3 py-1 rounded-xl bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 text-xs font-bold flex items-center gap-1">
                        🛵 {{ __('Delivery') }}
                        <template x-if="order.estimated_delivery_time">
                            <span class="font-normal text-amber-300">⏱️ <span x-text="formatDeliveryTime(order.estimated_delivery_time)"></span></span>
                        </template>
                    </span>
                    <template x-if="order.delivery_address">
                        <div class="text-[11px] text-slate-300 bg-slate-900/60 border border-slate-800 px-3 py-1 rounded-xl flex items-center gap-1 max-w-sm text-center">
                            <span class="text-cyan-400">📍</span>
                            <span x-text="order.delivery_address"></span>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <!-- Live Stepper / Progress Bar -->
    <div class="card-glass p-6 rounded-3xl border border-slate-800 space-y-6 shadow-xl">
        
        <div class="relative flex items-center justify-between">
            <!-- Progress Line Background -->
            <div class="absolute left-0 right-0 top-1/2 -translate-y-1/2 h-1.5 bg-slate-800 rounded-full z-0"></div>
            <!-- Dynamic Progress Fill -->
            <div class="absolute {{ app()->getLocale() === 'ar' ? 'right-0 bg-gradient-to-l' : 'left-0 bg-gradient-to-r' }} from-amber-500 via-amber-400 to-emerald-400 top-1/2 -translate-y-1/2 h-1.5 rounded-full z-0 transition-all duration-700"
                 :style="'width: ' + getProgressWidth()"></div>

            <!-- Step 1: Pending -->
            <div class="relative z-10 flex flex-col items-center gap-2">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-extrabold text-sm transition-all duration-500 border-2"
                     :class="getStepState(1) ? 'bg-amber-500 border-amber-400 text-slate-950 shadow-lg shadow-amber-500/30' : 'bg-slate-900 border-slate-700 text-slate-500'">
                    📝
                </div>
                <span class="text-[11px] font-bold" :class="getStepState(1) ? 'text-amber-400' : 'text-slate-500'">{{ __('Received') }}</span>
            </div>

            <!-- Step 2: In Kitchen -->
            <div class="relative z-10 flex flex-col items-center gap-2">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-extrabold text-sm transition-all duration-500 border-2"
                     :class="getStepState(2) ? 'bg-blue-500 border-blue-400 text-slate-950 shadow-lg shadow-blue-500/30 animate-bounce' : 'bg-slate-900 border-slate-700 text-slate-500'">
                    🍳
                </div>
                <span class="text-[11px] font-bold" :class="getStepState(2) ? 'text-blue-400' : 'text-slate-500'">{{ __('In Kitchen') }}</span>
            </div>

            <!-- Step 3: Ready -->
            <div class="relative z-10 flex flex-col items-center gap-2">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-extrabold text-sm transition-all duration-500 border-2"
                     :class="getStepState(3) ? 'bg-emerald-500 border-emerald-400 text-slate-950 shadow-lg shadow-emerald-500/30' : 'bg-slate-900 border-slate-700 text-slate-500'">
                    🔔
                </div>
                <span class="text-[11px] font-bold" :class="getStepState(3) ? 'text-emerald-400' : 'text-slate-500'">{{ __('Ready!') }}</span>
            </div>

            <!-- Step 4: Completed -->
            <div class="relative z-10 flex flex-col items-center gap-2">
                <div class="w-10 h-10 rounded-full flex items-center justify-center font-extrabold text-sm transition-all duration-500 border-2"
                     :class="getStepState(4) ? 'bg-purple-500 border-purple-400 text-slate-950 shadow-lg shadow-purple-500/30' : 'bg-slate-900 border-slate-700 text-slate-500'">
                    🎉
                </div>
                <span class="text-[11px] font-bold" :class="getStepState(4) ? 'text-purple-400' : 'text-slate-500'">{{ __('Served') }}</span>
            </div>
        </div>

        <!-- Status Message Banner -->
        <div class="p-4 rounded-2xl border text-center transition-all"
             :class="{
                'bg-amber-500/10 border-amber-500/30 text-amber-200': currentStatus === 'pending',
                'bg-blue-500/10 border-blue-500/30 text-blue-200': currentStatus === 'in_kitchen',
                'bg-emerald-500/10 border-emerald-500/30 text-emerald-200': currentStatus === 'ready',
                'bg-purple-500/10 border-purple-500/30 text-purple-200': currentStatus === 'completed'
             }">
            <h3 class="text-sm font-extrabold" x-text="getStatusHeadline()"></h3>
            <p class="text-xs mt-1 font-light opacity-90" x-text="getStatusDescription()"></p>
        </div>

        <!-- Prominent Estimated Delivery Time Banner -->
        <template x-if="order.type === 'delivery' && order.estimated_delivery_time">
            <div class="p-4 rounded-2xl bg-cyan-950/60 border border-cyan-500/40 text-center flex flex-col sm:flex-row items-center justify-between gap-3 shadow-lg">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-cyan-500/20 text-cyan-400 border border-cyan-500/30 flex items-center justify-center text-xl shrink-0 shadow-inner">
                        ⏱️
                    </div>
                    <div class="text-start rtl:text-right">
                        <span class="text-[11px] font-bold text-cyan-400 block uppercase tracking-wider">{{ __('Estimated Delivery Time') }}</span>
                        <span class="text-base font-extrabold text-white font-mono" x-text="formatDeliveryTime(order.estimated_delivery_time)"></span>
                    </div>
                </div>
                <template x-if="order.delivery_address">
                    <div class="text-start sm:text-end rtl:text-start sm:rtl:text-left text-xs text-slate-300">
                        <span class="text-[10px] text-slate-400 block">{{ __('Delivery Address:') }}</span>
                        <span class="font-medium text-slate-200" x-text="order.delivery_address"></span>
                    </div>
                </template>
            </div>
        </template>

    </div>

    <!-- Status Timeline -->
    <div class="card-glass p-6 rounded-3xl border border-slate-800 space-y-4 shadow-xl">
        <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider border-b border-slate-800 pb-2 flex items-center gap-2">
            ⏱️ <span>{{ __('Status Timeline') }}</span>
        </h3>
        <div class="relative pl-6 rtl:pl-0 rtl:pr-6 border-l-2 rtl:border-l-0 rtl:border-r-2 border-slate-800/80 space-y-4">
            <!-- Received -->
            @if($order->pending_at)
                <div class="relative">
                    <div class="absolute -left-[9px] rtl:left-auto rtl:-right-[9px] top-1 w-4.5 h-4.5 rounded-full bg-amber-500 border-4 border-slate-950 shadow shadow-amber-500/20"></div>
                    <div class="flex flex-col pl-2 rtl:pl-0 rtl:pr-2">
                        <span class="font-bold text-slate-200 text-xs">{{ __('Order Received') }}</span>
                        <span class="text-[10px] text-slate-400 font-light mt-0.5">{{ $order->pending_at->translatedFormat('Y-m-d g:i a') }}</span>
                    </div>
                </div>
            @endif

            <!-- In Kitchen -->
            @if($order->in_kitchen_at)
                <div class="relative">
                    <div class="absolute -left-[9px] rtl:left-auto rtl:-right-[9px] top-1 w-4.5 h-4.5 rounded-full bg-blue-500 border-4 border-slate-950 shadow shadow-blue-500/20"></div>
                    <div class="flex flex-col pl-2 rtl:pl-0 rtl:pr-2">
                        <span class="font-bold text-slate-200 text-xs">{{ __('Moved to Kitchen') }}</span>
                        <span class="text-[10px] text-slate-400 font-light mt-0.5">{{ $order->in_kitchen_at->translatedFormat('Y-m-d g:i a') }}</span>
                    </div>
                </div>
            @endif

            <!-- Ready -->
            @if($order->ready_at)
                <div class="relative">
                    <div class="absolute -left-[9px] rtl:left-auto rtl:-right-[9px] top-1 w-4.5 h-4.5 rounded-full bg-emerald-500 border-4 border-slate-950 shadow shadow-emerald-500/20"></div>
                    <div class="flex flex-col pl-2 rtl:pl-0 rtl:pr-2">
                        <span class="font-bold text-slate-200 text-xs">{{ __('Order Ready') }}</span>
                        <span class="text-[10px] text-slate-400 font-light mt-0.5">{{ $order->ready_at->translatedFormat('Y-m-d g:i a') }}</span>
                    </div>
                </div>
            @endif

            <!-- Completed -->
            @if($order->completed_at)
                <div class="relative">
                    <div class="absolute -left-[9px] rtl:left-auto rtl:-right-[9px] top-1 w-4.5 h-4.5 rounded-full bg-purple-500 border-4 border-slate-950 shadow shadow-purple-500/20"></div>
                    <div class="flex flex-col pl-2 rtl:pl-0 rtl:pr-2">
                        <span class="font-bold text-slate-200 text-xs">{{ __('Order Served') }}</span>
                        <span class="text-[10px] text-slate-400 font-light mt-0.5">{{ $order->completed_at->translatedFormat('Y-m-d g:i a') }}</span>
                    </div>
                </div>
            @endif

            <!-- Cancelled -->
            @if($order->cancelled_at)
                <div class="relative">
                    <div class="absolute -left-[9px] rtl:left-auto rtl:-right-[9px] top-1 w-4.5 h-4.5 rounded-full bg-rose-500 border-4 border-slate-950 shadow shadow-rose-500/20"></div>
                    <div class="flex flex-col pl-2 rtl:pl-0 rtl:pr-2">
                        <span class="font-bold text-rose-400 text-xs">{{ __('Order Cancelled') }}</span>
                        <span class="text-[10px] text-slate-400 font-light mt-0.5">{{ $order->cancelled_at->translatedFormat('Y-m-d g:i a') }}</span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Items Summary -->
    <div class="card-glass p-6 rounded-3xl border border-slate-800 space-y-4 shadow-xl">
        <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider border-b border-slate-800 pb-2">
            🛍️ {{ __('Order Items Summary') }}
        </h3>

        <div class="divide-y divide-slate-800/60 space-y-2">
            <template x-for="item in order.items" :key="item.id">
                <div class="pt-2 first:pt-0 flex items-start justify-between">
                    <div>
                        <span class="font-bold text-xs text-slate-100" x-text="item.quantity + 'x ' + item.name"></span>
                        
                        <template x-if="item.size">
                            <span class="block text-[11px] text-amber-300/90 font-medium mt-0.5" x-text="'📏 {{ __('Size:') }} ' + item.size"></span>
                        </template>

                        <template x-if="item.modifiers && item.modifiers.length > 0">
                            <div class="text-[11px] text-emerald-400 mt-0.5 flex flex-wrap gap-1">
                                <span>➕ {{ __('Extras:') }}</span>
                                <template x-for="mod in item.modifiers">
                                    <span class="bg-slate-800 px-1 rounded text-[9px] text-slate-200 border border-slate-700" x-text="typeof mod === 'object' ? (mod.name ? (mod.name.ar || mod.name.en || mod.name) : JSON.stringify(mod)) : mod"></span>
                                </template>
                            </div>
                        </template>
                    </div>

                    <span class="text-xs font-mono font-bold text-amber-400" x-text="(item.price * item.quantity).toFixed(2) + ' {{ __('EGP') }}'"></span>
                </div>
            </template>
        </div>

        <!-- Financial Summary Breakdown -->
        <div class="pt-3 border-t border-slate-800 space-y-1.5 text-xs">
            <div class="flex justify-between text-slate-400">
                <span>{{ __('Subtotal:') }}</span>
                <span class="font-mono text-slate-200" x-text="(parseFloat(order.total_amount) - parseFloat(order.tax_amount || 0) + parseFloat(order.discount_amount || 0) - parseFloat(order.delivery_fee || 0)).toFixed(2) + ' {{ __('EGP') }}'"></span>
            </div>

            <template x-if="parseFloat(order.tax_amount || 0) > 0">
                <div class="flex justify-between text-slate-400">
                    <span>{{ __('Tax / VAT:') }}</span>
                    <span class="font-mono text-slate-200" x-text="parseFloat(order.tax_amount).toFixed(2) + ' {{ __('EGP') }}'"></span>
                </div>
            </template>

            <template x-if="parseFloat(order.discount_amount || 0) > 0">
                <div class="flex justify-between text-emerald-400">
                    <span>{{ __('Discount:') }}</span>
                    <span class="font-mono" x-text="'-' + parseFloat(order.discount_amount).toFixed(2) + ' {{ __('EGP') }}'"></span>
                </div>
            </template>

            <template x-if="order.type === 'delivery'">
                <div class="space-y-1.5">
                    <div class="flex justify-between items-center text-slate-300 bg-cyan-950/30 px-3 py-2 rounded-xl border border-cyan-800/30">
                        <span class="flex items-center gap-1.5 font-semibold text-cyan-300">
                            <span>🛵</span>
                            <span>{{ __('Delivery Fee:') }}</span>
                        </span>
                        <template x-if="parseFloat(order.delivery_fee || 0) > 0">
                            <span class="font-mono font-bold text-amber-400" x-text="parseFloat(order.delivery_fee).toFixed(2) + ' {{ __('EGP') }}'"></span>
                        </template>
                        <template x-if="parseFloat(order.delivery_fee || 0) <= 0">
                            <span class="text-[11px] text-amber-300 font-bold bg-amber-500/10 px-2.5 py-1 rounded-lg border border-amber-500/20">{{ __('Determined by restaurant') }}</span>
                        </template>
                    </div>
                    <template x-if="order.estimated_delivery_time">
                        <div class="flex justify-between items-center text-slate-300 bg-slate-900/60 px-3 py-1.5 rounded-xl border border-slate-800 text-[11px]">
                            <span class="flex items-center gap-1 text-slate-400">
                                <span>⏱️</span>
                                <span>{{ __('Estimated Delivery Time:') }}</span>
                            </span>
                            <span class="font-mono font-bold text-cyan-300" x-text="formatDeliveryTime(order.estimated_delivery_time)"></span>
                        </div>
                    </template>
                </div>
            </template>

            <div class="pt-2 border-t border-slate-800/80 flex justify-between items-center text-sm font-extrabold text-slate-100">
                <span>{{ __('Total Paid / Amount Due:') }}</span>
                <span class="text-amber-400 font-mono text-base" x-text="parseFloat(order.total_amount).toFixed(2) + ' {{ __('EGP') }}'"></span>
            </div>
        </div>
    </div>

    <!-- Feedback / Review Popup Modal -->
    <div 
        x-show="showFeedbackPopup" 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        x-cloak
        style="display: none;"
    >
        <div class="glass-premium w-full max-w-md rounded-3xl p-6 border border-slate-800 space-y-5 text-slate-200 shadow-2xl relative">
            <button @click="showFeedbackPopup = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-100 text-lg font-bold">✕</button>

            <div class="text-center space-y-2">
                <span class="text-3xl block">⭐</span>
                <h3 class="text-lg font-extrabold text-slate-100">{{ __('Rate Your Experience') }}</h3>
                <p class="text-xs text-slate-400 font-light leading-relaxed">{{ __('Your feedback helps us improve our service.') }}</p>
            </div>

            <!-- Stars Matrix -->
            <div class="space-y-3 bg-slate-900/60 p-4 rounded-2xl border border-slate-800/80">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-300 font-semibold">🍔 {{ __('Food Quality') }}</span>
                    <div class="flex items-center gap-1">
                        <template x-for="star in 5">
                            <button type="button" @click="ratings.food = star" class="p-1 focus:outline-none transition-transform hover:scale-110 active:scale-95">
                                <svg class="w-6 h-6 transition-colors filter drop-shadow-[0_0_4px_rgba(251,191,36,0.3)]" :class="star <= ratings.food ? 'text-amber-400 fill-amber-400' : 'text-slate-600 fill-slate-800/50 stroke-slate-600'" viewBox="0 0 24 24" stroke-width="1.5">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-300 font-semibold">🤝 {{ __('Service') }}</span>
                    <div class="flex items-center gap-1">
                        <template x-for="star in 5">
                            <button type="button" @click="ratings.service = star" class="p-1 focus:outline-none transition-transform hover:scale-110 active:scale-95">
                                <svg class="w-6 h-6 transition-colors filter drop-shadow-[0_0_4px_rgba(251,191,36,0.3)]" :class="star <= ratings.service ? 'text-amber-400 fill-amber-400' : 'text-slate-600 fill-slate-800/50 stroke-slate-600'" viewBox="0 0 24 24" stroke-width="1.5">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-300 font-semibold">✨ {{ __('Cleanliness') }}</span>
                    <div class="flex items-center gap-1">
                        <template x-for="star in 5">
                            <button type="button" @click="ratings.cleanliness = star" class="p-1 focus:outline-none transition-transform hover:scale-110 active:scale-95">
                                <svg class="w-6 h-6 transition-colors filter drop-shadow-[0_0_4px_rgba(251,191,36,0.3)]" :class="star <= ratings.cleanliness ? 'text-amber-400 fill-amber-400' : 'text-slate-600 fill-slate-800/50 stroke-slate-600'" viewBox="0 0 24 24" stroke-width="1.5">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-300 font-semibold">🎭 {{ __('Atmosphere') }}</span>
                    <div class="flex items-center gap-1">
                        <template x-for="star in 5">
                            <button type="button" @click="ratings.atmosphere = star" class="p-1 focus:outline-none transition-transform hover:scale-110 active:scale-95">
                                <svg class="w-6 h-6 transition-colors filter drop-shadow-[0_0_4px_rgba(251,191,36,0.3)]" :class="star <= ratings.atmosphere ? 'text-amber-400 fill-amber-400' : 'text-slate-600 fill-slate-800/50 stroke-slate-600'" viewBox="0 0 24 24" stroke-width="1.5">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Feedback Category Segmented Control -->
            <div class="space-y-2">
                <label class="block text-xs font-semibold text-slate-400">{{ __('Feedback Category') }}</label>
                <div class="grid grid-cols-3 gap-2 text-[10px] font-bold">
                    <button type="button" @click="feedbackCategory = 'compliment'" :class="feedbackCategory === 'compliment' ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500' : 'bg-slate-900 border-slate-800 text-slate-400'" class="py-2.5 border rounded-xl transition-all">🌸 {{ __('Compliment') }}</button>
                    <button type="button" @click="feedbackCategory = 'suggestion'" :class="feedbackCategory === 'suggestion' ? 'bg-blue-500/20 text-blue-400 border-blue-500' : 'bg-slate-900 border-slate-800 text-slate-400'" class="py-2.5 border rounded-xl transition-all">💡 {{ __('Suggestion') }}</button>
                    <button type="button" @click="feedbackCategory = 'complaint'" :class="feedbackCategory === 'complaint' ? 'bg-rose-500/20 text-rose-400 border-rose-500' : 'bg-slate-900 border-slate-800 text-slate-400'" class="py-2.5 border rounded-xl transition-all">⚠️ {{ __('Complaint') }}</button>
                </div>
            </div>

            <!-- Comment / Complaint Text -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-400" x-text="feedbackCategory === 'complaint' ? '{{ __('Complaint Details') }}' : '{{ __('Your Comments') }}'"></label>
                <textarea 
                    x-model="feedbackComment" 
                    :placeholder="feedbackCategory === 'complaint' ? '{{ __('Please write details of your complaint...') }}' : '{{ __('Tell us about your experience...') }}'" 
                    rows="3" 
                    class="w-full bg-slate-900 border border-slate-700/80 rounded-2xl px-3 py-2 text-xs text-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-500/50 transition-all shadow-inner"
                ></textarea>
            </div>

            <!-- Submit Action -->
            <button 
                type="button"
                @click="submitFeedback()"
                :disabled="submittingFeedback"
                class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-primary-500 to-amber-500 text-slate-950 font-extrabold text-xs shadow-lg hover:shadow-primary-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2"
            >
                <span x-show="!submittingFeedback">⚡ {{ __('Submit Feedback') }}</span>
                <span x-show="submittingFeedback">⏳ {{ __('Submitting...') }}</span>
            </button>
        </div>
    </div>

</div>

<script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
<script>
function orderTracker(token) {
    return {
        order: @json($order),
        currentStatus: '{{ $order->status }}',
        polling: null,
        pusher: null,

        // Feedback state
        hasFeedback: {{ $hasFeedback ? 'true' : 'false' }},
        showFeedbackPopup: false,
        submittingFeedback: false,
        feedbackSubmitted: false,
        ratings: {
            food: 5,
            service: 5,
            cleanliness: 5,
            atmosphere: 5
        },
        feedbackCategory: 'compliment',
        feedbackComment: '',

        initTracker() {
            this.initPusher();
            this.startPolling();
            if (this.currentStatus === 'completed' && !this.hasFeedback) {
                setTimeout(() => {
                    this.showFeedbackPopup = true;
                }, 800);
            }
        },

        initPusher() {
            try {
                if (typeof Pusher === 'undefined') return;

                const pusherKey = '{{ config('broadcasting.connections.pusher.key') }}';
                const pusherCluster = '{{ config('broadcasting.connections.pusher.options.cluster') }}';
                if (!pusherKey) return;

                Pusher.logToConsole = true;
                this.pusher = new Pusher(pusherKey, {
                    cluster: pusherCluster,
                    forceTLS: true
                });

                const handleUpdate = (data) => {
                    if (data && data.order) {
                        let oldStatus = this.currentStatus;
                        this.order = data.order;
                        this.currentStatus = data.status || data.order.status;

                        if (this.currentStatus === 'completed' && oldStatus !== 'completed' && !this.hasFeedback && !this.feedbackSubmitted) {
                            this.showFeedbackPopup = true;
                        }
                    }
                };

                // Subscribe to token channel
                const tokenChannel = this.pusher.subscribe('order.' + token);
                tokenChannel.bind('OrderUpdated', handleUpdate);

                // Also subscribe to order ID channel as backup
                const orderId = '{{ $order->id }}';
                if (orderId && orderId !== token) {
                    const idChannel = this.pusher.subscribe('order.' + orderId);
                    idChannel.bind('OrderUpdated', handleUpdate);
                }
            } catch (err) {
                console.error('Pusher initialization error:', err);
            }
        },

        startPolling() {
            // Heartbeat poll every 30 seconds as gentle fallback (WebSockets handles real-time instantly)
            this.polling = setInterval(() => {
                this.checkStatus();
            }, 30000);
        },

        async checkStatus() {
            try {
                let res = await fetch(`/order-status-data/${token}`);
                let data = await res.json();
                if (data.success && data.status) {
                    let oldStatus = this.currentStatus;
                    this.currentStatus = data.status;
                    if (data.order) {
                        this.order = data.order;
                    } else {
                        this.order.status = data.status;
                    }
                    this.hasFeedback = data.has_feedback;

                    if (this.currentStatus === 'completed' && oldStatus !== 'completed' && !this.hasFeedback && !this.feedbackSubmitted) {
                        this.showFeedbackPopup = true;
                    }
                }
            } catch (e) {
                console.error('Tracking poll error:', e);
            }
        },

        async submitFeedback() {
            this.submittingFeedback = true;
            try {
                let res = await fetch('{{ route('menu.order.feedback', $order->id) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        rating_food_quality: this.ratings.food,
                        rating_service: this.ratings.service,
                        rating_cleanliness: this.ratings.cleanliness,
                        rating_atmosphere: this.ratings.atmosphere,
                        category: this.feedbackCategory,
                        comment: this.feedbackComment
                    })
                });

                let data = await res.json();
                if (data.success) {
                    this.feedbackSubmitted = true;
                    this.hasFeedback = true;
                    this.showFeedbackPopup = false;
                    alert('🎉 ' + data.message);
                } else {
                    alert('⚠️ ' + (data.message || 'Error occurred'));
                }
            } catch (e) {
                alert('⚠️ ' + '{{ __('Connection error. Please try again.') }}');
            } finally {
                this.submittingFeedback = false;
            }
        },

        formatDeliveryTime(val) {
            if (!val) return '';
            val = String(val).trim();
            if (!val) return '';
            if (/^\d+$/.test(val)) {
                return val + ' {{ __('minutes') }}';
            }
            if (/^\d+\s*(د|m|min|mins)$/i.test(val)) {
                let num = val.replace(/[^\d]/g, '');
                return num + ' {{ __('minutes') }}';
            }
            return val;
        },

        getStepState(stepNum) {
            const map = { 'pending': 1, 'in_kitchen': 2, 'ready': 3, 'completed': 4 };
            let currentNum = map[this.currentStatus] || 1;
            return currentNum >= stepNum;
        },

        getProgressWidth() {
            const map = { 'pending': '0%', 'in_kitchen': '33%', 'ready': '66%', 'completed': '100%' };
            return map[this.currentStatus] || '0%';
        },

        getStatusHeadline() {
            const titles = {
                'pending': '{{ __('Order Received!') }}',
                'in_kitchen': '{{ __('Chefs are Preparing Your Meal!') }}',
                'ready': '{{ __('Your Order is Ready!') }}',
                'completed': '{{ __('Order Served! Enjoy your food.') }}'
            };
            return titles[this.currentStatus] || '{{ __('Processing your order...') }}';
        },

        getStatusDescription() {
            const desc = {
                'pending': '{{ __('Your ticket was placed and sent directly to the kitchen display.') }}',
                'in_kitchen': '{{ __('Our kitchen team is actively cooking your fresh ingredients right now.') }}',
                'ready': '{{ __('Please prepare to receive your order or wait for captain delivery.') }}',
                'completed': '{{ __('Thank you for dining with us! We hope to see you again soon.') }}'
            };
            return desc[this.currentStatus] || '';
        }
    };
}
</script>
@endsection
