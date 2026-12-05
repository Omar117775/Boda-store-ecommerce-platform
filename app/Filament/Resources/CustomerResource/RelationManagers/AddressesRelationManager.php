<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.tabs.addresses');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('governorate'))
            ->columns([
                TextColumn::make('full_name'),
                TextColumn::make('phone'),
                TextColumn::make('street_address'),
                TextColumn::make('city'),
                TextColumn::make('governorate.'.(app()->getLocale() === 'ar' ? 'name_ar' : 'name_en')),
                IconColumn::make('is_default')->boolean(),
            ]);
    }
}
