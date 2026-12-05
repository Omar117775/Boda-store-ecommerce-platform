<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\FormParts;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\PageResource\Pages;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PageResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'page';

    protected static string $groupKey = 'content';

    protected static ?string $model = Page::class;

    protected static ?string $recordRouteKeyName = 'id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('slug')->required()->alphaDash()->maxLength(255)->unique(ignoreRecord: true)
                // The footer and checkout link to these by name.
                ->disabled(fn (?Page $record) => $record?->isCore() ?? false)
                ->notIn(Page::RESERVED_SLUGS)
                ->validationMessages(['not_in' => __('admin.messages.reserved_slug')]),
            Toggle::make('is_active')->default(true)->disabled(fn (?Page $record) => $record?->isCore() ?? false),
            TextInput::make('title_ar')->required()->maxLength(255),
            TextInput::make('title_en')->required()->maxLength(255),
            RichEditor::make('content_ar')->columnSpanFull(),
            RichEditor::make('content_en')->columnSpanFull(),
            TextInput::make('meta_title_ar')->maxLength(255),
            TextInput::make('meta_title_en')->maxLength(255),
            Textarea::make('meta_description_ar')->maxLength(320)->rows(2),
            Textarea::make('meta_description_en')->maxLength(320)->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make(FormParts::localized('title')),
                TextColumn::make('slug'),
                ToggleColumn::make('is_active')
                    ->disabled(fn (Page $record) => $record->isCore() || ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([EditAction::make()->slideOver(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePages::route('/')];
    }
}
