@props([
    'order' => null,
    'settings' => null,
    'id' => 'receipt-print-area',
])

@php
    $settings = $settings ?? \App\Models\Setting::pluck('value', 'key')->all();
    $taxRate = (float) ($settings['tax_rate'] ?? 15);
@endphp

<style>
.thermal-receipt-container {
    width: 100%;
    max-width: 320px;
    margin: 0 auto;
    background: #ffffff;
    color: #000000;
    font-family: 'Cairo', 'Outfit', Tahoma, -apple-system, sans-serif;
    font-size: 11.5px;
    line-height: 1.35;
    padding: 12px 14px 20px 14px;
    box-sizing: border-box;
    text-align: center;
}

@media print {
    @page {
        margin: 0;
        size: 80mm auto;
    }
    html, body {
        background: #ffffff !important;
        color: #000000 !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 80mm !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    body * {
        visibility: hidden !important;
    }
    #{{ $id }}, #{{ $id }} * {
        visibility: visible !important;
    }
    #{{ $id }} {
        position: fixed !important;
        left: 0 !important;
        top: 0 !important;
        width: 78mm !important;
        max-width: 78mm !important;
        padding: 3mm 4mm 8mm 4mm !important;
        display: block !important;
        background: #ffffff !important;
        color: #000000 !important;
        z-index: 99999999 !important;
    }
    .no-print {
        display: none !important;
    }
}
</style>

<div id="{{ $id }}" class="thermal-receipt-container" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}" @if(!isset($order) || !$order) x-show="receiptData" style="display: none;" @endif>
    @if(isset($order) && $order instanceof \App\Models\Order && !empty($order->id))
        <!-- Server-Side Rendered Receipt -->
        <div style="text-align: center; color: #000; font-family: 'Cairo', 'Outfit', Tahoma, sans-serif; font-size: 11.5px;">
            <!-- Header -->
            <div style="margin-bottom: 6px;">
                @if(!empty($settings['site_logo']))
                    <img src="/storage/{{ $settings['site_logo'] }}" style="max-height: 45px; margin: 0 auto 4px auto; display: block;" alt="Logo" onerror="this.style.display='none'">
                @endif
                <div style="font-size: 15px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;">
                    {{ $settings['site_name'] ?? config('app.name', 'Restaurant POS') }}
                </div>
                <div style="font-size: 10.5px; margin-top: 2px;">
                    {{ !empty($settings['address']) ? $settings['address'] : (!empty($settings['restaurant_address']) ? $settings['restaurant_address'] : __('Official POS Receipt')) }}
                </div>
                @if(!empty($settings['phone']) || !empty($settings['restaurant_phone']))
                    <div style="font-size: 10px; direction: ltr; margin-top: 1px;">
                        {{ __('Tel:') }} {{ $settings['phone'] ?? $settings['restaurant_phone'] }}
                    </div>
                @endif
            </div>

            <div style="border-top: 1px dashed #000; margin: 4px 0;"></div>

            <!-- Big Prominent Order Number -->
            <div style="margin: 6px 0; padding: 6px 4px; border: 2px dashed #000; border-radius: 6px; text-align: center; background: #fafafa;">
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #222;">
                    {{ __('Order Number') }}
                </div>
                <div style="font-size: 26px; font-weight: 900; line-height: 1.15; margin-top: 2px; font-family: 'Cairo', monospace, sans-serif; letter-spacing: 1px;">
                    #{{ $order->order_number ?: $order->id }}
                </div>
            </div>

            <div style="border-top: 1px dashed #000; margin: 4px 0;"></div>

            <!-- Metadata -->
            <div style="text-align: start; font-size: 10.5px; line-height: 1.4;">
                <div style="display: flex; justify-content: space-between;">
                    <span><strong>{{ __('Order #:') }}</strong></span>
                    <span style="font-weight: 700;">#{{ $order->order_number ?: $order->id }}</span>
                </div>
                @if(!empty($order->pickup_token))
                    <div style="display: flex; justify-content: space-between; font-size: 10px; color: #444;">
                        <span>{{ __('Tracking / Pickup Token:') }}</span>
                        <span style="font-weight: 700; font-family: monospace;">{{ $order->pickup_token }}</span>
                    </div>
                @endif
                <div style="display: flex; justify-content: space-between;">
                    <span>{{ __('Date & Time:') }}</span>
                    <span>{{ $order->created_at->format('Y-m-d H:i') }}</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>{{ __('Cashier:') }}</span>
                    <span>{{ (!empty($order->serving_captain) && $order->serving_captain !== 'Cashier') ? $order->serving_captain : __('Cashier') }}</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>{{ __('Type:') }}</span>
                    <span style="font-weight: 700; text-transform: uppercase;">{{ __($order->type) }}</span>
                </div>
                @if($order->table_number)
                    <div style="display: flex; justify-content: space-between;">
                        <span>{{ __('Table:') }}</span>
                        <span style="font-weight: 700;">{{ __('Table') }} {{ $order->table_number }}</span>
                    </div>
                @endif
                @if($order->customer)
                    <div style="display: flex; justify-content: space-between;">
                        <span>{{ __('Customer:') }}</span>
                        <span style="font-weight: 700;">{{ $order->customer->name }}</span>
                    </div>
                    @if($order->customer->phone)
                        <div style="display: flex; justify-content: space-between;">
                            <span>{{ __('Phone:') }}</span>
                            <span style="direction: ltr;">{{ $order->customer->phone }}</span>
                        </div>
                    @endif
                @endif
                @if($order->delivery_address)
                    <div style="display: flex; justify-content: space-between;">
                        <span>{{ __('Address:') }}</span>
                        <span>{{ $order->delivery_address }}</span>
                    </div>
                @endif
                @if(!empty($order->estimated_delivery_time))
                    <div style="display: flex; justify-content: space-between;">
                        <span>{{ __('Est. Delivery Time:') }}</span>
                        <span style="font-weight: 700;">{{ $order->estimated_delivery_time }}</span>
                    </div>
                @endif
            </div>

            <div style="border-top: 1px dashed #000; margin: 4px 0;"></div>

            <!-- Items Table -->
            <table style="width: 100%; border-collapse: collapse; font-size: 10.5px; text-align: start;">
                <thead>
                    <tr style="border-bottom: 1px dashed #000;">
                        <th style="padding: 3px 0; text-align: start;">{{ __('Item') }}</th>
                        <th style="padding: 3px 2px; text-align: center; width: 30px;">{{ __('Qty') }}</th>
                        <th style="padding: 3px 0; text-align: end; width: 45px;">{{ __('Price') }}</th>
                        <th style="padding: 3px 0; text-align: end; width: 50px;">{{ __('Total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $itm)
                        <tr style="border-bottom: 1px dotted #ccc;">
                            <td style="padding: 3px 0; text-align: start; vertical-align: top;">
                                <div style="font-weight: 700;">
                                    {{ $itm->item && !empty($itm->item->translated_name) ? $itm->item->translated_name : __($itm->name) }}
                                </div>
                                @if(!empty($itm->size))
                                    <div style="font-size: 9.5px; color: #333;">({{ __($itm->size) }})</div>
                                @endif
                                @php
                                    $formattedMods = [];
                                    if (!empty($itm->modifiers)) {
                                        $rawMods = is_array($itm->modifiers) ? $itm->modifiers : (json_decode($itm->modifiers, true) ?? [$itm->modifiers]);
                                        if (is_array($rawMods)) {
                                            foreach ($rawMods as $m) {
                                                if (is_string($m) || is_numeric($m)) {
                                                    $formattedMods[] = __((string) $m);
                                                } elseif (is_array($m)) {
                                                    $modName = $m['name'] ?? ($m['label'] ?? ($m['name_ar'] ?? ($m['name_en'] ?? '')));
                                                    if ($modName) $formattedMods[] = __($modName);
                                                } elseif (is_object($m)) {
                                                    $modName = $m->name ?? ($m->label ?? '');
                                                    if ($modName) $formattedMods[] = __($modName);
                                                }
                                            }
                                        }
                                    }
                                    $formattedMods = array_filter($formattedMods);
                                @endphp
                                @if(!empty($formattedMods))
                                    <div style="font-size: 9px; color: #444;" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
                                        + {{ implode(' + ', $formattedMods) }}
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 3px 2px; text-align: center; vertical-align: top; font-weight: 700;">{{ $itm->quantity }}</td>
                            <td style="padding: 3px 0; text-align: end; vertical-align: top;">{{ number_format((float)$itm->price, 2) }}</td>
                            <td style="padding: 3px 0; text-align: end; vertical-align: top; font-weight: 700;">{{ number_format((float)$itm->price * (int)$itm->quantity, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Financials -->
            <div style="margin-top: 4px; font-size: 11px; line-height: 1.45;">
                <div style="display: flex; justify-content: space-between;">
                    <span>{{ __('Subtotal:') }}</span>
                    <span>{{ number_format((float)$order->total_amount - (float)$order->tax_amount + (float)$order->discount_amount - (float)$order->delivery_fee, 2) }} {{ __('EGP') }}</span>
                </div>
                @if((float)$order->tax_amount > 0)
                    <div style="display: flex; justify-content: space-between;">
                        <span>{{ __('Tax:') }}</span>
                        <span>{{ number_format((float)$order->tax_amount, 2) }} {{ __('EGP') }}</span>
                    </div>
                @endif
                @if((float)$order->discount_amount > 0)
                    <div style="display: flex; justify-content: space-between; font-weight: 700;">
                        <span>{{ __('Discount:') }}</span>
                        <span style="direction: ltr;">-{{ number_format((float)$order->discount_amount, 2) }} {{ __('EGP') }}</span>
                    </div>
                @endif
                @if((float)$order->delivery_fee > 0)
                    <div style="display: flex; justify-content: space-between;">
                        <span>{{ __('Delivery Fee:') }}</span>
                        <span>{{ number_format((float)$order->delivery_fee, 2) }} {{ __('EGP') }}</span>
                    </div>
                @endif

                <div style="border-top: 1.5px solid #000; margin: 4px 0 3px 0;"></div>

                <div style="display: flex; justify-content: space-between; font-size: 13.5px; font-weight: 900;">
                    <span>{{ __('GRAND TOTAL:') }}</span>
                    <span>{{ number_format((float)$order->total_amount, 2) }} {{ __('EGP') }}</span>
                </div>

                <div style="border-top: 1px dashed #000; margin: 4px 0;"></div>

                @php
                    $rawMethod = $order->payments->first()->payment_method ?? 'Cash';
                    $cleanMethod = strtolower(trim($rawMethod));
                    $displayMethod = match($cleanMethod) {
                        'cash' => __('Cash'),
                        'card', 'visa', 'mastercard', 'visa/mastercard' => __('Visa/Mastercard'),
                        'paymob' => __('Paymob'),
                        'fawry' => __('Fawry'),
                        'vodafone cash', 'vodafone cash/e-wallets' => __('Vodafone Cash'),
                        'instapay' => __('InstaPay'),
                        default => __($rawMethod)
                    };
                @endphp

                <div style="display: flex; justify-content: space-between; font-size: 10.5px;">
                    <span>{{ __('Payment Method:') }}</span>
                    <span style="font-weight: 700;">{{ $displayMethod }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 10.5px;">
                    <span>{{ __('Payment Status:') }}</span>
                    <span style="font-weight: 700;">{{ __('PAID') }}</span>
                </div>
            </div>

            @if(!empty($order->special_instructions))
                <div style="border-top: 1px dashed #000; margin: 5px 0;"></div>
                <div style="text-align: start; font-size: 10.5px; background: #f8f9fa; padding: 4px 6px; border: 1px dotted #888; border-radius: 4px; margin: 4px 0;">
                    <span style="font-weight: 800;">📝 {{ __('Notes:') }}</span>
                    <span style="margin-inline-start: 4px; font-weight: 600;">{{ $order->special_instructions }}</span>
                </div>
            @endif

            <!-- Footer -->
            <div style="border-top: 1px dashed #000; margin: 6px 0 4px 0;"></div>
            <div style="font-size: 11px; font-weight: 700; margin-top: 2px;">
                ✨ {{ __('Thank You For Your Visit!') }} ✨
            </div>
            <div style="font-size: 9px; color: #555; margin-top: 3px; font-family: monospace;">
                {{ __('Ref:') }} {{ $order->client_uuid ? substr($order->client_uuid, 0, 8) : ('ORD-' . $order->id) }}
            </div>
        </div>
    @else
        <!-- Client-Side Reactive Alpine Rendered Receipt -->
        <div x-show="receiptData" style="text-align: center; color: #000; font-family: 'Cairo', 'Outfit', Tahoma, sans-serif; font-size: 11.5px;">
            <template x-if="receiptData">
                <div>
                    <!-- Header -->
                    <div style="margin-bottom: 6px;">
                        @if(!empty($settings['site_logo']))
                            <img src="/storage/{{ $settings['site_logo'] }}" style="max-height: 45px; margin: 0 auto 4px auto; display: block;" alt="Logo" onerror="this.style.display='none'">
                        @endif
                        <div style="font-size: 15px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;">
                            {{ $settings['site_name'] ?? config('app.name', 'Restaurant POS') }}
                        </div>
                        <div style="font-size: 10.5px; margin-top: 2px;">
                            {{ !empty($settings['address']) ? $settings['address'] : (!empty($settings['restaurant_address']) ? $settings['restaurant_address'] : __('Official POS Receipt')) }}
                        </div>
                        @if(!empty($settings['phone']) || !empty($settings['restaurant_phone']))
                            <div style="font-size: 10px; direction: ltr; margin-top: 1px;">
                                {{ __('Tel:') }} {{ $settings['phone'] ?? $settings['restaurant_phone'] }}
                            </div>
                        @endif
                    </div>

                    <div style="border-top: 1px dashed #000; margin: 4px 0;"></div>

                    <!-- Big Prominent Order Number -->
                    <div style="margin: 6px 0; padding: 6px 4px; border: 2px dashed #000; border-radius: 6px; text-align: center; background: #fafafa;">
                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #222;">
                            {{ __('Order Number') }}
                        </div>
                        <div style="font-size: 26px; font-weight: 900; line-height: 1.15; margin-top: 2px; font-family: 'Cairo', monospace, sans-serif; letter-spacing: 1px;" 
                             x-text="'#' + (receiptData.order_number || receiptData.id || (receiptData.client_uuid ? receiptData.client_uuid.substring(0, 8) : 'N/A'))">
                        </div>
                    </div>

                    <div style="border-top: 1px dashed #000; margin: 4px 0;"></div>

                    <!-- Metadata -->
                    <div style="text-align: start; font-size: 10.5px; line-height: 1.4;">
                        <div style="display: flex; justify-content: space-between;">
                            <span><strong>{{ __('Order #:') }}</strong></span>
                            <span style="font-weight: 700;" x-text="'#' + (receiptData.order_number || receiptData.id || 'N/A')"></span>
                        </div>
                        <template x-if="receiptData.pickup_token">
                            <div style="display: flex; justify-content: space-between; font-size: 10px; color: #444;">
                                <span>{{ __('Tracking / Pickup Token:') }}</span>
                                <span style="font-weight: 700; font-family: monospace;" x-text="receiptData.pickup_token"></span>
                            </div>
                        </template>
                        <div style="display: flex; justify-content: space-between;">
                            <span>{{ __('Date & Time:') }}</span>
                            <span x-text="receiptData.created_at"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span>{{ __('Cashier:') }}</span>
                            <span x-text="receiptData.cashier_name && receiptData.cashier_name !== 'Cashier' ? receiptData.cashier_name : '{{ __('Cashier') }}'"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span>{{ __('Type:') }}</span>
                            <span style="font-weight: 700; text-transform: uppercase;" x-text="receiptData.type"></span>
                        </div>
                        <template x-if="receiptData.table_number">
                            <div style="display: flex; justify-content: space-between;">
                                <span>{{ __('Table:') }}</span>
                                <span style="font-weight: 700;" x-text="receiptData.table_number"></span>
                            </div>
                        </template>
                        <template x-if="receiptData.customer_name">
                            <div style="display: flex; justify-content: space-between;">
                                <span>{{ __('Customer:') }}</span>
                                <span style="font-weight: 700;" x-text="receiptData.customer_name"></span>
                            </div>
                        </template>
                        <template x-if="receiptData.customer_phone">
                            <div style="display: flex; justify-content: space-between;">
                                <span>{{ __('Phone:') }}</span>
                                <span style="direction: ltr;" x-text="receiptData.customer_phone"></span>
                            </div>
                        </template>
                        <template x-if="receiptData.delivery_address">
                            <div style="display: flex; justify-content: space-between;">
                                <span>{{ __('Address:') }}</span>
                                <span x-text="receiptData.delivery_address"></span>
                            </div>
                        </template>
                        <template x-if="receiptData.estimated_delivery_time">
                            <div style="display: flex; justify-content: space-between;">
                                <span>{{ __('Est. Delivery Time:') }}</span>
                                <span style="font-weight: 700;" x-text="receiptData.estimated_delivery_time"></span>
                            </div>
                        </template>
                    </div>

                    <div style="border-top: 1px dashed #000; margin: 4px 0;"></div>

                    <!-- Items Table -->
                    <table style="width: 100%; border-collapse: collapse; font-size: 10.5px; text-align: start;">
                        <thead>
                            <tr style="border-bottom: 1px dashed #000;">
                                <th style="padding: 3px 0; text-align: start;">{{ __('Item') }}</th>
                                <th style="padding: 3px 2px; text-align: center; width: 30px;">{{ __('Qty') }}</th>
                                <th style="padding: 3px 0; text-align: end; width: 45px;">{{ __('Price') }}</th>
                                <th style="padding: 3px 0; text-align: end; width: 50px;">{{ __('Total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(itm, idx) in receiptData.items" :key="idx">
                                <tr style="border-bottom: 1px dotted #ccc;">
                                    <td style="padding: 3px 0; text-align: start; vertical-align: top;">
                                        <div style="font-weight: 700;" x-text="itm.name"></div>
                                        <template x-if="itm.size">
                                            <div style="font-size: 9.5px; color: #333;" x-text="'(' + itm.size + ')'"></div>
                                        </template>
                                        <template x-if="itm.modifiers && itm.modifiers.length > 0">
                                            <div style="font-size: 9px; color: #444;" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}" x-text="'+ ' + (Array.isArray(itm.modifiers) ? itm.modifiers.join(' + ') : itm.modifiers)"></div>
                                        </template>
                                    </td>
                                    <td style="padding: 3px 2px; text-align: center; vertical-align: top; font-weight: 700;" x-text="itm.quantity"></td>
                                    <td style="padding: 3px 0; text-align: end; vertical-align: top;" x-text="parseFloat(itm.price).toFixed(2)"></td>
                                    <td style="padding: 3px 0; text-align: end; vertical-align: top; font-weight: 700;" x-text="(parseFloat(itm.price) * parseInt(itm.quantity)).toFixed(2)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <!-- Financial Totals -->
                    <div style="margin-top: 4px; font-size: 11px; line-height: 1.45;">
                        <div style="display: flex; justify-content: space-between;">
                            <span>{{ __('Subtotal:') }}</span>
                            <span x-text="parseFloat(receiptData.subtotal).toFixed(2) + ' {{ __('EGP') }}'"></span>
                        </div>
                        <template x-if="receiptData.tax > 0">
                            <div style="display: flex; justify-content: space-between;">
                                <span>{{ __('Tax:') }}</span>
                                <span x-text="parseFloat(receiptData.tax).toFixed(2) + ' {{ __('EGP') }}'"></span>
                            </div>
                        </template>
                        <template x-if="receiptData.discount > 0">
                            <div style="display: flex; justify-content: space-between; font-weight: 700;">
                                <span>{{ __('Discount:') }}</span>
                                <span style="direction: ltr;" x-text="'-' + parseFloat(receiptData.discount).toFixed(2) + ' {{ __('EGP') }}'"></span>
                            </div>
                        </template>
                        <template x-if="receiptData.delivery_fee > 0">
                            <div style="display: flex; justify-content: space-between;">
                                <span>{{ __('Delivery Fee:') }}</span>
                                <span x-text="parseFloat(receiptData.delivery_fee).toFixed(2) + ' {{ __('EGP') }}'"></span>
                            </div>
                        </template>

                        <div style="border-top: 1.5px solid #000; margin: 4px 0 3px 0;"></div>

                        <div style="display: flex; justify-content: space-between; font-size: 13.5px; font-weight: 900;">
                            <span>{{ __('GRAND TOTAL:') }}</span>
                            <span x-text="parseFloat(receiptData.total).toFixed(2) + ' {{ __('EGP') }}'"></span>
                        </div>

                        <div style="border-top: 1px dashed #000; margin: 4px 0;"></div>

                        <div style="display: flex; justify-content: space-between; font-size: 10.5px;">
                            <span>{{ __('Payment Method:') }}</span>
                            <span style="font-weight: 700;" x-text="receiptData.payment_method && (receiptData.payment_method.toLowerCase() === 'cash' || receiptData.payment_method === 'كاش') ? '{{ __('Cash') }}' : (receiptData.payment_method && (receiptData.payment_method.toLowerCase() === 'card' || receiptData.payment_method.toLowerCase().includes('visa')) ? '{{ __('Visa/Mastercard') }}' : receiptData.payment_method)"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 10.5px;">
                            <span>{{ __('Payment Status:') }}</span>
                            <span style="font-weight: 700;">{{ __('PAID') }}</span>
                        </div>
                    </div>

                    <template x-if="receiptData.notes || receiptData.special_instructions">
                        <div>
                            <div style="border-top: 1px dashed #000; margin: 5px 0;"></div>
                            <div style="text-align: start; font-size: 10.5px; background: #f8f9fa; padding: 4px 6px; border: 1px dotted #888; border-radius: 4px; margin: 4px 0;">
                                <span style="font-weight: 800;">📝 {{ __('Notes:') }}</span>
                                <span style="margin-inline-start: 4px; font-weight: 600;" x-text="receiptData.notes || receiptData.special_instructions"></span>
                            </div>
                        </div>
                    </template>

                    <!-- Footer -->
                    <div style="border-top: 1px dashed #000; margin: 6px 0 4px 0;"></div>
                    <div style="font-size: 11px; font-weight: 700; margin-top: 2px;">
                        ✨ {{ __('Thank You For Your Visit!') }} ✨
                    </div>
                    <div style="font-size: 9px; color: #555; margin-top: 3px; font-family: monospace;" x-text="'{{ __('Ref:') }} ' + (receiptData.client_uuid ? receiptData.client_uuid.substring(0, 8) : (receiptData.id ? ('ORD-' + receiptData.id) : 'POS-OFFLINE'))"></div>
                </div>
            </template>
        </div>
    @endif
</div>

<script>
window.printThermalReceipt = function(htmlContent) {
    let printFrame = document.getElementById('thermal-print-iframe');
    if (!printFrame) {
        printFrame = document.createElement('iframe');
        printFrame.id = 'thermal-print-iframe';
        printFrame.style.position = 'fixed';
        printFrame.style.right = '-9999px';
        printFrame.style.bottom = '-9999px';
        printFrame.style.width = '0';
        printFrame.style.height = '0';
        printFrame.style.border = '0';
        document.body.appendChild(printFrame);
    }
    
    const isAr = "{{ app()->getLocale() }}" === "ar";
    const doc = printFrame.contentWindow.document;
    doc.open();
    doc.write(`
        <!DOCTYPE html>
        <html dir="${isAr ? 'rtl' : 'ltr'}" lang="${isAr ? 'ar' : 'en'}">
        <head>
            <meta charset="utf-8">
            <title>Receipt</title>
            <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
            <style>
                @page { margin: 0; size: 80mm auto; }
                * { box-sizing: border-box; }
                body {
                    margin: 0;
                    padding: 3mm 4mm 8mm 4mm;
                    width: 78mm;
                    max-width: 78mm;
                    font-family: 'Cairo', 'Outfit', Tahoma, Arial, sans-serif;
                    font-size: 11.5px;
                    line-height: 1.35;
                    color: #000;
                    background: #fff;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                table { width: 100%; border-collapse: collapse; }
            </style>
        </head>
        <body>
            ${htmlContent}
        </body>
        </html>
    `);
    doc.close();

    setTimeout(() => {
        try {
            printFrame.contentWindow.focus();
            printFrame.contentWindow.print();
        } catch (e) {
            window.print();
        }
    }, 150);
};
</script>
