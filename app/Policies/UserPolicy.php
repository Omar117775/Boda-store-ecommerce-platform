<?php

namespace App\Policies;

use App\Models\User;

/** Customers and staff share a table but are governed by different permissions. */
class UserPolicy
{
    private function allows(User $actor, string $permission): bool
    {
        return $actor->is_active && $actor->isStaff() && $actor->checkPermissionTo($permission);
    }

    private function prefix(User $record): string
    {
        return $record->isStaff() ? 'users' : 'customers';
    }

    public function viewAny(User $actor): bool
    {
        return $this->allows($actor, 'customers.view') || $this->allows($actor, 'users.view');
    }

    public function view(User $actor, User $record): bool
    {
        return $this->allows($actor, $this->prefix($record).'.view');
    }

    public function create(User $actor): bool
    {
        return $this->allows($actor, 'users.create');
    }

    public function update(User $actor, User $record): bool
    {
        return $this->allows($actor, $this->prefix($record).'.update');
    }

    public function delete(User $actor, User $record): bool
    {
        // Nobody can delete their own account out from under themselves.
        return ! $actor->is($record) && $this->allows($actor, $this->prefix($record).'.delete');
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function restore(User $actor, User $record): bool
    {
        return false;
    }

    public function restoreAny(User $actor): bool
    {
        return false;
    }

    public function forceDelete(User $actor, User $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $actor): bool
    {
        return false;
    }

    public function reorder(User $actor): bool
    {
        return false;
    }

    public function replicate(User $actor, User $record): bool
    {
        return false;
    }
}
