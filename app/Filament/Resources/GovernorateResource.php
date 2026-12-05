<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\FormParts;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\GovernorateResource\Pages;
use App\Models\Governorate;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GovernorateResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'governorate';

    protected static string $groupKey = 'configuration';

    protected static ?string $model = Governorate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->required()->maxLength(10)->unique(ignoreRecord: true),
            TextInput::make('sort_order')->numeric()->integer()->default(0)->required(),
            TextInput::make('name_ar')->required()->maxLength(255),
            TextInput::make('name_en')->required()->maxLength(255),
            Toggle::make('is_active')->default(true),
            Repeater::make('cities')->relationship()->orderColumn('sort_order')->columns(3)->columnSpanFull()
                ->defaultItems(0)->schema([
                    TextInput::make('name_ar')->required()->maxLength(255),
                    TextInput::make('name_en')->required()->maxLength(255),
                    Toggle::make('is_active')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('cities'))
            ->defaultSort('sort_order')
            ->paginated([30, 60])
            ->columns([
                TextColumn::make(FormParts::localized('name'))->searchable(['name_en', 'name_ar']),
                TextColumn::make('code'),
                TextColumn::make('cities_count'),
                ToggleColumn::make('is_active')
                    ->disabled(fn (Governorate $record) => ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([EditAction::make()->slideOver()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageGovernorates::route('/')];
    }
}
