<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PrintStickerController;
use App\Livewire\Pos as PosComponent;
use App\Models\Sale;
use App\Models\Customer;
use Barryvdh\DomPDF\Facade\Pdf;

// Login route redirect for authentication system
Route::get('/login', function () {
    return redirect('/admin/login');
})->name('login');

// Public route - redirect to admin login if not authenticated
Route::get('/', function () {
    if (auth()->check()) {
        return redirect('/pos');
    }
    return redirect('/admin/login');
});

// Protected routes - require authentication
Route::middleware('auth')->group(function () {
    Route::get('/pos', PosComponent::class)->name('pos');
    
    Route::get('/print/sticker', [PrintStickerController::class, 'printSticker'])->name('print.sticker');
    Route::get('/print/receipt', [PrintStickerController::class, 'printReceipt'])->name('print.receipt');
    
    Route::get('/print-multiple-stickers', [PrintStickerController::class, 'printMultipleStickers'])
        ->name('print.multiple.stickers');
});


// Debug endpoint - also protected by authentication
Route::middleware('auth')->group(function () {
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
});

