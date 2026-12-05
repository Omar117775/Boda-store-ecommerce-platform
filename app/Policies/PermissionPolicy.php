<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Maps the abilities the admin panel asks about onto "<resource>.<ability>"
 * permissions. Every ability is defined: Filament treats a missing policy
 * method as "allowed".
 */
abstract class PermissionPolicy
{
    /** Permission prefix, e.g. "products". */
    protected string $resource;

    protected string $createAbility = 'create';

    protected string $deleteAbility = 'delete';

    protected function allows(User $user, string $ability): bool
    {
        return $user->is_active
            && $user->isStaff()
            && $user->checkPermissionTo("{$this->resource}.{$ability}");
    }

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, $this->createAbility);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->allows($user, $this->deleteAbility);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, $this->deleteAbility);
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->allows($user, $this->deleteAbility);
    }

    public function restoreAny(User $user): bool
    {
        return $this->allows($user, $this->deleteAbility);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $this->allows($user, 'update');
    }

    public function replicate(User $user, Model $record): bool
    {
        return $this->allows($user, $this->createAbility);
    }
}
