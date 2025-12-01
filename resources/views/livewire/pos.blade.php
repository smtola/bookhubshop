<div class="min-h-screen bg-gray-50">
    <div class="mx-auto max-w-7xl p-4">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 space-y-4">
                <div class="flex flex-col gap-3">
                    <div class="relative flex-1 flex gap-2">
                        <div class="relative flex-1">
                            <input
                                id="barcode-scanner"
                                wire:model.debounce.300ms="search"
                                type="text"
                                placeholder="Search products, SKU, or scan barcode..."
                                class="w-full rounded-xl border border-gray-200 bg-white py-3 pl-10 pr-4 text-gray-700 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                                autofocus
                                x-data="{
                                    firstCharTime: null,
                                    lastCharTime: null,
                                    charCount: 0,
                                    isBarcodeScanner: false
                                }"
                                x-on:keydown="
                                    const now = Date.now();
                                    const key = $event.key;
                                    
                                    // Track first character
                                    if (firstCharTime === null && key.length === 1 && !['Enter', 'Tab', 'Shift', 'Control', 'Alt', 'Meta'].includes(key)) {
                                        firstCharTime = now;
                                        charCount = 1;
                                    }
                                    
                                    // Track subsequent characters
                                    if (firstCharTime !== null && key.length === 1 && !['Enter', 'Tab', 'Shift', 'Control', 'Alt', 'Meta'].includes(key)) {
                                        lastCharTime = now;
                                        charCount++;
                                    }
                                    
                                    // On Enter, determine if it's a barcode scanner or manual input
                                    if (key === 'Enter') {
                                        $event.preventDefault();
                                        const inputValue = $event.target.value.trim();
                                        const timeDiff = firstCharTime !== null ? (now - firstCharTime) : 0;
                                        
                                        // Barcode scanner detection:
                                        // - Fast input (less than 500ms for all characters) - typical USB scanner
                                        // - OR input length >= 8 characters (typical barcode length)
                                        // - OR numeric/alphanumeric pattern typical of barcodes
                                        if (inputValue.length > 0) {
                                            const isLikelyBarcode = timeDiff < 500 || 
                                                                   inputValue.length >= 8 || 
                                                                   charCount >= 8 ||
                                                                   /^[0-9A-Za-z]{6,}$/.test(inputValue);
                                            
                                            if (isLikelyBarcode) {
                                                // Likely a barcode scanner - try to scan directly
                                                @this.scanBarcode(inputValue).then(() => {
                                                    $event.target.value = '';
                                                    firstCharTime = null;
                                                    lastCharTime = null;
                                                    charCount = 0;
                                                    // Keep focus for next scan
                                                    setTimeout(() => $event.target.focus(), 100);
                                                });
                                            } else {
                                                // Manual input - perform search (which also checks for barcode)
                                                @this.handleBarcodeOrSearch(inputValue);
                                            }
                                        }
                                    }
                                "
                                x-on:blur="
                                    // Reset on blur
                                    firstCharTime = null;
                                    lastCharTime = null;
                                    charCount = 0;
                                "
                            />
                            <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                            </svg>
                            @if(($this->search ?? '') !== '')
                                <button type="button" wire:click="$set('search','')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">&times;</button>
                            @endif
                        </div>
                        <button
                            type="button"
                            onclick="startCameraScanner()"
                            class="px-4 py-3 rounded-xl border border-indigo-500 bg-indigo-600 text-white hover:bg-indigo-700 transition-colors flex items-center gap-2"
                            title="Scan barcode with camera"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="hidden sm:inline">Scan</span>
                        </button>
                    </div>
                    <div class="text-xs text-gray-500">
                        💡 Tip: Use USB barcode scanner (auto-detects), camera scan button, or type to search.
                    </div>
                    
                    <!-- Camera Scanner Modal -->
                    <div id="camera-scanner-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
                        <div class="bg-white rounded-xl p-6 max-w-md w-full">
                            <div class="flex justify-between items-center mb-4">
                                <h3 class="text-lg font-semibold">Scan Barcode</h3>
                                <button onclick="stopCameraScanner()" class="text-gray-500 hover:text-gray-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                            <div id="camera-scanner-container" class="w-full"></div>
                            <p class="text-sm text-gray-600 mt-4 text-center">Point your camera at a barcode</p>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-2">
                        <select wire:model.live="categoryId" class="rounded-lg border-gray-200 bg-white py-2 px-3 text-sm">
                            <option selected value="">All Categories</option>
                            @foreach($categories ?? [] as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        
                        <select wire:model.live="saleTypeFilter" class="rounded-lg border-gray-200 bg-white py-2 px-3 text-sm">
                            <option value="">All Types</option>
                            <option value="individual">Individual</option>
                            <option value="set">Set</option>
                        </select>
                        
                        @if($categoryId || ($saleTypeFilter ?? ''))
                            <button wire:click="clearFilters" class="rounded-lg border border-gray-200 bg-white py-2 px-3 text-sm text-gray-600 hover:bg-gray-50">
                                Clear Filters
                            </button>
                        @endif
                    </div>
                </div>

                @if(($this->search ?? '') !== '' && $products->total() > 0)
                    <div class="text-xs text-gray-500">Found {{ $products->total() }} results for "{{ $this->search }}"</div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-3  gap-4">
                    @forelse($products as $product)
                        <div class="group rounded-xl border border-gray-200 bg-white p-3 shadow-sm hover:shadow-md transition">
                            <div class="aspect-square w-full overflow-hidden rounded-lg bg-gray-100">
                                @if($product->image_url)
                                    <img src="{{ \Illuminate\Support\Str::startsWith($product->image_url, ['http://','https://']) ? $product->image_url : Storage::disk('s3')->url($product->image_url) }}" alt="{{ $product->name }}" class="h-full w-full object-cover" />
                                @else
                                    <div class="h-full w-full grid place-items-center text-gray-400">No Image</div>
                                @endif
                            </div>
                            <div class="mt-3">
                                <div class="flex flex-col items-start justify-between gap-2">
                                    <h3 class="font-semibold text-gray-800 truncate" title="{{ $product->name }}">{{ $product->name }}</h3>
                                    <span class="text-indigo-600 font-bold">KHR {{ number_format($product->unit_price, 2) }}</span>
                                </div>
                                <div class="mt-1 flex items-center gap-2">
                                    @if(($product->sale_type ?? 'individual') === 'set')
                                        <span class="text-xs bg-purple-100 text-purple-700 px-2 py-0.5 rounded font-medium">{{ $product->items_per_set ?? 1 }} items per set</span>
                                    @else
                                        <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded font-medium">Individual</span>
                                    @endif
                                </div>
                                <div class="mt-1 text-xs {{ (($product->sale_type ?? 'individual') === 'set' && $product->setItems()->exists()) || (int)($product->quantity_available ?? 0) > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    @if(($product->sale_type ?? 'individual') === 'set')
                                        @php
                                            $totalStock = $product->total_stock ?? 0;
                                        @endphp
                                        {{ number_format($totalStock) }} in stock
                                    @else
                                        {{ (int)($product->quantity_available ?? 0) }} in stock
                                    @endif
                                </div>
                                <button
                                    wire:click="addToCart({{ $product->id }})"
                                    class="mt-3 w-full rounded-lg bg-indigo-600 py-2.5 text-white font-medium hover:bg-indigo-700 disabled:opacity-50"
                                >Add to cart</button>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-2 sm:col-span-3 xl:col-span-4">
                            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-gray-500">
                                @if(($this->search ?? '') !== '')
                                    <div class="font-medium text-gray-700">No results for "{{ $this->search }}"</div>
                                    <div class="mt-1">Try a different search or clear the search.</div>
                                    <button wire:click="$set('search','')" class="mt-3 inline-flex items-center rounded-lg border bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Clear search</button>
                                @else
                                    <div class="font-medium text-gray-700">No products available</div>
                                    <div class="mt-1">Products with stock will appear here.</div>
                                @endif
                            </div>
                        </div>
                    @endforelse
                </div>

                <div class="flex items-center justify-between">
                    {{ $products->links() }}
                </div>
            </div>

            <div class="lg:col-span-1">
                <div class="sticky top-4 space-y-4">
                    <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
                        <div class="border-b px-4 py-3 font-semibold">Cart</div>
                        <div class="divide-y">
                            @forelse($cart as $key => $item)
                                <div class="flex items-center gap-3 p-3">
                                    <div class="h-12 w-12 overflow-hidden rounded bg-gray-100">
                                        @if($item['image_url'])
                                            <img src="{{ \Illuminate\Support\Str::startsWith($item['image_url'], ['http://','https://']) ? $item['image_url'] : Storage::disk('s3')->url($item['image_url']) }}" alt="{{ $item['name'] }}" class="h-full w-full object-cover" />
                                        @endif
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-start justify-between">
                                            <div>
                                                <div class="text-sm font-medium text-gray-800">{{ $item['name'] }}</div>
                                                <div class="text-xs text-gray-500">KHR {{ number_format($item['price'], 2) }}</div>
                                                @if(($item['sale_type'] ?? 'individual') === 'set')
                                                    <div class="text-xs text-purple-600 font-medium">{{ $item['items_per_set'] ?? 1 }} items/set</div>
                                                    @if(isset($item['set_items_info']))
                                                        <div class="text-xs text-gray-400 mt-0.5">{{ $item['set_items_info'] }}</div>
                                                    @endif
                                                @endif
                                            </div>
                                            <button wire:click="remove('{{ $key }}')" class="text-gray-400 hover:text-rose-600">&times;</button>
                                        </div>
                                        <div class="mt-2 flex items-center gap-2">
                                            <button wire:click="decrease('{{ $key }}')" class="h-8 w-8 rounded border bg-white hover:bg-gray-50">-</button>
                                            <div class="min-w-10 text-center">{{ $item['quantity'] }}</div>
                                            <button wire:click="increase('{{ $key }}')" class="h-8 w-8 rounded border bg-white hover:bg-gray-50">+</button>
                                            <div class="ml-auto text-sm font-semibold">KHR {{ number_format($item['price'] * $item['quantity'], 0) }}</div>
                                        </div>
                                        <h1 class="ml-auto text-sm font-semibold text-end">Discount: {{ number_format($item['discount'], 0) }}%</h1>
                                    </div>
                                </div>
                            @empty
                                <div class="p-4 text-sm text-gray-500">Your cart is empty.</div>
                            @endforelse
                        </div>
                        <div class="border-t p-4 space-y-2">
                            <div class="flex items-center justify-between text-sm">
                                <span>Subtotal</span>
                                <span class="font-semibold">KHR{{ number_format($this->subtotal,0)}}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span>Total Discount</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-gray-500">KHR({{ number_format($this->total_discount, 0) }})</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span>Tax (VAT)</span>
                                <div class="flex items-center gap-2">
                                    <input type="number" readonly step="0.01" min="0" max="100" wire:model.live="tax" class="w-28 rounded-lg border-gray-200 text-right" />
                                    <span class="text-gray-500">%</span>
                                    <span class="text-xs text-gray-500">KHR({{ number_format($this->tax, 0) }})</span>
                                </div>
                            </div>
                            @if (!$this->isOnlineSale)
                            <div class="flex items-center justify-between text-sm">
                                <span>Delivery Fee</span>
                                <div class="flex items-center gap-2">
                                    <input type="number" step="0.01" min="0" wire:model.live="delivery_fee" class="w-28 rounded-lg border-gray-200 text-right" />
                                    <span class="text-xs text-gray-500">KHR</span>
                                </div>
                            </div>
                            @endif
                            <div class="flex items-center justify-between text-base">
                                <span>Grand Total</span>
                                <span class="font-bold">KHR{{ number_format($this->grand_total, 0) }}</span>
                            </div>
                            <div class="pt-2">
                                <label class="block text-xs text-gray-500 mb-1">ម្យោបាយទូទាត់ប្រាក់</label>
                                @if (!$this->isOnlineSale)
                                    <select wire:model="payment_method" class="w-full rounded-lg border-gray-200" required>
                                        <option selected>ជ្រើសរើសការបង់ប្រាក់</option>
                                        <option value="ទូទាត់ប្រាក់រួច">ទូទាត់ប្រាក់រួច</option>
                                        <option value="ទូទាត់ប្រាក់ជាមួយអ្នកដឹក (COD)">ទូទាត់ប្រាក់ជាមួយអ្នកដឹក (COD)</option>
                                    </select>
                                @else
                                    <select wire:model="payment_method" class="w-full rounded-lg border-gray-200" required>
                                        <option selected>ជ្រើសរើសការបង់ប្រាក់</option>
                                        <option value="ABA">ABA</option>
                                        <option value="ACLEDA">ACLEDA</option>
                                        <option value="CASH">CASH</option>
                                    </select>
                                @endif
                                @error('payment_method')
                                    <div class="text-sm text-rose-600">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="pt-2 space-y-2">
                                <label class="block text-xs text-gray-500 mb-1">Customer Info</label>
                                @if (!$this->isOnlineSale)
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="customerName">ឈ្មោះអតិថិជន</label>
                                        <input type="text" wire:model.defer="customerName" placeholder="Customer Name" class="w-full rounded-lg border-gray-200" />
                                        @error('customerName')
                                            <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="customerPhone">អ្នកទទួល</label>
                                        <input type="text" wire:model.defer="customerPhone" placeholder="Customer Phone" class="w-full rounded-lg border-gray-200" />
                                        @error('customerPhone')
                                            <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="w-full">
                                    <label for="senderPhone">លេខអ្នកផ្ញើ</label>
                                    <input type="text" readonly wire:model.defer="senderPhone" placeholder="Sender Phone" class="w-full rounded-lg border-gray-200" />
                                    @error('senderPhone')
                                        <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="w-full">
                                    <label for="senderPhone">ក្រុមហ៊ុនដឹកជញ្ជូន</label>
                                    <select wire:model="logistic" class="w-full rounded-lg border-gray-200">
                                        <option selected>Select Logistic</option>
                                        <option value="VET">VET</option>
                                        <option value="J&T">J&T</option>
                                        <option value="Delivery">Delivery</option>
                                    </select>
                                    @error('logistic')
                                        <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div>
                                    <label for="location">ទីតាំង</label>
                                    <textarea rows="4" cols="50" wire:model.defer="location" placeholder="Location" class="w-full rounded-lg border-gray-200">
                                        
                                    </textarea>
                                    @error('location')
                                        <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                @endif
                                <div>
                                    <label for="remark">ចំណាំ (Remark)</label>
                                    <textarea rows="3" cols="50" wire:model.defer="remark" placeholder="Remark" class="w-full rounded-lg border-gray-200">
                                        
                                    </textarea>
                                    @error('remark')
                                        <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            @error('cart')
                                <div class="text-sm text-rose-600">{{ $message }}</div>
                            @enderror

                            <div class="flex gap-2 pt-2">
                                <button wire:click="clearCart" class="flex-1 rounded-lg border bg-white py-2.5 font-medium hover:bg-gray-50">Clear</button>
                                <button
                                 wire:click="checkout" 
                                 class="flex-1 rounded-lg bg-emerald-600 py-2.5 text-white font-semibold hover:bg-emerald-700">
                                    Checkout
                                </button>
                            </div>
                        </div>
                    </div>

                    <div x-data="{ ok: false, err: false, msg: '' }"
                         x-on:pos-checked-out.window="ok=true; err=false; msg=$event.detail?.message || 'Sale completed successfully.'; setTimeout(() => { ok=false; msg=''; }, 2500)"
                         x-on:pos-error.window="err=true; ok=false; msg=$event.detail?.message || ($event.detail && $event.detail.message) || 'Validation error'; setTimeout(() => { err=false; msg=''; }, 3500)"
                         x-on:pos-print.window="window.open($event.detail.url, '_blank')"
                         x-show="ok || err"
                         x-transition
                         :class="err ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
                         class="rounded-xl border p-3 shadow-sm">
                        <span x-text="msg"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let html5QrcodeScanner = null;
let livewireComponent = null;

// Get Livewire component instance
document.addEventListener('livewire:init', () => {
    livewireComponent = Livewire.find(document.querySelector('[wire\\:id]')?.getAttribute('wire:id'));
});

function startCameraScanner() {
    const modal = document.getElementById('camera-scanner-modal');
    const container = document.getElementById('camera-scanner-container');
    
    if (!modal || !container) {
        console.error('Scanner modal elements not found');
        return;
    }
    
    modal.classList.remove('hidden');
    container.innerHTML = ''; // Clear any previous scanner
    
    // Supported barcode formats
    const formatsToSupport = [
        Html5QrcodeSupportedFormats.EAN_13,
        Html5QrcodeSupportedFormats.EAN_8,
        Html5QrcodeSupportedFormats.UPC_A,
        Html5QrcodeSupportedFormats.UPC_E,
        Html5QrcodeSupportedFormats.CODE_128,
        Html5QrcodeSupportedFormats.CODE_39,
        Html5QrcodeSupportedFormats.CODE_93,
        Html5QrcodeSupportedFormats.CODABAR,
        Html5QrcodeSupportedFormats.ITF,
        Html5QrcodeSupportedFormats.QR_CODE
    ];
    
    html5QrcodeScanner = new Html5Qrcode("camera-scanner-container");
    
    const config = {
        fps: 10,
        qrbox: { width: 250, height: 250 },
        formatsToSupport: formatsToSupport,
        aspectRatio: 1.0
    };
    
    html5QrcodeScanner.start(
        { facingMode: "environment" }, // Use back camera on mobile
        config,
        function(decodedText, decodedResult) {
            // Success callback - barcode scanned
            console.log('Barcode scanned:', decodedText);
            
            // Call Livewire method to scan barcode
            if (livewireComponent) {
                livewireComponent.call('scanBarcode', decodedText);
            } else {
                // Fallback: try to find component
                const wireId = document.querySelector('[wire\\:id]')?.getAttribute('wire:id');
                if (wireId && window.Livewire) {
                    Livewire.find(wireId).call('scanBarcode', decodedText);
                } else {
                    console.error('Livewire component not found');
                }
            }
            
            // Stop scanner and close modal
            stopCameraScanner();
        },
        function(errorMessage) {
            // Error callback - ignore, scanner will keep trying
            // console.log('Scan error:', errorMessage);
        }
    ).catch(function(err) {
        console.error('Unable to start camera:', err);
        alert('Unable to access camera. Please check permissions and try again.');
        stopCameraScanner();
    });
}

function stopCameraScanner() {
    const modal = document.getElementById('camera-scanner-modal');
    
    if (html5QrcodeScanner) {
        html5QrcodeScanner.stop().then(function() {
            html5QrcodeScanner.clear();
            html5QrcodeScanner = null;
        }).catch(function(err) {
            console.error('Error stopping scanner:', err);
            html5QrcodeScanner = null;
        });
    }
    
    if (modal) {
        modal.classList.add('hidden');
    }
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('camera-scanner-modal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                stopCameraScanner();
            }
        });
    }
    
    // Keep barcode input field ready for USB scanners
    const barcodeInput = document.getElementById('barcode-scanner');
    if (barcodeInput) {
        // Auto-focus when page loads
        setTimeout(() => barcodeInput.focus(), 200);
        
        // Refocus after successful barcode scan
        window.addEventListener('pos-checked-out', function() {
            setTimeout(() => {
                if (barcodeInput && barcodeInput.value === '') {
                    barcodeInput.focus();
                }
            }, 300);
        });
        
        // Refocus when input is cleared (ready for next scan)
        barcodeInput.addEventListener('input', function() {
            if (this.value === '' && document.activeElement !== this) {
                setTimeout(() => this.focus(), 50);
            }
        });
    }
});
</script>


