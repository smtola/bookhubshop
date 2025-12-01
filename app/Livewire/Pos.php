<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleOffline;
use App\Models\Customer;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
// use App\Livewire\Carbon;
use Carbon\Carbon;

class Pos extends Component
{
    use WithPagination;

    public string $search = '';
    public $categoryId = null;
    public ?string $saleTypeFilter = null;
    public array $cart = [];
    public string $payment_method = '';
    public ?string $customerName = null;
    public ?string $customerPhone = null;
    public ?string $senderPhone = '010 562 353';
    public ?string $logistic = null;
    public ?string $location = null;
    public ?string $remark = null;
    public float $discount = 0;
    public float $tax =0;
    public float $delivery_fee = 0.00;
    public $isOnlineSale = false;
    public $isProcess = false;

    protected array $rules = [
        'discount' => 'numeric|min:0',
        'customerName' => 'required|string|max:255',
        'customerPhone' => 'required|string|max:50',
        'senderPhone' => 'required|string|max:50',
        'logistic' => 'required|string|max:255',
        'location' => 'required|string|max:255',
        'payment_method' => 'required',
    ];

    protected $queryString = [
        'search' => ['except' => ''],
        'categoryId' => ['except' => null],
        'saleTypeFilter' => ['except' => null],
    ];

    public function mount(){
        $this->delivery_fee = 0.00;
        if(Auth::user()->role->name !== 'Store'){
            $this->isOnlineSale = false;
        }else{
            $this->isOnlineSale = true;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryId(): void
    {
        $this->resetPage();
    }

    public function updatingSaleTypeFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->categoryId = null;
        $this->saleTypeFilter = null;
        $this->resetPage();
    }

    public function performSearch(): void
    {
        $this->resetPage();
    }

    public function handleBarcodeOrSearch(string $value): void
    {
        $trimmedValue = trim($value);
        
        // If the value looks like a barcode (alphanumeric, typically 8+ characters)
        // or if it's a numeric value, try to scan it first
        if (!empty($trimmedValue) && (strlen($trimmedValue) >= 3)) {
            // Try to find product by barcode first
            $product = Product::where('barcode', $trimmedValue)->first();
            
            if ($product) {
                // Found by barcode, scan it
                $this->scanBarcode($trimmedValue);
                $this->search = ''; // Clear search after scanning
                return;
            }
        }
        
        // Otherwise, perform normal search
        $this->performSearch();
    }

    public function scanBarcode(string $barcode): void
    {
        $trimmedBarcode = trim($barcode);
        
        if (empty($trimmedBarcode)) {
            return;
        }

        // Clear search field
        $this->search = '';

        $product = Product::where('barcode', $trimmedBarcode)->first();
        
        if (!$product) {
            $this->dispatch('pos-error', message: 'Product with barcode "' . e($trimmedBarcode) . '" not found.');
            return;
        }

        // Check if product has stock
        $saleType = $product->sale_type ?? 'individual';
        $hasStock = false;

        if ($saleType === 'individual') {
            $hasStock = (int) ($product->quantity_available ?? 0) > 0;
        } else {
            $itemProducts = $product->getItemProducts();
            if ($itemProducts->isEmpty()) {
                $hasStock = (int) ($product->quantity_available ?? 0) > 0;
            } else {
                foreach ($itemProducts as $itemProduct) {
                    if ($itemProduct['product'] && (int) ($itemProduct['product']->quantity_available ?? 0) > 0) {
                        $hasStock = true;
                        break;
                    }
                }
            }
        }

        if (!$hasStock) {
            $this->dispatch('pos-error', message: 'Product "' . e($product->name) . '" is out of stock.');
            return;
        }

        // Add to cart using existing method
        $this->addToCart($product->id);
        
        // Dispatch success message
        $this->dispatch('pos-checked-out', message: 'Product "' . e($product->name) . '" added to cart.');
    }

    public function addToCart(int $productId): void
    {
        $product = Product::find($productId);
        if (! $product) {
            return;
        }

        $key = (string) $productId;
        if (! isset($this->cart[$key])) {
            $saleType = $product->sale_type ?? 'individual';
            $itemsPerSet = (int) ($product->items_per_set ?? 1);
            
            // Calculate max quantity based on sale type
            $maxQuantity = 0;
            if ($saleType === 'individual') {
                $maxQuantity = (int) ($product->quantity_available ?? 0);
            } else {
                // For sets with linked products, calculate min available across all items
                $itemProducts = $product->getItemProducts();
                
                if ($itemProducts->isEmpty()) {
                    // No linked products, use old logic
                    $totalItems = (int) ($product->quantity_available ?? 0);
                    $maxQuantity = floor($totalItems / $itemsPerSet);
                } else {
                    // Calculate minimum sets available based on linked products
                    $setsAvailable = [];
                    foreach ($itemProducts as $itemProduct) {
                        if ($itemProduct['product']) {
                            $availableQty = (int) ($itemProduct['product']->quantity_available ?? 0);
                            $neededPerSet = (int) $itemProduct['quantity_per_set'];
                            $setsAvailable[] = floor($availableQty / $neededPerSet);
                        }
                    }
                    $maxQuantity = !empty($setsAvailable) ? min($setsAvailable) : 0;
                }
            }
            
            // Get set items info for display
            $setItemsInfo = '';
            if ($saleType === 'set') {
                $itemProducts = $product->getItemProducts();
                if (!$itemProducts->isEmpty()) {
                    $setItemsInfo = $itemProducts->take(3)->map(function ($item) {
                        if ($item['product']) {
                            return $item['product']->name . ' × ' . $item['quantity_per_set'];
                        }
                        return null;
                    })->filter()->implode(', ');
                    if ($itemProducts->count() > 3) {
                        $setItemsInfo .= ' +' . ($itemProducts->count() - 3) . ' more';
                    }
                }
            }
            $this->discount = $product->discount ?? 0;
            $this->cart[$key] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => (float) $product->unit_price,
                'image_url' => $product->image_url,
                'quantity' => 0,
                'max' => $maxQuantity,
                'sale_type' => $saleType,
                'items_per_set' => $itemsPerSet,
                'set_items_info' => $setItemsInfo,
                'discount' => $product->discount ?? 0,
            ];
        }

        if ($this->cart[$key]['quantity'] < $this->cart[$key]['max']) {
            $this->cart[$key]['quantity'] += 1;
        }
    }

    public function increase(string $key): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }
        if ($this->cart[$key]['quantity'] < $this->cart[$key]['max']) {
            $this->cart[$key]['quantity'] += 1;
        }
    }

    public function decrease(string $key): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }
        $this->cart[$key]['quantity'] -= 1;
        if ($this->cart[$key]['quantity'] <= 0) {
            unset($this->cart[$key]);
        }
    }

    public function remove(string $key): void
    {
        unset($this->cart[$key]);
    }

    public function clearCart(): void
    {
        $this->cart = [];
    }

    public function getSubtotalProperty(): float
    {
        $sum = 0;
        foreach ($this->cart as $item) {
            $sum += (float) $item['price'] * (int) $item['quantity'];
        }
        return (float) $sum;
    }

    public function getTotalDiscountProperty(): float
    {
        $totalDiscount = 0;
        foreach ($this->cart as $item) {
            $totalDiscount += (float) $item['price'] * (int) $item['quantity'] * (float) $item['discount'] / 100;
        }
        return (float) $totalDiscount;
    }

    public function getTaxProperty(): float
    {
        return (float) $this->subtotal * (float) $this->tax / 100;
    }

    public function getDeliveryFeeProperty(): float
    {
        return (float) $this->delivery_fee;
    }

    public function getGrandTotalProperty(): float
    {
        return (float) $this->subtotal - $this->total_discount + $this->tax + $this->delivery_fee;
    }


    public function checkout(): void
    {
        // Clear any stale validation errors from previous attempts
        $this->resetErrorBag();

        if (empty($this->cart)) {
            // $this->addError('cart', 'Your cart is empty. Add items before checkout.');
            $this->dispatch('pos-error', message: 'Your cart is empty. Add items before checkout.');
            // Browser events are not available; rely on Livewire dispatch only
            return;
        }
        if(empty($this->payment_method)){
            $this->addError('payment_method', 'Payment method is required.');
            return;
        }

        if(!$this->isOnlineSale){
            if (empty($this->customerName)) {
                $this->addError('customerName', 'Customer name is required.');
            }
            if (empty($this->customerPhone)) {
                $this->addError('customerPhone', 'Customer phone is required.');
            }
            if (empty($this->senderPhone)) {
                $this->addError('senderPhone', 'Sender phone is required.');
            }
            if (empty($this->location)) {
                $this->addError('logistic', 'Logistic is required.');
            }
            if (empty($this->location)) {
                $this->addError('location', 'Location is required.');
            }
            if ($this->getErrorBag()->isNotEmpty()) {
                $this->dispatch('pos-error', message: 'Please fill in customer name and phone.');
                // Browser events are not available; rely on Livewire dispatch only
                return;
            }
            $this->validate();
        }

            $printUrl = null;
            $formattedDate = Carbon::now()->format('d-m-Y');
            
            DB::transaction(function () use (&$printUrl, $formattedDate) {
                $subtotal = $this->getSubtotalProperty();
                $totalDiscount = $this->getTotalDiscountProperty();
                $deliveryFee = $this->getDeliveryFeeProperty();
                $tax = $this->getTaxProperty();
                $grandTotal = $subtotal - $totalDiscount + $tax + $deliveryFee;
                
                if(!$this->isOnlineSale){
                    $customerId = null;
                    if ($this->customerName || $this->customerPhone) {
                        $customer = Customer::firstOrCreate(
                            [
                                'customer_phone' => $this->customerPhone,
                            ],
                            [
                                'name' => $this->customerName ?: 'Walk-in',
                                'sender_phone' => $this->senderPhone,
                                'logistic' => $this->logistic,
                                'location' => $this->location,
                            ]
                        );
                        $customerId = $customer->id;
                    }
    
                    $sale = Sale::create([
                        'customer_id' => $customerId,
                        'user_id' => Auth::id(),
                        'reference' => 'BH' . now()->format('Ymd-His'),
                        'subtotal' => $subtotal,
                        'discount' => $totalDiscount,
                        'delivery_fee' => $deliveryFee,
                        'tax' => $tax,
                        'total_amount' => round($grandTotal, 2),
                        'payment_method' => $this->payment_method,
                        'status' => 'UNPRINT',
                        'sale_date' => $formattedDate,
                        'customer_info' => json_encode([
                            'customer_name' => (string) $this->customerName,
                            'customer_phone' => (string) $this->customerPhone,
                            'sender_phone' => (string) $this->senderPhone,
                            'logistic' => (string) $this->logistic,
                            'location' => (string) $this->location,
                        ]),
                        'remark' => $this->remark,
                    ]);
    
                    foreach ($this->cart as $item) {
                        $quantity = (int) $item['quantity'];
                        if ($quantity <= 0) {
                            continue;
                        }
    
                        $product = Product::lockForUpdate()->find($item['product_id']);
                        if (! $product) {
                            continue;
                        }
                        $price = (float) $item['price'];
    
                        SaleItem::create([
                            'sale_id' => $sale->id,
                            'product_id' => $product->id,
                            'quantity' => $quantity,
                            'selling_price' => $price,
                            'subtotal' => $subtotal,
                        ]);
    
                        // Calculate actual quantity to deduct based on sale type
                        $saleType = $item['sale_type'] ?? 'individual';
                        $itemsPerSet = (int) ($item['items_per_set'] ?? 1);
                        
                        if ($saleType === 'set') {
                            // For set products, deduct from linked individual products
                            $itemProducts = $product->getItemProducts();
                            
                            if ($itemProducts->isEmpty()) {
                                // No linked products, deduct using items_per_set (old logic)
                                $actualQuantity = $quantity * $itemsPerSet;
                                
                                StockMovement::create([
                                    'product_id' => $product->id,
                                    'user_id' => Auth::id(),
                                    'type' => 'out',
                                    'quantity' => $actualQuantity,
                                    'selling_price' => $price,
                                    'movement_date' => $formattedDate,
                                    'note' => "POS checkout ($quantity sets × $itemsPerSet items)",
                                ]);
                            } else {
                                // Deduct from each linked product
                                foreach ($itemProducts as $itemProduct) {
                                    if ($itemProduct['product']) {
                                        $deductQuantity = $quantity * $itemProduct['quantity_per_set'];
                                        
                                        StockMovement::create([
                                            'product_id' => $itemProduct['product']->id,
                                            'user_id' => Auth::id(),
                                            'type' => 'out',
                                            'quantity' => $deductQuantity,
                                            'selling_price' => $itemProduct['product']->unit_price,
                                            'movement_date' => $formattedDate,
                                            'note' => "POS checkout - Set: {$product->name} (qty: {$quantity})",
                                        ]);
                                    }
                                }
                            }
                        } else {
                            // Individual product sale
                            $actualQuantity = $quantity;
                            
                            StockMovement::create([
                                'product_id' => $product->id,
                                'user_id' => Auth::id(),
                                'type' => 'out',
                                'quantity' => $actualQuantity,
                                'selling_price' => $price,
                                'movement_date' => $formattedDate,
                                'note' => 'POS checkout',
                            ]);
                        }
                    }
    
                    // Prepare Telegram message
                    try {
                        $botToken = (string) (config('services.telegram.bot_token') ?? '');
                        $chatId = (string) (config('services.telegram.chat_id') ?? '');
                    
                        if ($botToken !== '' && $chatId !== '') {
                            $lines = [];
                            $lines[] = '🧾 <b>ព័ត៌មានលក់</b>';
                            $lines[] = '🔖 លេខយោង: ' . e($sale->reference);
                            $lines[] = '👤 ឈ្មោះអតិថិជន: ' . e($this->customerName);
                            $lines[] = '📱 លេខអ្នកផ្ញើ: ' . e($this->senderPhone);
                            $lines[] = '📞 អ្នកទទួល: ' . e($this->customerPhone);
                            $lines[] = '🚛 ក្រុមហ៊ុនបញ្ញើ: ' . e($this->logistic);
                            $lines[] = '📍 ទីតាំង: ' . e($this->location);
                            $lines[] = '';
                            $lines[] = '📦 <b>សៀវភៅ</b>';
                            
                            foreach ($sale->items()->with('product')->get() as $it) {
                                $pname = $it->product->name ?? 'N/A';
                                $lines[] = e($pname) . ' × ' . $it->quantity . ' = ' . number_format((float) $it->selling_price * $it->quantity, 0) . ' KHR';
                            }
                        
                            $lines[] = '';
                            $lines[] = '💳 <b>ព័ត៌មានការទូទាត់</b>';
                            $lines[] = '💰 តម្លៃសរុប: ' . number_format((float) $this->subtotal, 0) . ' KHR';
                            $lines[] = '💰 ចុះតម្លៃក្នុងការលក់: ' . number_format((float) $this->total_discount, 0) . ' KHR';
                            $lines[] = '💰 ពន្ធក្នុងការលក់ (VAT): ' . number_format((float) $this->tax, 0) . ' KHR';
                            $lines[] = '💰 ថ្លៃដឹកជញ្ជូន: ' . number_format((float) $this->delivery_fee, 0) . ' KHR';
                            $lines[] = '💰 ប្រាក់ដែលត្រូវបង់: ' . number_format((float) $this->grand_total, 0) . ' KHR';
                            $lines[] = '📊 ស្ថានភាព: ' . e($this->payment_method);
                            $lines[] = '⏱️ ថ្ងៃលក់: '. e($formattedDate);
                            $lines[] = '🖊️ ចំណាំ: '. e($this->remark);
                            $text = implode("\n", $lines);
                        
                            $resp = Http::asForm()
                                ->timeout(10)
                                ->post('https://api.telegram.org/bot' . $botToken . '/sendMessage', [
                                    'chat_id' => $chatId,
                                    'text' => $text,
                                    'parse_mode' => 'HTML',
                                ]);
                        
                            if (!($resp->successful() && ($resp->json('ok') === true))) {
                                // You can optionally show a toast or log error
                            }
                        }
                        
                    } catch (\Throwable $e) {
                        // Ignore telegram errors to not block checkout
                    }
    
                    // Build print sticker URL
                    $productsList = collect($this->cart)
                        ->map(fn ($i) => ($i['name'] ?? 'Product') . ' x' . (int) $i['quantity'] . ' - ' . number_format(((float) $i['price']) * (int) $i['quantity'], 2) . ' KHR')
                        ->implode(', ');
    
                    $printUrl = route('print.sticker', [
                        'sale_id' => $sale->id,
                        'customer_name' => $this->customerName,
                        'sender_number' => $this->senderPhone,
                        'customer_phone' => $this->customerPhone,
                        'logistic' => $this->logistic,
                        'location' => $this->location,
                        'payment_method' => $this->payment_method,
                        'products' => $productsList,
                        'subtotal' => number_format((float) $this->subtotal, 0) . ' KHR',
                        'total_discount' => number_format((float) $this->total_discount, 0) . ' KHR',
                        'tax' => number_format((float) $this->tax, 0) . ' KHR',
                        'delivery_fee' => number_format((float) $this->delivery_fee, 0) . ' KHR',
                        'grand_total' => number_format((float) $this->grand_total, 0) . ' KHR',
                    ]);
    
                    $this->clearCart();
                    $this->discount = 0.0;
                    $this->delivery_fee = 0.0;
                    $this->customerName = null;
                    $this->customerPhone = null;
                    $this->senderPhone = null;
                    $this->logistic = null;
                    $this->location = null;
                    $this->remark = null;
                    $this->payment_method = '';
                    $this->resetValidation();
                    $this->dispatch('pos-checked-out');
                    if ($printUrl) {
                        $this->dispatch('pos-print', url: $printUrl);
                    }
                    return;
                }
    
                $saleOffline = SaleOffline::create([
                    'user_id' => Auth::id(),
                    'reference' => 'BH' . now()->format('Ymd-His'),
                    'subtotal' => $subtotal,
                    'discount' => $totalDiscount,
                    'tax' => $tax,
                    'total_amount' => round($grandTotal, 2),
                    'payment_method' => $this->payment_method,
                    'sale_date' => $formattedDate,
                    'remark' => $this->remark,
                ]);
    
                foreach ($this->cart as $item) {
                    $quantity = (int) $item['quantity'];
                    if ($quantity <= 0) {
                        continue;
                    }
    
                    $product = Product::lockForUpdate()->find($item['product_id']);
                    if (! $product) {
                        continue;
                    }

                    $price = (float) $item['price'];
    
                    SaleItem::create([
                        'sale_offline_id' => $saleOffline->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'selling_price' => $price,
                        'subtotal' => $subtotal,
                    ]);
    
                    // Calculate actual quantity to deduct based on sale type
                    $saleType = $item['sale_type'] ?? 'individual';
                    $itemsPerSet = (int) ($item['items_per_set'] ?? 1);
                    
                    if ($saleType === 'set') {
                        // For set products, deduct from linked individual products
                        $itemProducts = $product->getItemProducts();
                        
                        if ($itemProducts->isEmpty()) {
                            // No linked products, deduct using items_per_set (old logic)
                            $actualQuantity = $quantity * $itemsPerSet;
                            
                            StockMovement::create([
                                'product_id' => $product->id,
                                'user_id' => Auth::id(),
                                'type' => 'out',
                                'quantity' => $actualQuantity,
                                'selling_price' => $price,
                                'movement_date' => $formattedDate,
                                'note' => "POS checkout ($quantity sets × $itemsPerSet items)",
                            ]);
                        } else {
                            // Deduct from each linked product
                            foreach ($itemProducts as $itemProduct) {
                                if ($itemProduct['product']) {
                                    $deductQuantity = $quantity * $itemProduct['quantity_per_set'];
                                    
                                    StockMovement::create([
                                        'product_id' => $itemProduct['product']->id,
                                        'user_id' => Auth::id(),
                                        'type' => 'out',
                                        'quantity' => $deductQuantity,
                                        'selling_price' => $itemProduct['product']->unit_price,
                                        'movement_date' => $formattedDate,
                                        'note' => "POS checkout - Set: {$product->name} (qty: {$quantity})",
                                    ]);
                                }
                            }
                        }
                    } else {
                        // Individual product sale
                        $actualQuantity = $quantity;

                        StockMovement::create([
                            'product_id' => $product->id,
                            'user_id' => Auth::id(),
                            'type' => 'out',
                            'quantity' => $actualQuantity,
                            'selling_price' => $price,
                            'movement_date' => $formattedDate,
                            'note' => 'POS checkout',
                        ]);
                    }
                }
                // Prepare Telegram message
                try {
                    $botToken = (string) (config('services.telegram.bot_token') ?? '');
                    $chatId = (string) (config('services.telegram.chat_id') ?? '');
                
                    if ($botToken !== '' && $chatId !== '') {
                        $lines = [];
                        $lines[] = '🧾 <b>ព័ត៌មានលក់ក្នុងហាង</b>';
                        $lines[] = '🔖 លេខយោង: ' . e($saleOffline->reference);
                        $lines[] = '';
                        $lines[] = '📦 <b>សៀវភៅ</b>';
                        
                        foreach ($saleOffline->items()->with('product')->get() as $it) {
                            $pname = $it->product->name ?? 'N/A';
                            $lines[] = e($pname) . ' × ' . $it->quantity . ' = ' . number_format((float) $it->selling_price * $it->quantity, 0) . ' KHR';
                        }
                    
                        $lines[] = '';
                        $lines[] = '💳 <b>ព័ត៌មានការទូទាត់</b>';
                        $lines[] = '💰 តម្លៃសរុប: ' . number_format((float) $this->subtotal, 0) . ' KHR';
                        $lines[] = '💰 ចុះតម្លៃក្នុងការលក់: ' . number_format((float) $this->total_discount, 0) . ' KHR';
                        $lines[] = '💰 ពន្ធក្នុងការលក់ (VAT): ' . number_format((float) $this->tax, 0) . ' KHR';
                        $lines[] = '💰 ប្រាក់ដែលត្រូវបង់: ' . number_format((float) $this->grand_total, 0) . ' KHR';
                        $lines[] = '📊 ស្ថានភាព: ' . e($this->payment_method);
                        $lines[] = '⏱️ ថ្ងៃលក់: '. e($formattedDate);
                        $lines[] = '🖊️ ចំណាំ: '. e($this->remark);
                        $text = implode("\n", $lines);
                    
                        $resp = Http::asForm()
                            ->timeout(10)
                            ->post('https://api.telegram.org/bot' . $botToken . '/sendMessage', [
                                'chat_id' => $chatId,
                                'text' => $text,
                                'parse_mode' => 'HTML',
                            ]);
                    
                        if (!($resp->successful() && ($resp->json('ok') === true))) {
                            // You can optionally show a toast or log error
                        }
                    }
                    
                } catch (\Throwable $e) {
                    // Ignore telegram errors to not block checkout
                }
                // Build print sticker URL
                $productsList = collect($this->cart)
                ->map(fn ($i) => ($i['name'] ?? 'Product') . ' x ' . (int) $i['quantity'] . ' - ' . number_format(((float) $i['price']) * (int) $i['quantity'], 2) . ' KHR')
                ->implode(', ');
            
                $printUrl = route('print.receipt', [
                    'sale_offline_id' => $saleOffline->id,
                    'payment_method' => $this->payment_method,
                    'products' => $productsList,
                    'subtotal' => number_format((float) $this->subtotal, 0) . ' KHR',
                    'total_discount' => number_format((float) $this->total_discount, 0) . ' KHR',
                    'tax' => number_format((float) $this->tax, 0) . ' KHR',
                    'grand_total' => number_format((float) $this->grand_total, 0) . ' KHR',
                ]);

                $this->dispatch('pos-checked-out');
                if ($printUrl) {
                    $this->dispatch('pos-print', url: $printUrl);
                }
            });
    }

    #[Layout('pos')]
    public function render()
    {
        $products = Product::query()
            ->select(['id', 'name', 'barcode', 'category_id', 'image_url', 'unit_price', 'quantity_available', 'sale_type', 'items_per_set'])
            ->with([
                'setItems:id,set_product_id,item_product_id,quantity',
                'setItems.itemProduct:id,name,unit_price,quantity_available'
            ])
            ->when($this->search !== '', function ($q) {
                $q->where(function ($sq) {
                    $sq->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('barcode', 'like', '%' . $this->search . '%');
                });
            })
            // Show all products, but filter individual products to only those with stock
            ->where(function ($q) {
                $q->where(function ($sq) {
                    // Individual products must have stock
                    $sq->where('sale_type', 'individual')
                       ->where('quantity_available', '>', 0);
                })
                ->orWhere('sale_type', 'set'); // Sets are always shown
            })
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when($this->saleTypeFilter, function ($q) {
                if ($this->saleTypeFilter === 'set') {
                    // When filtering for sets only, apply sale_type filter
                    $q->where('sale_type', 'set');
                } elseif ($this->saleTypeFilter === 'individual') {
                    // When filtering for individual only, also check stock
                    $q->where('sale_type', 'individual')
                      ->where('quantity_available', '>', 0);
                }
            })
            ->orderBy('name')
            ->paginate(12);

        // Calculate total stock for set products
        $products->each(function ($product) {
            if ($product->sale_type === 'set') {
                $itemProducts = $product->getItemProducts();
                
                if ($itemProducts->isEmpty()) {
                    // No linked products, use existing quantity_available
                    $product->total_stock = (int) ($product->quantity_available ?? 0);
                } else {
                    // Calculate total stock by summing all individual items
                    $totalStock = 0;
                    foreach ($itemProducts as $itemProduct) {
                        if ($itemProduct['product']) {
                            $totalStock += (int) ($itemProduct['product']->quantity_available ?? 0);
                        }
                    }
                    $product->total_stock = $totalStock;
                }
            }
        });

        $categories = \App\Models\Category::orderBy('name')->get();

        return view('livewire.pos', [
            'products' => $products,
            'categories' => $categories,
        ]);
    }
}


