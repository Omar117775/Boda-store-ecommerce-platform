<?php

namespace App\Filament\Resources;

use App\Enums\CouponType;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\CouponResource\Pages;
use App\Models\Coupon;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class CouponResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'coupon';

    protected static string $groupKey = 'sales';

    protected static ?string $model = Coupon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->required()->alphaDash()->maxLength(60)->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn (string $state) => strtoupper(trim($state))),
            Select::make('type')->options(CouponType::class)->required()->default(CouponType::Percentage)->live(),
            TextInput::make('value')->numeric()->required()->minValue(0.01)
                ->maxValue(function (Get $get) {
                    $type = $get('type');

                    return ($type === CouponType::Percentage || $type === CouponType::Percentage->value) ? 100 : 1000000;
                }),
            TextInput::make('max_discount_amount')->numeric()->minValue(0.01)->nullable(),
            TextInput::make('min_order_amount')->numeric()->minValue(0)->nullable(),
            TextInput::make('usage_limit')->numeric()->integer()->minValue(1)->nullable(),
            TextInput::make('usage_limit_per_customer')->numeric()->integer()->minValue(1)->nullable(),
            DateTimePicker::make('starts_at')->seconds(false),
            DateTimePicker::make('expires_at')->seconds(false)->after('starts_at'),
            TextInput::make('description_ar')->maxLength(255),
            TextInput::make('description_en')->maxLength(255),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->searchable()->copyable(),
                TextColumn::make('value')->state(fn (Coupon $record) => $record->formatted_value),
                TextColumn::make('min_order_amount')->visibleFrom('md')->money('EGP')->placeholder('—'),
                TextColumn::make('used_count')
                    ->suffix(fn (Coupon $record) => $record->usage_limit ? ' / '.$record->usage_limit : ''),
                TextColumn::make('expires_at')->visibleFrom('md')->dateTime()->placeholder('—'),
                ToggleColumn::make('is_active')
                    ->disabled(fn (Coupon $record) => ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCoupons::route('/')];
    }
}
