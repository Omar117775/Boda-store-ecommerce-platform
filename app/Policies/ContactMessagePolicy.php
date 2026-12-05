<?php

namespace App\Policies;

class ContactMessagePolicy extends PermissionPolicy
{
    protected string $resource = 'content';
}
