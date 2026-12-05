<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\FormParts;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'product';

    protected static string $groupKey = 'catalogue';

    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 1;


    /** @return array<int, string> */
    public static function categoryOptions(): array
    {
        return Category::orderBy('sort_order')->get()->mapWithKeys(fn (Category $c) => [$c->id => $c->name])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('product')->columnSpanFull()->tabs([
                Tab::make(__('admin.tabs.general'))->columns(2)->schema([
                    TextInput::make('name_ar')->required()->maxLength(255),
                    TextInput::make('name_en')->required()->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create'
                            ? $set('slug', Str::slug((string) $state))
                            : null),
                    TextInput::make('slug')->required()->maxLength(255)->alphaDash()->unique(ignoreRecord: true),
                    TextInput::make('sku')->required()->maxLength(255)->unique(ignoreRecord: true),
                    Select::make('category_id')->options(fn () => static::categoryOptions())->searchable()->required()
                        ->columnSpanFull(),
                    Textarea::make('short_description_ar')->maxLength(500)->rows(2),
                    Textarea::make('short_description_en')->maxLength(500)->rows(2),
                    Textarea::make('description_ar')->rows(6),
                    Textarea::make('description_en')->rows(6),
                ]),

                Tab::make(__('admin.tabs.pricing'))->columns(3)->schema([
                    TextInput::make('price')->numeric()->required()->minValue(0.01)->maxValue(9999999),
                    TextInput::make('sale_price')->numeric()->minValue(0.01)->lt('price')->nullable(),
                    TextInput::make('cost_price')->numeric()->minValue(0)->nullable(),
                    Toggle::make('track_inventory')->default(true),
                    Toggle::make('allow_backorder')->default(false),
                    // Existing stock changes only through "Adjust stock", so every change is logged.
                    TextInput::make('stock_quantity')->numeric()->integer()->minValue(0)->default(0)
                        ->disabled(fn (string $operation) => $operation !== 'create')
                        ->dehydrated(fn (string $operation) => $operation === 'create'),
                    TextInput::make('low_stock_threshold')->numeric()->integer()->minValue(0)->default(5)->required(),
                    TextInput::make('weight_grams')->numeric()->integer()->minValue(0)->nullable(),
                ]),

                Tab::make(__('admin.tabs.images'))->schema([
                    Repeater::make('images')->relationship()->orderColumn('sort_order')->grid(2)->defaultItems(0)
                        ->schema([
                            FormParts::image('path', 'catalog/products')->required(),
                            TextInput::make('alt_ar')->maxLength(255),
                            TextInput::make('alt_en')->maxLength(255),
                            Toggle::make('is_primary'),
                        ]),
                ]),

                Tab::make(__('admin.tabs.specifications'))->schema([
                    Repeater::make('specifications')->relationship()->orderColumn('sort_order')->columns(4)->defaultItems(0)
                        ->schema([
                            TextInput::make('label_ar')->required()->maxLength(255),
                            TextInput::make('label_en')->required()->maxLength(255),
                            TextInput::make('value_ar')->required()->maxLength(255),
                            TextInput::make('value_en')->required()->maxLength(255),
                        ]),
                ]),

                Tab::make(__('admin.tabs.visibility'))->columns(2)->schema([
                    Toggle::make('is_active')->default(true),
                    Toggle::make('is_featured'),
                    Toggle::make('is_best_seller'),
                    Toggle::make('is_new_arrival'),
                    DateTimePicker::make('published_at')->default(now())->seconds(false),
                ]),

                Tab::make(__('admin.tabs.seo'))->columns(2)->schema([
                    TextInput::make('meta_title_ar')->maxLength(255),
                    TextInput::make('meta_title_en')->maxLength(255),
                    Textarea::make('meta_description_ar')->maxLength(320)->rows(2),
                    Textarea::make('meta_description_en')->maxLength(320)->rows(2),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['primaryImage', 'category']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('primaryImage.path')->label(fn () => __('admin.fields.image'))->disk('public'),
                TextColumn::make(FormParts::localized('name'))->searchable(['name_en', 'name_ar', 'sku'])->sortable()
                    ->description(fn (Product $record) => $record->sku),
                TextColumn::make('category.'.FormParts::localized('name'))->label(fn () => __('admin.fields.category'))->visibleFrom('md'),
                TextColumn::make('price')->money('EGP')->sortable(),
                TextColumn::make('sale_price')->visibleFrom('md')->money('EGP')->placeholder('—')->toggleable(),
                TextColumn::make('stock_quantity')->badge()->sortable()
                    ->color(fn (Product $record) => match (true) {
                        ! $record->track_inventory => 'gray',
                        $record->stock_quantity <= 0 => 'danger',
                        $record->stock_quantity <= $record->low_stock_threshold => 'warning',
                        default => 'success',
                    }),
                ToggleColumn::make('is_active')->visibleFrom('md')
                    ->disabled(fn (Product $record) => ! auth()->user()->can('update', $record)),
            ])
            ->filters([
                SelectFilter::make('category_id')->options(fn () => static::categoryOptions()),
                TernaryFilter::make('is_active'),
                TernaryFilter::make('is_featured'),
                Filter::make('low_stock')->toggle()
                    ->query(fn (Builder $query) => $query->whereIn('id', app(InventoryService::class)->lowStockQuery()->select('id'))),
                TrashedFilter::make(),
            ])
            ->recordActions([
                static::adjustStockAction(),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    static::bulkToggle('activate', true),
                    static::bulkToggle('deactivate', false),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function bulkToggle(string $name, bool $active): BulkAction
    {
        return BulkAction::make($name)
            ->label(fn () => __('admin.actions.'.$name))
            ->visible(fn () => auth()->user()->checkPermissionTo('products.update'))
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->action(fn (Collection $records) => $records->each->update(['is_active' => $active]));
    }

    public static function adjustStockAction(): Action
    {
        return Action::make('adjustStock')
            ->label(fn () => __('admin.actions.adjust_stock'))
            ->icon(Heroicon::OutlinedArchiveBox)
            ->visible(fn (Product $record) => $record->track_inventory && auth()->user()->checkPermissionTo('inventory.update'))
            ->schema(fn (Product $record) => [
                Select::make('variant_id')
                    ->options($record->variants()->with('optionValues')->get()
                        ->mapWithKeys(fn (ProductVariant $v) => [$v->id => "{$v->label()} — {$v->sku} ({$v->stock_quantity})"]))
                    ->visible($record->has_variants)
                    ->required($record->has_variants),
                TextInput::make('quantity')->numeric()->integer()->minValue(0)->maxValue(1000000)->required()
                    ->default($record->has_variants ? null : $record->stock_quantity),
                TextInput::make('note')->maxLength(255),
            ])
            ->action(function (array $data, Product $record): void {
                $variant = isset($data['variant_id']) ? $record->variants()->findOrFail($data['variant_id']) : null;

                app(InventoryService::class)->adjustTo($record, $variant, (int) $data['quantity'], $data['note'] ?? null);

                Notification::make()->title(__('admin.messages.stock_updated'))->success()->send();
            });
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\OptionsRelationManager::class,
            RelationManagers\VariantsRelationManager::class,
            RelationManagers\MovementsRelationManager::class,
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
