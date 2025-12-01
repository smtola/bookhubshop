<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\SalesOverviewChart;
use App\Filament\Widgets\ExpensesOverviewChart;
use App\Filament\Widgets\RevenueOverviewChart;
use App\Filament\Widgets\LowStockProductsWidget;
use App\Filament\Widgets\StockMovementsOverview;
use App\Filament\Widgets\StockMovementsChart;
use App\Filament\Widgets\RecentStockMovements;
use App\Filament\Widgets\ProductPreview;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

class DashboardPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static ?string $title = 'Dashboard';
    protected static string $view = 'filament.pages.dashboard-page';

    // --- Global filter properties ---
    public ?string $startDate = null;
    public ?string $endDate = null;
    public ?string $range = 'this_month'; // today, this_week, this_month, custom

    public function getWidgets(): array
    {
        return [
            StatsOverview::class,
            StockMovementsOverview::class,
            SalesOverviewChart::class,
            RevenueOverviewChart::class,
            ExpensesOverviewChart::class,
            StockMovementsChart::class,
            LowStockProductsWidget::class,
            ProductPreview::class,
            RecentStockMovements::class,
        ];
    }

    public function getColumn(): int|string|array
    {
        return 2;
    }

    // --- Apply the filter ---
    public function applyDateFilter()
    {
        $this->emit('dateFilterUpdated', [
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'range' => $this->range,
        ]);
    }

    public function resetDateFilter()
    {
        $this->startDate = null;
        $this->endDate = null;
        $this->range = 'this_month';
        $this->applyDateFilter();
    }
}
