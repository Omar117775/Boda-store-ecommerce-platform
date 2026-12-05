<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\FormParts;
use App\Filament\Resources\ProductResource;
use App\Models\Product;
use App\Services\InventoryService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStock extends TableWidget
{
    protected static ?int $sort = 4;

    public static function canView(): bool
    {
        return auth()->user()?->checkPermissionTo('inventory.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.low_stock'))
            ->query(app(InventoryService::class)->lowStockQuery()->with('variants')->orderBy('stock_quantity'))
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make(FormParts::localized('name'))->wrap()
                    ->description(fn (Product $record) => $record->variants
                        ->where('is_active', true)
                        ->where('stock_quantity', '<=', $record->low_stock_threshold)
                        ->take(4)
                        ->map(fn ($v) => $v->sku.': '.$v->stock_quantity)
                        ->implode(' · ') ?: $record->sku),
                TextColumn::make('stock_quantity')->badge()->color('warning'),
            ])
            ->recordUrl(fn (Product $record) => auth()->user()->can('update', $record)
                ? ProductResource::getUrl('edit', ['record' => $record])
                : null)
            ->recordActions([ProductResource::adjustStockAction()]);
    }
}
