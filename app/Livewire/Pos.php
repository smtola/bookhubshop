<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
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
    public ?int $categoryId = null;
    public array $cart = [];
    public string $payment_method = '';
    public ?string $customerName = null;
    public ?string $customerPhone = null;
    public ?string $senderPhone = '096 914 2525';
    public ?string $logistic = null;
    public ?string $location = null;
    public float $discount = 0.0;

    protected array $rules = [
        'discount' => 'numeric|min:0',
        'customerName' => 'required|string|max:255',
        'customerPhone' => 'required|string|max:50',
        'senderPhone' => 'required|string|max:50',
        'logistic' => 'required|string|max:255',
        'location' => 'required|string|max:255',
    ];

    protected $queryString = [
        'search' => ['except' => ''],
        'categoryId' => ['except' => null],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryId(): void
    {
        $this->resetPage();
    }

    public function performSearch(): void
    {
        $this->resetPage();
    }

    public function addToCart(int $productId): void
    {
        $product = Product::find($productId);
        if (! $product) {
            return;
        }

        $key = (string) $productId;
        if (! isset($this->cart[$key])) {
            $this->cart[$key] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => (float) $product->unit_price,
                'image_url' => $product->image_url,
                'quantity' => 0,
                'max' => (int) ($product->quantity_available ?? 0),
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
        $sum = 0.0;
        foreach ($this->cart as $item) {
            $sum += (float) $item['price'] * (int) $item['quantity'];
        }
        return round($sum, 2);
    }

    public function checkout(): void
    {
        // Clear any stale validation errors from previous attempts
        $this->resetErrorBag();

        if (empty($this->cart)) {
            $this->addError('cart', 'Your cart is empty. Add items before checkout.');
            $this->dispatch('pos-error', message: 'Your cart is empty. Add items before checkout.');
            // Browser events are not available; rely on Livewire dispatch only
            return;
        }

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

        $printUrl = null;
        $formattedDate = Carbon::now()->format('d-m-Y');

        DB::transaction(function () use (&$printUrl, $formattedDate) {
            $subtotal = $this->getSubtotalProperty();
            $discountPercentage = (float) $this->discount;
            if ($discountPercentage < 0) {
                $discountPercentage = 0.0;
            }
            if ($discountPercentage > 100) {
                $discountPercentage = 100.0;
            }
            $discountAmount = ($subtotal * $discountPercentage) / 100;
            $tax = 0;
            $total = $subtotal - $discountAmount;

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
                'discount' => $discountPercentage,
                'tax' => $tax,
                'total_amount' => $total,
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
                    'subtotal' => round($price * $quantity, 2),
                ]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => Auth::id(),
                    'type' => 'out',
                    'quantity' => $quantity,
                    'selling_price' => $price,
                    'movement_date' => $formattedDate,
                    'note' => 'POS checkout',
                ]);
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
                        $lines[] = e($pname) . ' ×' . $it->quantity . ' = ' . number_format((float) $it->subtotal, 2) . ' KHR';
                    }
                
                    $lines[] = '';
                    $lines[] = '💳 <b>ព័ត៌មានការទូទាត់</b>';
                    $lines[] = '💰 តម្លៃសរុប: ' . number_format((float) $total, 2) . ' KHR';
                    $lines[] = '📊 ស្ថានភាព: ' . e($this->payment_method);
                    $lines[] = '⏱️ ថ្ងៃលក់:'. e($formattedDate);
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
                'products' => $productsList,
                'total_amount' => number_format((float) $total, 2) . ' KHR',
            ]);

            $this->clearCart();
            $this->discount = 0.0;
            $this->customerName = null;
            $this->customerPhone = null;
            $this->senderPhone = null;
            $this->logistic = null;
            $this->location = null;
            $this->payment_method = '';
            $this->resetValidation();
            $this->dispatch('pos-checked-out');
            // Browser events are not available; rely on Livewire dispatch only
        });

        if ($printUrl) {
            $this->dispatch('pos-print', url: $printUrl);
        }
    }

    #[Layout('pos')]
    public function render()
    {
        $products = Product::query()
            ->when($this->search !== '', function ($q) {
                $q->where(function ($sq) {
                    $sq->where('name', 'like', '%' . $this->search . '%');
                });
            })
            ->where('quantity_available', '>', 0)
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.pos', [
            'products' => $products,
        ]);
    }
}


