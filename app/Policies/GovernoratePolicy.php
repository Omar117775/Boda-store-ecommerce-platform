<?php

namespace App\Policies;

class GovernoratePolicy extends PermissionPolicy
{
    protected string $resource = 'shipping';

    protected string $createAbility = 'update';

    protected string $deleteAbility = 'update';
}
