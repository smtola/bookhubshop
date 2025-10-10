<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />

    <meta name="application-name" content="{{ config('app.name') }}" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ config('app.name') }}</title>

    <style>
        @page {
            size: 80mm 297mm; 
            margin: 0;
        }
        *,body {
            font-family: 'Khmer OS', sans-serif;
            font-size: 12px;
            width: 80mm;
            margin: 0 auto;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .sticker {
            box-sizing: border-box;
            width: 100%;
            padding: 6px 8px;
        }

        .header {
            border-bottom: 1px dashed #000;
            margin-bottom: 4px;
            padding-bottom: 2px;
        }
        
        .item-head {
            text-align: center;
            font-weight: bold;
            font-size: 14px;
        }

        .field {
            display: inline-block;
            margin-bottom: 2px;
        }

        .field-label {
            font-weight: bold;
        }

        .field-value{
            float: right;
        }

        .products {
            margin-top: 3px;
            margin-bottom: 4px;
        }

        .product-item {
            margin-left: 8px;
            line-height: 1.3;
        }

        .total {
            border-top: 1px dashed #000;
            font-weight: bold;
            text-align: right;
            margin-top: 3px;
            padding-top: 3px;
        }

        .footer {
            font-weight: bold;
            font-size: 12px;
            margin-top: 4px;
            border-top: 1px dashed #ccc;
        }

        .page-break {
            page-break-after: always;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            font-family: 'notosanskhmer';
            font-size: 11px;
        }

        th {
            font-weight: bold;
            border-bottom: 1px dashed #000;
            padding: 3px;
        }

        td {
            padding: 2px 3px;
        }
    </style>
</head>
<body>
    <div class="sticker">
        <div class="header">
            <div class="item-head">SHIPPING LABEL</div>
            <div class="footer">
                <div>លេខវិក្កយបត្រ: {{ $sale->reference ?? 'N/A' }}</div>
                <div>ថ្ងៃចេញវិក្កយបត្រ: {{ now()->format('d-m-Y H:i A') }}</div>
            </div>
        </div>
        
        <div class="field">
            <span class="field-label">ឈ្មោះអតិថិជន:</span>
            <span class="field-value">{{ $customerName }}</span>
        </div>
        
        <div class="field">
            <span class="field-label ">អ្នកទទួល: </span>
            <span class="field-value">{{ $customerPhone }}</span>
        </div>
        
        <div class="field">
            <span class="field-label ">ទូរស័ព្ទអ្នកផ្ញើ:</span>
            <span class="field-value">{{ $senderNumber }}</span>
        </div>
        
        <div class="field">
            <span class="field-label ">ក្រុមហ៊ុនបញ្ញើ:</span>
            <span class="field-value">{{ $logistic }}</span>
        </div>
        
        <div class="field">
            <span class="field-label ">ទីតាំង:</span>
            <span class="field-value">{{ $location }}</span>
        </div>
        
        <div class="products">
            @if($sale && $sale->items && $sale->items->count())
            <table style="width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 11px;">
                <thead>
                    <tr>
                        <th style="border-bottom: 1px dashed #000; text-align: left; padding: 3px;">សៀវភៅ</th>
                        <th style="border-bottom: 1px dashed #000; text-align: center; padding: 3px;">ចំនួន</th>
                        <th style="border-bottom: 1px dashed #000; text-align: right; padding: 3px;">តម្លៃសរុប</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sale->items as $item)
                        <tr>
                            <td style="padding: 2px 3px;">{{ $item->product->name ?? 'N/A' }}</td>
                            <td style="text-align: center; padding: 2px 3px;">{{ $item->quantity }}</td>
                            <td style="text-align: right; padding: 2px 3px;">${{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @else
            <div class="product-item">{{ $products }}</div>
            @endif
            
        </div>
        
        <div class="total">
            <span class="">តម្លៃសរុប: {{ $totalAmount }}</span>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded'); // check if script runs
            window.print();
        });
    </script>
</body>
</html>
