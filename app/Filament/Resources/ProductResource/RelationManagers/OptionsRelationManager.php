<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Filament\Concerns\FormParts;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class OptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'options';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.tabs.options');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name_ar')->required()->maxLength(255),
            TextInput::make('name_en')->required()->maxLength(255),
            Select::make('display_type')->required()->default('button')->options(fn () => [
                'button' => __('admin.display.button'),
                'swatch' => __('admin.display.swatch'),
                'dropdown' => __('admin.display.dropdown'),
            ]),
            TextInput::make('sort_order')->numeric()->integer()->default(0),
            Repeater::make('values')->relationship()->orderColumn('sort_order')->columns(3)->columnSpanFull()
                ->minItems(1)->schema([
                    TextInput::make('value_ar')->required()->maxLength(255),
                    TextInput::make('value_en')->required()->maxLength(255),
                    ColorPicker::make('hex_color'),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name_en')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make(FormParts::localized('name')),
                TextColumn::make('values.'.FormParts::localized('value'))->label(fn () => __('admin.fields.values'))->badge(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
