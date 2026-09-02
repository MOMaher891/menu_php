@include('components.thermal-receipt', [
    'order' => $order ?? null,
    'settings' => $settings ?? null,
    'id' => $id ?? 'receipt-print-area',
])
