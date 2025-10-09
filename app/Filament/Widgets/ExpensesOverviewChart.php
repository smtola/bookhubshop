<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;

class ExpensesOverviewChart extends ApexChartWidget
{
    protected static ?string $chartId = 'expensesOverviewChart';
    protected static ?string $heading = 'Expenses Overview';

    protected int | string | array $columnSpan = 'full';
    // 👇 Default filter values
    public ?string $title = 'Expenses (Last 30 Days)';
    public ?string $date_start = null;
    public ?string $date_end = null;

    /**
     * 👇 Define filter form schema shown above the chart
     */
    protected function getFormSchema(): array
    {
        // Get the actual range of expense data for default values
        $expenseRange = Expense::whereNotNull('expense_date')
            ->selectRaw('MIN(expense_date) as min_date, MAX(expense_date) as max_date')
            ->first();
        
        $defaultStart = $expenseRange && $expenseRange->min_date 
            ? Carbon::parse($expenseRange->min_date) 
            : Carbon::now()->subDays(30);
            
        $defaultEnd = $expenseRange && $expenseRange->max_date 
            ? Carbon::parse($expenseRange->max_date) 
            : Carbon::now();

        return [
            TextInput::make('title')
                ->label('Chart Title')
                ->default('Expenses Chart'),

            DatePicker::make('date_start')
                ->label('Start Date')
                ->default($defaultStart),

            DatePicker::make('date_end')
                ->label('End Date')
                ->default($defaultEnd),
        ];
    }

    /**
     * 👇 Automatically refresh the chart when filters change
     */
    public function updated($field): void
    {
        $this->updateOptions();
    }

    /**
     * 👇 Build chart data dynamically based on filters
     */
    protected function getOptions(): array
    {
        $title = $this->title ?? 'Expenses Chart';
        
        // If no custom dates are set, use the actual range of expense data
        if (!$this->date_start || !$this->date_end) {
            $expenseRange = Expense::whereNotNull('expense_date')
                ->selectRaw('MIN(expense_date) as min_date, MAX(expense_date) as max_date')
                ->first();
            
            if ($expenseRange && $expenseRange->min_date && $expenseRange->max_date) {
                $start = $this->date_start ? Carbon::parse($this->date_start)->startOfDay() : Carbon::parse($expenseRange->min_date)->startOfDay();
                $end = $this->date_end ? Carbon::parse($this->date_end)->endOfDay() : Carbon::parse($expenseRange->max_date)->endOfDay();
            } else {
                // Fallback to last 7 days if no expense data exists
                $start = $this->date_start ? Carbon::parse($this->date_start)->startOfDay() : Carbon::now()->subDays(30);
                $end = $this->date_end ? Carbon::parse($this->date_end)->endOfDay() : Carbon::now();
            }
        } else {
            $start = Carbon::parse($this->date_start)->startOfDay();
            $end = Carbon::parse($this->date_end)->endOfDay();
        }

        // Choose granularity based on range size to improve performance
        $diffInDays = $start->diffInDays($end) + 1;
        $granularity = 'day'; // day | month | year
        if ($diffInDays > 366 * 2) {
            $granularity = 'year';
        } elseif ($diffInDays > 120) {
            $granularity = 'month';
        }

        // Build categories and totals with a single grouped query
        if ($granularity === 'day') {
            // Generate daily categories
            $dates = collect();
            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                $dates->push($date->copy());
            }

            $rows = Expense::query()
                ->whereNotNull('expense_date')
                ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
                ->selectRaw('expense_date as period, SUM(amount) as total')
                ->groupBy('period')
                ->pluck('total', 'period');

            $categories = $dates->map->format('M d')->all();
            $totals = $dates->map(function (Carbon $date) use ($rows) {
                $key = $date->toDateString();
                $total = $rows[$key] ?? 0;
                return is_numeric($total) ? (float) $total : 0;
            });
        } elseif ($granularity === 'month') {
            // Generate monthly categories
            $months = collect();
            for ($date = $start->copy()->startOfMonth(); $date->lte($end); $date->addMonth()) {
                $months->push($date->copy());
            }

            $rows = Expense::query()
                ->whereNotNull('expense_date')
                ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
                ->selectRaw("DATE_FORMAT(expense_date, '%Y-%m-01') as period, SUM(amount) as total")
                ->groupBy('period')
                ->pluck('total', 'period');

            $categories = $months->map->format('M Y')->all();
            $totals = $months->map(function (Carbon $date) use ($rows) {
                $key = $date->copy()->startOfMonth()->toDateString();
                $total = $rows[$key] ?? 0;
                return is_numeric($total) ? (float) $total : 0;
            });
        } else { // year
            // Generate yearly categories
            $years = collect();
            for ($date = $start->copy()->startOfYear(); $date->lte($end); $date->addYear()) {
                $years->push($date->copy());
            }

            $rows = Expense::query()
                ->whereNotNull('expense_date')
                ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
                ->selectRaw('YEAR(expense_date) as period, SUM(amount) as total')
                ->groupBy('period')
                ->pluck('total', 'period');

            $categories = $years->map->format('Y')->all();
            $totals = $years->map(function (Carbon $date) use ($rows) {
                $key = (int) $date->format('Y');
                $total = $rows[$key] ?? 0;
                return is_numeric($total) ? (float) $total : 0;
            });
        }

        // Check if we have any data at all
        $hasData = $totals->sum() > 0;
        
        // Update title to show if no data
        if (!$hasData) {
            $title = $title . ' (No Data Found)';
        }

        return [
            'chart' => [
                'type' => 'area',
                'height' => 320,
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
                    'name' => 'Total Expenses',
                    'data' => $totals->all(),
                ],
            ],
            'noData' => [
                'text' => 'No expense data available for the selected date range',
                'align' => 'center',
                'verticalAlign' => 'middle',
                'style' => [
                    'color' => '#6B7280',
                    'fontSize' => '14px',
                ],
            ],
            'xaxis' => [
            'categories' => $categories,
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
            'colors' => ['#ef4444'],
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
