<?php

namespace App\Filament\Widgets;

use App\Models\Sale;
use App\Models\Expense;
use Carbon\Carbon;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;

class RevenueOverviewChart extends ApexChartWidget
{
    protected static ?string $chartId = 'revenueOverviewChart';
    protected static ?string $heading = 'Revenue Overview (Monthly)';

    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'lg' => 1,
    ];

    // Default filter values
    public ?string $title = 'Revenue Chart';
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
                ->default('Revenue Chart'),

            DatePicker::make('date_start')
                ->label('Start Date')
                ->default(Carbon::now()->subMonths(6)),

            DatePicker::make('date_end')
                ->label('End Date')
                ->default(Carbon::now()),
        ];
    }

    /**
     * Automatically refresh the chart when filters change
     */
    public function updated($field): void
    {
        $this->updateOptions();
    }

    /**
     * Build chart data dynamically based on filters
     */
    protected function getOptions(): array
    {
        $title = $this->title ?? 'Revenue Chart';
        $start = $this->date_start ? Carbon::parse($this->date_start)->startOfMonth() : Carbon::now()->subMonths(12)->startOfMonth();
        $end = $this->date_end ? Carbon::parse($this->date_end)->endOfMonth() : Carbon::now()->endOfMonth();

        // Get all unique months that have data
        $saleMonths = Sale::selectRaw('DATE_FORMAT(sale_date, "%Y-%m") as month')
            ->distinct()
            ->pluck('month')
            ->map(function($month) {
                return Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            });

        $expenseMonths = Expense::selectRaw('DATE_FORMAT(expense_date, "%Y-%m") as month')
            ->distinct()
            ->pluck('month')
            ->map(function($month) {
                return Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            });

        // Combine all months and sort them
        $allMonths = $saleMonths->merge($expenseMonths)->unique()->sort();

        // Filter months within the selected range
        $months = $allMonths->filter(function($month) use ($start, $end) {
            return $month->gte($start) && $month->lte($end);
        })->values();

        // If no months in range, use the default range
        if ($months->isEmpty()) {
            $months = collect();
            for ($date = $start->copy(); $date->lte($end); $date->addMonth()) {
                $months->push($date->copy());
            }
        }

        // Calculate earnings (sales) and expenses for each month
        $earnings = $months->map(function ($month) {
            $total = Sale::whereYear('sale_date', $month->year)
                ->whereMonth('sale_date', $month->month)
                ->sum('total_amount');
            return is_numeric($total) ? (float) $total : 0;
        });

        $expenses = $months->map(function ($month) {
            $total = Expense::whereYear('expense_date', $month->year)
                ->whereMonth('expense_date', $month->month)
                ->sum('amount');
            return is_numeric($total) ? (float) $total : 0;
        });

        // Calculate net revenue (earnings - expenses)
        $netRevenue = $months->map(function ($month, $index) use ($earnings, $expenses) {
            return ($earnings[$index] ?? 0) - ($expenses[$index] ?? 0);
        });


        return [
            'chart' => [
                'type' => 'line',
                'height' => 350,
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
                    'name' => 'Earnings (Sales)',
                    'data' => $earnings->all(),
                ],
                [
                    'name' => 'Expenses',
                    'data' => $expenses->all(),
                ],
                [
                    'name' => 'Net Revenue',
                    'data' => $netRevenue->all(),
                ],
            ],
            'xaxis' => [
                'categories' => $months->map->format('M Y')->all(),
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
            'colors' => ['#10b981', '#ef4444', '#3b82f6'],
            'dataLabels' => ['enabled' => false],
            'grid' => [
                'borderColor' => '#e5e7eb',
                'strokeDashArray' => 4,
            ],
            'legend' => [
                'position' => 'top',
                'horizontalAlign' => 'center',
            ],
            'tooltip' => [
                'y' => [
                    'formatter' => 'function (val) { return "KHR " + val }',
                ],
            ],
        ];
    }
}
