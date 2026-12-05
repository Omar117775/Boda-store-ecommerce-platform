<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\ContactMessageResource\Pages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ContactMessageResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'message';

    protected static string $groupKey = 'people';

    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $unread = ContactMessage::where('is_read', false)->count();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('name'),
            TextEntry::make('email')->copyable(),
            TextEntry::make('phone')->placeholder('—'),
            TextEntry::make('created_at')->dateTime(),
            TextEntry::make('subject')->columnSpanFull(),
            TextEntry::make('message')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                IconColumn::make('is_read')->boolean(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->visibleFrom('md')->searchable(),
                TextColumn::make('subject')->searchable()->limit(60),
                TextColumn::make('created_at')->visibleFrom('md')->dateTime()->sortable(),
            ])
            ->filters([TernaryFilter::make('is_read')])
            ->recordActions([
                ViewAction::make(),
                Action::make('markRead')
                    ->label(fn () => __('admin.actions.mark_read'))
                    ->visible(fn (ContactMessage $record) => ! $record->is_read && auth()->user()->can('update', $record))
                    ->action(fn (ContactMessage $record) => $record->update(['is_read' => true])),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageContactMessages::route('/')];
    }
}
