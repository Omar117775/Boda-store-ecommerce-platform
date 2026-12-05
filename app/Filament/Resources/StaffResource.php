<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\TranslatesResource;
use App\Filament\Resources\StaffResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class StaffResource extends Resource
{
    use TranslatesResource;

    protected static string $langKey = 'staff';

    protected static string $groupKey = 'people';

    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('name', CustomerResource::STAFF_ROLES));
    }

    public static function getViewAnyAuthorizationResponse(): Response
    {
        return auth()->user()->checkPermissionTo('users.view') ? Response::allow() : Response::deny();
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return auth()->user()->checkPermissionTo('users.create') ? Response::allow() : Response::deny();
    }

    public static function form(Schema $schema): Schema
    {
        // An administrator cannot demote or lock out their own account.
        $isSelf = fn (?User $record) => $record?->is(auth()->user()) ?? false;

        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('phone')->maxLength(20),
            TextInput::make('password')->password()->revealable()
                ->rule(Password::min(12))
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state)),
            Select::make('role')->required()->disabled($isSelf)
                ->options(fn () => collect(CustomerResource::STAFF_ROLES)
                    ->mapWithKeys(fn (string $role) => [$role => __('admin.roles.'.$role)])),
            Toggle::make('is_active')->default(true)->disabled($isSelf),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('roles.name')->label(fn () => __('admin.fields.role'))->badge()
                    ->formatStateUsing(fn (string $state) => __('admin.roles.'.$state)),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('last_login_at')->dateTime()->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, User $record) => $data + [
                        'role' => $record->roles->first()?->name,
                    ])
                    ->using(function (User $record, array $data): User {
                        $role = $data['role'] ?? null;
                        unset($data['role']);
                        $record->update($data);

                        if ($role && ! $record->is(auth()->user())) {
                            $record->syncRoles([$role]);
                        }

                        return $record;
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function createUser(array $data): User
    {
        $role = $data['role'];
        unset($data['role']);

        $user = User::create($data + ['locale' => app()->getLocale()]);
        $user->syncRoles([$role]);

        return $user;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageStaff::route('/')];
    }
}
