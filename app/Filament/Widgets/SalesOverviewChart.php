<?php

namespace App\Filament\Widgets;

use Filament\Widgets\LineChartWidget;
use App\Models\Sale;

class SalesOverviewChart extends LineChartWidget
{
    protected static ?string $heading = 'Sales (Last 7 Days)';
    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'lg' => 1,
    ];

    protected function getData(): array
    {
        $now = now();

        // Build a continuous 7-day range (including today), left-to-right
        $daysRange = range(6, 0, -1);
        $labels = collect($daysRange)
            ->map(fn ($daysAgo) => $now->copy()->subDays($daysAgo)->toDateString())
            ->values();

        // Query sums grouped by date for the same window
        $windowStart = $now->copy()->subDays(6)->startOfDay();
        $totalsByDate = Sale::query()
            ->selectRaw('DATE(sale_date) as date, SUM(total_amount) as total_amount')
            ->whereDate('sale_date', '>=', $windowStart->toDateString())
            ->groupBy('date')
            ->pluck('total_amount', 'date');

        // Map results into the continuous label range, fill missing with 0
        $data = $labels->map(fn ($date) => (float) ($totalsByDate[$date] ?? 0))->values();

        return [
            'datasets' => [
                ['label' => 'Sales', 'data' => $data->toArray()],
            ],
            'labels' => $labels->toArray(),
        ];
    }
}
