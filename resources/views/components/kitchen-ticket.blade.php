@props(['order' => null, 'settings' => [], 'id' => 'kitchen-ticket-print-area'])

<style>
.kitchen-ticket-container {
    width: 100%;
    max-width: 80mm;
    margin: 0 auto;
    background: #ffffff;
    color: #000000;
    font-family: 'Cairo', 'Outfit', Tahoma, Arial, sans-serif;
    font-size: 12px;
    line-height: 1.35;
    padding: 4px;
    box-sizing: border-box;
}

@media print {
    body * {
        visibility: hidden !important;
    }
    #{{ $id }}, #{{ $id }} * {
        visibility: visible !important;
    }
    #{{ $id }} {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 78mm !important;
        max-width: 78mm !important;
        margin: 0 !important;
        padding: 2mm 3mm 6mm 3mm !important;
        background: #fff !important;
        color: #000 !important;
        font-size: 12px !important;
    }
    .no-print {
        display: none !important;
    }
}
</style>

<div id="{{ $id }}" class="kitchen-ticket-container" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}" @if(!isset($order) || !$order) x-show="kitchenTicketData" style="display: none;" @endif>
    @if(isset($order) && $order instanceof \App\Models\Order && !empty($order->id))
        <!-- Server-Side Rendered Kitchen Ticket -->
        <div style="text-align: center; color: #000; font-family: 'Cairo', 'Outfit', Tahoma, sans-serif; font-size: 12px;">
            <!-- Ticket Banner -->
            <div style="margin-bottom: 6px; padding: 4px; border: 2px solid #000; border-radius: 6px; background: #fff;">
                <div style="font-size: 16px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.5px;">
                    👨‍🍳 {{ __('Kitchen Order Ticket (KOT)') }}
                </div>
            </div>

            <!-- Big Prominent Order Number -->
            <div style="margin: 6px 0; padding: 8px 4px; border: 2.5px dashed #000; border-radius: 8px; text-align: center; background: #fdfdfd;">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #333;">
                    {{ __('Order Number') }}
                </div>
                <div style="font-size: 32px; font-weight: 900; line-height: 1.1; margin-top: 3px; font-family: 'Cairo', monospace, sans-serif; letter-spacing: 1px;">
                    #{{ $order->order_number ?: $order->id }}
                </div>
            </div>

            <!-- Essential Kitchen Info (No Prices!) -->
            <div style="text-align: start; font-size: 11.5px; line-height: 1.45; border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 4px 0; margin: 4px 0;">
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
                    <span><strong>{{ __('Date & Time:') }}</strong></span>
                    <span style="font-weight: 700;">{{ $order->created_at->format('Y-m-d H:i') }}</span>
                </div>
                @if($order->table_number)
                    <div style="display: flex; justify-content: space-between; font-size: 13px;">
                        <span><strong>{{ __('Table:') }}</strong></span>
                        <span style="font-weight: 900; background: #000; color: #fff; padding: 0 6px; border-radius: 4px;">{{ $order->table_number }}</span>
                    </div>
                @endif
                <div style="display: flex; justify-content: space-between;">
                    <span>{{ __('Cashier:') }}</span>
                    <span>{{ (!empty($order->serving_captain) && $order->serving_captain !== 'Cashier') ? $order->serving_captain : __('Cashier') }}</span>
                </div>
            </div>

            <!-- Items Table (Item + Quantity ONLY) -->
            <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: start; margin-top: 6px;">
                <thead>
                    <tr style="border-bottom: 2px solid #000;">
                        <th style="padding: 4px 0; text-align: start; font-size: 12px; font-weight: 900;">{{ __('Item Description') }}</th>
                        <th style="padding: 4px 0; text-align: center; width: 55px; font-size: 13px; font-weight: 900;">{{ __('Qty') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalPieces = 0; @endphp
                    @foreach($order->items as $itm)
                        @php $totalPieces += (int)$itm->quantity; @endphp
                        <tr style="border-bottom: 1.5px dashed #666;">
                            <td style="padding: 6px 0; text-align: start; vertical-align: top;">
                                <div style="font-weight: 800; font-size: 14px; line-height: 1.25;">
                                    {{ $itm->item && !empty($itm->item->translated_name) ? $itm->item->translated_name : __($itm->name) }}
                                </div>
                                @if(!empty($itm->size))
                                    <div style="font-size: 11px; font-weight: 700; color: #333; margin-top: 1px;">
                                        ({{ is_array($itm->size) ? ($itm->size[app()->getLocale()] ?? reset($itm->size)) : $itm->size }})
                                    </div>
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
                                    <div style="font-size: 10.5px; color: #444; margin-top: 2px; font-weight: 600;" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
                                        + {{ implode(' + ', $formattedMods) }}
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 6px 0; text-align: center; vertical-align: top; font-weight: 900; font-size: 20px; font-family: monospace;">
                                {{ $itm->quantity }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Summary of Items & Pieces -->
            <div style="border-top: 2px solid #000; margin: 6px 0; padding-top: 4px; display: flex; justify-content: space-between; font-size: 12px; font-weight: 800;">
                <span>{{ __('Total Pieces:') }}</span>
                <span style="font-size: 14px; font-family: monospace;">{{ $totalPieces }}</span>
            </div>

            <!-- Kitchen Notes / Special Instructions -->
            @if(!empty($order->special_instructions))
                <div style="margin-top: 6px; padding: 6px; border: 1.5px dashed #000; border-radius: 6px; background: #fafafa; text-align: start;">
                    <div style="font-weight: 900; font-size: 12px; color: #000; margin-bottom: 2px;">
                        ⚠️ {{ __('Kitchen Notes:') }}
                    </div>
                    <div style="font-size: 12px; font-weight: 700; color: #111;">
                        {{ $order->special_instructions }}
                    </div>
                </div>
            @endif

            <div style="border-top: 1px dashed #000; margin: 8px 0 4px 0;"></div>
            <div style="font-size: 10px; color: #666; font-family: monospace;">
                {{ __('Kitchen Ticket') }} • {{ config('app.name', 'Restaurant') }}
            </div>
        </div>
    @else
        <!-- Client-Side Reactive Alpine Rendered Kitchen Ticket (POS) -->
        <div x-show="kitchenTicketData" style="text-align: center; color: #000; font-family: 'Cairo', 'Outfit', Tahoma, sans-serif; font-size: 12px;">
            <template x-if="kitchenTicketData">
                <div>
                    <!-- Ticket Banner -->
                    <div style="margin-bottom: 6px; padding: 4px; border: 2px solid #000; border-radius: 6px; background: #fff;">
                        <div style="font-size: 16px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.5px;">
                            👨‍🍳 {{ __('Kitchen Order Ticket (KOT)') }}
                        </div>
                    </div>

                    <!-- Big Prominent Order Number -->
                    <div style="margin: 6px 0; padding: 8px 4px; border: 2.5px dashed #000; border-radius: 8px; text-align: center; background: #fdfdfd;">
                        <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #333;">
                            {{ __('Order Number') }}
                        </div>
                        <div style="font-size: 32px; font-weight: 900; line-height: 1.1; margin-top: 3px; font-family: 'Cairo', monospace, sans-serif; letter-spacing: 1px;"
                             x-text="'#' + (kitchenTicketData.order_number || kitchenTicketData.id || (kitchenTicketData.client_uuid ? kitchenTicketData.client_uuid.substring(0, 8) : 'N/A'))">
                        </div>
                    </div>

                    <!-- Essential Kitchen Info (No Prices!) -->
                    <div style="text-align: start; font-size: 11.5px; line-height: 1.45; border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 4px 0; margin: 4px 0;">
                        <div style="display: flex; justify-content: space-between;">
                            <span><strong>{{ __('Order #:') }}</strong></span>
                            <span style="font-weight: 700;" x-text="'#' + (kitchenTicketData.order_number || kitchenTicketData.id || 'N/A')"></span>
                        </div>
                        <template x-if="kitchenTicketData.pickup_token">
                            <div style="display: flex; justify-content: space-between; font-size: 10px; color: #444;">
                                <span>{{ __('Tracking / Pickup Token:') }}</span>
                                <span style="font-weight: 700; font-family: monospace;" x-text="kitchenTicketData.pickup_token"></span>
                            </div>
                        </template>
                        <div style="display: flex; justify-content: space-between;">
                            <span><strong>{{ __('Date & Time:') }}</strong></span>
                            <span style="font-weight: 700;" x-text="kitchenTicketData.created_at"></span>
                        </div>
                        <template x-if="kitchenTicketData.table_number">
                            <div style="display: flex; justify-content: space-between; font-size: 13px;">
                                <span><strong>{{ __('Table:') }}</strong></span>
                                <span style="font-weight: 900; background: #000; color: #fff; padding: 0 6px; border-radius: 4px;" x-text="kitchenTicketData.table_number"></span>
                            </div>
                        </template>
                        <div style="display: flex; justify-content: space-between;">
                            <span>{{ __('Cashier:') }}</span>
                            <span x-text="kitchenTicketData.cashier_name || '{{ __('Cashier') }}'"></span>
                        </div>
                    </div>

                    <!-- Items Table (Item + Quantity ONLY) -->
                    <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: start; margin-top: 6px;">
                        <thead>
                            <tr style="border-bottom: 2px solid #000;">
                                <th style="padding: 4px 0; text-align: start; font-size: 12px; font-weight: 900;">{{ __('Item Description') }}</th>
                                <th style="padding: 4px 0; text-align: center; width: 55px; font-size: 13px; font-weight: 900;">{{ __('Qty') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(itm, idx) in kitchenTicketData.items" :key="idx">
                                <tr style="border-bottom: 1.5px dashed #666;">
                                    <td style="padding: 6px 0; text-align: start; vertical-align: top;">
                                        <div style="font-weight: 800; font-size: 14px; line-height: 1.25;" x-text="itm.name"></div>
                                        <template x-if="itm.size">
                                            <div style="font-size: 11px; font-weight: 700; color: #333; margin-top: 1px;" x-text="'(' + itm.size + ')'"></div>
                                        </template>
                                        <template x-if="itm.modifiers && itm.modifiers.length > 0">
                                            <div style="font-size: 10.5px; color: #444; margin-top: 2px; font-weight: 600;" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}"
                                                 x-text="'+ ' + (Array.isArray(itm.modifiers) ? itm.modifiers.map(m => typeof m === 'object' && m !== null ? (m.name || m.label || '') : m).filter(Boolean).join(' + ') : itm.modifiers)">
                                            </div>
                                        </template>
                                    </td>
                                    <td style="padding: 6px 0; text-align: center; vertical-align: top; font-weight: 900; font-size: 20px; font-family: monospace;" x-text="itm.quantity"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <!-- Summary of Items & Pieces -->
                    <div style="border-top: 2px solid #000; margin: 6px 0; padding-top: 4px; display: flex; justify-content: space-between; font-size: 12px; font-weight: 800;">
                        <span>{{ __('Total Pieces:') }}</span>
                        <span style="font-size: 14px; font-family: monospace;" x-text="kitchenTicketData.items ? kitchenTicketData.items.reduce((sum, itm) => sum + parseInt(itm.quantity || 1), 0) : 0"></span>
                    </div>

                    <!-- Kitchen Notes / Special Instructions -->
                    <template x-if="kitchenTicketData.notes || kitchenTicketData.special_instructions">
                        <div style="margin-top: 6px; padding: 6px; border: 1.5px dashed #000; border-radius: 6px; background: #fafafa; text-align: start;">
                            <div style="font-weight: 900; font-size: 12px; color: #000; margin-bottom: 2px;">
                                ⚠️ {{ __('Kitchen Notes:') }}
                            </div>
                            <div style="font-size: 12px; font-weight: 700; color: #111;" x-text="kitchenTicketData.notes || kitchenTicketData.special_instructions"></div>
                        </div>
                    </template>

                    <div style="border-top: 1px dashed #000; margin: 8px 0 4px 0;"></div>
                    <div style="font-size: 10px; color: #666; font-family: monospace;">
                        {{ __('Kitchen Ticket') }} • {{ config('app.name', 'Restaurant') }}
                    </div>
                </div>
            </template>
        </div>
    @endif
</div>

<script>
window.printKitchenTicket = function(htmlContent) {
    let printFrame = document.getElementById('kitchen-print-iframe');
    if (!printFrame) {
        printFrame = document.createElement('iframe');
        printFrame.id = 'kitchen-print-iframe';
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
            <title>{{ __('Kitchen Ticket') }}</title>
            <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
            <style>
                @page { margin: 0; size: 80mm auto; }
                * { box-sizing: border-box; }
                body {
                    margin: 0;
                    padding: 2mm 3mm 6mm 3mm;
                    width: 78mm;
                    max-width: 78mm;
                    font-family: 'Cairo', 'Outfit', Tahoma, Arial, sans-serif;
                    font-size: 12px;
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
