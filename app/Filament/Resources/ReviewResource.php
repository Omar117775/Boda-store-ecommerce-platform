<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\FormParts;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\ReviewResource\Pages;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ReviewResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'review';

    protected static string $groupKey = 'content';

    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $pending = Review::where('is_approved', false)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('product'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product.'.FormParts::localized('name'))->label(fn () => __('admin.fields.product'))->wrap(),
                TextColumn::make('author_name')->visibleFrom('md')->searchable(),
                TextColumn::make('rating')->badge()->suffix(' / 5'),
                TextColumn::make('body')->wrap()->limit(160)->searchable(),
                IconColumn::make('is_verified_purchase')->visibleFrom('md')->boolean(),
                IconColumn::make('is_approved')->boolean(),
                TextColumn::make('created_at')->visibleFrom('md')->date()->sortable(),
            ])
            ->filters([TernaryFilter::make('is_approved')])
            ->recordActions([
                static::moderate('approve', true),
                static::moderate('hide', false),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve')
                        ->label(fn () => __('admin.actions.approve'))
                        ->visible(fn () => auth()->user()->checkPermissionTo('reviews.update'))
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => $records->each->update(['is_approved' => true])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function moderate(string $name, bool $approved): Action
    {
        return Action::make($name)
            ->label(fn () => __('admin.actions.'.$name))
            ->color($approved ? 'success' : 'gray')
            ->visible(fn (Review $record) => $record->is_approved !== $approved && auth()->user()->can('update', $record))
            ->action(fn (Review $record) => $record->update(['is_approved' => $approved]));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageReviews::route('/')];
    }
}
