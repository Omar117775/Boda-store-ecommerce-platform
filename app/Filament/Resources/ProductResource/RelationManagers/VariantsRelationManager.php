<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.tabs.variants');
    }

    /** A variant is one value from each of the product's options, and unique. */
    private function combinationRule(?ProductVariant $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $product = $this->getOwnerRecord();
            $chosen = ProductOptionValue::with('option')->whereIn('id', (array) $value)->get();
            $options = $product->options()->pluck('id');

            if ($chosen->count() !== $options->count()
                || $chosen->pluck('product_option_id')->unique()->sort()->values()->all() !== $options->sort()->values()->all()) {
                $fail(__('admin.messages.one_value_per_option'));

                return;
            }

            $wanted = $chosen->pluck('id')->sort()->values()->all();

            $duplicate = $product->variants()->with('optionValues')->get()
                ->reject(fn (ProductVariant $v) => $record && $v->is($record))
                ->contains(fn (ProductVariant $v) => $v->optionValues->pluck('id')->sort()->values()->all() === $wanted);

            if ($duplicate) {
                $fail(__('admin.messages.duplicate_variant'));
            }
        };
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('optionValues')
                ->relationship('optionValues', 'value_en', fn (Builder $query) => $query
                    ->whereHas('option', fn (Builder $o) => $o->where('product_id', $this->getOwnerRecord()->getKey())))
                ->getOptionLabelFromRecordUsing(fn (ProductOptionValue $value) => $value->option->name.': '.$value->value)
                ->multiple()
                ->preload()
                ->required()
                ->rule(fn (?ProductVariant $record) => $this->combinationRule($record))
                ->columnSpanFull(),
            TextInput::make('sku')->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('product_image_id')
                ->options(fn () => $this->getOwnerRecord()->images()->get()
                    ->mapWithKeys(fn ($image) => [$image->id => '#'.$image->sort_order.' '.basename($image->path)])),
            TextInput::make('price')->numeric()->minValue(0.01)->nullable(),
            TextInput::make('sale_price')->numeric()->minValue(0.01)->nullable()->lt('price'),
            TextInput::make('stock_quantity')->numeric()->integer()->minValue(0)->default(0)
                ->disabled(fn (string $operation) => $operation !== 'create')
                ->dehydrated(fn (string $operation) => $operation === 'create'),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sku')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('optionValues'))
            ->columns([
                TextColumn::make('sku')->searchable(),
                TextColumn::make('label')->state(fn (ProductVariant $record) => $record->label()),
                TextColumn::make('price')->money('EGP')->placeholder('—'),
                TextColumn::make('stock_quantity')->badge()
                    ->color(fn (int $state) => $state === 0 ? 'danger' : ($state <= $this->getOwnerRecord()->low_stock_threshold ? 'warning' : 'success')),
                ToggleColumn::make('is_active')
                    ->disabled(fn () => ! auth()->user()->checkPermissionTo('products.update')),
            ])
            // Saved again after the option values are attached, so the parent
            // totals reflect the finished variant.
            ->headerActions([CreateAction::make()->after(fn (ProductVariant $record) => $record->touch())])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
