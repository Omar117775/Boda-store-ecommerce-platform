<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\FormParts;
use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class BestSellers extends TableWidget
{
    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        return auth()->user()?->checkPermissionTo('products.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.best_sellers'))
            ->query(Product::query()->where('sales_count', '>', 0)->orderByDesc('sales_count')->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make(FormParts::localized('name'))->wrap(),
                TextColumn::make('sales_count')->label(__('admin.fields.quantity')),
                TextColumn::make('stock_quantity'),
            ]);
    }
}
