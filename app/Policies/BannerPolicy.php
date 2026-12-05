<?php

namespace App\Policies;

class BannerPolicy extends PermissionPolicy
{
    protected string $resource = 'content';
}
