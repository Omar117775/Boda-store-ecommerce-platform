<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\FormParts;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Testimonial;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'testimonial';

    protected static string $groupKey = 'content';

    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('author_name_ar')->required()->maxLength(255),
            TextInput::make('author_name_en')->required()->maxLength(255),
            TextInput::make('role_ar')->maxLength(255),
            TextInput::make('role_en')->maxLength(255),
            Textarea::make('quote_ar')->required()->rows(4),
            Textarea::make('quote_en')->required()->rows(4),
            TextInput::make('rating')->numeric()->integer()->minValue(1)->maxValue(5)->default(5)->required(),
            TextInput::make('sort_order')->numeric()->integer()->default(0)->required(),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make(FormParts::localized('author_name')),
                TextColumn::make(FormParts::localized('quote'))->wrap()->limit(120),
                TextColumn::make('rating'),
                ToggleColumn::make('is_active')
                    ->disabled(fn (Testimonial $record) => ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageTestimonials::route('/')];
    }
}
