<?php

namespace App\Filament\Widgets;

use App\Models\StockMovement;
use Filament\Widgets\ChartWidget;
use Filament\Forms\Components\Select;
use Carbon\Carbon;

class StockMovementsChart extends ChartWidget
{
    protected static ?string $heading = 'Stock Movements Overview';
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'lg' => 2,
    ];
    // Holds the selected filter
    public ?string $filter = '30_days';

    // Add a reactive select filter in the chart header
    protected function getHeaderWidgets(): array
    {
        return [
            Select::make('filter')
                ->label('Date Range')
                ->options([
                    '7_days' => 'Last 7 Days',
                    '30_days' => 'Last 30 Days',
                    '12_months' => 'Last 12 Months',
                    'last_year' => 'Last Year',
                ])
                ->default('30_days')
                ->reactive() // auto refresh chart when changed
                ->afterStateUpdated(fn () => $this->emit('refreshWidget', static::class)),
        ];
    }

    protected function getData(): array
    {
        $now = Carbon::now();
        $labels = [];
        $stockInData = [];
        $stockOutData = [];
        $netStockData = [];

        switch ($this->filter) {
            case '7_days':
                $days = 7;
                for ($i = $days - 1; $i >= 0; $i--) {
                    $date = $now->copy()->subDays($i);
                    $labels[] = $date->format('M d');

                    $stockInData[] = StockMovement::where('type', 'in')
                        ->whereDate('movement_date', $date)
                        ->sum('quantity');

                    $stockOutData[] = StockMovement::where('type', 'out')
                        ->whereDate('movement_date', $date)
                        ->sum('quantity');

                    $netStockData[] = end($stockInData) - end($stockOutData);
                }
                break;

            case '12_months':
                for ($i = 11; $i >= 0; $i--) {
                    $month = $now->copy()->subMonths($i);
                    $labels[] = $month->format('M Y');

                    $stockInData[] = StockMovement::where('type', 'in')
                        ->whereYear('movement_date', $month->year)
                        ->whereMonth('movement_date', $month->month)
                        ->sum('quantity');

                    $stockOutData[] = StockMovement::where('type', 'out')
                        ->whereYear('movement_date', $month->year)
                        ->whereMonth('movement_date', $month->month)
                        ->sum('quantity');

                    $netStockData[] = end($stockInData) - end($stockOutData);
                }
                break;

            case 'last_year':
                $year = $now->copy()->subYear()->year;
                $labels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

                for ($month = 1; $month <= 12; $month++) {
                    $stockInData[] = StockMovement::where('type', 'in')
                        ->whereYear('movement_date', $year)
                        ->whereMonth('movement_date', $month)
                        ->sum('quantity');

                    $stockOutData[] = StockMovement::where('type', 'out')
                        ->whereYear('movement_date', $year)
                        ->whereMonth('movement_date', $month)
                        ->sum('quantity');

                    $netStockData[] = end($stockInData) - end($stockOutData);
                }
                break;

            default: // '30_days'
                $days = 30;
                for ($i = $days - 1; $i >= 0; $i--) {
                    $date = $now->copy()->subDays($i);
                    $labels[] = $date->format('M d');

                    $stockInData[] = StockMovement::where('type', 'in')
                        ->whereDate('movement_date', $date)
                        ->sum('quantity');

                    $stockOutData[] = StockMovement::where('type', 'out')
                        ->whereDate('movement_date', $date)
                        ->sum('quantity');

                    $netStockData[] = end($stockInData) - end($stockOutData);
                }
                break;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Stock In',
                    'data' => $stockInData,
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)',
                    'borderColor' => 'rgb(34, 197, 94)',
                    'borderWidth' => 2,
                    'fill' => false,
                ],
                [
                    'label' => 'Stock Out',
                    'data' => $stockOutData,
                    'backgroundColor' => 'rgba(239, 68, 68, 0.1)',
                    'borderColor' => 'rgb(239, 68, 68)',
                    'borderWidth' => 2,
                    'fill' => false,
                ],
                [
                    'label' => 'Net Stock',
                    'data' => $netStockData,
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'borderColor' => 'rgb(59, 130, 246)',
                    'borderWidth' => 2,
                    'fill' => false,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'grid' => ['color' => 'rgba(0,0,0,0.05)'],
                ],
                'x' => [
                    'grid' => ['color' => 'rgba(0,0,0,0.05)'],
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
                'tooltip' => [
                    'mode' => 'index',
                    'intersect' => false,
                ],
            ],
        ];
    }
}
