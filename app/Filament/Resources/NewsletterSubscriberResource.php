<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\NewsletterSubscriberResource\Pages;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterSubscriberResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'subscriber';

    protected static string $groupKey = 'people';

    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('subscribed_at', 'desc')
            ->columns([
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('locale'),
                TextColumn::make('subscribed_at')->dateTime()->sortable(),
                ToggleColumn::make('is_active')
                    ->disabled(fn (NewsletterSubscriber $record) => ! auth()->user()->can('update', $record)),
            ])
            ->headerActions([
                Action::make('export')
                    ->label(fn () => __('admin.actions.export_csv'))
                    ->action(fn (): StreamedResponse => static::export()),
            ])
            ->recordActions([DeleteAction::make()]);
    }

    private static function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['email', 'locale', 'subscribed_at'], escape: '');

            foreach (NewsletterSubscriber::where('is_active', true)->cursor() as $row) {
                // A leading = + - @ would be run as a formula by spreadsheets.
                $email = preg_match('/^[=+\-@]/', $row->email) ? "'".$row->email : $row->email;
                fputcsv($out, [$email, $row->locale, $row->subscribed_at?->toDateTimeString()], escape: '');
            }

            fclose($out);
        }, 'newsletter-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageNewsletterSubscribers::route('/')];
    }
}
