<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\FormParts;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\FaqResource\Pages;
use App\Models\Faq;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class FaqResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'faq';

    protected static string $groupKey = 'content';

    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 4;

    /** @return array<string, string> */
    private static function categories(): array
    {
        return collect(['general', 'orders', 'products', 'returns'])
            ->mapWithKeys(fn (string $key) => [$key => __('pages.faq.category.'.$key)])
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('category')->options(fn () => self::categories())->required()->default('general'),
            TextInput::make('sort_order')->numeric()->integer()->default(0)->required(),
            TextInput::make('question_ar')->required()->maxLength(255),
            TextInput::make('question_en')->required()->maxLength(255),
            Textarea::make('answer_ar')->required()->rows(4),
            Textarea::make('answer_en')->required()->rows(4),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make(FormParts::localized('question'))->wrap(),
                TextColumn::make('category')->badge()->formatStateUsing(fn (string $state) => __('pages.faq.category.'.$state)),
                TextColumn::make('sort_order')->sortable(),
                ToggleColumn::make('is_active')
                    ->disabled(fn (Faq $record) => ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageFaqs::route('/')];
    }
}
