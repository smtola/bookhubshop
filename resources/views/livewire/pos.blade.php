<div class="min-h-screen bg-gray-50">
    <div class="mx-auto max-w-7xl p-4">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="relative flex-1">
                        <input
                            wire:model.debounce.300ms="search"
                            wire:keydown.enter="performSearch"
                            type="text"
                            placeholder="Search products, SKU, or barcode..."
                            class="w-full rounded-xl border border-gray-200 bg-white py-3 pl-10 pr-4 text-gray-700 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                        />
                        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                        </svg>
                        @if(($this->search ?? '') !== '')
                            <button type="button" wire:click="$set('search','')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">&times;</button>
                        @endif
                    </div>
                </div>

                @if(($this->search ?? '') !== '' && $products->total() > 0)
                    <div class="text-xs text-gray-500">Found {{ $products->total() }} results for "{{ $this->search }}"</div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-4">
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
                                <div class="mt-1 text-xs {{ (int)($product->quantity_available ?? 0) > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ (int)($product->quantity_available ?? 0) }} in stock
                                </div>
                                <button
                                    wire:click="addToCart({{ $product->id }})"
                                    class="mt-3 w-full rounded-lg bg-indigo-600 py-2.5 text-white font-medium hover:bg-indigo-700 disabled:opacity-50"
                                    @disabled(((int)($product->quantity_available ?? 0)) === 0)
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

                <div>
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
                                            </div>
                                            <button wire:click="remove('{{ $key }}')" class="text-gray-400 hover:text-rose-600">&times;</button>
                                        </div>
                                        <div class="mt-2 flex items-center gap-2">
                                            <button wire:click="decrease('{{ $key }}')" class="h-8 w-8 rounded border bg-white hover:bg-gray-50">-</button>
                                            <div class="min-w-10 text-center">{{ $item['quantity'] }}</div>
                                            <button wire:click="increase('{{ $key }}')" class="h-8 w-8 rounded border bg-white hover:bg-gray-50">+</button>
                                            <div class="ml-auto text-sm font-semibold">KHR {{ number_format($item['price'] * $item['quantity'], 2) }}</div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="p-4 text-sm text-gray-500">Your cart is empty.</div>
                            @endforelse
                        </div>
                        <div class="border-t p-4 space-y-2">
                            <div class="flex items-center justify-between text-sm">
                                <span>Subtotal</span>
                                <span class="font-semibold">KHR{{ number_format($this->subtotal, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span>Discount</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-gray-500">%</span>
                                    <input type="number" step="0.01" min="0" max="100" wire:model.live="discount" class="w-28 rounded-lg border-gray-200 text-right" />
                                    <span class="text-xs text-gray-500">KHR({{ number_format(($this->subtotal * (float)($discount ?? 0)) / 100, 2) }})</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-base">
                                <span>Total</span>
                                <span class="font-bold">KHR{{ number_format(max($this->subtotal - (($this->subtotal * (float)($discount ?? 0)) / 100), 0), 2) }}</span>
                            </div>

                            <div class="pt-2">
                                <label class="block text-xs text-gray-500 mb-1">ម្យោបាយទូទាត់ប្រាក់</label>
                                <select wire:model="payment_method" class="w-full rounded-lg border-gray-200">
                                    <option selected>Select Payment</option>
                                    <option value="ទូទាត់ប្រាក់រួច">ទូទាត់ប្រាក់រួច</option>
                                    <option value="ទូទាត់ប្រាក់ជាមួយអ្នកដឹក (COD)">ទូទាត់ប្រាក់ជាមួយអ្នកដឹក (COD)</option>
                                </select>
                            </div>

                            <div class="pt-2 space-y-2">
                                <label class="block text-xs text-gray-500 mb-1">Customer Info</label>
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
                            </div>

                            @error('cart')
                                <div class="text-sm text-rose-600">{{ $message }}</div>
                            @enderror

                            <div class="flex gap-2 pt-2">
                                <button wire:click="clearCart" class="flex-1 rounded-lg border bg-white py-2.5 font-medium hover:bg-gray-50">Clear</button>
                                <button wire:click="checkout" class="flex-1 rounded-lg bg-emerald-600 py-2.5 text-white font-semibold hover:bg-emerald-700">Checkout</button>
                            </div>
                        </div>
                    </div>

                    <div x-data="{ ok: false, err: false, msg: '' }"
                         x-on:pos-checked-out.window="ok=true; err=false; msg='Sale completed successfully.'; setTimeout(() => { ok=false; msg=''; }, 2500)"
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


