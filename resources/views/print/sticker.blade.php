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
        
        <!-- Safari/iOS Print Button -->
        <div id="printButtonContainer" style="text-align: center; margin-top: 15px; padding: 10px;">
            <button id="safariPrintButton" class="safari-print-button" onclick="handleSafariPrint()">
                🖨️ Print Sticker
            </button>
            <p style="font-size: 12px; color: #666; margin-top: 8px;">
                Click to print this shipping label
            </p>
        </div>
    </div>

    <script>
        // Detect Safari and iOS
        function isSafari() {
            return /^((?!chrome|android).)*safari/i.test(navigator.userAgent);
        }

        function isIOS() {
            return /iPad|iPhone|iPod/.test(navigator.userAgent);
        }

        function isMobile() {
            return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        }

        // Safari/iOS specific print handling
        function handleSafariPrint() {
            console.log('Safari print triggered');
            
            if (isIOS() || isSafari()) {
                // For Safari and iOS, use a more direct approach
                try {
                    // Hide the print button before printing
                    document.getElementById('printButtonContainer').style.display = 'none';
                    
                    // Trigger print
                    window.print();
                    
                    // Show button again after a delay (in case print is cancelled)
                    setTimeout(function() {
                        document.getElementById('printButtonContainer').style.display = 'block';
                    }, 2000);
                    
                } catch (e) {
                    console.error('Safari print error:', e);
                    // Fallback: show button again
                    document.getElementById('printButtonContainer').style.display = 'block';
                }
            } else {
                // For other browsers, use standard approach
                window.print();
            }
        }

        // Auto-print attempt for all browsers
        function attemptAutoPrint() {
            console.log('Attempting auto-print for all browsers');
            
            // Immediate attempt
            try {
                console.log('Immediate auto-print attempt');
                window.print();
            } catch (e) {
                console.log('Immediate print failed:', e);
            }
            
            // Multiple attempts with different timing for better success rate
            setTimeout(function() {
                console.log('Auto-print attempt 1 (100ms)');
                window.print();
            }, 100);
            
            setTimeout(function() {
                console.log('Auto-print attempt 2 (300ms)');
                window.print();
            }, 300);
            
            setTimeout(function() {
                console.log('Auto-print attempt 3 (500ms)');
                window.print();
            }, 500);
            
            setTimeout(function() {
                console.log('Auto-print attempt 4 (1000ms)');
                window.print();
            }, 1000);
            
            // Show manual button as fallback after 3 seconds
            setTimeout(function() {
                console.log('Showing manual print button as fallback');
                document.getElementById('printButtonContainer').style.display = 'block';
            }, 3000);
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded - Browser:', navigator.userAgent);
            console.log('Is Safari:', isSafari());
            console.log('Is iOS:', isIOS());
            console.log('Is Mobile:', isMobile());
            
            // Attempt auto-print for all browsers
            attemptAutoPrint();
        });

        // Fallback for when DOMContentLoaded might not fire
        window.addEventListener('load', function() {
            console.log('Window loaded - attempting auto-print');
            attemptAutoPrint();
        });

        // Immediate attempt if page is already loaded
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', attemptAutoPrint);
        } else {
            console.log('Document already loaded - attempting auto-print immediately');
            setTimeout(attemptAutoPrint, 50);
        }

        // Handle print dialog events (Safari specific)
        window.addEventListener('beforeprint', function() {
            console.log('Before print event');
            document.getElementById('printButtonContainer').style.display = 'none';
        });

        window.addEventListener('afterprint', function() {
            console.log('After print event');
            // Show button again after printing
            setTimeout(function() {
                document.getElementById('printButtonContainer').style.display = 'block';
            }, 500);
        });
    </script>
</body>
</html>
