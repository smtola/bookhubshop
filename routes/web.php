<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PrintStickerController;
use App\Livewire\Pos as PosComponent;
use App\Models\Sale;
use App\Models\Customer;
use Barryvdh\DomPDF\Facade\Pdf;

Route::get('/', function () {
    return redirect('/pos');
});

Route::get('/print/sticker', [PrintStickerController::class, 'printSticker'])->name('print.sticker');

Route::get('/print-multiple-stickers', [PrintStickerController::class, 'printMultipleStickers'])
    ->name('print.multiple.stickers');

Route::get('/pos', PosComponent::class)->name('pos');

// Quick debug endpoint to verify dashboard numbers
Route::get('/debug/stats', function () {
    $now = now();

    $newCustomers = Customer::whereMonth('created_at', $now->month)
        ->whereYear('created_at', $now->year)
        ->count();

    $newSales = Sale::whereMonth('sale_date', $now->month)
        ->whereYear('sale_date', $now->year)
        ->count();

    $labels = collect(range(6, 0, -1))
        ->map(fn ($daysAgo) => $now->copy()->subDays($daysAgo)->toDateString())
        ->values();

    $ordersLast7 = $labels->map(fn ($date) => Sale::whereDate('sale_date', $date)->count());
    $customersLast7 = $labels->map(fn ($date) => Customer::whereDate('created_at', $date)->count());
    $revenueLast7 = $labels->map(fn ($date) => (float) Sale::whereDate('sale_date', $date)->sum('total_amount'));

    return response()->json([
        'new_customers' => $newCustomers,
        'new_sales' => $newSales,
        'labels' => $labels,
        'orders_last_7_days' => $ordersLast7,
        'customers_last_7_days' => $customersLast7,
        'revenue_last_7_days' => $revenueLast7,
    ]);
});
