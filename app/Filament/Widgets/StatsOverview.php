<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleOffline;
use App\Models\Invoice;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    // Make the widget span full width on the dashboard (optional)
    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $now = now();
        $previousMonth = $now->copy()->subMonth();

        // --- Revenue Manual (Sale) ---
        $totalRevenue = Sale::sum('total_amount');
        $lastMonthRevenue = Sale::whereYear('sale_date', $previousMonth->year)
            ->whereMonth('sale_date', $previousMonth->month)
            ->sum('total_amount');

        $revenueChange = $lastMonthRevenue > 0
            ? (($totalRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100
            : 0;

        $revenueColor = $revenueChange >= 0 ? 'success' : 'danger';
        $revenueDescription = number_format(abs($revenueChange), 2) . '% ' . ($revenueChange >= 0 ? 'increase' : 'decrease');

        // --- Revenue Store (SaleOffline) ---
        $totalRevenueStore = SaleOffline::sum('total_amount');
        $lastMonthRevenueStore = SaleOffline::whereYear('sale_date', $previousMonth->year)
            ->whereMonth('sale_date', $previousMonth->month)
            ->sum('total_amount');

        $revenueChangeStore = $lastMonthRevenueStore > 0
            ? (($totalRevenueStore - $lastMonthRevenueStore) / $lastMonthRevenueStore) * 100
            : 0;

        $revenueColorStore = $revenueChangeStore >= 0 ? 'success' : 'danger';
        $revenueDescriptionStore = number_format(abs($revenueChangeStore), 2) . '% ' . ($revenueChangeStore >= 0 ? 'increase' : 'decrease');

        // --- Revenue Web (Invoice PAID) ---
        $totalRevenueWeb = Invoice::where('payment_status', 'PAID')->sum('total_amount');
        $lastMonthRevenueWeb = Invoice::whereYear('paid_at', $previousMonth->year)
            ->whereMonth('paid_at', $previousMonth->month)
            ->where('payment_status', 'PAID')
            ->sum('total_amount');

        $revenueChangeWeb = $lastMonthRevenueWeb > 0
            ? (($totalRevenueWeb - $lastMonthRevenueWeb) / $lastMonthRevenueWeb) * 100
            : 0;

        $revenueColorWeb = $revenueChangeWeb >= 0 ? 'success' : 'danger';
        $revenueDescriptionWeb = number_format(abs($revenueChangeWeb), 2) . '% ' . ($revenueChangeWeb >= 0 ? 'increase' : 'decrease');

        // --- Total Revenue (All Sources) ---
        $totalRevenueAll = $totalRevenue + $totalRevenueStore + $totalRevenueWeb;
        $lastMonthRevenueAll = $lastMonthRevenue + $lastMonthRevenueStore + $lastMonthRevenueWeb;

        $revenueChangeAll = $lastMonthRevenueAll > 0
            ? (($totalRevenueAll - $lastMonthRevenueAll) / $lastMonthRevenueAll) * 100
            : 0;

        $revenueColorAll = $revenueChangeAll >= 0 ? 'success' : 'danger';
        $revenueDescriptionAll = number_format(abs($revenueChangeAll), 2) . '% ' . ($revenueChangeAll >= 0 ? 'increase' : 'decrease');

        // --- New Customers ---
        $newCustomers = Customer::whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->count();

        $lastMonthCustomers = Customer::whereYear('created_at', $previousMonth->year)
            ->whereMonth('created_at', $previousMonth->month)
            ->count();

        $customersChange = $lastMonthCustomers > 0
            ? (($newCustomers - $lastMonthCustomers) / $lastMonthCustomers) * 100
            : 0;

        $customersColor = $customersChange >= 0 ? 'success' : 'danger';
        $customersDescription = number_format(abs($customersChange), 2) . '% ' . ($customersChange >= 0 ? 'increase' : 'decrease');

        // --- New Orders (Online Sale) ---
        $newOrders = Sale::whereMonth('sale_date', $now->month)
            ->whereYear('sale_date', $now->year)
            ->count();

        $lastMonthOrders = Sale::whereYear('sale_date', $previousMonth->year)
            ->whereMonth('sale_date', $previousMonth->month)
            ->count();

        $ordersChange = $lastMonthOrders > 0
            ? (($newOrders - $lastMonthOrders) / $lastMonthOrders) * 100
            : 0;

        $ordersColor = $ordersChange >= 0 ? 'success' : 'danger';
        $ordersDescription = number_format(abs($ordersChange), 2) . '% ' . ($ordersChange >= 0 ? 'increase' : 'decrease');

        // --- New Orders (Store) ---
        $newOrdersStore = SaleOffline::whereMonth('sale_date', $now->month)
            ->whereYear('sale_date', $now->year)
            ->count();

        $lastMonthOrdersStore = SaleOffline::whereYear('sale_date', $previousMonth->year)
            ->whereMonth('sale_date', $previousMonth->month)
            ->count();

        $ordersChangeStore = $lastMonthOrdersStore > 0
            ? (($newOrdersStore - $lastMonthOrdersStore) / $lastMonthOrdersStore) * 100
            : 0;

        $ordersColorStore = $ordersChangeStore >= 0 ? 'success' : 'danger';
        $ordersDescriptionStore = number_format(abs($ordersChangeStore), 2) . '% ' . ($ordersChangeStore >= 0 ? 'increase' : 'decrease');

        // --- Last 7 Days Charts ---
        $daysRange = range(6, 0, -1);

        $ordersLast7Days = collect($daysRange)
            ->map(fn($daysAgo) => Sale::whereDate('sale_date', $now->copy()->subDays($daysAgo))->count())
            ->toArray();

        $customersLast7Days = collect($daysRange)
            ->map(fn($daysAgo) => Customer::whereDate('created_at', $now->copy()->subDays($daysAgo))->count())
            ->toArray();

        $revenueLast7Days = collect($daysRange)
            ->map(fn($daysAgo) =>
                Sale::whereDate('sale_date', $now->copy()->subDays($daysAgo))->sum('total_amount') +
                SaleOffline::whereDate('sale_date', $now->copy()->subDays($daysAgo))->sum('total_amount') +
                Invoice::whereDate('paid_at', $now->copy()->subDays($daysAgo))->where('payment_status', 'PAID')->sum('total_amount')
            )
            ->toArray();

        return [
            Stat::make('Revenue (Manual)', 'KHR ' . number_format($totalRevenue, 0))
                ->description($revenueDescription)
                ->descriptionIcon($revenueChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($revenueLast7Days)
                ->color($revenueColor),

            Stat::make('Revenue (Store)', 'KHR ' . number_format($totalRevenueStore, 0))
                ->description($revenueDescriptionStore)
                ->descriptionIcon($revenueChangeStore >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($revenueLast7Days)
                ->color($revenueColorStore),

            Stat::make('Revenue (Website)', 'KHR ' . number_format($totalRevenueWeb, 0))
                ->description($revenueDescriptionWeb)
                ->descriptionIcon($revenueChangeWeb >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($revenueLast7Days)
                ->color($revenueColorWeb),

            Stat::make('Total Revenue', 'KHR ' . number_format($totalRevenueAll, 0))
                ->description($revenueDescriptionAll)
                ->descriptionIcon($revenueChangeAll >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($revenueLast7Days)
                ->color($revenueColorAll),

            Stat::make('New Customers', (string) $newCustomers)
                ->description($customersDescription)
                ->descriptionIcon($customersChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($customersLast7Days)
                ->color($customersColor),

            Stat::make('New Sales (Online)', (string) $newOrders)
                ->description($ordersDescription)
                ->descriptionIcon($ordersChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($ordersLast7Days)
                ->color($ordersColor),

            Stat::make('New Sales (Store)', (string) $newOrdersStore)
                ->description($ordersDescriptionStore)
                ->descriptionIcon($ordersChangeStore >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($ordersLast7Days)
                ->color($ordersColorStore),
        ];
    }
}
