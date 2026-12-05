<?php

namespace App\Policies;

class ReviewPolicy extends PermissionPolicy
{
    protected string $resource = 'reviews';

    protected string $createAbility = 'update';
}
