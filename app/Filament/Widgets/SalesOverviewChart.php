<?php

namespace App\Filament\Widgets;

use App\Models\Sale;
use Carbon\Carbon;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;

class SalesOverviewChart extends ApexChartWidget
{
    protected static ?string $chartId = 'salesOverviewChart';
    protected static ?string $heading = 'Sales Overview (Custom Range)';

    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'lg' => 1,
    ];

    // Chart filter fields
    public ?string $title = 'Sales Chart';
    public ?string $date_start = null;
    public ?string $date_end = null;

    /**
     * Define filter form schema shown above the chart
     */
    protected function getFormSchema(): array
    {
        return [
            TextInput::make('title')
                ->label('Chart Title')
                ->default('Sales Chart'),

            DatePicker::make('date_start')
                ->label('Start Date')
                ->default(Carbon::now()->subDays(6)),

            DatePicker::make('date_end')
                ->label('End Date')
                ->default(Carbon::now()),
        ];
    }

    /**
     * Automatically refresh chart when filters change
     */
    public function updated($field): void
    {
        $this->updateOptions();
    }

    /**
     * Define the ApexChart configuration and data
     */
    protected function getOptions(): array
    {
        $title = $this->title ?? 'Sales Chart';
        $start = $this->date_start ? Carbon::parse($this->date_start)->startOfDay() : Carbon::now()->subDays(6);
        $end = $this->date_end ? Carbon::parse($this->date_end)->endOfDay() : Carbon::now();

        // Generate date range
        $dates = collect();
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $dates->push($date->copy());
        }

        // Calculate total sales per date
        $totals = $dates->map(function ($date) {
            $total = Sale::whereDate('sale_date', $date->format('Y-m-d'))->sum('total_amount');
            return (float) $total;
        });

        return [
            'chart' => [
                'type' => 'area',
                'height' => 300,
                'toolbar' => ['show' => false],
            ],
            'title' => [
                'text' => $title,
                'align' => 'center',
                'style' => [
                    'fontSize' => '16px',
                    'fontWeight' => 'bold',
                ],
            ],
            'series' => [
                [
                    'name' => 'Sales',
                    'data' => $totals->all(),
                ],
            ],
            'xaxis' => [
                'categories' => $dates->map->format('M d')->all(),
                'labels' => [
                    'style' => ['colors' => '#6B7280'],
                ],
            ],
            'yaxis' => [
                'labels' => [
                    'style' => ['colors' => '#6B7280'],
                ],
            ],
            'stroke' => [
                'curve' => 'smooth',
                'width' => 3,
            ],
            'colors' => ['#10b981'],
            'fill' => [
                'type' => 'gradient',
                'gradient' => [
                    'shadeIntensity' => 1,
                    'opacityFrom' => 0.4,
                    'opacityTo' => 0.1,
                    'stops' => [0, 90, 100],
                ],
            ],
            'dataLabels' => ['enabled' => false],
            'grid' => [
                'borderColor' => '#e5e7eb',
                'strokeDashArray' => 4,
            ],
        ];
    }
}
