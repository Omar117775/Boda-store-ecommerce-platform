<?php

namespace App\Filament\Resources\ShippingMethodResource\RelationManagers;

use App\Models\Governorate;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

class RatesRelationManager extends RelationManager
{
    protected static string $relationship = 'rates';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.tabs.rates');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('governorate_id')->required()->searchable()
                ->options(fn () => Governorate::orderBy('sort_order')->get()
                    ->mapWithKeys(fn (Governorate $g) => [$g->id => $g->name]))
                ->unique(
                    table: 'shipping_rates',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule) => $rule->where('shipping_method_id', $this->getOwnerRecord()->getKey()),
                ),
            TextInput::make('cost')->numeric()->required()->minValue(0),
            TextInput::make('estimated_days_min')->numeric()->integer()->minValue(1)->nullable(),
            TextInput::make('estimated_days_max')->numeric()->integer()->gte('estimated_days_min')->nullable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('governorate'))
            ->paginated([30, 60])
            ->columns([
                TextColumn::make('governorate.'.(app()->getLocale() === 'ar' ? 'name_ar' : 'name_en'))
                    ->label(fn () => __('admin.fields.governorate')),
                TextColumn::make('cost')->money('EGP')->sortable(),
                TextColumn::make('estimated_days_min'),
                TextColumn::make('estimated_days_max'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
