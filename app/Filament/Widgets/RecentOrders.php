<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentOrders extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->checkPermissionTo('orders.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.recent_orders'))
            ->query(Order::query()->latest('placed_at')->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('order_number'),
                TextColumn::make('customer_name'),
                TextColumn::make('status')->badge(),
                TextColumn::make('grand_total')->money('EGP'),
                TextColumn::make('placed_at')->since(),
            ])
            ->recordUrl(fn (Order $record) => OrderResource::getUrl('view', ['record' => $record]));
    }
}
