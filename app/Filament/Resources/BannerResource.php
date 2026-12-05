<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\FormParts;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class BannerResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'banner';

    protected static string $groupKey = 'content';

    protected static ?string $model = Banner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('placement')->required()->default('hero')->options(fn () => [
                'hero' => __('admin.placements.hero'),
                'promo' => __('admin.placements.promo'),
            ]),
            // The site shows the first active, in-date banner of each placement.
            TextInput::make('sort_order')->numeric()->integer()->default(0)->required()
                ->helperText(fn () => __('admin.messages.first_banner')),
            TextInput::make('eyebrow_ar')->maxLength(255),
            TextInput::make('eyebrow_en')->maxLength(255),
            TextInput::make('title_ar')->required()->maxLength(255),
            TextInput::make('title_en')->required()->maxLength(255),
            TextInput::make('subtitle_ar')->maxLength(500),
            TextInput::make('subtitle_en')->maxLength(500),
            TextInput::make('button_label_ar')->maxLength(255),
            TextInput::make('button_label_en')->maxLength(255),
            // Rejects javascript: and protocol-relative links.
            TextInput::make('link_url')->maxLength(255)->regex('/^(\/(?![\/\\\\])|https?:\/\/)/')
                ->validationMessages(['regex' => __('admin.messages.link_format')]),
            Toggle::make('is_active')->default(true),
            FormParts::image('image_path', 'content/banners')->required(),
            DateTimePicker::make('starts_at')->seconds(false),
            DateTimePicker::make('ends_at')->seconds(false)->after('starts_at'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image_path')->disk('public'),
                TextColumn::make(FormParts::localized('title')),
                TextColumn::make('placement')->badge()->formatStateUsing(fn (string $state) => __('admin.placements.'.$state)),
                TextColumn::make('sort_order')->sortable(),
                ToggleColumn::make('is_active')
                    ->disabled(fn (Banner $record) => ! auth()->user()->can('update', $record)),
            ])
            ->recordActions([EditAction::make()->slideOver(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageBanners::route('/')];
    }
}
