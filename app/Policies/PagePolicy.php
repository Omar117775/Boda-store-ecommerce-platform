<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PagePolicy extends PermissionPolicy
{
    protected string $resource = 'content';

    public function delete(User $user, Model $record): bool
    {
        return parent::delete($user, $record) && ! $record->isCore();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
