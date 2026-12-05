<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CategoryPolicy extends PermissionPolicy
{
    protected string $resource = 'categories';

    /** A category still holding products or subcategories cannot be removed. */
    public function delete(User $user, Model $record): bool
    {
        return parent::delete($user, $record)
            && ! $record->products()->withTrashed()->exists()
            && ! $record->children()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
