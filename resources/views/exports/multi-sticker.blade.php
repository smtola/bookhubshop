<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />

    <meta name="application-name" content="{{ config('app.name') }}" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
        <!-- Favicon and Apple Touch Icons -->
        <link rel="icon" type="image/png" href="{{ asset('logo.jpg') }}" sizes="32x32">

        <link rel="apple-touch-icon" sizes="57x57" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="60x60" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="72x72" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="114x114" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="120x120" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="144x144" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="152x152" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('logo.jpg') }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('logo.jpg') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('logo.jpg') }}">
        <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('logo.jpg') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('logo.jpg') }}">
        <meta name="msapplication-TileColor" content="#ffffff">
        <meta name="msapplication-TileImage" content="{{ asset('logo.jpg') }}">
        <meta name="theme-color" content="#ffffff">    <title>{{ config('app.name') }}</title>

        <style>
            @page {
                size: 80mm 297mm; 
                margin: 0;
            }
            *,body {
                font-family: 'Khmer OS', sans-serif;
                font-size: 16px;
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
                font-size: 16px;
            }
    
            .field {
                display: flex;
                justify-content: space-between;
                margin-bottom: 2px;
            }
    
            .field-label {
                font-weight: bold;
            }
    
            .field-value {
                font-weight: bold;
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
                font-size: 16px;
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
                font-size: 13px;
            }
    
            th {
                font-weight: bold;
                border-bottom: 1px dashed #000;
                padding: 3px;
            }
    
            td {
                padding: 2px 3px;
            }
    
            /* Safari and iOS specific styles */
            @media print {
                body {
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
            }
    
            /* Hide print button when printing */
            @media print {
                #printButtonContainer {
                    display: none !important;
                }
            }
    
            /* Safari specific print button styling */
            .safari-print-button {
                background: #007AFF;
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 8px;
                cursor: pointer;
                font-size: 16px;
                font-weight: 600;
                margin: 10px auto;
                display: block;
                box-shadow: 0 2px 8px rgba(0, 122, 255, 0.3);
            }
    
            .safari-print-button:hover {
                background: #0056CC;
            }
        </style>
</head>
<body>
    @foreach ($sales as $sale)
        <div class="sticker">
            <div class="header">
                <div class="item-head">តៀមតម្រា - Tiem Domra</div>
                <div class="item-head">SHIPPING LABEL</div>
                <div class="footer">
                    <div style="display: flex; justify-content:space-between;">
                        <span>
                            លេខវិក្កយបត្រ:
                        </span>
                        <span>
                            {{ $sale->reference ?? 'N/A' }}
                        </span>
                    </div>
                    <div style="display: flex; justify-content:space-between;">
                        <span>
                            ថ្ងៃចេញវិក្កយបត្រ: 
                        </span>
                        <span>
                            {{ now()->format('d-m-Y H:i A') }}
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="field">
                <span class="field-label">ឈ្មោះអតិថិជន:</span>
                <span class="field-value">{{ $sale->customer->name ?? 'N/A' }}</span>
            </div>

            <div class="field">
                <span class="field-label">អ្នកទទួល:</span>
                <span class="field-value">{{ $sale->customer->customer_phone ?? 'N/A' }}</span>
            </div>

            <div class="field">
                <span class="field-label">ទូរស័ព្ទអ្នកផ្ញើ:</span>
                <span class="field-value">{{ $sale->customer->sender_phone ?? 'N/A' }}</span>
            </div>

            <div class="field">
                <span class="field-label ">ក្រុមហ៊ុនបញ្ញើ:</span>
                <span class="field-value">{{ $sale->customer->logistic }}</span>
            </div>

            <div class="field">
                <span class="field-label">ទីតាំង:</span>
                <span class="field-value">{{ $sale->customer->location ?? 'N/A' }}</span>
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
                            @if(($item->product->sale_type ?? 'individual') === 'set' && $item->product->setItems()->exists())
                                <tr>
                                    <td style="padding: 2px 3px;">
                                        <div>{{ $item->product->name ?? 'N/A' }}</div>
                                        <div style="font-size: 9px; color: #666;">
                                            {{ $item->product->items_per_set ?? 1 }} items/set: 
                                            {{ collect($item->product->setItems)->map(function($setItem) {
                                                return ($setItem->itemProduct->name ?? 'N/A') . ' × ' . $setItem->quantity;
                                            })->implode(', ') }}
                                        </div>
                                    </td>
                                    <td style="text-align: center; padding: 2px 3px;">{{ $item->quantity }}</td>
                                    <td style="text-align: right; padding: 2px 3px;">{{ number_format($item->selling_price * $item->quantity, 0) }} KHR</td>
                                </tr>
                            @else
                                <tr>
                                    <td style="padding: 2px 3px;">{{ $item->product->name ?? 'N/A' }}</td>
                                    <td style="text-align: center; padding: 2px 3px;">{{ $item->quantity }}</td>
                                    <td style="text-align: right; padding: 2px 3px;">{{ number_format($item->selling_price * $item->quantity, 0) }} KHR</td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
                @else
                <div class="product-item">No products</div>
                @endif
            </div>

            <div class="total">
                <span>ថ្លៃដឹកជញ្ជូន: {{ number_format($sale->delivery_fee , 0) }} KHR</span>
                <br/>   
                <span class="">តម្លៃសរុប: {{ number_format($sale->subtotal, 0) }} KHR</span> <br/>
                <span class="">ចុះតម្លៃក្នុងការលក់: {{ number_format($sale->total_discount, 0) }} KHR</span> <br/>
                <span class="">ពន្ធក្នុងការលក់ (VAT): {{ number_format($sale->tax, 0) }} KHR</span> <br/>
                <span class="">ប្រាក់ដែលត្រូវបង់: {{ number_format($sale->grand_total, 0) }} KHR</span> <br/>
            </div>
            <div style="font-weight:bold; text-align:center; text-size:12px;">
                <hr>
                <span >ស្ថានភាព: {{ $sale->payment_method }}</span>
                @if($sale->remark)
                    <br/>
                <span >ចំណាំ: {{ $sale->remark }}</span>
                @endif
            </div>
        </div>

        @if (!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach

</body>
</html>
