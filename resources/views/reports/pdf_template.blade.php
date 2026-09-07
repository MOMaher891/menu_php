<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle ?? __('Report Export') }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 15mm;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #ffffff;
            color: #1e293b;
            margin: 0;
            padding: 20px;
            font-size: 12px;
            direction: {{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }};
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f59e0b;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header-title {
            font-size: 20px;
            font-weight: bold;
            color: #0f172a;
        }
        .header-subtitle {
            font-size: 11px;
            color: #64748b;
            margin-top: 4px;
        }
        .meta-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 15px;
            margin-bottom: 20px;
            display: flex;
            gap: 20px;
            font-size: 11px;
        }
        .meta-item strong {
            color: #0f172a;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: 600;
            text-align: {{ app()->getLocale() == 'ar' ? 'right' : 'left' }};
            padding: 10px 12px;
            font-size: 11px;
            text-transform: uppercase;
        }
        td {
            padding: 9px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
            text-align: {{ app()->getLocale() == 'ar' ? 'right' : 'left' }};
        }
        tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #94a3b8;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Top Action Toolbar for Browser View -->
    <div class="no-print" style="margin-bottom: 20px; text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};">
        <button onclick="window.print()" style="background-color: #f59e0b; color: #000; border: none; padding: 8px 18px; border-radius: 6px; font-weight: bold; cursor: pointer;">
            🖨️ {{ __('Print / Save as PDF') }}
        </button>
        <button onclick="window.close()" style="background-color: #64748b; color: #fff; border: none; padding: 8px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; margin-inline-start: 8px;">
            ❌ {{ __('Close') }}
        </button>
    </div>

    <!-- Document Header -->
    <div class="header">
        <div>
            <div class="header-title">📋 {{ $reportTitle ?? __('Report') }}</div>
            <div class="header-subtitle">{{ config('app.name', 'Menu PHP') }} - {{ __('Export System') }}</div>
        </div>
        <div style="text-align: {{ app()->getLocale() == 'ar' ? 'left' : 'right' }};">
            <div style="font-weight: bold; color: #f59e0b;">{{ date('Y-m-d H:i') }}</div>
            <div style="font-size: 10px; color: #64748b;">{{ __('Generated At') }}</div>
        </div>
    </div>

    <!-- Metadata / Active Filters Info -->
    @if(!empty($filterInfo))
        <div class="meta-box">
            @foreach($filterInfo as $label => $val)
                <div class="meta-item">
                    <strong>{{ $label }}:</strong> <span>{{ $val }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Data Table -->
    <table>
        <thead>
            <tr>
                @foreach($headings as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headings) }}" style="text-align: center; color: #94a3b8; padding: 20px;">
                        {{ __('No records available for the selected filters.') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Summary / Total Row if provided -->
    @if(!empty($totals))
        <div style="margin-top: 15px; background-color: #f1f5f9; padding: 12px; border-radius: 6px; font-weight: bold;">
            <div style="display: flex; justify-content: space-between;">
                @foreach($totals as $tLabel => $tVal)
                    <div><strong>{{ $tLabel }}:</strong> {{ $tVal }}</div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Document Footer -->
    <div class="footer">
        <div>{{ __('Report generated automatically from System') }}</div>
        <div>{{ __('Page 1 of 1') }}</div>
    </div>

    @if(!empty($autoPrint))
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    window.print();
                }, 500);
            });
        </script>
    @endif

</body>
</html>
