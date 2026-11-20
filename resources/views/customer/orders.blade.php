@extends('layouts.customer')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    @if(!$loggedIn)
        <!-- Login Card -->
        <div class="card-glass p-8 rounded-3xl border border-slate-800 text-center space-y-6 shadow-2xl relative overflow-hidden">
            <div class="absolute -top-10 -left-10 w-40 h-40 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-10 -right-10 w-40 h-40 bg-primary-500/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="mx-auto w-16 h-16 rounded-2xl bg-amber-500/10 border border-amber-500/30 flex items-center justify-center text-3xl shadow-inner shadow-amber-500/10">
                🔒
            </div>

            <div class="space-y-2">
                <h1 class="text-2xl font-black text-slate-100">
                    {{ __('Track Your Orders') }}
                </h1>
                <p class="text-xs text-slate-400 max-w-sm mx-auto leading-relaxed">
                    {{ __('Enter your phone number to login and check your current or past orders instantly without password.') }}
                </p>
            </div>

            <form id="phone-login-form" class="space-y-4 max-w-sm mx-auto text-left rtl:text-right">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">{{ __('Phone Number') }} <span class="text-rose-500">*</span></label>
                    <input 
                        type="tel" 
                        name="phone" 
                        required 
                        placeholder="{{ __('Enter your registered phone number') }}" 
                        class="w-full bg-slate-900 border border-slate-700/80 rounded-2xl px-4 py-3 text-sm text-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-500/50 focus:border-amber-500 transition-all shadow-inner"
                    >
                </div>

                <div id="login-error" class="hidden text-rose-400 text-xs font-semibold bg-rose-500/10 border border-rose-500/20 p-3 rounded-xl"></div>

                <button 
                    type="submit" 
                    class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-primary-500 to-amber-500 text-slate-950 font-extrabold text-xs shadow-lg hover:shadow-primary-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2"
                >
                    <span>⚡ {{ __('View My Orders') }}</span>
                </button>
            </form>
        </div>
    @else
        <!-- Header Profile Info Card -->
        <div class="card-glass p-6 rounded-3xl border border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-xl relative overflow-hidden">
            <div class="flex items-center gap-4 text-center sm:text-left rtl:sm:text-right">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-amber-500 to-amber-400 text-slate-950 text-xl font-black flex items-center justify-center shadow">
                    {{ Str::limit($customer->name, 1, '') }}
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-100">{{ $customer->name }}</h2>
                    <p class="text-xs text-slate-400 mt-0.5">📞 {{ $customer->phone }}</p>
                </div>
            </div>
            
            <div class="flex items-center gap-2">
                <a href="{{ route('menu.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-750 border border-slate-700/60 text-slate-300 hover:text-slate-100 text-xs font-bold transition-all">
                    ➕ {{ __('New Order') }}
                </a>
                <button 
                    onclick="logoutCustomer()" 
                    class="px-4 py-2.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-400 hover:text-rose-300 text-xs font-bold transition-all"
                >
                    🚪 {{ __('Logout') }}
                </button>
            </div>
        </div>

        <!-- Orders List -->
        <div class="space-y-4">
            <h3 class="text-xs font-extrabold text-slate-400 uppercase tracking-wider pl-1">
                📋 {{ __('My Order History') }} ({{ $orders->count() }})
            </h3>

            @if($orders->isEmpty())
                <div class="card-glass p-8 rounded-3xl border border-slate-800 text-center space-y-4 shadow shadow-slate-950">
                    <span class="text-4xl block">📦</span>
                    <p class="text-xs text-slate-400 font-medium">{{ __('You have not placed any orders yet.') }}</p>
                    <a href="{{ route('menu.index') }}" class="inline-block px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black shadow-lg">
                        🛒 {{ __('Place First Order') }}
                    </a>
                </div>
            @else
                <div class="space-y-3.5">
                    @foreach($orders as $o)
                        <div class="card-glass p-5 rounded-3xl border border-slate-800/80 hover:border-slate-700 transition-all flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-md">
                            <div class="space-y-2.5 w-full sm:w-auto">
                                <div class="flex items-center flex-wrap gap-2.5">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-800 text-slate-300 text-[10px] font-mono font-bold">
                                        #{{ $o->order_number ?: $o->id }}
                                    </span>
                                    
                                    <!-- Dynamic status badge -->
                                    @php
                                        $statusColors = [
                                            'pending' => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
                                            'in_kitchen' => 'bg-blue-500/10 text-blue-400 border-blue-500/30',
                                            'ready' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
                                            'completed' => 'bg-purple-500/10 text-purple-400 border-purple-500/30',
                                            'cancelled' => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
                                        ];
                                        $badgeColor = $statusColors[$o->status] ?? 'bg-slate-500/10 text-slate-400 border-slate-500/30';
                                        
                                        $statusLabels = [
                                            'pending' => __('Received'),
                                            'in_kitchen' => __('In Kitchen'),
                                            'ready' => __('Ready!'),
                                            'completed' => __('Served'),
                                            'cancelled' => __('Cancelled'),
                                        ];
                                        $statusLabel = $statusLabels[$o->status] ?? $o->status;

                                        $typeIcons = [
                                            'dine_in' => '🍽️',
                                            'takeaway' => '🥡',
                                            'delivery' => '🛵'
                                        ];
                                        $typeLabels = [
                                            'dine_in' => __('Dine-in'),
                                            'takeaway' => __('Takeaway'),
                                            'delivery' => __('Delivery')
                                        ];
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold {{ $badgeColor }}">
                                        {{ $statusLabel }}
                                    </span>

                                    <span class="text-[10px] text-slate-400 font-semibold flex items-center gap-1">
                                        <span>{{ $typeIcons[$o->type] ?? '📦' }}</span>
                                        <span>{{ $typeLabels[$o->type] ?? $o->type }}</span>
                                    </span>
                                </div>

                                <div class="flex items-center gap-4 text-[10px] text-slate-400 font-light">
                                    <span>📅 {{ $o->created_at->translatedFormat('Y-m-d g:i a') }}</span>
                                    <span class="text-slate-500">|</span>
                                    <span>🛒 {{ $o->items->sum('quantity') }} {{ __('Items') }}</span>
                                </div>
                            </div>

                            <div class="flex sm:flex-col items-end justify-between sm:justify-start w-full sm:w-auto border-t sm:border-t-0 border-slate-800/60 pt-3 sm:pt-0 gap-2">
                                <div class="text-left rtl:text-right">
                                    <span class="block text-[10px] text-slate-500 uppercase tracking-wider">{{ __('Total') }}</span>
                                    <span class="text-sm font-extrabold text-amber-400 font-mono">{{ number_format($o->total_amount, 2) }} {{ __('EGP') }}</span>
                                    @if($o->type === 'delivery' && (float)$o->delivery_fee > 0)
                                        <span class="block text-[9.5px] text-cyan-400 font-medium">🛵 {{ __('Delivery Fee:') }} {{ number_format((float)$o->delivery_fee, 2) }} {{ __('EGP') }}</span>
                                    @endif
                                </div>
                                <a 
                                    href="{{ route('menu.order.status', $o->pickup_token ?: $o->id) }}" 
                                    class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black shadow transition-all flex items-center gap-1 active:scale-95"
                                >
                                    <span>🔍 {{ __('Details') }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('phone-login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const submitBtn = loginForm.querySelector('button[type="submit"]');
            const errorDiv = document.getElementById('login-error');
            const phoneInput = loginForm.querySelector('input[name="phone"]');

            errorDiv.classList.add('hidden');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>⏳ {{ __('Logging in...') }}</span>';

            try {
                let res = await fetch('{{ route('customer.login_phone') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        phone: phoneInput.value
                    })
                });

                let data = await res.json();
                if (data.success) {
                    // Save to localStorage just to keep frontend fields in sync
                    localStorage.setItem('customer_phone', phoneInput.value);
                    if (data.customer_name) {
                        localStorage.setItem('customer_name', data.customer_name);
                    }
                    window.location.reload();
                } else {
                    errorDiv.textContent = '⚠️ ' + (data.message || 'Error occurred');
                    errorDiv.classList.remove('hidden');
                }
            } catch (err) {
                errorDiv.textContent = '⚠️ ' + '{{ __('Connection error. Please try again.') }}';
                errorDiv.classList.remove('hidden');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>⚡ {{ __('View My Orders') }}</span>';
            }
        });
    }
});

async function logoutCustomer() {
    try {
        let res = await fetch('{{ route('customer.logout') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });
        let data = await res.json();
        if (data.success) {
            window.location.href = '{{ route('menu.index') }}';
        }
    } catch (err) {
        alert('⚠️ ' + '{{ __('Logout failed') }}');
    }
}
</script>
@endsection
