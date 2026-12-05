<?php

namespace App\Policies;

class ShippingMethodPolicy extends PermissionPolicy
{
    protected string $resource = 'shipping';

    protected string $createAbility = 'update';

    protected string $deleteAbility = 'update';
}
