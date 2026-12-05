<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()?->checkPermissionTo('orders.view') ?? false;
    }

    protected function getStats(): array
    {
        $counts = Order::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->toBase()->pluck('total', 'status');

        $stats = [
            Stat::make(__('admin.widgets.total_orders'), (int) $counts->sum()),
            Stat::make(__('admin.widgets.pending_orders'), (int) $counts->get(OrderStatus::Pending->value, 0)),
            Stat::make(__('admin.widgets.completed_orders'), (int) $counts->get(OrderStatus::Delivered->value, 0)),
            Stat::make(__('admin.widgets.total_customers'), User::role(User::ROLE_CUSTOMER)->count()),
        ];

        // Revenue is limited to roles that may see reports.
        if (auth()->user()->checkPermissionTo('reports.view')) {
            array_unshift($stats, Stat::make(
                __('admin.widgets.total_sales'),
                Money::format(Order::revenueBearing()->sum('grand_total')),
            )->description(__('admin.widgets.excludes')));
        }

        return $stats;
    }
}
