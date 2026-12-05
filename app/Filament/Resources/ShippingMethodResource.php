<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\FormParts;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\ShippingMethodResource\Pages;
use App\Filament\Resources\ShippingMethodResource\RelationManagers;
use App\Models\ShippingMethod;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ShippingMethodResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'shipping_method';

    protected static string $groupKey = 'configuration';

    protected static ?string $model = ShippingMethod::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->required()->alphaDash()->maxLength(40)->unique(ignoreRecord: true),
            Toggle::make('is_active')->default(true),
            TextInput::make('name_ar')->required()->maxLength(255),
            TextInput::make('name_en')->required()->maxLength(255),
            TextInput::make('description_ar')->maxLength(255),
            TextInput::make('description_en')->maxLength(255),
            TextInput::make('base_cost')->numeric()->required()->minValue(0),
            TextInput::make('free_shipping_threshold')->numeric()->minValue(0)->nullable(),
            TextInput::make('estimated_days_min')->numeric()->integer()->required()->minValue(1)->default(2),
            TextInput::make('estimated_days_max')->numeric()->integer()->required()->gte('estimated_days_min')->default(5),
            TextInput::make('sort_order')->numeric()->integer()->default(0)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make(FormParts::localized('name')),
                TextColumn::make('base_cost')->money('EGP'),
                TextColumn::make('free_shipping_threshold')->money('EGP')->placeholder('—'),
                ToggleColumn::make('is_active')
                    ->disabled(fn (ShippingMethod $record) => ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\RatesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShippingMethods::route('/'),
            'create' => Pages\CreateShippingMethod::route('/create'),
            'edit' => Pages\EditShippingMethod::route('/{record}/edit'),
        ];
    }
}
