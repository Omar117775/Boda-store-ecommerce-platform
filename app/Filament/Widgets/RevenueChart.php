<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '18rem';

    public static function canView(): bool
    {
        return auth()->user()?->checkPermissionTo('reports.view') ?? false;
    }

    public function getHeading(): string
    {
        return __('admin.widgets.revenue');
    }

    protected function getData(): array
    {
        $from = now()->subDays(29)->startOfDay();

        $totals = Order::revenueBearing()
            ->where('placed_at', '>=', $from)
            ->selectRaw('DATE(placed_at) as day, SUM(grand_total) as total')
            ->groupBy('day')
            ->toBase()
            ->pluck('total', 'day');

        // Days without orders must still appear, as zero.
        $days = collect(range(0, 29))->map(fn (int $i) => $from->copy()->addDays($i));

        return [
            'datasets' => [[
                'label' => __('admin.widgets.total_sales'),
                'data' => $days->map(fn ($day) => (float) $totals->get($day->toDateString(), 0))->all(),
                'borderColor' => '#B8734D',
                'backgroundColor' => 'rgba(184, 115, 77, 0.12)',
                'fill' => true,
            ]],
            'labels' => $days->map(fn ($day) => $day->format('d/m'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
