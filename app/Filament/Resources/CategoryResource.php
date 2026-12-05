<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\FormParts;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'category';

    protected static string $groupKey = 'catalogue';

    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordRouteKeyName = 'id';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name_ar')->required()->maxLength(255),
            TextInput::make('name_en')->required()->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create'
                    ? $set('slug', Str::slug((string) $state))
                    : null),
            TextInput::make('slug')->required()->alphaDash()->maxLength(255)->unique(ignoreRecord: true),
            // Two levels only: a parent must be a root, and a category with
            // children cannot itself become a child.
            Select::make('parent_id')
                ->options(fn (?Category $record) => Category::roots()
                    ->when($record, fn (Builder $q) => $q->whereKeyNot($record->id))
                    ->orderBy('sort_order')->get()
                    ->mapWithKeys(fn (Category $c) => [$c->id => $c->name]))
                ->disabled(fn (?Category $record) => $record?->children()->exists() ?? false),
            Textarea::make('description_ar')->rows(3),
            Textarea::make('description_en')->rows(3),
            FormParts::image('image_path', 'catalog/categories'),
            FormParts::image('banner_path', 'catalog/categories'),
            TextInput::make('sort_order')->numeric()->integer()->default(0)->required(),
            Toggle::make('is_active')->default(true),
            Toggle::make('is_featured'),
            TextInput::make('meta_title_ar')->maxLength(255),
            TextInput::make('meta_title_en')->maxLength(255),
            Textarea::make('meta_description_ar')->maxLength(320)->rows(2),
            Textarea::make('meta_description_en')->maxLength(320)->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('parent')->withCount('products'))
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image_path')->disk('public'),
                TextColumn::make(FormParts::localized('name'))->searchable(['name_en', 'name_ar']),
                TextColumn::make('parent.'.FormParts::localized('name'))->visibleFrom('md')->label(fn () => __('admin.fields.parent_id'))->placeholder('—'),
                TextColumn::make('products_count'),
                TextColumn::make('sort_order')->visibleFrom('md')->sortable(),
                ToggleColumn::make('is_active')
                    ->disabled(fn (Category $record) => ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([EditAction::make()->slideOver(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCategories::route('/')];
    }
}
