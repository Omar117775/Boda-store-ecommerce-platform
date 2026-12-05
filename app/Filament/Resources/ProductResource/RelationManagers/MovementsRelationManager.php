<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Read-only audit trail of every stock change. */
class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'inventoryMovements';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.tabs.movements');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->dateTime(),
                TextColumn::make('variant.sku')->label(fn () => __('admin.fields.sku'))->placeholder('—'),
                TextColumn::make('type')->badge(),
                TextColumn::make('quantity_change'),
                TextColumn::make('quantity_after'),
                TextColumn::make('user.name')->label(fn () => __('admin.fields.user'))->placeholder('—'),
                TextColumn::make('note')->placeholder('—'),
            ]);
    }
}
