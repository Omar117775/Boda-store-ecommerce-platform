<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\CustomerResource\Pages;
use App\Filament\Resources\CustomerResource\RelationManagers;
use App\Models\User;
use App\Rules\EgyptianPhone;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;

class CustomerResource extends Resource
{
    use TranslatesResource;

    public const STAFF_ROLES = [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_STAFF];

    protected static string $langKey = 'customer';

    protected static string $groupKey = 'people';

    protected static ?string $model = User::class;

    protected static ?string $slug = 'customers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    /** Staff accounts are managed separately and never appear here. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereDoesntHave('roles', fn (Builder $q) => $q->whereIn('name', self::STAFF_ROLES));
    }

    public static function getViewAnyAuthorizationResponse(): Response
    {
        return auth()->user()->checkPermissionTo('customers.view') ? Response::allow() : Response::deny();
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('phone')->maxLength(20)->rule(new EgyptianPhone),
            Toggle::make('is_active'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withCount('orders')
                ->withSum(['orders' => fn (Builder $q) => $q->revenueBearing()], 'grand_total'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->visibleFrom('md')->searchable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('orders_count')->sortable(),
                TextColumn::make('orders_sum_grand_total')->visibleFrom('md')->money('EGP')->placeholder('—'),
                ToggleColumn::make('is_active')
                    ->disabled(fn (User $record) => ! auth()->user()->can('update', $record)),
                TextColumn::make('created_at')->visibleFrom('md')->date()->sortable(),
            ])
            ->filters([TernaryFilter::make('is_active')])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\OrdersRelationManager::class,
            RelationManagers\AddressesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
