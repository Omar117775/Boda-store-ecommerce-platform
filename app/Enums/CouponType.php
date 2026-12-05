<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CouponType: string implements HasLabel
{
    case Percentage = 'percentage';
    case Fixed = 'fixed';

    public function getLabel(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        return __('coupons.type.'.$this->value);
    }
}
