<?php

namespace App\Filament\Widgets;

use App\Models\StockMovement;
use Carbon\Carbon;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class StockMovementsChart extends ApexChartWidget
{
    protected static ?string $heading = 'Stock Movements Overview (Last 30 Days)';
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';

    protected function getOptions(): array
    {
        $startDate = Carbon::now()->subDays(30)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $dates = collect();
        $stockInData = [];
        $stockOutData = [];

        // Generate labels and calculate data
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dates->push($date->format('M d')); // X-axis label

            $stockIn = StockMovement::where('type', 'in')
                ->whereDate('movement_date', $date)
                ->sum('quantity');

            $stockOut = StockMovement::where('type', 'out')
                ->whereDate('movement_date', $date)
                ->sum('quantity');

            $stockInData[] = (float)$stockIn;
            $stockOutData[] = (float)$stockOut;
        }

        return [
            'chart' => [
                'type' => 'area',   // Bar chart
                'height' => 350,
                'toolbar' => ['show' => false],
            ],
            'plotOptions' => [
                'bar' => [
                    'horizontal' => false,
                    'columnWidth' => '45%',
                    'endingShape' => 'rounded',
                    'distributed' => false,
                ],
            ],
            'dataLabels' => ['enabled' => true],
            'series' => [
                [
                    'name' => 'Stock In',
                    'data' => $stockInData,
                ],
                [
                    'name' => 'Stock Out',
                    'data' => $stockOutData,
                ],
            ],
            'xaxis' => [
                'categories' => $dates->all(),
                'labels' => [
                    'rotate' => -45,
                    'style' => ['colors' => '#6B7280', 'fontSize' => '12px'],
                ],
            ],
            'yaxis' => [
                'title' => ['text' => 'Quantity'],
                'labels' => ['style' => ['colors' => '#6B7280']],
            ],
            'colors' => ['#22c55e', '#ef4444'], // Stock In = green, Stock Out = red
            'legend' => [
                'position' => 'bottom',
                'horizontalAlign' => 'center',
            ],
            'grid' => [
                'borderColor' => '#e5e7eb',
                'strokeDashArray' => 4,
            ],
            'tooltip' => [
                'y' => [
                    'formatter' => "function(val) { return val + ' pcs'; }"
                ]
            ],
        ];
    }
}
