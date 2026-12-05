<?php

namespace App\Policies;

class CouponPolicy extends PermissionPolicy
{
    protected string $resource = 'coupons';
}
