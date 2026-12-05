<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Concerns\FormParts;
use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\Governorate;
use App\Models\Order;
use App\Services\CheckoutService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class OrderResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'order';

    protected static string $groupKey = 'sales';

    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $pending = Order::status(OrderStatus::Pending)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('placed_at', 'desc')
            ->columns([
                // The customer sits under the number so a phone shows both beside the status.
                TextColumn::make('order_number')->searchable()
                    ->description(fn (Order $record) => $record->customer_name),
                TextColumn::make('customer_name')->visibleFrom('md')->searchable(),
                TextColumn::make('customer_phone')->visibleFrom('md')->searchable(),
                TextColumn::make(FormParts::localized('governorate_name'))->visibleFrom('md'),
                TextColumn::make('status')->badge(),
                TextColumn::make('payment_status')->visibleFrom('md')->badge(),
                TextColumn::make('grand_total')->money('EGP')->sortable(),
                TextColumn::make('placed_at')->visibleFrom('md')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(OrderStatus::class),
                SelectFilter::make('payment_status')->options(PaymentStatus::class),
                SelectFilter::make('governorate_id')->options(fn () => Governorate::orderBy('sort_order')->get()
                    ->mapWithKeys(fn (Governorate $g) => [$g->id => $g->name])),
                Filter::make('placed_at')
                    ->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('placed_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('placed_at', '<=', $date))),
            ])
            ->recordActions([ViewAction::make(), static::changeStatusAction()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make(__('admin.tabs.customer'))->columns(2)->schema([
                TextEntry::make('order_number')->copyable(),
                TextEntry::make('placed_at')->dateTime(),
                TextEntry::make('status')->badge(),
                TextEntry::make('payment_status')->badge(),
                TextEntry::make('customer_name'),
                TextEntry::make('customer_phone')->copyable(),
                TextEntry::make('customer_email')->placeholder('—'),
                TextEntry::make('payment_method')
                    ->formatStateUsing(fn (string $state) => __('orders.payment_method.'.$state)),
            ]),

            Section::make(__('admin.tabs.delivery'))->columns(2)->schema([
                TextEntry::make(FormParts::localized('governorate_name')),
                TextEntry::make('city'),
                TextEntry::make('street_address')->columnSpanFull(),
                TextEntry::make('building')->placeholder('—'),
                TextEntry::make('apartment')->placeholder('—'),
                TextEntry::make('landmark')->placeholder('—'),
                TextEntry::make(FormParts::localized('shipping_method_name')),
                TextEntry::make('delivery_notes')->placeholder('—')->columnSpanFull(),
                TextEntry::make('admin_note')->placeholder('—')->columnSpanFull(),
            ]),

            Section::make(__('admin.tabs.items'))->columnSpanFull()->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(6)->schema([
                    TextEntry::make(FormParts::localized('product_name'))->columnSpan(2),
                    TextEntry::make(FormParts::localized('variant_label'))->placeholder('—'),
                    TextEntry::make('sku'),
                    TextEntry::make('unit_price')->money('EGP')
                        ->suffix(fn ($record) => ' × '.$record->quantity),
                    TextEntry::make('line_total')->money('EGP'),
                ]),
            ]),

            Section::make(__('admin.tabs.totals'))->columns(2)->schema([
                TextEntry::make('subtotal')->money('EGP'),
                TextEntry::make('discount_total')->money('EGP'),
                TextEntry::make('shipping_total')->money('EGP'),
                TextEntry::make('grand_total')->money('EGP')->weight('bold'),
                TextEntry::make('coupon_code')->placeholder('—'),
            ]),

            Section::make(__('admin.tabs.history'))->schema([
                RepeatableEntry::make('statusHistory')->hiddenLabel()->columns(3)->schema([
                    TextEntry::make('to_status')->badge(),
                    TextEntry::make('created_at')->dateTime(),
                    TextEntry::make('note')->placeholder('—'),
                ]),
            ]),
        ]);
    }

    public static function changeStatusAction(): Action
    {
        return Action::make('changeStatus')
            ->label(fn () => __('admin.actions.change_status'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (Order $record) => $record->status->allowedTransitions() !== []
                && auth()->user()->can('update', $record))
            ->schema(fn (Order $record) => [
                Select::make('status')->required()->options(
                    collect($record->status->allowedTransitions())
                        ->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()])
                ),
                TextInput::make('note')->maxLength(500),
            ])
            ->requiresConfirmation()
            ->action(function (array $data, Order $record): void {
                try {
                    app(CheckoutService::class)->transition(
                        $record,
                        $data['status'] instanceof OrderStatus ? $data['status'] : OrderStatus::from($data['status']),
                        $data['note'] ?? null,
                        auth()->id(),
                    );
                } catch (ValidationException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                $record->refresh()->load(['statusHistory']);
                Notification::make()->title(__('admin.messages.status_updated'))->success()->send();
            });
    }

    public static function invoiceAction(): Action
    {
        return Action::make('invoice')
            ->label(fn () => __('admin.actions.print_invoice'))
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->url(fn (Order $record) => route('invoices.show', $record))
            ->openUrlInNewTab();
    }

    public static function noteAction(): Action
    {
        return Action::make('editNote')
            ->label(fn () => __('admin.actions.edit_note'))
            ->color('gray')
            ->visible(fn (Order $record) => auth()->user()->can('update', $record))
            ->fillForm(fn (Order $record) => ['admin_note' => $record->admin_note])
            ->schema([Textarea::make('admin_note')->maxLength(1000)->rows(4)])
            ->action(function (array $data, Order $record): void {
                $record->update(['admin_note' => $data['admin_note']]);
                Notification::make()->title(__('admin.messages.saved'))->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
